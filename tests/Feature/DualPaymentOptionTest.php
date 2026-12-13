<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DualPaymentOptionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Kelas $kelasEl1;
    private Jadwal $jadwal;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_dual_pay',
            'email' => 'owner.dual@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_dual_pay',
            'email' => 'admin.dual@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $level = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Elementary Level 1',
        ]);

        $this->jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        $this->kelasEl1 = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $this->jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'periode_selesai' => now()->addMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
    }

    private function createApprovedStudent(string $username, string $name): array
    {
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@gmail.com',
            'no_whatsapp' => '081234567890',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $name,
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $this->jadwal->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        $service = new WaitingListService();
        $offer = $service->sendScheduleOfferByOwner($pendaftaran, $this->kelasEl1, $this->owner->id);
        $service->acceptScheduleOfferByStudent($offer);

        return [$user, $pendaftaran->fresh()];
    }

    /**
     * Skenario 1 & 3: Siswa pilih Bayar DP -> Admin verifikasi DP -> sisa tagihan tercatat ->
     * Siswa bayar Pelunasan sisa tagihan (riwayat DP tetap terjaga) -> Admin verifikasi -> Lunas (sisa 0).
     */
    public function test_dp_then_pelunasan_preserves_history_and_reaches_lunas(): void
    {
        Storage::fake('local');
        [$user, $pendaftaran] = $this->createApprovedStudent('siswa_dp_lunas', 'Dina DP');
        $service = new WaitingListService();

        // Halaman pembayaran menampilkan pilihan Bayar DP (Rp 270.000) & Bayar Lunas (Rp 480.000)
        $this->actingAs($user)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Pembayaran Biaya Kursus')
            ->assertSee('Bayar DP')
            ->assertSee('Bayar Lunas')
            ->assertSee('Rp 270.000')
            ->assertSee('Rp 480.000');

        // 1. Siswa kirim bukti DP
        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('dp.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $dpTx = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame('DP', $dpTx->jenis_pembayaran);
        $this->assertSame(270000, $dpTx->nominal);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $pendaftaran->fresh()->status);

        // Cegah transaksi ganda saat masih Menunggu Pemeriksaan Admin
        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('dp2.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasErrors('pembayaran');

        // Admin halaman verifikasi menampilkan detail Jenis Pembayaran, Metode, Total Tagihan, Nominal, & aksi Verifikasi/Tolak
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran'))
            ->assertOk()
            ->assertSee('Dina DP')
            ->assertSee('Jenis Pembayaran')
            ->assertSee('Metode')
            ->assertSee('Rp 480.000')
            ->assertSee('Rp 270.000')
            ->assertSee('Verifikasi Pembayaran')
            ->assertSee('Tolak / Minta Perbaikan');

        // 2. Admin verifikasi transaksi DP -> DP Terverifikasi, sisa tagihan = 210.000
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pendaftaran->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $dpTx->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $summaryAfterDp = $service->getPaymentSummary($pendaftaran->fresh());
        $this->assertSame('DP Terverifikasi', $summaryAfterDp['status_tagihan']);
        $this->assertSame(270000, $summaryAfterDp['total_terverifikasi']);
        $this->assertSame(210000, $summaryAfterDp['sisa_tagihan']);
        $this->assertFalse($summaryAfterDp['is_lunas']);

        // 3. Siswa bayar Pelunasan sisa tagihan (Rp 210.000) -> transaksi baru terpisah
        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Pelunasan',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('pelunasan.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $this->assertSame(2, PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->count());
        $pelunasanTx = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)
            ->where('jenis_pembayaran', 'Pelunasan')
            ->firstOrFail();
        $this->assertSame(210000, $pelunasanTx->nominal);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $service->getPaymentSummary($pendaftaran->fresh())['status_tagihan']);

        // 4. Admin verifikasi Pelunasan -> Lunas, sisa tagihan 0, riwayat DP tetap utuh
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pendaftaran->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $pelunasanTx->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $summaryFinal = $service->getPaymentSummary($pendaftaran->fresh());
        $this->assertTrue($summaryFinal['is_lunas']);
        $this->assertSame('Lunas', $summaryFinal['status_tagihan']);
        $this->assertSame(480000, $summaryFinal['total_terverifikasi']);
        $this->assertSame(0, $summaryFinal['sisa_tagihan']);
        $this->assertSame(2, $summaryFinal['transactions']->count());

        // Cegah pembayaran melebihi sisa tagihan (sudah Lunas)
        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Pelunasan',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('extra.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasErrors('pembayaran');
    }

    /**
     * Skenario 2: Siswa langsung memilih Bayar Lunas (Rp 480.000) ->
     * Menunggu Verifikasi Pelunasan -> Admin verifikasi -> Lunas (sisa 0).
     */
    public function test_direct_lunas_payment_flow_requires_admin_verification(): void
    {
        Storage::fake('local');
        [$user, $pendaftaran] = $this->createApprovedStudent('siswa_lunas_direct', 'Bima Lunas');
        $service = new WaitingListService();

        $this->actingAs($user)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Lunas',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('lunas.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $tx = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame('Lunas', $tx->jenis_pembayaran);
        $this->assertSame(480000, $tx->nominal);

        // Belum Lunas sebelum diverifikasi Admin!
        $beforeVerify = $service->getPaymentSummary($pendaftaran->fresh());
        $this->assertFalse($beforeVerify['is_lunas']);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $beforeVerify['status_tagihan']);
        $this->assertSame(480000, $beforeVerify['sisa_tagihan']);

        // Admin verifikasi Lunas
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pendaftaran->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $tx->id,
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $afterVerify = $service->getPaymentSummary($pendaftaran->fresh());
        $this->assertTrue($afterVerify['is_lunas']);
        $this->assertSame('Lunas', $afterVerify['status_tagihan']);
        $this->assertSame(480000, $afterVerify['total_terverifikasi']);
        $this->assertSame(0, $afterVerify['sisa_tagihan']);
    }
}
