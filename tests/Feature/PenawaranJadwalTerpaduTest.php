<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\AturanPembukaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PenawaranJadwalTerpaduTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Level $lvlConv1;
    private Level $lvlElem1;
    private Jadwal $jdw1;
    private Jadwal $jdw2;
    private Jadwal $jdw3;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = $this->makeUser('Owner', 'owner_pj');
        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);
        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);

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
        $this->jdw3 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Sen/Rab/Jum 19.00–20.30',
        ]);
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

    private function makeStudentPendaftaran(string $username, string $nama, string $jenjang, string $riwayat, Jadwal $preferredJadwal): array
    {
        $user = $this->makeUser('Siswa', $username);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'whatsapp_consent' => true,
            'whatsapp_consent_at' => now(),
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'level_id' => null,
            'jadwal_id' => $preferredJadwal->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_scenario_1_preferred_schedule_available_assigns_directly_without_repeated_offers(): void
    {
        $openConv1 = Kelas::create([
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        [$user, $siswa, $p] = $this->makeStudentPendaftaran('siswa_s1', 'Andi S1', 'SMA', 'Pernah', $this->jdw1);

        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p->id), [
            'total_nilai' => 80,
            'jadwal_id' => $this->jdw1->id,
        ])->assertRedirect(route('owner.aturan'))->assertSessionHas('success');

        $tes = TesPenempatan::where('pendaftaran_id', $p->id)->firstOrFail();
        $this->assertSame('Tersedia', $tes->status_jadwal_awal);
        // Aturan IEC: menyimpan tes tidak otomatis dianggap penawaran terkirim atau langsung membayar DP
        $this->assertSame(TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN, $tes->keputusan_siswa);
        $this->assertSame('Menunggu Penawaran Jadwal', $p->fresh()->status);

        // Owner mengirim penawaran konfirmasi jadwal awal -> lalu siswa menyetujui keikutsertaan
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $openConv1->id,
        ])->assertSessionHas('success');
        $this->assertSame('Menunggu Konfirmasi Siswa', $p->fresh()->status);

        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $openConv1->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $tes->refresh();
        $this->assertSame(TesPenempatan::KEPUTUSAN_OTOMATIS_TERSEDIA, $tes->keputusan_siswa);
        $this->assertSame($openConv1->id, (int) $tes->kelas_id);
        $this->assertSame('Menunggu Pembayaran DP', $p->fresh()->status);
    }

    public function test_scenarios_2_3_4_7_8_alternatives_only_same_level_wa_log_quota_recheck_and_one_time_lock(): void
    {
        // Preferred jdw1 is FULL (13/13) for Conversation Level 1
        Kelas::create([
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Penuh',
        ]);

        // Alternative jdw2 is AVAILABLE for Conversation Level 1
        $altConvJdw2 = Kelas::create([
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 6,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // Unrelated Elementary Level 1 on jdw3 must NEVER appear as alternative for Conversation Level 1
        Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw3->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        [$user, $siswa, $p] = $this->makeStudentPendaftaran('siswa_s2', 'Budi S2', 'SMA', 'Pernah', $this->jdw1);

        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p->id), [
            'total_nilai' => 82,
            'jadwal_id' => $this->jdw1->id,
        ])->assertRedirect(route('owner.aturan'));

        // Sebelum Owner kirim penawaran: status adalah Menunggu Penawaran Jadwal
        $tes = TesPenempatan::where('pendaftaran_id', $p->id)->firstOrFail();
        $this->assertSame('Penuh', $tes->status_jadwal_awal);
        $this->assertSame(TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN, $tes->keputusan_siswa);
        $this->assertSame('Menunggu Penawaran Jadwal', $p->fresh()->status);

        // Owner mengirim penawaran alternatif Conversation Level 1 -> Scenario 3 & 7: Menunggu Konfirmasi Siswa + WhatsApp logged
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $altConvJdw2->id,
        ])->assertSessionHas('success');

        $tes->refresh();
        $this->assertSame(TesPenempatan::KEPUTUSAN_MENUNGGU, $tes->keputusan_siswa);
        $this->assertSame('Menunggu Konfirmasi Siswa', $p->fresh()->status);
        $this->assertSame(1, WhatsappNotification::where('pendaftaran_id', $p->id)->count());

        // Scenario 2: Portal shows ONLY Conversation Level 1 alternative (jdw2), NOT Elementary (jdw3)
        $resp = $this->actingAs($user)->get(route('siswa.penawaran-jadwal'))->assertOk();
        $resp->assertSee('Budi S2');
        $resp->assertSee('82');
        $resp->assertSee('Conversation');
        $resp->assertSee('16:30');
        $resp->assertDontSee('Sen/Rab/Jum 19.00–20.30');

        // Scenario 8: Alternative becomes FULL right before confirmation -> rejected & decision NOT locked
        $altConvJdw2->update(['jumlah_siswa' => 13, 'status' => 'Penuh']);
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $altConvJdw2->id,
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHasErrors('penawaran');
        $this->assertNull($tes->fresh()->keputusan_siswa_at);

        // Reopen slot -> Scenario 4: Student chooses Option A -> redirects to payment & locks decision (1-time only)
        $altConvJdw2->update(['jumlah_siswa' => 10, 'status' => 'Dibuka']);
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $altConvJdw2->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $tesLocked = $tes->fresh();
        $this->assertSame(TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF, $tesLocked->keputusan_siswa);
        $this->assertNotNull($tesLocked->keputusan_siswa_at);
        $this->assertSame($this->jdw2->id, (int) $tesLocked->jadwal_akhir_id);

        // Setelah menyetujui jadwal & mengunggah bukti DP -> keputusan terkunci permanen, mengubah keputusan kedua kalinya DITOLAK!
        Storage::fake('local');
        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('dp_lock.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHasErrors('penawaran');
    }

    public function test_scenarios_5_6_9_10_12_wait_cancel_min_five_wa_open_idempotent_and_beginner_filter(): void
    {
        Storage::fake('local');
        $admin = $this->makeUser('Admin', 'admin_pj_s5');

        // Scenario 12: Beginner student excluded from Owner test dropdown
        [$begUser, $begSiswa, $begP] = $this->makeStudentPendaftaran('siswa_pemula12', 'Nur Pemula', 'SMA', 'Belum pernah', $this->jdw1);
        $this->actingAs($this->owner)->get(route('owner.aturan'))
            ->assertOk()
            ->assertDontSee('Nur Pemula');

        // Scenario 6: Option C -> Cancel preserves history and removes from active waiting list
        [$cancelUser, $cancelSiswa, $cancelP] = $this->makeStudentPendaftaran('siswa_batal', 'Citra Batal', 'Umum', 'Pernah', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $cancelP->id), [
            'total_nilai' => 85,
            'jadwal_id' => $this->jdw1->id,
        ])->assertSessionHas('success');
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $cancelP->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');
        $this->actingAs($cancelUser)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');

        $this->assertSame('Dibatalkan oleh Siswa', $cancelP->fresh()->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $cancelP->fresh()->status_alur);
        $this->assertNotNull(TesPenempatan::where('pendaftaran_id', $cancelP->id)->firstOrFail()->dibatalkan_at);
        $this->assertSame(0, WaitingList::where('pendaftaran_id', $cancelP->id)->where('status', '!=', 'Dibatalkan')->count());

        // Scenario 5 & 9: 5 students SMA/SMK choose Option B (wait for initial schedule jdw1 on Conversation Level 1)
        $waitStudents = [];
        for ($i = 1; $i <= 5; $i++) {
            [$u, $s, $p] = $this->makeStudentPendaftaran('siswa_wait_' . $i, 'Siswa Wait ' . $i, $i % 2 === 0 ? 'SMK' : 'SMA', 'Pernah', $this->jdw1);
            $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p->id), [
                'total_nilai' => 80,
                'jadwal_id' => $this->jdw1->id,
            ])->assertSessionHas('success');
            $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
                'mode' => 'kirim_tidak_tersedia',
            ])->assertSessionHas('success');
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.pilih'), [
                'aksi_jadwal' => 'tunggu_kelas',
            ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');
            $waitStudents[] = [$u, $p->fresh()];
        }

        $aturanService = app(AturanPembukaanService::class);
        $evalBeforeDp = $aturanService->evaluateGroupEligibility($this->lvlConv1->id, $this->jdw1->id, null, 'SMA/SMK');
        $this->assertSame(5, (int) $evalBeforeDp['jumlah_peminat']);
        $this->assertFalse($evalBeforeDp['is_layak']); // Wajib periode 48 jam + 5 DP terverifikasi Admin

        // Owner buka periode konfirmasi 48 jam kelompok SMA/SMK -> kelima siswa konfirmasi & Admin verifikasi DP
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHas('success');

        $periode = PeriodePembukaanKelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdw1->id)
            ->where('jenjang_pendidikan', 'SMA/SMK')
            ->latest('id')
            ->firstOrFail();

        foreach ($waitStudents as [$u, $wp]) {
            $this->assertSame(1, WhatsappNotification::where('idempotency_key', 'konfirmasi_periode_48j:periode:' . $periode->id . ':pendaftaran:' . $wp->id)->count());

            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'));

            $this->actingAs($u)->post(route('siswa.pembayaran.submit'), [
                'jenis_pembayaran' => 'DP',
                'metode_pembayaran' => 'Tunai',
                'bukti_pembayaran' => UploadedFile::fake()->create('dp_' . $wp->id . '.jpg', 100, 'image/jpeg'),
            ])->assertRedirect(route('siswa.pembayaran'));

            $tx = PembayaranTransaksi::where('pendaftaran_id', $wp->id)->latest('id')->firstOrFail();
            $this->actingAs($admin)->post(route('admin.verifikasi-pembayaran.proses', $wp->id), [
                'keputusan' => 'valid',
                'transaksi_id' => $tx->id,
            ])->assertSessionHas('success');
        }

        // Scenario 10: Owner opens the awaited SMA/SMK class -> waiting students linked & idempotent WA notification logged ONCE
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $openedClass = Kelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdw1->id)
            ->where('jenjang_pendidikan', 'SMA/SMK')
            ->firstOrFail();

        foreach ($waitStudents as [, $wp]) {
            $wl = WaitingList::where('pendaftaran_id', $wp->id)->firstOrFail();
            $this->assertSame($openedClass->id, (int) $wl->kelas_id);
            $this->assertSame('Menunggu', $wl->status);
        }

        // Calling linkWaitingStudentsToNewClass again must NOT duplicate WhatsApp notifications
        $aturanService->linkWaitingStudentsToNewClass($openedClass);
        $this->assertSame(5, WhatsappNotification::where('idempotency_key', 'like', 'konfirmasi_periode_48j:periode:' . $periode->id . ':%')->count());
    }
}
