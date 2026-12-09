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
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SkorSawTest extends TestCase
{
    use RefreshDatabase;

    public function testSkorSaw()
    {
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
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(7)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = User::create([
            'name' => 'Siswa Uji',
            'username' => 'siswa_saw',
            'email' => 'siswa_saw@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Siswa Uji',
            'no_whatsapp' => '081200000001',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(5)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays(5),
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wl = WaitingList::create([
            'pendaftaran_id' => $p->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelas->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now()->subDays(3),
            'lama_menunggu' => 6,
            'status' => 'Menunggu',
        ]);

        $service = new WaitingListService();
        $this->assertNull($wl->skor_saw);

        $service->computeSawForKelas($kelas->id);
        $this->assertNotNull($wl->fresh()->skor_saw);
    }
}
