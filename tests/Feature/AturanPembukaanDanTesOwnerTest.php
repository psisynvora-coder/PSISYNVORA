<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AturanPembukaanDanTesOwnerTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $username): User
    {
        Role::firstOrCreate(['name' => $role]);
        $user = User::create([
            'name' => $role . ' ' . $username,
            'username' => $username,
            'email' => $username . '@iec.test',
            'email_verified_at' => now(),
            'status' => 'aktif',
            'password' => bcrypt('Password@123'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_owner_can_save_opening_rules_and_max_quota_cannot_exceed_13(): void
    {
        $owner = $this->createUser('Owner', 'owner_aturan');

        // Max > 13 ditolak
        $this->actingAs($owner)->post(route('owner.aturan.save'), [
            'min_siswa' => 5,
            'max_siswa' => 15,
            'prasyarat_periode_selesai' => 1,
            'prasyarat_ujian_terlaksana' => 1,
        ])->assertSessionHasErrors('max_siswa');

        // Simpan aturan valid + komponen penilaian tes fleksibel
        $this->actingAs($owner)->post(route('owner.aturan.save'), [
            'min_siswa' => 5,
            'max_siswa' => 13,
            'prasyarat_periode_selesai' => 1,
            'prasyarat_ujian_terlaksana' => 1,
            'komponen_tes_text' => 'Speaking, Grammar',
        ])->assertRedirect(route('owner.aturan'))->assertSessionHas('success');

        $resp = $this->actingAs($owner)->get(route('owner.aturan'));
        $resp->assertOk();
        $resp->assertSee('Jumlah Siswa untuk Pembukaan Kelompok');
        $resp->assertSee('Prasyarat Periode dan Ujian');
        $resp->assertSee('Pengaturan Tes dan Penilaian Penempatan Owner');
        $resp->assertSee('Alur Penempatan dan Waiting List');
        $resp->assertDontSee('Ketentuan Kenaikan Level');
        $resp->assertSee('Input Nilai &amp; Hasil Tes Siswa', false);
    }

    public function test_owner_placement_test_puts_student_in_waiting_list_when_group_not_opened_and_links_when_opened(): void
    {
        $owner = $this->createUser('Owner', 'owner_tes');
        $admin = $this->createUser('Admin', 'admin_tes');

        $level = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Sen/Rab/Jum 19.00–20.30',
        ]);

        $siswa = Siswa::create([
            'nama' => 'Raka Pratama',
            'no_whatsapp' => '081234567899',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah',
            'level_id' => null,
            'jadwal_id' => $jadwal->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        // Admin tidak boleh menggantikan keputusan penempatan Owner (403)
        $this->actingAs($admin)->post(route('owner.aturan.tes.save', $pendaftaran->id), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'total_nilai' => 88,
        ])->assertForbidden();

        // Owner menyimpan nilai tes (65 untuk SMA -> otomatis Intermediate Level 1, kelompok tujuan BELUM dibuka)
        $this->actingAs($owner)->post(route('owner.aturan.tes.save', $pendaftaran->id), [
            'total_nilai' => 65,
            'jadwal_id' => $jadwal->id,
            'catatan_owner' => 'Layak langsung masuk Intermediate Level 1.',
        ])->assertRedirect(route('owner.aturan'))->assertSessionHas('success');

        $tes = TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame('65.00', (string) $tes->total_nilai);
        $this->assertSame($level->id, (int) $tes->level_id);
        $this->assertSame($jadwal->id, (int) $tes->jadwal_id);
        $this->assertNull($tes->kelas_id);
        $this->assertSame(TesPenempatan::STATUS_SUDAH_DINILAI, $tes->status_hasil);

        // Siswa masuk waiting list dengan status "Menunggu Pembukaan Kelas" dan keputusan Owner tetap utuh
        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertNull($wl->kelas_id);
        $this->assertSame($level->id, (int) $wl->level_id);
        $this->assertSame($jadwal->id, (int) $wl->jadwal_id);
        $this->assertSame('Menunggu Pembukaan Kelas', $wl->status);
        $this->assertSame('Menunggu Pembukaan Kelas', $pendaftaran->fresh()->status);

        // Owner resmi membuka kelompok kelas baru sesuai (level_id, jadwal_id)
        $this->actingAs($owner)->post(route('owner.kelas.store'), [
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'nama_guru' => 'Miss Diana',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $newClass = Kelas::where('level_id', $level->id)->where('jadwal_id', $jadwal->id)->firstOrFail();

        // Siswa yang menunggu pembukaan kelas otomatis terhubung ke kelas yang baru dibuka (Jalur 1 -> Menunggu Konfirmasi Keikutsertaan)
        $wlFresh = $wl->fresh();
        $this->assertSame($newClass->id, (int) $wlFresh->kelas_id);
        $this->assertSame('Menunggu Konfirmasi Keikutsertaan', $wlFresh->status);
        $this->assertSame(TesPenempatan::STATUS_SELESAI_PENEMPATAN, $tes->fresh()->status_hasil);
        $this->assertSame($newClass->id, (int) $tes->fresh()->kelas_id);
    }

    public function test_owner_placement_test_respects_full_quota_13_and_queues_student(): void
    {
        $owner = $this->createUser('Owner', 'owner_penuh');

        $level = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);
        $jadwal = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);

        // Kelas sudah penuh 13/13
        $fullClass = Kelas::create([
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Penuh',
        ]);

        $siswa = Siswa::create([
            'nama' => 'Nadia Putri',
            'no_whatsapp' => '081234567895',
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Pernah',
            'level_id' => null,
            'jadwal_id' => $jadwal->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        $this->actingAs($owner)->post(route('owner.aturan.tes.save', $pendaftaran->id), [
            'total_nilai' => 92,
            'level_id' => $level->id,
            'jadwal_id' => $jadwal->id,
            'catatan_owner' => 'Hasil sangat baik, menunggu kelas baru karena kelas penuh.',
        ])->assertRedirect(route('owner.aturan'))->assertSessionHas('success');

        // Kuota kelas penuh tetap 13 (tidak pernah melebihi 13) dan siswa masuk antrean Menunggu Pembukaan Kelas
        $this->assertSame(13, (int) $fullClass->fresh()->jumlah_siswa);
        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->assertSame('Menunggu Pembukaan Kelas', $wl->status);
        $this->assertSame($level->id, (int) $wl->level_id);
        $this->assertSame($jadwal->id, (int) $wl->jadwal_id);
    }

    public function test_auto_class_mapping_by_education_level_and_score_bands(): void
    {
        $service = app(\App\Services\AturanPembukaanService::class);

        foreach (['Children', 'Elementary', 'Intermediate', 'Conversation'] as $jenis) {
            foreach (['Level 1', 'Level 2'] as $lvl) {
                Level::create(['jenis_kelas' => $jenis, 'nama_level' => $lvl]);
            }
        }

        // A. SD (Children): 10-50 => Children Level 1; 60-100 => Children Level 2
        $sdLow = $service->resolveLevelByPlacementScore('SD', 40);
        $this->assertSame('Children', $sdLow->jenis_kelas);
        $this->assertSame('Level 1', $sdLow->nama_level);

        $sdHigh = $service->resolveLevelByPlacementScore('SD', 80);
        $this->assertSame('Children', $sdHigh->jenis_kelas);
        $this->assertSame('Level 2', $sdHigh->nama_level);

        // B. SMP/SMA/SMK/Umum: 30-50 => Elementary; 51-75 => Intermediate; 76-100 => Conversation
        $smpElem = $service->resolveLevelByPlacementScore('SMP', 30);
        $this->assertSame('Elementary', $smpElem->jenis_kelas);
        $this->assertSame('Level 1', $smpElem->nama_level);

        $smaInter = $service->resolveLevelByPlacementScore('SMA', 65);
        $this->assertSame('Intermediate', $smaInter->jenis_kelas);
        $this->assertSame('Level 1', $smaInter->nama_level);

        $umumConv = $service->resolveLevelByPlacementScore('Umum', 90);
        $this->assertSame('Conversation', $umumConv->jenis_kelas);
        $this->assertSame('Level 1', $umumConv->nama_level);
    }

    public function test_one_step_schedule_choice_works_for_beginner_students_and_excludes_them_from_owner_test_dropdown(): void
    {
        $owner = $this->createUser('Owner', 'owner_1step');
        $siswaUserSmp = $this->createUser('Siswa', 'siswa_smp_baru');
        $siswaUserSd = $this->createUser('Siswa', 'siswa_sd_baru');
        $siswaUserAlt = $this->createUser('Siswa', 'siswa_sma_alt');

        $lvlCh1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);
        $lvlEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);

        $jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);

        $jadwal2 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);

        $kelasEl1 = Kelas::create([
            'level_id' => $lvlEl1->id,
            'jadwal_id' => $jadwal1->id,
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ]);

        // Siswa 1: SMP, Belum pernah kursus -> otomatis Elementary Level 1 -> jadwal awal tersedia -> konfirmasi jadwal -> langsung ke pembayaran
        $siswaSmp = Siswa::create([
            'user_id' => $siswaUserSmp->id,
            'nama' => 'Budi Pemula',
            'no_whatsapp' => '081234567801',
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pSmp = Pendaftaran::create([
            'siswa_id' => $siswaSmp->id,
            'jenjang_pendidikan' => 'SMP',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $jadwal1->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        // Siswa 2: SD, Belum pernah kursus -> otomatis Children Level 1 (belum ada kelas aktif) -> pilih Tunggu Pembukaan Kelas
        $siswaSd = Siswa::create([
            'user_id' => $siswaUserSd->id,
            'nama' => 'Siti SD',
            'no_whatsapp' => '081234567802',
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        $pSd = Pendaftaran::create([
            'siswa_id' => $siswaSd->id,
            'jenjang_pendidikan' => 'SD',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $jadwal1->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        // Siswa 3: SMA, Belum pernah kursus -> otomatis Elementary Level 1 -> jadwal awal ($jadwal2) belum tersedia, namun ada alternatif aktif ($kelasEl1)
        $siswaAlt = Siswa::create([
            'user_id' => $siswaUserAlt->id,
            'nama' => 'Rina Pemula',
            'no_whatsapp' => '081234567803',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);
        Pendaftaran::create([
            'siswa_id' => $siswaAlt->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $jadwal2->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ]);

        // Owner /owner/aturan TIDAK menampilkan siswa "Belum pernah" di dropdown tes penempatan
        $this->actingAs($owner)->get(route('owner.aturan'))
            ->assertOk()
            ->assertDontSee('Budi Pemula')
            ->assertDontSee('Siti SD')
            ->assertDontSee('Rina Pemula');

        // Siswa SMP (Budi Pemula) dengan jadwal awal tersedia -> melihat "Jadwal Tersedia", informasi Elementary Level 1, tombol "Konfirmasi Jadwal", dan tanpa Opsi A/B/C
        $this->actingAs($siswaUserSmp)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Jadwal Tersedia')
            ->assertSee('Elementary')
            ->assertSee('Level 1')
            ->assertSeeInOrder(['Elementary', 'Level 1'])
            ->assertSee('Konfirmasi Jadwal')
            ->assertDontSee('Opsi A — Pilih Jadwal Alternatif')
            ->assertDontSee('>Opsi A<', false)
            ->assertDontSee('>Opsi B<', false)
            ->assertDontSee('Tunggu Kelas Dibuka')
            ->assertDontSee('>Opsi C<', false)
            ->assertDontSee('Batalkan Pendaftaran');

        $this->actingAs($siswaUserSmp)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasEl1->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $this->assertSame($kelasEl1->id, (int) $pSmp->fresh()->kelas_id);
        $this->assertSame('Menunggu Pembayaran DP', $pSmp->fresh()->status);

        // Siswa SMA (Rina Pemula) dengan jadwal awal belum tersedia namun ada jadwal alternatif aktif pada level yang sama -> menampilkan Opsi A — Pilih Jadwal Alternatif
        $this->actingAs($siswaUserAlt)->get(route('siswa.penawaran-jadwal'))
            ->assertOk()
            ->assertSee('Opsi A — Pilih Jadwal Alternatif')
            ->assertSee('Elementary Level 1')
            ->assertSee('Opsi B')
            ->assertSee('Opsi C');

        // Siswa SD memilih tunggu pembukaan kelas -> masuk WaitingList "Menunggu Pembukaan Kelas" untuk Children Level 1
        $this->actingAs($siswaUserSd)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect(route('siswa.penawaran-jadwal'))->assertSessionHas('success');

        $wlSd = WaitingList::where('pendaftaran_id', $pSd->id)->firstOrFail();
        $this->assertSame('Menunggu Pembukaan Kelas', $wlSd->status);
        $this->assertSame($lvlCh1->id, (int) $wlSd->level_id);
        $this->assertSame($jadwal1->id, (int) $wlSd->jadwal_id);
    }
}
