<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PenawaranJadwalSiswaPernahKursusTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlConv1;
    private Level $lvlInter1;
    private Jadwal $jdwAwal;
    private Jadwal $jdwAltAktif;
    private Jadwal $jdwAltDuaBulan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC Penempatan',
            'username' => 'owner_pk_flow',
            'email' => 'owner.pk@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC Verifikator',
            'username' => 'admin_pk_flow',
            'email' => 'admin.pk@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);
        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);

        $this->jdwAwal = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu 19.00â€“20.30',
        ]);
        $this->jdwAltAktif = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00â€“16.30',
        ]);
        $this->jdwAltDuaBulan = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '17:00:00',
            'jam_selesai' => '18:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 17.00â€“18.30',
        ]);

        DB::table('kriteria_saws')->insert([
            ['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C3', 'nama_kriteria' => 'Ketersediaan Guru', 'jenis' => 'Benefit', 'bobot' => 0.25, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function createPriorStudent(string $code, string $nama, ?Jadwal $prefJadwal = null, int $daysAgo = 3): array
    {
        $pref = $prefJadwal ?? $this->jdwAwal;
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
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now()->subDays($daysAgo)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'level_id' => null,
            'jadwal_id' => $pref->id,
            'tgl_daftar' => now()->subDays($daysAgo),
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        return [$user, $siswa, $p];
    }

    private function fakeProof(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/hero-1.jpg')));
    }

    /**
     * Skenario 1, 2, 3, 4, 5, 6:
     * - Belum tes -> Menunggu Penilaian
     * - Sudah tes tapi Owner belum tentukan kelas -> Menunggu Penilaian
     * - Owner tentukan kelas (bahkan saat 0 jadwal alternatif aktif atau jadwal >= 2 bulan!) ->
     *   TIDAK BOLEH otomatis Menunggu Pembukaan Kelas; WAJIB tampil Opsi A/B/C menunggu keputusan siswa!
     * - Opsi A (jadwal aktif < 2 bln & < 13), Opsi B (Daftar Minat), Opsi C (batal + riwayat tes tetap utuh).
     */
    public function test_scenarios_1_to_6_prior_course_never_auto_enters_option_b_and_supports_a_b_c(): void
    {
        // Kelas berusia >= 2 bulan TIDAK BOLEH ditawarkan sebagai alternatif!
        Kelas::create([
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAltDuaBulan->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Lama',
            'kuota' => 13,
            'jumlah_siswa' => 6,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Skenario 1: Siswa pernah kursus belum mengikuti tes penempatan
        [$u1, $s1, $p1] = $this->createPriorStudent('pk_s1', 'Nabila Belum Tes');
        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Menunggu Penilaian')
            ->assertDontSee('Kamu masuk Daftar Minat');

        // Skenario 2: Siswa sudah ada skor tes, tetapi Owner belum menentukan kategori & level
        TesPenempatan::create([
            'pendaftaran_id' => $p1->id,
            'siswa_id' => $s1->id,
            'total_nilai' => 84,
            'status_hasil' => TesPenempatan::STATUS_BELUM_DINILAI,
        ]);
        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Menunggu Penilaian')
            ->assertDontSee('Kamu masuk Daftar Minat');

        // Skenario 3: Owner menentukan Conversation Level 1 (0 kelas aktif valid karena kelas yg ada sudah >= 2 bln!)
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p1->id), [
            'jenis_kelas' => 'Conversation',
            'nama_level' => 'Level 1',
            'total_nilai' => 84,
            'catatan_owner' => 'Speaking lancar, masuk Conversation Level 1.',
        ])->assertRedirect(route('owner.tes-penempatan'))->assertSessionHas('success');

        $p1->refresh();
        // WAJIB: status menjadi Menunggu Penawaran Jadwal terlebih dahulu sebelum Owner kirim penawaran!
        // BUKAN Menunggu Keputusan Siswa maupun Menunggu Pembukaan Kelas sebelum penawaran dikirim!
        $this->assertSame('Menunggu Penawaran Jadwal', $p1->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER, $p1->status_alur);
        $this->assertSame($this->lvlConv1->id, (int) $p1->level_id);
        $this->assertSame($this->jdwAwal->id, (int) $p1->jadwal_id);
        $this->assertNull(WaitingList::where('pendaftaran_id', $p1->id)->first());

        // Sebelum Owner mengirim penawaran, Siswa melihat status Menunggu Penawaran Jadwal (tanpa Opsi A/B/C premature)
        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Menunggu Penawaran Jadwal')
            ->assertDontSee('Tetap Tunggu Jadwal Pilihan Saya');

        // Karena tidak ada jadwal alternatif aktif, Owner mengirim pemberitahuan Opsi B / Opsi C
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p1->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');

        $p1->refresh();
        $this->assertSame('Menunggu Konfirmasi Siswa', $p1->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $p1->status_alur);

        // Halaman Penawaran Jadwal menampilkan pilihan Opsi B & C (kelas >= 2 bulan TIDAK ditawarkan!)
        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Jadwal pilihan awal belum tersedia')
            ->assertDontSee('Terima Jadwal dan Konfirmasi Keikutsertaan')
            ->assertSee('Tetap Tunggu Jadwal Pilihan Saya')
            ->assertSee('Batalkan Pendaftaran')
            ->assertDontSee('Kamu masuk Daftar Minat')
            ->assertDontSee('17.00â€“18.30');

        // Dashboard siswa menampilkan Perlu Tindakan (BUKAN Menunggu Pembukaan Kelas)
        $this->actingAs($u1)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Perlu Tindakan')
            ->assertSee('Lihat Penawaran Jadwal')
            ->assertDontSee('Kelas pilihanmu belum dibuka');

        // Skenario 5: Siswa #1 secara sadar memilih Opsi B -> BARU masuk Daftar Minat (menunggu_pembukaan_kelas)
        $this->actingAs($u1)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');

        $p1->refresh();
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $p1->status_alur);
        $this->assertSame($this->jdwAwal->id, (int) $p1->jadwal_id);
        $wl1 = WaitingList::where('pendaftaran_id', $p1->id)->firstOrFail();
        $this->assertSame(WaitingList::TYPE_PEMBUKAAN_KELAS, $wl1->waiting_list_type);
        $this->assertNull($wl1->skor_saw);

        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Kamu masuk Daftar Minat');

        // Skenario 4: Kelas alternatif aktif (< 13 & < 2 bln) tersedia untuk Intermediate Level 1 -> Siswa memilih Opsi A
        $kelasAltAktif = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwAltAktif->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$uA, , $pA] = $this->createPriorStudent('pk_opsi_a', 'Rafi Pilih Opsi A');
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pA->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 68,
        ])->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pA->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAltAktif->id,
        ])->assertSessionHas('success');

        $this->actingAs($uA)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Opsi A')
            ->assertSee('15:00')
            ->assertSee('Opsi B')
            ->assertSee('Opsi C')
            ->assertDontSee('Kamu masuk Daftar Minat');

        $this->actingAs($uA)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasAltAktif->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pA->fresh()->status_alur);
        $this->assertSame($kelasAltAktif->id, (int) $pA->fresh()->kelas_id);

        // Skenario 6: Siswa memilih Opsi C (Batalkan Pendaftaran) -> riwayat pendaftaran & tes tetap utuh
        [$uC, , $pC] = $this->createPriorStudent('pk_opsi_c', 'Salsa Pilih Opsi C');
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pC->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 65,
        ])->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pC->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');

        $this->actingAs($uC)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
            'alasan_pembatalan' => 'Bentrok jadwal kuliah semester ini.',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');

        $pC->refresh();
        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $pC->status_alur);
        $this->assertNotNull(TesPenempatan::where('pendaftaran_id', $pC->id)->first());
        $this->assertEquals(65.0, (float) TesPenempatan::where('pendaftaran_id', $pC->id)->value('total_nilai'));
        $this->assertSame($this->lvlInter1->id, (int) $pC->level_id);
    }

    /**
     * Skenario 7, 8, 9, 10, 11, 12, 13, 14:
     * - 7 siswa Pernah Kursus memilih Opsi B -> Owner buka periode konfirmasi 48 jam
     * - 5 siswa konfirmasi & bayar DP -> Admin verifikasi final -> masuk Waiting List jalur Pernah Kursus
     * - 1 siswa tidak mengonfirmasi sampai 48 jam berakhir -> kedaluwarsa_konfirmasi (tidak masuk SAW)
     * - 1 siswa konfirmasi tapi tidak membayar sampai 48 jam berakhir -> kedaluwarsa_dp (tidak masuk SAW)
     * - Owner resmi membuka kelas (>= 5 DP terverifikasi) -> 2 siswa Baru juga bergabung dengan DP terverifikasi ->
     *   SAW 40%/35%/25% berjalan terpisah antara jalur Siswa Baru & jalur Pernah Kursus (tidak tercampur!).
     */
    public function test_scenarios_7_to_14_option_b_48h_period_expiration_verification_and_separated_saw_tracks(): void
    {
        $priorStudents = [];
        for ($i = 1; $i <= 7; $i++) {
            [$u, $s, $p] = $this->createPriorStudent('pk_full_' . $i, 'Pernah Kursus ' . $i, $this->jdwAwal, 15 - $i);
            $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p->id), [
                'jenis_kelas' => 'Conversation',
                'nama_level' => 'Level 1',
                'total_nilai' => 80 + $i,
            ])->assertSessionHas('success');

            $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
                'mode' => 'kirim_tidak_tersedia',
            ])->assertSessionHas('success');

            // Setiap siswa secara sadar memilih Opsi B
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.pilih'), [
                'aksi_jadwal' => 'tunggu_kelas',
            ])->assertRedirect(route('siswa.penawaran-jadwal'));

            $priorStudents[] = [$u, $s, $p->fresh()];
        }

        // Owner membuka periode konfirmasi & pembayaran 48 jam
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHas('success');

        $periode = PeriodePembukaanKelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdwAwal->id)
            ->latest('id')
            ->firstOrFail();

        // Skenario 9 & 12 & 13: 5 siswa konfirmasi + bayar DP + Admin verifikasi -> masuk WL jalur Pernah Kursus
        for ($i = 0; $i < 5; $i++) {
            [$u, , $p] = $priorStudents[$i];
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'));

            $this->actingAs($u)->post(route('siswa.pembayaran.submit'), [
                'jenis_pembayaran' => 'DP',
                'metode_pembayaran' => 'Tunai',
                'bukti_pembayaran' => $this->fakeProof('dp-pk-' . $i . '.jpg'),
            ])->assertRedirect(route('siswa.pembayaran'));

            $tx = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
                'keputusan' => 'valid',
                'transaksi_id' => $tx->id,
            ])->assertSessionHas('success');

            $wl = WaitingList::where('pendaftaran_id', $p->id)->firstOrFail();
            $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wl->waiting_list_type);
            $this->assertSame('Menunggu', $wl->status);
        }

        // Skenario 10: Siswa #6 tidak merespons konfirmasi; Skenario 11: Siswa #7 konfirmasi tapi tidak bayar DP
        $this->actingAs($priorStudents[6][0])->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
            'konfirmasi' => 'bersedia',
        ])->assertRedirect(route('siswa.pembayaran'));

        // Batas 48 jam berakhir
        $periode->update(['batas_akhir_at' => now()->subMinutes(5)]);
        Pendaftaran::where('periode_pembukaan_id', $periode->id)->update(['batas_waktu_dp_at' => now()->subMinutes(5)]);

        app(AturanPembukaanService::class)->syncExpiredConfirmationPeriods($this->lvlConv1->id, $this->jdwAwal->id);

        $pNoConfirm = $priorStudents[5][2]->fresh();
        $pNoPay = $priorStudents[6][2]->fresh();

        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pNoConfirm->status_alur);
        $this->assertSame('kedaluwarsa_konfirmasi', $pNoConfirm->konfirmasi_pembukaan_status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pNoPay->status_alur);
        $this->assertSame('kedaluwarsa_dp', $pNoPay->konfirmasi_pembukaan_status);

        // Skenario 7: Owner meresmikan pembukaan kelas (>= 5 DP terverifikasi!)
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'nama_guru' => 'Miss Diana',
        ])->assertSessionHas('success');

        $openedClass = Kelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdwAwal->id)
            ->firstOrFail();

        // Tambahkan 2 Siswa Baru DP terverifikasi pada kelompok kelas sama untuk menguji Skenario 14 (SAW terpisah!)
        $baruWls = [];
        for ($b = 1; $b <= 2; $b++) {
            $uB = User::create([
                'name' => 'Siswa Baru ' . $b,
                'username' => 'sb_conv_' . $b,
                'email' => 'sb_conv_' . $b . '@iec.test',
                'status' => 'aktif',
                'password' => Hash::make('Siswa@123'),
            ]);
            $uB->assignRole('Siswa');
            $sB = Siswa::create([
                'user_id' => $uB->id,
                'nama' => 'Siswa Baru ' . $b,
                'no_whatsapp' => '08120000110' . $b,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->subDays(12 - $b)->toDateString(),
                'status' => 'Menunggu',
            ]);
            $pB = Pendaftaran::create([
                'siswa_id' => $sB->id,
                'jenjang_pendidikan' => 'SMA',
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $this->lvlConv1->id,
                'jadwal_id' => $this->jdwAwal->id,
                'kelas_id' => $openedClass->id,
                'penempatan_oleh_owner' => true,
                'status_pembayaran' => 'Belum Bayar',
                'tgl_daftar' => now()->subDays(12 - $b),
                'status' => 'Menunggu Pembayaran DP',
                'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
            ]);
            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $pB->id), [
                'jenis_pembayaran' => 'DP',
                'konfirmasi_tunai_diterima' => '1',
            ])->assertSessionHas('success');
            $baruWls[] = WaitingList::where('pendaftaran_id', $pB->id)->firstOrFail();
        }

        // Jalankan SAW 40%/35%/25% -> jalur Siswa Baru (2) & jalur Pernah Kursus (5) TERPISAH, siswa kedaluwarsa TIDAK masuk!
        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $openedClass->id,
        ])->assertSessionHas('success');

        $wlService = app(WaitingListService::class);
        $comparison = $wlService->getSawComparisonForKelas($openedClass->id);

        $this->assertCount(2, $comparison['tracks'][WaitingListService::JALUR_SISWA_BARU]);
        $this->assertCount(5, $comparison['tracks'][WaitingListService::JALUR_PERNAH_KURSUS]);

        // Peringkat #1 masing-masing jalur terpisah (tidak saling mencampuri urutan jalur lain)
        $this->assertSame(1, (int) $baruWls[0]->fresh()->ranking);
        $this->assertSame(1, (int) WaitingList::where('pendaftaran_id', $priorStudents[0][2]->id)->value('ranking'));
        $this->assertNull(WaitingList::where('pendaftaran_id', $pNoConfirm->id)->value('ranking'));
        $this->assertNull(WaitingList::where('pendaftaran_id', $pNoPay->id)->value('ranking'));

        // Tab Admin Waiting List memisahkan Siswa Baru & Pernah Kursus dengan benar
        $this->actingAs($this->admin)->get(route('admin.waiting-list', ['tab' => 'pernah_kursus']))
            ->assertOk()
            ->assertSee('Pernah Kursus 1')
            ->assertDontSee('Siswa Baru 1')
            ->assertDontSee('Pernah Kursus 6')
            ->assertDontSee('Pernah Kursus 7');
    }

    public function test_legacy_record_with_premature_menunggu_pembukaan_kelas_and_unchosen_test_heals_to_options_screen(): void
    {
        // Simulasikan data lama di DB yang terlanjur punya status = 'Menunggu Pembukaan Kelas' padahal siswa belum memilih!
        [$uLegacy, $sLegacy, $pLegacy] = $this->createPriorStudent('pk_legacy_bug', 'Siswa Terlanjur Opsi B');
        $pLegacy->update([
            'level_id' => $this->lvlConv1->id,
            'status' => 'Menunggu Pembukaan Kelas',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
        ]);
        TesPenempatan::create([
            'pendaftaran_id' => $pLegacy->id,
            'siswa_id' => $sLegacy->id,
            'owner_id' => $this->owner->id,
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'jadwal_awal_id' => $this->jdwAwal->id,
            'total_nilai' => 85,
            'status_hasil' => TesPenempatan::STATUS_SUDAH_DINILAI,
            'keputusan_siswa' => TesPenempatan::KEPUTUSAN_MENUNGGU,
            'keputusan_siswa_at' => null,
            'dinilai_at' => now(),
        ]);
        WaitingList::create([
            'pendaftaran_id' => $pLegacy->id,
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'kelas_id' => null,
            'waiting_list_type' => WaitingList::TYPE_PEMBUKAAN_KELAS,
            'tgl_masuk' => now(),
            'lama_menunggu' => 1,
            'status' => 'Menunggu Pembukaan Kelas',
        ]);

        // Siswa WAJIB melihat pilihan jadwal (Opsi B / C), BUKAN langsung "Kamu masuk Daftar Minat"!
        $this->actingAs($uLegacy)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Jadwal pilihan awal belum tersedia')
            ->assertDontSee('Terima Jadwal dan Konfirmasi Keikutsertaan')
            ->assertSee('Tetap Tunggu Jadwal Pilihan Saya')
            ->assertSee('Batalkan Pendaftaran')
            ->assertDontSee('Kamu masuk Daftar Minat');
    }
}
