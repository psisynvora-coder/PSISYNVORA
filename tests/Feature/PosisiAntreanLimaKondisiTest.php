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
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosisiAntreanLimaKondisiTest extends TestCase
{
    use RefreshDatabase;

    private Level $levelEl1;
    private Jadwal $jadwalSenin;
    private Jadwal $jadwalSelasa;
    private Kelas $kelasAktif;
    private User $admin;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_qa',
            'email' => 'admin_qa@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Admin',
            'is_active' => true,
        ]);
        $this->admin->assignRole('Admin');

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_qa',
            'email' => 'owner_qa@iec.test',
            'password' => Hash::make('password123'),
            'role' => 'Owner',
            'is_active' => true,
        ]);
        $this->owner->assignRole('Owner');

        $this->levelEl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ]);

        $this->jadwalSenin = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00',
            'jam_selesai' => '16:30',
            'deskripsi' => 'Senin / Rabu / Jumat (15.00 - 16.30 WITA)',
        ]);

        $this->jadwalSelasa = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu (16.30 - 18.00 WITA)',
        ]);

        $this->kelasAktif = Kelas::create([
            'level_id' => $this->levelEl1->id,
            'jadwal_id' => $this->jadwalSenin->id,
            'jenjang_pendidikan' => 'SMP',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);
    }

    private function makeStudent(string $username, string $nama, array $pOverrides = []): array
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
            'jadwal_id' => $this->jadwalSenin->id,
            'kelas_id' => $this->kelasAktif->id,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Penempatan',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ], $pOverrides));

        return [$user, $siswa, $pendaftaran];
    }

    public function test_all_ten_queue_conditions_and_multi_account_isolation(): void
    {
        $aturanService = app(AturanPembukaanService::class);
        $wlService = app(WaitingListService::class);

        // 1 & 2. Siswa baru belum membayar / menunggu penempatan -> Kondisi 1 (Belum Masuk Waiting List, tanpa nomor antrean)
        [$u1] = $this->makeStudent('qa_u1', 'Siswa Baru Belum Bayar', [
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
        ]);
        $this->actingAs($u1)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Belum Masuk Waiting List')
            ->assertSee('Menunggu Proses Pendaftaran')
            ->assertSee('Belum Masuk Antrean')
            ->assertDontSee('Nomor Antrean Waiting List')
            ->assertDontSee('Peringkat Prioritas SAW');

        // 3. Siswa memilih Opsi B -> Kondisi 2 (Daftar Minat, TANPA nomor antrean, TANPA SAW, TANPA tombol pembayaran)
        [$u3, , $p3] = $this->makeStudent('qa_u3', 'Siswa Opsi B Daftar Minat', [
            'jadwal_id' => $this->jadwalSelasa->id,
            'kelas_id' => null,
            'status_alur' => Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
        ]);
        $aturanService->processOneStepStudentScheduleChoice($p3, 'tunggu_kelas');

        $this->actingAs($u3)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Menunggu Pembukaan Kelas')
            ->assertSee('Kamu Terdaftar dalam Daftar Minat')
            ->assertSee('Terdaftar di Daftar Minat (Opsi B)')
            ->assertDontSee('Nomor Antrean Waiting List')
            ->assertDontSee('Peringkat Prioritas SAW')
            ->assertDontSee('Lanjut ke Pembayaran');

        // 4. Siswa sudah membayar & diteruskan Admin, tetapi BELUM dikonfirmasi akhir Owner -> tetap Belum Masuk Waiting List!
        [$u4, , $p4] = $this->makeStudent('qa_u4', 'Siswa Menunggu Owner');
        $wlService->assignPlacementByOwner($p4, $this->kelasAktif);
        $wlService->submitPaymentProof($p4->fresh(), 'bukti/qa-u4.jpg');
        $tx4 = PembayaranTransaksi::where('pendaftaran_id', $p4->id)->latest('id')->first();
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.proses', $p4->id), [
            'keputusan' => 'teruskan_owner',
            'transaksi_id' => $tx4->id,
        ])->assertRedirect();

        $this->actingAs($u4)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Belum Masuk Waiting List')
            ->assertSee('konfirmasi akhir penerimaan dana')
            ->assertDontSee('Nomor Antrean Waiting List');

        // 5 & 6. Siswa sudah masuk Waiting List (Owner konfirmasi), tetapi SAW BELUM dihitung -> Kondisi 3
        [$u5, , $p5] = $this->makeStudent('qa_u5', 'Siswa WL Belum SAW');
        $wlService->assignPlacementByOwner($p5, $this->kelasAktif);
        $wlService->submitPaymentProof($p5->fresh(), 'bukti/qa-u5.jpg');
        $wlService->verifyPaymentByAdmin($p5->fresh(), true);

        // Pastikan ranking SAW masih null (belum dihitung)
        WaitingList::where('pendaftaran_id', $p5->id)->update(['ranking' => null, 'skor_saw' => null]);

        $this->actingAs($u5)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Posisi Antrean Saya')
            ->assertSee('Nomor Antrean Waiting List')
            ->assertSee('#1')
            ->assertSee('Belum Dihitung')
            ->assertDontSee('Peringkat #');

        // 7 & 8. Dua siswa di Waiting List dengan ranking SAW terhitung berbeda -> Kondisi 4 (Menunggu Keputusan Owner)
        [$u7, , $p7] = $this->makeStudent('qa_u7', 'Siswa SAW Rank 1', [
            'tgl_daftar' => now()->subDays(12)->toDateString(),
        ]);
        $wlService->assignPlacementByOwner($p7, $this->kelasAktif);
        $wlService->submitPaymentProof($p7->fresh(), 'bukti/qa-u7.jpg');
        $wlService->verifyPaymentByAdmin($p7->fresh(), true);

        // Set ranking SAW aktual (u7 masuk belakangan secara nomor antrean #2, tapi prioritas SAW Peringkat #1!)
        WaitingList::where('pendaftaran_id', $p5->id)->update(['ranking' => 2, 'skor_saw' => 0.72]);
        WaitingList::where('pendaftaran_id', $p7->id)->update(['ranking' => 1, 'skor_saw' => 0.94]);

        $this->actingAs($u7)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Menunggu Penempatan')
            ->assertSee('Penempatan Kelas Sedang Diproses')
            ->assertSee('#2') // Nomor antrean masuk
            ->assertSee('Peringkat #1'); // Peringkat prioritas SAW terpisah!

        $this->actingAs($u5)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Menunggu Penempatan')
            ->assertSee('#1')
            ->assertSee('Peringkat #2');

        // 9. Siswa sudah ditempatkan oleh Owner -> Kondisi 5 (Sudah Ditempatkan + tombol Lihat Konfirmasi Kelas)
        [$u9, , $p9] = $this->makeStudent('qa_u9', 'Siswa Sudah Ditempatkan');
        $wlService->assignPlacementByOwner($p9, $this->kelasAktif);
        $wlService->submitPaymentProof($p9->fresh(), 'bukti/qa-u9.jpg');
        $wlService->verifyPaymentByAdmin($p9->fresh(), true);
        $wl9 = WaitingList::where('pendaftaran_id', $p9->id)->firstOrFail();
        $penempatanId = DB::table('penempatan_kelas')->insertGetId([
            'waiting_list_id' => $wl9->id,
            'kelas_id' => $this->kelasAktif->id,
            'tgl_penempatan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        WaitingList::where('pendaftaran_id', $p9->id)->update(['status' => 'Ditempatkan']);
        $p9->update(['status' => 'Ditempatkan', 'status_alur' => Pendaftaran::STATUS_ALUR_DITEMPATKAN]);

        $this->actingAs($u9)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Sudah Ditempatkan')
            ->assertSee('Selamat! Kamu Mendapatkan Penempatan Kelas.')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Lihat Konfirmasi Kelas')
            ->assertDontSee('Belum Masuk Antrean');

        // 10. Siswa sudah mengisi konfirmasi keikutsertaan -> tampil Sudah Dikonfirmasi (Bersedia)
        DB::table('konfirmasi_keikutsertaans')->insert([
            'penempatan_kelas_id' => $penempatanId,
            'status_konfirmasi' => 'Bersedia',
            'tgl_konfirmasi' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($u9)->get(route('siswa.posisi-antrean'))
            ->assertOk()
            ->assertSee('Sudah Ditempatkan')
            ->assertSee('Sudah Dikonfirmasi (Bersedia)');
    }
}
