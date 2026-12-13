<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FullIecLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_end_to_end_iec_lifecycle_across_siswa_owner_and_admin(): void
    {
        Storage::fake('local');

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        $owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_e2e',
            'email' => 'owner_e2e@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $owner->assignRole('Owner');

        $admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_e2e',
            'email' => 'admin_e2e@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $admin->assignRole('Admin');

        $levelEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $kelas = Kelas::create([
            'level_id' => $levelEl1->id,
            'jadwal_id' => $jadwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Kesediaan Mengikuti Kelas Berjalan', 'jenis' => 'Benefit', 'bobot' => 0.25]);

        // 1. Public Registration
        $this->post('/pendaftaran', [
            'nama_lengkap' => 'Salsabila Rahman',
            'no_whatsapp' => '081234567899',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Senin / Rabu / Jumat',
            'pilihan_waktu' => '15.00–16.30',
        ])->assertRedirect('/buat-akun');

        // 2. Account Creation linked to registered Siswa
        $this->post('/buat-akun', [
            'username' => 'salsabila01',
            'email' => 'salsabila01@iec.test',
            'password' => 'Siswa@123',
            'password_confirmation' => 'Siswa@123',
        ])->assertRedirect('/siswa/dashboard');

        $studentUser = User::where('username', 'salsabila01')->firstOrFail();
        $pendaftaran = Pendaftaran::firstOrFail();

        // 3. Synchronized pre-placement state across Siswa, Admin, Owner
        $this->actingAs($studentUser)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Halo, Salsabila Rahman!')
            ->assertSee('Menunggu Penentuan Kelas')
            ->assertSee('Belum ditentukan');

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('calonSiswaCount', 1)
            ->assertViewHas('menungguProsesPenempatanCount', 1)
            ->assertViewHas('waitingListCount', 0);

        $this->actingAs($owner)->get('/owner/dashboard')
            ->assertOk()
            ->assertViewHas('menungguOwnerCount', 1)
            ->assertSee('Salsabila Rahman');

        // RBAC check: Admin cannot assign Owner placement
        $this->actingAs($admin)->post('/owner/penempatan/' . $pendaftaran->id, [
            'kelas_id' => $kelas->id,
        ])->assertForbidden();

        // 4. Owner assigns placement -> exits pending Owner list & unlocks DP bill
        $this->actingAs($owner)->post('/owner/penempatan/' . $pendaftaran->id, [
            'kelas_id' => $kelas->id,
        ])->assertRedirect('/owner/dashboard');

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('menungguProsesPenempatanCount', 0)
            ->assertViewHas('waitingListCount', 0)
            ->assertSee('1 siswa baru ditetapkan Owner dan menunggu pembayaran DP.');

        // Student sees Bootstrap placement toast with Bayar DP and Tandai dibaca buttons
        $this->actingAs($studentUser)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Penempatan kelas ditentukan')
            ->assertSee('Bayar DP')
            ->assertSee('Tandai dibaca');

        $this->actingAs($studentUser)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertSee('Rp 270.000');

        // 5. Student uploads DP proof
        $proof = UploadedFile::fake()->create('dp-salsa.jpg', 120, 'image/jpeg');
        $this->actingAs($studentUser)->post('/siswa/pembayaran', [
            'metode_pembayaran' => 'Tunai',
            'bukti_pembayaran' => $proof,
        ])->assertRedirect('/siswa/pembayaran');

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('menungguVerifikasiCount', 1)
            ->assertViewHas('waitingListCount', 0);

        // 6. Admin verifies payment -> enters waiting list officially
        $this->actingAs($admin)->post('/admin/verifikasi-pembayaran/' . $pendaftaran->id, [
            'keputusan' => 'valid',
        ])->assertRedirect('/admin/verifikasi-pembayaran');

        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('menungguVerifikasiCount', 0)
            ->assertViewHas('waitingListCount', 1);

        $this->actingAs($studentUser)->get('/siswa/posisi-antrean')
            ->assertOk()
            ->assertSee('1 dari 1');

        // 7. Admin computes SAW ranking
        $this->actingAs($admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $kelas->id,
        ])->assertRedirect('/admin/proses-saw?kelas_id=' . $kelas->id);

        $this->assertSame(1, (int) $wl->fresh()->ranking);

        // 8. Admin places student following SAW rank
        $this->actingAs($admin)->post('/admin/penempatan-siswa/' . $wl->id)
            ->assertRedirect('/admin/penempatan-siswa?kelas_id=' . $kelas->id);

        $this->assertSame(6, (int) $kelas->fresh()->jumlah_siswa);

        // 9. Student confirms attendance
        $this->actingAs($studentUser)->post('/siswa/konfirmasi', [
            'status_konfirmasi' => 'Bersedia',
        ])->assertRedirect('/siswa/konfirmasi');

        $this->actingAs($studentUser)->get('/siswa/dashboard')
            ->assertOk()
            ->assertSee('Sudah dikonfirmasi');

        $this->actingAs($studentUser)->get('/siswa/status-waiting-list')
            ->assertOk()
            ->assertSee('Sudah Dikonfirmasi');
    }

    public function test_owner_placement_button_succeeds_without_unknown_column_kelas_id_error(): void
    {
        Role::firstOrCreate(['name' => 'Owner']);
        $owner = User::create([
            'name' => 'Owner Test',
            'username' => 'owner_col',
            'email' => 'owner_col@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $owner->assignRole('Owner');

        $lvl = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $jdw = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);
        $kelas = Kelas::create([
            'level_id' => $lvl->id,
            'jadwal_id' => $jdw->id,
            'jenjang_pendidikan' => 'SD',
            'kuota' => 13,
            'jumlah_siswa' => 2,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Simulate pre-migration schema without kelas_id / penempatan_oleh_owner
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        \Illuminate\Support\Facades\Schema::drop('pendaftarans');
        \Illuminate\Support\Facades\Schema::create('pendaftarans', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id');
            $table->string('jenjang_pendidikan', 30);
            $table->string('riwayat_kursus', 30);
            $table->foreignId('level_id')->nullable();
            $table->foreignId('jadwal_id');
            $table->timestamp('tgl_daftar')->useCurrent();
            $table->string('status', 30)->default('Menunggu');
            $table->timestamps();
        });
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

        $siswa1 = \App\Models\Siswa::create([
            'nama' => 'Siswa Target',
            'no_whatsapp' => '081299990001',
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p1 = Pendaftaran::create([
            'siswa_id' => $siswa1->id,
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $jdw->id,
            'tgl_daftar' => now(),
            'status' => 'Pendaftaran Berhasil',
        ]);

        $siswa2 = \App\Models\Siswa::create([
            'nama' => 'Siswa Lain Tidak Berubah',
            'no_whatsapp' => '081299990002',
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p2 = Pendaftaran::create([
            'siswa_id' => $siswa2->id,
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $jdw->id,
            'tgl_daftar' => now(),
            'status' => 'Pendaftaran Berhasil',
        ]);

        // Owner clicks Tetapkan -> succeeds without SQLSTATE[42S22]
        $this->actingAs($owner)->post('/owner/penempatan/' . $p1->id, [
            'kelas_id' => $kelas->id,
        ])->assertRedirect('/owner/dashboard');

        $p1->refresh();
        $p2->refresh();

        $this->assertSame($lvl->id, (int) $p1->level_id);
        $this->assertSame($jdw->id, (int) $p1->jadwal_id);
        $this->assertSame('Menunggu Pembayaran', $p1->status);
        $this->assertNull(WaitingList::where('pendaftaran_id', $p1->id)->first());

        // Other student unaffected
        $this->assertNull($p2->level_id);
        $this->assertSame('Pendaftaran Berhasil', $p2->status);

        // Reload Owner dashboard -> p1 no longer pending, p2 still pending
        $this->actingAs($owner)->get('/owner/dashboard')
            ->assertOk()
            ->assertDontSee('Siswa Target')
            ->assertSee('Siswa Lain Tidak Berubah');
    }
}
