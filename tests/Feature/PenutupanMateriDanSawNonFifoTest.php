<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PenutupanMateriDanSawNonFifoTest extends TestCase
{
    use RefreshDatabase;

    private function seedSawCriteria(): void
    {
        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'bobot' => 0.40, 'jenis' => 'benefit']);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'bobot' => 0.35, 'jenis' => 'benefit']);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'bobot' => 0.25, 'jenis' => 'benefit']);
    }

    public function test_kelas_berjalan_kurang_dari_dua_bulan_tetap_menerima_siswa_jika_slot_dan_materi_masih_memungkinkan(): void
    {
        $service = app(WaitingListService::class);
        $aturanService = app(AturanPembukaanService::class);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin/Rabu/Jumat 15:00-16:30',
        ]);

        // Kelas baru berjalan 30 hari (< 2 bulan), materi baru 10/24 (batas peringatan 16, batas tutup 18), jumlah siswa 10/13
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_kelompok' => 'Elementary Level 1 – SMP',
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => now()->subDays(30)->toDateString(),
            'periode_selesai' => now()->addDays(60)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
            'total_pertemuan' => 24,
            'pertemuan_terlaksana' => 10,
            'batas_peringatan_materi' => 16,
            'batas_penutupan_materi' => 18,
        ]);

        $this->assertSame('Aktif', $service->resolveAdmissionStatus($kelas));
        $this->assertTrue($service->isClassAcceptingStudents($kelas, 'SMP'));

        $avail = $aturanService->evaluateScheduleAvailability($level, $jadwal->id, 'SMP');
        $this->assertTrue($avail['can_open']);
        $this->assertSame('Tersedia', $avail['status_jadwal']);

        $summary = $service->getMaterialProgressSummary($kelas);
        $this->assertFalse($summary['is_warning']);
        $this->assertFalse($summary['is_closed_by_material']);

        // Jika kelas sudah berjalan lebih dari 2 bulan -> penerimaan langsung otomatis Ditutup meski slot masih 10/13
        $kelas->update(['periode_mulai' => now()->subMonths(2)->subDay()->toDateString()]);
        $kelas->refresh();
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($kelas));
        $this->assertFalse($service->isClassAcceptingStudents($kelas, 'SMP'));

        // Jika periode kelas sudah sampai selesai -> status ujian otomatis Terlaksana & periode Selesai
        $kelas->update(['periode_selesai' => now()->subDay()->toDateString()]);
        $kelas = $service->syncClassLifecycle($kelas->fresh());
        $this->assertSame('Selesai', $kelas->status_periode);
        $this->assertSame('Terlaksana', $kelas->status_ujian);
        $this->assertSame('Ditutup', $kelas->status);
    }

    public function test_peringatan_materi_hampir_selesai_dan_penutupan_otomatis_meski_masih_ada_slot_kosong(): void
    {
        $this->seedSawCriteria();
        $service = app(WaitingListService::class);
        $aturanService = app(AturanPembukaanService::class);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin/Rabu/Jumat 15:00-16:30',
        ]);

        // 11/13 siswa (masih ada 2 slot kosong), pertemuan 16/24 -> masuk fase peringatan Owner
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_kelompok' => 'Elementary Level 1 – SMP',
            'kuota' => 13,
            'jumlah_siswa' => 11,
            'periode_mulai' => now()->subMonth()->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
            'total_pertemuan' => 24,
            'pertemuan_terlaksana' => 16,
            'batas_peringatan_materi' => 16,
            'batas_penutupan_materi' => 18,
        ]);

        $warnSummary = $service->getMaterialProgressSummary($kelas);
        $this->assertTrue($warnSummary['is_warning']);
        $this->assertFalse($warnSummary['is_closed_by_material']);
        $this->assertStringContainsString('Elementary Level 1 – SMP', (string) $warnSummary['warning_message']);
        $this->assertSame('Aktif', $service->resolveAdmissionStatus($kelas));

        // Pertemuan mencapai batas penutupan Owner (18/24) -> otomatis Ditutup meski masih 11/13 (2 slot kosong)
        $kelas->update(['pertemuan_terlaksana' => 18]);
        $kelas->refresh();

        $closedSummary = $service->getMaterialProgressSummary($kelas);
        $this->assertTrue($closedSummary['is_closed_by_material']);
        $this->assertSame('Ditutup', $service->resolveAdmissionStatus($kelas));
        $this->assertFalse($service->isClassAcceptingStudents($kelas, 'SMP'));

        $avail = $aturanService->evaluateScheduleAvailability($level, $jadwal->id, 'SMP');
        $this->assertFalse($avail['can_open']);
        $this->assertSame('Ditutup', $avail['status_jadwal']);

        // Backend wajib menolak proses SAW pada kelas yang sudah ditutup oleh batas materi
        $this->expectException(InvalidArgumentException::class);
        $service->computeSawForKelas($kelas->id);
    }

    public function test_kelas_penuh_13_siswa_otomatis_menutup_penerimaan_dan_menolak_saw(): void
    {
        $this->seedSawCriteria();
        $service = app(WaitingListService::class);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Selasa/Kamis/Sabtu 15:00-16:30',
        ]);

        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
            'total_pertemuan' => 24,
            'pertemuan_terlaksana' => 4,
            'batas_peringatan_materi' => 16,
            'batas_penutupan_materi' => 18,
        ]);

        $this->assertSame('Penuh', $service->resolveAdmissionStatus($kelas));
        $this->assertFalse($service->isClassAcceptingStudents($kelas, 'SMA'));

        $this->expectException(InvalidArgumentException::class);
        $service->computeSawForKelas($kelas->id);
    }

    public function test_saw_mengurutkan_berdasarkan_nilai_tertinggi_bukan_fifo(): void
    {
        $this->seedSawCriteria();
        $service = app(WaitingListService::class);

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwalKelas = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin/Rabu/Jumat 15:00-16:30',
        ]);
        $jadwalLain = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Selasa/Kamis/Sabtu 19:00-20:30',
        ]);

        // Kapasitas 13, terisi 11 (2 slot tersedia), 2 kandidat masuk SAW -> SAW tetap menghitung ranking
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwalKelas->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 11,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
            'total_pertemuan' => 24,
            'pertemuan_terlaksana' => 4,
            'batas_peringatan_materi' => 16,
            'batas_penutupan_materi' => 18,
        ]);

        // Siswa A: mendaftar 5 hari LEBIH DAHULU, tetapi jadwal awalnya berbeda (pindah Opsi A) -> C1=6, C2=1, C3=2 -> Vi=0.6367
        $siswaA = Siswa::create([
            'nama' => 'Siswa A Lebih Awal',
            'no_whatsapp' => '081111111111',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(5)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pendA = Pendaftaran::create([
            'siswa_id' => $siswaA->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwalKelas->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now()->subDays(5),
            'status' => 'Waiting List',
        ]);
        TesPenempatan::create([
            'siswa_id' => $siswaA->id,
            'pendaftaran_id' => $pendA->id,
            'jadwal_awal_id' => $jadwalLain->id,
            'level_rekomendasi_id' => $level->id,
            'status' => 'Selesai',
        ]);
        $wlA = WaitingList::create([
            'pendaftaran_id' => $pendA->id,
            'kelas_id' => $kelas->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'tgl_masuk' => now()->subDays(5),
            'lama_menunggu' => 6,
            'status' => 'Menunggu',
        ]);

        // Siswa B: mendaftar BELAKANGAN (hari ini), tetapi jadwal pilihan awalnya COCOK PENUH -> C1=1, C2=5, C3=3 -> Vi=0.6667
        $siswaB = Siswa::create([
            'nama' => 'Siswa B Daftar Belakangan',
            'no_whatsapp' => '082222222222',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pendB = Pendaftaran::create([
            'siswa_id' => $siswaB->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwalKelas->id,
            'kelas_id' => $kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now(),
            'status' => 'Waiting List',
        ]);
        $wlB = WaitingList::create([
            'pendaftaran_id' => $pendB->id,
            'kelas_id' => $kelas->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'tgl_masuk' => now(),
            'lama_menunggu' => 1,
            'status' => 'Menunggu',
        ]);

        $service->computeSawForKelas($kelas->id);

        $wlA->refresh();
        $wlB->refresh();

        // Siswa B (daftar belakangan) wajib Peringkat #1 karena nilai SAW (0.6667) > Siswa A (0.6367)
        $this->assertSame(1, (int) $wlB->ranking);
        $this->assertSame(2, (int) $wlA->ranking);
        $this->assertGreaterThan((float) $wlA->skor_saw, (float) $wlB->skor_saw);
    }
}
