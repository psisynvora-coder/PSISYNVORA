<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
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

class KonfirmasiButtonStateTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Kelas $kelas;
    private Jadwal $jadwal;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_konf_btn',
            'email' => 'owner.konf@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_konf_btn',
            'email' => 'admin.konf@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $level = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 2',
            'deskripsi' => 'Elementary Level 2',
        ]);

        $this->jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sen/Rab/Jum 16.30â€“18.00',
        ]);

        $this->kelas = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $this->jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'periode_selesai' => now()->addMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);
    }

    public function test_konfirmasi_page_navigation_buttons_adapt_dynamically_to_all_database_states(): void
    {
        $service = new WaitingListService();

        $user = User::create([
            'name' => 'ALYA PUTRI',
            'username' => 'alya_konf_test',
            'email' => 'alya.konf@gmail.com',
            'no_whatsapp' => '082150132205',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'ALYA PUTRI',
            'no_whatsapp' => '082150132205',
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
            'jadwal_id' => $this->jadwal->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        // 2. Menunggu penawaran Owner -> tampil info status penawaran, bukan tombol waiting list
        $this->actingAs($user)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Status Penawaran:')
            ->assertSee('Lihat Status Penawaran')
            ->assertDontSee('Lihat Status Waiting List');

        // 3. Owner sudah memberikan penawaran -> tombol Lihat Penawaran Kelas
        $offer = $service->sendScheduleOfferByOwner($pendaftaran, $this->kelas, $this->owner->id);
        $this->actingAs($user)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Lihat Penawaran Kelas')
            ->assertSee(route('siswa.penawaran-jadwal'), false)
            ->assertDontSee('Lihat Status Waiting List');

        // 4. Siswa menyetujui penawaran tetapi belum bayar DP -> tombol Lanjut Pembayaran DP
        $service->acceptScheduleOfferByStudent($offer);
        $this->actingAs($user)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Lanjut Pembayaran DP')
            ->assertSee(route('siswa.pembayaran'), false)
            ->assertDontSee('Lihat Status Waiting List');

        // 1 & 5. DP diverifikasi & resmi menunggu antrean -> tampil Lihat Status Waiting List & Lihat Informasi Kelas
        $service->submitPaymentProof($pendaftaran->fresh(), 'private/bukti-pembayaran/test.jpg', 'Tunai');
        $service->verifyPaymentByAdmin($pendaftaran->fresh(), true, 'Valid', $this->admin->id);

        $this->actingAs($user)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Lihat Status Waiting List')
            ->assertSee('Lihat Informasi Kelas');

        // 6. Sudah ditempatkan & dikonfirmasi Bersedia -> tampil Lihat Informasi Kelas & TIDAK ADA Lihat Status Waiting List
        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $penempatanId = DB::table('penempatan_kelas')->insertGetId([
            'waiting_list_id' => $wl->id,
            'kelas_id' => $this->kelas->id,
            'tgl_penempatan' => now()->toDateString(),
            'status' => 'Ditempatkan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $wl->update(['status' => 'Ditempatkan']);
        $pendaftaran->update(['status' => 'Ditempatkan']);

        DB::table('konfirmasi_keikutsertaans')->insert([
            'penempatan_kelas_id' => $penempatanId,
            'status_konfirmasi' => 'Bersedia',
            'tgl_konfirmasi' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->get(route('siswa.konfirmasi'))
            ->assertOk()
            ->assertSee('Sudah Dikonfirmasi')
            ->assertSee('Bersedia')
            ->assertSee('Lihat Informasi Kelas')
            ->assertSee(route('siswa.informasi-kelas'), false)
            ->assertDontSee('Lihat Status Waiting List');
    }
}
