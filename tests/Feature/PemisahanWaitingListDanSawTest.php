<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PemisahanWaitingListDanSawTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $owner;
    private User $admin;
    private Level $lvlEl1;
    private Level $lvlInter1;
    private Jadwal $jdwSesi1;
    private Jadwal $jdwSesi2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = $this->createUser('Owner', 'owner_saw_sep');
        $this->admin = $this->createUser('Admin', 'admin_saw_sep');

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $this->lvlEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);

        $this->jdwSesi1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $this->jdwSesi2 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sen/Rab/Jum 16.30–18.00',
        ]);
    }

    private function createUser(string $role, string $username): User
    {
        $u = User::create([
            'name' => $role . ' ' . $username,
            'username' => $username,
            'email' => $username . '@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function createVerifiedWaitingCandidate(
        string $username,
        string $nama,
        string $riwayatKursus,
        Kelas $kelas,
        Jadwal $prefJadwal,
        int $daysAgoDaftar,
        ?int $daysAgoMasuk = null
    ): array {
        $user = $this->createUser('Siswa', $username);

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => '0812' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayatKursus,
            'tgl_daftar' => now()->subDays($daysAgoDaftar)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayatKursus,
            'level_id' => $kelas->level_id,
            'jadwal_id' => $prefJadwal->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays($daysAgoDaftar),
            'status' => 'Menunggu dalam Waiting List',
            'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
        ]);

        if ($riwayatKursus === 'Pernah') {
            TesPenempatan::create([
                'pendaftaran_id' => $pendaftaran->id,
                'siswa_id' => $siswa->id,
                'owner_id' => $this->owner->id,
                'total_nilai' => 45,
                'level_id' => $kelas->level_id,
                'jadwal_id' => $kelas->jadwal_id,
                'kelas_id' => $kelas->id,
                'keputusan_penempatan' => 'Kelompok Tersedia (Siap Penempatan)',
                'status_hasil' => TesPenempatan::STATUS_SELESAI_PENEMPATAN,
                'dinilai_at' => now()->subDays($daysAgoDaftar),
            ]);
        }

        $wl = WaitingList::create([
            'pendaftaran_id' => $pendaftaran->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelas->id,
            'level_id' => $kelas->level_id,
            'jadwal_id' => $kelas->jadwal_id,
            'tgl_masuk' => now()->subDays($daysAgoMasuk ?? $daysAgoDaftar),
            'lama_menunggu' => $daysAgoDaftar + 1,
            'kesediaan_kelas_berjalan' => 'Bersedia',
            'status' => 'Menunggu',
        ]);

        return [$user, $siswa, $pendaftaran, $wl];
    }

    public function test_waiting_list_separates_siswa_baru_and_pernah_kursus_across_admin_and_siswa_pages(): void
    {
        $kelas = Kelas::create([
            'level_id' => $this->lvlEl1->id,
            'jadwal_id' => $this->jdwSesi1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$uBaru1, , , $wlBaru1] = $this->createVerifiedWaitingCandidate('baru_1', 'Raka Baru', 'Belum pernah', $kelas, $this->jdwSesi1, 13);
        [, , , $wlBaru2] = $this->createVerifiedWaitingCandidate('baru_2', 'Dina Baru', 'Belum pernah', $kelas, $this->jdwSesi1, 7);
        [$uPernah1, , , $wlPernah1] = $this->createVerifiedWaitingCandidate('pernah_1', 'Farhan Pernah', 'Pernah', $kelas, $this->jdwSesi1, 17);

        // Tab Siswa Baru hanya menampilkan Raka & Dina (TIDAK menampilkan Farhan)
        $this->actingAs($this->admin)->get(route('admin.waiting-list', ['tab' => 'resmi']))
            ->assertOk()
            ->assertSee('Raka Baru')
            ->assertSee('Dina Baru')
            ->assertDontSee('Farhan Pernah');

        // Tab Pernah Kursus hanya menampilkan Farhan (TIDAK menampilkan Raka & Dina)
        $this->actingAs($this->admin)->get(route('admin.waiting-list', ['tab' => 'pernah_kursus']))
            ->assertOk()
            ->assertSee('Farhan Pernah')
            ->assertDontSee('Raka Baru')
            ->assertDontSee('Dina Baru');

        // Portal Siswa: masing-masing melihat total antrean HANYA di jalurnya sendiri (Siswa Baru: 2, Pernah Kursus: 1)
        $this->actingAs($uBaru1)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertViewHas('queuePosition', 1)
            ->assertViewHas('queueTotal', 2)
            ->assertViewHas('jalurWaitingList', WaitingListService::JALUR_SISWA_BARU)
            ->assertSee('#1')
            ->assertSee('dari 2');

        $this->actingAs($uPernah1)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertViewHas('queuePosition', 1)
            ->assertViewHas('queueTotal', 1)
            ->assertViewHas('jalurWaitingList', WaitingListService::JALUR_PERNAH_KURSUS)
            ->assertSee('#1')
            ->assertSee('dari 1');

        $this->assertNotNull($wlBaru1->id);
        $this->assertNotNull($wlBaru2->id);
        $this->assertNotNull($wlPernah1->id);
    }

    public function test_shared_normalization_single_saw_standard_and_fair_one_slot_allocation(): void
    {
        // Kapasitas 13, sudah terisi 12 -> TERSISA 1 SLOT GABUNGAN
        $kelas = Kelas::create([
            'level_id' => $this->lvlEl1->id,
            'jadwal_id' => $this->jdwSesi1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Jalur Siswa Baru: Raka (C1=14, C2=5, C3=3), Dina (C1=8, C2=5, C3=3)
        [, , , $wlRaka] = $this->createVerifiedWaitingCandidate('raka_sb', 'Raka Siswa Baru', 'Belum pernah', $kelas, $this->jdwSesi1, 13);
        [, , , $wlDina] = $this->createVerifiedWaitingCandidate('dina_sb', 'Dina Siswa Baru', 'Belum pernah', $kelas, $this->jdwSesi1, 7);

        // Jalur Pernah Kursus: Farhan (C1=18, C2=5, C3=3), Nadia (C1=6, C2=3 hari sama beda sesi, C3=2)
        [, , $pFarhan, $wlFarhan] = $this->createVerifiedWaitingCandidate('farhan_pk', 'Farhan Pernah Kursus', 'Pernah', $kelas, $this->jdwSesi1, 17);
        [, , , $wlNadia] = $this->createVerifiedWaitingCandidate('nadia_pk', 'Nadia Pernah Kursus', 'Pernah', $kelas, $this->jdwSesi2, 5);

        // Jalankan 1 standar SAW lewat Admin
        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $kelas->id,
        ])->assertRedirect(route('admin.proses-saw', ['kelas_id' => $kelas->id]))
            ->assertSessionHas('success');

        // Peringkat terpisah per jalur (#1 & #2 di masing-masing jalur!)
        $this->assertSame(1, (int) $wlRaka->fresh()->ranking);
        $this->assertSame(2, (int) $wlDina->fresh()->ranking);
        $this->assertSame(1, (int) $wlFarhan->fresh()->ranking);
        $this->assertSame(2, (int) $wlNadia->fresh()->ranking);

        // Verifikasi nilai SAW dihitung dengan referensi normalisasi bersama (max C1=18, max C2=5, max C3=3)
        $comparison = $this->service->getSawComparisonForKelas($kelas->id);
        $this->assertEquals(18.0, $comparison['extrema']['C1']['max']);
        $this->assertEquals(5.0, $comparison['extrema']['C2']['max']);
        $this->assertEquals(3.0, $comparison['extrema']['C3']['max']);

        $this->assertEqualsWithDelta(1.0000, $comparison['top_pernah_kursus']['vi'], 0.0005); // Farhan
        $this->assertEqualsWithDelta(0.9111, $comparison['top_siswa_baru']['vi'], 0.0005);   // Raka
        $this->assertSame($wlFarhan->id, (int) $comparison['recommended_winner']['wl_id']);

        // Halaman Proses SAW & Penempatan menampilkan kedua jalur secara terpisah
        $this->actingAs($this->admin)->get(route('admin.proses-saw', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('Jalur 1 — Waiting List Siswa Baru')
            ->assertSee('Jalur 2 — Waiting List Siswa Pernah Kursus')
            ->assertSee('Raka Siswa Baru')
            ->assertSee('Farhan Pernah Kursus');

        // Mencoba menempatkan Raka (0.9111) sebelum Farhan (1.0000) pada 1 slot tersisa -> DITOLAK!
        $this->actingAs($this->admin)->post(route('admin.penempatan-siswa.proses', $wlRaka->id))
            ->assertRedirect(route('admin.penempatan-siswa', ['kelas_id' => $kelas->id]))
            ->assertSessionHasErrors('penempatan');
        $this->assertSame(12, (int) $kelas->fresh()->jumlah_siswa);

        // Menempatkan Farhan (1.0000) -> BERHASIL, kapasitas gabungan penuh 13/13!
        $this->actingAs($this->admin)->post(route('admin.penempatan-siswa.proses', $wlFarhan->id))
            ->assertRedirect(route('admin.penempatan-siswa', ['kelas_id' => $kelas->id]))
            ->assertSessionHas('success');

        $this->assertSame(13, (int) $kelas->fresh()->jumlah_siswa);
        $this->assertSame('Penuh', $kelas->fresh()->status);
        $this->assertSame('Ditempatkan', $wlFarhan->fresh()->status);
        $this->assertSame(1, DB::table('penempatan_kelas')->where('waiting_list_id', $wlFarhan->id)->count());

        // Keputusan level Owner pada Farhan tetap utuh (tidak pernah diubah oleh SAW)
        $this->assertSame($this->lvlEl1->id, (int) $pFarhan->fresh()->level_id);
        $this->assertSame($this->lvlEl1->id, (int) TesPenempatan::where('pendaftaran_id', $pFarhan->id)->value('level_id'));

        // Penempatan ke-14 (Raka maupun Nadia) DITOLAK karena kelas penuh 13/13
        $this->actingAs($this->admin)->post(route('admin.penempatan-siswa.proses', $wlRaka->id))
            ->assertSessionHasErrors('penempatan');
        $this->actingAs($this->admin)->post(route('admin.penempatan-siswa.proses', $wlNadia->id))
            ->assertSessionHasErrors('penempatan');

        // Kandidat yang belum mendapat slot tetap berada di Waiting List jalurnya dengan status Menunggu
        $this->assertSame('Menunggu', $wlRaka->fresh()->status);
        $this->assertSame('Menunggu', $wlDina->fresh()->status);
        $this->assertSame('Menunggu', $wlNadia->fresh()->status);
        $this->assertSame(1, (int) $wlRaka->fresh()->ranking);
        $this->assertSame(2, (int) $wlNadia->fresh()->ranking);
    }

    public function test_shorter_waiting_pernah_kursus_cannot_unfairly_beat_longer_waiting_siswa_baru(): void
    {
        $kelas = Kelas::create([
            'level_id' => $this->lvlEl1->id,
            'jadwal_id' => $this->jdwSesi1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Siswa Baru: Andi (C1=20 hari), Budi (C1=10 hari) — jadwal sama persis
        [, , , $wlAndi] = $this->createVerifiedWaitingCandidate('andi_sb', 'Andi 20 Hari', 'Belum pernah', $kelas, $this->jdwSesi1, 19);
        [, , , $wlBudi] = $this->createVerifiedWaitingCandidate('budi_sb', 'Budi 10 Hari', 'Belum pernah', $kelas, $this->jdwSesi1, 9);

        // Siswa Pernah Kursus: Citra baru menunggu 3 hari (C1=3) — jadwal sama persis
        [, , , $wlCitra] = $this->createVerifiedWaitingCandidate('citra_pk', 'Citra 3 Hari', 'Pernah', $kelas, $this->jdwSesi1, 2);

        $this->service->computeSawForKelas($kelas->id);
        $comparison = $this->service->getSawComparisonForKelas($kelas->id);

        // Dengan referensi normalisasi bersama (max C1 = 20):
        // Andi = 1.0000, Budi = 0.8000, Citra = 0.6600 (Citra TIDAK boleh dapat 1.0000!)
        $this->assertEqualsWithDelta(1.0000, $comparison['tracks'][WaitingListService::JALUR_SISWA_BARU][0]['vi'], 0.0005);
        $this->assertEqualsWithDelta(0.8000, $comparison['tracks'][WaitingListService::JALUR_SISWA_BARU][1]['vi'], 0.0005);
        $this->assertEqualsWithDelta(0.6600, $comparison['tracks'][WaitingListService::JALUR_PERNAH_KURSUS][0]['vi'], 0.0005);
        $this->assertSame($wlAndi->id, (int) $comparison['recommended_winner']['wl_id']);

        $this->assertNotNull($wlBudi->id);
        $this->assertNotNull($wlCitra->id);
    }

    public function test_combined_capacity_max_13_across_both_tracks_and_deterministic_tie_breaker(): void
    {
        $kelas = Kelas::create([
            'level_id' => $this->lvlEl1->id,
            'jadwal_id' => $this->jdwSesi1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // 10 Siswa Baru + 5 Siswa Pernah Kursus = 15 kandidat (semua jadwal sama persis)
        $wlsBaru = [];
        for ($i = 1; $i <= 10; $i++) {
            [, , , $wl] = $this->createVerifiedWaitingCandidate(
                'cap_sb_' . $i,
                'Siswa Baru ' . $i,
                'Belum pernah',
                $kelas,
                $this->jdwSesi1,
                20 - $i // 19..10 hari lalu
            );
            $wlsBaru[] = $wl;
        }

        $wlsPernah = [];
        for ($i = 1; $i <= 5; $i++) {
            [, , , $wl] = $this->createVerifiedWaitingCandidate(
                'cap_pk_' . $i,
                'Siswa Pernah ' . $i,
                'Pernah',
                $kelas,
                $this->jdwSesi1,
                16 - ($i * 2) // 14, 12, 10, 8, 6 hari lalu
            );
            $wlsPernah[] = $wl;
        }

        $this->service->computeSawForKelas($kelas->id);

        // Tempatkan 13 kandidat teratas secara adil lintas jalur -> tepat 13 yang ditempatkan (kapasitas gabungan!)
        $placedCount = 0;
        for ($step = 1; $step <= 13; $step++) {
            $next = $this->service->resolveNextPriorityCandidateForKelas($kelas->id);
            $this->assertNotNull($next);
            $this->service->placeStudentFromWaitingList($next['wl']->fresh());
            $placedCount++;
        }

        $this->assertSame(13, $placedCount);
        $this->assertSame(13, (int) $kelas->fresh()->jumlah_siswa);
        $this->assertSame('Penuh', $kelas->fresh()->status);

        // 2 kandidat sisanya tetap berstatus Menunggu di Waiting List jalurnya
        $remaining = WaitingList::where('kelas_id', $kelas->id)->where('status', 'Menunggu')->get();
        $this->assertCount(2, $remaining);

        // Percobaan menempatkan kandidat ke-14 WAJIB ditolak
        $this->expectException(\InvalidArgumentException::class);
        $this->service->placeStudentFromWaitingList($remaining->first());
    }

    public function test_tie_breaker_is_unbiased_across_tracks_and_owner_rbac_is_preserved(): void
    {
        $kelas = Kelas::create([
            'level_id' => $this->lvlEl1->id,
            'jadwal_id' => $this->jdwSesi1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Skor SAW identik persis (C1=10 hari, C2=5, C3=3 -> Vi=1.0000 keduanya)
        [, , , $wlBaru] = $this->createVerifiedWaitingCandidate('tie_sb', 'Tie Siswa Baru', 'Belum pernah', $kelas, $this->jdwSesi1, 9);
        [, , , $wlPernah] = $this->createVerifiedWaitingCandidate('tie_pk', 'Tie Pernah Kursus', 'Pernah', $kelas, $this->jdwSesi1, 9);

        // Skenario A: Siswa Pernah Kursus masuk Waiting List lebih awal -> menang tanpa bias jalur
        $wlPernah->update(['tgl_masuk' => now()->subDays(5)]);
        $wlBaru->update(['tgl_masuk' => now()->subDays(2)]);
        $this->service->computeSawForKelas($kelas->id);
        $winnerA = $this->service->resolveNextPriorityCandidateForKelas($kelas->id);
        $this->assertSame($wlPernah->id, (int) $winnerA['wl']->id);

        // Skenario B: Siswa Baru masuk Waiting List lebih awal -> Siswa Baru menang (nol bias jalur!)
        $wlBaru->update(['tgl_masuk' => now()->subDays(7)]);
        $wlPernah->update(['tgl_masuk' => now()->subDays(3)]);
        $this->service->computeSawForKelas($kelas->id);
        $winnerB = $this->service->resolveNextPriorityCandidateForKelas($kelas->id);
        $this->assertSame($wlBaru->id, (int) $winnerB['wl']->id);

        // RBAC: Admin tidak bisa mengakses penentuan hasil Tes Penempatan milik Owner
        $this->actingAs($this->admin)->get(route('owner.tes-penempatan'))
            ->assertForbidden();
    }
}
