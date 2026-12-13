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
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BatasDuaBulanTest extends TestCase
{
    use RefreshDatabase;

    public function testBatasKuotaPembukaanKelas()
    {
        $minSiswa = AturanPembukaanService::MIN_SISWA_PEMBUKAAN;
        $maxSiswa = AturanPembukaanService::MAX_SISWA_PEMBUKAAN;

        $this->assertGreaterThanOrEqual(5, $minSiswa);
        $this->assertLessThanOrEqual(13, $maxSiswa);
    }

    public function test_batas_dua_bulan_menutup_penerimaan_saw_dan_penempatan_meski_kuota_belum_penuh(): void
    {
        Role::firstOrCreate(['name' => 'Admin']);
        $admin = User::create([
            'name' => 'Admin Batas 2 Bulan',
            'username' => 'admin_2bln',
            'email' => 'admin2bln@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $admin->assignRole('Admin');

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        $service = new WaitingListService();

        // 1. Belum mencapai 2 bulan (kurang 1 hari dari 2 bulan, kuota 5/13) -> masih Aktif menerima siswa
        $kelasBelum2Bln = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subMonths(2)->addDay()->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertFalse($service->isClassRunningTwoMonths($kelasBelum2Bln));
        $this->assertSame('Aktif', $service->resolveAdmissionStatus($kelasBelum2Bln));
        $this->assertTrue($service->isClassAcceptingStudents($kelasBelum2Bln, 'SMP'));

        // 2. Tepat mencapai 2 bulan (kuota 5/13 belum penuh) -> wajib Ditutup
        $kelasTepat2Bln = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subMonths(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertTrue($service->isClassRunningTwoMonths($kelasTepat2Bln));
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($kelasTepat2Bln));
        $this->assertFalse($service->isClassAcceptingStudents($kelasTepat2Bln, 'SMP'));

        // 3. Melewati 2 bulan (kuota 5/13 belum penuh) -> wajib Ditutup
        $kelasLewat2Bln = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subMonths(2)->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
        $this->assertTrue($service->isClassRunningTwoMonths($kelasLewat2Bln));
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($kelasLewat2Bln));
        $this->assertFalse($service->isClassAcceptingStudents($kelasLewat2Bln, 'SMP'));

        // 4. SAW dan penempatan tidak boleh memproses kelas yang sudah mencapai/melewati 2 bulan
        $siswa = Siswa::create([
            'nama' => 'Kandidat Kelas 2 Bulan',
            'no_whatsapp' => '081200001122',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(5)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelasTepat2Bln->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays(5),
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wl = WaitingList::create([
            'pendaftaran_id' => $pendaftaran->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelasTepat2Bln->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now()->subDays(5),
            'lama_menunggu' => 6,
            'ranking' => 1,
            'skor_saw' => 1.00,
            'status' => 'Menunggu',
        ]);

        $this->actingAs($admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $kelasTepat2Bln->id,
        ])->assertSessionHasErrors('saw');

        $this->actingAs($admin)->post(route('admin.penempatan-siswa.proses', $wl->id))
            ->assertSessionHasErrors('penempatan');

        $this->assertSame('Menunggu', $wl->fresh()->status);
        $this->assertSame(5, (int) $kelasTepat2Bln->fresh()->jumlah_siswa);
    }
}
