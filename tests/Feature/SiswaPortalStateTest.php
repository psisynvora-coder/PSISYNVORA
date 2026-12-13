<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Notifikasi;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiswaPortalStateTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private Level $levelEl1;
    private Jadwal $jadwal1;
    private Kelas $kelasEl1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();
        Role::firstOrCreate(['name' => 'Siswa']);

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

        $this->kelasEl1 = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
    }

    private function makeStudentUser(string $username, string $name): User
    {
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => '081234567890',
            'status' => 'aktif',
            'password' => Hash::make('Password@123'),
        ]);
        $user->assignRole('Siswa');

        return $user;
    }

    private function makeRegistration(User $user, string $status = 'Pendaftaran Berhasil'): Pendaftaran
    {
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $user->name,
            'no_whatsapp' => $user->no_whatsapp,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        return Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $this->jadwal1->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => $status,
        ]);
    }

    public function test_1_new_account_without_registration(): void
    {
        $user = $this->makeStudentUser('s01', 'Aisyah Putri');

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Halo, Aisyah Putri!')
            ->assertSee('Selamat datang di International English Course (IEC).')
            ->assertSee('Perlu Tindakan')
            ->assertSee('Lengkapi formulir pendaftaran terlebih dahulu')
            ->assertSee('Belum ditentukan');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Belum Masuk Antrean')
            ->assertDontSee('Pendaftar di depan Anda')
            ->assertDontSee('iec-bar-track-sm');
    }

    public function test_2_registered_without_owner_placement(): void
    {
        $user = $this->makeStudentUser('s02', 'Budi Santoso');
        $this->makeRegistration($user, 'Menunggu Penempatan');

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi Owner')
            ->assertSee('Pendaftaranmu sedang diproses Owner IEC')
            ->assertSee('Belum ditentukan');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Belum Masuk Antrean')
            ->assertSee('Menunggu Proses Pendaftaran')
            ->assertDontSee('Pendaftar di depan Anda');
    }

    public function test_3_owner_assigned_placement_but_student_unpaid(): void
    {
        $user = $this->makeStudentUser('s03', 'Citra Lestari');
        $pendaftaran = $this->makeRegistration($user);

        $this->service->assignPlacementByOwner($pendaftaran, $this->kelasEl1);

        $this->assertNull(WaitingList::where('pendaftaran_id', $pendaftaran->id)->first());

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Lanjutkan pembayaran biaya kursus')
            ->assertSee('Elementary')
            ->assertSee('Level 1');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Belum Masuk Antrean')
            ->assertSee('Lanjut ke Pembayaran');

        $this->actingAs($user)->get('/siswa/notifikasi')
            ->assertOk()
            ->assertSee('Penempatan kelas Anda telah ditentukan: Elementary Level 1')
            ->assertDontSee('resmi masuk waiting list');
    }

    public function test_4_student_uploaded_payment_awaiting_admin_verification(): void
    {
        $user = $this->makeStudentUser('s04', 'Dedi Pratama');
        $pendaftaran = $this->makeRegistration($user);

        $this->service->assignPlacementByOwner($pendaftaran, $this->kelasEl1);
        $this->service->submitPaymentProof($pendaftaran->fresh(), 'bukti/dp-dedi.jpg');

        $this->assertNull(WaitingList::where('pendaftaran_id', $pendaftaran->id)->first());

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Menunggu Verifikasi Pembayaran')
            ->assertSee('Bukti pembayaran Anda sedang diperiksa oleh Admin IEC.');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Belum Masuk Antrean')
            ->assertSee('Bukti pembayaranmu sedang diperiksa oleh Admin IEC.');
    }

    public function test_5_payment_rejected_or_needs_revision(): void
    {
        $user = $this->makeStudentUser('s05', 'Eka Rahma');
        $pendaftaran = $this->makeRegistration($user);

        $this->service->assignPlacementByOwner($pendaftaran, $this->kelasEl1);
        $this->service->submitPaymentProof($pendaftaran->fresh(), 'bukti/dp-eka.jpg');
        $this->service->verifyPaymentByAdmin($pendaftaran->fresh(), false, 'Nominal kurang.');

        $this->assertNull(WaitingList::where('pendaftaran_id', $pendaftaran->id)->first());

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Perlu Perbaikan Pembayaran')
            ->assertSee('Bukti pembayaranmu perlu diperbaiki')
            ->assertSee('Lihat Pembayaran');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Belum Masuk Antrean')
            ->assertSee('Bukti pembayaranmu memerlukan perbaikan.');
    }

    public function test_6_payment_verified_but_owner_placement_not_yet_determined(): void
    {
        $user = $this->makeStudentUser('s06', 'Farhan Akbar');
        $pendaftaran = $this->makeRegistration($user);

        // Aturan IEC: pengiriman bukti pembayaran wajib ditolak jika Owner belum menetapkan penawaran & penempatan
        $rejected = false;
        try {
            $this->service->submitPaymentProof($pendaftaran, 'bukti/dp-farhan.jpg');
        } catch (\InvalidArgumentException $e) {
            $rejected = true;
            $this->assertStringContainsString('Owner IEC belum memberikan penawaran kelas dan jadwal', $e->getMessage());
        }
        $this->assertTrue($rejected, 'Pengiriman bukti pembayaran sebelum penempatan Owner wajib ditolak.');

        // Must NOT be enrolled in waiting list and status_pembayaran remains Belum Bayar
        $this->assertNull(WaitingList::where('pendaftaran_id', $pendaftaran->id)->first());
        $this->assertSame('Belum Bayar', $pendaftaran->fresh()->status_pembayaran);

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi Owner')
            ->assertSee('Pendaftaranmu sedang diproses Owner IEC')
            ->assertSee('Belum ditentukan');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Belum Masuk Antrean');

        $this->actingAs($user)->get('/siswa/notifikasi')
            ->assertOk()
            ->assertDontSee('resmi masuk waiting list');
    }

    public function test_7_both_prerequisites_met_enrolls_once_and_notifies(): void
    {
        $user = $this->makeStudentUser('s07', 'Gita Amelia');
        $pendaftaran = $this->makeRegistration($user);

        $this->service->assignPlacementByOwner($pendaftaran, $this->kelasEl1);
        $this->service->submitPaymentProof($pendaftaran->fresh(), 'bukti/dp-gita.jpg');
        $this->service->verifyPaymentByAdmin($pendaftaran->fresh(), true);

        // Calling tryEnrollWaitingList again must NOT create duplicate rows or duplicate notifications
        $this->service->tryEnrollWaitingList($pendaftaran->fresh());

        $this->assertSame(1, WaitingList::where('pendaftaran_id', $pendaftaran->id)->count());
        $this->assertSame(
            1,
            Notifikasi::where('siswa_id', $pendaftaran->siswa_id)
                ->where('pesan', 'Anda telah resmi masuk waiting list IEC. Silakan periksa posisi antrean Anda.')
                ->count()
        );

        $this->actingAs($user)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('DP Terverifikasi')
            ->assertSee('Kamu resmi berada di Waiting List')
            ->assertSee('Posisi Waiting List: 1 dari 1');

        $this->actingAs($user)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Menunggu dalam Waiting List');

        $this->actingAs($user)->get('/siswa/notifikasi')
            ->assertOk()
            ->assertSee('Anda telah resmi masuk waiting list IEC. Silakan periksa posisi antrean Anda.')
            ->assertSee('Belum dibaca');
    }

    public function test_8_and_9_saw_ranking_position_and_update_notification(): void
    {
        $userA = $this->makeStudentUser('s08', 'Hendra Wijaya');
        $userB = $this->makeStudentUser('s09', 'Indah Sari');

        // User A registered earlier, User B registered later
        $pA = $this->makeRegistration($userA);
        $this->service->assignPlacementByOwner($pA, $this->kelasEl1);
        $this->service->submitPaymentProof($pA->fresh(), 'bukti/a.jpg');
        $this->service->verifyPaymentByAdmin($pA->fresh(), true);
        $wlA = WaitingList::where('pendaftaran_id', $pA->id)->firstOrFail();

        $pB = $this->makeRegistration($userB);
        $this->service->assignPlacementByOwner($pB, $this->kelasEl1);
        $this->service->submitPaymentProof($pB->fresh(), 'bukti/b.jpg');
        $this->service->verifyPaymentByAdmin($pB->fresh(), true);
        $wlB = WaitingList::where('pendaftaran_id', $pB->id)->firstOrFail();

        // Initial SAW ranking: User B ranks #1 despite registering later, User A ranks #2
        $this->service->applySawRankings([
            $wlB->id => ['skor_saw' => 0.92, 'ranking' => 1],
            $wlA->id => ['skor_saw' => 0.78, 'ranking' => 2],
        ]);

        $this->actingAs($userB)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Peringkat #1')
            ->assertSee('#2')
            ->assertSee('dari 2')
            ->assertSee('0 pendaftar di depan')
            ->assertSee('1 setelah Anda')
            ->assertSee('Elementary')
            ->assertSee('Level 1')
            ->assertSee('Senin/Rabu/Jumat')
            ->assertDontSee('Hendra Wijaya');

        $this->actingAs($userA)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Peringkat #2')
            ->assertSee('#1')
            ->assertSee('dari 2')
            ->assertSee('1 pendaftar di depan')
            ->assertSee('0 setelah Anda')
            ->assertDontSee('Indah Sari');

        // SAW ranking updated: User A moves to #1, User B moves to #2 -> triggers position update notification
        $this->service->applySawRankings([
            $wlA->id => ['skor_saw' => 0.95, 'ranking' => 1],
            $wlB->id => ['skor_saw' => 0.88, 'ranking' => 2],
        ]);

        $this->actingAs($userA)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Peringkat #1')
            ->assertSee('dari 2');

        $this->actingAs($userA)->get('/siswa/notifikasi')
            ->assertOk()
            ->assertSee('Posisi antrean Anda telah diperbarui. Silakan periksa posisi terbaru.');

        $this->actingAs($userB)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('Peringkat #2')
            ->assertSee('dari 2');
    }
}
