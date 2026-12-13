<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PenawaranJadwal;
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

class OfferApprovalBeforeDpTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $levelEl1;
    private Jadwal $jadwal1;
    private Jadwal $jadwal2;
    private Kelas $kelas1;
    private Kelas $kelas2;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_offer_test',
            'email' => 'owner.offer@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_offer_test',
            'email' => 'admin.offer@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->levelEl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Elementary Level 1',
        ]);

        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        $this->jadwal2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30â€“18.00',
        ]);

        $this->kelas1 = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'periode_selesai' => now()->addMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        $this->kelas2 = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwal2->id,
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

    private function createRegisteredStudent(string $username, string $name): array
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
            'jadwal_id' => $this->jadwal1->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    /**
     * Skenario A, B, C, D, F, E, G:
     * Daftar -> Sebelum Owner (DP diblokir & dashboard tampil preferensi) ->
     * Owner kirim penawaran -> Sebelum setuju (DP tetap diblokir!) ->
     * Siswa setuju penawaran -> Baru bisa bayar DP & unggah bukti.
     */
    public function test_student_must_approve_owner_offer_before_paying_dp(): void
    {
        Storage::fake('local');
        [$studentUser, , $pendaftaran] = $this->createRegisteredStudent('siswa_gate_01', 'Nadia Uji');

        // A & B: Sebelum keputusan Owner -> Dashboard tampil Informasi Kelas & status Menunggu Konfirmasi Owner, tanpa tombol Lihat Pembayaran
        $dashBeforeOwner = $this->actingAs($studentUser)->get(route('siswa.dashboard'));
        $dashBeforeOwner->assertOk();
        $dashBeforeOwner->assertSee('Informasi Kelas');
        $dashBeforeOwner->assertSee('Menunggu Konfirmasi Owner');
        $dashBeforeOwner->assertDontSee('Lihat Pembayaran');

        // B: Coba bayar DP sebelum ada penawaran Owner -> ditolak backend
        $this->actingAs($studentUser)->post(route('siswa.pembayaran.submit'), [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti1.jpg', 120, 'image/jpeg'),
        ])->assertSessionHasErrors('pembayaran');
        $this->assertNull($pendaftaran->fresh()->bukti_pembayaran);

        // C: Owner kirim penawaran kelas ke-1
        $this->actingAs($this->owner)->post(route('owner.penawaran.kirim', $pendaftaran->id), [
            'kelas_id' => $this->kelas1->id,
        ])->assertRedirect(route('owner.dashboard'));

        $offer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $offer->status_penawaran);

        // D: Siswa belum menyetujui penawaran -> Dashboard tampil Perlu Tindakan & penawaran di Penawaran Jadwal tanpa Lihat Pembayaran
        $dashPendingOffer = $this->actingAs($studentUser)->get(route('siswa.dashboard'));
        $dashPendingOffer->assertOk();
        $dashPendingOffer->assertSee('Perlu Tindakan');
        $dashPendingOffer->assertSee('Lihat Penawaran Jadwal');
        $dashPendingOffer->assertDontSee('Lihat Pembayaran');
        $this->actingAs($studentUser)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Elementary')
            ->assertSee('Level 1');

        // F: Siswa mencoba pilih metode & kirim bukti DP SEBELUM menyetujui penawaran -> DITOLAK backend!
        $this->actingAs($studentUser)->post(route('siswa.pembayaran.metode'), [
            'metode_pembayaran' => 'Tunai',
        ])->assertSessionHasErrors('pembayaran');

        $this->actingAs($studentUser)->post(route('siswa.pembayaran.submit'), [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti2.jpg', 120, 'image/jpeg'),
        ])->assertSessionHasErrors('pembayaran');
        $this->assertNull($pendaftaran->fresh()->bukti_pembayaran);

        // E: Siswa menyetujui penawaran kelas
        $this->actingAs($studentUser)->post(route('siswa.penawaran-jadwal.terima', $offer->id))
            ->assertRedirect(route('siswa.pembayaran'));

        $offer->refresh();
        $pendaftaran->refresh();
        $this->assertSame(PenawaranJadwal::STATUS_DITERIMA, $offer->status_penawaran);
        $this->assertNotNull($offer->responded_at);
        $this->assertSame('Menunggu Pembayaran DP', $pendaftaran->status);

        // Dashboard sekarang menampilkan Menunggu Pembayaran & tombol Lihat Pembayaran
        $dashApproved = $this->actingAs($studentUser)->get(route('siswa.dashboard'));
        $dashApproved->assertOk();
        $dashApproved->assertSee('Menunggu Pembayaran');
        $dashApproved->assertSee('Lihat Pembayaran');

        // G: Setelah menyetujui penawaran, siswa dapat mengirim bukti pembayaran DP
        $this->actingAs($studentUser)->post(route('siswa.pembayaran.submit'), [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti_valid.jpg', 120, 'image/jpeg'),
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $pendaftaran->refresh();
        $this->assertNotNull($pendaftaran->bukti_pembayaran);
        $this->assertSame('Menunggu Pemeriksaan Admin', $pendaftaran->status_pembayaran);
        $this->assertSame('Menunggu Pemeriksaan Admin', $pendaftaran->status);
    }

    /**
     * Skenario H & I:
     * Owner membatalkan / mengganti penawaran ->
     * Siswa mencoba menyetujui penawaran lama atau membayar DP dengan persetujuan lama -> DITOLAK backend!
     */
    public function test_cancelled_or_superseded_offer_cannot_be_approved_or_used_for_dp(): void
    {
        Storage::fake('local');
        [$studentUser, , $pendaftaran] = $this->createRegisteredStudent('siswa_gate_02', 'Rafi Uji');
        $service = new WaitingListService();

        // Owner kirim penawaran ke-1
        $offer1 = $service->sendScheduleOfferByOwner($pendaftaran, $this->kelas1, $this->owner->id);

        // H: Owner membatalkan penawaran ke-1
        $this->actingAs($this->owner)->post(route('owner.penawaran.batalkan', $offer1->id), [
            'alasan' => 'Jadwal kelas sedang disesuaikan ulang',
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertSame(PenawaranJadwal::STATUS_DIBATALKAN, $offer1->fresh()->status_penawaran);
        $this->assertSame('Menunggu Keputusan Owner', $pendaftaran->fresh()->status);

        // I: Siswa mencoba menyetujui penawaran ke-1 yang sudah dibatalkan -> DITOLAK backend
        $this->actingAs($studentUser)->post(route('siswa.penawaran-jadwal.terima', $offer1->id))
            ->assertSessionHasErrors('penawaran');

        // I: Siswa mencoba membayar DP setelah penawaran dibatalkan -> DITOLAK backend
        $this->actingAs($studentUser)->post(route('siswa.pembayaran.submit'), [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti_batal.jpg', 120, 'image/jpeg'),
        ])->assertSessionHasErrors('pembayaran');
        $this->assertNull($pendaftaran->fresh()->bukti_pembayaran);

        // Owner kirim penawaran ke-2 -> siswa setujui -> lalu Owner batalkan sebelum siswa bayar DP -> pembayaran DP tetap DITOLAK!
        $offer2 = $service->sendScheduleOfferByOwner($pendaftaran->fresh(), $this->kelas2, $this->owner->id);
        $service->acceptScheduleOfferByStudent($offer2);
        $service->cancelScheduleOfferByOwner($offer2, 'Perubahan jadwal guru');

        $this->actingAs($studentUser)->post(route('siswa.pembayaran.submit'), [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti_stale.jpg', 120, 'image/jpeg'),
        ])->assertSessionHasErrors('pembayaran');
        $this->assertNull($pendaftaran->fresh()->bukti_pembayaran);
    }
}
