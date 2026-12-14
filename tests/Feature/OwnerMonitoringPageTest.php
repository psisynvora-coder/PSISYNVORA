<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OwnerMonitoringPageTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        Role::firstOrCreate(['name' => 'Owner']);
        $owner = User::create([
            'name' => 'Owner Monitoring',
            'username' => 'owner_monitoring',
            'email' => 'owner-monitoring@iec.test',
            'status' => 'aktif',
            'password' => bcrypt('password123'),
        ]);
        $owner->assignRole('Owner');

        return $owner;
    }

    public function test_monitoring_page_renders_actual_database_periods_stats_and_statuses(): void
    {
        $owner = $this->createOwner();

        $level1 = Level::create([
            'jenis_kelas' => 'Children',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 450000,
            'biaya_dp' => 270000,
        ]);

        $level2 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 480000,
            'biaya_dp' => 270000,
        ]);

        $level3 = Level::create([
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 520000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        // 1. Selesai + Ujian Terlaksana (with actual hasil_ujians & evaluasi_kelas)
        $kelasSelesai = Kelas::create([
            'level_id' => $level1->id,
            'jadwal_id' => $jadwal->id,
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => '2026-08-01',
            'periode_selesai' => '2026-10-31',
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Ditutup',
        ]);

        $siswa = Siswa::create([
            'nama' => 'Siswa Ujian',
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => '2026-07-20',
            'status' => 'Aktif',
        ]);

        DB::table('hasil_ujians')->insert([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelasSelesai->id,
            'level_id' => $level1->id,
            'tgl_ujian' => '2026-10-28',
            'status_hasil' => 'Lulus',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('evaluasi_kelas')->insert([
            'kelas_id' => $kelasSelesai->id,
            'tgl_evaluasi' => now(),
            'jumlah_calon_siswa' => 9,
            'hasil' => 'Layak',
            'status' => 'Diproses',
            'catatan' => 'Siap dipertimbangkan untuk pembukaan batch baru.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Sedang Berjalan + Ujian Belum Terlaksana (no periode_selesai, no tgl_ujian)
        Kelas::create([
            'level_id' => $level2->id,
            'jadwal_id' => $jadwal->id,
            'kuota' => 13,
            'jumlah_siswa' => 6,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'periode_selesai' => null,
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // 3. Belum Dimulai + Ujian Belum Terlaksana
        Kelas::create([
            'level_id' => $level3->id,
            'jadwal_id' => $jadwal->id,
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'periode_mulai' => now()->addWeeks(2)->toDateString(),
            'periode_selesai' => null,
            'status_periode' => 'Belum Dimulai',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // Default view (all periods)
        $resp = $this->actingAs($owner)->get(route('owner.monitoring'));
        $resp->assertOk();
        $resp->assertSee('Monitoring Periode &amp; Ujian', false);
        $resp->assertSee('Pantau perkembangan pembelajaran, penyelesaian periode, dan pelaksanaan ujian setiap kelompok kelas.');
        $resp->assertDontSee('Dicatat Admin');
        $resp->assertDontSee('Periode aktif: sesuai data IEC');
        $resp->assertDontSee('Pantau periode');
        $resp->assertSee('Lihat Detail');
        $resp->assertSee('Selesai');
        $resp->assertSee('Sedang Berjalan');
        $resp->assertSee('Belum Dimulai');
        $resp->assertSee('Terlaksana');
        $resp->assertSee('Belum Terlaksana');
        $resp->assertSee('28 Okt 2026');
        $resp->assertSee('Siap dipertimbangkan untuk pembukaan batch baru.');
        $resp->assertSee('Evaluasi Pembukaan Kelas');
        $resp->assertViewHas('periodeSelesaiCount', 1);
        $resp->assertViewHas('ujianTerlaksanaCount', 1);
        $resp->assertViewHas('perluTindakLanjutCount', 2);

        // Filter by specific period (2026-08) -> only Children Level 1 appears
        $filtered = $this->actingAs($owner)->get(route('owner.monitoring', ['periode' => '2026-08']));
        $filtered->assertOk();
        $filtered->assertSee('Children Level 1');
        $filtered->assertDontSee('Elementary Level 1');
        $filtered->assertViewHas('periodeSelesaiCount', 1);
        $filtered->assertViewHas('ujianTerlaksanaCount', 1);
        $filtered->assertViewHas('perluTindakLanjutCount', 0);
    }

    public function test_evaluasi_page_lists_all_eight_class_categories_and_runs_evaluation(): void
    {
        $owner = $this->createOwner();

        foreach (['Children', 'Elementary', 'Intermediate', 'Conversation'] as $jenis) {
            foreach (['Level 1', 'Level 2'] as $lvl) {
                Level::create([
                    'jenis_kelas' => $jenis,
                    'nama_level' => $lvl,
                ]);
            }
        }

        $resp = $this->actingAs($owner)->get(route('owner.evaluasi'));
        $resp->assertOk();
        foreach (['Children', 'Elementary', 'Intermediate', 'Conversation'] as $jenis) {
            foreach (['Level 1', 'Level 2'] as $lvl) {
                $resp->assertSee($jenis . ' ' . $lvl);
            }
        }

        $this->actingAs($owner)->post(route('owner.evaluasi.run'))
            ->assertRedirect(route('owner.evaluasi'))
            ->assertSessionHas('success');
    }

    public function test_owner_can_update_period_and_exam_monitoring_and_non_owner_is_forbidden(): void
    {
        $owner = $this->createOwner();
        Role::firstOrCreate(['name' => 'Admin']);
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin_mon_test',
            'email' => 'admin-mon@iec.test',
            'status' => 'aktif',
            'password' => bcrypt('password123'),
        ]);
        $admin->assignRole('Admin');

        $level = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);
        $kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => '2026-09-01',
            'periode_selesai' => '2026-11-30',
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // Admin ditolak 403
        $this->actingAs($admin)->post(route('owner.monitoring.update', $kelas->id), [
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
        ])->assertForbidden();

        // Owner memperbarui periode, tanggal ujian, & rekap kelulusan
        $this->actingAs($owner)->post(route('owner.monitoring.update', $kelas->id), [
            'nama_guru' => 'Miss Diana',
            'periode_mulai' => '2026-09-01',
            'periode_selesai' => '2026-11-30',
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'tgl_ujian' => '2026-11-28',
            'jumlah_lulus' => 9,
            'jumlah_tidak_lulus' => 1,
            'catatan_monitoring' => '9 siswa lulus ke Children Level 2.',
        ])->assertRedirect(route('owner.monitoring'))->assertSessionHas('success');

        $resp = $this->actingAs($owner)->get(route('owner.monitoring'));
        $resp->assertOk();
        $resp->assertSee('Miss Diana');
        $resp->assertSee('28 Nov 2026');
        $resp->assertSee('10 peserta (9 lulus, 1 tidak lulus)');
        $resp->assertSee('9 siswa lulus ke Children Level 2.');
        $resp->assertViewHas('periodeSelesaiCount', 1);
        $resp->assertViewHas('ujianTerlaksanaCount', 1);
        $resp->assertViewHas('perluTindakLanjutCount', 0);
    }
}
