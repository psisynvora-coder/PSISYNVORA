<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranStatusHistory;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\QrisSetting;
use App\Models\RekeningResmi;
use App\Models\Siswa;
use App\Models\User;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KeuanganDanVerifikasiDuaTahapTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlElem1;
    private Jadwal $jdw1;
    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner Keuangan',
            'username' => 'owner_keu',
            'email' => 'owner.keu@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin Pemeriksa',
            'username' => 'admin_keu',
            'email' => 'admin.keu@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00–16.30',
        ]);
        $this->kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function createStudentReadyForPayment(string $username, string $nama, string $wa): array
    {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => $wa,
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => $wa,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'kelas_id' => $this->kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Pembayaran DP',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    private function fakeJpg(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/hero-1.jpg')));
    }

    /**
     * Alur lengkap 2-tahap: Siswa unggah -> Admin minta perbaikan (bukti lama tetap utuh!) -> Siswa kirim ulang ->
     * Admin teruskan ke Owner -> Owner tahan & kembalikan ke Admin -> Admin teruskan ulang -> Owner konfirmasi final ->
     * DP Terverifikasi -> Pelunasan melalui 2 tahap sama -> Lunas!
     */
    public function test_full_two_tier_dp_resubmission_hold_return_and_pelunasan_workflow(): void
    {
        Storage::fake('local');

        [$uSiswa, , $p] = $this->createStudentReadyForPayment('siswa_2tier', 'Nadia Dua Tahap', '081210101010');

        // 1. Siswa unggah bukti DP pertama (server tentukan nominal Rp 270.000, abaikan manipulasi nominal)
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'nominal' => 1000, // manipulasi harus diabaikan server!
            'bukti_pembayaran' => $this->fakeJpg('dp-pertama.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx1 = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $tx1->status);
        $this->assertSame(270000, (int) $tx1->nominal);
        $oldProofPath = $tx1->bukti_pembayaran;
        $this->assertTrue(Storage::disk('local')->exists($oldProofPath));

        // 2. Owner TIDAK BOLEH langsung konfirmasi transaksi yang belum diperiksa Admin
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $tx1->id,
        ])->assertSessionHasErrors('verifikasi');
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $tx1->fresh()->status);

        // 3. Admin TIDAK BOLEH memberikan status Terverifikasi secara final (403 Forbidden)
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $tx1->id,
        ])->assertForbidden();

        // 4. Admin meminta Perlu Perbaikan tanpa alasan -> ditolak validasi
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => '',
            'transaksi_id' => $tx1->id,
        ])->assertSessionHasErrors('catatan_pembayaran');

        // 5. Admin meminta Perlu Perbaikan dengan alasan jelas -> siswa melihat alasan di /siswa/pembayaran
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Nominal pada kuitansi terpotong, mohon foto ulang.',
            'transaksi_id' => $tx1->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_PERLU_PERBAIKAN, $tx1->fresh()->status);
        $this->assertSame($this->admin->id, (int) $tx1->fresh()->admin_reviewed_by);
        $this->actingAs($uSiswa)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Perlu Perbaikan')
            ->assertSee('Nominal pada kuitansi terpotong, mohon foto ulang.');

        // 6. Siswa unggah ulang bukti DP kedua -> file lama TIDAK dihapus!
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeJpg('dp-kedua.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertTrue(Storage::disk('local')->exists($oldProofPath), 'Bukti lama tidak boleh dihapus!');
        $tx2 = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertNotSame($tx1->id, $tx2->id);
        $this->assertNotSame($oldProofPath, $tx2->bukti_pembayaran);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $tx2->status);

        // 7. Admin memeriksa bukti kedua & meneruskan kepada Owner -> Menunggu Konfirmasi Owner
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'teruskan_owner',
            'catatan_pembayaran' => 'Bukti sesuai nominal Rp 270.000.',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER, $tx2->fresh()->status);
        $this->assertSame($this->admin->id, (int) $tx2->fresh()->admin_reviewed_by);
        $this->assertNull($tx2->fresh()->verified_by);

        // Muncul pada daftar Menunggu Konfirmasi Owner
        $ownerList = $this->actingAs($this->owner)->get(route('owner.verifikasi-pembayaran'))->assertOk()->json();
        $this->assertCount(1, $ownerList['menunggu_konfirmasi_owner']);
        $this->assertSame($tx2->id, $ownerList['menunggu_konfirmasi_owner'][0]['id']);

        // 8. Owner menahan konfirmasi (dana belum masuk mutasi) -> tetap belum terverifikasi + catatan internal wajib
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'tahan',
            'catatan_pembayaran' => 'Belum masuk mutasi rekening per hari ini.',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER, $tx2->fresh()->status);
        $this->assertSame('Belum masuk mutasi rekening per hari ini.', $tx2->fresh()->owner_internal_note);

        // 9. Owner mengembalikan ke Admin untuk pemeriksaan ulang -> status kembali Menunggu Pemeriksaan Admin
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'kembalikan_admin',
            'catatan_pembayaran' => 'Mohon cocokkan tanggal kuitansi dengan kas kantor.',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $tx2->fresh()->status);

        // 10. Admin teruskan kembali -> Owner konfirmasi final penerimaan dana -> Terverifikasi (DP)
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'teruskan_owner',
            'transaksi_id' => $tx2->id,
        ])->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'konfirmasi',
            'catatan_pembayaran' => 'Dana Rp 270.000 terkonfirmasi di kas IEC.',
            'transaksi_id' => $tx2->id,
        ])->assertSessionHas('success');

        $tx2->refresh();
        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $tx2->status);
        $this->assertSame($this->owner->id, (int) $tx2->verified_by);
        $this->assertNotNull($tx2->verified_at);

        // DP terverifikasi BUKAN berarti Lunas (Elementary total = 480.000, DP = 270.000, sisa = 210.000)
        $wlService = app(WaitingListService::class);
        $summaryDp = $wlService->getPaymentSummary($p->fresh());
        $this->assertTrue($summaryDp['has_verified_dp']);
        $this->assertFalse($summaryDp['is_lunas']);
        $this->assertSame(270000, $summaryDp['total_terverifikasi']);
        $this->assertSame(210000, $summaryDp['sisa_tagihan']);
        $this->assertSame('DP Terverifikasi', $summaryDp['status_tagihan']);

        // 11. Pelunasan sisa Rp 210.000 -> melalui 2 tahap sama -> Lunas!
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Pelunasan',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeJpg('pelunasan.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txPelunasan = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertSame(PembayaranTransaksi::JENIS_PELUNASAN, $txPelunasan->jenis_pembayaran);
        $this->assertSame(210000, (int) $txPelunasan->nominal);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $txPelunasan->status);

        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'teruskan_owner',
            'transaksi_id' => $txPelunasan->id,
        ])->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $txPelunasan->id,
        ])->assertSessionHas('success');

        $summaryLunas = $wlService->getPaymentSummary($p->fresh());
        $this->assertTrue($summaryLunas['is_lunas']);
        $this->assertSame(480000, $summaryLunas['total_terverifikasi']);
        $this->assertSame(0, $summaryLunas['sisa_tagihan']);
        $this->assertSame('Lunas', $summaryLunas['status_tagihan']);

        // Seluruh riwayat audit tercatat lengkap tanpa ada yang hilang
        $this->assertGreaterThanOrEqual(8, PembayaranStatusHistory::where('pendaftaran_id', $p->id)->count());
    }

    /**
     * Pengujian QRIS & Rekening Resmi: Eksklusif Owner (Admin & Siswa ditolak 403).
     */
    public function test_qris_and_official_rekening_management_exclusive_to_owner(): void
    {
        Storage::fake('public');

        [$uSiswa] = $this->createStudentReadyForPayment('siswa_qris_rbac', 'Siswa QRIS', '081220202020');

        // Sidebar Admin tidak menampilkan menu Pengaturan QRIS; Sidebar Owner menampilkan Pengaturan QRIS
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Pengaturan QRIS');
        $this->actingAs($this->owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Pengaturan QRIS');

        // Admin membuka URL Pengaturan QRIS langsung -> ditolak & diarahkan ke Dashboard Admin dengan pesan singkat
        $this->actingAs($this->admin)->get(route('admin.pengaturan-qris'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('akses');
        $this->actingAs($this->admin)->get(route('owner.pengaturan-qris'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('akses');

        // Aksi ubah QRIS & rekening tetap ditolak 403 untuk Admin & Siswa
        $this->actingAs($this->admin)->post(route('admin.pengaturan-qris.upload'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.pengaturan-qris.toggle'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('owner.pengaturan-qris.upload'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('owner.pengaturan-qris.toggle'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('owner.keuangan.rekening.simpan'))->assertForbidden();
        $this->actingAs($uSiswa)->get(route('owner.pengaturan-qris'))->assertForbidden();

        // Owner dapat membuka halaman Pengaturan QRIS, upload, toggle off/on, dan simpan rekening resmi
        $this->actingAs($this->owner)->get(route('owner.pengaturan-qris'))
            ->assertOk()
            ->assertSee('Pengaturan QRIS Resmi IEC');
        $this->actingAs($this->owner)->post(route('owner.pengaturan-qris.upload'), [
            'qris_image' => $this->fakeJpg('qris-resmi.jpg'),
        ])->assertRedirect(route('owner.pengaturan-qris'))->assertSessionHas('success');

        $qris = QrisSetting::current();
        $this->assertNotNull($qris);
        $this->assertTrue((bool) $qris->is_active);

        $this->actingAs($this->owner)->post(route('owner.pengaturan-qris.toggle'))
            ->assertRedirect(route('owner.pengaturan-qris'));
        $this->assertFalse((bool) QrisSetting::current()->is_active);

        $this->actingAs($this->owner)->post(route('owner.keuangan.rekening.simpan'), [
            'nama_bank' => 'Bank Mandiri',
            'nama_pemilik' => 'IEC Parepare',
            'nomor_rekening' => '1520012345678',
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $bank = RekeningResmi::activeBankSettings();
        $this->assertSame('Bank Mandiri', $bank['name']);
        $this->assertSame('1520012345678', $bank['account_number']);
    }

    /**
     * Pengujian Multi-User: Dua siswa berbeda tidak boleh tertukar bukti, alasan perbaikan, status, maupun riwayat.
     */
    public function test_multi_user_payment_isolation_between_two_students(): void
    {
        Storage::fake('local');

        [$uA, , $pA] = $this->createStudentReadyForPayment('siswa_a_iso', 'Siswa A', '081230303001');
        [$uB, , $pB] = $this->createStudentReadyForPayment('siswa_b_iso', 'Siswa B', '081230303002');

        // Kedua siswa unggah bukti masing-masing
        $this->actingAs($uA)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeJpg('bukti-a.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->actingAs($uB)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeJpg('bukti-b.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txA = PembayaranTransaksi::where('pendaftaran_id', $pA->id)->latest('id')->firstOrFail();
        $txB = PembayaranTransaksi::where('pendaftaran_id', $pB->id)->latest('id')->firstOrFail();

        // Admin minta perbaikan untuk Siswa A, dan teruskan Siswa B ke Owner
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pA->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Khusus Siswa A: foto kuitansi terbalik.',
            'transaksi_id' => $txA->id,
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pB->id), [
            'keputusan' => 'teruskan_owner',
            'transaksi_id' => $txB->id,
        ])->assertSessionHas('success');

        // Owner konfirmasi Siswa B -> Terverifikasi
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $pB->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $txB->id,
        ])->assertSessionHas('success');

        // Pastikan status, alasan, & bukti TIDAK tertukar
        $this->assertSame('Perlu Perbaikan', $pA->fresh()->status_pembayaran);
        $this->assertSame('Terverifikasi', $pB->fresh()->status_pembayaran);

        $this->actingAs($uA)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Khusus Siswa A: foto kuitansi terbalik.')
            ->assertDontSee('Pembayaran Terverifikasi');

        $this->actingAs($uB)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Pembayaran Terverifikasi')
            ->assertDontSee('Khusus Siswa A: foto kuitansi terbalik.');
    }
}
