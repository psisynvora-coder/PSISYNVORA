<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PendaftaranDanPemilihanKelasSiswaTest extends TestCase
{
    use RefreshDatabase;

    private Level $childrenLvl1;
    private Level $elementaryLvl1;
    private Level $intermediateLvl1;
    private Jadwal $jadwalSenin15;
    private Jadwal $jadwalSelasa16;
    private Jadwal $jadwalSenin19;
    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        $this->childrenLvl1 = Level::create([
            'jenis_kelas' => 'Children',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Children Level 1',
        ]);
        $this->elementaryLvl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Elementary Level 1',
        ]);
        $this->intermediateLvl1 = Level::create([
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Intermediate Level 1',
        ]);

        $this->jadwalSenin15 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00–16.30',
        ]);
        $this->jadwalSelasa16 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu 16.30–18.00',
        ]);
        $this->jadwalSenin19 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 19.00–20.30',
        ]);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_reg_test',
            'email' => 'owner.reg@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_reg_test',
            'email' => 'admin.reg@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');
    }

    private function createLoggedInSiswaUser(string $username, string $name): User
    {
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => '081234567890',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        return $user;
    }

    /**
     * Uji 1, 2, 3, 4: Penempatan otomatis Level 1 sesuai jenjang pendidikan (SD, SMP, SMA, Umum)
     * untuk siswa dengan riwayat_kursus = Belum pernah.
     */
    public function test_1_to_4_beginner_students_auto_assigned_level_1_by_education_level(): void
    {
        $cases = [
            ['jenjang' => 'SD', 'expected_level' => $this->childrenLvl1, 'nama' => 'Siswa SD Baru', 'wa' => '081211110001'],
            ['jenjang' => 'SMP', 'expected_level' => $this->elementaryLvl1, 'nama' => 'Siswa SMP Baru', 'wa' => '081211110002'],
            ['jenjang' => 'SMA', 'expected_level' => $this->elementaryLvl1, 'nama' => 'Siswa SMA Baru', 'wa' => '081211110003'],
            ['jenjang' => 'Umum', 'expected_level' => $this->elementaryLvl1, 'nama' => 'Siswa Umum Baru', 'wa' => '081211110004'],
        ];

        foreach ($cases as $c) {
            $response = $this->post('/pendaftaran', [
                'nama_lengkap' => $c['nama'],
                'no_whatsapp' => $c['wa'],
                'jenjang_pendidikan' => $c['jenjang'],
                'riwayat_kursus' => 'Belum pernah',
                'pilihan_hari' => 'Senin / Rabu / Jumat',
                'pilihan_waktu' => '15.00–16.30',
            ]);

            $response->assertRedirect('/buat-akun');

            $siswa = Siswa::where('nama', $c['nama'])->firstOrFail();
            $pendaftaran = Pendaftaran::where('siswa_id', $siswa->id)->firstOrFail();

            $this->assertSame($c['expected_level']->id, (int) $pendaftaran->level_id, 'Gagal untuk jenjang ' . $c['jenjang']);
            $this->assertSame($this->jadwalSenin15->id, (int) $pendaftaran->jadwal_id);
        }
    }

    /**
     * Uji 5: Siswa baru memilih jadwal yang tersedia -> kelas memenuhi syarat -> lanjut ke konfirmasi Owner
     * (tanpa menentukan ulang Level 1) & Dashboard Siswa menampilkan kelas otomatis (bukan Menunggu Penentuan Kelas).
     */
    public function test_5_beginner_selects_available_schedule_proceeds_to_owner_confirmation_and_dashboard_shows_auto_level(): void
    {
        $kelasAktif = Kelas::create([
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 6,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = $this->createLoggedInSiswaUser('siswa_avail', 'Rafi Baru');

        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Rafi Baru',
            'no_whatsapp' => '081211110005',
            'email' => $user->email,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.dashboard'));

        $pendaftaran = Pendaftaran::latest('id')->firstOrFail();
        $this->assertSame($this->elementaryLvl1->id, (int) $pendaftaran->level_id);
        $this->assertSame($kelasAktif->id, (int) $pendaftaran->kelas_id);
        $this->assertSame('Menunggu Konfirmasi Owner', $pendaftaran->status);
        $this->assertFalse((bool) $pendaftaran->penempatan_oleh_owner);

        // Dashboard Siswa: JANGAN tampilkan "Menunggu Penentuan Kelas", tampilkan Elementary Level 1 otomatis
        $this->actingAs($user)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertDontSee('Menunggu Penentuan Kelas')
            ->assertSee('Menunggu Konfirmasi Owner')
            ->assertSee('Elementary')
            ->assertSee('Level 1');

        // Dashboard Owner: menampilkan tombol langsung Konfirmasi Kelas (Level 1 sudah otomatis)
        $this->actingAs($this->owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Rafi Baru')
            ->assertSee('Elementary Level 1')
            ->assertSee('Jadwal tersedia')
            ->assertSee('Kirim Penawaran Konfirmasi');

        // Owner mengirim penawaran konfirmasi (tanpa menentukan ulang Level 1); siswa wajib konfirmasi dulu sebelum DP
        $this->actingAs($this->owner)->post(route('owner.penempatan.tetapkan', $pendaftaran->id), [
            'kelas_id' => $kelasAktif->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $fresh = $pendaftaran->fresh();
        $this->assertFalse((bool) $fresh->penempatan_oleh_owner);
        $this->assertNull($fresh->kelas_id);
        $this->assertNotSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $fresh->status_alur);
        $this->assertTrue(\App\Models\PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->exists());
    }

    /**
     * Uji 6: Sistem menolak level yang bertentangan dengan aturan bisnis saat pendaftaran
     * dan menolak jadwal/kelas yang tidak sesuai level atau ditutup saat Opsi A.
     */
    public function test_6_system_rejects_invalid_level_and_invalid_schedule_choices(): void
    {
        // 6a. Siswa SD Belum pernah mencoba manipulasi level_id ke Intermediate Level 1 -> ditolak
        $this->post('/pendaftaran', [
            'nama_lengkap' => 'Tamper Level',
            'no_whatsapp' => '081211110006',
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $this->intermediateLvl1->id,
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertSessionHasErrors('level_id');

        // 6b. Siswa Belum pernah SMA memilih kelas Intermediate Level 1 pada Opsi A -> ditolak
        $kelasWrongLevel = Kelas::create([
            'level_id' => $this->intermediateLvl1->id,
            'jadwal_id' => $this->jadwalSelasa16->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr. Budi',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = $this->createLoggedInSiswaUser('siswa_invalid_opt', 'Dina Uji');
        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Dina Uji',
            'no_whatsapp' => '081211110066',
            'email' => $user->email,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasWrongLevel->id,
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHasErrors('penawaran');
    }

    /**
     * Uji 7: Kelas dengan kuota 13 (penuh) tidak menerima pendaftaran tambahan.
     */
    public function test_7_class_with_quota_13_rejects_additional_registration(): void
    {
        $kelasPenuh = Kelas::create([
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Miss Sari',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = $this->createLoggedInSiswaUser('siswa_q13', 'Nadia Kuota');
        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Nadia Kuota',
            'no_whatsapp' => '081211110007',
            'email' => $user->email,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pendaftaran = Pendaftaran::latest('id')->firstOrFail();
        $this->assertNull($pendaftaran->kelas_id);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $pendaftaran->status_alur);

        // Jika memaksa pilih kelas kuota 13 via Opsi A -> ditolak
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasPenuh->id,
        ])->assertSessionHasErrors('penawaran');
    }

    /**
     * Uji 8: Kelas yang sudah berjalan >= 2 bulan tidak menerima siswa baru.
     */
    public function test_8_class_running_two_months_rejects_new_students(): void
    {
        $kelasDuaBulan = Kelas::create([
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'jenjang_pendidikan' => 'Umum',
            'nama_guru' => 'Mr. Andi',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subMonths(2)->subDays(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = $this->createLoggedInSiswaUser('siswa_2bln', 'Fajar Lama');
        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Fajar Lama',
            'no_whatsapp' => '081211110008',
            'email' => $user->email,
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pendaftaran = Pendaftaran::latest('id')->firstOrFail();
        $this->assertNull($pendaftaran->kelas_id);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $pendaftaran->status_alur);

        // Jika memaksa pilih kelas >= 2 bulan via Opsi A -> ditolak
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasDuaBulan->id,
        ])->assertSessionHasErrors('penawaran');
    }

    /**
     * Uji 9: Opsi A, Opsi B, dan Opsi C menyimpan status_alur yang benar & tampil konsisten di Dashboard Siswa.
     */
    public function test_9_options_a_b_and_c_save_correct_statuses(): void
    {
        // Jadwal alternatif aktif untuk Opsi A
        $kelasAlt = Kelas::create([
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSelasa16->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Dewi',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // --- OPSI A: Memilih jadwal aktif lain -> menunggu_dp ---
        $uA = $this->createLoggedInSiswaUser('siswa_opsia', 'Siswa Opsi A');
        $this->actingAs($uA)->post('/pendaftaran', [
            'nama_lengkap' => 'Siswa Opsi A',
            'no_whatsapp' => '081211110091',
            'email' => $uA->email,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pA = Pendaftaran::latest('id')->firstOrFail();
        $this->actingAs($uA)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasAlt->id,
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pA->fresh()->status_alur);
        $this->assertSame($kelasAlt->id, (int) $pA->fresh()->kelas_id);

        // --- OPSI B: Menunggu pembukaan kelas -> menunggu_pembukaan_kelas tanpa DP ---
        $uB = $this->createLoggedInSiswaUser('siswa_opsib', 'Siswa Opsi B');
        $this->actingAs($uB)->post('/pendaftaran', [
            'nama_lengkap' => 'Siswa Opsi B',
            'no_whatsapp' => '081211110092',
            'email' => $uB->email,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '19.00–20.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pB = Pendaftaran::latest('id')->firstOrFail();
        $this->actingAs($uB)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $pB->fresh()->status_alur);
        $this->actingAs($uB)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Pembukaan Kelas')
            ->assertSee('Kamu belum perlu bayar DP');

        // --- OPSI C: Membatalkan pendaftaran -> dibatalkan_siswa ---
        $uC = $this->createLoggedInSiswaUser('siswa_opsic', 'Siswa Opsi C');
        $this->actingAs($uC)->post('/pendaftaran', [
            'nama_lengkap' => 'Siswa Opsi C',
            'no_whatsapp' => '081211110093',
            'email' => $uC->email,
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '19.00–20.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pC = Pendaftaran::latest('id')->firstOrFail();
        $this->actingAs($uC)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
            'alasan_pembatalan' => 'Jadwal bentrok kuliah',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $pC->fresh()->status_alur);
        $this->actingAs($uC)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Dibatalkan oleh Siswa')
            ->assertSee('Daftar Baru');
    }

    /**
     * Uji 10: Siswa yang pernah kursus tidak otomatis ditempatkan ke Level 1,
     * tetap melalui tes penempatan offline & keputusan Owner.
     */
    public function test_10_prior_course_student_not_auto_level_1_and_follows_offline_test_owner_flow(): void
    {
        $user = $this->createLoggedInSiswaUser('siswa_pernah_flow', 'Siti Pernah');

        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Siti Pernah',
            'no_whatsapp' => '081211110010',
            'email' => $user->email,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'tempat_kursus_sebelumnya' => 'Lembaga Inggris X',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.dashboard'));

        $pendaftaran = Pendaftaran::latest('id')->firstOrFail();
        // TIDAK boleh otomatis ditempatkan ke Level 1
        $this->assertNull($pendaftaran->level_id);
        $this->assertNull($pendaftaran->kelas_id);
        $this->assertSame('Menunggu Penempatan Owner', $pendaftaran->status);

        // Dashboard Siswa menampilkan proses tes penempatan & keputusan Owner
        $this->actingAs($user)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Tes Penempatan');

        // Simpan nilai tes offline yang tersedia -> Owner mengevaluasi & menentukan Intermediate Level 1
        TesPenempatan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'siswa_id' => $pendaftaran->siswa_id,
            'total_nilai' => 70,
            'status_hasil' => TesPenempatan::STATUS_BELUM_DINILAI,
        ]);

        $kelasInter = Kelas::create([
            'level_id' => $this->intermediateLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr. Reza',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pendaftaran->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'catatan_owner' => 'Hasil tes offline cukup untuk Intermediate Level 1.',
        ])->assertRedirect(route('owner.tes-penempatan'));

        $this->assertSame($this->intermediateLvl1->id, (int) $pendaftaran->fresh()->level_id);
        // Menyimpan hasil tes tidak boleh otomatis mengirim penawaran maupun menganggap siswa sudah menyetujui jadwal
        $this->assertFalse((bool) $pendaftaran->fresh()->penempatan_oleh_owner);
        $this->assertSame('Menunggu Penawaran Jadwal', $pendaftaran->fresh()->status);

        // Setelah Owner mengirim penawaran & siswa mengonfirmasi -> barulah penempatan_oleh_owner aktif & siap DP
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pendaftaran->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasInter->id,
        ])->assertSessionHas('success');

        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasInter->id,
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertTrue((bool) $pendaftaran->fresh()->penempatan_oleh_owner);

        // Hasil keputusan Owner tampil di Admin & Siswa
        $this->actingAs($this->admin)->get(route('admin.calon-siswa'))
            ->assertOk()
            ->assertSee('Siti Pernah')
            ->assertSee('Intermediate');

        $this->actingAs($user)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Intermediate')
            ->assertSee('Level 1');
    }

    /**
     * Uji 11: Riwayat pendaftaran lama tetap tersimpan ketika siswa menggunakan Daftar Baru setelah Opsi C.
     */
    public function test_11_old_registration_history_preserved_after_daftar_baru(): void
    {
        $kelasAktif = Kelas::create([
            'level_id' => $this->childrenLvl1->id,
            'jadwal_id' => $this->jadwalSelasa16->id,
            'jenjang_pendidikan' => 'SD',
            'nama_guru' => 'Miss Tia',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = $this->createLoggedInSiswaUser('siswa_daftar_baru', 'Bima SD');

        // Pendaftaran 1 (jadwal Senin belum dibuka -> Opsi C batalkan)
        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Bima SD',
            'no_whatsapp' => '081211110011',
            'email' => $user->email,
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pendaftaranLama = Pendaftaran::latest('id')->firstOrFail();

        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
            'alasan_pembatalan' => 'Ingin ganti ke Selasa',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $pendaftaranLama->fresh()->status_alur);

        // 1. Dashboard Siswa & Penawaran Jadwal menampilkan tombol "Daftar Baru" -> /pendaftaran
        $this->actingAs($user)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Dibatalkan oleh Siswa')
            ->assertSee('Daftar Baru')
            ->assertSee(route('pendaftaran'));

        $this->actingAs($user)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Pendaftaran Dibatalkan oleh Siswa')
            ->assertSee('Daftar Baru')
            ->assertSee(route('pendaftaran'));

        // 2. Siswa yang sudah login dapat membuka halaman /pendaftaran (prefill data siswa)
        $this->actingAs($user)->get(route('pendaftaran'))
            ->assertOk()
            ->assertSee('Bima SD')
            ->assertSee('081211110011');

        // 3. Pendaftaran 2 via Daftar Baru (/pendaftaran) -> memilih Selasa yang aktif
        $this->actingAs($user)->post('/pendaftaran', [
            'nama_lengkap' => 'Bima SD',
            'no_whatsapp' => '081211110011',
            'email' => $user->email,
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Selasa / Kamis / Sabtu',
            'pilihan_waktu' => '16.30–18.00',
        ])->assertRedirect(route('siswa.dashboard'));

        $allRegs = Pendaftaran::where('siswa_id', $pendaftaranLama->siswa_id)->orderBy('id')->get();
        $this->assertCount(2, $allRegs);

        // 4. Riwayat lama tetap tersimpan utuh sebagai dibatalkan_siswa
        $this->assertSame($pendaftaranLama->id, $allRegs[0]->id);
        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $allRegs[0]->status_alur);

        // 5. Pendaftaran baru aktif -> tombol "Daftar Baru" TIDAK tampil lagi di Dashboard maupun Penawaran Jadwal
        $this->assertSame($this->childrenLvl1->id, (int) $allRegs[1]->level_id);
        $this->assertSame($kelasAktif->id, (int) $allRegs[1]->kelas_id);
        $this->assertSame('Menunggu Konfirmasi Owner', $allRegs[1]->status);

        $this->actingAs($user)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertDontSee('Daftar Baru');

        $this->actingAs($user)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertDontSee('Daftar Baru');
    }
}
