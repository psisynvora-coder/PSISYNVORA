<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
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

class LaporanKeuanganOwnerDanTunaiTest extends TestCase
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
            'name' => 'Owner IEC Laporan',
            'username' => 'owner_lap_keu',
            'email' => 'owner.lap@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin Kasir Rina',
            'username' => 'admin_kasir_rina',
            'email' => 'admin.rina@iec.test',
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
            'jumlah_siswa' => 2,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Upload active QRIS by Owner
        $this->actingAs($this->owner)->post(route('owner.pengaturan-qris.upload'), [
            'qris_image' => UploadedFile::fake()->createWithContent('qris.jpg', file_get_contents(public_path('images/hero-1.jpg'))),
        ])->assertRedirect();
    }

    private function createStudent(string $username, string $nama, string $wa, string $riwayat): array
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
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $p = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'level_id' => $this->lvlElem1->id,
            'jadwal_id' => $this->jdw1->id,
            'kelas_id' => $this->kelas->id,
            'penempatan_oleh_owner' => true,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Pembayaran DP',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
        ]);

        return [$user, $siswa, $p];
    }

    private function fakeProof(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/hero-1.jpg')));
    }

    public function test_cash_dp_and_pelunasan_qris_details_track_separation_and_owner_report_accuracy(): void
    {
        // Siswa 1 (Siswa Baru) -> bayar DP via QRIS BSI (Rp 270.000)
        [$uBaru, , $pBaru] = $this->createStudent('baru_qris', 'Aulia Siswa Baru', '081211110001', 'Belum pernah');
        // Siswa 2 (Pernah Kursus) -> bayar DP Tunai (Rp 270.000) lalu Pelunasan Tunai (Rp 210.000)
        [$uPernah, , $pPernah] = $this->createStudent('pernah_tunai', 'Bagas Pernah Kursus', '081211110002', 'Pernah');
        // Siswa 3 (Siswa Baru) -> kirim bukti QRIS tapi masih Menunggu Pemeriksaan (TIDAK boleh dihitung ke total!)
        [$uPending, , $pPending] = $this->createStudent('pending_qris', 'Citra Masih Menunggu', '081211110003', 'Belum pernah');
        // Siswa 4 (Pernah Kursus) -> diminta Perlu Perbaikan (TIDAK boleh dihitung ke total!)
        [$uRevisi, , $pRevisi] = $this->createStudent('revisi_qris', 'Dani Perlu Perbaikan', '081211110004', 'Pernah');

        // 1. Aulia (Siswa Baru) unggah QRIS DP -> Admin verifikasi final + isi referensi BSI & tanggal bayar
        $this->actingAs($uBaru)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('qris-aulia.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txAulia = PembayaranTransaksi::where('pendaftaran_id', $pBaru->id)->latest('id')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pBaru->id), [
            'keputusan' => 'valid',
            'transaksi_id' => $txAulia->id,
            'referensi_transaksi' => 'BSI-QRIS-20261208-9911',
            'tanggal_bayar' => '2026-12-08 10:15:00',
            'catatan_pembayaran' => 'Cocok dengan mutasi BSI Merchant.',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $txAulia->refresh();
        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $txAulia->status);
        $this->assertSame('BSI-QRIS-20261208-9911', $txAulia->referensi_transaksi);
        $this->assertSame($this->admin->id, (int) $txAulia->verified_by);
        $this->assertSame(1, WaitingList::where('pendaftaran_id', $pBaru->id)->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN)->count());

        // 2. Bagas (Pernah Kursus) bayar TUNAI DP (tanpa unggah bukti QRIS!) dengan petugas penerima berbeda
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $pPernah->id), [
            'jenis_pembayaran' => 'DP',
            'penerima_tunai' => 'Ibu Sari (Kasir Front Office)',
            'nomor_kuitansi' => 'KWT-IEC-0001',
            'tanggal_bayar' => '2026-12-08 11:30:00',
            'catatan_pembayaran' => 'Uang tunai DP diterima di meja depan.',
            'konfirmasi_tunai_diterima' => '1',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $txBagasDp = PembayaranTransaksi::where('pendaftaran_id', $pPernah->id)->latest('id')->firstOrFail();
        $this->assertSame('Tunai', $txBagasDp->metode_pembayaran);
        $this->assertSame('DP', $txBagasDp->jenis_pembayaran);
        $this->assertSame(270000, (int) $txBagasDp->nominal);
        $this->assertNull($txBagasDp->bukti_pembayaran);
        $this->assertSame('KWT-IEC-0001', $txBagasDp->nomor_kuitansi);
        $this->assertSame('Ibu Sari (Kasir Front Office)', $txBagasDp->penerima_tunai);
        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $txBagasDp->status);
        $this->assertSame($this->admin->id, (int) $txBagasDp->verified_by);
        $this->assertSame(1, WaitingList::where('pendaftaran_id', $pPernah->id)->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN)->count());

        // Bagas melakukan Pelunasan TUNAI (Rp 210.000) -> tercatat sebagai transaksi TERPISAH
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $pPernah->id), [
            'jenis_pembayaran' => 'Pelunasan',
            'penerima_tunai' => 'Admin Kasir Rina',
            'nomor_kuitansi' => 'KWT-IEC-0002',
            'tanggal_bayar' => '2026-12-09 14:00:00',
            'konfirmasi_tunai_diterima' => '1',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

        $txBagasPelunasan = PembayaranTransaksi::where('pendaftaran_id', $pPernah->id)->latest('id')->firstOrFail();
        $this->assertNotSame($txBagasDp->id, $txBagasPelunasan->id);
        $this->assertSame('Pelunasan', $txBagasPelunasan->jenis_pembayaran);
        $this->assertSame(210000, (int) $txBagasPelunasan->nominal);

        // Anti-double-count: percobaan catat tunai lagi setelah Lunas WAJIB ditolak
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $pPernah->id), [
            'jenis_pembayaran' => 'Pelunasan',
            'konfirmasi_tunai_diterima' => '1',
        ])->assertRedirect(route('admin.verifikasi-pembayaran'))
            ->assertSessionHasErrors('verifikasi');

        // 3. Citra (Pending) & Dani (Perlu Perbaikan) -> TIDAK boleh masuk total penerimaan resmi!
        $this->actingAs($uPending)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('qris-citra.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->actingAs($uRevisi)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('qris-dani.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));
        $txDani = PembayaranTransaksi::where('pendaftaran_id', $pRevisi->id)->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pRevisi->id), [
            'keputusan' => 'perbaikan',
            'transaksi_id' => $txDani->id,
            'catatan_pembayaran' => 'Nominal transfer pada bukti tidak terlihat jelas.',
        ])->assertSessionHas('success');

        // 4. Satu menu Verifikasi Admin memisahkan jalur Siswa Baru vs Pernah Kursus
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran', ['jalur' => WaitingListService::JALUR_SISWA_BARU]))
            ->assertOk()
            ->assertSee('Aulia Siswa Baru')
            ->assertSee('Citra Masih Menunggu')
            ->assertDontSee('Bagas Pernah Kursus')
            ->assertDontSee('Dani Perlu Perbaikan');

        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran', ['jalur' => WaitingListService::JALUR_PERNAH_KURSUS]))
            ->assertOk()
            ->assertSee('Bagas Pernah Kursus')
            ->assertSee('Dani Perlu Perbaikan')
            ->assertDontSee('Aulia Siswa Baru')
            ->assertDontSee('Citra Masih Menunggu');

        // 5. Verifikasi Laporan Keuangan Owner (HANYA transaksi Terverifikasi: 270.000 QRIS + 270.000 Tunai DP + 210.000 Tunai Pelunasan = 750.000!)
        $this->actingAs($this->owner)->get(route('owner.laporan'))
            ->assertOk()
            ->assertViewHas('danaTerverifikasi', 750000)
            ->assertViewHas('txTerverifikasiCount', 3)
            ->assertViewHas('totalQris', 270000)
            ->assertViewHas('txQrisCount', 1)
            ->assertViewHas('totalTunai', 480000)
            ->assertViewHas('txTunaiCount', 2)
            ->assertViewHas('totalDp', 540000)
            ->assertViewHas('txDpCount', 2)
            ->assertViewHas('totalPelunasan', 210000)
            ->assertViewHas('txPelunasanCount', 1)
            ->assertViewHas('totalJalurBaru', 270000)
            ->assertViewHas('totalJalurPernah', 480000)
            ->assertSee($txAulia->formattedCode())
            ->assertSee($txBagasDp->formattedCode())
            ->assertSee('KWT-IEC-0001')
            ->assertSee('BSI-QRIS-20261208-9911');

        // 6. Uji Filter Periode Harian, Bulanan, Tahunan, Rentang, Jalur, Metode, Jenis & Pencarian
        $this->actingAs($this->owner)->get(route('owner.laporan', [
            'periode' => 'harian',
            'tanggal' => '2026-12-08',
        ]))->assertOk()
            ->assertViewHas('danaTerverifikasi', 540000) // Aulia 270k + Bagas DP 270k (Pelunasan tgl 9 tidak ikut!)
            ->assertViewHas('txTerverifikasiCount', 2);

        $this->actingAs($this->owner)->get(route('owner.laporan', [
            'periode' => 'rentang',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2026-12-09',
        ]))->assertOk()
            ->assertViewHas('danaTerverifikasi', 210000) // Hanya pelunasan Bagas
            ->assertViewHas('txTerverifikasiCount', 1);

        $this->actingAs($this->owner)->get(route('owner.laporan', [
            'periode' => 'bulanan',
            'bulan' => '2026-12',
            'jalur' => WaitingListService::JALUR_PERNAH_KURSUS,
        ]))->assertOk()
            ->assertViewHas('danaTerverifikasi', 480000)
            ->assertViewHas('txTerverifikasiCount', 2);

        $this->actingAs($this->owner)->get(route('owner.laporan', [
            'q' => $txBagasDp->formattedCode(),
        ]))->assertOk()
            ->assertViewHas('danaTerverifikasi', 270000)
            ->assertSee('Bagas Pernah Kursus')
            ->assertDontSee('Aulia Siswa Baru');

        // 7. RBAC: Siswa & Owner tidak dapat mengakses endpoint pencatatan tunai Admin
        $this->actingAs($uBaru)->post(route('admin.verifikasi-pembayaran.tunai', $pBaru->id), [
            'jenis_pembayaran' => 'DP',
            'konfirmasi_tunai_diterima' => '1',
        ])->assertForbidden();

        $this->actingAs($this->owner)->post(route('admin.verifikasi-pembayaran.tunai', $pBaru->id), [
            'jenis_pembayaran' => 'DP',
            'konfirmasi_tunai_diterima' => '1',
        ])->assertForbidden();
    }
}
