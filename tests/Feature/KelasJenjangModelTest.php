<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KelasJenjangModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_adds_nullable_columns_preserving_legacy_records(): void
    {
        $this->assertTrue(Schema::hasColumn('kelas', 'jenjang_pendidikan'));
        $this->assertTrue(Schema::hasColumn('kelas', 'nama_kelompok'));
        $this->assertTrue(Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan'));

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00–16.30',
        ]);

        // Kelas lama (jenjang_pendidikan = null) tetap bisa disimpan, ditampilkan, & dikelola
        $legacyKelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kuota' => 13,
            'jumlah_siswa' => 2,
            'status' => 'Dibuka',
        ]);

        $this->assertNull($legacyKelas->fresh()->jenjang_pendidikan);
        $this->assertTrue($legacyKelas->requiresOwnerJenjangAssignment());
        $this->assertStringContainsString('Belum ditetapkan jenjang', $legacyKelas->displayGroupName());

        // Kelas lama (null) TIDAK otomatis cocok untuk menerima siswa dari semua jenjang
        $this->assertFalse($legacyKelas->matchesStudentJenjang('SD'));
        $this->assertFalse($legacyKelas->matchesStudentJenjang('SMP'));
        $this->assertFalse($legacyKelas->matchesStudentJenjang('SMA'));
        $this->assertFalse($legacyKelas->matchesStudentJenjang('SMK'));
        $this->assertFalse($legacyKelas->matchesStudentJenjang('Umum'));
    }

    public function test_sma_and_smk_merge_into_sma_smk_group_while_preserving_original_pendaftaran_jenjang(): void
    {
        $this->assertSame('SD', Kelas::normalizeJenjangGroup('SD'));
        $this->assertSame('SMP', Kelas::normalizeJenjangGroup('SMP'));
        $this->assertSame('SMA/SMK', Kelas::normalizeJenjangGroup('SMA'));
        $this->assertSame('SMA/SMK', Kelas::normalizeJenjangGroup('SMK'));
        $this->assertSame('SMA/SMK', Kelas::normalizeJenjangGroup('SMA/SMK'));
        $this->assertSame('Umum', Kelas::normalizeJenjangGroup('Umum'));
        $this->assertNull(Kelas::normalizeJenjangGroup(null));

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 19.00–20.30',
        ]);

        $kelasSmp = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMP,
            'nama_kelompok' => 'Elementary Level 1 – SMP Malam',
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'status' => 'Dibuka',
        ]);

        $kelasSmaSmk = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMA_SMK,
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK Malam',
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'status' => 'Dibuka',
        ]);

        // Siswa SMA & SMK cocok ke kelas SMA/SMK, tidak ke SMP
        $this->assertTrue($kelasSmaSmk->matchesStudentJenjang('SMA'));
        $this->assertTrue($kelasSmaSmk->matchesStudentJenjang('SMK'));
        $this->assertFalse($kelasSmaSmk->matchesStudentJenjang('SMP'));
        $this->assertFalse($kelasSmaSmk->matchesStudentJenjang('Umum'));

        // Siswa SMP hanya cocok ke kelas SMP
        $this->assertTrue($kelasSmp->matchesStudentJenjang('SMP'));
        $this->assertFalse($kelasSmp->matchesStudentJenjang('SMA'));
        $this->assertFalse($kelasSmp->matchesStudentJenjang('SMK'));

        // Scope query strictly separates groups & excludes legacy null classes
        $this->assertSame([$kelasSmaSmk->id], Kelas::forJenjangGroup('SMK')->pluck('id')->all());
        $this->assertSame([$kelasSmp->id], Kelas::forJenjangGroup('SMP')->pluck('id')->all());

        // Data asli jenjang SMA & SMK pada pendaftaran tetap utuh
        $sSma = Siswa::create([
            'nama' => 'Siswa SMA',
            'no_whatsapp' => '081200001111',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
        ]);
        $pSma = Pendaftaran::create([
            'siswa_id' => $sSma->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
        ]);

        $sSmk = Siswa::create([
            'nama' => 'Siswa SMK',
            'no_whatsapp' => '081200002222',
            'jenjang_pendidikan' => 'SMK',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
        ]);
        $pSmk = Pendaftaran::create([
            'siswa_id' => $sSmk->id,
            'jenjang_pendidikan' => 'SMK',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
        ]);

        $this->assertSame('SMA', $pSma->fresh()->jenjang_pendidikan);
        $this->assertSame('SMK', $pSmk->fresh()->jenjang_pendidikan);
        $this->assertSame('SMA/SMK', $pSma->resolveJenjangGroup());
        $this->assertSame('SMA/SMK', $pSmk->resolveJenjangGroup());

        // PeriodePembukaanKelas mendukung filter & label kelompok jenjang
        $periodeSma = PeriodePembukaanKelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMA_SMK,
            'status' => PeriodePembukaanKelas::STATUS_AKTIF,
            'mulai_at' => now(),
            'batas_akhir_at' => now()->addHours(48),
        ]);
        $this->assertSame([$periodeSma->id], PeriodePembukaanKelas::forJenjangGroup('SMK')->pluck('id')->all());
        $this->assertSame('Elementary Level 1 — SMA/SMK', $periodeSma->displayGroupName());
    }
}
