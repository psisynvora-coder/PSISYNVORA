<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $adminUser;
    private User $siswaUser;
    private Kelas $kelasOpen;
    private Kelas $kelasTwoMonthsOld;
    private Jadwal $jadwal1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->adminUser = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_test',
            'email' => 'admin@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->adminUser->assignRole('Admin');

        $this->siswaUser = User::create([
            'name' => 'Siswa Test',
            'username' => 'siswa_test',
            'email' => 'siswa@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $this->siswaUser->assignRole('Siswa');

        $levelEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $levelCh1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);

        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        $this->kelasOpen = Kelas::create([
            'level_id' => $levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => now()->subWeeks(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        $this->kelasTwoMonthsOld = Kelas::create([
            'level_id' => $levelCh1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 9,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
    }

    private function createPendaftaran(string $nama, string $status = 'Pendaftaran Berhasil'): Pendaftaran
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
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

    public function test_admin_dashboard_reflects_all_seven_student_conditions_accurately(): void
    {
        // 1. Baru mendaftar
        $this->createPendaftaran('Siswa Baru Daftar', 'Pendaftaran Berhasil');

        // 2. Menunggu penempatan Owner
        $this->createPendaftaran('Siswa Menunggu Owner', 'Menunggu Penempatan');

        // 3. Menunggu pembayaran DP (Owner assigned, unpaid)
        $pUnpaid = $this->createPendaftaran('Siswa Belum Bayar');
        $this->service->assignPlacementByOwner($pUnpaid, $this->kelasOpen);

        // 4. Menunggu verifikasi Admin
        $pVerif = $this->createPendaftaran('Siswa Tunggu Verif');
        $this->service->assignPlacementByOwner($pVerif, $this->kelasOpen);
        $this->service->submitPaymentProof($pVerif->fresh(), 'bukti/verif.jpg');

        // 5. Pembayaran perlu diperbaiki
        $pRev = $this->createPendaftaran('Siswa Perlu Perbaikan');
        $this->service->assignPlacementByOwner($pRev, $this->kelasOpen);
        $this->service->submitPaymentProof($pRev->fresh(), 'bukti/rev.jpg');
        $this->service->verifyPaymentByAdmin($pRev->fresh(), false, 'Kurang jelas');

        // 6. Resmi masuk waiting list (2 students with SAW rankings)
        $pWl1 = $this->createPendaftaran('Siswa Antrean Pertama');
        $this->service->assignPlacementByOwner($pWl1, $this->kelasOpen);
        $this->service->submitPaymentProof($pWl1->fresh(), 'bukti/wl1.jpg');
        $this->service->verifyPaymentByAdmin($pWl1->fresh(), true);
        $wl1 = WaitingList::where('pendaftaran_id', $pWl1->id)->firstOrFail();

        $pWl2 = $this->createPendaftaran('Siswa Antrean Kedua');
        $this->service->assignPlacementByOwner($pWl2, $this->kelasOpen);
        $this->service->submitPaymentProof($pWl2->fresh(), 'bukti/wl2.jpg');
        $this->service->verifyPaymentByAdmin($pWl2->fresh(), true);
        $wl2 = WaitingList::where('pendaftaran_id', $pWl2->id)->firstOrFail();

        $this->service->applySawRankings([
            $wl2->id => ['skor_saw' => 0.94, 'ranking' => 1],
            $wl1->id => ['skor_saw' => 0.81, 'ranking' => 2],
        ]);

        // 7. Sudah mendapatkan penempatan (completed â€” must NOT show in Waiting List table)
        $pPlaced = $this->createPendaftaran('Siswa Sudah Ditempatkan');
        $this->service->assignPlacementByOwner($pPlaced, $this->kelasOpen);
        $this->service->submitPaymentProof($pPlaced->fresh(), 'bukti/placed.jpg');
        $this->service->verifyPaymentByAdmin($pPlaced->fresh(), true);
        $wlPlaced = WaitingList::where('pendaftaran_id', $pPlaced->id)->firstOrFail();
        $wlPlaced->update(['status' => 'Ditempatkan']);
        $pPlaced->update(['status' => 'Ditempatkan']);
        DB::table('penempatan_kelas')->insert([
            'waiting_list_id' => $wlPlaced->id,
            'kelas_id' => $this->kelasOpen->id,
            'tgl_penempatan' => now()->toDateString(),
            'status' => 'Ditempatkan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->get('/admin/dashboard');

        $response->assertOk()
            ->assertViewHas('calonSiswaCount', 8)
            ->assertViewHas('menungguVerifikasiCount', 1)
            ->assertViewHas('waitingListCount', 2)
            ->assertViewHas('kelompokKelasAktifCount', 1)
            ->assertViewHas('menungguProsesPenempatanCount', 2)
            ->assertSee('Pekerjaan Hari Ini')
            ->assertSee('Verifikasi Pembayaran')
            ->assertSee('Penawaran Jadwal')
            ->assertSee('Kondisi Kelas')
            ->assertSee('Pendaftaran Terbaru')
            ->assertSee('Perkembangan Pendaftaran')
            ->assertSee('pendaftaran susulan tutup')
            ->assertViewHas('waitingListTerbaru', function ($wlList) {
                $names = $wlList->map(fn ($wl) => $wl->pendaftaran?->siswa?->nama)->values()->all();
                return $names === ['Siswa Antrean Kedua', 'Siswa Antrean Pertama'];
            })
            ->assertViewHas('kelasAktifList', function ($kelasList) {
                $closedRow = $kelasList->firstWhere('id', $this->kelasTwoMonthsOld->id);
                return $closedRow !== null
                    && $closedRow['status_penerimaan'] === 'Ditutup'
                    && $closedRow['terkunci_dua_bulan'] === true;
            });

        // Verify Admin can verify payment via the Verifikasi Pembayaran route and student enters waiting list
        $this->actingAs($this->adminUser)
            ->post('/admin/verifikasi-pembayaran/' . $pVerif->id, ['keputusan' => 'valid'])
            ->assertRedirect('/admin/verifikasi-pembayaran');

        $this->assertNotNull(WaitingList::where('pendaftaran_id', $pVerif->id)->first());

        // Verify RBAC: Siswa cannot access Admin dashboard
        $this->actingAs($this->siswaUser)->get('/admin/dashboard')->assertForbidden();
    }
}
