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

class PrioritasKelasTest extends TestCase
{
    use RefreshDatabase;

    public function testPerbandinganSkorPrioritas()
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
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $wls = [];
        foreach ([14, 4] as $idx => $daysAgo) {
            $u = User::create([
                'name' => 'Siswa Prio ' . $idx,
                'username' => 'prio_' . $idx,
                'email' => 'prio_' . $idx . '@iec.test',
                'status' => 'aktif',
                'password' => Hash::make('Password@123'),
            ]);
            $s = Siswa::create([
                'user_id' => $u->id,
                'nama' => 'Siswa Prio ' . $idx,
                'no_whatsapp' => '08120000020' . $idx,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->subDays($daysAgo)->toDateString(),
                'status' => 'Menunggu',
            ]);
            $p = Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'kelas_id' => $kelas->id,
                'penempatan_oleh_owner' => true,
                'status_pembayaran' => 'Terverifikasi',
                'tgl_daftar' => now()->subDays($daysAgo),
                'status' => 'Menunggu dalam Waiting List',
            ]);
            $wls[] = WaitingList::create([
                'pendaftaran_id' => $p->id,
                'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
                'kelas_id' => $kelas->id,
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_masuk' => now()->subDays(2),
                'lama_menunggu' => $daysAgo + 1,
                'status' => 'Menunggu',
            ]);
        }

        $service = new WaitingListService();
        $service->computeSawForKelas($kelas->id);

        $rank1 = $wls[0]->fresh();
        $rank2 = $wls[1]->fresh();

        $this->assertGreaterThan($rank2->skor_saw, $rank1->skor_saw);
        $this->assertSame(1, (int) $rank1->ranking);
        $this->assertSame(2, (int) $rank2->ranking);

        // Uji tie-break ketika nilai Vi IDENTIK: masuk Waiting List lebih awal (tgl_masuk) mendapat peringkat lebih tinggi
        $uTie = User::create([
            'name' => 'Siswa Prio Tie',
            'username' => 'prio_tie',
            'email' => 'prio_tie@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $sTie = Siswa::create([
            'user_id' => $uTie->id,
            'nama' => 'Siswa Prio Tie',
            'no_whatsapp' => '081200000299',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(14)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pTie = Pendaftaran::create([
            'siswa_id' => $sTie->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => $wls[0]->pendaftaran->tgl_daftar,
            'status' => 'Menunggu dalam Waiting List',
        ]);
        $wlTieEarlier = WaitingList::create([
            'pendaftaran_id' => $pTie->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelas->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now()->subDays(5),
            'lama_menunggu' => 15,
            'status' => 'Menunggu',
        ]);

        $service->computeSawForKelas($kelas->id);
        $this->assertEqualsWithDelta((float) $wls[0]->fresh()->skor_saw, (float) $wlTieEarlier->fresh()->skor_saw, 0.0001);
        $this->assertSame(1, (int) $wlTieEarlier->fresh()->ranking);
        $this->assertSame(2, (int) $wls[0]->fresh()->ranking);
        $this->assertSame(3, (int) $wls[1]->fresh()->ranking);
    }
}
