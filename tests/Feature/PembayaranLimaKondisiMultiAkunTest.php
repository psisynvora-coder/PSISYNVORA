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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PembayaranLimaKondisiMultiAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_pay_test',
            'email' => 'admin_pay@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Admin',
            'is_active' => true,
        ]);
        $this->admin->assignRole('Admin');

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_pay_test',
            'email' => 'owner_pay@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Owner',
            'is_active' => true,
        ]);
        $this->owner->assignRole('Owner');

        $level = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ]);

        $jadwal = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00',
            'jam_selesai' => '16:30',
            'deskripsi' => 'Senin / Rabu / Jumat (15.00 - 16.30 WITA)',
        ]);

        $this->kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        Storage::fake('public');
        Storage::disk('public')->put('qris/qris-test.jpg', file_get_contents(public_path('images/hero-1.jpg')));
        Storage::disk('local')->put('qris/qris-test.jpg', file_get_contents(public_path('images/hero-1.jpg')));
        QrisSetting::create([
            'image_path' => 'qris/qris-test.jpg',
            'is_active' => true,
            'updated_by' => $this->owner->id,
        ]);
    }

    private function makeReadyStudent(string $username, string $nama): array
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
            'no_whatsapp' => '08123456' . random_int(1000, 9999),
            'riwayat_kursus' => 'Belum pernah kursus',
            'tgl_daftar' => now()->toDateString(),
            'whatsapp_consent' => true,
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah kursus',
            'level_id' => $this->kelas->level_id,
            'jadwal_id' => $this->kelas->jadwal_id,
            'kelas_id' => $this->kelas->id,
            'penempatan_oleh_owner' => true,
            'penempatan_at' => now(),
            'nominal_dp' => 270000,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Pembayaran DP',
            'status_pembayaran' => 'Menunggu Pembayaran',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    private function fakeProof(string $filename): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $filename,
            file_get_contents(public_path('images/hero-1.jpg'))
        );
    }

    public function test_all_five_payment_conditions_repeated_resubmission_and_multi_account_isolation(): void
    {
        [$uDpQris, , $pDpQris] = $this->makeReadyStudent('pay_dp_qris', 'Siswa DP QRIS');
        [$uLunasQris, , $pLunasQris] = $this->makeReadyStudent('pay_lunas_qris', 'Siswa Lunas QRIS');
        [$uDpTunai, , $pDpTunai] = $this->makeReadyStudent('pay_dp_tunai', 'Siswa DP Tunai');
        [$uLunasTunai, , $pLunasTunai] = $this->makeReadyStudent('pay_lunas_tunai', 'Siswa Lunas Tunai');

        // KONDISI 1: Belum Bayar — pastikan istilah baru "Pembayaran" & tidak ada "Pembayaran DP" / "Simpan Metode Saja"
        $this->actingAs($uDpQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Pembayaran Biaya Kursus')
            ->assertSee('Bayar DP')
            ->assertSee('Bayar Lunas')
            ->assertSee('Bayar dengan QRIS')
            ->assertSee('Bayar Tunai')
            ->assertSee('Nominal Pembayaran')
            ->assertSee('Kirim Bukti Pembayaran')
            ->assertDontSee('Pembayaran DP')
            ->assertDontSee('Simpan Metode Saja')
            ->assertDontSee('Bukti pembayaran perlu diperbaiki')
            ->assertDontSee('Pembayaran Terverifikasi');

        // 1. Akun DP QRIS kirim bukti pertama -> KONDISI 3 (Menunggu Verifikasi)
        $this->actingAs($uDpQris)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('bukti-1.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx1 = PembayaranTransaksi::where('pendaftaran_id', $pDpQris->id)->latest('id')->first();
        $this->assertNotNull($tx1);
        $this->assertTrue(Storage::disk('local')->exists($tx1->bukti_pembayaran));

        $this->actingAs($uDpQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Bukti pembayaran berhasil dikirim')
            ->assertDontSee('Kirim Bukti Pembayaran')
            ->assertDontSee('Kirim Ulang Bukti Pembayaran');

        // 2. Admin minta perbaikan #1 -> KONDISI 2 (Perlu Perbaikan + Alasan Admin + Form Kirim Ulang)
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pDpQris->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Bukti pertama buram dan nominal tidak terbaca.',
            'transaksi_id' => $tx1->id,
        ])->assertRedirect();

        $this->actingAs($uDpQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Perlu Perbaikan')
            ->assertSee('Bukti pembayaran perlu diperbaiki')
            ->assertSee('Bukti pertama buram dan nominal tidak terbaca.')
            ->assertSee('Kirim Ulang Bukti Pembayaran');

        // Pastikan akun lain TIDAK melihat alasan milik akun A!
        $this->actingAs($uLunasQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertDontSee('Bukti pertama buram dan nominal tidak terbaca.')
            ->assertDontSee('Bukti pembayaran perlu diperbaiki');

        // 3. Siswa kirim ulang bukti #2 (bukti #1 TIDAK boleh terhapus!)
        $this->actingAs($uDpQris)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('bukti-2.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx2 = PembayaranTransaksi::where('pendaftaran_id', $pDpQris->id)->latest('id')->first();
        $this->assertNotSame($tx1->id, $tx2->id);
        $this->assertTrue(Storage::disk('local')->exists($tx1->bukti_pembayaran));
        $this->assertTrue(Storage::disk('local')->exists($tx2->bukti_pembayaran));

        // 4. Admin minta perbaikan #2 (berulang) -> Siswa kirim ulang bukti #3
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pDpQris->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Tanggal transaksi pada bukti kedua terpotong.',
            'transaksi_id' => $tx2->id,
        ])->assertRedirect();

        $this->actingAs($uDpQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Tanggal transaksi pada bukti kedua terpotong.')
            ->assertSee('Kirim Ulang Bukti Pembayaran');

        $this->actingAs($uDpQris)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('bukti-3.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $tx3 = PembayaranTransaksi::where('pendaftaran_id', $pDpQris->id)->latest('id')->first();
        $this->assertSame(3, PembayaranTransaksi::where('pendaftaran_id', $pDpQris->id)->count());

        // 5. Admin selesaikan pemeriksaan awal -> KONDISI 4 (Menunggu Konfirmasi Owner)
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pDpQris->id), [
            'keputusan' => 'teruskan_owner',
            'catatan_pembayaran' => 'Bukti ketiga jelas dan nominal sesuai.',
            'transaksi_id' => $tx3->id,
        ])->assertRedirect();

        $this->actingAs($uDpQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi Owner')
            ->assertDontSee('Pembayaran Terverifikasi')
            ->assertDontSee('Kirim Ulang Bukti Pembayaran');

        // 6. Owner konfirmasi final -> KONDISI 5 (Pembayaran Terverifikasi + Detail + Terima Kasih, tanpa form unggah / QRIS)
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $pDpQris->id), [
            'keputusan' => 'konfirmasi',
            'catatan_pembayaran' => 'Dana masuk rekening IEC.',
            'transaksi_id' => $tx3->id,
        ])->assertRedirect();

        $this->actingAs($uDpQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Pembayaran Terverifikasi')
            ->assertSee('Bukti pembayaran Anda telah diperiksa dan dinyatakan sesuai.')
            ->assertSee('Detail Pembayaran')
            ->assertSee('Terima Kasih!')
            ->assertDontSee('QRIS Pembayaran')
            ->assertDontSee('Kirim Ulang Bukti Pembayaran');

        // 7. Akun B: Lunas via QRIS -> setelah Owner konfirmasi, tidak ada sisa biaya / tombol pelunasan
        $this->actingAs($uLunasQris)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Lunas',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('lunas-qris.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txLunas = PembayaranTransaksi::where('pendaftaran_id', $pLunasQris->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $pLunasQris->id), [
            'keputusan' => 'teruskan_owner',
            'catatan_pembayaran' => 'Lunas QRIS sesuai.',
            'transaksi_id' => $txLunas->id,
        ])->assertRedirect();

        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $pLunasQris->id), [
            'keputusan' => 'konfirmasi',
            'catatan_pembayaran' => 'Dana lunas diterima.',
            'transaksi_id' => $txLunas->id,
        ])->assertRedirect();

        $this->actingAs($uLunasQris)->get(route('siswa.pembayaran'))
            ->assertOk()
            ->assertSee('Pembayaran Terverifikasi')
            ->assertSee('Lunas')
            ->assertDontSee('Bayar Sisa Pelunasan');

        // 8. Akun C (DP Tunai) & Akun D (Lunas Tunai) tercatat terpisah dan tidak tertukar
        $this->actingAs($uDpTunai)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('dp-tunai.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->actingAs($uLunasTunai)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'Lunas',
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $this->fakeProof('lunas-tunai.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $txC = PembayaranTransaksi::where('pendaftaran_id', $pDpTunai->id)->latest('id')->first();
        $txD = PembayaranTransaksi::where('pendaftaran_id', $pLunasTunai->id)->latest('id')->first();
        $this->assertSame('DP', $txC->jenis_pembayaran);
        $this->assertSame('Tunai', $txC->metode_pembayaran);
        $this->assertSame('Lunas', $txD->jenis_pembayaran);
        $this->assertSame('Tunai', $txD->metode_pembayaran);
    }

    public function test_scenarios_15_to_20_registration_action_card_option_a_changes_and_post_payment_lock(): void
    {
        $jadwalAwal = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu (16.30 - 18.00 WITA)',
        ]);

        // Helper membuat siswa yang jadwal awalnya belum dibuka -> memilih Opsi A ke $this->kelas
        $makeOptionAStudent = function (string $username, string $nama) use ($jadwalAwal): array {
            [$user, $siswa, $pendaftaran] = $this->makeReadyStudent($username, $nama);
            $pendaftaran->update([
                'jadwal_id' => $jadwalAwal->id,
                'kelas_id' => null,
                'penempatan_oleh_owner' => false,
                'status' => 'Menunggu Pilihan Jadwal',
                'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            ]);

            // Siswa memilih Opsi A (jadwal alternatif aktif)
            $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
                'aksi_jadwal' => 'pilih_kelas',
                'kelas_id' => $this->kelas->id,
            ])->assertRedirect(route('siswa.pembayaran'));

            return [$user, $siswa, $pendaftaran->fresh()];
        };

        // 15. Siswa memilih Opsi A & belum bayar -> Kartu Tindakan Pendaftaran muncul dengan 2 tombol vertikal & tanpa duplikat
        [$u15, , $p15] = $makeOptionAStudent('opt_a_15', 'Siswa Opsi A Lanjut');
        $resp15 = $this->actingAs($u15)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Tindakan Pendaftaran')
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Jadwal alternatif tersedia')
            ->assertSee('Opsi A — Pilih jadwal aktif lain')
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee('Ubah Pilihan Pendaftaran');
        $this->assertSame(1, substr_count($resp15->getContent(), 'Lanjutkan Pembayaran'));
        $this->assertSame(0, substr_count($resp15->getContent(), 'Lanjut ke Pembayaran'));

        // 16. Siswa memilih Opsi A lalu mengubah ke Opsi B -> menunggu_pembukaan_kelas, tanpa DP, bukan Waiting List SAW
        [$u16, , $p16] = $makeOptionAStudent('opt_a_16', 'Siswa Ubah Ke B');
        $this->actingAs($u16)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect();

        $p16Fresh = $p16->fresh();
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS, $p16Fresh->status_alur);
        $this->assertFalse((bool) $p16Fresh->penempatan_oleh_owner);
        $this->assertNull($p16Fresh->kelas_id);
        $this->actingAs($u16)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Menunggu Pembukaan Kelas')
            ->assertDontSee('Lanjutkan Pembayaran')
            ->assertDontSee('Tindakan Pendaftaran');

        // 17. Siswa memilih Opsi A lalu mengubah ke Opsi C -> dibatalkan_siswa, tombol pembayaran hilang
        [$u17, , $p17] = $makeOptionAStudent('opt_a_17', 'Siswa Ubah Ke C');
        $this->actingAs($u17)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
            'alasan_pembatalan' => 'Berubah rencana',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA, $p17->fresh()->status_alur);
        $this->actingAs($u17)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Pendaftaran Dibatalkan oleh Siswa')
            ->assertDontSee('Lanjutkan Pembayaran')
            ->assertDontSee('Tindakan Pendaftaran');

        // 19. Siswa mencoba mengubah pilihan SETELAH bukti pembayaran dikirim -> DITOLAK
        [$u19, , $p19] = $makeOptionAStudent('opt_a_19', 'Siswa Sudah Kirim Bukti');
        $this->actingAs($u19)->post(route('siswa.pembayaran.submit'), [
            'jenis_pembayaran' => 'DP',
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $this->fakeProof('bukti-u19.jpg'),
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->actingAs($u19)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))
            ->assertSessionHasErrors('penawaran');
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP, $p19->fresh()->status_alur);

        // Pastikan kartu Tindakan Pendaftaran TIDAK muncul setelah bukti dikirim & hanya 1 tombol di kartu konfirmasi
        $resp19 = $this->actingAs($u19)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertDontSee('Tindakan Pendaftaran')
            ->assertDontSee('Ubah Pilihan Pendaftaran');
        $this->assertSame(1, substr_count($resp19->getContent(), 'Lanjut ke Pembayaran'));

        // 20. Siswa mencoba mengubah pilihan SETELAH pembayaran terverifikasi -> DITOLAK
        $tx19 = PembayaranTransaksi::where('pendaftaran_id', $p19->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p19->id), [
            'keputusan' => 'teruskan_owner',
            'transaksi_id' => $tx19->id,
        ])->assertRedirect();
        $this->actingAs($this->owner)->post(route('owner.verifikasi-pembayaran.proses', $p19->id), [
            'keputusan' => 'konfirmasi',
            'transaksi_id' => $tx19->id,
        ])->assertRedirect();

        $this->actingAs($u19)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'batalkan',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))
            ->assertSessionHasErrors('penawaran');
        $this->assertSame(Pendaftaran::STATUS_ALUR_WAITING_LIST, $p19->fresh()->status_alur);
    }
}
