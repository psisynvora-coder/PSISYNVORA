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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KonfirmasiKeikutsertaanEmpatKondisiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_kf',
            'email' => 'admin_kf@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Admin',
            'is_active' => true,
        ]);
        $this->admin->assignRole('Admin');

        $level = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ]);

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

    private function makeStudent(string $username, string $nama): array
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
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Pembayaran DP',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_all_four_confirmation_conditions_and_no_duplicate_submission(): void
    {
        $wlService = app(WaitingListService::class);

        // KONDISI 1: Belum tersedia (pembayaran belum diverifikasi & belum ditempatkan)
        [$u1, , $p1] = $this->makeStudent('kf_u1', 'Siswa Belum Tersedia');
        $wlService->assignPlacementByOwner($p1, $this->kelas);
        $this->actingAs($u1)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Konfirmasi Belum Tersedia')
            ->assertSee('Lihat Status Pembayaran')
            ->assertSee('Perjalanan Pendaftaran')
            ->assertSee('Informasi Penting')
            ->assertDontSee('Penempatan Kelas Kamu Sudah Tersedia!')
            ->assertDontSee('name="status_konfirmasi"', false);

        // KONDISI 3: Pembayaran Perlu Perbaikan -> arahkan ke Pembayaran, tanpa tombol konfirmasi
        [$u3, , $p3] = $this->makeStudent('kf_u3', 'Siswa Revisi Bayar');
        $wlService->assignPlacementByOwner($p3, $this->kelas);
        $wlService->submitPaymentProof($p3->fresh(), 'bukti/kf-u3.jpg');
        $tx3 = PembayaranTransaksi::where('pendaftaran_id', $p3->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p3->id), [
            'keputusan' => 'perbaikan',
            'catatan_pembayaran' => 'Foto buram.',
            'transaksi_id' => $tx3->id,
        ])->assertRedirect();

        $this->actingAs($u3)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Pembayaran Perlu Perbaikan')
            ->assertSee('Konfirmasi Belum Tersedia')
            ->assertSee('Buka Halaman Pembayaran')
            ->assertDontSee('name="status_konfirmasi"', false);

        // KONDISI 2: Siap dikonfirmasi (Owner sudah menempatkan & pembayaran terverifikasi)
        [$u2, , $p2] = $this->makeStudent('kf_u2', 'Siswa Siap Konfirmasi');
        $wlService->assignPlacementByOwner($p2, $this->kelas);
        $wlService->submitPaymentProof($p2->fresh(), 'bukti/kf-u2.jpg');
        $wlService->verifyPaymentByAdmin($p2->fresh(), true);
        $wl2 = WaitingList::where('pendaftaran_id', $p2->id)->firstOrFail();

        $penempatanId = DB::table('penempatan_kelas')->insertGetId([
            'waiting_list_id' => $wl2->id,
            'kelas_id' => $this->kelas->id,
            'tgl_penempatan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $wl2->update(['status' => 'Ditempatkan']);
        $p2->update(['status' => 'Ditempatkan', 'status_alur' => Pendaftaran::STATUS_ALUR_DITEMPATKAN]);

        $respReady = $this->actingAs($u2)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi Siswa')
            ->assertSee('Penempatan Kelas Kamu Sudah Tersedia!')
            ->assertSee('Elementary')
            ->assertSee('Level 1')
            ->assertSee('Senin/Rabu/Jumat')
            ->assertSee('data-confirm-title="Konfirmasi Keikutsertaan"', false);
        $this->assertSame(1, substr_count($respReady->getContent(), 'name="status_konfirmasi"'));

        // Submit Konfirmasi -> KONDISI 4: Berhasil Dikonfirmasi
        $this->actingAs($u2)->post(route('siswa.konfirmasi.submit'), [
            'status_konfirmasi' => 'Bersedia',
        ])->assertRedirect(route('siswa.konfirmasi'));

        $this->actingAs($u2)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Berhasil Dikonfirmasi')
            ->assertSee('Selamat! Kamu Resmi Terdaftar di Kelas IEC.')
            ->assertSee('Tanggal Konfirmasi:')
            ->assertDontSee('name="status_konfirmasi"', false);

        // Anti konfirmasi ganda: submit ulang tidak membuat baris ke-2
        $this->actingAs($u2)->post(route('siswa.konfirmasi.submit'), [
            'status_konfirmasi' => 'Bersedia',
        ])->assertRedirect(route('siswa.konfirmasi'));

        $this->assertSame(1, DB::table('konfirmasi_keikutsertaans')->where('penempatan_kelas_id', $penempatanId)->count());
    }
}
