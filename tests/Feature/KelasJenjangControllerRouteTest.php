<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KelasJenjangControllerRouteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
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
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['fnt-stage3-fake']], 200),
        ]);

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner Stage 3',
            'username' => 'owner_s3',
            'email' => 'owner.s3@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin Stage 3',
            'username' => 'admin_s3',
            'email' => 'admin.s3@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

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

    private function makeStudent(string $code, string $rawJenjang, string $riwayat, Jadwal $jdw, array $overrides = []): array
    {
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
            'tgl_daftar' => now()->subDays(3)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $p = Pendaftaran::create(array_merge([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $rawJenjang,
            'riwayat_kursus' => $riwayat,
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $jdw->id,
            'tgl_daftar' => now()->subDays(3),
            'status' => 'Menunggu Keputusan Siswa',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            'status_pembayaran' => 'Belum Bayar',
        ], $overrides));

        return [$user, $siswa, $p];
    }

    public function test_registration_and_siswa_penawaran_isolate_smp_from_sma_smk_and_preserve_raw_smk(): void
    {
        // Hanya kelas SMP & kelas historis (null) yang aktif pada jadwal Sore; SMA/SMK belum ada pada jadwal Sore
        $kelasSmpSore = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMP,
            'nama_kelompok' => 'Elementary Level 1 – SMP Sore',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => null, // Kelas historis -> wajib terblokir!
            'nama_guru' => 'Historis',
            'kuota' => 13,
            'jumlah_siswa' => 10,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Siswa baru SMK mendaftar pada jadwal Sore -> tidak boleh tertaut ke kelas SMP atau kelas historis null!
        $uSmk = User::create([
            'name' => 'Rafi SMK',
            'username' => 'rafi_smk',
            'email' => 'rafi.smk@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $uSmk->assignRole('Siswa');

        $this->actingAs($uSmk)->post('/pendaftaran', [
            'nama_lengkap' => 'Rafi SMK',
            'no_whatsapp' => '081234560001',
            'email' => $uSmk->email,
            'jenjang_pendidikan' => 'SMK',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $pSmk = Pendaftaran::whereHas('siswa', fn ($q) => $q->where('user_id', $uSmk->id))->firstOrFail();
        $this->assertSame('SMK', $pSmk->jenjang_pendidikan); // Data asli SMK utuh!
        $this->assertNull($pSmk->kelas_id);
        $this->assertSame('Menunggu Keputusan Siswa', $pSmk->status);

        // Buka kelas alternatif SMA/SMK di jadwal Malam -> harus terlihat oleh siswa SMK di /siswa/penawaran-jadwal,
        // sementara kelas SMP Sore TIDAK boleh tampil untuk siswa SMK
        $kelasSmaSmkMalam = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMA_SMK,
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK Malam',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $respSmk = $this->actingAs($uSmk)->get(route('siswa.penawaran-jadwal'))->assertOk();
        $respSmk->assertViewHas('matchedInitialClass', null);
        $respSmk->assertViewHas('alternativeClassesForLevel', function ($alt) use ($kelasSmaSmkMalam, $kelasSmpSore) {
            return $alt->contains('id', $kelasSmaSmkMalam->id) && !$alt->contains('id', $kelasSmpSore->id);
        });

        // Siswa SMP yang mendaftar pada jadwal Sore otomatis cocok ke kelas SMP Sore
        $uSmp = User::create([
            'name' => 'Dina SMP',
            'username' => 'dina_smp',
            'email' => 'dina.smp@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $uSmp->assignRole('Siswa');

        $this->actingAs($uSmp)->post('/pendaftaran', [
            'nama_lengkap' => 'Dina SMP',
            'no_whatsapp' => '081234560002',
            'email' => $uSmp->email,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect(route('siswa.dashboard'));

        $pSmp = Pendaftaran::whereHas('siswa', fn ($q) => $q->where('user_id', $uSmp->id))->firstOrFail();
        $this->assertSame($kelasSmpSore->id, (int) $pSmp->kelas_id);
        $this->assertSame('Menunggu Konfirmasi Owner', $pSmp->status);
    }

    public function test_owner_routes_manage_jenjang_periods_open_classes_and_legacy_assignment_with_strict_rbac(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        // Siapkan 5 siswa Opsi B kelompok SMA/SMK (3 SMA + 2 SMK; 4 Baru + 1 Pernah) dan 2 siswa Opsi B kelompok SMP pada (lvlElem1, jdwMalam)
        $smaSmkRegs = [];
        foreach (['SMA', 'SMA', 'SMK', 'SMK'] as $idx => $j) {
            [$u, , $p] = $this->makeStudent('smasmk_' . $idx, $j, 'Belum pernah', $this->jdwMalam);
            $aturanService->processOneStepStudentScheduleChoice($p, 'tunggu_kelas');
            $smaSmkRegs[] = [$u, $p->fresh()];
        }
        [$uPrior, , $pPrior] = $this->makeStudent('smasmk_prior', 'SMK', 'Pernah', $this->jdwMalam, [
            'status' => 'Menunggu Penawaran Jadwal',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);
        $aturanService->saveOwnerPlacementTest($pPrior, [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'total_nilai' => 45,
            'explicit_level_selection' => true,
        ], $this->owner->id);
        $aturanService->sendUnavailableScheduleNoticeByOwner($pPrior->fresh(), $this->owner->id);
        $aturanService->processOneStepStudentScheduleChoice($pPrior->fresh(), 'tunggu_kelas');
        $smaSmkRegs[] = [$uPrior, $pPrior->fresh()];

        for ($i = 1; $i <= 2; $i++) {
            [$uSmp, , $pSmp] = $this->makeStudent('smp_ex_' . $i, 'SMP', 'Belum pernah', $this->jdwMalam);
            $aturanService->processOneStepStudentScheduleChoice($pSmp, 'tunggu_kelas');
        }

        // RBAC: Admin & Siswa dilarang mengakses route Owner
        $this->actingAs($this->admin)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => 'SMK',
        ])->assertForbidden();

        // Owner membuka periode 48 jam khusus kelompok SMA/SMK (dikirim 'SMK' -> dinormalisasi ke 'SMA/SMK')
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => 'SMK',
            'catatan' => 'Buka periode 48 jam SMA/SMK Malam',
        ])->assertSessionHas('success');

        $periodeSma = PeriodePembukaanKelas::where('level_id', $this->lvlElem1->id)
            ->where('jadwal_id', $this->jdwMalam->id)
            ->where('jenjang_pendidikan', Kelas::JENJANG_SMA_SMK)
            ->firstOrFail();
        $this->assertSame(Kelas::JENJANG_SMA_SMK, $periodeSma->jenjang_pendidikan);

        // Kelima siswa SMA/SMK konfirmasi + Admin verifikasi manual DP
        foreach ($smaSmkRegs as [$u, $p]) {
            $aturanService->confirmTrackOneClassOpening($p->fresh(), true);
            $p->fresh()->update(['status_pembayaran' => 'Terverifikasi']);
            $wlService->tryEnrollWaitingList($p->fresh());
        }

        // GET /owner/evaluasi memisahkan baris evaluasi SMA/SMK dan SMP + mendukung filter ?jenjang=
        $evalResp = $this->actingAs($this->owner)->get(route('owner.evaluasi', ['jenjang' => 'SMA/SMK']))->assertOk();
        $evalResp->assertViewHas('groupEvaluations', function ($groups) {
            return $groups->count() === 1
                && $groups->first()['jenjang_pendidikan'] === Kelas::JENJANG_SMA_SMK
                && $groups->first()['is_layak'] === true;
        });

        // Owner mengesahkan pembukaan kelas baru khusus SMA/SMK via route owner.kelas.store
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => 'SMA',
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK Malam',
            'nama_guru' => 'Miss Nadia',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $openedClass = Kelas::where('level_id', $this->lvlElem1->id)
            ->where('jadwal_id', $this->jdwMalam->id)
            ->where('jenjang_pendidikan', Kelas::JENJANG_SMA_SMK)
            ->firstOrFail();
        $this->assertSame('Elementary Level 1 – SMA/SMK Malam', $openedClass->nama_kelompok);
        $this->assertSame(5, WaitingList::where('kelas_id', $openedClass->id)->count());

        // RBAC: Owner dilarang menghitung SAW Admin (403); Admin berhak menghitung SAW & memfilter waiting list / data-kelas
        $this->actingAs($this->owner)->post(route('admin.proses-saw.hitung'), ['kelas_id' => $openedClass->id])->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), ['kelas_id' => $openedClass->id])
            ->assertRedirect(route('admin.proses-saw', ['kelas_id' => $openedClass->id]));

        $this->actingAs($this->admin)->get(route('admin.data-kelas', ['jenjang' => 'SMA/SMK']))
            ->assertOk()
            ->assertViewHas('filteredRows', fn ($rows) => $rows->contains('id', $openedClass->id));

        $this->actingAs($this->admin)->get(route('admin.waiting-list', ['jenjang' => 'SMP']))
            ->assertOk()
            ->assertViewHas('waitingLists', fn ($wls) => $wls->isEmpty());

        // Route penetapan jenjang kelas lama:
        // 1) Kelas historis dengan selisih agregat (jumlah_siswa = 12 vs 0 record) WAJIB ditolak & tetap null
        $legacyAgg = Kelas::create([
            'level_id' => $this->lvlChildren1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => '2026-08-01',
            'status_periode' => 'Selesai',
            'status' => 'Dibuka',
        ]);
        $this->actingAs($this->admin)->post(route('owner.kelas.tetapkan-jenjang', $legacyAgg->id), ['jenjang_pendidikan' => 'SD'])
            ->assertForbidden();
        $this->actingAs($this->owner)->post(route('owner.kelas.tetapkan-jenjang', $legacyAgg->id), ['jenjang_pendidikan' => 'SD'])
            ->assertSessionHasErrors('kelas');
        $this->assertNull($legacyAgg->fresh()->jenjang_pendidikan);

        // 2) Kelas kosong tanpa agregat (0 siswa) boleh ditetapkan Owner ke SD
        $legacyEmpty = Kelas::create([
            'level_id' => $this->lvlChildren1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => null,
            'kuota' => 13,
            'jumlah_siswa' => 0,
            'periode_mulai' => now()->subDays(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        $this->actingAs($this->owner)->post(route('owner.kelas.tetapkan-jenjang', $legacyEmpty->id), [
            'jenjang_pendidikan' => 'SD',
            'nama_kelompok' => 'Children Level 1 – SD Malam',
        ])->assertSessionHas('success');
        $this->assertSame(Kelas::JENJANG_SD, $legacyEmpty->fresh()->jenjang_pendidikan);
    }

    public function test_owner_tes_penempatan_controller_isolates_initial_and_alternative_classes_by_jenjang(): void
    {
        // Hanya kelas SMP dan kelas historis null di lvlInter1 Sore
        Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMP,
            'nama_guru' => 'Miss SMP',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subDays(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => null,
            'nama_guru' => 'Historis Null',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subDays(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [, , $pPrior] = $this->makeStudent('prior_tp_ctrl', 'SMA', 'Pernah', $this->jdwSore, [
            'level_id' => null,
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pPrior->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 70,
        ])->assertRedirect(route('owner.tes-penempatan'));

        $resp = $this->actingAs($this->owner)->get(route('owner.tes-penempatan', ['pendaftaran_id' => $pPrior->id]))->assertOk();
        $resp->assertViewHas('selectedItem', function ($item) {
            return $item['status_jadwal_awal'] === 'Belum Dibuka'
                && $item['accepting_initial_class'] === null
                && $item['alternative_classes']->isEmpty();
        });
    }

    public function test_stage4_views_render_jenjang_groups_separated_tracks_and_historical_null_safely(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        // Siapkan kelas aktif SMA/SMK Malam + kelas historis NULL Sore
        $kelasSmaMalam = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMA_SMK,
            'nama_kelompok' => 'Elementary Level 1 – SMA/SMK Malam',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => null,
            'nama_guru' => 'Historis Lama',
            'kuota' => 13,
            'jumlah_siswa' => 12,
            'periode_mulai' => '2026-08-01',
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Siswa baru SMK (masuk Waiting List Baru) & pernah kursus SMA (masuk Waiting List Pernah + evaluasi Owner)
        [$uBaru, , $pBaru] = $this->makeStudent('v4_smk', 'SMK', 'Belum pernah', $this->jdwMalam, [
            'kelas_id' => $kelasSmaMalam->id,
            'penempatan_oleh_owner' => true,
            'penempatan_at' => now(),
            'status' => 'Menunggu Pembayaran DP',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
            'status_pembayaran' => 'Terverifikasi',
        ]);
        $wlService->tryEnrollWaitingList($pBaru->fresh());

        [, , $pPrior] = $this->makeStudent('v4_sma_prior', 'SMA', 'Pernah', $this->jdwMalam, [
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);
        $aturanService->saveOwnerPlacementTest($pPrior, [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwMalam->id,
            'total_nilai' => 60,
            'explicit_level_selection' => true,
        ], $this->owner->id);
        $pPrior->fresh()->update([
            'kelas_id' => $kelasSmaMalam->id,
            'penempatan_oleh_owner' => true,
            'penempatan_at' => now(),
            'status' => 'Menunggu Pembayaran DP',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
            'status_pembayaran' => 'Terverifikasi',
        ]);
        $wlService->tryEnrollWaitingList($pPrior->fresh());

        // Kelompok Opsi B agar tampil di Owner Evaluasi (Daftar Minat + Periode 48 jam)
        [, , $pOptB] = $this->makeStudent('v4_smp_optb', 'SMP', 'Belum pernah', $this->jdwSore);
        $aturanService->processOneStepStudentScheduleChoice($pOptB, 'tunggu_kelas');
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwSore->id,
            'jenjang_pendidikan' => Kelas::JENJANG_SMP,
            'catatan' => 'Periode SMP Sore',
        ])->assertSessionHas('success');

        // 1. Owner Dashboard, Evaluasi, Monitoring
        $this->actingAs($this->owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Kelompok Jenjang Pendidikan')
            ->assertSee('SMA/SMK');

        $this->actingAs($this->owner)->get(route('owner.evaluasi'))
            ->assertOk()
            ->assertSee('filter-jenjang', false)
            ->assertSee('Daftar Minat (Opsi B)')
            ->assertSee('DP Terverifikasi Admin')
            ->assertSee('Periode 48 Jam:');

        $this->actingAs($this->owner)->get(route('owner.monitoring'))
            ->assertOk()
            ->assertSee('Data Historis (Jenjang NULL)')
            ->assertSee('Elementary Level 1 – SMA/SMK Malam');

        // 2. Admin Waiting List, Data Kelas, Proses SAW
        $this->actingAs($this->admin)->get(route('admin.waiting-list'))
            ->assertOk()
            ->assertSee('name="jenjang"', false)
            ->assertSee('Jalur Siswa Baru (1)')
            ->assertSee('Jalur Pernah Kursus (1)')
            ->assertSee('Elementary Level 1 – SMA/SMK Malam');

        $this->actingAs($this->admin)->get(route('admin.data-kelas'))
            ->assertOk()
            ->assertSee('name="jenjang"', false)
            ->assertSee('Data Historis (Jenjang NULL)');

        $this->actingAs($this->admin)->get(route('admin.proses-saw', ['kelas_id' => $kelasSmaMalam->id]))
            ->assertOk()
            ->assertSee('Jalur 1 — Waiting List Siswa Baru (1 siswa)')
            ->assertSee('Jalur 2 — Waiting List Siswa Pernah Kursus (1 siswa)')
            ->assertSee('C1 40%')
            ->assertSee('C2 35%')
            ->assertSee('C3 25%')
            ->assertSee('[Data Historis]')
            ->assertSee('Jenjang: SMK (SMA/SMK)');

        // 3. Siswa Dashboard, Informasi Kelas, dan Penawaran Jadwal
        $this->actingAs($uBaru)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Jenjang SMK (Kelompok SMA/SMK)');

        $this->actingAs($uBaru)->get(route('siswa.informasi-kelas'))
            ->assertOk()
            ->assertSee('Elementary Level 1 – SMA/SMK Malam')
            ->assertSee('Data Historis (Jenjang NULL)');

        // Buat siswa SMK kedua yg jadwal awalnya belum tersedia agar melihat Opsi A SMA/SMK
        [$uAlt, , ] = $this->makeStudent('v4_smk_alt', 'SMK', 'Belum pernah', $this->jdwSore);
        $this->actingAs($uAlt)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Kelompok SMA/SMK')
            ->assertSee('Elementary Level 1 – SMA/SMK Malam');
    }
}
