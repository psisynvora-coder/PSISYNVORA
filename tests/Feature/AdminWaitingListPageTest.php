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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminWaitingListPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Level $levelCh1;
    private Level $levelEl1;
    private Jadwal $jadwal1;
    private Jadwal $jadwal2;
    private Kelas $kelasEl1;
    private Kelas $kelasCh1;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->admin = User::create([
            'name' => 'Admin WL Test',
            'username' => 'admin_wl_test',
            'email' => 'admin.wl@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $this->levelCh1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $this->levelEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);

        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $this->jadwal2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);

        $this->kelasEl1 = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'periode_selesai' => now()->addMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        $this->kelasCh1 = Kelas::create([
            'level_id' => $this->levelCh1->id,
            'jadwal_id' => $this->jadwal2->id,
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'periode_selesai' => now()->addMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
    }

    private function createOfficialCandidate(string $nama, Kelas $kelas, Jadwal $prefJadwal, int $lamaMenunggu): WaitingList
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => $kelas->level_id === $this->levelCh1->id ? 'SD' : 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays($lamaMenunggu)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $siswa->jenjang_pendidikan,
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $kelas->level_id,
            'jadwal_id' => $prefJadwal->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays($lamaMenunggu),
            'status' => 'Menunggu dalam Waiting List',
        ]);

        return WaitingList::create([
            'pendaftaran_id' => $pendaftaran->id,
            'kelas_id' => $kelas->id,
            'tgl_masuk' => now()->subDays($lamaMenunggu),
            'lama_menunggu' => $lamaMenunggu,
            'kesediaan_kelas_berjalan' => 'Bersedia',
            'status' => 'Menunggu',
        ]);
    }

    public function test_waiting_list_empty_filter_saw_ranking_and_placement_sync(): void
    {
        // 1. Kondisi Waiting List kosong -> pesan baku, tanpa tombol Buka Verifikasi Pembayaran
        $this->actingAs($this->admin)->get(route('admin.waiting-list'))
            ->assertOk()
            ->assertSee('Belum ada siswa yang memenuhi syarat untuk masuk Waiting List pada kelompok ini.')
            ->assertDontSee('Buka Verifikasi Pembayaran')
            ->assertSee('Buka Pengurutan Prioritas')
            ->assertSee('Buka Penempatan Siswa');

        // 2. Tambahkan beberapa kandidat uji (2 di Elementary Level 1, 1 di Children Level 1)
        $wlPrioritas1 = $this->createOfficialCandidate('Dummy Prioritas Utama', $this->kelasEl1, $this->jadwal1, 15);
        $wlPrioritas2 = $this->createOfficialCandidate('Dummy Prioritas Kedua', $this->kelasEl1, $this->jadwal2, 5);
        $this->createOfficialCandidate('Dummy Anak SD', $this->kelasCh1, $this->jadwal2, 8);

        $this->actingAs($this->admin)->get(route('admin.waiting-list'))
            ->assertOk()
            ->assertSee('Dummy Prioritas Utama')
            ->assertSee('Dummy Prioritas Kedua')
            ->assertSee('Dummy Anak SD')
            ->assertSee('Belum dihitung');

        // 3. Filter kategori kelas & jadwal -> hanya tampil yang cocok
        $this->actingAs($this->admin)->get(route('admin.waiting-list', [
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
        ]))
            ->assertOk()
            ->assertSee('Dummy Prioritas Utama')
            ->assertSee('Dummy Prioritas Kedua')
            ->assertDontSee('Dummy Anak SD');

        // 4 & 5. Jalankan perhitungan SAW di backend -> ranking 1 & 2 tampil berurutan
        $service = new WaitingListService();
        $service->computeSawForKelas($this->kelasEl1->id);

        $this->assertSame(1, (int) $wlPrioritas1->fresh()->ranking);
        $this->assertSame(2, (int) $wlPrioritas2->fresh()->ranking);

        $wlPage = $this->actingAs($this->admin)->get(route('admin.waiting-list', [
            'level_id' => $this->levelEl1->id,
        ]));
        $wlPage->assertOk();
        $wlPage->assertSeeInOrder(['#1', 'Dummy Prioritas Utama', '#2', 'Dummy Prioritas Kedua'])
            ->assertSee('Waiting List Resmi')
            ->assertSee('Menunggu Pembayaran DP')
            ->assertSee('Daftar Minat')
            ->assertSee('Kelas Terbuka')
            ->assertSee('Catatan Prioritas SAW')
            ->assertSee('Hitung SAW');

        // Tab Daftar Minat & Menunggu Pembayaran DP dapat dibuka tanpa error
        $this->actingAs($this->admin)->get(route('admin.waiting-list', ['tab' => 'menunggu_dp']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.waiting-list', ['tab' => 'daftar_minat']))->assertOk();

        // 6. Sinkronisasi hasil ranking dengan halaman Penempatan Siswa
        $placePage = $this->actingAs($this->admin)->get(route('admin.penempatan-siswa', [
            'kelas_id' => $this->kelasEl1->id,
        ]));
        $placePage->assertOk();
        $placePage->assertSeeInOrder(['Dummy Prioritas Utama', 'Dummy Prioritas Kedua']);
    }
}
