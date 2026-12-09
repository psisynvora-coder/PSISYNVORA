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

class PemisahanJalurTest extends TestCase
{
    use RefreshDatabase;

    public function testJumlahPerJalur()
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
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        foreach (['sb1', 'sb2', 'pk1'] as $idx => $uname) {
            $riwayat = $uname === 'pk1' ? 'Pernah' : 'Belum pernah';
            $u = User::create([
                'name' => 'Siswa ' . $uname,
                'username' => $uname,
                'email' => $uname . '@iec.test',
                'status' => 'aktif',
                'password' => Hash::make('Password@123'),
            ]);
            $s = Siswa::create([
                'user_id' => $u->id,
                'nama' => 'Siswa ' . $uname,
                'no_whatsapp' => '08120000010' . $idx,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => $riwayat,
                'tgl_daftar' => now()->subDays(4)->toDateString(),
                'status' => 'Menunggu',
            ]);
            $p = Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => $riwayat,
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'kelas_id' => $kelas->id,
                'penempatan_oleh_owner' => true,
                'status_pembayaran' => 'Terverifikasi',
                'tgl_daftar' => now()->subDays(4),
                'status' => 'Menunggu dalam Waiting List',
            ]);
            WaitingList::create([
                'pendaftaran_id' => $p->id,
                'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
                'kelas_id' => $kelas->id,
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_masuk' => now()->subDays(2),
                'lama_menunggu' => 5,
                'status' => 'Menunggu',
            ]);
        }

        $service = new WaitingListService();
        $hasil = $service->getSawComparisonForKelas($kelas->id);

        $this->assertCount(2, $hasil['tracks']['siswa_baru']);
        $this->assertCount(1, $hasil['tracks']['pernah_kursus']);
    }
}
