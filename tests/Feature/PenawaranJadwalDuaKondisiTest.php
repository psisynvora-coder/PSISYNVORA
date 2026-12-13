<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PenawaranJadwalDuaKondisiTest extends TestCase
{
    use RefreshDatabase;

    private Level $levelEl1;
    private Level $levelInt1;
    private Jadwal $jadwalSenin;
    private Jadwal $jadwalSelasa;
    private Jadwal $jadwalJumat;
    private Kelas $kelasEl1SeninAktif;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);

        $this->levelEl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ]);

        $this->levelInt1 = Level::create([
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
        ]);

        $this->jadwalSenin = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Senin / Rabu / Jumat (16.30 - 18.00 WITA)',
        ]);

        $this->jadwalSelasa = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu (16.30 - 18.00 WITA)',
        ]);

        $this->jadwalJumat = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:30',
            'deskripsi' => 'Senin / Rabu / Jumat (19.00 - 20.30 WITA)',
        ]);

        $this->kelasEl1SeninAktif = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwalSenin->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function createStudent(string $username, string $nama, array $pOverrides = []): array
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

        $pendaftaran = Pendaftaran::create(array_merge([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah kursus',
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwalSelasa->id,
            'kelas_id' => null,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Pilihan Jadwal',
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
        ], $pOverrides));

        return [$user, $siswa, $pendaftaran];
    }

    public function test_all_eight_student_account_conditions_on_penawaran_jadwal(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        // Tambahkan kelas penuh (13/13) & kelas berjalan >= 2 bulan untuk memastikan keduanya TIDAK dianggap tersedia
        Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwalJumat->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Mr Doni',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // 1 & 3. Siswa jadwal awal belum tersedia, tetapi ada jadwal alternatif aktif (Senin 16:30)
        [$u1, , $p1] = $this->createStudent('pj_u1', 'Andi Belum Tersedia', [
            'jadwal_id' => $this->jadwalSelasa->id,
            'batas_waktu_pilihan_at' => now()->addHours(24),
        ]);

        $this->actingAs($u1)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Andi Belum Tersedia')
            ->assertSee('Belum Dibuka')
            ->assertSee('Jadwal pilihan awal belum tersedia')
            ->assertSee('Opsi A — Menerima Jadwal Alternatif dari Owner')
            ->assertSee('Senin / Rabu / Jumat')
            ->assertSee('Terima Jadwal dan Konfirmasi Keikutsertaan')
            ->assertSee('Tetap Tunggu Jadwal Pilihan Saya')
            ->assertSee('Batalkan Pendaftaran')
            ->assertDontSee('19:00') // Kelas penuh 13/13 tidak boleh tampil!
            ->assertDontSee('Kabar baik! Jadwal pilihanmu sudah tersedia.');

        // Pilih Opsi A -> redirect ke Pembayaran DP & status menunggu_dp
        $this->actingAs($u1)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $this->kelasEl1SeninAktif->id,
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p1->fresh()->status_alur);
        $this->assertNull(WaitingList::where('pendaftaran_id', $p1->id)->first());

        // 2. Siswa jadwal awal TERSEDIA (Senin 16:30 sudah dibuka Owner & < 13 & < 2 bulan) -> Kondisi 2 tanpa Opsi A/B/C!
        [$u2, , $p2] = $this->createStudent('pj_u2', 'Bela Jadwal Tersedia', [
            'jadwal_id' => $this->jadwalSenin->id,
        ]);

        $this->actingAs($u2)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Bela Jadwal Tersedia')
            ->assertSee('Jadwal Tersedia')
            ->assertSee('Kabar baik! Jadwal pilihanmu sudah tersedia.')
            ->assertSee('Jadwal pilihan awalmu sudah dibuka. Silakan konfirmasi jadwal untuk melanjutkan proses pendaftaran.')
            ->assertSee('Konfirmasi Jadwal')
            ->assertDontSee('Opsi A — Menerima Jadwal Alternatif dari Owner')
            ->assertDontSee('Jadwal pilihan awal belum tersedia');

        // Konfirmasi Jadwal -> simpan konfirmasi, arahkan ke Pembayaran DP, belum masuk Waiting List
        $this->actingAs($u2)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $this->kelasEl1SeninAktif->id,
        ])->assertRedirect(route('siswa.pembayaran'));

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p2->fresh()->status_alur);
        $this->assertNull(WaitingList::where('pendaftaran_id', $p2->id)->first());

        // 4. Siswa TIDAK memiliki jadwal alternatif (level Intermediate 1 belum punya kelas aktif) -> Opsi A tidak ditampilkan, B & C tampil!
        [$u4] = $this->createStudent('pj_u4', 'Citra Tanpa Alternatif', [
            'level_id' => $this->levelInt1->id,
            'jadwal_id' => $this->jadwalSelasa->id,
            'jenjang_pendidikan' => 'SMA',
        ]);

        $this->actingAs($u4)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Citra Tanpa Alternatif')
            ->assertSee('Jadwal pilihan awal belum tersedia')
            ->assertDontSee('Opsi A — Menerima Jadwal Alternatif dari Owner')
            ->assertDontSee('Terima Jadwal dan Konfirmasi Keikutsertaan')
            ->assertSee('Tetap Tunggu Jadwal Pilihan Saya')
            ->assertSee('Batalkan Pendaftaran');

        // 5. Siswa memilih Opsi B -> Daftar Minat (menunggu_pembukaan_kelas), bukan Waiting List, tanpa DP
        [$u5, , $p5] = $this->createStudent('pj_u5', 'Dodi Opsi B', [
            'jadwal_id' => $this->jadwalSelasa->id,
        ]);
        $aturanService->processOneStepStudentScheduleChoice($p5, 'tunggu_kelas');

        $this->actingAs($u5)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Dodi Opsi B')
            ->assertSee('Menunggu Pembukaan Kelas')
            ->assertSee('belum perlu bayar DP');
        $this->assertNull(WaitingList::where('pendaftaran_id', $p5->id)->where('status', 'Menunggu')->first());

        // 6. Siswa memilih Opsi C -> Dibatalkan, tampil Daftar Baru
        [$u6, , $p6] = $this->createStudent('pj_u6', 'Eka Opsi C', [
            'jadwal_id' => $this->jadwalSelasa->id,
        ]);
        $aturanService->processOneStepStudentScheduleChoice($p6, 'batalkan', null, 'Berhalangan');

        $this->actingAs($u6)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Eka Opsi C')
            ->assertSee('Dibatalkan oleh Siswa')
            ->assertSee('Daftar Baru');

        // 7. Siswa sudah mengonfirmasi jadwal (u2) -> tidak tampil Opsi A/B/C lagi, tampil Lanjut Pembayaran DP
        $this->actingAs($u2)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Bela Jadwal Tersedia')
            ->assertSee('Lanjut ke Pembayaran')
            ->assertDontSee('Opsi A — Menerima Jadwal Alternatif dari Owner')
            ->assertDontSee('Konfirmasi Jadwal');

        // 8. Siswa sudah membayar DP -> tampil status pemeriksaan bukti pembayaran & tidak tercampur akun lain
        [$u8, , $p8] = $this->createStudent('pj_u8', 'Fani Sudah DP', [
            'jadwal_id' => $this->jadwalSenin->id,
        ]);
        $wlService->assignPlacementByOwner($p8, $this->kelasEl1SeninAktif);
        $wlService->submitPaymentProof($p8->fresh(), 'bukti/dp-fani.jpg');

        $this->actingAs($u8)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Fani Sudah DP')
            ->assertSee('Bukti pembayaran sedang diperiksa Admin IEC')
            ->assertDontSee('Bela Jadwal Tersedia')
            ->assertDontSee('Opsi A — Menerima Jadwal Alternatif dari Owner');
    }
}
