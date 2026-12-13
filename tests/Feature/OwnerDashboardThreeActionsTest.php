<?php

namespace Tests\Feature;

use App\Models\ChatPesan;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OwnerDashboardThreeActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Level $childrenLvl1;
    private Level $elementaryLvl1;
    private Level $intermediateLvl1;
    private Jadwal $jadwalSenin15;
    private Jadwal $jadwalSelasa16;
    private Jadwal $jadwalBelumDibuka;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_three_actions',
            'email' => 'owner.actions@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->childrenLvl1 = Level::create([
            'jenis_kelas' => 'Children',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Children Level 1',
        ]);
        $this->elementaryLvl1 = Level::create([
            'jenis_kelas' => 'Elementary',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Elementary Level 1',
        ]);
        $this->intermediateLvl1 = Level::create([
            'jenis_kelas' => 'Intermediate',
            'nama_level' => 'Level 1',
            'deskripsi' => 'Intermediate Level 1',
        ]);

        $this->jadwalSenin15 = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00–16.30',
        ]);
        $this->jadwalSelasa16 = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30–18.00',
        ]);
        $this->jadwalBelumDibuka = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:30:00',
            'deskripsi' => 'Sel/Kam/Sab 19.00–20.30',
        ]);
    }

    private function makeCandidate(
        string $name,
        string $username,
        string $wa,
        string $jenjang,
        string $riwayat,
        ?Level $level,
        Jadwal $jadwal,
        bool $waConsent = true
    ): array {
        $user = User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@iec.test',
            'no_whatsapp' => $wa,
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $user->assignRole('Siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nama' => $name,
            'no_whatsapp' => $wa,
            'whatsapp_consent' => $waConsent,
            'whatsapp_consent_at' => $waConsent ? now() : null,
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $jenjang,
            'riwayat_kursus' => $riwayat,
            'level_id' => $level ? $level->id : null,
            'jadwal_id' => $jadwal->id,
            'kelas_id' => null,
            'penempatan_oleh_owner' => false,
            'status_pembayaran' => 'Belum Bayar',
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
            'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        ]);

        return [$user, $siswa, $pendaftaran];
    }

    public function test_owner_dashboard_displays_three_distinct_actions_and_modal_buka_kelas_prefill_attributes(): void
    {
        [, $siswa, $pendaftaran] = $this->makeCandidate(
            'Nadia Putri',
            'nadia_dash',
            '081234560001',
            'SMA',
            'Belum pernah',
            $this->elementaryLvl1,
            $this->jadwalSenin15
        );

        $response = $this->actingAs($this->owner)->get(route('owner.dashboard'));

        $response->assertOk()
            ->assertSee('Evaluasi &amp; Penawaran Pertama', false)
            ->assertSee('Nadia Putri')
            ->assertSee('SMA')
            ->assertSee('Elementary Level 1')
            ->assertSee('Sen/Rab/Jum 15.00–16.30')
            ->assertSee('Buka Kelompok Kelas')
            ->assertSee('Kirim Penawaran Jadwal')
            ->assertSee('data-bs-target="#modalBukaKelasBaru"', false)
            ->assertSee('data-level-id="' . $this->elementaryLvl1->id . '"', false)
            ->assertSee('data-jadwal-id="' . $this->jadwalSenin15->id . '"', false)
            ->assertSee('data-bs-target="#modalKirimPenawaranJadwal"', false)
            ->assertSee(route('owner.evaluasi'), false);
    }

    public function test_buka_kelompok_kelas_enforces_min_5_verified_dp_students(): void
    {
        // Tanpa 5 siswa DP terverifikasi -> ditolak backend
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHasErrors('kelas');

        $this->assertSame(0, Kelas::count());

        // Buat 5 siswa dengan DP terverifikasi pada waiting list level+jadwal yang sama
        for ($i = 1; $i <= 5; $i++) {
            [, $s, $p] = $this->makeCandidate(
                'Calon DP ' . $i,
                'calon_dp_' . $i,
                '08123456010' . $i,
                'SMA',
                'Belum pernah',
                $this->elementaryLvl1,
                $this->jadwalSenin15
            );
            $p->update([
                'status_pembayaran' => 'Terverifikasi',
                'status' => 'Menunggu dalam Waiting List',
                'status_alur' => Pendaftaran::STATUS_ALUR_WAITING_LIST,
            ]);
            WaitingList::create([
                'pendaftaran_id' => $p->id,
                'waiting_list_type' => WaitingList::TYPE_PENEMPATAN,
                'level_id' => $this->elementaryLvl1->id,
                'jadwal_id' => $this->jadwalSenin15->id,
                'tgl_masuk' => now()->subDays(2),
                'lama_menunggu' => 2,
                'kesediaan_kelas_berjalan' => 'Bersedia',
                'status' => 'Menunggu',
            ]);
        }

        // Sekarang memenuhi syarat >= 5 siswa DP terverifikasi -> berhasil dibuka
        $this->actingAs($this->owner)->post(route('owner.kelas.store'), [
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'nama_guru' => 'Miss Sarah',
            'periode_mulai' => now()->toDateString(),
            'kuota' => 13,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSenin15->id,
            'nama_guru' => 'Miss Sarah',
            'status' => 'Dibuka',
        ]);
    }

    public function test_kirim_penawaran_saves_offer_first_before_whatsapp_and_does_not_auto_place_student(): void
    {
        config(['whatsapp.fonnte_token' => 'test-token-fonnte']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'reason' => 'device disconnected',
            ], 200),
        ]);

        $kelasAktif = Kelas::create([
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSelasa16->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'nama_guru' => 'Miss Rina',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        [, , $pendaftaran] = $this->makeCandidate(
            'Fajar Penawaran',
            'fajar_offer',
            '081234560201',
            'SMA',
            'Belum pernah',
            $this->elementaryLvl1,
            $this->jadwalSenin15,
            true
        );

        $this->actingAs($this->owner)->post(route('owner.penawaran.kirim', $pendaftaran->id), [
            'kelas_id' => $kelasAktif->id,
        ])->assertRedirect(route('owner.dashboard'))->assertSessionHas('success');

        // 1. Penawaran tetap tersimpan meskipun Fonnte gagal/terputus
        $offer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->first();
        $this->assertNotNull($offer);
        $this->assertSame($kelasAktif->id, (int) $offer->kelas_id);
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $offer->status_penawaran);

        // 2. Siswa BELUM langsung ditempatkan sebelum menyetujui penawaran
        $freshPendaftaran = $pendaftaran->fresh();
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $freshPendaftaran->status);
        $this->assertNotSame('Ditempatkan', $freshPendaftaran->status);
        $this->assertSame(5, (int) $kelasAktif->fresh()->jumlah_siswa);

        // 3. Log WA mencatat status Gagal secara akurat (tidak memalsukan berhasil)
        $waLog = WhatsappNotification::where('idempotency_key', 'penempatan:penawaran:' . $offer->id)->first();
        $this->assertNotNull($waLog);
        $this->assertSame(WhatsappNotification::STATUS_GAGAL, $waLog->status_pengiriman);
        $this->assertStringContainsString('disconnected', (string) $waLog->keterangan_kesalahan);
    }

    public function test_chat_siswa_isolates_conversations_and_reports_accurate_fonnte_status(): void
    {
        [$userA, $siswaA, $pA] = $this->makeCandidate(
            'Siswa Alpha',
            'siswa_alpha',
            '081234560301',
            'SMA',
            'Belum pernah',
            $this->elementaryLvl1,
            $this->jadwalSenin15,
            true
        );
        [$userB, $siswaB] = $this->makeCandidate(
            'Siswa Beta',
            'siswa_beta',
            '081234560302',
            'SMP',
            'Belum pernah',
            $this->elementaryLvl1,
            $this->jadwalSenin15,
            false
        );

        // 1. Fonnte device disconnected -> status WA HARUS Gagal (tidak diklaim terkirim), lalu sukses pada pengiriman ke-2
        config(['whatsapp.fonnte_token' => 'test-token-fonnte']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::sequence()
                ->push(['status' => false, 'reason' => 'device disconnected'], 200)
                ->push(['status' => true, 'id' => ['fonnte-msg-999']], 200),
        ]);

        $resFail = $this->actingAs($this->owner)->postJson(route('owner.chat.send', $siswaA->id), [
            'pendaftaran_id' => $pA->id,
            'topik' => 'Ketersediaan Jadwal',
            'pesan' => 'Halo Alpha, jadwal Senin belum dibuka. Apakah bersedia hari Selasa?',
            'kirim_whatsapp' => true,
        ]);

        $resFail->assertStatus(201);
        $this->assertSame(ChatPesan::WA_GAGAL, $resFail->json('chat.wa_status'));
        $this->assertStringContainsString('disconnected', (string) $resFail->json('chat.wa_error'));

        // 2. Fonnte sukses -> status WA Terkirim
        $resOk = $this->actingAs($this->owner)->postJson(route('owner.chat.send', $siswaA->id), [
            'pendaftaran_id' => $pA->id,
            'topik' => 'Jadwal Alternatif',
            'pesan' => 'Kami tawarkan jadwal Selasa/Kamis/Sabtu 16.30.',
            'kirim_whatsapp' => true,
        ]);

        $resOk->assertStatus(201);
        $this->assertSame(ChatPesan::WA_TERKIRIM, $resOk->json('chat.wa_status'));

        // 3. Siswa B belum memberi izin WA -> status WA Dilewati
        $resSkip = $this->actingAs($this->owner)->postJson(route('owner.chat.send', $siswaB->id), [
            'topik' => 'Pendaftaran',
            'pesan' => 'Halo Beta, terima kasih sudah mendaftar.',
            'kirim_whatsapp' => true,
        ]);
        $resSkip->assertStatus(201);
        $this->assertSame(ChatPesan::WA_DILEWATI, $resSkip->json('chat.wa_status'));

        // 4. Isolasi percakapan: chat Alpha tidak muncul di chat Beta dan sebaliknya
        $chatA = $this->actingAs($this->owner)->getJson(route('owner.chat.show', $siswaA->id));
        $chatA->assertOk();
        $this->assertCount(2, $chatA->json('messages'));
        $this->assertStringNotContainsString('Halo Beta', json_encode($chatA->json('messages')));

        $chatB = $this->actingAs($this->owner)->getJson(route('owner.chat.show', $siswaB->id));
        $chatB->assertOk();
        $this->assertCount(1, $chatB->json('messages'));
        $this->assertStringNotContainsString('Halo Alpha', json_encode($chatB->json('messages')));

        // 5. Siswa Alpha dapat melihat dan membalas di portal siswa tanpa melihat pesan Beta
        $this->actingAs($userA)->get(route('siswa.chat.index'))
            ->assertOk()
            ->assertSee('Halo Alpha, jadwal Senin belum dibuka')
            ->assertDontSee('Halo Beta');

        $this->actingAs($userA)->post(route('siswa.chat.send'), [
            'topik' => 'Jadwal Alternatif',
            'pesan' => 'Baik Pak/Bu, saya bersedia hari Selasa.',
        ])->assertRedirect(route('siswa.chat.index'));

        $this->assertDatabaseHas('chat_pesans', [
            'siswa_id' => $siswaA->id,
            'pengirim_role' => ChatPesan::ROLE_SISWA,
            'pesan' => 'Baik Pak/Bu, saya bersedia hari Selasa.',
        ]);
    }

    public function test_backend_rejects_unopened_schedule_on_student_registration(): void
    {
        // Hanya buka 1 kelas Elementary Level 1 di Selasa/Kamis/Sabtu 16.30-18.00
        Kelas::create([
            'level_id' => $this->elementaryLvl1->id,
            'jadwal_id' => $this->jadwalSelasa16->id,
            'nama_guru' => 'Miss Dewi',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        // Siswa mencoba submit langsung ke backend dengan jadwal yang BELUM DIBUKA (Selasa/Kamis/Sabtu 19.00-20.30)
        $response = $this->post('/pendaftaran', [
            'nama_lengkap' => 'Bypass Frontend',
            'no_whatsapp' => '081234560999',
            'email' => 'bypass@iec.test',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Selasa / Kamis / Sabtu',
            'pilihan_waktu' => '19.00–20.30',
        ]);

        $response->assertSessionHasErrors('pilihan_waktu');
        $this->assertDatabaseMissing('siswas', ['nama' => 'Bypass Frontend']);

        // Jadwal yang SUDAH DIBUKA diterima dengan baik
        $okResponse = $this->post('/pendaftaran', [
            'nama_lengkap' => 'Siswa Valid Jadwal',
            'no_whatsapp' => '081234560998',
            'email' => 'validjadwal@iec.test',
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'pilihan_hari' => 'Selasa / Kamis / Sabtu',
            'pilihan_waktu' => '16.30–18.00',
        ]);

        $okResponse->assertRedirect('/buat-akun');
        $this->assertDatabaseHas('siswas', ['nama' => 'Siswa Valid Jadwal']);
    }
}
