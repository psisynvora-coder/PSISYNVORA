<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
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

class ManualQrisPaymentTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private User $owner;
    private User $student;
    private Pendaftaran $pendaftaran;
    private Kelas $kelasEl1;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->service = new WaitingListService();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->admin = User::create([
            'name' => 'Admin QRIS',
            'username' => 'admin_qris',
            'email' => 'admin_qris@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->owner = User::create([
            'name' => 'Owner QRIS',
            'username' => 'owner_qris',
            'email' => 'owner_qris@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->student = User::create([
            'name' => 'Laila Sari',
            'username' => 'laila_qris',
            'email' => 'laila_qris@iec.test',
            'no_whatsapp' => '081277778888',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $this->student->assignRole('Siswa');

        $lvl = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jdw = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $this->kelasEl1 = Kelas::create([
            'level_id' => $lvl->id,
            'jadwal_id' => $jdw->id,
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $siswa = Siswa::create([
            'user_id' => $this->student->id,
            'nama' => 'Laila Sari',
            'no_whatsapp' => '081277778888',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'jadwal_id' => $jdw->id,
            'tgl_daftar' => now(),
            'status' => 'Pendaftaran Berhasil',
        ]);

        // Owner offers schedule & student accepts -> DP bill unlocked
        $offer = $this->service->sendScheduleOfferByOwner($this->pendaftaran, $this->kelasEl1, $this->owner->id);
        $this->service->acceptScheduleOfferByStudent($offer);
    }

    public function test_all_twelve_manual_qris_payment_and_management_scenarios(): void
    {
        // 1. QRIS belum diunggah -> Student sees unavailable message; Owner sees Belum Tersedia
        $this->actingAs($this->owner)->get('/owner/pengaturan-qris')
            ->assertOk()
            ->assertSee('Belum Tersedia');

        $this->actingAs($this->student)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertSee('QRIS belum tersedia.');

        // RBAC: Siswa & Admin cannot manage QRIS settings (Owner financial control)
        $this->actingAs($this->student)->get('/owner/pengaturan-qris')->assertForbidden();
        $this->actingAs($this->admin)->get('/owner/pengaturan-qris')->assertForbidden();

        // 2 & 3. Owner uploads official QRIS photo -> stored in Laravel Storage & displayed proportionally
        $qrisFile1 = UploadedFile::fake()->create('qris-iec-1.jpg', 200, 'image/jpeg');
        $this->actingAs($this->owner)->post('/owner/pengaturan-qris', [
            'qris_image' => $qrisFile1,
        ])->assertRedirect('/owner/pengaturan-qris');

        $setting = QrisSetting::current();
        $this->assertNotNull($setting);
        $this->assertTrue($setting->is_active);
        $oldPath = $setting->image_path;
        Storage::disk('public')->assertExists($oldPath);

        // 4. Student can view QRIS image & proportional object-fit: contain
        $this->actingAs($this->student)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertSee('object-fit: contain')
            ->assertSee('QRIS Resmi International English Course (IEC)');
        $this->actingAs($this->student)->get('/qris/gambar')->assertOk();

        // 5 & 12. Student uploads QRIS payment proof -> Menunggu Verifikasi, NOT in waiting list yet
        $proof1 = UploadedFile::fake()->create('bukti-qris-1.png', 120, 'image/png');
        $this->actingAs($this->student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $proof1,
        ])->assertRedirect('/siswa/pembayaran');

        $this->pendaftaran->refresh();
        $this->assertSame('QRIS', $this->pendaftaran->metode_pembayaran);
        $this->assertSame('Menunggu Verifikasi', $this->pendaftaran->status_pembayaran);
        $this->assertNull(WaitingList::where('pendaftaran_id', $this->pendaftaran->id)->first());

        // 6. Admin can view uploaded proof
        $this->actingAs($this->admin)->get('/admin/verifikasi-pembayaran/' . $this->pendaftaran->id . '/bukti')->assertOk();

        // 8. Admin rejects payment proof -> student sees reason & still NOT in waiting list
        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $this->pendaftaran->id, [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Nominal tidak terbaca pada tangkapan layar QRIS.',
        ])->assertRedirect('/admin/verifikasi-pembayaran');

        $this->assertSame('Perlu Perbaikan', $this->pendaftaran->fresh()->status_pembayaran);
        $this->assertNull(WaitingList::where('pendaftaran_id', $this->pendaftaran->id)->first());

        // 9. Student re-uploads corrected QRIS proof
        $proof2 = UploadedFile::fake()->create('bukti-qris-2.jpg', 130, 'image/jpeg');
        $this->actingAs($this->student)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'QRIS',
            'bukti_pembayaran' => $proof2,
        ])->assertRedirect('/siswa/pembayaran');

        // 7. Admin approves payment -> Terverifikasi & student enters official waiting list
        $this->actingAs($this->admin)->post('/admin/verifikasi-pembayaran/' . $this->pendaftaran->id, [
            'keputusan' => 'valid',
            'catatan_pembayaran' => 'Dana QRIS sudah masuk ke rekening BSI IEC.',
        ])->assertRedirect('/admin/verifikasi-pembayaran');

        $this->assertSame('Terverifikasi', $this->pendaftaran->fresh()->status_pembayaran);
        $this->assertSame(1, WaitingList::where('pendaftaran_id', $this->pendaftaran->id)->count());

        // Owner sees verified financial summary & transaction history in /owner/laporan
        $this->actingAs($this->owner)->get('/owner/laporan')
            ->assertOk()
            ->assertSee('Total Pemasukan Terverifikasi')
            ->assertSee('Laila Sari');

        // 10. Owner replaces QRIS image -> old image deleted safely, new image stored
        $qrisFile2 = UploadedFile::fake()->create('qris-iec-2.png', 210, 'image/png');
        $this->actingAs($this->owner)->post('/owner/pengaturan-qris', [
            'qris_image' => $qrisFile2,
        ])->assertRedirect('/owner/pengaturan-qris');

        $setting->refresh();
        $this->assertNotSame($oldPath, $setting->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($setting->image_path);

        // 11. Owner deactivates QRIS -> student gets 404 on /qris/gambar, Owner can still preview
        $this->actingAs($this->owner)->post('/owner/pengaturan-qris/toggle')
            ->assertRedirect('/owner/pengaturan-qris');

        $this->assertFalse($setting->fresh()->is_active);
        $this->actingAs($this->student)->get('/qris/gambar')->assertNotFound();
        $this->actingAs($this->owner)->get('/qris/gambar')->assertOk();
    }
}
