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
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        $this->kelasActive = Kelas::create([
            'level_id' => $lvlEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $this->kelasFull = Kelas::create([
            'level_id' => $lvlCh1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Penuh',
        ]);

        $this->kelasTwoMonths = Kelas::create([
            'level_id' => $lvlInt1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 7,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);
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
        $this->service->submitPaymentProof($p->fresh(), 'bukti/' . $p->id . '.jpg', 'Tunai');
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
            ->assertSee('Belum ada siswa dalam Waiting List untuk kelompok ini.')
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
        $this->service->submitPaymentProof($pUnverif->fresh(), 'bukti/unverif.jpg', 'Tunai');

        // Dua kandidat resmi (DP terverifikasi Admin) pada kelompok kelas yang sama
        $wlPrioritas = $this->enrollOfficialCandidate('Kandidat Prioritas Tinggi', 10, 'Bersedia');
        $wlRendah = $this->enrollOfficialCandidate('Kandidat Prioritas Rendah', 2, 'Bersedia');

        $this->actingAs($this->admin)->get('/admin/proses-saw?kelas_id=' . $this->kelasActive->id)
            ->assertOk()
            ->assertSee('Kandidat Prioritas Tinggi')
            ->assertSee('Kandidat Prioritas Rendah')
            ->assertDontSee('Siswa Belum Verif');

        // Konfigurasi kriteria SAW tidak lengkap (C3 Ketersediaan Guru dihapus) -> perhitungan wajib ditolak
        KriteriaSaw::where('kode', 'C3')->delete();
        $this->assertSame(2, KriteriaSaw::count());

        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $this->kelasActive->id,
        ])->assertSessionHasErrors('saw');

        $this->assertNull($wlPrioritas->fresh()->skor_saw);
        $this->assertNull($wlRendah->fresh()->skor_saw);

        // Konfigurasi C3 dibuat kembali -> ketiga kriteria lengkap, perhitungan berhasil
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $this->kelasActive->id,
        ])->assertRedirect('/admin/proses-saw?kelas_id=' . $this->kelasActive->id)
            ->assertSessionHas('success');

        // Perhitungan manual (rumus terbaru):
        // C1 = selisih hari tgl_daftar + 1 -> Tinggi = 11, Rendah = 3 (max C1 = 11)
        // C2 = jadwal cocok = 5 (keduanya), C3 = guru tersedia pada jadwal cocok = 3 (keduanya)
        // Vi Tinggi = 0,40*(11/11) + 0,35*(5/5) + 0,25*(3/3) = 1,0000
        // Vi Rendah = 0,40*(3/11) + 0,35*(5/5) + 0,25*(3/3) = 0,7091 -> skor_saw 0,71
        $wlPrioritas->refresh();
        $wlRendah->refresh();
        $this->assertEqualsWithDelta(1.00, (float) $wlPrioritas->skor_saw, 0.001);
        $this->assertEqualsWithDelta(0.71, (float) $wlRendah->skor_saw, 0.001);
        $this->assertSame(1, (int) $wlPrioritas->ranking);
        $this->assertSame(2, (int) $wlRendah->ranking);

        // Siswa yang DP-nya belum diverifikasi tetap tidak masuk perhitungan SAW
        $this->assertNull(WaitingList::where('pendaftaran_id', $pUnverif->id)->value('skor_saw'));
        $this->assertNull(WaitingList::where('pendaftaran_id', $pUnverif->id)->value('ranking'));

        $this->actingAs($this->admin)->get('/admin/proses-saw?kelas_id=' . $this->kelasActive->id)
            ->assertOk()
            ->assertViewHas('canProceedPlacement', true)
            ->assertSee('Nilai C1')
            ->assertSee('Nilai C2')
            ->assertSee('Nilai C3')
            ->assertSee('11,00')
            ->assertDontSee('Siswa Belum Verif');
    }

    public function test_dropdown_only_lists_active_eligible_classes_with_valid_jenjang(): void
    {
        $legacyClass = Kelas::create([
            'level_id' => $this->kelasActive->level_id,
            'jadwal_id' => $this->kelasActive->jadwal_id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => '2026-08-01',
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);

        $resp = $this->actingAs($this->admin)->get(route('admin.proses-saw'));
        $resp->assertOk();

        $options = $resp->viewData('kelasOptions');
        $optionIds = $options->pluck('id')->all();

        $this->assertContains($this->kelasActive->id, $optionIds);
        $this->assertNotContains($legacyClass->id, $optionIds);
        $this->assertNotContains($this->kelasFull->id, $optionIds);
        $this->assertNotContains($this->kelasTwoMonths->id, $optionIds);
    }
}
