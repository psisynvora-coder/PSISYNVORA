<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class KriteriaSawTest extends TestCase
{
    use RefreshDatabase;

    public function testJumlahKriteriaDanJalur()
    {
        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $service = new WaitingListService();
        $hasil = $service->getSawComparisonForKelas($kelas->id);

        $kriteria = KriteriaSaw::orderBy('kode')->get()->keyBy('kode');
        $this->assertCount(3, $kriteria);
        $this->assertEqualsWithDelta(0.40, (float) $kriteria['C1']->bobot, 0.0001);
        $this->assertEqualsWithDelta(0.35, (float) $kriteria['C2']->bobot, 0.0001);
        $this->assertEqualsWithDelta(0.25, (float) $kriteria['C3']->bobot, 0.0001);
        $this->assertEqualsWithDelta(1.00, (float) $kriteria->sum('bobot'), 0.0001);
        $this->assertSame(['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25], $hasil['weights']);
        $this->assertCount(2, $hasil['tracks']);
    }

    public function test_konfigurasi_bobot_saw_yang_salah_ditolak(): void
    {
        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.50]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $siswa = Siswa::create([
            'nama' => 'Siswa Bobot Test',
            'no_whatsapp' => '081211112222',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(4)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays(4),
            'status' => 'Menunggu dalam Waiting List',
        ]);
        WaitingList::create([
            'pendaftaran_id' => $p->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelas->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now()->subDays(4),
            'lama_menunggu' => 5,
            'status' => 'Menunggu',
        ]);

        $service = new WaitingListService();

        // 1. Total bobot != 1.00 (1.10) ditolak
        try {
            $service->computeSawForKelas($kelas->id);
            $this->fail('Seharusnya menolak total bobot SAW != 1.00.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('1,00', $e->getMessage());
        }

        // 2. Total bobot = 1.00 tetapi komposisi bobot tidak sesuai (0.50 / 0.30 / 0.20) tetap ditolak!
        KriteriaSaw::where('kode', 'C1')->update(['bobot' => 0.50]);
        KriteriaSaw::where('kode', 'C2')->update(['bobot' => 0.30]);
        KriteriaSaw::where('kode', 'C3')->update(['bobot' => 0.20]);

        $this->expectException(InvalidArgumentException::class);
        $service->computeSawForKelas($kelas->id);
    }
}
