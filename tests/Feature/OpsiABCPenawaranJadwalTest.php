<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\QrisSetting;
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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OpsiABCPenawaranJadwalTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlInter1;
    private Level $lvlConv1;
    private Jadwal $jdwAwal;
    private Jadwal $jdwAltOwner;
    private Kelas $kelasAltOwner;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['fnt-opsiabc-fake']], 200),
        ]);

        Storage::fake('local');
        Storage::fake('public');

        Storage::disk('public')->put(QrisSetting::DEFAULT_IMAGE_PATH, 'fake-qris-image');
        QrisSetting::create([
            'image_path' => QrisSetting::DEFAULT_IMAGE_PATH,
            'is_active' => true,
        ]);

        DB::table('kriteria_saws')->insert([
            ['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35, 'created_at' => now(), 'updated_at' => now()],
            ['kode' => 'C3', 'nama_kriteria' => 'Kesesuaian Kategori & Level', 'jenis' => 'Benefit', 'bobot' => 0.25, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_abc',
            'email' => 'owner_abc@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_abc',
            'email' => 'admin_abc@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);
        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);

        $this->jdwAwal = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu (19.00â€“20.30 WITA)',
        ]);

        $this->jdwAltOwner = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat (15.00â€“16.30 WITA)',
        ]);

        // Kelas aktif alternatif valid (< 13 siswa & berjalan < 2 bulan)
        $this->kelasAltOwner = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwAltOwner->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 6,
            'periode_mulai' => now()->subDays(12)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function createPriorStudentWithOwnerPlacement(
        string $username,
        string $nama,
        Level $level,
        int $daysAgo = 5
    ): array {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => '0812777' . random_int(10000, 99999),
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => $user->no_whatsapp,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah kursus',
            'tgl_daftar' => now()->subDays($daysAgo)->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah kursus',
            'level_id' => null,
            'jadwal_id' => $this->jdwAwal->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now()->subDays($daysAgo),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        // Owner menetapkan kategori & level berdasarkan hasil tes penempatan
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pendaftaran->id), [
            'jenis_kelas' => $level->jenis_kelas,
            'nama_level' => $level->nama_level,
            'total_nilai' => 78,
            'catatan_owner' => 'Penempatan resmi hasil tes.',
        ])->assertSessionHas('success');

        return [$user, $siswa, $pendaftaran->fresh()];
    }

    private function fakeProof(string $name = 'bukti-dp.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 120, 'image/jpeg');
    }

    /**
     * Skenario 1 & 7:
     * - Owner menawarkan jadwal alternatif aktif -> jadwal awal siswa TIDAK tertimpa sebelum siswa setuju.
     * - Halaman Penawaran Jadwal menampilkan badge "Ditawarkan Owner" dan 3 tombol resmi Opsi A/B/C.
     * - Siswa menekan Opsi A ("Terima Jadwal dan Konfirmasi Keikutsertaan") -> menyimpan jadwal awal & alternatif terpisah,
     *   level Owner tidak berubah, status menjadi menunggu_dp -> Siswa bayar DP -> Admin verifikasi manual -> masuk WL jalur Pernah Kursus & SAW.
     */
    public function test_scenario_1_and_7_student_accepts_owner_alternative_option_a_then_pays_dp_and_admin_verifies(): void
    {
        [$user, , $pendaftaran] = $this->createPriorStudentWithOwnerPlacement('opsi_a_user', 'Nadia Opsi A', $this->lvlInter1);

        // Owner mengirim penawaran jadwal alternatif aktif
        $this->actingAs($this->owner)->post('/owner/penawaran/' . $pendaftaran->id, [
            'kelas_id' => $this->kelasAltOwner->id,
        ])->assertRedirect('/owner/dashboard');

        $pendaftaran->refresh();
        $offer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->latest('id')->firstOrFail();

        // Sebelum siswa menyetujui: jadwal awal TIDAK diubah otomatis, status belum menunggu_dp
        $this->assertSame($this->jdwAwal->id, (int) $pendaftaran->jadwal_id);
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $offer->status_penawaran);
        $this->assertNotSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pendaftaran->status_alur);

        // Halaman Penawaran Jadwal siswa menampilkan label resmi Opsi A, B, C & penandaan penawaran Owner
        $this->actingAs($user)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Ditawarkan Owner')
            ->assertSee('Intermediate Level 1')
            ->assertSee('Senin / Rabu / Jumat')
            ->assertSee('15:00')
            ->assertSee('Terima Jadwal dan Konfirmasi Keikutsertaan')
            ->assertSee('Tetap Tunggu Jadwal Pilihan Saya')
            ->assertSee('Batalkan Pendaftaran');

        // Siswa menerima jadwal alternatif (Opsi A)
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $this->kelasAltOwner->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $pendaftaran->refresh();
        $offer->refresh();
        $tes = TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();

        // Verifikasi persetujuan Opsi A: jadwal awal & alternatif tersimpan sebagai riwayat terpisah, level Owner tetap utuh
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pendaftaran->status_alur);
        $this->assertSame($this->lvlInter1->id, (int) $pendaftaran->level_id);
        $this->assertSame($this->kelasAltOwner->id, (int) $pendaftaran->kelas_id);
        $this->assertSame($this->jdwAltOwner->id, (int) $pendaftaran->jadwal_id);
        $this->assertSame($this->jdwAwal->id, (int) $tes->jadwal_awal_id);
        $this->assertSame($this->jdwAltOwner->id, (int) $tes->jadwal_akhir_id);
        $this->assertSame(TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF, $tes->keputusan_siswa);
        $this->assertSame(PenawaranJadwal::STATUS_DITERIMA, $offer->status_penawaran);
        $this->assertSame(1, PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->count());

        // Halaman Penawaran Jadwal menampilkan riwayat jadwal awal & jadwal alternatif disetujui secara terpisah
        $this->actingAs($user)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Jadwal Pilihan Awal')
            ->assertSee('Jadwal Alternatif Disetujui');

        // Skenario 7: Siswa bayar DP -> Admin verifikasi manual -> masuk Waiting List jalur Pernah Kursus & perhitungan SAW
        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('dp-opsi-a.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pendaftaran->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $tx->id,
        ])->assertSessionHas('success');

        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wl->waiting_list_type);
        $this->assertSame('Menunggu', $wl->status);

        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $this->kelasAltOwner->id,
        ])->assertSessionHas('success');

        $this->assertSame(1, (int) $wl->fresh()->ranking);
        $this->assertNotNull($wl->fresh()->skor_saw);
    }

    /**
     * Skenario 2:
     * Siswa menolak jadwal alternatif yang ditawarkan Owner dan memilih Opsi B ("Tetap Tunggu Jadwal Pilihan Saya").
     * - Penawaran Owner dicatat sebagai Tidak Sesuai (riwayat penawaran tetap tersimpan, tidak dihapus).
     * - Jadwal awal siswa tetap dipertahankan, pendaftaran TIDAK dibatalkan, level Owner tidak berubah.
     * - Status menjadi menunggu_pembukaan_kelas, masuk Daftar Minat, belum bayar DP, tidak masuk Waiting List SAW.
     */
    public function test_scenario_2_student_rejects_alternative_and_chooses_option_b_preserving_initial_schedule(): void
    {
        [$user, , $pendaftaran] = $this->createPriorStudentWithOwnerPlacement('opsi_b_user', 'Budi Opsi B', $this->lvlInter1);

        // Owner menawarkan kelas alternatif
        $this->actingAs($this->owner)->post('/owner/penawaran/' . $pendaftaran->id, [
            'kelas_id' => $this->kelasAltOwner->id,
        ])->assertRedirect('/owner/dashboard');

        $offer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->latest('id')->firstOrFail();

        // Siswa menolak jadwal alternatif & menekan Opsi B ("Tetap Tunggu Jadwal Pilihan Saya")
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');

        $pendaftaran->refresh();
        $offer->refresh();
        $tes = TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();

        // Pendaftaran tidak dibatalkan, jadwal awal & level Owner utuh, masuk Daftar Minat (bukan SAW)
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $pendaftaran->status_alur);
        $this->assertSame($this->jdwAwal->id, (int) $pendaftaran->jadwal_id);
        $this->assertSame($this->lvlInter1->id, (int) $pendaftaran->level_id);
        $this->assertNull($pendaftaran->kelas_id);
        $this->assertSame($this->jdwAwal->id, (int) $tes->jadwal_awal_id);
        $this->assertSame(TesPenempatan::KEPUTUSAN_TUNGGU_AWAL, $tes->keputusan_siswa);

        // Riwayat penawaran Owner tercatat sebagai ditolak (Tidak Sesuai), tidak hilang
        $this->assertSame(PenawaranJadwal::STATUS_TIDAK_SESUAI, $offer->status_penawaran);
        $this->assertNotNull($offer->responded_at);

        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame(WaitingList::TYPE_PEMBUKAAN_KELAS, $wl->waiting_list_type);
        $this->assertSame('Menunggu Pembukaan Kelas', $wl->status);
        $this->assertNull($wl->skor_saw);
        $this->assertNull($wl->ranking);
    }

    /**
     * Skenario 3 (plus uji Opsi A tidak tampil saat tidak ada kelas alternatif aktif):
     * - Pada level tanpa kelas alternatif aktif, Opsi A TIDAK ditampilkan; hanya Opsi B & Opsi C yang tampil.
     * - Siswa memilih Opsi C ("Batalkan Pendaftaran") -> status dibatalkan_siswa, riwayat pendaftaran, penempatan Owner, dan penawaran tetap tersimpan.
     */
    public function test_scenario_3_student_cancels_via_option_c_and_option_a_hidden_when_no_alternatives(): void
    {
        // Conversation Level 1 tidak punya kelas alternatif aktif -> Owner kirim pemberitahuan (Opsi B / C), Opsi A wajib disembunyikan
        [$userNoAlt, , $pNoAlt] = $this->createPriorStudentWithOwnerPlacement('no_alt_user', 'Citra Tanpa Alternatif', $this->lvlConv1);
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pNoAlt->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');

        $this->actingAs($userNoAlt)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertDontSee('Terima Jadwal dan Konfirmasi Keikutsertaan')
            ->assertSee('Tetap Tunggu Jadwal Pilihan Saya')
            ->assertSee('Batalkan Pendaftaran');

        // Siswa dengan penawaran alternatif Owner memilih Opsi C ("Batalkan Pendaftaran")
        [$userC, , $pendaftaranC] = $this->createPriorStudentWithOwnerPlacement('opsi_c_user', 'Dina Opsi C', $this->lvlInter1);

        $this->actingAs($this->owner)->post('/owner/penawaran/' . $pendaftaranC->id, [
            'kelas_id' => $this->kelasAltOwner->id,
        ])->assertRedirect('/owner/dashboard');

        $offerC = PenawaranJadwal::where('pendaftaran_id', $pendaftaranC->id)->latest('id')->firstOrFail();

        $this->actingAs($userC)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
            'alasan_pembatalan' => 'Pindah jadwal sekolah.',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');

        $pendaftaranC->refresh();
        $offerC->refresh();
        $tesC = TesPenempatan::where('pendaftaran_id', $pendaftaranC->id)->firstOrFail();

        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $pendaftaranC->status_alur);
        $this->assertSame($this->lvlInter1->id, (int) $pendaftaranC->level_id);
        $this->assertSame($this->jdwAwal->id, (int) $tesC->jadwal_awal_id);
        $this->assertSame(TesPenempatan::KEPUTUSAN_DIBATALKAN, $tesC->keputusan_siswa);
        $this->assertSame(PenawaranJadwal::STATUS_DIBATALKAN, $offerC->status_penawaran);
        $this->assertNotNull($offerC->closed_at);
    }

    /**
     * Skenario 4, 5, 6, dan 7 (Alur lengkap Opsi B):
     * - 6 siswa memilih Opsi B untuk Conversation Level 1 sesuai jadwal awal.
     * - Owner membuka periode konfirmasi & pembayaran 48 jam (Skenario 4).
     * - 5 siswa melakukan konfirmasi ulang dalam 48 jam (Skenario 5), membayar DP, & diverifikasi Admin (Skenario 7).
     * - 1 siswa tidak melakukan konfirmasi sampai 48 jam berakhir -> kedaluwarsa_konfirmasi, tidak masuk SAW (Skenario 6).
     * - Owner resmi membuka kelas (>= 5 DP terverifikasi) dan SAW berjalan hanya untuk 5 siswa terverifikasi.
     */
    public function test_scenarios_4_5_6_7_option_b_opening_48h_reconfirmation_expiration_and_dp_verification(): void
    {
        $students = [];
        for ($i = 1; $i <= 6; $i++) {
            [$u, $s, $p] = $this->createPriorStudentWithOwnerPlacement('optb_flow_' . $i, 'Siswa OpsiB ' . $i, $this->lvlConv1, 10 - $i);
            $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
                'mode' => 'kirim_tidak_tersedia',
            ])->assertSessionHas('success');
            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.pilih'), [
                'aksi_jadwal' => 'tunggu_kelas',
            ])->assertRedirect(route('siswa.penawaran-jadwal'));
            $students[] = [$u, $s, $p->fresh()];
        }

        // Skenario 4: Owner membuka periode konfirmasi & pembayaran 48 jam sesuai preferensi awal siswa
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHas('success');

        $periode = PeriodePembukaanKelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdwAwal->id)
            ->latest('id')
            ->firstOrFail();

        // Skenario 5 & 7: 5 siswa konfirmasi ulang dalam periode 48 jam, bayar DP, diverifikasi manual oleh Admin
        for ($i = 0; $i < 5; $i++) {
            [$u, , $p] = $students[$i];
            $this->actingAs($u)->get(route('siswa.penawaran-jadwal'))
                ->assertOk()
                ->assertSee('Periode Konfirmasi 48 Jam Dibuka')
                ->assertSee('Ya, Saya Masih Berminat (Lanjut Bayar DP)');

            $this->actingAs($u)->post(route('siswa.penawaran-jadwal.konfirmasi-pembukaan'), [
                'konfirmasi' => 'bersedia',
            ])->assertRedirect(route('siswa.pembayaran'));

            $this->assertNotNull($p->fresh()->konfirmasi_pembukaan_at);
            $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p->fresh()->status_alur);

            $this->actingAs($u)->post(route('siswa.pembayaran.submit'), [
                'jenis_pembayaran' => 'DP',
                'metode_pembayaran' => 'QRIS',
                'bukti_pembayaran' => $this->fakeProof('dp-optb-' . $i . '.jpg'),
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

        // Skenario 6: Siswa #6 tidak melakukan konfirmasi sampai batas waktu 48 jam berakhir
        $periode->update(['batas_akhir_at' => now()->subMinutes(10)]);
        Pendaftaran::where('periode_pembukaan_id', $periode->id)->update(['batas_waktu_dp_at' => now()->subMinutes(10)]);

        app(AturanPembukaanService::class)->syncExpiredConfirmationPeriods($this->lvlConv1->id, $this->jdwAwal->id);

        $pExpired = $students[5][2]->fresh();
        $this->assertSame(Pendaftaran::STATUS_ALUR_KEDALUWARSA, $pExpired->status_alur);
        $this->assertSame('kedaluwarsa_konfirmasi', $pExpired->konfirmasi_pembukaan_status);
        $this->assertNull(WaitingList::where('pendaftaran_id', $pExpired->id)->where('status', 'Menunggu')->first());

        // Owner resmi membuka kelas (>= 5 DP terverifikasi) & jalankan SAW
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-kelompok'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'nama_guru' => 'Miss Diana',
        ])->assertSessionHas('success');

        $openedClass = Kelas::where('level_id', $this->lvlConv1->id)
            ->where('jadwal_id', $this->jdwAwal->id)
            ->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $openedClass->id,
        ])->assertSessionHas('success');

        $comparison = app(WaitingListService::class)->getSawComparisonForKelas($openedClass->id);
        $this->assertCount(5, $comparison['tracks'][WaitingListService::JALUR_PERNAH_KURSUS]);
        $this->assertNull(WaitingList::where('pendaftaran_id', $pExpired->id)->value('ranking'));
    }
}
