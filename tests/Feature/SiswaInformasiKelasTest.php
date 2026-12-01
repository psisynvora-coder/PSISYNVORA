<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiswaInformasiKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_informasi_kelas_shows_only_currently_running_classes_consistently(): void
    {
        Role::firstOrCreate(['name' => 'Siswa']);

        $user = User::create([
            'name' => 'Nadia Putri',
            'username' => 'siswa_ik',
            'email' => 'nadia.ik@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Nadia Putri',
            'jenjang_pendidikan' => 'SMA/SMK',
            'no_whatsapp' => '081234567890',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
        ]);

        $levelElem = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $levelInter = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);
        $levelConv = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);

        $jadwal1 = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Senin / Rabu / Jumat (16.30 – 18.00 WITA)',
        ]);
        $jadwal2 = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:30',
            'deskripsi' => 'Selasa / Kamis / Sabtu (19.00 – 20.30 WITA)',
        ]);

        // 1. Kelas sedang berjalan & tersedia
        Kelas::create([
            'level_id' => $levelElem->id,
            'jadwal_id' => $jadwal1->id,
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 7,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Aktif',
        ]);

        // 2. Kelas sedang berjalan & penuh
        Kelas::create([
            'level_id' => $levelInter->id,
            'jadwal_id' => $jadwal2->id,
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subDays(15)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Penuh',
        ]);

        // 3. Kelas sudah selesai (tidak boleh tampil di kelas sedang berjalan)
        Kelas::create([
            'level_id' => $levelConv->id,
            'jadwal_id' => $jadwal1->id,
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => now()->subMonths(4)->toDateString(),
            'status_periode' => 'Selesai',
            'status' => 'Ditutup',
        ]);

        $response = $this->actingAs($user)->get(route('siswa.informasi-kelas'));

        $response->assertOk()
            ->assertSee('Kelas yang Sedang Berjalan')
            ->assertSee('Elementary Level 1')
            ->assertSee('Miss Rina')
            ->assertSee('Tersedia')
            ->assertSee('Sisa 6 kursi dari 13 siswa')
            ->assertSee('Intermediate Level 1')
            ->assertSee('Penuh')
            ->assertDontSee('Conversation Level 1');
    }
}
