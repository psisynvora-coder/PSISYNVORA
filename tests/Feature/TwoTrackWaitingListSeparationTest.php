<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TwoTrackWaitingListSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlConv1;
    private Jadwal $jdw1;
    private Jadwal $jdw2;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = $this->makeUser('Owner', 'owner_2track');
        $this->admin = $this->makeUser('Admin', 'admin_2track');

        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);
        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $this->jdw2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);
    }

    private function makeUser(string $role, string $username): User
    {
        $u = User::create([
            'name' => $role . ' ' . $username,
            'username' => $username,
            'email' => $username . '@iec.test',
            'email_verified_at' => now(),
            'status' => 'aktif',
            'password' => bcrypt('Password@123'),
        ]);
        $u->assignRole($role);
        return $u;
    }

    private function makeStudent(string $username, string $nama, Jadwal $jdw): array
    {
        $u = $this->makeUser('Siswa', $username);
        $s = Siswa::create([
            'user_id' => $u->id,
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'whatsapp_consent' => true,
            'whatsapp_consent_at' => now(),
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $s->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'level_id' => null,
            'jadwal_id' => $jdw->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        return [$u, $s, $p];
    }

    public function test_scenario_a_b_and_c_strict_two_track_waiting_list_separation(): void
    {
        // Active class ONLY on jdw2 (jdw1 NOT opened yet)
        $kelasJdw2 = Kelas::create([
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw2->id,
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // === SKENARIO A: Siswa Jalur 1 (Tetap Menunggu Jadwal Awal jdw1 TANPA DP) ===
        [$uA, $sA, $pA] = $this->makeStudent('siswa_jalur1', 'Siswa Jalur Satu', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $pA->id), ['total_nilai' => 85]);
        $this->actingAs($uA)->post(route('siswa.penawaran-jadwal.pilih'), ['aksi_jadwal' => 'tunggu_kelas'])
            ->assertRedirect(route('siswa.penawaran-jadwal'));

        $wlA = WaitingList::where('pendaftaran_id', $pA->id)->firstOrFail();
        $this->assertSame(WaitingList::TYPE_PEMBUKAAN_KELAS, $wlA->waiting_list_type);
        $this->assertSame('Menunggu Pembukaan Kelas', $wlA->status);
        $this->assertNull($wlA->kelas_id);

        // Jalur 1 TIDAK muncul di Verifikasi Pembayaran Admin
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran'))
            ->assertOk()
            ->assertDontSee('Siswa Jalur Satu');

        // Jalur 1 terhitung dalam antrean pembukaan kelompok (level_id, jdw1)
        $aturanService = app(AturanPembukaanService::class);
        $queueInfo = $aturanService->getPrerequisiteAndQueueStatus($aturanService->getRules());
        $grp = $queueInfo['queue_by_group']->first(fn ($g) => (int) $g['level_id'] === $this->lvlConv1->id && (int) $g['jadwal_id'] === $this->jdw1->id);
        $this->assertNotNull($grp);
        $this->assertSame(1, (int) $grp['jumlah_antrean']);

        // === SKENARIO B: Siswa Jalur 2 (Pilih Jadwal Tersedia jdw2, Bayar DP, Verifikasi Admin -> Masuk SAW) ===
        [$uB, $sB, $pB] = $this->makeStudent('siswa_jalur2', 'Siswa Jalur Dua', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $pB->id), ['total_nilai' => 88]);
        $this->actingAs($uB)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasJdw2->id,
        ])->assertRedirect(route('siswa.pembayaran'));

        $wlService = app(WaitingListService::class);
        $wlService->submitPaymentProof($pB->fresh(), 'bukti/jalur2.jpg', 'QRIS', 'DP');
        $wlService->verifyPaymentByAdmin($pB->fresh(), true, null, $this->admin->id);

        $wlB = WaitingList::where('pendaftaran_id', $pB->id)->firstOrFail();
        $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wlB->waiting_list_type);
        $this->assertSame('Menunggu', $wlB->status);
        $this->assertSame($kelasJdw2->id, (int) $wlB->kelas_id);

        // Jalankan SAW pada kelasJdw2 -> HANYA Siswa Jalur 2 yang masuk ranking SAW (Siswa Jalur 1 TIDAK masuk!)
        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), ['kelas_id' => $kelasJdw2->id])
            ->assertRedirect(route('admin.proses-saw', ['kelas_id' => $kelasJdw2->id]));

        $this->assertSame(1, (int) $wlB->fresh()->ranking);
        $this->assertNull($wlA->fresh()->ranking);

        // === SKENARIO C: Kelas jdw1 Resmi Dibuka -> Jalur 1 terima WA -> Konfirmasi -> Bayar DP -> Verifikasi -> Baru Masuk Jalur 2 ===
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Diana',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'));

        $openedJdw1 = Kelas::where('level_id', $this->lvlConv1->id)->where('jadwal_id', $this->jdw1->id)->firstOrFail();

        // 1. Menerima WhatsApp pembukaan kelas & status menjadi Menunggu Konfirmasi Keikutsertaan (BELUM masuk SAW / belum bayar!)
        $this->assertSame(1, WhatsappNotification::where('idempotency_key', 'kelas_dibuka:kelas:' . $openedJdw1->id . ':pendaftaran:' . $pA->id)->count());
        $this->assertSame('Menunggu Konfirmasi Keikutsertaan', $wlA->fresh()->status);
        $this->assertSame(WaitingList::TYPE_PEMBUKAAN_KELAS, $wlA->fresh()->waiting_list_type);

        // 2. Siswa mengonfirmasi kesediaan -> diarahkan ke pembayaran
        $this->actingAs($uA)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
            'konfirmasi' => 'bersedia',
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $this->assertSame('Menunggu Pembayaran', $pA->fresh()->status);

        // 3. Siswa membayar DP & Admin memverifikasi -> BARU promosi ke Jalur 2 (penempatan) & bisa masuk SAW tanpa duplikasi baris
        $wlService->submitPaymentProof($pA->fresh(), 'bukti/jalur1-paid.jpg', 'Tunai', 'DP');
        $wlService->verifyPaymentByAdmin($pA->fresh(), true, null, $this->admin->id);

        $this->assertSame(1, WaitingList::where('pendaftaran_id', $pA->id)->count());
        $wlAPromoted = $wlA->fresh();
        $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wlAPromoted->waiting_list_type);
        $this->assertSame('Menunggu', $wlAPromoted->status);
        $this->assertSame($openedJdw1->id, (int) $wlAPromoted->kelas_id);

        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), ['kelas_id' => $openedJdw1->id])
            ->assertRedirect(route('admin.proses-saw', ['kelas_id' => $openedJdw1->id]));
        $this->assertSame(1, (int) $wlAPromoted->fresh()->ranking);
    }
}
