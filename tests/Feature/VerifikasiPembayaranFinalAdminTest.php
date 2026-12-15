<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranStatusHistory;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\QrisSetting;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VerifikasiPembayaranFinalAdminTest extends TestCase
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

        Storage::fake('local');
        Storage::fake('public');

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC Utama',
            'username' => 'owner_qris_bsi',
            'email' => 'owner.bsi@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin Verifikator Budi',
            'username' => 'admin_verif_budi',
            'email' => 'admin.budi@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00â€“16.30',
        ]);
        $this->kelas = Kelas::create([
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function createStudentReadyForDp(string $username, string $nama, string $wa): array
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

    private function fakeProof(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/hero-1.jpg')));
    }

    public function test_admin_final_qris_verification_enrolls_waiting_list_and_auto_reports_to_owner_without_owner_approval(): void
    {
        // 1. Owner mengunggah QRIS statis BSI resmi IEC
        $this->actingAs($this->owner)->post(route('owner.pengaturan-qris.upload'), [
            'qris_image' => $this->fakeProof('qris-bsi-owner.jpg'),
        ])->assertRedirect();

        $qris = QrisSetting::current();
        $this->assertNotNull($qris);
        $this->assertTrue($qris->is_active);

        [$uSiswa, , $p] = $this->createStudentReadyForDp('siti_qris', 'Siti Rahma QRIS', '081299001122');

        // 2. Siswa membayar via QRIS BSI dan mengunggah bukti pembayaran
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('bukti-qris-siti.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $tx->status);
        $this->assertSame('QRIS', $tx->metode_pembayaran);
        $this->assertSame(270000, (int) $tx->nominal);

        // 3. Admin mencocokkan manual dengan BSI Merchant lalu klik Verifikasi Final (keputusan = valid)
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $tx->id,
            'catatan_pembayaran' => 'Cocok dengan riwayat QRIS BSI Merchant Rp 270.000.',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))
            ->assertSessionHas('success');

        // 4. Status langsung Terverifikasi (TIDAK melewati Menunggu Konfirmasi Owner!)
        $tx->refresh();
        $p->refresh();
        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $tx->status);
        $this->assertSame('Terverifikasi', $p->status_pembayaran);

        // Identitas Admin verifikator & waktu verifikasi + pemeriksaan tercatat lengkap
        $this->assertSame($this->admin->id, (int) $tx->verified_by);
        $this->assertNotNull($tx->verified_at);
        $this->assertSame($this->admin->id, (int) $tx->admin_reviewed_by);
        $this->assertNotNull($tx->admin_reviewed_at);
        $this->assertSame($this->admin->id, (int) $p->verified_by);
        $this->assertNotNull($p->verified_at);

        // Riwayat perubahan status tercatat
        $history = PembayaranStatusHistory::where('pembayaran_transaksi_id', $tx->id)
            ->where('status_baru', PembayaranTransaksi::STATUS_TERVERIFIKASI)
            ->first();
        $this->assertNotNull($history);
        $this->assertSame($this->admin->id, (int) $history->changed_by);

        // Siswa langsung masuk Waiting List resmi tanpa menunggu persetujuan Owner
        $wl = WaitingList::where('pendaftaran_id', $p->id)->first();
        $this->assertNotNull($wl);
        $this->assertSame(WaitingList::TYPE_PENEMPATAN, $wl->waiting_list_type);
        $this->assertSame('Menunggu', $wl->status);

        // 5. Otomatis tersampaikan lengkap ke Dashboard Owner & Laporan Owner TANPA tombol Setujui/Tolak Owner
        $this->actingAs($this->owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Laporan Pembayaran Terverifikasi dari Admin')
            ->assertSee('Siti Rahma QRIS')
            ->assertSee('081299001122')
            ->assertSee('Elementary Level 1')
            ->assertSee('Admin Verifikator Budi')
            ->assertSee('Rp270.000')
            ->assertDontSee('Setujui Pembayaran')
            ->assertDontSee('Tolak Pembayaran');

        $this->actingAs($this->owner)->get(route('owner.laporan'))
            ->assertOk()
            ->assertSee('Siti Rahma QRIS')
            ->assertSee('081299001122')
            ->assertSee('Admin Verifikator Budi')
            ->assertSee('270.000')
            ->assertSee('Riwayat Perubahan Status Pembayaran')
            ->assertSee(route('owner.verifikasi-pembayaran.transaksi.bukti', $tx->id));

        // Owner dapat melihat file bukti pembayaran
        $this->actingAs($this->owner)
            ->get(route('owner.verifikasi-pembayaran.transaksi.bukti', $tx->id))
            ->assertOk();

        // Anti-verifikasi ganda: transaksi yang sudah Terverifikasi tidak dapat diproses ulang
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $tx->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))
            ->assertSessionHasErrors('verifikasi');
    }

    public function test_admin_perbaikan_records_review_columns_without_setting_verified_by_or_verified_at(): void
    {
        [$uSiswa, , $p] = $this->createStudentReadyForDp('doni_revisi', 'Doni Revisi Bukti', '081288776655');

        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('bukti-buram.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx1 = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $oldProof = $tx1->bukti_pembayaran;

        // Alasan wajib diisi minimal 5 karakter
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'perbaikan',
            'transaksi_id' => $tx1->id,
            'catatan_pembayaran' => '',
        ])->assertSessionHasErrors('catatan_pembayaran');

        // Admin meminta perbaikan dengan alasan jelas
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'perbaikan',
            'transaksi_id' => $tx1->id,
            'catatan_pembayaran' => 'Transaksi tidak ditemukan di mutasi BSI Merchant, unggah ulang bukti yang jelas.',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))
            ->assertSessionHas('success');

        $tx1->refresh();
        $p->refresh();

        // Status Perlu Perbaikan, admin_reviewed_* terisi, verified_by & verified_at WAJIB NULL!
        $this->assertSame(PembayaranTransaksi::STATUS_PERLU_PERBAIKAN, $tx1->status);
        $this->assertSame($this->admin->id, (int) $tx1->admin_reviewed_by);
        $this->assertNotNull($tx1->admin_reviewed_at);
        $this->assertSame('Transaksi tidak ditemukan di mutasi BSI Merchant, unggah ulang bukti yang jelas.', $tx1->admin_review_note);
        $this->assertNull($tx1->verified_by);
        $this->assertNull($tx1->verified_at);
        $this->assertNull($p->verified_by);
        $this->assertNull($p->verified_at);
        $this->assertSame('Perlu Perbaikan', $p->status_pembayaran);
        $this->assertNull(WaitingList::where('pendaftaran_id', $p->id)->first());

        // Siswa unggah ulang bukti baru -> bukti lama tetap tersimpan -> Admin verifikasi final -> Terverifikasi & masuk WL
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('bukti-jelas.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertTrue(Storage::disk('local')->exists($oldProof));
        $tx2 = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertNotSame($tx1->id, $tx2->id);

        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $tx2->id,
            'catatan_pembayaran' => 'Sudah cocok dengan kas tunai IEC.',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))
            ->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $tx2->fresh()->status);
        $this->assertSame($this->admin->id, (int) $tx2->fresh()->verified_by);
        $this->assertSame(1, WaitingList::where('pendaftaran_id', $p->id)->count());
    }

    public function test_legacy_menunggu_konfirmasi_owner_transaction_can_be_finalized_directly_by_admin(): void
    {
        [, , $p] = $this->createStudentReadyForDp('legacy_owner_tx', 'Rina Transaksi Lama', '081255443322');

        $proofPath = Storage::disk('local')->putFile('bukti-pembayaran', $this->fakeProof('legacy-qris.jpg'));
        $p->update([
            'metode_pembayaran' => 'QRIS',
            'nominal_dp' => 270000,
            'bukti_pembayaran' => $proofPath,
            'status_pembayaran' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
            'status' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
        ]);

        $legacyTx = PembayaranTransaksi::create([
            'pendaftaran_id' => $p->id,
            'jenis_pembayaran' => PembayaranTransaksi::JENIS_DP,
            'metode_pembayaran' => 'QRIS',
            'nominal' => 270000,
            'bukti_pembayaran' => $proofPath,
            'status' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
            'admin_reviewed_by' => $this->admin->id,
            'admin_reviewed_at' => now()->subDay(),
            'admin_review_note' => 'Data lama sebelum penyederhanaan alur.',
        ]);

        // Muncul di halaman Admin dengan tombol Periksa aktif
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran'))
            ->assertOk()
            ->assertSee('Rina Transaksi Lama')
            ->assertSee('js-open-periksa-modal');

        // Admin memverifikasi ulang & memfinalisasi langsung tanpa tombol Owner
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $legacyTx->id,
            'catatan_pembayaran' => 'Transaksi lama sudah dicocokkan dengan laporan BSI Merchant Owner.',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))
            ->assertSessionHas('success');

        $legacyTx->refresh();
        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $legacyTx->status);
        $this->assertSame($this->admin->id, (int) $legacyTx->verified_by);
        $this->assertNotNull($legacyTx->verified_at);
        $this->assertSame(1, WaitingList::where('pendaftaran_id', $p->id)->count());

        // Jejak transisi Menunggu Konfirmasi Owner -> Terverifikasi tersimpan
        $hist = PembayaranStatusHistory::where('pembayaran_transaksi_id', $legacyTx->id)->latest('id')->first();
        $this->assertNotNull($hist);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER, $hist->status_sebelumnya);
        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $hist->status_baru);
    }

    public function test_dp_then_pelunasan_final_verification_and_owner_exclusive_qris_rekening_rbac(): void
    {
        [$uSiswa, , $p] = $this->createStudentReadyForDp('fajar_lunas', 'Fajar Pelunasan', '081233445566');

        // DP -> Admin verifikasi final -> DP Terverifikasi (sisa Rp 210.000)
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('dp-fajar.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txDp = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $txDp->id,
        ])->assertSessionHas('success');

        $wlService = app(WaitingListService::class);
        $sumDp = $wlService->getPaymentSummary($p->fresh());
        $this->assertTrue($sumDp['has_verified_dp']);
        $this->assertSame(0, $sumDp['sisa_tagihan']);
        $this->assertSame(210000, $sumDp['biaya_kursus_bulanan']);

        // Pelunasan -> Admin verifikasi final -> Lunas (sisa Rp 0)
        $this->actingAs($uSiswa)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Pelunasan',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('pelunasan-fajar.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txPelunasan = PembayaranTransaksi::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertSame(210000, (int) $txPelunasan->nominal);

        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $txPelunasan->id,
        ])->assertSessionHas('success');

        $sumLunas = $wlService->getPaymentSummary($p->fresh());
        $this->assertTrue($sumLunas['is_lunas']);
        $this->assertSame(0, $sumLunas['sisa_tagihan']);
        $this->assertSame(480000, $sumLunas['total_terverifikasi']);

        // RBAC Ketat: Admin DILARANG mengelola QRIS maupun rekening resmi (eksklusif Owner!)
        $this->actingAs($this->admin)->post(route('admin.pengaturan-qris.upload'), [
            'qris_image' => $this->fakeProof('unauthorized-qris.jpg'),
        ])->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.pengaturan-qris.toggle'))
            ->assertForbidden();
        $this->actingAs($this->admin)->post(route('owner.keuangan.rekening.simpan'), [
            'nama_bank' => 'BSI',
            'nama_pemilik' => 'Admin Test',
            'nomor_rekening' => '7123456789',
        ])->assertForbidden();

        // Owner tetap berhak penuh mengelola rekening & QRIS
        $this->actingAs($this->owner)->post(route('owner.keuangan.rekening.simpan'), [
            'nama_bank' => 'Bank Syariah Indonesia (BSI)',
            'nama_pemilik' => 'Owner IEC Resmi',
            'nomor_rekening' => '7123456789',
        ])->assertRedirect(route('owner.dashboard'))
            ->assertSessionHas('success');
    }
}
