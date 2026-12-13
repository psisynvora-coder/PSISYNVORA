<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['fnt-2track-fake']], 200),
        ]);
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
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $this->jdw2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30â€“18.00',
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
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // === SKENARIO A: Siswa Jalur 1 (Owner evaluasi + kirim pemberitahuan -> Siswa pilih Opsi B TANPA DP) ===
        [$uA, $sA, $pA] = $this->makeStudent('siswa_jalur1', 'Siswa Jalur Satu', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $pA->id), ['total_nilai' => 85])
            ->assertRedirect(route('owner.aturan'));
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pA->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');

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

        // Jalur 1 terhitung dalam antrean pembukaan kelompok (level_id, jdw1, SMA/SMK)
        $aturanService = app(AturanPembukaanService::class);
        $queueInfo = $aturanService->getPrerequisiteAndQueueStatus($aturanService->getRules());
        $grp = $queueInfo['queue_by_group']->first(fn ($g) => (int) $g['level_id'] === $this->lvlConv1->id && (int) $g['jadwal_id'] === $this->jdw1->id);
        $this->assertNotNull($grp);
        $this->assertSame(1, (int) $grp['jumlah_antrean']);

        // === SKENARIO B: Siswa Jalur 2 (Owner kirim penawaran kelasJdw2 -> Siswa terima -> Bayar DP -> Verifikasi Admin -> Masuk SAW) ===
        [$uB, $sB, $pB] = $this->makeStudent('siswa_jalur2', 'Siswa Jalur Dua', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $pB->id), ['total_nilai' => 88])
            ->assertRedirect(route('owner.aturan'));
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pB->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasJdw2->id,
        ])->assertSessionHas('success');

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

        // Pastikan struktur pemisahan 2 jalur SAW (siswa_baru vs pernah_kursus) tetap terpisah pada standar bobot tunggal
        $comparisonJdw2 = $wlService->getSawComparisonForKelas($kelasJdw2->id);
        $this->assertArrayHasKey(WaitingListService::JALUR_SISWA_BARU, $comparisonJdw2['tracks']);
        $this->assertArrayHasKey(WaitingListService::JALUR_PERNAH_KURSUS, $comparisonJdw2['tracks']);
        $this->assertCount(0, $comparisonJdw2['tracks'][WaitingListService::JALUR_SISWA_BARU]);
        $this->assertCount(1, $comparisonJdw2['tracks'][WaitingListService::JALUR_PERNAH_KURSUS]);

        // === SKENARIO C: Periode Konfirmasi 48 Jam -> Minimal 5 Siswa DP Terverifikasi -> Kelas jdw1 Resmi Dibuka -> SAW ===
        // Tambahkan 4 siswa Opsi B lain pada kelompok yang sama (SMA/SMK, Conversation Level 1, jdw1)
        $extraOptionB = [];
        for ($i = 2; $i <= 5; $i++) {
            [$uEx, , $pEx] = $this->makeStudent('siswa_jalur1_' . $i, 'Siswa OpsiB ' . $i, $this->jdw1);
            $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $pEx->id), ['total_nilai' => 84]);
            $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pEx->id), [
                'mode' => 'kirim_tidak_tersedia',
            ])->assertSessionHas('success');
            $this->actingAs($uEx)->post(route('siswa.penawaran-jadwal.pilih'), ['aksi_jadwal' => 'tunggu_kelas'])
                ->assertRedirect(route('siswa.penawaran-jadwal'));
            $extraOptionB[] = [$uEx, $pEx->fresh()];
        }

        // Pembukaan kelas resmi sebelum ada 5 DP terverifikasi wajib DITOLAK
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Diana',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHasErrors('kelas');

        // Tahap A: Owner membuka Periode Konfirmasi 48 Jam untuk kelompok Opsi B (SMA/SMK)
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
        ])->assertSessionHas('success');

        $periode48 = PeriodePembukaanKelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdw1->id)
            ->latest('id')
            ->firstOrFail();

        // 1. Menerima WhatsApp periode 48 jam & status menjadi Menunggu Konfirmasi Keikutsertaan (BELUM masuk SAW / belum bayar!)
        $this->assertSame(1, WhatsappNotification::where('idempotency_key', 'konfirmasi_periode_48j:periode:' . $periode48->id . ':pendaftaran:' . $pA->id)->count());
        $this->assertSame('Menunggu Konfirmasi Keikutsertaan', $wlA->fresh()->status);
        $this->assertSame(WaitingList::TYPE_PEMBUKAAN_KELAS, $wlA->fresh()->waiting_list_type);

        // 2. Siswa mengonfirmasi kesediaan -> diarahkan ke pembayaran
        $this->actingAs($uA)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
            'konfirmasi' => 'bersedia',
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $this->assertSame('Menunggu Pembayaran DP', $pA->fresh()->status);

        // 3. Kelima siswa membayar DP & Admin memverifikasi secara manual -> baru promosi ke TYPE_PENEMPATAN (tanpa duplikasi baris)
        $wlService->submitPaymentProof($pA->fresh(), 'bukti/jalur1-paid.jpg', 'Tunai', 'DP');
        $wlService->verifyPaymentByAdmin($pA->fresh(), true, null, $this->admin->id);

        foreach ($extraOptionB as $idx => [$uEx, $pEx]) {
            $this->actingAs($uEx)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');
            $wlService->submitPaymentProof($pEx->fresh(), 'bukti/jalur1-ex-' . $idx . '.jpg', 'Tunai', 'DP');
            $wlService->verifyPaymentByAdmin($pEx->fresh(), true, null, $this->admin->id);
        }

        $this->assertSame(1, WaitingList::where('pendaftaran_id', $pA->id)->count());
        $wlAPromoted = $wlA->fresh();
        $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wlAPromoted->waiting_list_type);
        $this->assertSame('Menunggu', $wlAPromoted->status);

        // Tahap B: Minimal 5 siswa DP terverifikasi terpenuhi -> Owner resmi membuka kelas jdw1
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Diana',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $openedJdw1 = Kelas::where('level_id', $this->lvlConv1->id)->where('jadwal_id', $this->jdw1->id)->firstOrFail();
        $this->assertSame(Kelas::JENJANG_SMA_SMK, $openedJdw1->jenjang_pendidikan);
        $this->assertSame($openedJdw1->id, (int) $wlA->fresh()->kelas_id);

        // Admin menghitung SAW pada kelas baru (bobot tetap C1 40%, C2 35%, C3 25%) -> seluruh 5 kandidat DP terverifikasi berperingkat
        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), ['kelas_id' => $openedJdw1->id])
            ->assertRedirect(route('admin.proses-saw', ['kelas_id' => $openedJdw1->id]));
        $this->assertNotNull($wlA->fresh()->ranking);
        $this->assertNotNull($wlA->fresh()->skor_saw);

        // Uji pemisahan 2 jalur SAW (Siswa Baru vs Pernah Kursus) pada kelas Elementary Level 1 dengan standar SAW yang sama
        $lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $kelasElemMix = Kelas::create([
            'level_id' => $lvlElem1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMA_SMK,
            'nama_guru' => 'Miss Leni',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $uBaru = $this->makeUser('Siswa', 'siswa_baru_sep');
        $sBaru = Siswa::create([
            'user_id' => $uBaru->id,
            'nama' => 'Siswa Baru Elem',
            'no_whatsapp' => '081299991111',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(6)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pBaru = Pendaftaran::create([
            'siswa_id' => $sBaru->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $lvlElem1->id,
            'jadwal_id' => $this->jdw2->id,
            'kelas_id' => $kelasElemMix->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wlBaru = WaitingList::create([
            'pendaftaran_id' => $pBaru->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelasElemMix->id,
            'level_id' => $lvlElem1->id,
            'jadwal_id' => $this->jdw2->id,
            'tgl_masuk' => now()->subDays(6),
            'lama_menunggu' => 6,
            'status' => 'Menunggu',
        ]);

        [$uPriorEl, , $pPriorEl] = $this->makeStudent('siswa_pernah_sep', 'Siswa Pernah Elem', $this->jdw2);
        $pPriorEl->update([
            'level_id' => $lvlElem1->id,
            'kelas_id' => $kelasElemMix->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wlPriorEl = WaitingList::create([
            'pendaftaran_id' => $pPriorEl->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelasElemMix->id,
            'level_id' => $lvlElem1->id,
            'jadwal_id' => $this->jdw2->id,
            'tgl_masuk' => now()->subDays(3),
            'lama_menunggu' => 3,
            'status' => 'Menunggu',
        ]);

        $sawMix = $wlService->getSawComparisonForKelas($kelasElemMix->id);
        $this->assertEquals(0.40, $sawMix['weights']['C1']);
        $this->assertEquals(0.35, $sawMix['weights']['C2']);
        $this->assertEquals(0.25, $sawMix['weights']['C3']);
        $this->assertCount(1, $sawMix['tracks'][WaitingListService::JALUR_SISWA_BARU]);
        $this->assertCount(1, $sawMix['tracks'][WaitingListService::JALUR_PERNAH_KURSUS]);
        $this->assertSame((int) $wlBaru->id, (int) $sawMix['tracks'][WaitingListService::JALUR_SISWA_BARU][0]['wl_id']);
        $this->assertSame((int) $wlPriorEl->id, (int) $sawMix['tracks'][WaitingListService::JALUR_PERNAH_KURSUS][0]['wl_id']);
    }
}
