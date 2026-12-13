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
use Tests\TestCase;

class SkorSawTest extends TestCase
{
    use RefreshDatabase;

    public function testSkorSaw()
    {
        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(7)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $user = User::create([
            'name' => 'Siswa Uji',
            'username' => 'siswa_saw',
            'email' => 'siswa_saw@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Siswa Uji',
            'no_whatsapp' => '081200000001',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(5)->toDateString(),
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
            'tgl_daftar' => now()->subDays(5),
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wl = WaitingList::create([
            'pendaftaran_id' => $p->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelas->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now()->subDays(3),
            'lama_menunggu' => 6,
            'status' => 'Menunggu',
        ]);

        $service = new WaitingListService();
        $this->assertNull($wl->skor_saw);

        // Tambah kandidat kedua (hari sama, sesi beda -> C2 = 3, C3 = 2, C1 = 10 hari)
        $jadwalLain = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sen/Rab/Jum 16.30–18.00',
        ]);
        $user2 = User::create([
            'name' => 'Siswa Uji Dua',
            'username' => 'siswa_saw_2',
            'email' => 'siswa_saw_2@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $siswa2 = Siswa::create([
            'user_id' => $user2->id,
            'nama' => 'Siswa Uji Dua',
            'no_whatsapp' => '081200000002',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(9)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p2 = Pendaftaran::create([
            'siswa_id' => $siswa2->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwalLain->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays(9),
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wl2 = WaitingList::create([
            'pendaftaran_id' => $p2->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelas->id,
            'level_id' => $level->id,
            'jadwal_id' => $kelas->jadwal_id,
            'tgl_masuk' => now()->subDays(3),
            'lama_menunggu' => 10,
            'status' => 'Menunggu',
        ]);

        // Perhitungan manual:
        // Kandidat 1 (wl): C1=6, C2=5, C3=3 | Kandidat 2 (wl2): C1=10, C2=3, C3=2
        // Extrema: max C1 = 10, max C2 = 5, max C3 = 3
        // Vi(wl)  = 0.40*(6/10)  + 0.35*(5/5) + 0.25*(3/3) = 0.2400 + 0.3500 + 0.2500 = 0.8400 -> skor_saw 0.84
        // Vi(wl2) = 0.40*(10/10) + 0.35*(3/5) + 0.25*(2/3) = 0.4000 + 0.2100 + 0.1667 = 0.7767 -> skor_saw 0.78
        $results = $service->computeSawForKelas($kelas->id);
        $comparison = $service->getSawComparisonForKelas($kelas->id);

        $this->assertEquals(10.0, $comparison['extrema']['C1']['max']);
        $this->assertEquals(5.0, $comparison['extrema']['C2']['max']);
        $this->assertEquals(3.0, $comparison['extrema']['C3']['max']);

        $trackRows = collect($comparison['tracks'][WaitingListService::JALUR_SISWA_BARU])->keyBy('wl_id');

        $this->assertEqualsWithDelta(0.6000, $trackRows[$wl->id]['r1'], 0.0001);
        $this->assertEqualsWithDelta(1.0000, $trackRows[$wl->id]['r2'], 0.0001);
        $this->assertEqualsWithDelta(1.0000, $trackRows[$wl->id]['r3'], 0.0001);
        $this->assertEqualsWithDelta(0.8400, $trackRows[$wl->id]['vi'], 0.0001);

        $this->assertEqualsWithDelta(1.0000, $trackRows[$wl2->id]['r1'], 0.0001);
        $this->assertEqualsWithDelta(0.6000, $trackRows[$wl2->id]['r2'], 0.0001);
        $this->assertEqualsWithDelta(0.6667, $trackRows[$wl2->id]['r3'], 0.0001);
        $this->assertEqualsWithDelta(0.7767, $trackRows[$wl2->id]['vi'], 0.0001);

        // Konsistensi antara hasil computeSawForKelas(), getSawComparisonForKelas(), dan tabel waiting_lists
        $this->assertEqualsWithDelta(0.84, (float) $results[$wl->id]['skor_saw'], 0.001);
        $this->assertEqualsWithDelta(0.78, (float) $results[$wl2->id]['skor_saw'], 0.001);
        $this->assertEqualsWithDelta(0.84, (float) $wl->fresh()->skor_saw, 0.001);
        $this->assertEqualsWithDelta(0.78, (float) $wl2->fresh()->skor_saw, 0.001);
        $this->assertSame(1, (int) $wl->fresh()->ranking);
        $this->assertSame(2, (int) $wl2->fresh()->ranking);
    }
}
