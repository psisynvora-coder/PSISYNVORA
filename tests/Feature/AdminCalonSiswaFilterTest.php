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

class AdminCalonSiswaFilterTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private Kelas $kelasEl1;
    private Jadwal $jadwal1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();
        Role::firstOrCreate(['name' => 'Admin']);

        $this->admin = User::create([
            'name' => 'Admin Filter',
            'username' => 'admin_filter',
            'email' => 'admin_filter@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $this->kelasEl1 = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 2,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function makeCandidate(string $nama, string $wa, string $status = 'Menunggu Penempatan Owner'): Pendaftaran
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'no_whatsapp' => $wa,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        return Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $this->jadwal1->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => $status,
        ]);
    }

    public function test_all_eight_status_dropdown_filters_and_search_work_accurately(): void
    {
        // 1. Menunggu Penempatan Owner (no owner placement, no payment)
        $p1 = $this->makeCandidate('Alpha Baru', '081111111111', 'Menunggu Penempatan Owner');

        // 2. Menunggu Penempatan (payment verified, but Owner has NOT placed yet)
        $p2 = $this->makeCandidate('Beta Belum Owner', '082222222222', 'Menunggu Penempatan');
        $this->service->submitPaymentProof($p2, 'bukti/beta.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p2->fresh(), true, null, $this->admin->id);

        // 3. Menunggu Pembayaran (Owner placed, no proof uploaded yet)
        $p3 = $this->makeCandidate('Gamma Belum Bayar', '083333333333', 'Menunggu Penempatan Owner');
        $this->service->assignPlacementByOwner($p3, $this->kelasEl1);

        // 4. Menunggu Verifikasi Pembayaran (proof uploaded, awaiting Admin)
        $p4 = $this->makeCandidate('Delta Tunggu Verif', '084444444444', 'Menunggu Penempatan Owner');
        $this->service->assignPlacementByOwner($p4, $this->kelasEl1);
        $this->service->submitPaymentProof($p4->fresh(), 'bukti/delta.jpg', 'Tunai');

        // 5. Perlu Perbaikan Pembayaran
        $p5 = $this->makeCandidate('Epsilon Perbaikan', '085555555555', 'Menunggu Penempatan Owner');
        $this->service->assignPlacementByOwner($p5, $this->kelasEl1);
        $this->service->submitPaymentProof($p5->fresh(), 'bukti/eps.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p5->fresh(), false, 'Kurang jelas', $this->admin->id);

        // 6. Menunggu dalam Waiting List (Owner placed + Admin verified)
        $p6 = $this->makeCandidate('Zeta Resmi WL', '086666666666', 'Menunggu Penempatan Owner');
        $this->service->assignPlacementByOwner($p6, $this->kelasEl1);
        $this->service->submitPaymentProof($p6->fresh(), 'bukti/zeta.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p6->fresh(), true, null, $this->admin->id);

        // 1. Semua Status -> all 6
        $this->actingAs($this->admin)->get('/admin/calon-siswa')
            ->assertOk()
            ->assertSee('Daftar Seluruh Calon Siswa (6)');

        // 2. Menunggu Penempatan Owner -> Alpha & Beta (neither has Owner placement)
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+Penempatan+Owner')
            ->assertOk()
            ->assertSee('Alpha Baru')
            ->assertSee('Beta Belum Owner')
            ->assertDontSee('Gamma Belum Bayar')
            ->assertDontSee('Zeta Resmi WL');

        // 3. Alias lama: Menunggu Penempatan & Pendaftaran Berhasil tetap mengembalikan hasil yang sama
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+Penempatan')
            ->assertOk()
            ->assertSee('Alpha Baru')
            ->assertSee('Beta Belum Owner')
            ->assertDontSee('Gamma Belum Bayar')
            ->assertDontSee('Zeta Resmi WL');

        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Pendaftaran+Berhasil')
            ->assertOk()
            ->assertSee('Alpha Baru')
            ->assertSee('Beta Belum Owner')
            ->assertDontSee('Gamma Belum Bayar');

        // 4. Menunggu Pembayaran -> only Gamma
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+Pembayaran')
            ->assertOk()
            ->assertSee('Gamma Belum Bayar')
            ->assertDontSee('Delta Tunggu Verif')
            ->assertDontSee('Alpha Baru');

        // 5. Menunggu Verifikasi Pembayaran -> only Delta
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+Verifikasi+Pembayaran')
            ->assertOk()
            ->assertSee('Delta Tunggu Verif')
            ->assertDontSee('Gamma Belum Bayar')
            ->assertDontSee('Zeta Resmi WL');

        // 6. Perlu Perbaikan Pembayaran -> only Epsilon
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Perlu+Perbaikan+Pembayaran')
            ->assertOk()
            ->assertSee('Epsilon Perbaikan')
            ->assertDontSee('Delta Tunggu Verif');

        // 7. Menunggu dalam Waiting List -> only Zeta (NOT Beta whose Owner placement is missing!)
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+dalam+Waiting+List')
            ->assertOk()
            ->assertSee('Zeta Resmi WL')
            ->assertDontSee('Beta Belum Owner')
            ->assertDontSee('Gamma Belum Bayar');

        // 8. Ditempatkan -> Gamma, Delta, Epsilon, Zeta (all have Owner placement; Gamma still shows Pembayaran: Menunggu Pembayaran)
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Ditempatkan')
            ->assertOk()
            ->assertSee('Gamma Belum Bayar')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Delta Tunggu Verif')
            ->assertSee('Epsilon Perbaikan')
            ->assertSee('Zeta Resmi WL')
            ->assertDontSee('Alpha Baru')
            ->assertDontSee('Beta Belum Owner');

        // Combined filter + WhatsApp search
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Ditempatkan&q=083333333333')
            ->assertOk()
            ->assertSee('Gamma Belum Bayar')
            ->assertDontSee('Zeta Resmi WL');

        // Empty filter result shows clear message
        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Perlu+Perbaikan+Pembayaran&q=TidakAda')
            ->assertOk()
            ->assertSee('Tidak ada data calon siswa yang sesuai dengan filter');

        // Verify read-only: p1 status was never mutated by filtering
        $this->assertSame('Menunggu Penempatan Owner', $p1->fresh()->status);
    }

    public function test_unpaid_student_with_status_menunggu_appears_in_menunggu_pembayaran_and_not_official_waiting_list(): void
    {
        // Reproduces exact reported bug: Owner placed, payment status is 'Menunggu' (no proof),
        // even if a legacy waiting_lists row exists, student MUST appear in Menunggu Pembayaran
        // and MUST NOT be counted in Resmi Waiting List.
        $pUnpaid = $this->makeCandidate('Siswa Unpaid Menunggu', '087777777777', 'Menunggu');
        $pUnpaid->update([
            'level_id' => $this->kelasEl1->level_id,
            'kelas_id' => $this->kelasEl1->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Menunggu',
            'bukti_pembayaran' => null,
        ]);

        \App\Models\WaitingList::create([
            'pendaftaran_id' => $pUnpaid->id,
            'kelas_id' => $this->kelasEl1->id,
            'tgl_masuk' => now(),
            'status' => 'Menunggu',
        ]);

        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+Pembayaran')
            ->assertOk()
            ->assertSee('Siswa Unpaid Menunggu')
            ->assertViewHas('totalPendaftar', 1)
            ->assertViewHas('menungguOwnerCount', 0)
            ->assertViewHas('menungguPembayaranCount', 1)
            ->assertViewHas('waitingListCount', 0);

        $this->actingAs($this->admin)->get('/admin/calon-siswa?status=Menunggu+dalam+Waiting+List')
            ->assertOk()
            ->assertDontSee('Siswa Unpaid Menunggu');
    }
}
