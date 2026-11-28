<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
    }

    /**
     * TC-005: Pendaftaran valid menyimpan status awal "Menunggu Penempatan Owner" dan mengarahkan ke /buat-akun.
     */
    public function test_tc005_valid_registration_saves_menunggu_penempatan_owner_and_redirects_to_buat_akun(): void
    {
        $response = $this->post('/pendaftaran', [
            'nama_lengkap' => 'Ayu Lestari',
            'no_whatsapp' => '081234567891',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ]);

        $response->assertRedirect('/buat-akun');
        $response->assertSessionHas('registered_siswa_id');

        $siswa = Siswa::where('nama', 'Ayu Lestari')->firstOrFail();
        $pendaftaran = Pendaftaran::where('siswa_id', $siswa->id)->firstOrFail();

        $this->assertSame('Menunggu Penempatan Owner', $pendaftaran->status);
        $this->assertFalse((bool) $pendaftaran->penempatan_oleh_owner);
        $this->assertSame('Belum Bayar', $pendaftaran->status_pembayaran);
    }

    /**
     * TC-009: Buat akun dengan username + password + konfirmasi; username ganda ditolak;
     * akun terhubung ke data pendaftaran dan otomatis login ke /siswa/dashboard.
     */
    public function test_tc009_buat_akun_links_siswa_auto_logins_and_rejects_duplicate_username(): void
    {
        // Buat satu user existing untuk uji duplikat username
        $existing = User::create([
            'name' => 'Sudah Ada',
            'username' => 'ayu_existing',
            'status' => 'aktif',
            'password' => Hash::make('Password123'),
        ]);
        $existing->assignRole('Siswa');

        // Registrasi calon siswa
        $this->post('/pendaftaran', [
            'nama_lengkap' => 'Ayu Lestari',
            'no_whatsapp' => '081234567892',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect('/buat-akun');

        $siswa = Siswa::where('nama', 'Ayu Lestari')->firstOrFail();

        // Username ganda ditolak
        $this->post('/buat-akun', [
            'username' => 'ayu_existing',
            'email' => 'ayu.lestari@iec.test',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertSessionHasErrors('username');

        // Buat akun valid -> terhubung ke siswa & otomatis login ke /siswa/dashboard
        $this->post('/buat-akun', [
            'username' => 'ayu_lestari09',
            'email' => 'ayu.lestari@iec.test',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertRedirect('/siswa/dashboard');

        $newUser = User::where('username', 'ayu_lestari09')->firstOrFail();
        $this->assertAuthenticatedAs($newUser);
        $this->assertTrue($newUser->hasRole('Siswa'));
        $this->assertSame($newUser->id, (int) $siswa->fresh()->user_id);
    }

    /**
     * TC-011 & TC-013: Login salah ditolak dengan pesan "Username atau password salah.",
     * peran tidak sesuai ditolak, akun tidak aktif ditolak, dan logout mengakhiri sesi.
     */
    public function test_tc011_and_tc013_login_validation_role_mismatch_inactive_and_logout(): void
    {
        $siswaUser = User::create([
            'name' => 'Siswa Aktif',
            'username' => 'siswa_aktif',
            'status' => 'aktif',
            'password' => Hash::make('Benar123'),
        ]);
        $siswaUser->assignRole('Siswa');

        $inactiveUser = User::create([
            'name' => 'Siswa Nonaktif',
            'username' => 'siswa_nonaktif',
            'status' => 'nonaktif',
            'password' => Hash::make('Benar123'),
        ]);
        $inactiveUser->assignRole('Siswa');

        // 1. Password salah -> pesan persis "Username atau password salah."
        $this->post('/login', [
            'username' => 'siswa_aktif',
            'password' => 'Salah999',
            'role' => 'siswa',
        ])->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        $this->assertGuest();

        // 2. Peran yang dipilih tidak sesuai -> ditolak
        $this->post('/login', [
            'username' => 'siswa_aktif',
            'password' => 'Benar123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertGuest();

        // 3. Akun tidak aktif -> ditolak
        $this->post('/login', [
            'username' => 'siswa_nonaktif',
            'password' => 'Benar123',
            'role' => 'siswa',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // 4. Login valid -> masuk /siswa/dashboard lalu logout mengakhiri sesi
        $this->post('/login', [
            'username' => 'siswa_aktif',
            'password' => 'Benar123',
            'role' => 'siswa',
        ])->assertRedirect('/siswa/dashboard');
        $this->assertAuthenticatedAs($siswaUser);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/siswa/dashboard')->assertRedirect('/login');
    }

    /**
     * TC-012: Pengguna tidak bisa membuka dashboard peran lain (HTTP 403).
     */
    public function test_tc012_cross_role_dashboard_access_returns_403(): void
    {
        $siswa = User::create([
            'name' => 'Siswa RBAC',
            'username' => 'rbac_siswa',
            'status' => 'aktif',
            'password' => Hash::make('Pass1234'),
        ]);
        $siswa->assignRole('Siswa');

        $admin = User::create([
            'name' => 'Admin RBAC',
            'username' => 'rbac_admin',
            'status' => 'aktif',
            'password' => Hash::make('Pass1234'),
        ]);
        $admin->assignRole('Admin');

        $owner = User::create([
            'name' => 'Owner RBAC',
            'username' => 'rbac_owner',
            'status' => 'aktif',
            'password' => Hash::make('Pass1234'),
        ]);
        $owner->assignRole('Owner');

        $this->actingAs($siswa)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($siswa)->get('/owner/dashboard')->assertForbidden();

        $this->actingAs($admin)->get('/owner/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/siswa/dashboard')->assertForbidden();

        $this->actingAs($owner)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($owner)->get('/siswa/dashboard')->assertForbidden();
    }
}
