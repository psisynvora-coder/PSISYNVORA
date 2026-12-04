<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OwnerTesPenempatanSiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlElem1;
    private Level $lvlInter2;
    private Jadwal $jdw1;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_tp',
            'email' => 'owner.tp@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->admin = User::create([
            'name' => 'Admin IEC',
            'username' => 'admin_tp',
            'email' => 'admin.tp@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->lvlElem1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->lvlInter2 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 2']);
        $this->jdw1 = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '16:30',
            'jam_selesai' => '18:00',
            'deskripsi' => 'Senin / Rabu / Jumat (16.30 – 18.00 WITA)',
        ]);
    }

    private function createCandidate(string $username, string $nama, string $riwayat): array
    {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => '0812' . str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'jenjang_pendidikan' => 'SMA/SMK',
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'riwayat_kursus' => $riwayat,
            'level_id' => null,
            'jadwal_id' => $this->jdw1->id,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_only_prior_course_students_appear_and_owner_explicit_decision_syncs_to_siswa_and_admin(): void
    {
        // Kelas aktif untuk Intermediate Level 2 pada jadwal pilihan awal siswa
        Kelas::create([
            'level_id' => $this->lvlInter2->id,
            'jadwal_id' => $this->jdw1->id,
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$uPernah, $sPernah, $pPernah] = $this->createCandidate('siswa_pernah', 'Alya Pernah Kursus', 'Pernah');
        [$uBelum, , $pBelum] = $this->createCandidate('siswa_belum', 'Budi Belum Pernah', 'Belum pernah');

        // Simpan nilai tes yang sudah tersedia di DB (tanpa evaluasi/level Owner dulu)
        TesPenempatan::create([
            'pendaftaran_id' => $pPernah->id,
            'siswa_id' => $sPernah->id,
            'total_nilai' => 82,
            'status_hasil' => TesPenempatan::STATUS_BELUM_DINILAI,
        ]);

        // 1. RBAC: Admin & Siswa ditolak 403 pada halaman & aksi Tes & Penempatan Siswa
        $this->actingAs($this->admin)->get(route('owner.tes-penempatan'))->assertForbidden();
        $this->actingAs($uPernah)->get(route('owner.tes-penempatan'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('owner.tes-penempatan.simpan', $pPernah->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 2',
        ])->assertForbidden();

        // 2. Owner membuka menu Tes & Penempatan Siswa -> hanya siswa Pernah yang tampil + nilai tes 82 terlihat
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan'))
            ->assertOk()
            ->assertSee('Tes &amp; Penempatan Siswa', false)
            ->assertSee('Alya Pernah Kursus')
            ->assertSee('82')
            ->assertDontSee('Budi Belum Pernah');

        // 3. Siswa Belum Pernah ditolak bila dicoba dievaluasi lewat endpoint tes penempatan
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pBelum->id), [
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ])->assertSessionHasErrors('tes');

        // 4. Owner menentukan langsung Kategori = Intermediate & Level = Level 2 (tanpa rumus otomatis!)
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pPernah->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 2',
            'catatan_owner' => 'Hasil tes sangat baik, masuk Intermediate Level 2.',
        ])->assertRedirect(route('owner.tes-penempatan'))
            ->assertSessionHas('success');

        $freshP = $pPernah->fresh();
        $freshTes = TesPenempatan::where('pendaftaran_id', $pPernah->id)->firstOrFail();

        $this->assertSame($this->lvlInter2->id, (int) $freshP->level_id);
        $this->assertTrue((bool) $freshP->penempatan_oleh_owner);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $freshP->status_alur);
        $this->assertEquals(82.0, (float) $freshTes->total_nilai);
        $this->assertSame($this->lvlInter2->id, (int) $freshTes->level_id);

        // 5. Hasil penempatan langsung tampil di halaman Siswa
        $this->actingAs($uPernah)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Intermediate')
            ->assertSee('Level 2')
            ->assertSee('Menunggu Pembayaran DP');

        // 6. Status penempatan langsung terpantau di halaman Admin (read-only)
        $this->actingAs($this->admin)->get(route('admin.calon-siswa'))
            ->assertOk()
            ->assertSee('Alya Pernah Kursus')
            ->assertSee('Intermediate')
            ->assertSee('Level 2');
    }
}
