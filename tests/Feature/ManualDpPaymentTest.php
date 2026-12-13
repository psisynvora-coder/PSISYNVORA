<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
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

class ManualDpPaymentTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private Kelas $kelasEl1;
    private Jadwal $jadwal1;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->service = new WaitingListService();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_pay',
            'email' => 'admin_pay@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $levelEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $this->kelasEl1 = Kelas::create([
            'level_id' => $levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
    }

    private function makeStudentWithRegistration(string $username, string $name, bool $assignOwner = true): array
    {
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@iec.test',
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
            'jadwal_id' => $this->jadwal1->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan',
        ]);

        if ($assignOwner) {
            $pendaftaran = $this->service->assignPlacementByOwner($pendaftaran, $this->kelasEl1);
        }

        return [$user, $pendaftaran];
    }

    public function test_1_qris_and_tunai_upload_prevents_duplicate_and_secures_proof(): void
    {
        [$student, $pendaftaran] = $this->makeStudentWithRegistration('pay_tf', 'Nadia Putri');
        [$otherStudent] = $this->makeStudentWithRegistration('pay_other', 'Siswa Lain');

        $file = UploadedFile::fake()->create('bukti-tunai.jpg', 120, 'image/jpeg');

        // Transfer method is no longer accepted for new submissions
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Transfer',
            'bukti_pembayaran' => $file,
        ])->assertSessionHasErrors('metode_pembayaran');

        // Even if someone tampers with nominal_dp in request, server ignores it and uses Rp270.000
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'nominal_dp' => 1000,
            'bukti_pembayaran' => $file,
        ])->assertRedirect('/siswa/pembayaran');

        $pendaftaran->refresh();
        $this->assertSame('Tunai', $pendaftaran->metode_pembayaran);
        $this->assertSame(270000, $pendaftaran->nominal_dp);
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $pendaftaran->status_pembayaran);
        Storage::disk('local')->assertExists($pendaftaran->bukti_pembayaran);

        // Duplicate upload blocked while waiting verification
        $file2 = UploadedFile::fake()->create('bukti2.png', 100, 'image/png');
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $file2,
        ])->assertSessionHasErrors('pembayaran');

        // TC-029: Guest redirected to login; owner student and Admin can view proof; other student gets 403
        $tx = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->latest('id')->firstOrFail();
        auth()->logout();
        $this->get('/siswa/pembayaran/bukti')->assertRedirect('/login');
        $this->get(route('admin.verifikasi-pembayaran.transaksi.bukti', $tx->id))->assertRedirect('/login');
        $this->actingAs($student)->get('/siswa/pembayaran/bukti')->assertOk();
        $this->actingAs($this->admin)->get(route('admin.verifikasi-pembayaran.transaksi.bukti', $tx->id))->assertOk();
        $this->actingAs($otherStudent)->get(route('admin.verifikasi-pembayaran.transaksi.bukti', $tx->id))->assertForbidden();
    }

    public function test_2_tunai_upload_and_3_admin_approves_enrolls_waiting_list(): void
    {
        [$student, $pendaftaran] = $this->makeStudentWithRegistration('pay_cash', 'Rama Hidayat');

        $file = UploadedFile::fake()->create('kuitansi.png', 150, 'image/png');
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $file,
        ])->assertRedirect('/siswa/pembayaran');

        $pendaftaran->refresh();
        $this->assertSame('Tunai', $pendaftaran->metode_pembayaran);
        $this->assertNull(WaitingList::where('pendaftaran_id', $pendaftaran->id)->first());

        // Admin approves payment -> automatically enrolls into waiting list (1 record)
        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $pendaftaran->id, [
            'keputusan' => 'valid',
            'catatan_pembayaran' => 'Tunai diterima dan kuitansi cocok.',
        ])->assertRedirect('/admin/verifikasi-pembayaran');

        $pendaftaran->refresh();
        $this->assertSame('Terverifikasi', $pendaftaran->status_pembayaran);
        $this->assertSame($this->admin->id, $pendaftaran->verified_by);
        $this->assertSame(1, WaitingList::where('pendaftaran_id', $pendaftaran->id)->count());

        $this->actingAs($student)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Posisi Antrean Saya')
            ->assertSee('#1')
            ->assertSee('dari 1');
    }

    public function test_4_and_5_admin_requests_revision_and_student_reuploads(): void
    {
        [$student, $pendaftaran] = $this->makeStudentWithRegistration('pay_rev', 'Siti Aminah');

        $file1 = UploadedFile::fake()->create('blur.jpg', 100, 'image/jpeg');
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $file1,
        ])->assertRedirect('/siswa/pembayaran');

        // TC-031: Keputusan perbaikan tanpa catatan atau < 5 karakter wajib ditolak
        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $pendaftaran->id, [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => '',
        ])->assertSessionHasErrors('catatan_pembayaran');

        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $pendaftaran->id, [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'abc',
        ])->assertSessionHasErrors('catatan_pembayaran');

        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $pendaftaran->id, [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Foto buram, mohon unggah ulang.',
        ])->assertRedirect('/admin/verifikasi-pembayaran');

        $pendaftaran->refresh();
        $this->assertSame('Perlu Perbaikan', $pendaftaran->status_pembayaran);
        $this->assertSame('Foto buram, mohon unggah ulang.', $pendaftaran->catatan_pembayaran);
        $this->assertNull(WaitingList::where('pendaftaran_id', $pendaftaran->id)->first());

        // Student sees Admin's note and can re-upload without redoing registration
        $this->actingAs($student)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertSee('Foto buram, mohon unggah ulang.');

        $file2 = UploadedFile::fake()->create('jelas.png', 110, 'image/png');
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $file2,
        ])->assertRedirect('/siswa/pembayaran');

        $pendaftaran->refresh();
        $this->assertSame(PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, $pendaftaran->status_pembayaran);
    }

    public function test_6_owner_not_yet_assigned_blocks_payment_upload(): void
    {
        [$student] = $this->makeStudentWithRegistration('pay_noowner', 'Taufik Rahman', false);

        $this->actingAs($student)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertSee('Pembayaran Belum Tersedia')
            ->assertSee('Menunggu Keputusan Owner');

        $file = UploadedFile::fake()->create('dp.jpg', 100, 'image/jpeg');
        $this->actingAs($student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $file,
        ])->assertSessionHasErrors('pembayaran');
    }

    public function test_admin_table_syncs_all_pre_upload_and_post_upload_states(): void
    {
        // Condition 1: Placed by Owner, has NOT selected method
        [, $pNoMethod] = $this->makeStudentWithRegistration('sync_1', 'Siswa Belum Pilih Metode');

        // Condition 2: Legacy Transfer record still renders and can be verified by Admin
        [, $pLegacyTf] = $this->makeStudentWithRegistration('sync_2', 'Siswa Legacy Transfer');
        $pLegacyTf->update([
            'metode_pembayaran' => 'Transfer',
            'bukti_pembayaran' => 'private/bukti-pembayaran/legacy.jpg',
            'status_pembayaran' => 'Menunggu Verifikasi',
        ]);
        Storage::disk('local')->put('private/bukti-pembayaran/legacy.jpg', 'fake-image');

        // Condition 3: Selected Tunai, has NOT uploaded receipt
        [$uCash, $pCashOnly] = $this->makeStudentWithRegistration('sync_3', 'Siswa Pilih Tunai');
        $this->actingAs($uCash)->post('/siswa/pembayaran/metode', [
            'metode_pembayaran' => 'Tunai',
        ])->assertRedirect('/siswa/pembayaran');

        // Verify Admin cannot approve a registration without uploaded proof
        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $pNoMethod->id, [
            'keputusan' => 'valid',
        ])->assertSessionHasErrors('verifikasi');

        // Check Admin table renders exact states including legacy Transfer & pre-upload states
        $this->actingAs($this->admin)->get('/admin/verifikasi-pembayaran')
            ->assertOk()
            ->assertSee('Siswa Belum Pilih Metode')
            ->assertSee('Belum Dipilih')
            ->assertSee('Menunggu Pembayaran')
            ->assertDontSee(route('admin.verifikasi-pembayaran.bukti', $pNoMethod->id))
            ->assertSee('Siswa Legacy Transfer')
            ->assertSee('Transfer')
            ->assertSee('Siswa Pilih Tunai')
            ->assertSee('Tunai');
        $this->assertSame('Menunggu Bukti Pembayaran', $pCashOnly->fresh()->status_pembayaran);

        // Legacy Transfer record can still be verified by Admin
        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $pLegacyTf->id, [
            'keputusan' => 'valid',
        ])->assertRedirect('/admin/verifikasi-pembayaran');
        $this->assertSame('Terverifikasi', $pLegacyTf->fresh()->status_pembayaran);

        // Unverified ones did not enter waiting list
        $this->assertNull(WaitingList::where('pendaftaran_id', $pNoMethod->id)->first());
        $this->assertNull(WaitingList::where('pendaftaran_id', $pCashOnly->id)->first());
    }
}
