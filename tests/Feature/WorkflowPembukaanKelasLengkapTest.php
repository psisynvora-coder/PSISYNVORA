<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\NotifikasiAdmin;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkflowPembukaanKelasLengkapTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlElem1;
    private Jadwal $jdw1;
    private Jadwal $jdw2;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_wf',
            'email' => 'owner.wf@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_wf',
            'email' => 'admin.wf@iec.test',
            'no_whatsapp' => '081299998888',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Senin / Rabu / Jumat (16.30 â€“ 18.00 WITA)',
        ]);
        $this->jdw2 = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:30',
            'deskripsi' => 'Selasa / Kamis / Sabtu (19.00 â€“ 20.30 WITA)',
        ]);

        // Kriteria SAW standar (tidak diubah rumus/bobotnya)
        DB::table('kriteria_saws')->insert([
            ['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function createStudent(string $username, string $nama, ?string $tglDaftar = null, bool $consent = true): array
    {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => '0812' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'whatsapp_consent' => $consent,
            'whatsapp_consent_at' => $consent ? now() : null,
            'jenjang_pendidikan' => 'SMA/SMK',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => $tglDaftar ?? now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'tgl_daftar' => $tglDaftar ?? now()->toDateString(),
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_alur_a_dp_verified_enters_waiting_list_and_saw_c1_uses_tgl_daftar(): void
    {
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['fnt-1']], 200)]);

        $kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $wlService = app(WaitingListService::class);

        // Siswa 1 mendaftar 20 hari lalu, tapi bayar DP belakangan
        [, , $p1] = $this->createStudent('s_lama', 'Siswa Daftar Lama', now()->subDays(20)->toDateString());
        // Siswa 2 mendaftar 2 hari lalu, bayar DP lebih dulu
        [, , $p2] = $this->createStudent('s_baru', 'Siswa Daftar Baru', now()->subDays(2)->toDateString());

        $wlService->assignPlacementByOwner($p2, $kelas);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p2->fresh()->status_alur);
        $wlService->submitPaymentProof($p2->fresh(), 'bukti/p2.jpg', 'QRIS', 'DP');
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP, $p2->fresh()->status_alur);
        $wlService->verifyPaymentByAdmin($p2->fresh(), true, 'OK', $this->admin->id);
        $this->assertSame(Pendaftaran::STATUS_ALUR_WAITING_LIST, $p2->fresh()->status_alur);

        $wlService->assignPlacementByOwner($p1, $kelas);
        $wlService->submitPaymentProof($p1->fresh(), 'bukti/p1.jpg', 'Tunai', 'DP');
        $wlService->verifyPaymentByAdmin($p1->fresh(), true, 'OK', $this->admin->id);
        $this->assertSame(Pendaftaran::STATUS_ALUR_WAITING_LIST, $p1->fresh()->status_alur);

        $sawResults = $wlService->computeSawForKelas($kelas->id);
        $this->assertCount(2, $sawResults);
        $wl1 = WaitingList::where('pendaftaran_id', $p1->id)->firstOrFail();
        $wl2 = WaitingList::where('pendaftaran_id', $p2->id)->firstOrFail();
        // Siswa yang daftar 20 hari lalu HARUS ranking 1 (C1 dihitung dari tgl_daftar, bukan tanggal bayar DP)
        $this->assertSame(1, $sawResults[$wl1->id]['ranking']);
        $this->assertSame(2, $sawResults[$wl2->id]['ranking']);
        $this->assertGreaterThan($sawResults[$wl2->id]['skor_saw'], $sawResults[$wl1->id]['skor_saw']);
    }

    public function test_alur_b_ui_hides_dp_and_queue_and_allows_schedule_change_or_cancel(): void
    {
        $kelasAktifLain = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr Budi',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subDays(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Siswa 1 memilih tunggu kelas dibuka -> dashboard tampil teks persis & sidebar sembunyikan Pembayaran DP & Posisi Antrean
        [$u1, , $p1] = $this->createStudent('s_tunggu', 'Siswa Tunggu');
        $aturanService = app(AturanPembukaanService::class);
        $aturanService->processOneStepStudentScheduleChoice($p1, 'tunggu_kelas');

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $p1->fresh()->status_alur);
        $this->actingAs($u1)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Kelas pilihanmu belum dibuka. Kamu belum perlu bayar DP. Kami akan mengabari lewat WhatsApp dan Notifikasi.')
            ->assertDontSee(route('siswa.pembayaran'), false)
            ->assertDontSee(route('siswa.posisi-antrean'), false);

        // Kasus tepi: Siswa mengubah pilihan jadwal saat menunggu_pembukaan_kelas -> pindah ke jadwal aktif lain
        $this->actingAs($u1)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasAktifLain->id,
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p1->fresh()->status_alur);
        $this->assertSame((int) $kelasAktifLain->id, (int) $p1->fresh()->kelas_id);

        // Siswa 2 memilih batalkan pendaftaran dengan alasan kosong (opsional)
        [$u2, , $p2] = $this->createStudent('s_batal', 'Siswa Batal');
        $this->actingAs($u2)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
            'alasan_pembatalan' => '',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $p2->fresh()->status_alur);
        $this->assertNull($p2->fresh()->alasan_pembatalan);
    }

    public function test_owner_open_group_rbac_rule_based_double_click_wa_failure_and_closed_before_dp(): void
    {
        // Simulasikan Fonnte gagal (HTTP 500) -> tidak boleh membatalkan pembukaan kelas / perubahan status!
        config(['whatsapp.fonnte_token' => 'test-token-fail']);
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'Gateway error'], 500)]);

        $aturanService = app(AturanPembukaanService::class);
        $aturanService->saveRules(['min_siswa' => 5, 'max_siswa' => 13]);
        $students = [];
        for ($i = 1; $i <= 4; $i++) {
            [$u, $s, $p] = $this->createStudent("peminat_{$i}", "Peminat {$i}");
            $aturanService->processOneStepStudentScheduleChoice($p, 'tunggu_kelas');
            $students[] = [$u, $s, $p];
        }

        // 1. RBAC: Admin & Siswa mencoba buka kelompok via URL langsung -> 403 Forbidden
        $this->actingAs($this->admin)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
        ])->assertForbidden();

        $this->actingAs($students[0][0])->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
        ])->assertForbidden();

        // 2. Kasus tepi: 4 maupun 5 peminat belum bayar DP dicoba dibuka langsung oleh Owner -> ditolak!
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHasErrors('kelas');

        // Tambah peminat ke-5 (masih Opsi B tanpa DP) -> tetap belum layak dibuka langsung!
        [$u5, $s5, $p5] = $this->createStudent('peminat_5', 'Peminat 5');
        $aturanService->processOneStepStudentScheduleChoice($p5, 'tunggu_kelas');
        $students[] = [$u5, $s5, $p5];

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHasErrors('kelas');
        $this->assertSame(0, Kelas::count());

        // 3. Tahap A: Owner buka periode konfirmasi 48 jam -> siswa konfirmasi -> bayar DP -> Admin verifikasi
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHas('success');

        foreach ($students as [$u, , $p]) {
            $fresh = $p->fresh();
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN, $fresh->status_alur);
            $this->assertTrue((bool) $fresh->sumber_dp_pembukaan_kelas);

            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'));

            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p->fresh()->status_alur);
            $this->assertNotNull($p->fresh()->batas_waktu_dp_at);

            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $p->id), [
                'jenis_pembayaran' => 'DP',
                'konfirmasi_tunai_diterima' => '1',
            ])->assertSessionHas('success');

            $this->assertSame('Terverifikasi', $p->fresh()->status_pembayaran);
        }

        // Notifikasi WA saat periode 48 jam (termasuk kegagalan gateway yang tercatat tanpa menggagalkan proses)
        $this->assertSame(5, WhatsappNotification::count());
        $this->assertSame(5, WhatsappNotification::where('status_pengiriman', WhatsappNotification::STATUS_GAGAL)->count());

        // 4. Tahap B: Owner tekan "Resmikan / Buka Kelas" pertama kali -> sukses walau WA gagal
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sari',
        ])->assertSessionHas('success');

        $this->assertSame(1, Kelas::count());
        $openedClass = Kelas::firstOrFail();

        // Semua 5 siswa DP terverifikasi terhubung ke kelas baru dalam status Waiting List (Menunggu untuk SAW)
        foreach ($students as [, , $p]) {
            $fresh = $p->fresh();
            $this->assertSame($openedClass->id, (int) $fresh->kelas_id);
            $this->assertSame(Pendaftaran::STATUS_ALUR_WAITING_LIST, $fresh->status_alur);
            $this->assertSame(
                'Menunggu',
                WaitingList::where('pendaftaran_id', $p->id)->value('status')
            );
        }

        // 5. Kasus tepi: Owner klik "Buka kelas" KEDUA kali -> tidak ada kelas ganda!
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sari',
        ])->assertSessionHas('success');

        $this->assertSame(1, Kelas::count());

        // 6. Kasus tepi: Siswa baru yang ditempatkan ke kelas lalu kelas ditutup sebelum bayar DP -> upload DP ditolak!
        [$uClosed, , $pClosed] = $this->createStudent('s_closed_dp', 'Siswa Kelas Tutup');
        app(WaitingListService::class)->assignPlacementByOwner($pClosed, $openedClass);
        $openedClass->update(['status' => 'Ditutup']);
        $this->expectException(\InvalidArgumentException::class);
        app(WaitingListService::class)->submitPaymentProof($pClosed->fresh(), 'bukti/closed.jpg', 'QRIS', 'DP');
    }

    public function test_scheduler_reminder_expiry_and_admin_resend_dp(): void
    {
        config(['whatsapp.fonnte_token' => 'test-token-ok']);
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['fnt-ok']], 200)]);

        // 1. Pengingat <= 12 jam untuk pilihan A/B/C
        [, , $pReminder] = $this->createStudent('s_remind', 'Siswa Pengingat');
        $pReminder->update([
            'penempatan_oleh_owner' => true,
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            'batas_waktu_pilihan_at' => now()->addHours(6),
            'pengingat_pilihan_sent_at' => null,
        ]);

        // 2. Pilihan A/B/C lewat batas -> kedaluwarsa
        [, , $pChoiceExp] = $this->createStudent('s_ch_exp', 'Siswa Pilihan Exp');
        $pChoiceExp->update([
            'penempatan_oleh_owner' => true,
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            'batas_waktu_pilihan_at' => now()->subMinutes(10),
        ]);

        // 3. Bayar DP lewat batas -> kedaluwarsa (TIDAK dihitung syarat min 5 sampai Admin kirim ulang!)
        $kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'periode_mulai' => now()->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        [, , $pDpExp] = $this->createStudent('s_dp_exp', 'Siswa DP Exp');
        $pDpExp->update([
            'penempatan_oleh_owner' => true,
            'kelas_id' => $kelas->id,
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
            'batas_waktu_dp_at' => now()->subMinutes(10),
            'sumber_dp_pembukaan_kelas' => true,
        ]);

        Artisan::call('iec:proses-kedaluwarsa');

        $this->assertNotNull($pReminder->fresh()->pengingat_pilihan_sent_at);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $pReminder->fresh()->status_alur);
        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pChoiceExp->fresh()->status_alur);
        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pDpExp->fresh()->status_alur);

        // Pastikan siswa kedaluwarsa TIDAK dihitung sebagai peminat syarat minimal 5
        $eval = app(AturanPembukaanService::class)->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw1->id);
        $this->assertSame(0, $eval['jumlah_peminat']);

        // Admin klik Kirim Ulang Notifikasi -> status kembali menunggu_dp dengan batas waktu baru
        $this->actingAs($this->admin)
            ->post(route('admin.waiting-list.kirim-ulang-dp', $pDpExp->id))
            ->assertSessionHas('success');

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pDpExp->fresh()->status_alur);
        $this->assertTrue($pDpExp->fresh()->batas_waktu_dp_at->isFuture());

        // Uji helper percepat batas waktu (Laragon local testing)
        $exit = Artisan::call('iec:percepat-batas-waktu', [
            'pendaftaran_id' => $pDpExp->id,
            '--menit' => -5,
        ]);
        $this->assertSame(0, $exit);
        $this->assertTrue($pDpExp->fresh()->batas_waktu_dp_at->isPast());
    }

    public function test_admin_dashboard_shows_empty_tasks_message_and_owner_can_update_timeout_settings(): void
    {
        // Admin dashboard saat semua tugas = 0 -> tampil "Tidak ada tugas saat ini"
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada tugas saat ini');

        // Owner ubah pengaturan batas waktu (24 jam & 72 jam)
        $this->actingAs($this->owner)->post(route('owner.aturan.save'), [
            'min_siswa' => 5,
            'max_siswa' => 13,
            'prasyarat_periode_selesai' => 1,
            'prasyarat_ujian_terlaksana' => 1,
            'batas_waktu_pilihan_jam' => 24,
            'batas_waktu_dp_jam' => 72,
        ])->assertRedirect(route('owner.aturan'));

        $rules = app(AturanPembukaanService::class)->getRules();
        $this->assertSame(24, $rules['batas_waktu_pilihan_jam']);
        $this->assertSame(72, $rules['batas_waktu_dp_jam']);
    }
}
