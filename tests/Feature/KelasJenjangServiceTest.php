<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\PenawaranJadwal;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KelasJenjangServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Level $lvlChildren1;
    private Level $lvlElem1;
    private Level $lvlInter1;
    private Jadwal $jdwSore;
    private Jadwal $jdwMalam;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['fnt-service-fake']], 200),
        ]);

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_jenjang',
            'email' => 'owner.jenjang@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->lvlChildren1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);

        $this->jdwSore = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        $this->jdwMalam = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Sel/Kam/Sab 19.00–20.30',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25]);
    }

    private function makePendaftaran(
        string $code,
        string $rawJenjang,
        string $riwayat = 'Belum pernah',
        ?Level $level = null,
        ?Jadwal $jadwal = null,
        array $overrides = []
    ): Pendaftaran {
        $user = User::create([
            'name' => 'Siswa ' . $code,
            'username' => $code,
            'email' => $code . '@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Siswa ' . $code,
            'no_whatsapp' => '0812' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'jenjang_pendidikan' => $rawJenjang,
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->subDays(5)->toDateString(),
            'status' => 'Menunggu',
        ]);

        return Pendaftaran::create(array_merge([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $rawJenjang,
            'riwayat_kursus' => $riwayat,
            'level_id' => $level?->id ?? ($rawJenjang === 'SD' ? $this->lvlChildren1->id : $this->lvlElem1->id),
            'jadwal_id' => $jadwal?->id ?? $this->jdwSore->id,
            'tgl_daftar' => now()->subDays(5),
            'status' => 'Menunggu Keputusan Siswa',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            'status_pembayaran' => 'Belum Bayar',
        ], $overrides));
    }

    public function test_sma_and_smk_share_sma_smk_class_while_smp_and_umum_are_isolated(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        $kelasSmaSmk = $wlService->openNewClassGroupByOwner([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => 'SMA',
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK Sore',
            'nama_guru' => 'Miss Clara',
            'periode_mulai' => now()->subDays(3)->toDateString(),
            'kuota' => 13,
        ]);

        $this->assertSame(Kelas::JENJANG_SMA_SMK, $kelasSmaSmk->jenjang_pendidikan);

        // SMA & SMK cocok ke kelas SMA/SMK; SMP & Umum tidak cocok
        $this->assertTrue($aturanService->evaluateScheduleAvailability($this->lvlElem1, $this->jdwSore->id, 'SMA')['can_open']);
        $this->assertTrue($aturanService->evaluateScheduleAvailability($this->lvlElem1, $this->jdwSore->id, 'SMK')['can_open']);

        $availSmp = $aturanService->evaluateScheduleAvailability($this->lvlElem1, $this->jdwSore->id, 'SMP');
        $this->assertFalse($availSmp['can_open']);
        $this->assertSame('Belum Dibuka', $availSmp['status_jadwal']);

        $availUmum = $aturanService->evaluateScheduleAvailability($this->lvlElem1, $this->jdwSore->id, 'Umum');
        $this->assertFalse($availUmum['can_open']);

        // Siswa SMK dapat memilih kelas SMA/SMK & menerima penawaran Owner
        $pSmk = $this->makePendaftaran('smk_1', 'SMK');
        $resSmk = $aturanService->processOneStepStudentScheduleChoice($pSmk, 'pilih_kelas', $kelasSmaSmk->id);
        $this->assertSame('siswa.pembayaran', $resSmk['redirect']);
        $this->assertEquals($kelasSmaSmk->id, $pSmk->fresh()->kelas_id);
        $this->assertSame('SMK', $pSmk->fresh()->jenjang_pendidikan); // Data asli SMK tetap utuh!

        // Siswa SMP wajib ditolak masuk kelas SMA/SMK baik lewat pilihan siswa maupun penawaran/penempatan Owner
        $pSmp = $this->makePendaftaran('smp_1', 'SMP');
        $this->expectException(InvalidArgumentException::class);
        $aturanService->processOneStepStudentScheduleChoice($pSmp, 'pilih_kelas', $kelasSmaSmk->id);
    }

    public function test_legacy_null_jenjang_classes_are_blocked_from_offers_opsi_a_and_new_enrollment(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        $legacyClass = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Status pemantauan tetap bisa dibaca, tetapi tidak menerima siswa baru
        $this->assertSame('Aktif', $wlService->resolveAdmissionStatus($legacyClass));
        $this->assertFalse($wlService->isClassAcceptingStudents($legacyClass));
        $this->assertFalse($aturanService->evaluateScheduleAvailability($this->lvlElem1, $this->jdwSore->id, 'SMA')['can_open']);

        // Siswa Pernah Kursus yang dievaluasi Owner tidak melihat kelas legacy (null) sebagai tersedia atau alternatif
        $pPrior = $this->makePendaftaran('prior_legacy', 'SMA', 'Pernah', $this->lvlElem1, $this->jdwMalam, [
            'status' => 'Menunggu Evaluasi Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);

        $tes = $aturanService->saveOwnerPlacementTest($pPrior, [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'total_nilai' => 65,
            'explicit_level_selection' => true,
        ], $this->owner->id);

        $this->assertSame('Belum Dibuka', $tes->status_jadwal_awal);
        $this->assertNull($tes->alternatif_kelas_ids);

        // Penawaran ke kelas legacy null ditolak
        try {
            $wlService->sendScheduleOfferByOwner($pPrior->fresh(), $legacyClass, $this->owner->id);
            $this->fail('Kelas legacy null seharusnya ditolak oleh sendScheduleOfferByOwner.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('historis', mb_strtolower($e->getMessage()));
        }

        // Penempatan langsung ke kelas legacy null ditolak
        $pBaru = $this->makePendaftaran('baru_legacy', 'SMA');
        try {
            $wlService->assignPlacementByOwner($pBaru, $legacyClass);
            $this->fail('Kelas legacy null seharusnya ditolak oleh assignPlacementByOwner.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('historis', mb_strtolower($e->getMessage()));
        }

        // tryEnrollWaitingList tidak boleh menautkan siswa ke kelas legacy null
        $pPreOpen = $this->makePendaftaran('preopen_legacy', 'SMA', 'Belum pernah', $this->lvlElem1, $this->jdwSore, [
            'status' => 'Menunggu Verifikasi Pembayaran',
            'status_pembayaran' => 'Terverifikasi',
            'penempatan_oleh_owner' => true,
            'kelas_id' => $legacyClass->id,
        ]);
        $wl = $wlService->tryEnrollWaitingList($pPreOpen);
        $this->assertNotNull($wl);
        $this->assertNull($wl->kelas_id);
    }

    public function test_legacy_class_inspection_blocks_unverified_aggregate_and_mixed_jenjang_but_allows_verified_homogeneous(): void
    {
        $aturanService = app(AturanPembukaanService::class);

        // 1. Kasus mirip Kelas #1 produksi: jumlah_siswa=12 tetapi hanya 1 siswa SMA terhubung via waiting_lists
        $kelasAggregate = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => '2026-08-01',
            'status_periode' => 'Selesai',
            'status' => 'Dibuka',
        ]);
        $pNur = $this->makePendaftaran('nur_like', 'SMA', 'Belum pernah', $this->lvlElem1, $this->jdwSore);
        WaitingList::create([
            'pendaftaran_id' => $pNur->id,
            'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
            'kelas_id' => $kelasAggregate->id,
            'tgl_masuk' => now()->subDays(10),
            'lama_menunggu' => 10,
            'status' => 'Menunggu',
        ]);

        $inspectAgg = $aturanService->inspectLegacyClassJenjangEligibility($kelasAggregate);
        $this->assertFalse($inspectAgg['can_assign_jenjang']);
        $this->assertTrue($inspectAgg['has_unverified_aggregate']);
        $this->assertSame(12, $inspectAgg['aggregate_jumlah_siswa']);
        $this->assertSame(1, $inspectAgg['recorded_student_count']);
        $this->assertSame(11, $inspectAgg['unverified_aggregate_count']);
        $this->assertSame('historis_agregat_tidak_terverifikasi', $inspectAgg['status_kelayakan']);

        try {
            $aturanService->assignJenjangToLegacyClassByOwner($kelasAggregate, 'SMA/SMK');
            $this->fail('Kelas dengan selisih agregat 11 siswa tidak boleh ditetapkan jenjangnya.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('agregat', mb_strtolower($e->getMessage()));
        }
        $this->assertNull($kelasAggregate->fresh()->jenjang_pendidikan);
        $this->assertSame(12, (int) $kelasAggregate->fresh()->jumlah_siswa);

        // 2. Kasus campuran SMP + SMA tanpa selisih agregat -> wajib ditolak dan tetap null
        $kelasMixed = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 2,
            'periode_mulai' => '2026-08-01',
            'status_periode' => 'Selesai',
            'status' => 'Ditutup',
        ]);
        $pMixSmp = $this->makePendaftaran('mix_smp', 'SMP', 'Belum pernah', $this->lvlElem1, $this->jdwMalam, [
            'kelas_id' => $kelasMixed->id,
        ]);
        $pMixSma = $this->makePendaftaran('mix_sma', 'SMA', 'Belum pernah', $this->lvlElem1, $this->jdwMalam, [
            'kelas_id' => $kelasMixed->id,
        ]);

        $inspectMix = $aturanService->inspectLegacyClassJenjangEligibility($kelasMixed);
        $this->assertFalse($inspectMix['can_assign_jenjang']);
        $this->assertTrue($inspectMix['is_mixed_jenjang']);
        $this->assertSame('historis_jenjang_campuran', $inspectMix['status_kelayakan']);

        try {
            $aturanService->assignJenjangToLegacyClassByOwner($kelasMixed, 'SMA/SMK');
            $this->fail('Kelas historis campuran jenjang tidak boleh ditetapkan satu jenjang.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('lebih dari satu kelompok jenjang', mb_strtolower($e->getMessage()));
        }
        // Data siswa lama tidak berubah atau dipindahkan
        $this->assertEquals($kelasMixed->id, $pMixSmp->fresh()->kelas_id);
        $this->assertEquals($kelasMixed->id, $pMixSma->fresh()->kelas_id);
        $this->assertNull($kelasMixed->fresh()->jenjang_pendidikan);

        // 3. Kasus homogen terverifikasi penuh (SMA + SMK, aggregate == recorded == 2) -> boleh ditetapkan ke SMA/SMK
        $kelasHomogen = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 2,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        $this->makePendaftaran('hom_sma', 'SMA', 'Belum pernah', $this->lvlInter1, $this->jdwSore, ['kelas_id' => $kelasHomogen->id]);
        $this->makePendaftaran('hom_smk', 'SMK', 'Belum pernah', $this->lvlInter1, $this->jdwSore, ['kelas_id' => $kelasHomogen->id]);

        $inspectHomogen = $aturanService->inspectLegacyClassJenjangEligibility($kelasHomogen);
        $this->assertTrue($inspectHomogen['can_assign_jenjang']);
        $this->assertSame('SMA/SMK', $inspectHomogen['detected_jenjang_group']);

        $assigned = $aturanService->assignJenjangToLegacyClassByOwner($kelasHomogen, 'SMA/SMK', 'Intermediate L1 – SMA/SMK Sore');
        $this->assertSame('SMA/SMK', $assigned->jenjang_pendidikan);
        $this->assertSame('Intermediate L1 – SMA/SMK Sore', $assigned->nama_kelompok);
    }

    public function test_min_5_dp_48h_period_and_saw_are_strictly_separated_by_jenjang_group(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        // Buat 5 siswa SMP (4 Baru + 1 Pernah Kursus) melalui Opsi B -> Periode 48 Jam SMP
        // serta 2 siswa SMA/SMK (1 SMA + 1 SMK) melalui Opsi B -> Periode 48 Jam SMA/SMK terpisah.
        for ($i = 1; $i <= 4; $i++) {
            $p = $this->makePendaftaran('smp_optb_' . $i, 'SMP', 'Belum pernah', $this->lvlElem1, $this->jdwMalam);
            $aturanService->processOneStepStudentScheduleChoice($p, 'tunggu_kelas');
        }
        $pSmpPrior = $this->makePendaftaran('smp_optb_5', 'SMP', 'Pernah', $this->lvlElem1, $this->jdwMalam);
        $aturanService->processOneStepStudentScheduleChoice($pSmpPrior, 'tunggu_kelas');

        $pSmaOptB = $this->makePendaftaran('sma_optb_1', 'SMA', 'Belum pernah', $this->lvlElem1, $this->jdwMalam);
        $aturanService->processOneStepStudentScheduleChoice($pSmaOptB, 'tunggu_kelas');
        $pSmkOptB = $this->makePendaftaran('smk_optb_2', 'SMK', 'Belum pernah', $this->lvlElem1, $this->jdwMalam);
        $aturanService->processOneStepStudentScheduleChoice($pSmkOptB, 'tunggu_kelas');

        // Periode 48 jam dibuka KHUSUS untuk kelompok SMP -> siswa SMA/SMK tidak ikut terundang
        $periodeRes = $aturanService->openConfirmationPeriodByOwner($this->lvlElem1->id, $this->jdwMalam->id, $this->owner->id, 'Buka SMP Malam', 'SMP');
        $this->assertSame(5, $periodeRes['invited_count']);
        $this->assertSame('SMP', $periodeRes['periode']->jenjang_pendidikan);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $pSmaOptB->fresh()->status_alur);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $pSmkOptB->fresh()->status_alur);

        // Siswa SMP konfirmasi & Admin verifikasi DP
        foreach (Pendaftaran::where('jenjang_pendidikan', 'SMP')->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN)->get() as $pSmp) {
            $aturanService->confirmTrackOneClassOpening($pSmp, true);
            $pSmp->update(['status_pembayaran' => 'Terverifikasi']);
            $wlService->tryEnrollWaitingList($pSmp->fresh());
        }

        // Periode 48 jam terpisah untuk SMA/SMK (hanya 2 siswa = belum layak buka kelas)
        $periodeSmaRes = $aturanService->openConfirmationPeriodByOwner($this->lvlElem1->id, $this->jdwMalam->id, $this->owner->id, 'Coba SMA/SMK Malam', 'SMA/SMK');
        $this->assertSame(2, $periodeSmaRes['invited_count']);
        foreach (Pendaftaran::whereIn('jenjang_pendidikan', ['SMA', 'SMK'])->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN)->get() as $pSma) {
            $aturanService->confirmTrackOneClassOpening($pSma, true);
            $pSma->update(['status_pembayaran' => 'Terverifikasi']);
            $wlService->tryEnrollWaitingList($pSma->fresh());
        }

        $evalSmp = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdwMalam->id, null, 'SMP');
        $this->assertTrue($evalSmp['is_layak']);
        $this->assertSame(5, $evalSmp['jumlah_dp_terverifikasi']);

        $evalSma = $aturanService->evaluateGroupEligibility($this->lvlElem1->id, $this->jdwMalam->id, null, 'SMA/SMK');
        $this->assertFalse($evalSma['is_layak']);
        $this->assertSame(2, $evalSma['jumlah_dp_terverifikasi']);
        $this->assertSame(3, $evalSma['kekurangan_siswa']);

        // Membuka kelas SMP secara resmi hanya menautkan 5 siswa SMP, sedangkan 2 siswa SMA/SMK tetap menunggu kelasnya sendiri
        $openSmp = $aturanService->openEligibleGroupByOwner($this->lvlElem1->id, $this->jdwMalam->id, [
            'jenjang_pendidikan' => 'SMP',
            'nama_kelompok' => 'Elementary Level 1 – SMP Malam',
            'nama_guru' => 'Mr. Andi',
        ]);
        $this->assertSame(5, $openSmp['notified_count']);
        $this->assertSame('SMP', $openSmp['kelas']->jenjang_pendidikan);

        $linkedSmaCount = WaitingList::where('kelas_id', $openSmp['kelas']->id)
            ->whereHas('pendaftaran', fn ($q) => $q->whereIn('jenjang_pendidikan', ['SMA', 'SMK']))
            ->count();
        $this->assertSame(0, $linkedSmaCount);

        // SAW pada kelas SMP tetap memisahkan jalur siswa_baru vs pernah_kursus dengan bobot 40%/35%/25%
        $sawResults = $wlService->computeSawForKelas($openSmp['kelas']->id, true);
        $this->assertCount(5, $sawResults);

        $comparison = $wlService->getSawComparisonForKelas($openSmp['kelas']->id);
        $this->assertCount(4, $comparison['tracks'][WaitingListService::JALUR_SISWA_BARU]);
        $this->assertCount(1, $comparison['tracks'][WaitingListService::JALUR_PERNAH_KURSUS]);
        $this->assertEquals(0.40, $comparison['weights']['C1']);
        $this->assertEquals(0.35, $comparison['weights']['C2']);
        $this->assertEquals(0.25, $comparison['weights']['C3']);
    }

    public function test_whatsapp_requests_are_faked_and_stray_requests_are_blocked(): void
    {
        config(['whatsapp.fonnte_token' => 'phpunit-fake-token']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['fnt-isolated-ok']], 200),
        ]);

        $kelas = app(WaitingListService::class)->openNewClassGroupByOwner([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'periode_mulai' => now()->subDays(2)->toDateString(),
            'kuota' => 13,
        ]);

        $p = $this->makePendaftaran('wa_iso_1', 'SMA', 'Pernah', $this->lvlElem1, $this->jdwSore, [
            'status' => 'Menunggu Penawaran Jadwal',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);
        $p->siswa->update(['whatsapp_consent' => true, 'whatsapp_consent_at' => now()]);

        app(WaitingListService::class)->sendScheduleOfferByOwner($p, $kelas, $this->owner->id);

        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'https://api.fonnte.com/send'));

        $this->expectException(RuntimeException::class);
        Http::get('https://example.com/must-be-blocked-by-prevent-stray-requests');
    }
}
