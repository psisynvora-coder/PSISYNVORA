<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AturanPembukaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PesanSistemTest extends TestCase
{
    use RefreshDatabase;

    public function testFormatKodeDanPesan()
    {
        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $user = User::create([
            'name' => 'Siswa Kode',
            'username' => 'siswa_kode',
            'email' => 'siswa_kode@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Siswa Kode',
            'no_whatsapp' => '081200000007',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Pembayaran DP',
        ]);
        $tx = PembayaranTransaksi::create([
            'pendaftaran_id' => $p->id,
            'jenis_pembayaran' => PembayaranTransaksi::JENIS_DP,
            'metode_pembayaran' => 'Tunai',
            'nominal' => 270000,
            'status' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
        ]);

        $pesan = AturanPembukaanService::PESAN_BELUM_MINIMUM;

        $this->assertStringContainsString('TX-', $tx->formattedCode());
        $this->assertStringContainsString('minimum 5 orang', $pesan);
    }
}
