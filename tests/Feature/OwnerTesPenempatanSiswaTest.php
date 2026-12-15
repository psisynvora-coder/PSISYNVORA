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
use Illuminate\Support\Facades\Http;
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

        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'id' => ['fnt-owner-tp-fake']], 200),
        ]);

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
            'deskripsi' => 'Senin / Rabu / Jumat (16.30 â€“ 18.00 WITA)',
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
        $kelasAwal = Kelas::create([
            'level_id' => $this->lvlInter2->id,
            'jadwal_id' => $this->jdw1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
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
        $this->actingAs($this->admin)->post(route('owner.tes-penempatan.kirim-penawaran', $pPernah->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAwal->id,
        ])->assertForbidden();

        // 2. Owner membuka menu Tes & Penempatan Siswa -> hanya siswa Pernah yang tampil + nilai tes 82 terlihat
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan'))
            ->assertOk()
            ->assertSee('Tes &amp; Penempatan Siswa', false)
            ->assertSee('Belum Dievaluasi')
            ->assertSee('Sudah Dievaluasi')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Selesai Penawaran')
            ->assertSee('Alya Pernah Kursus')
            ->assertSee('82')
            ->assertDontSee('Budi Belum Pernah');

        // 3. Siswa Belum Pernah ditolak bila dicoba dievaluasi lewat endpoint tes penempatan
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pBelum->id), [
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
        ])->assertSessionHasErrors('tes');

        // 4. Owner menentukan langsung Kategori = Intermediate & Level = Level 2 (tanpa rumus otomatis!)
        // Status menjadi Menunggu Penawaran Jadwal dulu (TIDAK langsung melompat ke Menunggu Pembayaran DP!)
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pPernah->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 2',
            'catatan_owner' => 'Hasil tes sangat baik, masuk Intermediate Level 2.',
        ])->assertRedirect(route('owner.tes-penempatan'))
            ->assertSessionHas('success');

        $freshP = $pPernah->fresh();
        $freshTes = TesPenempatan::where('pendaftaran_id', $pPernah->id)->firstOrFail();

        $this->assertSame($this->lvlInter2->id, (int) $freshP->level_id);
        $this->assertFalse((bool) $freshP->penempatan_oleh_owner);
        $this->assertSame('Menunggu Penawaran Jadwal', $freshP->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER, $freshP->status_alur);
        $this->assertEquals(82.0, (float) $freshTes->total_nilai);
        $this->assertSame($this->lvlInter2->id, (int) $freshTes->level_id);
        $this->assertSame(TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN, $freshTes->keputusan_siswa);

        // Sebelum penawaran dikirim: Siswa melihat Menunggu Penawaran Jadwal (bukan Menunggu Pembayaran DP)
        $this->actingAs($uPernah)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Intermediate')
            ->assertSee('Level 2')
            ->assertSee('Menunggu Penawaran Jadwal')
            ->assertDontSee('Bayar DP Sekarang');

        // Status penempatan Owner langsung terpantau read-only di Admin
        $this->actingAs($this->admin)->get(route('admin.calon-siswa'))
            ->assertOk()
            ->assertSee('Alya Pernah Kursus')
            ->assertSee('Intermediate')
            ->assertSee('Level 2')
            ->assertSee('Sudah dites oleh Owner');

        // 5. Karena jadwal awal tersedia, Owner mengirim penawaran konfirmasi jadwal -> status menjadi Menunggu Konfirmasi Siswa
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pPernah->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAwal->id,
        ])->assertRedirect(route('owner.tes-penempatan', ['pendaftaran_id' => $pPernah->id]))
            ->assertSessionHas('success');

        $freshP->refresh();
        $this->assertSame('Menunggu Konfirmasi Siswa', $freshP->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $freshP->status_alur);

        // 6. Siswa mengonfirmasi penawaran jadwal yang tersedia -> BARU status berubah menjadi Menunggu Pembayaran DP
        $this->actingAs($uPernah)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasAwal->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $freshP->refresh();
        $this->assertTrue((bool) $freshP->penempatan_oleh_owner);
        $this->assertSame($kelasAwal->id, (int) $freshP->kelas_id);
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $freshP->status_alur);
        $this->assertSame('Menunggu Pembayaran DP', $freshP->status);

        $this->actingAs($uPernah)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Intermediate')
            ->assertSee('Level 2')
            ->assertSee('Menunggu Pembayaran');
    }

    public function test_unavailable_initial_schedule_waits_for_owner_offer_then_opsi_a_manual_verify_and_saw_preserve_owner_level(): void
    {
        $jdwAlt = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu 16.30â€“18.00',
        ]);

        // Jadwal awal ($this->jdw1) untuk Intermediate Level 2 BELUM DIBUKA; hanya ada kelas alternatif ($jdwAlt)
        $kelasAlt = Kelas::create([
            'level_id' => $this->lvlInter2->id,
            'jadwal_id' => $jdwAlt->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr. Arman',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subDays(10)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$uPernah, , $pPernah] = $this->createCandidate('siswa_pernah_alt', 'Rani Alternatif', 'Pernah kursus');

        // 1. Owner mengevaluasi -> kategori & level tersimpan, status Menunggu Penawaran Jadwal (belum ada penawaran)
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $pPernah->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 2',
            'total_nilai' => 86.5,
            'catatan_owner' => 'Speaking baik, lanjut Intermediate Level 2.',
        ])->assertRedirect(route('owner.tes-penempatan'))->assertSessionHas('success');

        $pPernah->refresh();
        $tes = TesPenempatan::where('pendaftaran_id', $pPernah->id)->firstOrFail();
        $this->assertSame('Menunggu Penawaran Jadwal', $pPernah->status);
        $this->assertSame($this->jdw1->id, (int) $tes->jadwal_awal_id);
        $this->assertSame(TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN, $tes->keputusan_siswa);

        // Halaman Riwayat Evaluasi Owner tampil lengkap + filter nama berfungsi
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan', ['q' => 'Rani Alternatif', 'tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('Riwayat Evaluasi Siswa Pernah Kursus')
            ->assertSee('Rani Alternatif')
            ->assertSee('86.50')
            ->assertSee('Intermediate Level 2')
            ->assertSee('Menunggu Penawaran Jadwal');

        // 2. Owner mengirim penawaran jadwal alternatif -> status menjadi Menunggu Konfirmasi Siswa
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $pPernah->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAlt->id,
        ])->assertRedirect(route('owner.tes-penempatan', ['pendaftaran_id' => $pPernah->id]))
            ->assertSessionHas('success');

        $pPernah->refresh();
        $this->assertSame('Menunggu Konfirmasi Siswa', $pPernah->status);
        $this->assertSame($this->jdw1->id, (int) $pPernah->jadwal_id);

        // 3. Siswa memilih Opsi A -> masuk Menunggu Pembayaran DP; jadwal awal tetap tersimpan terpisah
        $this->actingAs($uPernah)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasAlt->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $pPernah->refresh();
        $tes->refresh();
        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $pPernah->status_alur);
        $this->assertSame($this->jdw1->id, (int) $tes->jadwal_awal_id);
        $this->assertSame($jdwAlt->id, (int) $tes->jadwal_akhir_id);

        // 4. Pembayaran tunai dicatat & diverifikasi manual oleh Admin -> masuk Waiting List jalur Pernah Kursus -> SAW tidak mengubah level Owner
        $this->actingAs($this->admin)->post(route('admin.verifikasi-pembayaran.tunai', $pPernah->id), [
            'jenis_pembayaran' => 'DP',
            'nominal' => 275000,
            'tanggal_bayar' => now()->toDateString(),
            'petugas_penerima' => 'Admin IEC',
            'nomor_kuitansi' => 'KW-TES-001',
            'konfirmasi_tunai_diterima' => '1',
        ])->assertSessionHas('success');

        $pPernah->refresh();
        $wl = \App\Models\WaitingList::where('pendaftaran_id', $pPernah->id)->firstOrFail();
        $this->assertSame(Pendaftaran::STATUS_ALUR_WAITING_LIST, $pPernah->status_alur);
        $this->assertSame($this->lvlInter2->id, (int) $pPernah->level_id);
        $this->assertSame($kelasAlt->id, (int) $wl->kelas_id);

        \App\Models\KriteriaSaw::firstOrCreate(['kode' => 'C1'], ['nama_kriteria' => 'Lama Menunggu', 'bobot' => 0.40, 'jenis' => 'benefit']);
        \App\Models\KriteriaSaw::firstOrCreate(['kode' => 'C2'], ['nama_kriteria' => 'Kecocokan Jadwal', 'bobot' => 0.35, 'jenis' => 'benefit']);
        \App\Models\KriteriaSaw::firstOrCreate(['kode' => 'C3'], ['nama_kriteria' => 'Ketersediaan Guru', 'bobot' => 0.25, 'jenis' => 'benefit']);

        $this->actingAs($this->admin)->post(route('admin.proses-saw.hitung'), [
            'kelas_id' => $kelasAlt->id,
        ])->assertSessionHas('success');

        $pPernah->refresh();
        $wl->refresh();
        $this->assertSame($this->lvlInter2->id, (int) $pPernah->level_id);
        $this->assertNotNull($wl->skor_saw);
        $this->assertSame(1, (int) $wl->ranking);
    }

    public function test_owner_can_schedule_offline_placement_test_and_notify_student(): void
    {
        [$uBelum, , $pBelum] = $this->createCandidate('budi_belum_tes', 'Budi Belum', 'Belum pernah');
        [$uPernah, , $pPernah] = $this->createCandidate('sari_pernah_tes', 'Sari Pernah', 'Pernah');

        // Siswa Belum Pernah tidak bisa dijadwalkan tes penempatan
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.jadwal-tes', $pBelum->id), [
            'tanggal_tes' => '2026-12-17',
            'jam_tes' => '16:00',
        ])->assertSessionHasErrors('tes');

        // Sebelum dijadwalkan, tombol barisnya bertuliskan Atur Jadwal Tes
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan'))
            ->assertOk()
            ->assertSee('Sari Pernah')
            ->assertSee('Atur Jadwal Tes');

        // Owner menjadwalkan tes offline untuk siswa Pernah kursus
        $scheduleResp = $this->actingAs($this->owner)->post(route('owner.tes-penempatan.jadwal-tes', $pPernah->id), [
            'tanggal_tes' => '2026-12-16',
            'jam_tes' => '16:30',
            'catatan_jadwal_tes' => 'Bawa alat tulis ke Ruang 1',
        ]);
        $scheduleResp->assertRedirect(route('owner.tes-penempatan', ['pendaftaran_id' => $pPernah->id]))
            ->assertSessionHas('success')
            ->assertSessionHas('wa_schedule_url');

        $waUrl = (string) session('wa_schedule_url');
        $this->assertStringStartsWith('https://wa.me/628', $waUrl);
        $this->assertStringContainsString('Rabu%2C%2016%20Des%202026', $waUrl);

        // Saat Fonnte dinonaktifkan, tidak membuat log kegagalan WhatsAppNotification
        $this->assertDatabaseMissing('whatsapp_notifications', [
            'pendaftaran_id' => $pPernah->id,
            'status_pengiriman' => 'Gagal',
        ]);

        $tes = TesPenempatan::where('pendaftaran_id', $pPernah->id)->firstOrFail();
        $this->assertSame(TesPenempatan::STATUS_BELUM_DINILAI, $tes->status_hasil);
        $this->assertNotNull($tes->jadwal_tes_at);
        $this->assertSame('Rabu, 16 Des 2026 • 16.30 WITA', $tes->formattedJadwalTes());
        $this->assertSame('Bawa alat tulis ke Ruang 1', $tes->catatan_jadwal_tes);

        // Notifikasi portal siswa terbuat dengan informasi hari, tanggal & jam
        $notif = \App\Models\Notifikasi::where('siswa_id', $pPernah->siswa_id)->latest('id')->firstOrFail();
        $this->assertSame('Jadwal Tes Penempatan Offline', $notif->judul);
        $this->assertStringContainsString('Rabu, 16 Des 2026 • 16.30 WITA', $notif->pesan);

        // Halaman Owner tetap menampilkan siswa di Menunggu Evaluasi dengan badge jadwal tes, tombol Evaluasi Tes, & link Kirim via WhatsApp
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan'))
            ->assertOk()
            ->assertSee('Sari Pernah')
            ->assertSee('Tes: Rab, 16 Des • 16.30')
            ->assertSee('Evaluasi Tes')
            ->assertSee('Kirim via WhatsApp')
            ->assertSee('https://wa.me/628');

        // Dashboard siswa menampilkan hari, tanggal & jam tes offline
        $this->actingAs($uPernah)->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Jadwal Tes Ditetapkan')
            ->assertSee('Rabu, 16 Des 2026 • 16.30 WITA')
            ->assertSee('Bawa alat tulis ke Ruang 1');
    }
}
