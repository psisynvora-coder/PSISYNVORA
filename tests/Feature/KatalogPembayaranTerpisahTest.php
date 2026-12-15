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

class KatalogPembayaranTerpisahTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_four_categories_bill_pendaftaran_and_kursus_bulanan_separately_and_sync_owner_laporan(): void
    {
        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $owner = User::create([
            'name' => 'Owner Test',
            'username' => 'owner_katalog_test',
            'email' => 'owner.katalog@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $owner->assignRole('Owner');

        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin_katalog_test',
            'email' => 'admin.katalog@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $admin->assignRole('Admin');

        $jadwal = Jadwal::create([
            'hari' => 'Senin,Rabu,Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        $catalog = [
            ['jenis' => 'Children', 'jenjang' => 'SD', 'daftar' => 265000, 'bulanan' => 205000],
            ['jenis' => 'Elementary', 'jenjang' => 'SMA', 'daftar' => 270000, 'bulanan' => 210000],
            ['jenis' => 'Intermediate', 'jenjang' => 'SMA', 'daftar' => 275000, 'bulanan' => 215000],
            ['jenis' => 'Conversation', 'jenjang' => 'Umum', 'daftar' => 295000, 'bulanan' => 220000],
        ];

        $service = app(WaitingListService::class);
        $expectedPendaftaranTotal = 0;
        $expectedBulananTotal = 0;

        foreach ($catalog as $idx => $item) {
            $level = Level::create([
                'jenis_kelas' => $item['jenis'],
                'nama_level' => 'Level 1',
            ]);

            $kelas = Kelas::create([
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'jenjang_pendidikan' => Kelas::normalizeJenjangGroup($item['jenjang']),
                'kuota' => 13,
                'jumlah_siswa' => 0,
                'status' => 'Dibuka',
                'periode_mulai' => now()->toDateString(),
            ]);

            $user = User::create([
                'name' => 'Siswa ' . $item['jenis'],
                'username' => 'siswa_kat_' . $idx,
                'email' => 'siswa.kat.' . $idx . '@iec.test',
                'no_whatsapp' => '08123456000' . $idx,
                'status' => 'aktif',
                'password' => Hash::make('Siswa@123'),
            ]);
            $user->assignRole('Siswa');

            $siswa = Siswa::create([
                'user_id' => $user->id,
                'nama' => 'Siswa ' . $item['jenis'],
                'no_whatsapp' => '08123456000' . $idx,
                'jenjang_pendidikan' => $item['jenjang'],
                'riwayat_kursus' => 'Belum pernah',
                'tgl_daftar' => now()->toDateString(),
                'status' => 'Menunggu',
                'whatsapp_consent' => true,
            ]);

            $pendaftaran = Pendaftaran::create([
                'siswa_id' => $siswa->id,
                'jenjang_pendidikan' => $item['jenjang'],
                'riwayat_kursus' => 'Belum pernah',
                'level_id' => $level->id,
                'jadwal_id' => $jadwal->id,
                'kelas_id' => $kelas->id,
                'penempatan_oleh_owner' => true,
                'penempatan_at' => now(),
                'nominal_dp' => $item['daftar'],
                'tgl_daftar' => now(),
                'status' => 'Menunggu Pembayaran DP',
                'status_pembayaran' => 'Belum Bayar',
                'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
            ]);

            // 1. Tagihan awal HANYA Biaya Pendaftaran (tidak digabung dengan kursus bulanan)
            $summaryAwal = $service->getPaymentSummary($pendaftaran);
            $this->assertSame($item['daftar'], $summaryAwal['biaya_pendaftaran']);
            $this->assertSame($item['bulanan'], $summaryAwal['biaya_kursus_bulanan']);
            $this->assertSame($item['daftar'], $summaryAwal['total_biaya']);
            $this->assertSame($item['daftar'], $summaryAwal['sisa_tagihan']);

            // 2. Siswa bayar Biaya Pendaftaran -> Admin verifikasi
            $service->submitPaymentProof($pendaftaran, 'private/bukti-pembayaran/daftar_' . $idx . '.jpg', 'QRIS', PembayaranTransaksi::JENIS_PENDAFTARAN);
            $txDaftar = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->latest('id')->firstOrFail();
            $this->assertSame(PembayaranTransaksi::JENIS_PENDAFTARAN, $txDaftar->jenis_pembayaran);
            $this->assertSame($item['daftar'], (int) $txDaftar->nominal);

            $service->verifyPaymentByAdmin($pendaftaran, true, 'Sesuai', $admin->id, $txDaftar->id);
            $expectedPendaftaranTotal += $item['daftar'];

            // 3. Biaya Pendaftaran tidak boleh dibayar dua kali
            try {
                $service->submitPaymentProof($pendaftaran->fresh(), 'private/bukti-pembayaran/dup_' . $idx . '.jpg', 'QRIS', PembayaranTransaksi::JENIS_PENDAFTARAN);
                $this->fail('Seharusnya menolak pembayaran Pendaftaran kedua kali.');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('sudah terverifikasi', $e->getMessage());
            }

            // 4. Siswa bayar Kursus Bulanan secara terpisah -> Admin verifikasi
            $service->submitPaymentProof($pendaftaran->fresh(), 'private/bukti-pembayaran/bulan1_' . $idx . '.jpg', 'Tunai', PembayaranTransaksi::JENIS_KURSUS_BULANAN);
            $txBulan1 = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->latest('id')->firstOrFail();
            $this->assertSame(PembayaranTransaksi::JENIS_KURSUS_BULANAN, $txBulan1->jenis_pembayaran);
            $this->assertSame($item['bulanan'], (int) $txBulan1->nominal);

            $service->verifyPaymentByAdmin($pendaftaran->fresh(), true, 'Bulan 1 lunas', $admin->id, $txBulan1->id);
            $expectedBulananTotal += $item['bulanan'];

            $summaryAkhir = $service->getPaymentSummary($pendaftaran->fresh());
            $this->assertTrue($summaryAkhir['has_verified_pendaftaran']);
            $this->assertSame(1, $summaryAkhir['monthly_verified_count']);
            $this->assertSame($item['bulanan'], $summaryAkhir['monthly_verified_total']);
        }

        // 5. Laporan Owner membedakan Penerimaan Pendaftaran, Kursus Bulanan, dan Total Terverifikasi
        $resLaporan = $this->actingAs($owner)->get(route('owner.laporan'));
        $resLaporan->assertOk();
        $resLaporan->assertSee('Biaya Pendaftaran');
        $resLaporan->assertSee('Kursus Bulanan');
        $resLaporan->assertSee('Rp ' . number_format($expectedPendaftaranTotal, 0, ',', '.'));
        $resLaporan->assertSee('Rp ' . number_format($expectedBulananTotal, 0, ',', '.'));
        $resLaporan->assertSee('Rp ' . number_format($expectedPendaftaranTotal + $expectedBulananTotal, 0, ',', '.'));
    }
}
