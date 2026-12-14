<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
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
            'jenjang_pendidikan' => Kelas::JENJANG_SD,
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
            'jenjang_pendidikan' => Kelas::JENJANG_SMP,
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
            'jenjang_pendidikan' => Kelas::JENJANG_SMA_SMK,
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
        $resp->assertSee('Detail');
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
            'jenjang_pendidikan' => Kelas::JENJANG_SD,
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

    public function test_owner_evaluasi_tab2_and_aturan_separate_opsi_b_from_verified_dp_and_allow_over_13(): void
    {
        $owner = $this->createOwner();

        $level = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 480000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        // 5 peminat Daftar Minat Opsi B (BELUM bayar DP) -> TIDAK boleh dianggap memenuhi batas minimum!
        for ($i = 1; $i <= 5; $i++) {
            $s = Siswa::create([
                'nama' => 'Opsi B Belum DP ' . $i,
                'no_whatsapp' => '08130000010' . $i,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
            ]);
            $p = Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'penempatan_oleh_owner' => false,
                'status_pembayaran' => 'Belum Bayar',
                'tgl_daftar' => now(),
                'status' => 'Menunggu Pembukaan Kelas',
                'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
            ]);
            WaitingList::create([
                'pendaftaran_id' => $p->id,
                'waiting_list_type' => WaitingList::TYPE_PEMBUKAAN_KELAS,
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_masuk' => now(),
                'lama_menunggu' => 1,
                'status' => 'Menunggu Pembukaan Kelas',
            ]);
        }

        $evalRespBefore = $this->actingAs($owner)->get(route('owner.evaluasi'));
        $evalRespBefore->assertOk();
        $rowBefore = $evalRespBefore->viewData('filteredRows')->firstWhere('level_id', $level->id);
        $this->assertSame(5, (int) $rowBefore['peminat']);
        $this->assertSame(0, (int) $rowBefore['dp_terverifikasi']);
        $this->assertSame('Belum', $rowBefore['hasil']);
        $this->assertSame('Tidak Dapat Dibuka', $rowBefore['status']);

        $aturanService = app(AturanPembukaanService::class);
        $queueBefore = $aturanService->getPrerequisiteAndQueueStatus($aturanService->getRules())['queue_by_group']->first();
        $this->assertSame(5, (int) $queueBefore['jumlah_peminat']);
        $this->assertSame(0, (int) $queueBefore['jumlah_dp_terverifikasi']);
        $this->assertFalse($queueBefore['memenuhi_minimal']);
        $this->assertSame('Tidak Dapat Dibuka', $queueBefore['status_pembukaan']);

        $this->actingAs($owner)->get(route('owner.aturan'))
            ->assertOk()
            ->assertSee('Daftar Minat Opsi B')
            ->assertSee('0 / 13 siswa')
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('Monitoring &amp; Ujian', false)
            ->assertSee('Evaluasi Pembukaan Kelas');

        // Simpan pengaturan aturan (tanpa checkbox prasyarat) harus mempertahankan prasyarat aktif dan menyimpan batas waktu
        $this->actingAs($owner)->post(route('owner.aturan.save'), [
            'min_siswa' => 5,
            'max_siswa' => 13,
            'batas_waktu_pilihan_jam' => 36,
            'batas_waktu_dp_jam' => 24,
        ])->assertRedirect(route('owner.aturan'))->assertSessionHas('success');

        $savedRules = app(AturanPembukaanService::class)->getRules();
        $this->assertSame(5, $savedRules['min_siswa']);
        $this->assertSame(13, $savedRules['max_siswa']);
        $this->assertSame(36, $savedRules['batas_waktu_pilihan_jam']);
        $this->assertSame(24, $savedRules['batas_waktu_dp_jam']);
        $this->assertTrue($savedRules['prasyarat_periode_selesai']);
        $this->assertTrue($savedRules['prasyarat_ujian_terlaksana']);

        // Tambah 14 siswa DP terverifikasi Admin (> 13 kandidat) -> tetap LAYAK dibuka, kapasitas 13 diterapkan saat SAW!
        for ($j = 1; $j <= 14; $j++) {
            $sDp = Siswa::create([
                'nama' => 'Verified DP ' . $j,
                'no_whatsapp' => '0813000002' . str_pad((string) $j, 2, '0', STR_PAD_LEFT),
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
            ]);
            $pDp = Pendaftaran::create([
                'siswa_id' => $sDp->id,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'penempatan_oleh_owner' => false,
                'status_pembayaran' => 'Terverifikasi',
                'tgl_daftar' => now(),
                'status' => 'Menunggu Verifikasi',
                'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
            ]);
            WaitingList::create([
                'pendaftaran_id' => $pDp->id,
                'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'tgl_masuk' => now(),
                'lama_menunggu' => 1,
                'status' => 'Menunggu',
            ]);
        }

        $evalRespAfter = $this->actingAs($owner)->get(route('owner.evaluasi'));
        $evalRespAfter->assertOk()
            ->assertDontSee('Melebihi maks. 13');
        $rowAfter = $evalRespAfter->viewData('filteredRows')->firstWhere('level_id', $level->id);
        $this->assertSame(14, (int) $rowAfter['dp_terverifikasi']);
        $this->assertFalse($rowAfter['melebihi_kuota_maksimal']);
        $this->assertSame('Layak', $rowAfter['hasil']);
        $this->assertSame('Siap Dibuka', $rowAfter['status']);

        $queueAfter = $aturanService->getPrerequisiteAndQueueStatus($aturanService->getRules())['queue_by_group']->first();
        $this->assertSame(14, (int) $queueAfter['jumlah_dp_terverifikasi']);
        $this->assertTrue($queueAfter['memenuhi_minimal']);
        $this->assertSame('Memenuhi Batas Minimum', $queueAfter['status_pembukaan']);
    }

    public function test_owner_dashboard_eligibility_map_is_jenjang_scoped_and_waiting_list_count_matches_admin(): void
    {
        $owner = $this->createOwner();
        Role::firstOrCreate(['name' => 'Admin']);
        $admin = User::create([
            'name' => 'Admin Sync Test',
            'username' => 'admin_sync_test',
            'email' => 'admin-sync@iec.test',
            'status' => 'aktif',
            'password' => bcrypt('password123'),
        ]);
        $admin->assignRole('Admin');

        $level = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 480000,
            'biaya_dp' => 270000,
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        $kelasSmp = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'kuota' => 13,
            'jumlah_siswa' => 2,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // 1 kandidat resmi TYPE_PENEMPATAN (belum ditempatkan)
        $sOfficial = Siswa::create([
            'nama' => 'Official WL Student',
            'no_whatsapp' => '081355500001',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pOfficial = Pendaftaran::create([
            'siswa_id' => $sOfficial->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelasSmp->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now(),
            'status' => 'Menunggu dalam Waiting List',
            'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
        ]);
        WaitingList::create([
            'pendaftaran_id' => $pOfficial->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelasSmp->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now(),
            'lama_menunggu' => 1,
            'status' => 'Menunggu',
        ]);

        // 1 baris inkonsisten: sudah masuk penempatan_kelas dan 1 baris TYPE_PEMBUKAAN_KELAS -> TIDAK boleh dihitung WL resmi Owner!
        $sPlaced = Siswa::create([
            'nama' => 'Placed WL Student',
            'no_whatsapp' => '081355500002',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pPlaced = Pendaftaran::create([
            'siswa_id' => $sPlaced->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelasSmp->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now(),
            'status' => 'Menunggu dalam Waiting List',
            'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
        ]);
        $wlPlaced = WaitingList::create([
            'pendaftaran_id' => $pPlaced->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelasSmp->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now(),
            'lama_menunggu' => 1,
            'status' => 'Menunggu',
        ]);
        DB::table('penempatan_kelas')->insert([
            'waiting_list_id' => $wlPlaced->id,
            'kelas_id' => $kelasSmp->id,
            'tgl_penempatan' => now()->toDateString(),
            'status' => 'Ditempatkan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sMinat = Siswa::create([
            'nama' => 'Minat Opsi B Only',
            'no_whatsapp' => '081355500003',
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pMinat = Pendaftaran::create([
            'siswa_id' => $sMinat->id,
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelasSmp->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Terverifikasi',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Pembukaan Kelas',
        ]);
        WaitingList::create([
            'pendaftaran_id' => $pMinat->id,
            'waiting_list_type' => WaitingList::TYPE_PEMBUKAAN_KELAS,
            'kelas_id' => $kelasSmp->id,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'tgl_masuk' => now(),
            'lama_menunggu' => 1,
            'status' => 'Menunggu',
        ]);

        $ownerResp = $this->actingAs($owner)->get(route('owner.dashboard'));
        $ownerResp->assertOk()->assertDontSee('Melebihi kuota maksimal');

        $map = $ownerResp->viewData('openingEligibilityMap');
        $this->assertArrayNotHasKey($level->id . ':' . $jadwal->id, $map);
        $this->assertArrayHasKey($level->id . ':' . $jadwal->id . ':SMP', $map);
        $this->assertArrayHasKey($level->id . ':' . $jadwal->id . ':SD', $map);

        $adminResp = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(1, (int) $ownerResp->viewData('waitingListCount'));
        $this->assertSame(
            (int) $adminResp->viewData('waitingListCount'),
            (int) $ownerResp->viewData('waitingListCount')
        );
    }

    public function test_monitoring_hides_technical_null_label_for_legacy_and_syncs_canonical_jenjang_on_new_groups(): void
    {
        $owner = $this->createOwner();

        Role::firstOrCreate(['name' => 'Admin']);
        $admin = User::create([
            'name' => 'Admin Sync',
            'username' => 'admin_sync_jenjang',
            'email' => 'admin-sync-jenjang@iec.test',
            'status' => 'aktif',
            'password' => bcrypt('password123'),
        ]);
        $admin->assignRole('Admin');

        $levelEl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 480000,
            'biaya_dp' => 270000,
        ]);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        // Legacy class with aggregate count and null jenjang (must stay null, no technical text in table)
        Kelas::create([
            'level_id' => $levelEl1->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => null,
            'nama_kelompok' => null,
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => '2026-08-01',
            'periode_selesai' => '2026-10-31',
            'status_periode' => 'Selesai',
            'status_ujian' => 'Terlaksana',
            'status' => 'Dibuka',
        ]);

        // Newly opened class via WaitingListService should auto-save normalized jenjang + canonical nama_kelompok
        $wlService = app(\App\Services\WaitingListService::class);
        $newSmaClass = $wlService->openNewClassGroupByOwner([
            'level_id' => $levelEl1->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMK',
            'nama_guru' => 'Miss Clara',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ]);

        $this->assertSame(Kelas::JENJANG_SMA_SMK, $newSmaClass->jenjang_pendidikan);
        $this->assertSame('Elementary Level 1 – SMA/SMK', $newSmaClass->nama_kelompok);

        // Owner Monitoring renders clean names and excludes uninitialized NULL-jenjang sample rows
        $monResp = $this->actingAs($owner)->get(route('owner.monitoring'));
        $monResp->assertOk()
            ->assertSee('Elementary Level 1 – SMA/SMK')
            ->assertDontSee('Angkatan sebelumnya')
            ->assertDontSee('Data Historis')
            ->assertDontSee('Data Kelas Lama')
            ->assertDontSee('Belum ditetapkan jenjang');

        // Admin Data Kelas stays synced with the exact canonical group name
        $this->actingAs($admin)->get(route('admin.data-kelas'))
            ->assertOk()
            ->assertSee('Elementary Level 1 – SMA/SMK');
    }

    public function test_evaluasi_page_enforces_dp_threshold_filters_and_action_buttons(): void
    {
        $owner = $this->createOwner();

        $levelEl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 480000,
            'biaya_dp' => 270000,
        ]);
        $levelCh1 = Level::create([
            'jenis_kelas' => 'Children',
            'nama_level' => 'Level 1',
            'biaya_pendaftaran' => 70000,
            'biaya_kursus' => 450000,
            'biaya_dp' => 270000,
        ]);
        $jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $jadwal2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);

        // Group 1: Elementary Level 1 (SMP) -> 4 DP terverifikasi + 2 belum diverifikasi (TIDAK boleh bisa dibuka!)
        for ($i = 1; $i <= 4; $i++) {
            $s = Siswa::create([
                'nama' => 'SMP Verified ' . $i,
                'no_whatsapp' => '08137770001' . $i,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
            ]);
            $p = Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $levelEl1->id,
                'jadwal_id' => $jadwal1->id,
                'status_pembayaran' => 'Terverifikasi',
                'tgl_daftar' => now(),
                'status' => 'Menunggu Verifikasi',
                'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
            ]);
            WaitingList::create([
                'pendaftaran_id' => $p->id,
                'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
                'level_id' => $levelEl1->id,
                'jadwal_id' => $jadwal1->id,
                'tgl_masuk' => now(),
                'lama_menunggu' => 1,
                'status' => 'Menunggu',
            ]);
        }
        for ($u = 1; $u <= 2; $u++) {
            $s = Siswa::create([
                'nama' => 'SMP Pending ' . $u,
                'no_whatsapp' => '08137770002' . $u,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
            ]);
            Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SMP',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $levelEl1->id,
                'jadwal_id' => $jadwal1->id,
                'status_pembayaran' => 'Menunggu Pemeriksaan Admin',
                'tgl_daftar' => now(),
                'status' => 'Menunggu Verifikasi DP',
                'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
            ]);
        }

        // Group 2: Children Level 1 (SD) -> 5 DP terverifikasi (Dapat Dibuka!)
        for ($j = 1; $j <= 5; $j++) {
            $s = Siswa::create([
                'nama' => 'SD Verified ' . $j,
                'no_whatsapp' => '08137770003' . $j,
                'jenjang_pendidikan' => 'SD',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
            ]);
            $p = Pendaftaran::create([
                'siswa_id' => $s->id,
                'jenjang_pendidikan' => 'SD',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $levelCh1->id,
                'jadwal_id' => $jadwal2->id,
                'status_pembayaran' => 'Terverifikasi',
                'tgl_daftar' => now(),
                'status' => 'Menunggu Verifikasi',
                'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
            ]);
            WaitingList::create([
                'pendaftaran_id' => $p->id,
                'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
                'level_id' => $levelCh1->id,
                'jadwal_id' => $jadwal2->id,
                'tgl_masuk' => now(),
                'lama_menunggu' => 1,
                'status' => 'Menunggu',
            ]);
        }

        // Unfiltered view: shows both groups, exact DP counts, summary cards
        $resp = $this->actingAs($owner)->get(route('owner.evaluasi'));
        $resp->assertOk()
            ->assertSee('Dapat Dibuka')
            ->assertSee('Menunggu Syarat')
            ->assertSee('Kuota per Kelas')
            ->assertSee('Elementary Level 1 (SMP)')
            ->assertSee('4 / 13 siswa')
            ->assertSee('Children Level 1 (SD)')
            ->assertSee('5 / 13 siswa')
            ->assertSee('Buka Kelompok')
            ->assertSee('Detail');

        // Filter Jenjang = SMP -> only Elementary Level 1 (SMP), NO Buka Kelompok button
        $smpResp = $this->actingAs($owner)->get(route('owner.evaluasi', ['jenjang' => 'SMP']));
        $smpResp->assertOk()
            ->assertSee('Elementary Level 1 (SMP)')
            ->assertSee('4 / 13 siswa')
            ->assertSee('Detail')
            ->assertDontSee('Children Level 1 (SD)')
            ->assertDontSee('Buka Kelompok');

        // Backend also rejects opening the 4-DP SMP group
        $this->actingAs($owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $levelEl1->id,
            'jadwal_id' => $jadwal1->id,
            'jenjang_pendidikan' => 'SMP',
        ])->assertSessionHasErrors('kelas');

        // Filter Kategori = Children Level 1 -> only Children Level 1 (SD) with Buka Kelompok
        $chResp = $this->actingAs($owner)->get(route('owner.evaluasi', ['level_id' => $levelCh1->id]));
        $chResp->assertOk()
            ->assertSee('Children Level 1 (SD)')
            ->assertSee('5 / 13 siswa')
            ->assertSee('Buka Kelompok')
            ->assertDontSee('Elementary Level 1 (SMP)');

        // Opening the 5-DP SD group succeeds
        $this->actingAs($owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $levelCh1->id,
            'jadwal_id' => $jadwal2->id,
            'jenjang_pendidikan' => 'SD',
        ])->assertSessionHas('success');
    }
}
