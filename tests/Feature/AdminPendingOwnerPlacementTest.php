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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPendingOwnerPlacementTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private Level $levelEl1;
    private Jadwal $jadwal1;
    private Kelas $kelasEl1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();
        Role::firstOrCreate(['name' => 'Admin']);

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_pend',
            'email' => 'admin_pend@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->levelEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $this->kelasEl1 = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function makeCandidate(string $nama, string $riwayat, string $status, ?int $levelId = null): Pendaftaran
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        return Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'level_id' => $levelId,
            'jadwal_id' => $this->jadwal1->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => $status,
        ]);
    }

    public function test_pending_owner_list_filters_six_conditions_and_syncs_with_dashboard(): void
    {
        // 1. Belum diperiksa Owner (belum pernah kursus) -> PENDING (1)
        $this->makeCandidate('Calon Satu', 'Belum pernah', 'Pendaftaran Berhasil');

        // 2. Menunggu tes penempatan (pernah kursus) -> PENDING (2)
        $this->makeCandidate('Calon Dua', 'Pernah', 'Menunggu Penempatan');

        // 3. Sudah dites tetapi belum ditentukan kelas -> PENDING (3)
        $this->makeCandidate('Calon Tiga', 'Pernah', 'Sudah Dites');

        // 4. Sudah ditentukan kelas & level tetapi belum kelompok jadwal -> PENDING (4)
        $this->makeCandidate('Calon Empat', 'Belum pernah', 'Menunggu Penempatan', $this->levelEl1->id);

        // 5. Sudah ditentukan lengkap (kelas, level, jadwal) oleh Owner -> NOT PENDING
        $p5 = $this->makeCandidate('Calon Lima', 'Belum pernah', 'Pendaftaran Berhasil');
        $this->service->assignPlacementByOwner($p5, $this->kelasEl1);

        // 6. Sudah membayar dan masuk waiting list -> NOT PENDING
        $p6 = $this->makeCandidate('Calon Enam', 'Belum pernah', 'Pendaftaran Berhasil');
        $this->service->assignPlacementByOwner($p6, $this->kelasEl1);
        $this->service->submitPaymentProof($p6->fresh(), 'bukti/c6.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p6->fresh(), true, null, $this->admin->id);

        // Dashboard Admin count MUST equal exactly 4
        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('menungguProsesPenempatanCount', 4)
            ->assertViewHas('calonSiswaCount', 6)
            ->assertViewHas('waitingListCount', 1);

        // Clicking "Calon siswa menunggu keputusan penempatan Owner" shows ONLY the 4 pending candidates
        $this->actingAs($this->admin)->get('/admin/calon-siswa?filter=menunggu_owner')
            ->assertOk()
            ->assertSee('Calon Satu')
            ->assertSee('Belum diperiksa Owner')
            ->assertSee('Calon Dua')
            ->assertSee('Wajib tes penempatan (Owner)')
            ->assertSee('Calon Tiga')
            ->assertSee('Sudah dites (Menunggu kelas Owner)')
            ->assertSee('Calon Empat')
            ->assertSee('Kelas &amp; level ditentukan (Menunggu jadwal)', false)
            ->assertDontSee('Calon Lima')
            ->assertDontSee('Calon Enam');

        // All 6 students remain visible on Semua Calon Siswa
        $this->actingAs($this->admin)->get('/admin/calon-siswa')
            ->assertOk()
            ->assertSee('Calon Satu')
            ->assertSee('Calon Lima')
            ->assertSee('Calon Enam');
    }
}
