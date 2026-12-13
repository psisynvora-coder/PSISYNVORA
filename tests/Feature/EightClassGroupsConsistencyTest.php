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

class EightClassGroupsConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private Jadwal $jadwal1;
    private array $levels = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();
        Role::firstOrCreate(['name' => 'Admin']);

        $this->admin = User::create([
            'name' => 'Admin 8 Kelompok',
            'username' => 'admin_8k',
            'email' => 'admin_8k@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        foreach (['Children', 'Elementary', 'Intermediate', 'Conversation'] as $jenis) {
            foreach (['Level 1', 'Level 2'] as $lvl) {
                $this->levels["$jenis $lvl"] = Level::create([
                    'jenis_kelas' => $jenis,
                    'nama_level' => $lvl,
                ]);
            }
        }

        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);
    }

    private function enrollCandidate(string $nama, Kelas $kelas, int $lama, string $kesediaan): WaitingList
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays($lama)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'jadwal_id' => $this->jadwal1->id,
            'tgl_daftar' => now()->subDays($lama),
            'status' => 'Pendaftaran Berhasil',
        ]);
        $this->service->assignPlacementByOwner($p, $kelas);
        $this->service->submitPaymentProof($p->fresh(), 'bukti/' . $p->id . '.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p->fresh(), true, null, $this->admin->id);

        $wl = WaitingList::where('pendaftaran_id', $p->id)->firstOrFail();
        $wl->update(['lama_menunggu' => $lama, 'kesediaan_kelas_berjalan' => $kesediaan]);

        return $wl->fresh();
    }

    public function test_all_eight_groups_appear_and_sync_across_all_five_admin_modules(): void
    {
        // 1. Children Level 1: Aktif (tanpa kandidat)
        $kCh1 = Kelas::create([
            'level_id' => $this->levels['Children Level 1']->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // 2. Children Level 2: Aktif (1 kandidat)
        $kCh2 = Kelas::create([
            'level_id' => $this->levels['Children Level 2']->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        $this->enrollCandidate('Kandidat Tunggal Ch2', $kCh2, 7, 'Bersedia');

        // 3. Elementary Level 1: Penuh (13/13)
        Kelas::create([
            'level_id' => $this->levels['Elementary Level 1']->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Penuh',
        ]);

        // 4. Elementary Level 2: Ditutup (>= 2 bulan)
        Kelas::create([
            'level_id' => $this->levels['Elementary Level 2']->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // 5. Intermediate Level 1: Aktif (beberapa kandidat)
        $kInt1 = Kelas::create([
            'level_id' => $this->levels['Intermediate Level 1']->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        $wlA = $this->enrollCandidate('Kandidat Int1 A', $kInt1, 15, 'Bersedia');
        $wlB = $this->enrollCandidate('Kandidat Int1 B', $kInt1, 3, 'Tidak Bersedia');

        // 6, 7, 8: Intermediate Level 2, Conversation Level 1, Conversation Level 2 -> Belum memiliki jadwal (no kelas row yet)

        $expectedNames = array_keys($this->levels);
        $expectedStatuses = [
            'Children Level 1' => 'Aktif',
            'Children Level 2' => 'Aktif',
            'Elementary Level 1' => 'Penuh',
            'Elementary Level 2' => 'Ditutup',
            'Intermediate Level 1' => 'Aktif',
            'Intermediate Level 2' => 'Belum memiliki jadwal',
            'Conversation Level 1' => 'Belum memiliki jadwal',
            'Conversation Level 2' => 'Belum memiliki jadwal',
        ];

        // Dashboard Admin menampilkan ringkasan Kondisi Kelas, tautan ke Data Kelas, dan tetap membangun 8 kelompok dari DB
        $dashResp = $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Kondisi Kelas')
            ->assertSee(route('admin.data-kelas'))
            ->assertSee('Kelas Aktif')
            ->assertSee('Belum Memiliki Jadwal')
            ->assertViewHas('kelompokKelasAktifCount', 3)
            ->assertViewHas('kelasMendekatiPenuhCount', 1)
            ->assertViewHas('kelasBelumJadwalCount', 3)
            ->assertViewHas('waitingListCount', 3)
            ->assertViewHas('kelasAktifList', function ($list) use ($expectedNames) {
                return $list->count() === 8
                    && $list->pluck('nama')->all() === $expectedNames;
            });

        $dashList = $dashResp->viewData('kelasAktifList')->keyBy('nama');
        foreach ($this->levels as $catName => $lvlModel) {
            $this->assertSame($lvlModel->id, (int) $dashList[$catName]['level_id']);
            $this->assertSame($lvlModel->jenis_kelas, $dashList[$catName]['jenis_kelas']);
            $this->assertSame($lvlModel->nama_level, $dashList[$catName]['nama_level']);
            $this->assertSame($expectedStatuses[$catName], $dashList[$catName]['status_kelompok']);
        }

        // All 8 DB-driven combinations MUST appear in Data Kelas, Proses SAW, and Penempatan Siswa
        $dataKelasResp = $this->actingAs($this->admin)->get('/admin/data-kelas')->assertOk();
        foreach ($expectedNames as $catName) {
            $dataKelasResp->assertSee($catName);
        }
        $dataKelasResp->assertViewHas('filteredRows', function ($rows) use ($expectedNames, $expectedStatuses) {
            if ($rows->count() !== 8 || $rows->pluck('nama')->all() !== $expectedNames) {
                return false;
            }
            foreach ($rows as $row) {
                if (($expectedStatuses[$row['nama']] ?? null) !== $row['status_kelompok']) {
                    return false;
                }
            }
            return true;
        });

        foreach (['/admin/proses-saw', '/admin/penempatan-siswa'] as $url) {
            $resp = $this->actingAs($this->admin)->get($url)->assertOk();
            foreach ($expectedNames as $catName) {
                $resp->assertSee($catName);
            }
            $resp->assertViewHas('kelasOptions', function ($options) use ($expectedNames) {
                return $options->count() === 8
                    && $options->pluck('nama')->all() === $expectedNames;
            });
        }

        // Selecting an unscheduled category in Proses SAW disables SAW
        $this->actingAs($this->admin)
            ->get('/admin/proses-saw?kelompok=level:' . $this->levels['Conversation Level 1']->id)
            ->assertOk()
            ->assertSee('Belum memiliki jadwal')
            ->assertViewHas('canRunSaw', false);

        // Selecting Aktif without candidates (Ch1) disables SAW
        $this->actingAs($this->admin)
            ->get('/admin/proses-saw?kelompok=kelas:' . $kCh1->id)
            ->assertOk()
            ->assertSee('Belum ada siswa resmi dalam waiting list untuk kelompok ini.')
            ->assertViewHas('canRunSaw', false);

        // Running SAW on Int1 ranks Kandidat Int1 A (#1) above Kandidat Int1 B (#2) and places #1 cleanly
        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', ['kelas_id' => $kInt1->id])
            ->assertRedirect('/admin/proses-saw?kelas_id=' . $kInt1->id);

        $this->assertSame(1, (int) $wlA->fresh()->ranking);
        $this->assertSame(2, (int) $wlB->fresh()->ranking);

        $this->actingAs($this->admin)->post('/admin/penempatan-siswa/' . $wlA->id)
            ->assertRedirect('/admin/penempatan-siswa?kelas_id=' . $kInt1->id);

        // Dashboard Admin waitingListCount immediately decrements from 3 to 2
        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('waitingListCount', 2);
    }
}
