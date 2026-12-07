<?php

namespace Database\Seeders;

use App\Models\AturanPembukaanKelas;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Notifikasi;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // 1. Seed Roles & Permissions RBAC lengkap (Siswa, Admin, Owner + pemetaan role_has_permissions)
        $this->call(RolePermissionSeeder::class);
        $roleSiswa = Role::firstOrCreate(['name' => 'Siswa']);
        $roleAdmin = Role::firstOrCreate(['name' => 'Admin']);
        $roleOwner = Role::firstOrCreate(['name' => 'Owner']);

        // 2. Buat Akun Default sesuai SRS Lampiran C.5.1
        $owner = User::firstOrCreate(
            ['username' => 'owner01'],
            [
                'name' => 'Hepi Nur Taqwa (Owner)',
                'email' => 'owner01@iec.local',
                'no_whatsapp' => '082293259049',
                'status' => 'aktif',
                'password' => Hash::make('Owner@123'),
            ]
        );
        $owner->syncRoles([$roleOwner]);

        $admin = User::firstOrCreate(
            ['username' => 'admin01'],
            [
                'name' => 'Admin IEC',
                'email' => 'admin01@iec.local',
                'no_whatsapp' => '081234567891',
                'status' => 'aktif',
                'password' => Hash::make('Admin@123'),
            ]
        );
        $admin->syncRoles([$roleAdmin]);

        $siswaUser = User::firstOrCreate(
            ['username' => 'siswa01'],
            [
                'name' => 'Nur',
                'email' => 'siswa01@iec.local',
                'no_whatsapp' => '081234567890',
                'status' => 'aktif',
                'password' => Hash::make('Siswa@123'),
            ]
        );
        $siswaUser->syncRoles([$roleSiswa]);

        // 3. Seed 4 Jenis Kelas x 2 Level = 8 Level
        $jenisList = ['Children', 'Elementary', 'Intermediate', 'Conversation'];
        $levels = [];
        foreach ($jenisList as $jenis) {
            foreach (['Level 1', 'Level 2'] as $lvl) {
                $levels["$jenis $lvl"] = Level::firstOrCreate([
                    'jenis_kelas' => $jenis,
                    'nama_level' => $lvl,
                ], [
                    'deskripsi' => "Program $jenis $lvl di International English Course.",
                ]);
            }
        }

        // 4. Seed 6 Pilihan Jadwal IEC
        $jadwalData = [
            ['hari' => 'Senin/Rabu/Jumat', 'jam_mulai' => '15:00:00', 'jam_selesai' => '16:30:00', 'deskripsi' => 'Sen/Rab/Jum 15.00–16.30'],
            ['hari' => 'Senin/Rabu/Jumat', 'jam_mulai' => '16:30:00', 'jam_selesai' => '18:00:00', 'deskripsi' => 'Sen/Rab/Jum 16.30–18.00'],
            ['hari' => 'Senin/Rabu/Jumat', 'jam_mulai' => '19:00:00', 'jam_selesai' => '20:30:00', 'deskripsi' => 'Sen/Rab/Jum 19.00–20.30'],
            ['hari' => 'Selasa/Kamis/Sabtu', 'jam_mulai' => '15:00:00', 'jam_selesai' => '16:30:00', 'deskripsi' => 'Sel/Kam/Sab 15.00–16.30'],
            ['hari' => 'Selasa/Kamis/Sabtu', 'jam_mulai' => '16:30:00', 'jam_selesai' => '18:00:00', 'deskripsi' => 'Sel/Kam/Sab 16.30–18.00'],
            ['hari' => 'Selasa/Kamis/Sabtu', 'jam_mulai' => '19:00:00', 'jam_selesai' => '20:30:00', 'deskripsi' => 'Sel/Kam/Sab 19.00–20.30'],
        ];
        $jadwals = [];
        foreach ($jadwalData as $jd) {
            $jadwals[$jd['deskripsi']] = Jadwal::firstOrCreate(['deskripsi' => $jd['deskripsi']], $jd);
        }

        // 5. Seed Kelompok Kelas Contoh
        $kelasEl1 = Kelas::firstOrCreate([
            'level_id' => $levels['Elementary Level 1']->id,
            'jadwal_id' => $jadwals['Sen/Rab/Jum 15.00–16.30']->id,
        ], [
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => '2026-08-01',
            'periode_selesai' => '2026-10-31',
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);

        Kelas::firstOrCreate([
            'level_id' => $levels['Children Level 1']->id,
            'jadwal_id' => $jadwals['Sel/Kam/Sab 16.30–18.00']->id,
        ], [
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => '2026-09-01',
            'periode_selesai' => '2026-11-30',
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        Kelas::firstOrCreate([
            'level_id' => $levels['Elementary Level 2']->id,
            'jadwal_id' => $jadwals['Sen/Rab/Jum 16.30–18.00']->id,
        ], [
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => '2026-08-01',
            'periode_selesai' => '2026-10-31',
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);

        // 6. Seed Kriteria & Bobot SAW (FR-060)
        KriteriaSaw::firstOrCreate(['kode' => 'C1'], ['nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::firstOrCreate(['kode' => 'C2'], ['nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::firstOrCreate(['kode' => 'C3'], ['nama_kriteria' => 'Kesediaan Mengikuti Kelas Berjalan', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        // 7. Seed Aturan Pembukaan Kelas (FR-080)
        AturanPembukaanKelas::firstOrCreate(['kode_aturan' => 'MIN_CALON_SISWA'], [
            'nama_aturan' => 'Minimal Calon Siswa',
            'deskripsi' => 'Jumlah minimal calon siswa pada waiting list untuk membuka kelas baru.',
            'nilai_kondisi' => '5',
        ]);
        AturanPembukaanKelas::firstOrCreate(['kode_aturan' => 'MAX_CALON_SISWA'], [
            'nama_aturan' => 'Maksimal Kapasitas Kelas',
            'deskripsi' => 'Kapasitas maksimal siswa per kelompok jadwal.',
            'nilai_kondisi' => '13',
        ]);

        // 8. Seed Data Profil Siswa untuk siswa01 (Nur) + Waiting List + Notifikasi
        $siswaNur = Siswa::firstOrCreate(
            ['user_id' => $siswaUser->id],
            [
                'nama' => 'Nur',
                'no_whatsapp' => '081234567890',
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->subDays(10)->toDateString(),
                'status' => 'Menunggu',
            ]
        );

        $pendaftaranNur = Pendaftaran::firstOrCreate(
            ['siswa_id' => $siswaNur->id],
            [
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $levels['Elementary Level 1']->id,
                'jadwal_id' => $jadwals['Sen/Rab/Jum 15.00–16.30']->id,
                'tgl_daftar' => now()->subDays(10),
                'status' => 'Menunggu',
            ]
        );

        WaitingList::firstOrCreate(
            ['pendaftaran_id' => $pendaftaranNur->id],
            [
                'kelas_id' => $kelasEl1->id,
                'tgl_masuk' => now()->subDays(10),
                'lama_menunggu' => 10,
                'kesediaan_kelas_berjalan' => 'Bersedia',
                'status' => 'Menunggu',
            ]
        );

        Notifikasi::firstOrCreate(
            ['siswa_id' => $siswaNur->id, 'judul' => 'Pendaftaran berhasil'],
            [
                'jenis_notifikasi' => 'Pendaftaran',
                'pesan' => 'Data pendaftaran berhasil dicatat. Anda terdaftar pada waiting list untuk kelompok tujuan Elementary Level 1.',
                'tanggal_kirim' => now()->subDays(10),
                'status_baca' => false,
            ]
        );
    }
}
