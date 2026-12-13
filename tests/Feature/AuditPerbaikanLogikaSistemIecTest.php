<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\AccountRecoveryToken;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranStatusHistory;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\RekeningResmi;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditPerbaikanLogikaSistemIecTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlChild1;
    private Level $lvlElem1;
    private Level $lvlInter1;
    private Level $lvlConv1;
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
            'username' => 'owner_audit',
            'email' => 'owner.audit@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_audit',
            'email' => 'admin.audit@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlChild1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);
        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);

        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00â€“16.30',
        ]);
        $this->jdw2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu 16.30â€“18.00',
        ]);
    }

    private function createStudentAccount(
        string $username,
        string $nama,
        string $wa,
        string $jenjang = 'SMA',
        string $riwayat = 'Belum pernah',
        bool $consent = true,
        ?int $levelId = null,
        ?int $kelasId = null,
        bool $placedByOwner = false,
        string $status = 'Menunggu Penempatan Owner',
        ?string $statusAlur = null
    ): array {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => $wa,
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => $wa,
            'whatsapp_consent' => $consent,
            'whatsapp_consent_at' => $consent ? now() : null,
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'level_id' => $levelId,
            'jadwal_id' => $this->jdw1->id,
            'kelas_id' => $kelasId,
            'penempatan_oleh_owner' => $placedByOwner,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => $status,
            'status_alur' => $statusAlur ?? Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    /**
     * B.1 & B.7: Multi-user WhatsApp (Andin, Siswa 2, Siswa Baru) + ubah nomor WA terisolasi per siswa.
     */
    public function test_b1_and_b7_multi_user_whatsapp_delivery_and_isolated_phone_update(): void
    {
        config(['whatsapp.fonnte_token' => 'test-fonnte-token']);
        $sentTargets = [];

        Http::fake([
            'https://api.fonnte.com/send' => function ($request) use (&$sentTargets) {
                $sentTargets[] = $request['target'];
                return Http::response(['status' => true, 'id' => ['fnt-' . count($sentTargets)]], 200);
            },
        ]);

        $kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$uAndin, $sAndin, $pAndin] = $this->createStudentAccount('andin', 'Andin', '081200001111', 'SMA', 'Belum pernah', true, $this->lvlElem1->id, $kelas->id, true);
        [$uSiswa2, $sSiswa2, $pSiswa2] = $this->createStudentAccount('siswa_dua', 'Siswa Kedua', '081200002222', 'SMP', 'Belum pernah', true, $this->lvlElem1->id, $kelas->id, true);
        [$uBaru, $sBaru, $pBaru] = $this->createStudentAccount('siswa_baru', 'Siswa Baru', '081200003333', 'Umum', 'Belum pernah', true, $this->lvlElem1->id, $kelas->id, true);

        $waService = app(WhatsAppService::class);

        // 1. Kirim WA ke ketiga siswa berbeda -> ketiganya sukses ke nomor masing-masing
        $n1 = $waService->queuePlacementNotification($pAndin);
        $n2 = $waService->queuePlacementNotification($pSiswa2);
        $n3 = $waService->queuePlacementNotification($pBaru);

        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n1->status_pengiriman);
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n2->status_pengiriman);
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n3->status_pengiriman);
        $this->assertSame(['6281200001111', '6281200002222', '6281200003333'], $sentTargets);

        // 2. Validasi format nomor WA ditolak jika tidak valid
        $this->actingAs($uSiswa2)->post(route('account.settings.whatsapp.update'), [
            'no_whatsapp' => '12345',
        ])->assertSessionHasErrors('no_whatsapp');

        // 3. Siswa 2 mengubah nomor WA -> hanya data Siswa 2 yang berubah; Andin & Siswa Baru utuh!
        $this->actingAs($uSiswa2)->post(route('account.settings.whatsapp.update'), [
            'no_whatsapp' => '081399998888',
        ])->assertSessionHas('success');

        $this->assertSame('081399998888', $sSiswa2->fresh()->no_whatsapp);
        $this->assertSame('081399998888', $uSiswa2->fresh()->no_whatsapp);
        $this->assertSame('081200001111', $sAndin->fresh()->no_whatsapp);
        $this->assertSame('081200003333', $sBaru->fresh()->no_whatsapp);

        // 4. Pengiriman berikutnya ke Siswa 2 WAJIB menggunakan nomor terbaru 6281399998888
        $n2Confirm = $waService->queueConfirmationNotification($pSiswa2->fresh(), 901);
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n2Confirm->status_pengiriman);
        $this->assertSame('6281399998888', $n2Confirm->nomor_tujuan);
        $this->assertSame('6281399998888', end($sentTargets));
    }

    /**
     * B.2: Email & Lupa Password â€” From fallback valid, token aman TTL 30m, hash bcrypt,
     * serta penanganan jelas untuk email tidak ditemukan & gagal kirim.
     */
    public function test_b2_email_and_password_reset_flow_and_error_handling(): void
    {
        $this->assertNotEmpty(config('mail.from.address'));

        Mail::fake();

        [$uSiswa] = $this->createStudentAccount('reset_user', 'Siswa Reset', '081244445555');
        // Sengaja belum verifikasi email (email_verified_at = null) -> tetap bisa reset password
        $this->assertNull($uSiswa->email_verified_at);

        // 1. Email tidak ditemukan -> tampil error jelas
        $this->post(route('account.recovery.password'), [
            'email' => 'tidak.ada@iec.test',
        ])->assertSessionHasErrors('email');

        // 2. Email valid terdaftar -> kirim PasswordResetMail + buat token SHA-256 dengan TTL
        $capturedUrl = null;
        $this->post(route('account.recovery.password'), [
            'email' => $uSiswa->email,
        ])->assertSessionHas('success');

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($uSiswa, &$capturedUrl) {
            $capturedUrl = $mail->resetUrl;
            return $mail->hasTo($uSiswa->email);
        });

        $this->assertNotNull($capturedUrl);
        $tokenRow = AccountRecoveryToken::where('user_id', $uSiswa->id)
            ->where('type', AccountRecoveryToken::TYPE_PASSWORD_RESET)
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue($tokenRow->expires_at->isFuture());

        // 3. Reset password menggunakan token -> tersimpan dalam bentuk hash bcrypt & login berhasil
        $rawToken = basename(parse_url($capturedUrl, PHP_URL_PATH));
        $this->post(route('account.recovery.reset.submit', ['token' => $rawToken]), [
            'password' => 'SandiBaru#2026',
            'password_confirmation' => 'SandiBaru#2026',
        ])->assertRedirect(route('iec.login'))->assertSessionHas('success');

        $uSiswa->refresh();
        $this->assertNotSame('SandiBaru#2026', $uSiswa->password);
        $this->assertTrue(Hash::check('SandiBaru#2026', $uSiswa->password));

        // 4. Token yang sudah dipakai tidak dapat digunakan ulang
        $this->get(route('account.recovery.reset.form', ['token' => $rawToken]))
            ->assertRedirect(route('account.recovery', ['tab' => 'password']))
            ->assertSessionHasErrors('token');
    }

    /**
     * B.3: Sinkronisasi Hasil Tes & Penempatan Owner â€” keputusan Intermediate Level 1 TIDAK boleh kembali ke Elementary.
     */
    public function test_b3_owner_placement_decision_syncs_across_student_and_admin_without_elementary_fallback(): void
    {
        // Kelas aktif untuk Elementary (lama) dan Intermediate (keputusan Owner)
        $kelasElem = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss E',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        $kelasInter = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr. Inter',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Siswa Pernah kursus yang sebelumnya sempat punya relasi Elementary stale di waiting_list
        [$uPernah, , $pPernah] = $this->createStudentAccount('siswa_inter', 'Rani Pernah', '081255556666', 'SMA', 'Pernah', true, null, null, false);
        WaitingList::create([
            'pendaftaran_id' => $pPernah->id,
            'kelas_id' => $kelasElem->id,
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'tgl_masuk' => now(),
            'lama_menunggu' => 1,
            'status' => 'Menunggu',
        ]);

        // Owner memutuskan Intermediate Level 1 (meski total_nilai = 45 -> tidak boleh ditimpa rumus Elementary!)
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pPernah->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 45,
            'catatan_owner' => 'Hasil wawancara langsung cocok Intermediate Level 1.',
        ])->assertRedirect(route('owner.tes-penempatan'))->assertSessionHas('success');

        $freshP = $pPernah->fresh();
        $this->assertSame($this->lvlInter1->id, (int) $freshP->level_id);
        $this->assertSame($kelasInter->id, (int) $freshP->kelas_id);

        // WaitingList stale juga ikut tersinkron ke Intermediate Level 1
        $wl = WaitingList::where('pendaftaran_id', $pPernah->id)->firstOrFail();
        $this->assertSame($this->lvlInter1->id, (int) $wl->level_id);
        $this->assertSame($kelasInter->id, (int) $wl->kelas_id);

        // Dashboard Siswa, Penawaran Jadwal, Informasi Kelas, & Admin Calon Siswa SEMUA menampilkan Intermediate Level 1
        $this->actingAs($uPernah)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Intermediate')
            ->assertSee('Level 1');

        $this->actingAs($uPernah)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Intermediate')
            ->assertSee('Level 1');

        $this->actingAs($uPernah)->get(route('siswa.informasi-kelas'))
            ->assertOk()
            ->assertSee('Intermediate Level 1');

        $this->actingAs($this->admin)->get(route('admin.calon-siswa'))
            ->assertOk()
            ->assertSee('Rani Pernah')
            ->assertSee('Intermediate');
    }

    /**
     * B.4 & B.5: Hak Akses Keuangan Eksklusif Owner (Admin 403), Verifikasi Pembayaran Owner,
     * Anti Double-Verify, dan Riwayat Perubahan Status Pembayaran.
     */
    public function test_b4_and_b5_owner_financial_rbac_payment_verification_anti_double_verify_and_history(): void
    {
        Storage::fake('local');

        $kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$uSiswa, , $pSiswa] = $this->createStudentAccount(
            'siswa_bayar',
            'Dian Bayar',
            '081266667777',
            'SMA',
            'Belum pernah',
            true,
            $this->lvlElem1->id,
            $kelas->id,
            true,
            'Menunggu Pembayaran DP',
            Pendaftaran::STATUS_ALUR_MENUNGGU_DP
        );

        // 1. RBAC: Admin & Siswa DITOLAK 403 untuk pengelolaan rekening, QRIS, dan verifikasi pembayaran
        $this->actingAs($this->admin)->get(route('owner.keuangan.rekening'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('owner.keuangan.rekening.simpan'), [
            'nama_bank' => 'BRI',
            'nama_pemilik' => 'IEC',
            'nomor_rekening' => '1234567890',
        ])->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.pengaturan-qris'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('akses');
        $this->actingAs($this->admin)->post(route('admin.pengaturan-qris.toggle'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pSiswa->id), [
            'keputusan' => 'valid',
        ])->assertForbidden();
        $this->actingAs($uSiswa)->post(route('owner.verifikasi-pembayaran.proses', $pSiswa->id), [
            'keputusan' => 'valid',
        ])->assertForbidden();

        // 2. Owner menyimpan Rekening Resmi -> langsung terbaca di RekeningResmi::activeBankSettings()
        $this->actingAs($this->owner)->post(route('owner.keuangan.rekening.simpan'), [
            'nama_bank' => 'Bank BSI',
            'nama_pemilik' => 'International English Course',
            'nomor_rekening' => '7123456789',
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $activeBank = RekeningResmi::activeBankSettings();
        $this->assertSame('Bank BSI', $activeBank['name']);
        $this->assertSame('7123456789', $activeBank['account_number']);

        // 3. Siswa unggah bukti pembayaran DP pertama
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->createWithContent('dp1.jpg', file_get_contents(public_path('images/hero-1.jpg'))),
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $tx1 = PembayaranTransaksi::where('pendaftaran_id', $pSiswa->id)->latest('id')->firstOrFail();

        // 4. Admin melakukan pemeriksaan administratif: tolak bukti pertama (Perlu Perbaikan) -> siswa bisa unggah ulang
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pSiswa->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Foto buram, silakan unggah ulang lebih jelas.',
            'transaksi_id' => $tx1->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $this->assertSame('Perlu Perbaikan', $pSiswa->fresh()->status_pembayaran);

        // 5. Siswa unggah ulang bukti pembayaran DP kedua
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->createWithContent('dp2.jpg', file_get_contents(public_path('images/hero-1.jpg'))),
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $tx2 = PembayaranTransaksi::where('pendaftaran_id', $pSiswa->id)->latest('id')->firstOrFail();

        // 5b. Admin meneruskan bukti kedua yang sesuai kepada Owner (Menunggu Konfirmasi Owner)
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pSiswa->id), [
            'keputusan' => 'teruskan_owner',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        // 6. Owner mengonfirmasi penerimaan dana bukti kedua -> Terverifikasi & tersinkron ke Dashboard Siswa
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $pSiswa->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertSame('Terverifikasi', $pSiswa->fresh()->status_pembayaran);
        $this->assertSame(Pendaftaran::STATUS_ALUR_WAITING_LIST, $pSiswa->fresh()->status_alur);
        $this->actingAs($uSiswa)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('DP Terverifikasi');

        // 7. Anti Double-Verify: Owner mencoba memverifikasi ulang tx2 yang sudah Terverifikasi -> DITOLAK!
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $pSiswa->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $tx2->id,
        ])->assertSessionHasErrors('verifikasi');

        // 8. Riwayat perubahan status pembayaran tercatat lengkap (5 transisi 2-tahap)
        $histories = PembayaranStatusHistory::where('pendaftaran_id', $pSiswa->id)->orderBy('id')->get();
        $this->assertCount(5, $histories);
        $this->assertSame(
            ['Menunggu Pemeriksaan Admin', 'Perlu Perbaikan', 'Menunggu Pemeriksaan Admin', 'Menunggu Konfirmasi Owner', 'Terverifikasi'],
            $histories->pluck('status_baru')->all()
        );
    }

    /**
     * B.6: Aturan Pembukaan Kelas â€” minimal 5 siswa berlaku konsisten di Owner (buka-baru & buka-kelompok) dan Admin (data-kelas).
     */
    public function test_b6_class_opening_minimum_five_students_enforced_consistently(): void
    {
        // Siapkan hanya 4 siswa peminat (kurang dari minimal 5)
        for ($i = 1; $i <= 4; $i++) {
            $this->createStudentAccount(
                'peminat_' . $i,
                'Peminat ' . $i,
                '08127777000' . $i,
                'SD',
                'Belum pernah',
                true,
                $this->lvlChild1->id,
                null,
                true,
                'Menunggu Pembukaan Kelas',
                Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS
            );
        }

        // 1. Owner buka-kelompok dengan 4 siswa -> DITOLAK
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlChild1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Ana',
        ])->assertSessionHasErrors('kelas');

        // 2. Owner buka-baru dengan 4 siswa -> DITOLAK (tidak bisa bypass!)
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlChild1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Ana',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertSessionHasErrors('kelas');

        // 3. Admin mencoba membuat kelompok kelas lewat admin.data-kelas.store -> DITOLAK 403 (wewenang eksklusif Owner)
        $this->actingAs($this->admin)->post(route('admin.data-kelas.store'), [
            'level_id' => $this->lvlChild1->id,
            'jadwal_id' => $this->jdw1->id,
            'kuota' => 13,
        ])->assertForbidden();

        $this->assertSame(0, Kelas::where('level_id', $this->lvlChild1->id)->count());

        // 4. Tambah siswa ke-5 -> sekarang memenuhi minimal 5 siswa -> Owner berhasil membuka kelas!
        $this->createStudentAccount(
            'peminat_5',
            'Peminat 5',
            '081277770005',
            'SD',
            'Belum pernah',
            true,
            $this->lvlChild1->id,
            null,
            true,
            'Menunggu Pembukaan Kelas',
            Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS
        );

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlChild1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Ana',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertSessionHas('success');

        $this->assertSame(1, Kelas::where('level_id', $this->lvlChild1->id)->count());
    }

    /**
     * Skenario 10 siswa memperebutkan 4 slot tersisa: SAW memilih 4 nilai tertinggi untuk dipanggil WA & bayar DP,
     * 6 sisanya tetap menunggu tanpa spam WA, dan jika 1 siswa kedaluwarsa 48 jam -> otomatis digantikan nilai SAW tertinggi ke-5!
     */
    public function test_saw_selects_top_slots_and_replaces_expired_dp_with_next_highest_saw(): void
    {
        config(['whatsapp.fonnte_token' => 'test-fonnte-saw']);
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['ok']], 200)]);

        // Kelas aktif dengan 9 siswa -> tersisa tepat 4 slot menuju kapasitas 13
        $kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 9,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // 10 peminat dengan lama menunggu acak (hari lalu: 2, 18, 5, 25, 1, 14, 20, 8, 12, 3)
        // 4 teratas SAW seharusnya: 25 hari, 20 hari, 18 hari, 14 hari; peringkat ke-5: 12 hari
        $daysAgoList = [2, 18, 5, 25, 1, 14, 20, 8, 12, 3];
        $pendaftaransByDays = [];

        foreach ($daysAgoList as $idx => $daysAgo) {
            [, , $p] = $this->createStudentAccount(
                'saw_cand_' . $idx,
                'Kandidat ' . $daysAgo . ' Hari',
                '0812900000' . str_pad((string) $idx, 2, '0', STR_PAD_LEFT),
                'SMA',
                'Belum pernah',
                true,
                $this->lvlElem1->id,
                null,
                true,
                'Menunggu Pembukaan Kelas',
                Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS
            );
            $p->update(['tgl_daftar' => now()->subDays($daysAgo)]);
            WaitingList::create([
                'pendaftaran_id' => $p->id,
                'kelas_id' => null,
                'level_id' => $this->lvlElem1->id,
                'jadwal_id' => $this->jdw1->id,
                'waiting_list_type' => WaitingList::TYPE_PEMBUKAAN_KELAS,
                'tgl_masuk' => now()->subDays($daysAgo),
                'lama_menunggu' => $daysAgo,
                'status' => 'Menunggu Pembukaan Kelas',
            ]);
            $pendaftaransByDays[$daysAgo] = $p;
        }

        $aturanService = app(AturanPembukaanService::class);
        $calledCount = $aturanService->linkWaitingStudentsToNewClass($kelas);

        // Hanya 4 kandidat SAW teratas yang dipanggil (bukan 10-10nya!)
        $this->assertSame(4, $calledCount);
        foreach ([25, 20, 18, 14] as $topDays) {
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pendaftaransByDays[$topDays]->fresh()->status_alur);
        }
        foreach ([12, 8, 5, 3, 2, 1] as $waitingDays) {
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $pendaftaransByDays[$waitingDays]->fresh()->status_alur);
        }
        $this->assertSame(4, WhatsappNotification::count());

        // Simulasikan kandidat 25 hari tidak bayar DP hingga lewat 48 jam -> jalankan scheduler kedaluwarsa
        $pendaftaransByDays[25]->update(['batas_waktu_dp_at' => now()->subMinutes(10)]);
        $this->artisan('iec:proses-kedaluwarsa')->assertSuccessful();

        // Kandidat 25 hari menjadi kedaluwarsa, dan kandidat 12 hari (peringkat SAW ke-5) OTOMATIS menggantikan!
        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pendaftaransByDays[25]->fresh()->status_alur);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pendaftaransByDays[12]->fresh()->status_alur);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $pendaftaransByDays[8]->fresh()->status_alur);
        $this->assertSame(5, WhatsappNotification::count());
    }
}
