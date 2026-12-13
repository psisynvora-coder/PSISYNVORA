<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OpsiBPeriodeKonfirmasi48JamTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlElem1;
    private Jadwal $jdwAwal;
    private Jadwal $jdwAlternatif;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['fnt-opsib-fake']], 200),
        ]);

        Storage::fake('local');
        Storage::fake('public');

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner Opsi B',
            'username' => 'owner_opsib',
            'email' => 'owner.opsib@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin Opsi B',
            'username' => 'admin_opsib',
            'email' => 'admin.opsib@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jdwAwal = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Sel/Kam/Sab 19.00–20.30',
        ]);
        $this->jdwAlternatif = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        DB::table('kriteria_saws')->insert([
            ['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function createOptionBStudent(string $code, string $nama, string $riwayat = 'Belum pernah', int $daysAgo = 3): array
    {
        $user = User::create([
            'name' => $nama,
            'username' => $code,
            'email' => $code . '@iec.test',
            'no_whatsapp' => '0812' . str_pad((string) rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => $user->no_whatsapp,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->subDays($daysAgo)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'tgl_daftar' => now()->subDays($daysAgo),
            'status' => 'Menunggu Keputusan Siswa',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        app(AturanPembukaanService::class)->processOneStepStudentScheduleChoice($p, 'tunggu_kelas');

        return [$user, $siswa, $p->fresh()];
    }

    private function fakeProof(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/hero-1.jpg')));
    }

    public function test_option_b_two_stage_opening_requires_confirmation_and_min_5_verified_dp_without_saw_on_interest_list(): void
    {
        // Kelas alternatif aktif di jadwal lain (untuk menguji bahwa penolakan alternatif tidak mengubah preferensi awal)
        $kelasAlt = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAlternatif->id,
            'nama_guru' => 'Miss Alt',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // 6 siswa Opsi B pada preferensi awal (4 Siswa Baru + 2 Pernah Kursus)
        $students = [];
        for ($i = 1; $i <= 4; $i++) {
            $students[] = $this->createOptionBStudent('optb_sb_' . $i, 'OpsiB Baru ' . $i, 'Belum pernah', 10 - $i);
        }
        for ($i = 1; $i <= 2; $i++) {
            $students[] = $this->createOptionBStudent('optb_pk_' . $i, 'OpsiB Pernah ' . $i, 'Pernah', 8 - $i);
        }

        // Pastikan siswa 1 memiliki riwayat penawaran alternatif yang ditolak -> preferensi awal TETAP jdwAwal!
        PenawaranJadwal::create([
            'pendaftaran_id' => $students[0][2]->id,
            'kelas_id' => $kelasAlt->id,
            'urutan_penawaran' => 1,
            'status_penawaran' => PenawaranJadwal::STATUS_TIDAK_SESUAI,
            'status_pengajuan' => PenawaranJadwal::PENGAJUAN_MENUNGGU_OWNER,
            'alasan_penolakan' => 'Jadwal sore bentrok sekolah.',
            'offered_at' => now()->subDays(2),
            'responded_at' => now()->subDays(1),
        ]);

        foreach ($students as [$u, , $p]) {
            $this->assertSame($this->jdwAwal->id, (int) $p->jadwal_id);
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $p->status_alur);
            $wl = WaitingList::where('pendaftaran_id', $p->id)->firstOrFail();
            $this->assertSame(WaitingList::TYPE_PEMBUKAAN_KELAS, $wl->waiting_list_type);
            $this->assertNull($wl->skor_saw);
            $this->assertNull($wl->ranking);
        }

        // Owner BELUM boleh meresmikan kelas karena 0 DP terverifikasi (walau Daftar Minat sudah 6!)
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHasErrors('kelas');
        $this->assertSame(0, Kelas::where('level_id', $this->lvlElem1->id)->where('jadwal_id', $this->jdwAwal->id)->count());

        // TAHAP A: Owner membuka Periode Konfirmasi & Pembayaran 48 Jam
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHas('success');

        $periode = PeriodePembukaanKelas::where('level_id', $this->lvlElem1->id)
            ->where('jadwal_id', $this->jdwAwal->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(PeriodePembukaanKelas::STATUS_AKTIF, $periode->status);
        $this->assertTrue($periode->isActiveWindow());

        // Seluruh 6 siswa mendapat permintaan konfirmasi di Dashboard Siswa — BELUM dianggap setuju & BELUM masuk SAW!
        foreach ($students as [$u, , $p]) {
            $p->refresh();
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN, $p->status_alur);
            $this->assertFalse((bool) $p->penempatan_oleh_owner);
            $this->assertNull($p->kelas_id);
            $this->assertSame('menunggu', $p->konfirmasi_pembukaan_status);

            $wl = WaitingList::where('pendaftaran_id', $p->id)->firstOrFail();
            $this->assertNull($wl->skor_saw);
            $this->assertNull($wl->ranking);
        }

        // Dashboard siswa menampilkan kartu konfirmasi 48 jam
        $this->actingAs($students[0][0])->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Periode Konfirmasi')
            ->assertSee('Ya, Saya Masih Berminat')
            ->assertSee('Tidak Berminat');

        // Sebelum menekan konfirmasi, siswa TIDAK BOLEH langsung membayar DP!
        $this->actingAs($students[0][0])->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('blocked-before-confirm.jpg'),
        ])->assertSessionHasErrors('pembayaran');

        // Siswa #6 memilih TIDAK BERMINAT -> riwayat tetap utuh, TIDAK masuk Waiting List SAW
        $this->actingAs($students[5][0])->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
            'konfirmasi' => 'tidak_bersedia',
            'alasan_tidak_berminat' => 'Jadwal les sudah berubah bulan ini.',
        ])->assertRedirect(route('siswa.dashboard'))->assertSessionHas('success');

        $p6 = $students[5][2]->fresh();
        $this->assertSame(Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN, $p6->status_alur);
        $this->assertSame('tidak_berminat', $p6->konfirmasi_pembukaan_status);
        $this->assertNotNull($p6->konfirmasi_pembukaan_at);
        $this->assertSame($this->jdwAwal->id, (int) $p6->jadwal_id); // Riwayat preferensi tetap utuh!
        $this->assertSame('Tidak Berminat', WaitingList::where('pendaftaran_id', $p6->id)->value('status'));

        // Siswa #1 s.d. #5 mengonfirmasi MASIH BERMINAT -> bayar DP -> Admin verifikasi final
        for ($i = 0; $i < 5; $i++) {
            [$u, , $p] = $students[$i];
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

            $p->refresh();
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p->status_alur);
            $this->assertSame('berminat', $p->konfirmasi_pembukaan_status);
            $this->assertNotNull($p->konfirmasi_pembukaan_at);

            // Admin catat & verifikasi pembayaran tunai (atau QRIS) -> masuk Waiting List resmi pra-pembukaan!
            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $p->id), [
                'jenis_pembayaran' => 'DP',
                'konfirmasi_tunai_diterima' => '1',
            ])->assertSessionHas('success');

            $wl = WaitingList::where('pendaftaran_id', $p->id)->firstOrFail();
            $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wl->waiting_list_type);
            $this->assertSame('Menunggu', $wl->status);
            $this->assertNull($wl->kelas_id); // Kelas belum resmi disahkan Owner
            $this->assertSame(1, WaitingList::where('pendaftaran_id', $p->id)->count());

            // Saat baru 4 DP terverifikasi, pengesahan kelas masih WAJIB ditolak!
            if ($i === 3) {
                $eval4 = app(AturanPembukaanService::class)->evaluateGroupEligibility($this->lvlElem1->id, $this->jdwAwal->id);
                $this->assertFalse($eval4['is_layak']);
                $this->assertSame(4, $eval4['jumlah_dp_terverifikasi']);
            }
        }

        // TAHAP B: Setelah 5 siswa DP terverifikasi Admin -> Owner RESMIKAN pembukaan kelas!
        $eval5 = app(AturanPembukaanService::class)->evaluateGroupEligibility($this->lvlElem1->id, $this->jdwAwal->id);
        $this->assertTrue($eval5['is_layak']);
        $this->assertSame(5, $eval5['jumlah_dp_terverifikasi']);

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'nama_guru' => 'Miss Diana',
        ])->assertSessionHas('success');

        $openedClass = Kelas::where('level_id', $this->lvlElem1->id)
            ->where('jadwal_id', $this->jdwAwal->id)
            ->firstOrFail();
        $this->assertSame(PeriodePembukaanKelas::STATUS_RESMI_DIBUKA, $periode->fresh()->status);
        $this->assertSame($openedClass->id, (int) $periode->fresh()->kelas_id);

        // Seluruh 5 siswa DP terverifikasi terhubung ke kelas baru dalam status Menunggu (BELUM ditempatkan!), tanpa duplikasi
        for ($i = 0; $i < 5; $i++) {
            $wl = WaitingList::where('pendaftaran_id', $students[$i][2]->id)->firstOrFail();
            $this->assertSame($openedClass->id, (int) $wl->kelas_id);
            $this->assertSame('Menunggu', $wl->status);
            $this->assertSame(1, WaitingList::where('pendaftaran_id', $students[$i][2]->id)->count());
        }
        // Siswa #6 (tidak berminat) TIDAK masuk ke kelas baru maupun SAW!
        $this->assertNull(WaitingList::where('pendaftaran_id', $p6->id)->value('kelas_id'));

        // Admin jalankan 1 standar SAW -> terpisah jalur Siswa Baru (4) vs Pernah Kursus (1)
        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $openedClass->id,
        ])->assertSessionHas('success');

        $this->assertSame(1, (int) WaitingList::where('pendaftaran_id', $students[0][2]->id)->value('ranking'));
        $this->assertSame(1, (int) WaitingList::where('pendaftaran_id', $students[4][2]->id)->value('ranking')); // Jalur Pernah Kursus terpisah!
        $this->assertNull(WaitingList::where('pendaftaran_id', $p6->id)->value('ranking'));
    }

    public function test_48h_expiration_protects_pre_deadline_uploads_and_supports_owner_extension(): void
    {
        [$uA, , $pA] = $this->createOptionBStudent('exp_no_conf', 'Siswa Tanpa Konfirmasi', 'Belum pernah', 5);
        [$uB, , $pB] = $this->createOptionBStudent('exp_no_pay', 'Siswa Belum Bayar DP', 'Belum pernah', 4);
        [$uC, , $pC] = $this->createOptionBStudent('exp_uploaded', 'Siswa Unggah Sebelum Batas', 'Belum pernah', 3);

        // Owner buka periode 48 jam
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHas('success');

        $periode = PeriodePembukaanKelas::latest('id')->firstOrFail();

        // Siswa B & C mengonfirmasi berminat; Siswa A tidak merespons
        $this->actingAs($uB)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), ['konfirmasi' => 'bersedia'])->assertRedirect(route('siswa.pembayaran'));
        $this->actingAs($uC)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), ['konfirmasi' => 'bersedia'])->assertRedirect(route('siswa.pembayaran'));

        // Siswa C mengunggah bukti bayar SEBELUM batas 48 jam
        $this->actingAs($uC)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('before-deadline.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        // Simulasikan waktu melewati 48 jam
        $periode->update(['batas_akhir_at' => now()->subMinutes(10)]);
        Pendaftaran::where('periode_pembukaan_id', $periode->id)->update(['batas_waktu_dp_at' => now()->subMinutes(10)]);

        app(AturanPembukaanService::class)->syncExpiredConfirmationPeriods($this->lvlElem1->id, $this->jdwAwal->id);

        // Siswa A -> kedaluwarsa_konfirmasi; Siswa B -> kedaluwarsa_dp; Siswa C -> TETAP AMAN untuk diverifikasi Admin!
        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pA->fresh()->status_alur);
        $this->assertSame('kedaluwarsa_konfirmasi', $pA->fresh()->konfirmasi_pembukaan_status);

        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pB->fresh()->status_alur);
        $this->assertSame('kedaluwarsa_dp', $pB->fresh()->konfirmasi_pembukaan_status);

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP, $pC->fresh()->status_alur);

        // Admin tetap berhasil memverifikasi bukti Siswa C meskipun pemeriksaan selesai setelah jam batas!
        $txC = PembayaranTransaksi::where('pendaftaran_id', $pC->id)->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pC->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $txC->id,
        ])->assertSessionHas('success');
        $this->assertSame('Terverifikasi', $pC->fresh()->status_pembayaran);

        // Owner memperpanjang periode +48 jam -> Siswa A & B aktif kembali untuk konfirmasi / bayar DP!
        $this->actingAs($this->owner)->post(route('owner.kelas.perpanjang-periode', $periode->id), [
            'reopen_expired' => '1',
        ])->assertSessionHas('success');

        $periode->refresh();
        $this->assertSame(PeriodePembukaanKelas::STATUS_DIPERPANJANG, $periode->status);
        $this->assertSame(1, (int) $periode->jumlah_perpanjangan);
        $this->assertTrue($periode->isActiveWindow());

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN, $pA->fresh()->status_alur);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pB->fresh()->status_alur);
    }

    public function test_more_than_13_verified_dp_candidates_are_allowed_to_open_class_while_capacity_remains_13(): void
    {
        $students = [];
        for ($i = 1; $i <= 15; $i++) {
            $students[] = $this->createOptionBStudent('over13_' . $i, 'Kandidat ' . $i, $i <= 10 ? 'Belum pernah' : 'Pernah', 20 - $i);
        }

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHas('success');

        foreach ($students as [$u, , $p]) {
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), ['konfirmasi' => 'bersedia']);
            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $p->id), [
                'jenis_pembayaran' => 'DP',
                'konfirmasi_tunai_diterima' => '1',
            ])->assertSessionHas('success');
        }

        // 15 kandidat DP terverifikasi (> 13) TETAP LAYAK membuka kelas!
        $eval15 = app(AturanPembukaanService::class)->evaluateGroupEligibility($this->lvlElem1->id, $this->jdwAwal->id);
        $this->assertTrue($eval15['is_layak']);
        $this->assertSame(15, $eval15['jumlah_dp_terverifikasi']);

        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'nama_guru' => 'Miss Clara',
        ])->assertSessionHas('success');

        $kelas = Kelas::where('level_id', $this->lvlElem1->id)->where('jadwal_id', $this->jdwAwal->id)->firstOrFail();
        $this->assertSame(13, (int) $kelas->kuota); // Kapasitas kelas tetap maksimal 13!
        $this->assertSame(15, WaitingList::where('kelas_id', $kelas->id)->where('status', 'Menunggu')->count());
    }
}
