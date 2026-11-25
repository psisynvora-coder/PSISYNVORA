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

class AdminProsesSawTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private Kelas $kelasActive;
    private Kelas $kelasFull;
    private Kelas $kelasTwoMonths;
    private Jadwal $jadwal1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();
        Role::firstOrCreate(['name' => 'Admin']);

        $this->admin = User::create([
            'name' => 'Admin SAW',
            'username' => 'admin_saw',
            'email' => 'admin_saw@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $lvlEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $lvlCh1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $lvlInt1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);

        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        $this->kelasActive = Kelas::create([
            'level_id' => $lvlEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $this->kelasFull = Kelas::create([
            'level_id' => $lvlCh1->id,
            'jadwal_id' => $this->jadwal1->id,
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Penuh',
        ]);

        $this->kelasTwoMonths = Kelas::create([
            'level_id' => $lvlInt1->id,
            'jadwal_id' => $this->jadwal1->id,
            'kuota' => 13,
            'jumlah_siswa' => 7,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Kesediaan Mengikuti Kelas Berjalan', 'jenis' => 'Benefit', 'bobot' => 0.25]);
    }

    private function enrollOfficialCandidate(string $nama, int $lamaMenunggu, string $kesediaan): WaitingList
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays($lamaMenunggu)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'jadwal_id' => $this->jadwal1->id,
            'tgl_daftar' => now()->subDays($lamaMenunggu),
            'status' => 'Pendaftaran Berhasil',
        ]);

        $this->service->assignPlacementByOwner($p, $this->kelasActive);
        $this->service->submitPaymentProof($p->fresh(), 'bukti/' . $p->id . '.jpg', 'Transfer');
        $this->service->verifyPaymentByAdmin($p->fresh(), true, null, $this->admin->id);

        $wl = WaitingList::where('pendaftaran_id', $p->id)->firstOrFail();
        $wl->update([
            'lama_menunggu' => $lamaMenunggu,
            'kesediaan_kelas_berjalan' => $kesediaan,
        ]);

        return $wl->fresh();
    }

    public function test_active_class_without_candidates_disables_saw(): void
    {
        $this->actingAs($this->admin)->get('/admin/proses-saw?kelas_id=' . $this->kelasActive->id)
            ->assertOk()
            ->assertSee('Belum ada siswa resmi dalam waiting list untuk kelompok ini.')
            ->assertViewHas('canRunSaw', false)
            ->assertViewHas('canProceedPlacement', false);
    }

    public function test_full_and_two_month_classes_reject_saw_computation(): void
    {
        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $this->kelasFull->id,
        ])->assertSessionHasErrors('saw');

        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $this->kelasTwoMonths->id,
        ])->assertSessionHasErrors('saw');
    }

    public function test_unverified_candidate_is_excluded_and_incomplete_criteria_is_rejected(): void
    {
        // Unverified payment candidate -> must NOT appear in SAW
        $siswaUnverif = Siswa::create([
            'nama' => 'Siswa Belum Verif',
            'no_whatsapp' => '081200000099',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pUnverif = Pendaftaran::create([
            'siswa_id' => $siswaUnverif->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'jadwal_id' => $this->jadwal1->id,
            'tgl_daftar' => now(),
            'status' => 'Pendaftaran Berhasil',
        ]);
        $this->service->assignPlacementByOwner($pUnverif, $this->kelasActive);
        $this->service->submitPaymentProof($pUnverif->fresh(), 'bukti/unverif.jpg', 'Transfer');

        // Official candidate with missing C3 (kesediaan empty)
        $wlIncomplete = $this->enrollOfficialCandidate('Kandidat C3 Kosong', 10, '');

        $this->actingAs($this->admin)->get('/admin/proses-saw?kelas_id=' . $this->kelasActive->id)
            ->assertOk()
            ->assertSee('Kandidat C3 Kosong')
            ->assertDontSee('Siswa Belum Verif');

        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $this->kelasActive->id,
        ])->assertSessionHasErrors('saw');

        // Complete C3 and compute SAW -> succeeds and unlocks Lanjut Penempatan
        $wlIncomplete->update(['kesediaan_kelas_berjalan' => 'Bersedia']);
        $this->enrollOfficialCandidate('Kandidat Prioritas Rendah', 2, 'Tidak Bersedia');

        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $this->kelasActive->id,
        ])->assertRedirect('/admin/proses-saw?kelas_id=' . $this->kelasActive->id);

        $this->actingAs($this->admin)->get('/admin/proses-saw?kelas_id=' . $this->kelasActive->id)
            ->assertOk()
            ->assertViewHas('canProceedPlacement', true)
            ->assertSee('Nilai C1')
            ->assertSee('Nilai C2')
            ->assertSee('Nilai C3')
            ->assertSee('10,00');
    }
}
