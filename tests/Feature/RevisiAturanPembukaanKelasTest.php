<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RevisiAturanPembukaanKelasTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlElem1;
    private Level $lvlInter1;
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
            'username' => 'owner_revisi',
            'email' => 'owner.revisi@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_revisi',
            'email' => 'admin.revisi@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);

        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Sen/Rab/Jum 16.30â€“18.00',
        ]);
        $this->jdw2 = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:30',
            'deskripsi' => 'Sel/Kam/Sab 19.00â€“20.30',
        ]);

        DB::table('kriteria_saws')->insert([
            ['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function addPeminat(int $count, Level $level, Jadwal $jadwal, string $prefix = 's'): void
    {
        $aturanService = app(AturanPembukaanService::class);
        for ($i = 1; $i <= $count; $i++) {
            $uname = $prefix . '_' . $level->id . '_' . $jadwal->id . '_' . $i . '_' . uniqid();
            $user = User::create([
                'name' => 'Siswa ' . $prefix . ' ' . $i,
                'username' => $uname,
                'email' => $uname . '@iec.test',
                'status' => 'aktif',
                'password' => Hash::make('Siswa@123'),
            ]);
            $user->assignRole('Siswa');

            $siswa = Siswa::create([
                'user_id' => $user->id,
                'nama' => 'Siswa ' . $prefix . ' ' . $i,
                'no_whatsapp' => '0812' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->subDays($i)->toDateString(),
                'status' => 'Menunggu',
            ]);

            $pendaftaran = Pendaftaran::create([
                'siswa_id' => $siswa->id,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_daftar' => now()->subDays($i),
                'status' => 'Menunggu Keputusan Siswa',
                'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
                'status_pembayaran' => 'Belum Bayar',
            ]);

            $aturanService->processOneStepStudentScheduleChoice($pendaftaran, 'tunggu_kelas');
        }
    }

    private function addVerifiedDpCandidates(int $count, Level $level, Jadwal $jadwal, string $prefix = 'dp', string $jenjang = 'SMA'): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $existingPeriode = \App\Models\PeriodePembukaanKelas::where('level_id', $level->id)
            ->where('jadwal_id', $jadwal->id)
            ->whereIn('status', [
                \App\Models\PeriodePembukaanKelas::STATUS_AKTIF,
                \App\Models\PeriodePembukaanKelas::STATUS_DIPERPANJANG,
            ])
            ->where('batas_akhir_at', '>', now())
            ->first();

        for ($i = 1; $i <= $count; $i++) {
            $uname = $prefix . '_' . $level->id . '_' . $jadwal->id . '_' . $i . '_' . uniqid();
            $user = User::create([
                'name' => 'Siswa ' . $prefix . ' ' . $i,
                'username' => $uname,
                'email' => $uname . '@iec.test',
                'status' => 'aktif',
                'password' => Hash::make('Siswa@123'),
            ]);
            $user->assignRole('Siswa');

            $siswa = Siswa::create([
                'user_id' => $user->id,
                'nama' => 'Siswa ' . $prefix . ' ' . $i,
                'no_whatsapp' => '0812' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
                'jenjang_pendidikan' => $jenjang,
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->subDays($i)->toDateString(),
                'status' => 'Menunggu',
            ]);

            $pendaftaran = Pendaftaran::create([
                'siswa_id' => $siswa->id,
                'jenjang_pendidikan' => $jenjang,
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_daftar' => now()->subDays($i),
                'status' => 'Menunggu Keputusan Siswa',
                'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
                'status_pembayaran' => 'Belum Bayar',
            ]);

            $aturanService->processOneStepStudentScheduleChoice($pendaftaran, 'tunggu_kelas');

            if (!$existingPeriode) {
                $periodeResult = $aturanService->openConfirmationPeriodByOwner(
                    $level->id,
                    $jadwal->id,
                    $this->owner->id,
                    null,
                    \App\Models\Kelas::normalizeJenjangGroup($jenjang)
                );
                $existingPeriode = $periodeResult['periode'] ?? \App\Models\PeriodePembukaanKelas::where('level_id', $level->id)
                    ->where('jadwal_id', $jadwal->id)
                    ->latest('id')
                    ->firstOrFail();
            } else {
                $pendaftaran->update([
                    'status' => 'Menunggu Konfirmasi Keikutsertaan',
                    'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    'periode_pembukaan_id' => $existingPeriode->id,
                    'sumber_dp_pembukaan_kelas' => true,
                    'konfirmasi_pembukaan_at' => null,
                ]);
            }

            $this->actingAs($user)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'));

            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $pendaftaran->id), [
                'jenis_pembayaran' => 'DP',
                'konfirmasi_tunai_diterima' => '1',
            ])->assertSessionHas('success');
        }
    }

    public function test_three_and_four_students_are_rejected_with_shortfall_and_disabled_button(): void
    {
        $aturanService = app(AturanPembukaanService::class);

        // 5 peminat Opsi B yang BELUM membayar DP tidak boleh dihitung sebagai pemenuhan syarat buka kelas
        $this->addPeminat(5, $this->lvlElem1, $this->jdw1, 'unpaid');
        $evalUnpaid = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw1->id, null, 'SMA/SMK');
        $this->assertFalse($evalUnpaid['is_layak']);
        $this->assertSame(0, $evalUnpaid['jumlah_dp_terverifikasi']);
        $this->assertSame(5, $evalUnpaid['kekurangan_siswa']);

        // 3 siswa DP terverifikasi -> Tidak Dapat Dibuka, kekurangan 2 siswa
        $this->addVerifiedDpCandidates(3, $this->lvlElem1, $this->jdw1, 'tiga');
        $eval3 = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw1->id, null, 'SMA/SMK');

        $this->assertFalse($eval3['is_layak']);
        $this->assertSame(3, $eval3['jumlah_calon_siswa']);
        $this->assertSame(3, $eval3['jumlah_dp_terverifikasi']);
        $this->assertSame(5, $eval3['min_siswa']);
        $this->assertSame(13, $eval3['max_siswa']);
        $this->assertSame(2, $eval3['kekurangan_siswa']);
        // Saat periode konfirmasi 48 jam masih aktif, status evaluasi menampilkan 'Periode Konfirmasi 48 Jam Aktif' dan tombol tetap disabled
        $this->assertSame('Periode Konfirmasi 48 Jam Aktif', $eval3['status_pembukaan']);
        $this->assertStringContainsString(
            'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.',
            $eval3['alasan']
        );

        // Setelah jendela 48 jam selesai dengan baru 3 DP terverifikasi -> status menjadi 'Tidak Dapat Dibuka'
        \App\Models\PeriodePembukaanKelas::where('level_id', $this->lvlElem1->id)
            ->where('jadwal_id', $this->jdw1->id)
            ->update([
                'status' => \App\Models\PeriodePembukaanKelas::STATUS_DITUTUP_BELUM_MINIMUM,
                'batas_akhir_at' => now()->subMinute(),
            ]);
        $eval3AfterWindow = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw1->id, null, 'SMA/SMK');
        $this->assertSame('Tidak Dapat Dibuka', $eval3AfterWindow['status_pembukaan']);

        // UI Evaluasi tampil status Tidak Dapat Dibuka, pesan wajib, kekurangan 2 DP terverifikasi, dan tombol disabled
        $this->actingAs($this->owner)->get(route('owner.evaluasi'))
            ->assertOk()
            ->assertSee('Tidak Dapat Dibuka')
            ->assertSee('Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.')
            ->assertSee('Kekurangan 2 siswa DP terverifikasi')
            ->assertSee('disabled', false);

        // UI Dashboard modal tombol buka kelas awalnya disabled
        $this->actingAs($this->owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('id="btnSubmitBukaKelas" class="btn btn-iec" disabled', false);

        // Kedua jalur pembukaan kelas Owner menolak 3 siswa DP terverifikasi dengan pesan wajib
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHasErrors('kelas');

        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertSessionHasErrors('kelas');
        $this->assertSame(0, Kelas::count());

        // Tambah 1 siswa DP terverifikasi lagi -> 4 siswa: Tidak Dapat Dibuka, kekurangan 1 siswa
        $this->addVerifiedDpCandidates(1, $this->lvlElem1, $this->jdw1, 'empat');
        \App\Models\PeriodePembukaanKelas::where('level_id', $this->lvlElem1->id)
            ->where('jadwal_id', $this->jdw1->id)
            ->update([
                'status' => \App\Models\PeriodePembukaanKelas::STATUS_DITUTUP_BELUM_MINIMUM,
                'batas_akhir_at' => now()->subMinute(),
            ]);
        $eval4 = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw1->id, null, 'SMA/SMK');

        $this->assertFalse($eval4['is_layak']);
        $this->assertSame(4, $eval4['jumlah_calon_siswa']);
        $this->assertSame(1, $eval4['kekurangan_siswa']);
        $this->assertSame('Tidak Dapat Dibuka', $eval4['status_pembukaan']);
        $this->assertStringContainsString(
            'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.',
            $eval4['alasan']
        );

        $this->actingAs($this->owner)->get(route('owner.evaluasi'))
            ->assertOk()
            ->assertSee('Kekurangan 1 siswa DP terverifikasi')
            ->assertSee('Tidak Dapat Dibuka');

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHasErrors('kelas');
        $this->assertSame(0, Kelas::count());
    }

    public function test_five_and_thirteen_students_meet_bounds_and_fourteen_is_rejected(): void
    {
        $aturanService = app(AturanPembukaanService::class);

        // 5 siswa DP terverifikasi -> memenuhi batas minimum & layak dibuka
        $this->addVerifiedDpCandidates(5, $this->lvlElem1, $this->jdw1, 'lima');
        $eval5 = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw1->id, null, 'SMA/SMK');

        $this->assertTrue($eval5['memenuhi_batas_minimum']);
        $this->assertFalse($eval5['melebihi_kuota_maksimal']);
        $this->assertSame(0, $eval5['kekurangan_siswa']);
        $this->assertTrue($eval5['is_layak']);
        $this->assertSame('Layak Dibuka', $eval5['status_pembukaan']);

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
        ])->assertSessionHas('success');
        $this->assertSame(1, Kelas::where('level_id', $this->lvlElem1->id)->where('jadwal_id', $this->jdw1->id)->count());

        // 13 siswa DP terverifikasi pada kelompok lain -> memenuhi batas & layak dibuka
        $this->addVerifiedDpCandidates(13, $this->lvlElem1, $this->jdw2, 'tigabelas');
        $eval13 = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdw2->id, null, 'SMA/SMK');

        $this->assertTrue($eval13['memenuhi_batas_minimum']);
        $this->assertFalse($eval13['melebihi_kuota_maksimal']);
        $this->assertTrue($eval13['is_layak']);

        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr Budi',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');
        $this->assertSame(1, Kelas::where('level_id', $this->lvlElem1->id)->where('jadwal_id', $this->jdw2->id)->count());

        // 14 siswa DP terverifikasi pada kelompok ketiga -> TETAP layak dibuka, kapasitas kelas 13, kelebihan tetap di Waiting List!
        $this->addVerifiedDpCandidates(14, $this->lvlInter1, $this->jdw1, 'empatbelas');
        $eval14 = $aturanService->evaluateGroupEligibility($this->lvlInter1->id, $this->jdw1->id, null, 'SMA/SMK');

        $this->assertSame(14, $eval14['jumlah_dp_terverifikasi']);
        $this->assertFalse($eval14['melebihi_kuota_maksimal']);
        $this->assertTrue($eval14['is_layak']);
        $this->assertSame('Layak Dibuka', $eval14['status_pembukaan']);

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Ana',
        ])->assertSessionHas('success');

        $openedInter = Kelas::where('level_id', $this->lvlInter1->id)->where('jadwal_id', $this->jdw1->id)->firstOrFail();
        $this->assertSame(13, (int) $openedInter->kuota);
        $this->assertSame(
            14,
            \App\Models\WaitingList::where('kelas_id', $openedInter->id)->where('status', 'Menunggu')->count()
        );
    }

    public function test_closed_two_month_class_with_unexecuted_exam_blocks_new_group_until_exam_is_terlaksana(): void
    {
        $wlService = app(WaitingListService::class);
        $aturanService = app(AturanPembukaanService::class);

        // Kelas lama sudah berjalan 3 bulan -> status penerimaan Ditutup, tetapi status_ujian masih Belum
        $oldClass = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr Andi',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // Aturan 2 bulan tetap Ditutup
        $this->assertSame('Ditutup', $wlService->resolveAdmissionStatus($oldClass));

        // 5 siswa DP terverifikasi menunggu pembukaan kelompok baru
        $this->addVerifiedDpCandidates(5, $this->lvlInter1, $this->jdw2, 'ujian');

        // Temuan 6: meskipun ada baris di hasil_ujians saat status_ujian = Belum, tetap TIDAK lolos prasyarat!
        $dummySiswa = Siswa::firstOrFail();
        DB::table('hasil_ujians')->insert([
            'siswa_id' => $dummySiswa->id,
            'kelas_id' => $oldClass->id,
            'level_id' => $this->lvlInter1->id,
            'tgl_ujian' => now()->toDateString(),
            'status_hasil' => 'Lulus',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $evalWithExamRowsOnly = $aturanService->evaluateGroupEligibility($this->lvlInter1->id, $this->jdw2->id, null, 'SMA/SMK');
        $this->assertTrue($evalWithExamRowsOnly['memenuhi_batas_minimum']);
        $this->assertFalse($evalWithExamRowsOnly['ujian_terpenuhi']);
        $this->assertFalse($evalWithExamRowsOnly['is_layak']);
        $this->assertSame('Menunggu Ujian Terlaksana', $evalWithExamRowsOnly['status_pembukaan']);

        // Temuan 6: status non-standar 'Sudah' maupun 'Selesai' TIDAK boleh diterima sebagai pengganti 'Terlaksana'
        foreach (['Sudah', 'Selesai'] as $legacyExamStatus) {
            $oldClass->update(['status_ujian' => $legacyExamStatus]);
            $evalLegacy = $aturanService->evaluateGroupEligibility($this->lvlInter1->id, $this->jdw2->id, null, 'SMA/SMK');
            $this->assertFalse($evalLegacy['ujian_terpenuhi'], "Status ujian {$legacyExamStatus} tidak boleh lolos");
            $this->assertFalse($evalLegacy['is_layak']);
        }

        // Kembalikan ke Belum & verifikasi kedua jalur pembukaan kelas WAJIB menolak ketika ujian belum Terlaksana
        $oldClass->update(['status_ujian' => 'Belum']);

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHasErrors('kelas');

        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Dina',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertSessionHasErrors('kelas');

        // Halaman Evaluasi menampilkan status Menunggu Ujian Terlaksana (tidak ter-bypass 2 bulan)
        $this->actingAs($this->owner)->get(route('owner.evaluasi'))
            ->assertOk()
            ->assertSee('Menunggu Ujian Terlaksana');

        $this->assertSame(1, Kelas::where('level_id', $this->lvlInter1->id)->where('jadwal_id', $this->jdw2->id)->count());

        // Owner memperbarui status ujian kelas lama menjadi Terlaksana melalui Monitoring
        $this->actingAs($this->owner)->post(route('owner.monitoring.update', $oldClass->id), [
            'nama_guru' => 'Mr Andi',
            'periode_mulai' => $oldClass->periode_mulai,
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'tgl_ujian' => now()->toDateString(),
            'jumlah_lulus' => 7,
            'jumlah_tidak_lulus' => 1,
        ])->assertRedirect(route('owner.monitoring'))->assertSessionHas('success');

        // Setelah ujian Terlaksana -> pemeriksaan Rule-Based berlanjut & layak dibuka!
        $evalAfterExam = $aturanService->evaluateGroupEligibility($this->lvlInter1->id, $this->jdw2->id, null, 'SMA/SMK');
        $this->assertTrue($evalAfterExam['ujian_terpenuhi']);
        $this->assertTrue($evalAfterExam['periode_terpenuhi']);
        $this->assertTrue($evalAfterExam['is_layak']);

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Dina',
        ])->assertSessionHas('success');

        $this->assertSame(2, Kelas::where('level_id', $this->lvlInter1->id)->where('jadwal_id', $this->jdw2->id)->count());
    }

    public function test_closed_two_month_class_with_executed_exam_still_rejects_when_students_below_five(): void
    {
        $aturanService = app(AturanPembukaanService::class);

        Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr Andi',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);

        // Baru 4 siswa DP terverifikasi meski ujian sudah Terlaksana -> tetap Tidak Dapat Dibuka (kurang 1 siswa)
        $this->addVerifiedDpCandidates(4, $this->lvlInter1, $this->jdw2, 'ujian_empat');
        \App\Models\PeriodePembukaanKelas::where('level_id', $this->lvlInter1->id)
            ->where('jadwal_id', $this->jdw2->id)
            ->update([
                'status' => \App\Models\PeriodePembukaanKelas::STATUS_DITUTUP_BELUM_MINIMUM,
                'batas_akhir_at' => now()->subMinute(),
            ]);

        $eval = $aturanService->evaluateGroupEligibility($this->lvlInter1->id, $this->jdw2->id, null, 'SMA/SMK');
        $this->assertTrue($eval['ujian_terpenuhi']);
        $this->assertFalse($eval['memenuhi_batas_minimum']);
        $this->assertFalse($eval['is_layak']);
        $this->assertSame(1, $eval['kekurangan_siswa']);
        $this->assertSame('Tidak Dapat Dibuka', $eval['status_pembukaan']);
    }

    public function test_owner_aturan_rejects_min_below_5_and_max_above_13_and_keeps_rbac(): void
    {
        // min_siswa < 5 ditolak
        $this->actingAs($this->owner)->post(route('owner.aturan.save'), [
            'min_siswa' => 4,
            'max_siswa' => 13,
            'prasyarat_periode_selesai' => 1,
            'prasyarat_ujian_terlaksana' => 1,
        ])->assertSessionHasErrors('min_siswa');

        // max_siswa > 13 ditolak
        $this->actingAs($this->owner)->post(route('owner.aturan.save'), [
            'min_siswa' => 5,
            'max_siswa' => 14,
            'prasyarat_periode_selesai' => 1,
            'prasyarat_ujian_terlaksana' => 1,
        ])->assertSessionHasErrors('max_siswa');

        // Admin tetap dilarang membuka kelas (403)
        $this->actingAs($this->admin)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Test',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertForbidden();
    }
}
