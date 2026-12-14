<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhatsAppFonnteFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Level $lvlInter1;
    private Level $lvlConv1;
    private Jadwal $jdwAwal;
    private Jadwal $jdwAlt;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::factory()->create(['username' => 'owner_wa_test', 'email' => 'owner_wa@iec.test']);
        $this->owner->assignRole('Owner');

        $this->admin = User::factory()->create(['username' => 'admin_wa_test', 'email' => 'admin_wa@iec.test']);
        $this->admin->assignRole('Admin');

        $this->lvlInter1 = Level::create(['jenis_kelas' => 'Intermediate', 'nama_level' => 'Level 1']);
        $this->lvlConv1 = Level::create(['jenis_kelas' => 'Conversation', 'nama_level' => 'Level 1']);

        $this->jdwAwal = Jadwal::create([
            'hari' => 'Senin / Rabu / Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Senin / Rabu / Jumat 15.00â€“16.30',
        ]);

        $this->jdwAlt = Jadwal::create([
            'hari' => 'Selasa / Kamis / Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Selasa / Kamis / Sabtu 19.00â€“20.30',
        ]);

        config(['whatsapp.fonnte_token' => 'test-fonnte-token-ok']);
    }

    private function createPriorStudent(string $username, string $nama, string $wa = '081234567890', bool $consent = true): array
    {
        $user = User::factory()->create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => $wa,
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => $wa,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah kursus',
            'tgl_daftar' => now()->subDays(3)->toDateString(),
            'status' => 'Menunggu',
            'whatsapp_consent' => $consent,
            'whatsapp_consent_at' => $consent ? now() : null,
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Pernah kursus',
            'level_id' => null,
            'jadwal_id' => $this->jdwAwal->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now()->subDays(3),
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_1_and_10_owner_sends_initial_available_offer_sends_fonnte_and_website_confirm_works(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['fnt-init-001']], 200),
        ]);

        $kelasAwal = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [$user, , $p] = $this->createPriorStudent('wa_init_ok', 'Siti Awal Tersedia');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 78,
        ])->assertSessionHas('success');

        // Evaluasi saja belum mengirim WA
        Http::assertNothingSent();

        // Owner mengirim penawaran jadwal awal yang tersedia
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAwal->id,
        ])->assertSessionHas('success');

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request['target'] === '6281234567890'
                && str_contains($request['message'], 'Intermediate')
                && str_contains($request['message'], 'Level 1')
                && str_contains($request['message'], 'Senin / Rabu / Jumat')
                && str_contains($request['message'], '/siswa/penawaran-jadwal');
        });

        // Pengiriman WA tidak otomatis mengubah status menjadi terkonfirmasi
        $p->refresh();
        $this->assertSame('Menunggu Konfirmasi Siswa', $p->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $p->status_alur);

        $wa = WhatsappNotification::where('pendaftaran_id', $p->id)->firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $wa->status_pengiriman);

        // Owner & Admin melihat status WA Terkirim
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]))
            ->assertOk()
            ->assertSee('Terkirim')
            ->assertSee('Siti Awal Tersedia');

        // Siswa konfirmasi via website -> masuk Menunggu Pembayaran DP
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'pilih_kelas',
            'kelas_id' => $kelasAwal->id,
        ])->assertRedirect(route('siswa.pembayaran'))->assertSessionHas('success');

        $this->assertSame(Pendaftaran::STATUS_ALUR_MENUNGGU_DP, $p->fresh()->status_alur);
    }

    public function test_2_and_7_owner_sends_alternative_offer_sends_fonnte_and_chat_reply_does_not_confirm(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['fnt-alt-001']], 200),
        ]);

        $kelasAlt = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwAlt->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Mr. Arman',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subDays(8)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [, , $p] = $this->createPriorStudent('wa_alt_ok', 'Rafi Alternatif', '081234567891');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 75,
        ])->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAlt->id,
        ])->assertSessionHas('success');

        $offer = PenawaranJadwal::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();

        // Kirim pesan WhatsApp balasan TERIMA dan TOLAK lewat webhook Fonnte -> TIDAK BOLEH mengubah status!
        $this->postJson('/api/webhooks/whatsapp', [
            'sender' => '6281234567891',
            'message' => 'TERIMA',
        ])->assertOk()->assertJson(['status' => 'notification_only']);

        $this->postJson('/api/webhooks/whatsapp', [
            'sender' => '6281234567891',
            'message' => 'TOLAK Bentrok',
        ])->assertOk()->assertJson(['status' => 'notification_only']);

        $p->refresh();
        $offer->refresh();
        $this->assertSame('Menunggu Konfirmasi Siswa', $p->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $p->status_alur);
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $offer->status_penawaran);
    }

    public function test_3_4_and_5_unavailable_notice_48h_option_b_and_idempotency_no_duplicate_on_reload(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['fnt-optb-001']], 200),
        ]);

        [$user, , $p] = $this->createPriorStudent('wa_optb_ok', 'Dina Opsi B', '081234567892');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p->id), [
            'jenis_kelas' => 'Conversation',
            'nama_level' => 'Level 1',
            'total_nilai' => 88,
        ])->assertSessionHas('success');

        // 3. Owner mengirim pemberitahuan Opsi B/C karena tidak ada alternatif -> 1 WA terkirim
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');

        Http::assertSentCount(1);

        // Reload halaman berulang & klik ulang pemberitahuan -> TIDAK BOLEH kirim WA berulang!
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]))->assertOk();
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]))->assertOk();
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_tidak_tersedia',
        ])->assertSessionHas('success');
        Http::assertSentCount(1);

        // Siswa memilih Opsi B via website -> feedback otomatis diteruskan ke WA Owner
        $this->actingAs($user)->post(route('siswa.penawaran-jadwal.pilih'), [
            'aksi_jadwal' => 'tunggu_kelas',
        ])->assertRedirect(route('siswa.penawaran-jadwal'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && str_contains((string) ($request['message'] ?? ''), '[IEC - Feedback Siswa]')
                && str_contains((string) ($request['message'] ?? ''), 'Opsi B');
        });

        // 4. Owner membuka periode konfirmasi 48 jam untuk siswa Opsi B -> WA terkirim (idempoten)
        $this->actingAs($this->owner)->post(route('owner.kelas.buka-periode-konfirmasi'), [
            'level_id' => $this->lvlConv1->id,
            'jadwal_id' => $this->jdwAwal->id,
        ])->assertSessionHas('success');

        Http::assertSentCount(3);
        $wa48 = WhatsappNotification::where('pendaftaran_id', $p->id)->latest('id')->firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $wa48->status_pengiriman);
        $this->assertStringContainsString('Conversation', $wa48->isi_pesan);
        $this->assertStringContainsString('48 jam', $wa48->isi_pesan);
        $this->assertStringContainsString('/siswa/penawaran-jadwal', $wa48->isi_pesan);
    }

    public function test_6_8_and_9_fonnte_failure_preserves_offer_visible_to_owner_and_admin_and_supports_retry(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::sequence()
                ->push(['status' => false, 'reason' => 'request invalid on disconnected device'], 400)
                ->push(['status' => true, 'id' => ['fnt-retry-ok']], 200),
        ]);

        $kelasAlt = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwAlt->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Clara',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(7)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [, , $p] = $this->createPriorStudent('wa_fail_retry', 'Bela Gagal WA', '081234567893');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 70,
        ])->assertSessionHas('success');

        // Saat Fonnte gagal, penawaran utama TETAP tersimpan!
        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAlt->id,
        ])->assertSessionHas('success');

        $p->refresh();
        $this->assertSame('Menunggu Konfirmasi Siswa', $p->status);
        $this->assertSame(Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM, $p->status_alur);
        $this->assertSame(1, PenawaranJadwal::where('pendaftaran_id', $p->id)->count());

        $wa = WhatsappNotification::where('pendaftaran_id', $p->id)->firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_GAGAL, $wa->status_pengiriman);
        $this->assertStringContainsString('disconnected device', (string) $wa->keterangan_kesalahan);

        // 8. Owner melihat status Gagal & tombol Coba Kirim Ulang WhatsApp
        $this->actingAs($this->owner)->get(route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]))
            ->assertOk()
            ->assertSee('Gagal')
            ->assertSee('disconnected device')
            ->assertSee('Coba Kirim Ulang WhatsApp');

        // 9. Admin melihat riwayat WA gagal & dapat mencoba kirim ulang
        $this->actingAs($this->admin)->get(route('admin.riwayat-whatsapp'))
            ->assertOk()
            ->assertSee('Bela Gagal WA')
            ->assertSee('Gagal')
            ->assertSee('disconnected device');

        $this->actingAs($this->admin)->post(route('admin.riwayat-whatsapp.retry', $wa->id))
            ->assertRedirect(route('admin.riwayat-whatsapp'))
            ->assertSessionHas('success');

        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $wa->fresh()->status_pengiriman);
        $this->assertSame(2, $wa->fresh()->attempt_count);
    }

    public function test_8_owner_can_also_retry_failed_whatsapp_directly(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::sequence()
                ->push(['status' => false, 'reason' => 'Gateway timeout'], 500)
                ->push(['status' => true, 'id' => ['fnt-owner-retry']], 200),
        ]);

        $kelasAwal = Kelas::create([
            'level_id' => $this->lvlInter1->id,
            'jadwal_id' => $this->jdwAwal->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subDays(5)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [, , $p] = $this->createPriorStudent('wa_owner_retry', 'Nadia Owner Retry', '081234567894');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.simpan', $p->id), [
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'total_nilai' => 80,
        ])->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('owner.tes-penempatan.kirim-penawaran', $p->id), [
            'mode' => 'kirim_kelas',
            'kelas_id' => $kelasAwal->id,
        ])->assertSessionHas('success');

        $wa = WhatsappNotification::where('pendaftaran_id', $p->id)->firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_GAGAL, $wa->status_pengiriman);

        $this->actingAs($this->owner)->post(route('owner.whatsapp.retry', $wa->id))
            ->assertRedirect(route('owner.tes-penempatan', ['pendaftaran_id' => $p->id]))
            ->assertSessionHas('success');

        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $wa->fresh()->status_pengiriman);
    }
}
