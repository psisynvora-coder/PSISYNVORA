<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiswaDashboardKonsistensiAkunTest extends TestCase
{
    use RefreshDatabase;

    private Level $levelElementary1;
    private Level $levelIntermediate2;
    private Jadwal $jadwalSeninRabu;
    private Jadwal $jadwalSelasaKamis;
    private Kelas $kelasAktif;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);

        $this->levelElementary1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ]);

        $this->levelIntermediate2 = Level::create([
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 2',
        ]);

        $this->jadwalSeninRabu = Jadwal::create([
            'hari' => 'Senin & Rabu',
            'jam_mulai' => '16:00',
            'jam_selesai' => '17:30',
            'deskripsi' => 'Senin & Rabu (16.00 - 17.30 WITA)',
        ]);

        $this->jadwalSelasaKamis = Jadwal::create([
            'hari' => 'Selasa & Kamis',
            'jam_mulai' => '16:00',
            'jam_selesai' => '17:30',
            'deskripsi' => 'Selasa & Kamis (16.00 - 17.30 WITA)',
        ]);

        $this->kelasAktif = Kelas::create([
            'level_id' => $this->levelElementary1->id,
            'jadwal_id' => $this->jadwalSeninRabu->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function makeStudent(string $username, string $nama, array $pendaftaranOverrides = [], string $pengalaman = 'Belum pernah kursus'): array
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
            'riwayat_kursus' => $pengalaman,
            'tgl_daftar' => now()->toDateString(),
            'whatsapp_consent' => true,
        ]);

        $pendaftaran = Pendaftaran::create(array_merge([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => $pengalaman,
            'level_id' => $this->levelElementary1->id,
            'jadwal_id' => $this->jadwalSeninRabu->id,
            'kelas_id' => $this->kelasAktif->id,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Konfirmasi Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ], $pendaftaranOverrides));

        return [$user, $siswa, $pendaftaran];
    }

    public function test_seven_distinct_student_accounts_render_accurate_dashboard_states(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        // 1. Belum pernah kursus & jadwal tersedia (menunggu konfirmasi Owner)
        [$u1] = $this->makeStudent('siswa_baru_1', 'Nadia Awal', [
            'status' => 'Menunggu Konfirmasi Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ], 'Belum pernah kursus');

        $this->actingAs($u1)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Nadia Awal')
            ->assertSee('Selamat datang di International English Course (IEC).')
            ->assertSee('Jenjang SMP')
            ->assertSee('Menunggu Konfirmasi Owner')
            ->assertSee('Informasi Kelas')
            ->assertSee('Otomatis')
            ->assertSee('Elementary')
            ->assertSee('Level 1')
            ->assertSee('Perjalanan Pendaftaran')
            ->assertSee('Akses Cepat')
            ->assertSee('Pilih Kelas')
            ->assertSee('Bayar DP')
            ->assertSee('Antrean')
            ->assertSee('Ditempatkan')
            ->assertSee('Konfirmasi');

        // 2. Pernah kursus & menunggu keputusan Owner (bukan Otomatis & tidak boleh default Elementary Level 1)
        [$u2] = $this->makeStudent('siswa_pernah_2', 'Rafi Pernah', [
            'level_id' => null,
            'kelas_id' => null,
            'status' => 'Menunggu Tes Penempatan',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ], 'Pernah kursus');

        $this->actingAs($u2)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Rafi Pernah')
            ->assertSee('Menunggu Tes Penempatan')
            ->assertSee('Belum ditentukan')
            ->assertDontSee('Elementary')
            ->assertDontSee('sd-badge-soft">Otomatis<', false);

        // 3. Sudah mendapatkan penawaran jadwal (Perlu Tindakan + Lihat Penawaran Jadwal + batas waktu)
        [$u3] = $this->makeStudent('siswa_offer_3', 'Siti Penawaran', [
            'jadwal_id' => $this->jadwalSelasaKamis->id,
            'kelas_id' => null,
            'status' => 'Menunggu Pilihan Jadwal',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
            'batas_waktu_pilihan_at' => now()->addHours(36),
        ], 'Belum pernah kursus');

        $this->actingAs($u3)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Perlu Tindakan')
            ->assertSee('Jadwal pilihan awal belum tersedia')
            ->assertSee('Silakan lihat penawaran jadwal untuk menentukan langkah selanjutnya.')
            ->assertSee('Batas waktu:')
            ->assertSee('Lihat Penawaran Jadwal');

        // 4. Memilih Opsi B (Menunggu Pembukaan Kelas tanpa DP, menu DP & Antrean tersembunyi)
        [$u4, , $p4] = $this->makeStudent('siswa_opsib_4', 'Dina Opsi B', [
            'jadwal_id' => $this->jadwalSelasaKamis->id,
            'kelas_id' => null,
            'status' => 'Menunggu Pilihan Jadwal',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
        ]);
        $aturanService->processOneStepStudentScheduleChoice($p4, 'tunggu_kelas');

        $this->actingAs($u4)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Pembukaan Kelas')
            ->assertSee('Kelas pilihanmu belum dibuka. Kamu belum perlu bayar DP. Kami akan mengabari lewat WhatsApp dan Notifikasi.')
            ->assertDontSee(route('siswa.pembayaran'), false)
            ->assertDontSee(route('siswa.posisi-antrean'), false);

        // 5. Memilih Opsi C (Dibatalkan oleh Siswa + Daftar Baru)
        [$u5, , $p5] = $this->makeStudent('siswa_opsic_5', 'Reno Opsi C', [
            'jadwal_id' => $this->jadwalSelasaKamis->id,
            'kelas_id' => null,
            'status' => 'Menunggu Pilihan Jadwal',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
        ]);
        $aturanService->processOneStepStudentScheduleChoice($p5, 'batalkan', null, 'Bentrok les');

        $this->actingAs($u5)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Dibatalkan oleh Siswa')
            ->assertSee('Daftar Baru');

        // 6. Sudah bayar DP, menunggu verifikasi (belum masuk Waiting List)
        [$u6, , $p6] = $this->makeStudent('siswa_dp_6', 'Bima Bayar DP', [
            'status' => 'Menunggu Pembayaran DP',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
        ]);
        $wlService->assignPlacementByOwner($p6, $this->kelasAktif);
        $wlService->submitPaymentProof($p6->fresh(), 'bukti/dp-bima.jpg');

        $this->actingAs($u6)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi Pembayaran')
            ->assertDontSee('Posisi Waiting List:');

        // 7. Sudah diverifikasi & resmi masuk Waiting List (termasuk badge Ditetapkan Owner untuk pernah kursus)
        [$u7, , $p7] = $this->makeStudent('siswa_wl_7', 'Lala Waiting List', [
            'level_id' => $this->levelIntermediate2->id,
            'kelas_id' => null,
            'status' => 'Menunggu Tes Penempatan',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ], 'Pernah kursus');

        $kelasInt2 = Kelas::create([
            'level_id' => $this->levelIntermediate2->id,
            'jadwal_id' => $this->jadwalSeninRabu->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Mr Anton',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
        $wlService->assignPlacementByOwner($p7, $kelasInt2);
        $wlService->submitPaymentProof($p7->fresh(), 'bukti/dp-lala.jpg');
        $wlService->verifyPaymentByAdmin($p7->fresh(), true);

        $this->actingAs($u7)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('DP Terverifikasi')
            ->assertSee('Ditetapkan Owner')
            ->assertSee('Intermediate')
            ->assertSee('Level 2')
            ->assertSee('Posisi Waiting List: 1 dari 1')
            ->assertDontSee('Elementary');
    }
}
