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
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDataCalonSiswaRedesignTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_cs_test',
            'email' => 'admin_cs@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Admin',
            'is_active' => true,
        ]);
        $this->admin->assignRole('Admin');

        $level = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00',
            'jam_selesai' => '16:30',
            'deskripsi' => 'Senin/Rabu/Jumat 15:00 - 16:30 WITA',
        ]);
        $this->kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function makeStudent(string $username, string $nama, string $wa, string $riwayat = 'Belum pernah kursus'): Pendaftaran
    {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Siswa',
            'is_active' => true,
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'jenjang_pendidikan' => 'SMP',
            'no_whatsapp' => $wa,
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'whatsapp_consent' => true,
        ]);

        return Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => $riwayat,
            'jadwal_id' => $this->kelas->jadwal_id,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Penempatan',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);
    }

    public function test_calon_siswa_page_tabs_search_filter_stats_separate_columns_and_eye_detail(): void
    {
        $wlService = app(WaitingListService::class);

        // 1. Menunggu Keputusan Owner (Pernah kursus)
        $pOwner = $this->makeStudent('cs_u1', 'Andi Menunggu Owner', '081111111111', 'Pernah kursus');

        // 2. Menunggu Pemeriksaan Admin
        $pVerif = $this->makeStudent('cs_u2', 'Bela Menunggu Verif', '082222222222');
        $wlService->assignPlacementByOwner($pVerif, $this->kelas);
        $wlService->submitPaymentProof($pVerif->fresh(), 'bukti/cs-u2.jpg');

        // 3. Resmi Waiting List (Terverifikasi)
        $pWl = $this->makeStudent('cs_u3', 'Citra Resmi WL', '083333333333');
        $wlService->assignPlacementByOwner($pWl, $this->kelas);
        $wlService->submitPaymentProof($pWl->fresh(), 'bukti/cs-u3.jpg');
        $wlService->verifyPaymentByAdmin($pWl->fresh(), true);

        // A. Halaman utama: 6 statistik, 10 kolom terpisah, ikon mata detail, tanpa Export/Edit/Hapus
        $this->actingAs($this->admin)->get(route('admin.calon-siswa'))
            ->assertOk()
            ->assertSee('Data Calon Siswa')
            ->assertSee('Semua Calon Siswa')
            ->assertSee('Menunggu Keputusan Owner')
            ->assertSee('Total Pendaftar')
            ->assertSee('Menunggu Owner')
            ->assertSee('Menunggu Bayar')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Perlu Perbaikan')
            ->assertSee('Resmi Waiting List')
            ->assertSee('Status Penempatan')
            ->assertSee('Status Pembayaran')
            ->assertSee('title="Lihat Detail"', false)
            ->assertSee('Andi Menunggu Owner')
            ->assertSee('Bela Menunggu Verif')
            ->assertSee('Citra Resmi WL')
            ->assertDontSee('Export')
            ->assertDontSee('Ubah Penempatan');

        // B. Tab Menunggu Keputusan Owner -> hanya Andi
        $this->actingAs($this->admin)->get(route('admin.calon-siswa', ['filter' => 'menunggu_owner']))
            ->assertOk()
            ->assertSee('Andi Menunggu Owner')
            ->assertDontSee('Bela Menunggu Verif')
            ->assertDontSee('Citra Resmi WL');

        // C. Pencarian berdasarkan nomor WhatsApp -> hanya Bela
        $this->actingAs($this->admin)->get(route('admin.calon-siswa', ['q' => '082222222222']))
            ->assertOk()
            ->assertSee('Bela Menunggu Verif')
            ->assertDontSee('Andi Menunggu Owner')
            ->assertDontSee('Citra Resmi WL');

        // D. Filter status Menunggu dalam Waiting List -> hanya Citra
        $this->actingAs($this->admin)->get(route('admin.calon-siswa', ['status' => 'Menunggu dalam Waiting List']))
            ->assertOk()
            ->assertSee('Citra Resmi WL')
            ->assertDontSee('Andi Menunggu Owner')
            ->assertDontSee('Bela Menunggu Verif');
    }

    public function test_admin_verifikasi_pembayaran_filters_stats_actions_and_no_owner_final_button(): void
    {
        $wlService = app(WaitingListService::class);

        // 1. Menunggu Pemeriksaan Admin (Lunas, QRIS)
        $p1 = $this->makeStudent('vp_u1', 'Zain Lunas QRIS', '081111000001');
        $wlService->assignPlacementByOwner($p1, $this->kelas);
        $wlService->submitPaymentProof($p1->fresh(), 'bukti/vp-1.jpg', 'QRIS', 'Lunas');

        // 2. Perlu Perbaikan (DP, Tunai)
        $p2 = $this->makeStudent('vp_u2', 'Nur Perbaikan Tunai', '082222000002');
        $wlService->assignPlacementByOwner($p2, $this->kelas);
        $wlService->submitPaymentProof($p2->fresh(), 'bukti/vp-2.jpg', 'Tunai', 'DP');
        $tx2 = PembayaranTransaksi::where('pendaftaran_id', $p2->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p2->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Bukti kuitansi kurang jelas.',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect();

        // 3. Menunggu Konfirmasi Owner (DP, QRIS)
        $p3 = $this->makeStudent('vp_u3', 'Sena Menunggu Owner', '083333000003');
        $wlService->assignPlacementByOwner($p3, $this->kelas);
        $wlService->submitPaymentProof($p3->fresh(), 'bukti/vp-3.jpg', 'QRIS', 'DP');
        $tx3 = PembayaranTransaksi::where('pendaftaran_id', $p3->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p3->id), [
            'keputusan' => 'teruskan_owner',
            'catatan_pembayaran' => 'Nominal sesuai.',
            'transaksi_id' => $tx3->id,
        ])->assertRedirect();

        // Halaman utama Verifikasi Pembayaran: 4 stat, 9 kolom, tombol Periksa/Lihat Alasan/Lihat Detail, tanpa Panduan/Alur & Kewenangan & tanpa Export
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran'))
            ->assertOk()
            ->assertSee('Verifikasi Pembayaran')
            ->assertSee('Menunggu Pemeriksaan Admin')
            ->assertSee('Menunggu Konfirmasi Owner')
            ->assertSee('Perlu Perbaikan')
            ->assertSee('Sudah Terverifikasi')
            ->assertSee('Zain Lunas QRIS')
            ->assertSee('Nur Perbaikan Tunai')
            ->assertSee('Sena Menunggu Owner')
            ->assertSee('Periksa')
            ->assertSee('Lihat Alasan')
            ->assertSee('Lihat Detail')
            ->assertSee('Ajukan ke Owner')
            ->assertSee('Ajukan pembayaran ini kepada Owner untuk pemeriksaan dan keputusan final?')
            ->assertDontSee('Kirim ke Owner untuk Persetujuan')
            ->assertDontSee('Alur & Kewenangan')
            ->assertDontSee('Export');

        // Filter Jenis = Lunas -> hanya Zain
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran', ['jenis' => 'Lunas']))
            ->assertOk()
            ->assertSee('Zain Lunas QRIS')
            ->assertDontSee('Nur Perbaikan Tunai')
            ->assertDontSee('Sena Menunggu Owner');

        // Filter Metode = Tunai -> hanya Nur
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran', ['metode' => 'Tunai']))
            ->assertOk()
            ->assertSee('Nur Perbaikan Tunai')
            ->assertDontSee('Zain Lunas QRIS');

        // Filter Status = Menunggu Konfirmasi Owner -> hanya Sena
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran', ['status' => 'Menunggu Konfirmasi Owner']))
            ->assertOk()
            ->assertSee('Sena Menunggu Owner')
            ->assertDontSee('Zain Lunas QRIS')
            ->assertDontSee('Nur Perbaikan Tunai');
    }

    public function test_admin_ajukan_ke_owner_and_owner_setujui_or_tolak_pembayaran_workflow(): void
    {
        Role::firstOrCreate(['name' => 'Owner']);
        $owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_vp_flow',
            'email' => 'owner.vp.flow@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $owner->assignRole('Owner');

        $wlService = app(WaitingListService::class);

        // Siswa 1: Admin Ajukan ke Owner -> Owner Setujui Pembayaran -> Terverifikasi
        $pApprove = $this->makeStudent('flow_appr', 'Budi Disetujui', '081299000001');
        $wlService->assignPlacementByOwner($pApprove, $this->kelas);
        $wlService->submitPaymentProof($pApprove->fresh(), 'bukti/flow-1.jpg', 'QRIS', 'DP');
        $txApprove = PembayaranTransaksi::where('pendaftaran_id', $pApprove->id)->latest('id')->firstOrFail();

        // Siswa 2: Admin Ajukan ke Owner -> Owner Tolak Pembayaran (wajib alasan) -> Perlu Perbaikan
        $pReject = $this->makeStudent('flow_rej', 'Dina Ditolak', '081299000002');
        $wlService->assignPlacementByOwner($pReject, $this->kelas);
        $wlService->submitPaymentProof($pReject->fresh(), 'bukti/flow-2.jpg', 'QRIS', 'DP');
        $txReject = PembayaranTransaksi::where('pendaftaran_id', $pReject->id)->latest('id')->firstOrFail();

        // Admin mengajukan kedua pembayaran ke Owner
        foreach ([$txApprove, $txReject] as $tx) {
            $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $tx->pendaftaran_id), [
                'keputusan' => 'teruskan_owner',
                'catatan_pembayaran' => 'Bukti dan nominal sudah diperiksa Admin.',
                'transaksi_id' => $tx->id,
            ])->assertRedirect(route('admin.verifikasi-pembayaran'))->assertSessionHas('success');

            $tx->refresh();
            $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER, $tx->status);
            $this->assertSame($this->admin->id, (int) $tx->admin_reviewed_by);
            $this->assertNotNull($tx->admin_reviewed_at);
        }

        // Dashboard Owner menampilkan pemberitahuan internal, nama Admin pengaju, serta tombol Setujui & Tolak Pembayaran
        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Pemberitahuan Pengajuan Pembayaran dari Admin')
            ->assertSee('Budi Disetujui')
            ->assertSee('Dina Ditolak')
            ->assertSee($this->admin->name)
            ->assertSee('Setujui Pembayaran')
            ->assertSee('Tolak Pembayaran');

        // Owner Tolak Pembayaran tanpa alasan -> gagal validasi
        $this->actingAs($owner)->post(route('owner.verifikasi-pembayaran.proses', $pReject->id), [
            'keputusan' => 'tolak',
            'catatan_pembayaran' => '',
            'transaksi_id' => $txReject->id,
        ])->assertSessionHasErrors('catatan_pembayaran');

        // Owner Tolak Pembayaran dengan alasan -> status menjadi Perlu Perbaikan
        $this->actingAs($owner)->post(route('owner.verifikasi-pembayaran.proses', $pReject->id), [
            'keputusan' => 'tolak',
            'catatan_pembayaran' => 'Dana belum masuk ke mutasi rekening resmi IEC.',
            'transaksi_id' => $txReject->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_PERLU_PERBAIKAN, $txReject->fresh()->status);
        $this->assertSame('Perlu Perbaikan', $pReject->fresh()->status_pembayaran);
        $this->assertSame('Dana belum masuk ke mutasi rekening resmi IEC.', $pReject->fresh()->catatan_pembayaran);

        // Owner Setujui Pembayaran -> status menjadi Terverifikasi
        $this->actingAs($owner)->post(route('owner.verifikasi-pembayaran.proses', $pApprove->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $txApprove->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertSame(PembayaranTransaksi::STATUS_TERVERIFIKASI, $txApprove->fresh()->status);
        $this->assertSame('Terverifikasi', $pApprove->fresh()->status_pembayaran);
        $this->assertSame($owner->id, (int) $txApprove->fresh()->verified_by);
    }
}
