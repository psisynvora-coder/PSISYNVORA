<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MultiStudentDynamicSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Level $lvlConv1;
    private Level $lvlInter1;
    private Level $lvlElem1;
    private Jadwal $jdw1;
    private Jadwal $jdw2;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = $this->makeUser('Owner', 'owner_multi');
        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);
        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);
        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);

        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $this->jdw2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);
    }

    private function makeUser(string $role, string $username): User
    {
        $u = User::create([
            'name' => $role . ' ' . $username,
            'username' => $username,
            'email' => $username . '@iec.test',
            'email_verified_at' => now(),
            'status' => 'aktif',
            'password' => bcrypt('Password@123'),
        ]);
        $u->assignRole($role);
        return $u;
    }

    private function createStudent(string $username, string $nama, string $jenjang, string $riwayat, Jadwal $jdw): array
    {
        $u = $this->makeUser('Siswa', $username);
        $s = Siswa::create([
            'user_id' => $u->id,
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $s->id,
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'level_id' => null,
            'jadwal_id' => $jdw->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        return [$u, $s, $p];
    }

    public function test_seven_distinct_students_display_isolated_dynamic_status_across_all_portal_pages(): void
    {
        // Active alternative class for Conversation Level 1 on jdw2 (jdw1 NOT opened)
        $kelasConvJdw2 = Kelas::create([
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdw2->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // Active class for Elementary Level 1 on jdw1
        $kelasElemJdw1 = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // 1. Siswa 1: Menunggu penilaian Owner (Pernah kursus, belum dinilai)
        [$u1, $s1, $p1] = $this->createStudent('multi_s1', 'Siswa Satu Menunggu', 'SMA', 'Pernah', $this->jdw1);

        // 2. Siswa 2: Sudah mendapat hasil tes (nilai 82 -> Conversation Level 1, menunggu pilihan jadwal)
        [$u2, $s2, $p2] = $this->createStudent('multi_s2', 'Siswa Dua HasilTes', 'SMK', 'Pernah', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p2->id), ['total_nilai' => 82]);

        // 3. Siswa 3: Memilih tetap menunggu jadwal awal (Menunggu Pembukaan Kelas)
        [$u3, $s3, $p3] = $this->createStudent('multi_s3', 'Siswa Tiga TungguAwal', 'Umum', 'Pernah', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p3->id), ['total_nilai' => 88]);
        $this->actingAs($u3)->post(route('siswa.penawaran-jadwal.pilih'), ['aksi_jadwal' => 'tunggu_kelas']);

        // 4. Siswa 4: Memilih jadwal alternatif (Menunggu Pembayaran DP)
        [$u4, $s4, $p4] = $this->createStudent('multi_s4', 'Siswa Empat Alternatif', 'SMA', 'Pernah', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p4->id), ['total_nilai' => 91]);
        $this->actingAs($u4)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasConvJdw2->id,
        ]);

        // 5. Siswa 5: Membatalkan pendaftaran (Dibatalkan oleh Siswa)
        [$u5, $s5, $p5] = $this->createStudent('multi_s5', 'Siswa Lima Batal', 'SMP', 'Pernah', $this->jdw1);
        $this->actingAs($this->owner)->post(route('owner.aturan.tes.save', $p5->id), ['total_nilai' => 78]);
        $this->actingAs($u5)->post(route('siswa.penawaran-jadwal.pilih'), ['aksi_jadwal' => 'batalkan']);

        // 6. Siswa 6: Sudah masuk waiting list resmi (DP terverifikasi)
        [$u6, $s6, $p6] = $this->createStudent('multi_s6', 'Siswa Enam WaitingList', 'SMP', 'Belum pernah', $this->jdw1);
        $p6->update([
            'level_id' => $this->lvlElem1->id,
            'kelas_id' => $kelasElemJdw1->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'status' => 'Menunggu dalam Waiting List',
        ]);
        WaitingList::create([
            'pendaftaran_id' => $p6->id,
            'kelas_id' => $kelasElemJdw1->id,
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'tgl_masuk' => now()->subDays(3),
            'lama_menunggu' => 3,
            'ranking' => 1,
            'skor_saw' => 0.95,
            'status' => 'Menunggu',
        ]);

        // 7. Siswa 7: Sudah ditempatkan di kelas
        [$u7, $s7, $p7] = $this->createStudent('multi_s7', 'Siswa Tujuh Ditempatkan', 'SMA', 'Belum pernah', $this->jdw1);
        $p7->update([
            'level_id' => $this->lvlElem1->id,
            'kelas_id' => $kelasElemJdw1->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'status' => 'Ditempatkan',
        ]);
        $wl7 = WaitingList::create([
            'pendaftaran_id' => $p7->id,
            'kelas_id' => $kelasElemJdw1->id,
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'tgl_masuk' => now()->subDays(5),
            'lama_menunggu' => 5,
            'status' => 'Ditempatkan',
        ]);
        DB::table('penempatan_kelas')->insert([
            'waiting_list_id' => $wl7->id,
            'kelas_id' => $kelasElemJdw1->id,
            'tgl_penempatan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Verify strict data isolation & exact status per student across Dashboard, Penawaran Jadwal, Status Waiting List, Posisi Antrean, Konfirmasi
        // Student 1
        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))->assertOk()
            ->assertSee('Siswa Satu Menunggu')->assertSee('Menunggu Penilaian')
            ->assertDontSee('Siswa Dua HasilTes')->assertDontSee('Siswa Tiga TungguAwal');

        // Student 2
        $this->actingAs($u2)->get(route('siswa.dashboard'))->assertOk()->assertSee('Menunggu Pilihan Jadwal');
        $this->actingAs($u2)->get(route('siswa.penawaran-jadwal'))->assertOk()
            ->assertSee('Siswa Dua HasilTes')->assertSee('82')->assertSee('Conversation')->assertSee('Menunggu Pilihan Jadwal')
            ->assertDontSee('Siswa Satu Menunggu');

        // Student 3
        $this->actingAs($u3)->get(route('siswa.dashboard'))->assertOk()->assertSee('Menunggu Pembukaan Kelas');
        $this->actingAs($u3)->get(route('siswa.status-waiting-list'))->assertOk()->assertSee('Menunggu Pembukaan Kelas');
        $this->actingAs($u3)->get(route('siswa.posisi-antrean'))->assertOk()->assertSee('1 dari 1');

        // Student 4
        $this->actingAs($u4)->get(route('siswa.dashboard'))->assertOk()->assertSee('Menunggu Pembayaran DP');
        $this->actingAs($u4)->get(route('siswa.penawaran-jadwal'))->assertOk()
            ->assertSee('Siswa Empat Alternatif')->assertSee('Pilih Jadwal Alternatif');

        // Student 5
        $this->actingAs($u5)->get(route('siswa.dashboard'))->assertOk()->assertSee('Dibatalkan oleh Siswa');
        $this->actingAs($u5)->get(route('siswa.status-waiting-list'))->assertOk()->assertSee('Dibatalkan oleh Siswa');

        // Student 6
        $this->actingAs($u6)->get(route('siswa.dashboard'))->assertOk()->assertSee('DP Terverifikasi');
        $this->actingAs($u6)->get(route('siswa.status-waiting-list'))->assertOk()->assertSee('Menunggu dalam Waiting List');
        $this->actingAs($u6)->get(route('siswa.posisi-antrean'))->assertOk()->assertSee('1 dari 1');

        // Student 7
        $this->actingAs($u7)->get(route('siswa.dashboard'))->assertOk()->assertSee('Sudah Ditempatkan');
        $this->actingAs($u7)->get(route('siswa.konfirmasi'))->assertOk()->assertSee('Elementary')->assertSee('Level 1');
    }
}
