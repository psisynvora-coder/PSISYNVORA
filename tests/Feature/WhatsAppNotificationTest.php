<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $wlService;
    private User $admin;
    private User $owner;
    private Kelas $kelasEl1;
    private Jadwal $jadwal1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wlService = new WaitingListService();

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        $this->admin = User::create([
            'name' => 'Admin WA',
            'username' => 'admin_wa',
            'email' => 'admin_wa@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->owner = User::create([
            'name' => 'Owner WA',
            'username' => 'owner_wa',
            'email' => 'owner_wa@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $lvl = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $this->jadwal1 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $this->kelasEl1 = Kelas::create([
            'level_id' => $lvl->id,
            'jadwal_id' => $this->jadwal1->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Kesediaan Mengikuti Kelas Berjalan', 'jenis' => 'Benefit', 'bobot' => 0.25]);
    }

    private function enableMockMetaConfig(): void
    {
        Config::set('whatsapp.access_token', 'test-secret-token-never-expose');
        Config::set('whatsapp.phone_number_id', '123456789012345');
        Config::set('whatsapp.api_version', 'v21.0');
        Config::set('whatsapp.verify_token', 'iec-verify-token');
        Config::set('whatsapp.app_secret', 'iec-app-secret');
    }

    private function createStudent(string $username, string $nama, bool $consent, string $riwayat = 'Belum pernah'): array
    {
        $user = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => '081234567890',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $nama,
            'no_whatsapp' => '081234567890',
            'whatsapp_consent' => $consent,
            'whatsapp_consent_at' => $consent ? now() : null,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => $riwayat,
            'jadwal_id' => $this->jadwal1->id,
            'tgl_daftar' => now(),
            'status' => 'Pendaftaran Berhasil',
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_only_two_notifications_sent_for_consented_student_with_idempotency(): void
    {
        $this->enableMockMetaConfig();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.TEST_MSG_001']],
            ], 200),
        ]);

        [$user, $siswa, $pendaftaran] = $this->createStudent('wa_ok', 'Nabila Zahra', true);

        // 1. Owner assigns placement -> Notification 1 sent
        $this->wlService->assignPlacementByOwner($pendaftaran, $this->kelasEl1);

        $this->assertSame(1, WhatsappNotification::count());
        $n1 = WhatsappNotification::firstOrFail();
        $this->assertSame(WhatsappNotification::TYPE_PENEMPATAN, $n1->jenis_notifikasi);
        $this->assertSame('6281234567890', $n1->nomor_tujuan);
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n1->status_pengiriman);
        $this->assertSame('wamid.TEST_MSG_001', $n1->meta_message_id);
        $this->assertStringContainsString('Jenis Kelas: Elementary', $n1->isi_pesan);
        $this->assertStringContainsString('Level: Level 1', $n1->isi_pesan);
        $this->assertStringContainsString('Senin/Rabu/Jumat', $n1->isi_pesan);

        // Re-saving placement by Owner MUST NOT send duplicate Notification 1
        $this->wlService->assignPlacementByOwner($pendaftaran->fresh(), $this->kelasEl1);
        $this->assertSame(1, WhatsappNotification::count());

        // 2. Payment upload, verification, waiting list, and SAW MUST NOT send any WhatsApp notification
        $this->wlService->submitPaymentProof($pendaftaran->fresh(), 'bukti/wa.jpg', 'Tunai');
        $this->wlService->verifyPaymentByAdmin($pendaftaran->fresh(), true, null, $this->admin->id);
        $this->wlService->computeSawForKelas($this->kelasEl1->id);
        $this->assertSame(1, WhatsappNotification::count());

        // 3. Placing student into confirmation stage -> Notification 2 sent
        $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->firstOrFail();
        $this->wlService->placeStudentFromWaitingList($wl);

        $this->assertSame(2, WhatsappNotification::count());
        $n2 = WhatsappNotification::where('jenis_notifikasi', WhatsappNotification::TYPE_KONFIRMASI)->firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n2->status_pengiriman);
        $this->assertStringContainsString('konfirmasi keikutsertaan', $n2->isi_pesan);

        // Token MUST NEVER appear on Admin history page
        $this->actingAs($this->admin)->get('/admin/riwayat-whatsapp')
            ->assertOk()
            ->assertSee('Nabila Zahra')
            ->assertSee('Penempatan Kelas')
            ->assertSee('Konfirmasi Keikutsertaan')
            ->assertDontSee('test-secret-token-never-expose');

        // RBAC: Siswa and Owner cannot access Admin WhatsApp history
        $this->actingAs($user)->get('/admin/riwayat-whatsapp')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/riwayat-whatsapp')->assertForbidden();
    }

    public function test_non_consented_and_revoked_students_record_dilewati_without_calling_meta(): void
    {
        $this->enableMockMetaConfig();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.REV_001']],
            ], 200),
        ]);

        // TC-047 & TC-048: Student without consent -> 1 row 'Dilewati', 0 HTTP calls to Meta, idempotent
        [, , $pNoConsent] = $this->createStudent('wa_no', 'Tanpa Persetujuan', false);
        $this->wlService->assignPlacementByOwner($pNoConsent, $this->kelasEl1);
        $this->wlService->assignPlacementByOwner($pNoConsent->fresh(), $this->kelasEl1);

        Http::assertNothingSent();
        $this->assertSame(1, WhatsappNotification::where('pendaftaran_id', $pNoConsent->id)->count());
        $skippedLog = WhatsappNotification::where('pendaftaran_id', $pNoConsent->id)->firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_DILEWATI, $skippedLog->status_pengiriman);
        $this->assertNotEmpty($skippedLog->keterangan_kesalahan);

        // Riwayat page shows 'Dilewati' as gray badge without Kirim Ulang button, and retry is rejected
        $this->actingAs($this->admin)->get('/admin/riwayat-whatsapp?status=Dilewati')
            ->assertOk()
            ->assertSee('Tanpa Persetujuan')
            ->assertSee('Dilewati')
            ->assertDontSee('Kirim Ulang');

        $this->actingAs($this->admin)->post('/admin/riwayat-whatsapp/' . $skippedLog->id . '/retry')
            ->assertSessionHasErrors('whatsapp');

        // Student with consent who later revokes -> receives Notification 1 (Terkirim), then revokes, then Notification 2 is 'Dilewati' (no 2nd Meta call)
        [$userRev, , $pRev] = $this->createStudent('wa_rev', 'Cabut Persetujuan', true);
        $this->wlService->assignPlacementByOwner($pRev, $this->kelasEl1);
        Http::assertSentCount(1);

        $this->actingAs($userRev)->post('/siswa/notifikasi/whatsapp-consent', ['action' => 'revoke'])
            ->assertRedirect('/siswa/notifikasi');

        $this->wlService->submitPaymentProof($pRev->fresh(), 'bukti/rev.jpg', 'Tunai');
        $this->wlService->verifyPaymentByAdmin($pRev->fresh(), true, null, $this->admin->id);
        $this->wlService->computeSawForKelas($this->kelasEl1->id);
        $wlRev = WaitingList::where('pendaftaran_id', $pRev->id)->firstOrFail();
        $this->wlService->placeStudentFromWaitingList($wlRev);

        // Meta still only called once (Notification 2 recorded as Dilewati, NOT sent to Meta)
        Http::assertSentCount(1);
        $revLogs = WhatsappNotification::where('pendaftaran_id', $pRev->id)->orderBy('id')->get();
        $this->assertCount(2, $revLogs);
        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $revLogs[0]->status_pengiriman);
        $this->assertSame(WhatsappNotification::STATUS_DILEWATI, $revLogs[1]->status_pengiriman);
    }

    public function test_unconfigured_api_records_honest_failure_and_admin_can_retry_when_configured(): void
    {
        Config::set('whatsapp.access_token', null);
        Config::set('whatsapp.phone_number_id', null);

        [, , $p] = $this->createStudent('wa_fail', 'Uji Gagal', true);
        $this->wlService->assignPlacementByOwner($p, $this->kelasEl1);

        $n = WhatsappNotification::firstOrFail();
        $this->assertSame(WhatsappNotification::STATUS_GAGAL, $n->status_pengiriman);
        $this->assertStringContainsString('belum dikonfigurasi', $n->keterangan_kesalahan);

        $this->actingAs($this->admin)->get('/admin/riwayat-whatsapp')
            ->assertOk()
            ->assertSee('Belum Dikonfigurasi')
            ->assertSee('Kirim Ulang');

        // Configure Meta API and retry via Admin endpoint
        $this->enableMockMetaConfig();
        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.RETRY_OK']],
            ], 200),
        ]);

        $this->actingAs($this->admin)->post('/admin/riwayat-whatsapp/' . $n->id . '/retry')
            ->assertRedirect('/admin/riwayat-whatsapp');

        $this->assertSame(WhatsappNotification::STATUS_TERKIRIM, $n->fresh()->status_pengiriman);
        $this->assertSame('wamid.RETRY_OK', $n->fresh()->meta_message_id);
    }

    public function test_meta_webhook_verification_and_hmac_signed_status_updates(): void
    {
        $this->enableMockMetaConfig();

        // GET verification
        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=iec-verify-token&hub.challenge=12345')
            ->assertOk()
            ->assertSee('12345');

        $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')
            ->assertForbidden();

        // Create a sent record
        [, $siswa, $p] = $this->createStudent('wa_hook', 'Uji Webhook', true);
        $n = WhatsappNotification::create([
            'siswa_id' => $siswa->id,
            'pendaftaran_id' => $p->id,
            'idempotency_key' => 'penempatan:pendaftaran:' . $p->id,
            'nomor_tujuan' => '6281234567890',
            'jenis_notifikasi' => WhatsappNotification::TYPE_PENEMPATAN,
            'isi_pesan' => 'Test',
            'meta_message_id' => 'wamid.HOOK_1',
            'status_pengiriman' => WhatsappNotification::STATUS_TERKIRIM,
            'sent_at' => now(),
        ]);

        $payload = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.HOOK_1',
                            'status' => 'delivered',
                            'timestamp' => (string) now()->timestamp,
                        ]],
                    ],
                ]],
            ]],
        ]);

        // Invalid signature rejected
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        ], $payload)->assertForbidden();

        // Valid HMAC signature updates status to Diterima
        $validSig = 'sha256=' . hash_hmac('sha256', $payload, 'iec-app-secret');
        $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $payload)->assertOk();

        $this->assertSame(WhatsappNotification::STATUS_DITERIMA, $n->fresh()->status_pengiriman);
        $this->assertNotNull($n->fresh()->delivered_at);
    }

    public function test_phone_normalization_handles_indonesian_formats(): void
    {
        $svc = new WhatsAppService();
        $this->assertSame('6281234567890', $svc->normalizeIndonesianPhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $svc->normalizeIndonesianPhone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', $svc->normalizeIndonesianPhone('81234567890'));
        $this->assertNull($svc->normalizeIndonesianPhone('12345'));
    }
}
