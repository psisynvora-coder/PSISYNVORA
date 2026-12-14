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
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DataKelasBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email): User
    {
        $roleName = ucfirst(strtolower($role));
        Role::firstOrCreate(['name' => $roleName]);

        $user = User::create([
            'name' => $roleName . ' Test',
            'username' => str_replace(['@', '.'], '_', $email),
            'email' => $email,
            'status' => 'aktif',
            'password' => bcrypt('password123'),
        ]);
        $user->assignRole($roleName);

        return $user;
    }

    public function test_class_status_and_admission_status_are_strictly_separated(): void
    {
        $service = app(WaitingListService::class);
        $admin = $this->createUser('admin', 'admin-kelas@iec.test');

        $level1 = Level::create([
            'jenis_kelas' => 'Children',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 450000,
            'biaya_dp' => 270000,
        ]);

        $level2 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 480000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        $levelNoSchedule = Level::create([
            'jenis_kelas' => 'Conversation',
            'nama_level' => 'Level 2',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 550000,
            'biaya_dp' => 270000,
        ]);

        // 1. Belum memiliki jadwal -> Belum Tersedia (baik model tanpa jadwal_id maupun level tanpa kelompok kelas)
        $noSchedule = new Kelas([
            'level_id' => $levelNoSchedule->id,
            'jadwal_id' => null,
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'periode_mulai' => null,
            'status_periode' => 'Belum Dimulai',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertSame('Belum Dimulai', $service->resolveClassStatus($noSchedule));
        $this->assertSame('Belum Tersedia', $service->resolveAdmissionStatus($noSchedule));
        $this->assertFalse($service->isClassAcceptingStudents($noSchedule));

        // 2. Belum Dimulai dengan jadwal -> Penerimaan Aktif
        $upcoming = Kelas::create([
            'level_id' => $level1->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->addDays(10)->toDateString(),
            'status_periode' => 'Belum Dimulai',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertSame('Belum Dimulai', $service->resolveClassStatus($upcoming));
        $this->assertSame('Aktif', $service->resolveAdmissionStatus($upcoming));
        $this->assertTrue($service->isClassAcceptingStudents($upcoming));

        // 3. Berjalan < 2 bulan, 13/13 siswa -> Penuh
        $fullClass = Kelas::create([
            'level_id' => $level1->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertSame('Berjalan', $service->resolveClassStatus($fullClass));
        $this->assertSame('Penuh', $service->resolveAdmissionStatus($fullClass));
        $this->assertFalse($service->isClassAcceptingStudents($fullClass));

        // 4. Berjalan >= 2 bulan, baru 5/13 siswa -> Ditutup (BUKAN Aktif)
        $twoMonthsClass = Kelas::create([
            'level_id' => $level2->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subMonths(2)->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertSame('Berjalan', $service->resolveClassStatus($twoMonthsClass));
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($twoMonthsClass));
        $this->assertFalse($service->isClassAcceptingStudents($twoMonthsClass));

        // 5. Selesai -> Status Kelas Selesai, Penerimaan Ditutup
        $finishedClass = Kelas::create([
            'level_id' => $level2->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subMonths(4)->toDateString(),
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);
        $this->assertSame('Selesai', $service->resolveClassStatus($finishedClass));
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($finishedClass));
        $this->assertFalse($service->isClassAcceptingStudents($finishedClass));

        $resp = $this->actingAs($admin)->get(route('admin.data-kelas'));
        $resp->assertOk()->assertDontSee('Tambah Kelompok Jadwal');
        $resp->assertDontSee('Data Historis');
        $resp->assertSee('Belum Tersedia');
    }

    public function test_student_withdrawal_keeps_admission_full_until_owner_approves_reopen(): void
    {
        $service = app(WaitingListService::class);
        $owner = $this->createUser('owner', 'owner-reopen@iec.test');

        $level = Level::create([
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 520000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30â€“18.00',
        ]);

        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(4)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Penuh',
            'owner_approved_reopen' => false,
        ]);

        // 1 siswa keluar -> jumlah menjadi 12, tetapi tidak otomatis Aktif
        $updated = $service->recordStudentWithdrawal($kelas);
        $this->assertSame(12, (int) $updated->jumlah_siswa);
        $this->assertSame('Penuh', $service->resolveAdmissionStatus($updated));
        $this->assertFalse($service->isClassAcceptingStudents($updated));

        // Owner menyetujui buka kembali penerimaan (< 2 bulan)
        $resp = $this->actingAs($owner)->post(route('owner.kelas.reopen', $updated->id));
        $resp->assertRedirect(route('owner.dashboard'));
        $resp->assertSessionHas('success');

        $reopened = $updated->fresh();
        $this->assertTrue((bool) $reopened->owner_approved_reopen);
        $this->assertSame('Aktif', $service->resolveAdmissionStatus($reopened));
        $this->assertTrue($service->isClassAcceptingStudents($reopened));
    }

    public function test_two_month_closed_class_cannot_reopen_and_owner_opens_new_class_group(): void
    {
        $service = app(WaitingListService::class);
        $owner = $this->createUser('owner', 'owner-newgroup@iec.test');
        $admin = $this->createUser('admin', 'admin-newgroup@iec.test');

        $level = Level::create([
            'jenis_kelas' => 'Conversation',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 550000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '18:30:00',
            'jam_selesai' => '20:00:00',
            'deskripsi' => 'Sen/Rab/Jum 18.30â€“20.00',
        ]);

        $oldClosedClass = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr. Andi',
            'kuota' => 13,
            'jumlah_siswa' => 7,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($oldClosedClass));

        // Owner mencoba membuka kembali kelas >= 2 bulan -> DITOLAK
        $reopenResp = $this->actingAs($owner)->post(route('owner.kelas.reopen', $oldClosedClass->id));
        $reopenResp->assertRedirect(route('owner.dashboard'));
        $reopenResp->assertSessionHasErrors('kelas');
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($oldClosedClass->fresh()));

        // Admin tidak bisa mengakses endpoint Owner (403)
        $this->actingAs($admin)->post(route('owner.kelas.reopen', $oldClosedClass->id))->assertForbidden();
        $this->actingAs($admin)->post(route('owner.kelas.store'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertForbidden();

        // Admin mencoba membuka ulang lewat admin.data-kelas.store -> DITOLAK 403 (wewenang eksklusif Owner)
        $this->actingAs($admin)->post(route('admin.data-kelas.store'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertForbidden();

        // Siapkan minimal 5 calon siswa Opsi B lalu ikuti alur konfirmasi 48 jam + bayar DP + verifikasi Admin
        Role::firstOrCreate(['name' => 'Siswa']);
        $aturanService = app(AturanPembukaanService::class);
        $calonUsers = [];
        for ($i = 1; $i <= 5; $i++) {
            $u = User::create([
                'name' => 'Calon Baru ' . $i,
                'username' => 'calon_baru_dk_' . $i,
                'email' => 'calon_dk_' . $i . '@iec.test',
                'status' => 'aktif',
                'password' => Hash::make('Password@123'),
            ]);
            $u->assignRole('Siswa');
            $s = Siswa::create([
                'user_id' => $u->id,
                'nama' => 'Calon Baru ' . $i,
                'no_whatsapp' => '08128888000' . $i,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
            ]);
            $p = Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_daftar' => now(),
                'status' => 'Menunggu Keputusan Siswa',
                'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
                'status_pembayaran' => 'Belum Bayar',
            ]);
            $aturanService->processOneStepStudentScheduleChoice($p, 'tunggu_kelas');
            $calonUsers[] = [$u, $p];
        }

        // Peminat tanpa DP terverifikasi TIDAK boleh bisa membuka kelas baru
        $this->actingAs($owner)->post(route('owner.kelas.store'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->addDays(5)->toDateString(),
            'kuota' => 13,
        ])->assertSessionHasErrors('kelas');

        // Tahap A: Owner buka periode konfirmasi 48 jam -> seluruh 5 siswa konfirmasi & Admin verifikasi DP
        $this->actingAs($owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
        ])->assertSessionHas('success');

        foreach ($calonUsers as [$u, $p]) {
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'));

            $this->actingAs($admin)->post(route('admin.verifikasi-pembayaran.tunai', $p->id), [
                'jenis_pembayaran' => 'DP',
                'konfirmasi_tunai_diterima' => '1',
            ])->assertSessionHas('success');
        }

        // Kelas lama berstatus Ditutup (>= 2 bulan) TETAPI status_ujian masih Belum -> pembukaan kelompok baru WAJIB ditolak
        $blockedExamResp = $this->actingAs($owner)->post(route('owner.kelas.store'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->addDays(5)->toDateString(),
            'kuota' => 13,
        ]);
        $blockedExamResp->assertRedirect(route('owner.dashboard'));
        $blockedExamResp->assertSessionHasErrors('kelas');
        $this->assertSame(1, Kelas::where('level_id', $level->id)->where('jadwal_id', $jadwal->id)->count());

        // Setelah ujian kelas sebelumnya berstatus Terlaksana -> Owner dapat membuka kelompok kelas baru tanpa mengubah kelas lama
        $oldClosedClass->update(['status_ujian' => 'Terlaksana']);

        $newGroupResp = $this->actingAs($owner)->post(route('owner.kelas.store'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->addDays(5)->toDateString(),
            'kuota' => 13,
        ]);
        $newGroupResp->assertRedirect(route('owner.dashboard'));
        $newGroupResp->assertSessionHas('success');

        $this->assertSame(2, Kelas::where('level_id', $level->id)->where('jadwal_id', $jadwal->id)->count());

        // Kelas lama tetap utuh dan Ditutup
        $oldFresh = $oldClosedClass->fresh();
        $this->assertSame(7, (int) $oldFresh->jumlah_siswa);
        $this->assertSame('Mr. Andi', $oldFresh->nama_guru);
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($oldFresh));

        // Kelas baru aktif dengan kapasitas 13 dan guru baru
        $newClass = Kelas::where('id', '!=', $oldClosedClass->id)->firstOrFail();
        $this->assertSame('Miss Sarah', $newClass->nama_guru);
        $this->assertSame(0, (int) $newClass->jumlah_siswa);
        $this->assertSame(13, (int) $newClass->kuota);
        $this->assertSame('Belum Dimulai', $service->resolveClassStatus($newClass));
        $this->assertSame('Aktif', $service->resolveAdmissionStatus($newClass));
        $this->assertTrue($service->isClassAcceptingStudents($newClass));
    }

    public function test_unscheduled_level_shows_belum_tersedia_not_data_historis_while_legacy_null_jenjang_shows_data_historis(): void
    {
        $admin = $this->createUser('Admin', 'admin-datakelas-historis@iec.test');

        $lvlUnscheduled = Level::create([
            'jenis_kelas' => 'Conversation',
            'nama_level' => 'Level 2',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 550000,
            'biaya_dp' => 270000,
        ]);

        $lvlLegacy = Level::create([
            'jenis_kelas' => 'Children',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 450000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);

        Kelas::create([
            'level_id' => $lvlLegacy->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);

        $resp = $this->actingAs($admin)->get(route('admin.data-kelas'));
        $resp->assertOk();
        $resp->assertSee('Belum Tersedia');
        $resp->assertDontSee('Data Kelas Lama');
        $resp->assertDontSee('Data Historis');
        $resp->assertDontSee('Jenjang NULL');
        $resp->assertDontSee('Belum ditetapkan jenjang');

        $rows = $resp->viewData('filteredRows')->keyBy('level_id');
        $this->assertFalse((bool) $rows[$lvlUnscheduled->id]['is_kelas_historis']);
        $this->assertSame('Belum Tersedia', $rows[$lvlUnscheduled->id]['status_penerimaan']);
        $this->assertSame(0, (int) $rows[$lvlLegacy->id]['jumlah_siswa']);
        $this->assertSame('Belum Tersedia', $rows[$lvlLegacy->id]['status_penerimaan']);
    }
}
