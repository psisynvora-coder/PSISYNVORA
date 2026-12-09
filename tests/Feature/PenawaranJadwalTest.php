<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenawaranJadwalTest extends TestCase
{
    use RefreshDatabase;

    public function testRiwayatPenawaran()
    {
        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwalAwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $jadwalAlt = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);
        $kelasAlt = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwalAlt->id,
            'nama_guru' => 'Mr Budi',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = User::create([
            'name' => 'Siswa Penawaran',
            'username' => 'siswa_offer',
            'email' => 'siswa_offer@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Siswa Penawaran',
            'no_whatsapp' => '081200000004',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now()->subDays(3)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwalAwal->id,
            'tgl_daftar' => now()->subDays(3),
            'status' => 'Menunggu Keputusan Siswa',
        ]);

        $service = new WaitingListService();
        $this->assertEmpty($p->penawaranJadwals);

        $service->sendScheduleOfferByOwner($p, $kelasAlt);
        $this->assertNotEmpty($p->fresh()->penawaranJadwals);
    }
}
