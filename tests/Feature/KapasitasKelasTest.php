<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KapasitasKelasTest extends TestCase
{
    use RefreshDatabase;

    public function testKelayakanKelas()
    {
        $service = new WaitingListService();
        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        $kelasAktif = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $kelasPenuh = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Penuh',
        ]);

        $this->assertTrue($service->isClassAcceptingStudents($kelasAktif));
        $this->assertFalse($service->isClassAcceptingStudents($kelasPenuh));
    }
}
