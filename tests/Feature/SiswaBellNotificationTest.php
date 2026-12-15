<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiswaBellNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_sidebar_has_no_notifikasi_menu_and_header_bell_shows_and_marks_read(): void
    {
        Role::firstOrCreate(['name' => 'Siswa']);

        $user = User::create([
            'name' => 'Alya Bell',
            'username' => 'alya_bell_test',
            'email' => 'alya.bell@gmail.com',
            'no_whatsapp' => '081234567890',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Alya Bell',
            'no_whatsapp' => '081234567890',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $n1 = Notifikasi::create([
            'siswa_id' => $siswa->id,
            'jenis_notifikasi' => 'Penempatan',
            'judul' => 'Penawaran penempatan kelas',
            'pesan' => 'Owner IEC telah mengirimkan penawaran kelas.',
            'tanggal_kirim' => now()->subMinutes(10),
            'status_baca' => false,
        ]);

        $n2 = Notifikasi::create([
            'siswa_id' => $siswa->id,
            'jenis_notifikasi' => 'Pendaftaran',
            'judul' => 'Pembayaran DP terverifikasi',
            'pesan' => 'Pembayaran DP Anda telah diverifikasi Admin.',
            'tanggal_kirim' => now()->subMinutes(5),
            'status_baca' => false,
        ]);

        // 1. Dashboard Siswa menampilkan ikon lonceng + badge "2 belum dibaca" + daftar kedua notifikasi
        //    dan TIDAK memiliki menu Notifikasi di sidebar
        $res = $this->actingAs($user)->get(route('siswa.dashboard'));
        $res->assertOk();
        $res->assertSee('iecNotifBellBtn');
        $res->assertSee('2 belum dibaca');
        $res->assertSee('Penawaran penempatan kelas');
        $res->assertSee('Pembayaran DP terverifikasi');
        $res->assertDontSee('<div class="iec-sidebar-group">Notifikasi</div>', false);

        // 2. Tandai 1 notifikasi sebagai dibaca -> status_baca berubah true & badge turun jadi 1 belum dibaca
        $this->actingAs($user)->post(route('siswa.notifikasi.baca', $n1->id))
            ->assertRedirect();

        $this->assertTrue((bool) $n1->fresh()->status_baca);

        $resAfter = $this->actingAs($user)->get(route('siswa.dashboard'));
        $resAfter->assertOk();
        $resAfter->assertSee('1 belum dibaca');

        // 3. Halaman lengkap /siswa/notifikasi tetap berfungsi normal
        $this->actingAs($user)->get(route('siswa.notifikasi'))
            ->assertOk()
            ->assertSee('Penawaran penempatan kelas')
            ->assertSee('Pembayaran DP terverifikasi');
    }

    public function test_admin_sidebar_has_no_riwayat_notifikasi_and_header_bell_links_to_riwayat_whatsapp(): void
    {
        Role::firstOrCreate(['name' => 'Admin']);

        $admin = User::create([
            'name' => 'Admin Bell',
            'username' => 'admin_bell_test',
            'email' => 'admin.bell@gmail.com',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $admin->assignRole('Admin');

        $res = $this->actingAs($admin)->get(route('admin.dashboard'));
        $res->assertOk();
        $res->assertSee('iecNotifBellBtn');
        $res->assertSee('Lihat Semua Notifikasi');
        $res->assertSee('Riwayat WhatsApp');
        $res->assertSee(route('admin.riwayat-whatsapp'), false);
        $res->assertDontSee('<div class="iec-sidebar-group">Notifikasi</div>', false);
        $res->assertDontSee('<span>Riwayat Notifikasi</span>', false);

        // Halaman Riwayat WhatsApp Admin tetap utuh dan dapat diakses
        $this->actingAs($admin)->get(route('admin.riwayat-whatsapp'))
            ->assertOk();
    }

    public function test_stale_offer_notification_is_hidden_when_no_active_offer_exists_and_duplicates_are_collapsed(): void
    {
        Role::firstOrCreate(['name' => 'Siswa']);

        $user = User::create([
            'name' => 'Ulfa Sync',
            'username' => 'ulfa_sync_test',
            'email' => 'ulfa.sync@gmail.com',
            'no_whatsapp' => '081234567891',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => 'Ulfa Sync',
            'no_whatsapp' => '081234567891',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Penawaran Jadwal',
        ]);

        $jadwal = \App\Models\Jadwal::create([
            'hari' => 'Selasa,Kamis,Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Sel/Kam/Sab 19.00–20.30',
        ]);

        \App\Models\Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penawaran Jadwal',
        ]);

        // Dua notifikasi lama yang mengklaim penawaran alternatif tersedia padahal tidak ada penawaran aktif
        Notifikasi::create([
            'siswa_id' => $siswa->id,
            'jenis_notifikasi' => 'Penempatan',
            'judul' => 'Penawaran Jadwal Alternatif Tersedia',
            'pesan' => 'Owner IEC telah menetapkan hasil tes Anda pada Elementary Level 2. Jadwal pilihan awal saat ini Belum Dibuka.',
            'tanggal_kirim' => now()->subMinutes(10),
            'status_baca' => false,
        ]);
        Notifikasi::create([
            'siswa_id' => $siswa->id,
            'jenis_notifikasi' => 'Penempatan',
            'judul' => 'Penawaran Jadwal Alternatif Tersedia',
            'pesan' => 'Owner IEC telah menetapkan hasil tes Anda pada Elementary Level 2. Jadwal pilihan awal saat ini Belum Dibuka.',
            'tanggal_kirim' => now()->subMinutes(5),
            'status_baca' => false,
        ]);

        // Satu notifikasi valid yang memang sesuai status (bukan klaim penawaran aktif)
        Notifikasi::create([
            'siswa_id' => $siswa->id,
            'jenis_notifikasi' => 'Pendaftaran',
            'judul' => 'Pendaftaran diterima',
            'pesan' => 'Data pendaftaran Anda telah diterima sistem IEC.',
            'tanggal_kirim' => now()->subMinutes(2),
            'status_baca' => false,
        ]);

        // Header bell dan halaman /siswa/notifikasi harus sinkron: tidak menampilkan klaim penawaran palsu
        $resPenawaran = $this->actingAs($user)->get(route('siswa.penawaran-jadwal'));
        $resPenawaran->assertOk();
        $resPenawaran->assertDontSee('Penawaran Jadwal Alternatif Tersedia');
        $resPenawaran->assertSee('1 belum dibaca');
        $resPenawaran->assertSee('Pendaftaran diterima');

        $resNotif = $this->actingAs($user)->get(route('siswa.notifikasi'));
        $resNotif->assertOk();
        $resNotif->assertDontSee('Penawaran Jadwal Alternatif Tersedia');
        $resNotif->assertSee('Pendaftaran diterima');
    }
}
