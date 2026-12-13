<?php

namespace Tests\Feature;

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
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScheduleOfferWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $studentUser;
    private Pendaftaran $pendaftaran;
    private Kelas $kelasEl1SlotA;
    private Kelas $kelasEl1SlotB;
    private Kelas $kelasCh1;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->owner = User::create([
            'name' => 'Owner IEC',
            'username' => 'owner_offer',
            'email' => 'owner_offer@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->studentUser = User::create([
            'name' => 'Rina Amelia',
            'username' => 'rina_offer',
            'email' => 'rina_offer@iec.test',
            'no_whatsapp' => '081255556666',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $this->studentUser->assignRole('Siswa');

        $lvlEl1 = Level::create(['jenis_kelas' => 'Elementary', 'nama_level' => 'Level 1']);
        $lvlCh1 = Level::create(['jenis_kelas' => 'Children', 'nama_level' => 'Level 1']);

        $jdwA = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);
        $jdwB = Jadwal::create([
            'hari' => 'Selasa/Kamis/Sabtu',
            'jam_mulai' => '16:30:00',
            'jam_selesai' => '18:00:00',
            'deskripsi' => 'Sel/Kam/Sab 16.30â€“18.00',
        ]);

        $this->kelasEl1SlotA = Kelas::create([
            'level_id' => $lvlEl1->id,
            'jadwal_id' => $jdwA->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $this->kelasEl1SlotB = Kelas::create([
            'level_id' => $lvlEl1->id,
            'jadwal_id' => $jdwB->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 4,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $this->kelasCh1 = Kelas::create([
            'level_id' => $lvlCh1->id,
            'jadwal_id' => $jdwB->id,
            'jenjang_pendidikan' => 'SMA/SMK',
            'kuota' => 13,
            'jumlah_siswa' => 3,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $siswa = Siswa::create([
            'user_id' => $this->studentUser->id,
            'nama' => 'Rina Amelia',
            'no_whatsapp' => '081255556666',
            'whatsapp_consent' => true,
            'whatsapp_consent_at' => now(),
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => 'SMA',
            'riwayat_kursus' => 'Belum pernah',
            'level_id' => null,
            'jadwal_id' => $jdwA->id,
            'tgl_daftar' => now(),
            'status' => 'Pendaftaran Berhasil',
        ]);
    }

    public function test_complete_schedule_offer_rejection_reoffer_and_acceptance_workflow(): void
    {
        Config::set('whatsapp.access_token', 'mock-token');
        Config::set('whatsapp.phone_number_id', '999888777');
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OFFER_1']]], 200),
        ]);

        // 1. Owner sends Offer #1 (Slot A) -> Status: Menunggu Respons Siswa + WA sent
        $this->actingAs($this->owner)
            ->post('/owner/penawaran/' . $this->pendaftaran->id, ['kelas_id' => $this->kelasEl1SlotA->id])
            ->assertRedirect('/owner/dashboard');

        $offer1 = PenawaranJadwal::firstOrFail();
        $this->assertSame(1, $offer1->urutan_penawaran);
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $offer1->status_penawaran);
        $this->assertSame(1, WhatsappNotification::count());

        // Student cannot pay DP while offer is awaiting response
        $this->actingAs($this->studentUser)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertViewHas('canUploadPayment', false);

        // 2. Student rejects Offer #1 with reason & alternative preference
        $this->actingAs($this->studentUser)
            ->post('/siswa/penawaran-jadwal/' . $offer1->id . '/tolak', [
                'alasan_penolakan' => 'Bentrok dengan jam ekstrakurikuler sekolah.',
                'alternatif_hari' => 'Selasa / Kamis / Sabtu',
                'alternatif_waktu' => '16.30â€“18.00',
            ])
            ->assertRedirect('/siswa/penawaran-jadwal');

        $offer1->refresh();
        $this->assertSame(PenawaranJadwal::STATUS_TIDAK_SESUAI, $offer1->status_penawaran);
        $this->assertSame(PenawaranJadwal::PENGAJUAN_MENUNGGU_OWNER, $offer1->status_pengajuan);
        $this->assertNull(WaitingList::where('pendaftaran_id', $this->pendaftaran->id)->first());

        // 3. Owner sees request on dashboard and opens detail page
        $this->actingAs($this->owner)->get('/owner/dashboard')
            ->assertOk()
            ->assertSee('Rina Amelia')
            ->assertSee('Bentrok dengan jam ekstrakurikuler sekolah.');

        $this->actingAs($this->owner)->get('/owner/pengajuan-jadwal/' . $offer1->id)
            ->assertOk()
            ->assertSee('Sel/Kam/Sab 16.30â€“18.00')
            ->assertSee('Kirim Penawaran Jadwal Baru');

        // Attempting to re-offer a DIFFERENT level (Children instead of Elementary) is rejected
        $this->actingAs($this->owner)
            ->post('/owner/pengajuan-jadwal/' . $offer1->id . '/tawarkan-ulang', ['kelas_id' => $this->kelasCh1->id])
            ->assertSessionHasErrors('penawaran');

        // 4. Owner sends Offer #2 (same level Elementary L1, Slot B) -> preserves Offer #1 history!
        $this->actingAs($this->owner)
            ->post('/owner/pengajuan-jadwal/' . $offer1->id . '/tawarkan-ulang', ['kelas_id' => $this->kelasEl1SlotB->id])
            ->assertRedirect('/owner/dashboard');

        $this->assertSame(2, PenawaranJadwal::where('pendaftaran_id', $this->pendaftaran->id)->count());
        $offer2 = PenawaranJadwal::where('urutan_penawaran', 2)->firstOrFail();
        $this->assertSame(PenawaranJadwal::STATUS_MENUNGGU_RESPONS, $offer2->status_penawaran);
        $this->assertSame($this->owner->id, (int) $offer2->owner_id);
        $this->assertSame(PenawaranJadwal::PENGAJUAN_SELESAI, $offer1->fresh()->status_pengajuan);

        // 5. Student accepts Offer #2 -> redirects to DP payment, unlocks DP payment, still NOT in waiting list yet
        $this->actingAs($this->studentUser)
            ->post('/siswa/penawaran-jadwal/' . $offer2->id . '/terima')
            ->assertRedirect('/siswa/pembayaran');

        $this->assertSame(PenawaranJadwal::STATUS_DITERIMA, $offer2->fresh()->status_penawaran);
        $this->assertNotNull($offer2->fresh()->responded_at);
        $this->assertNull(WaitingList::where('pendaftaran_id', $this->pendaftaran->id)->first());

        $this->actingAs($this->studentUser)->get('/siswa/pembayaran')
            ->assertOk()
            ->assertViewHas('canUploadPayment', true);
    }

    public function test_max_three_offers_closes_process_blocks_fourth_and_allows_clean_re_registration(): void
    {
        Config::set('whatsapp.access_token', null);

        // Offer #1 -> rejected
        $this->actingAs($this->owner)
            ->post('/owner/penawaran/' . $this->pendaftaran->id, ['kelas_id' => $this->kelasEl1SlotA->id])
            ->assertRedirect('/owner/dashboard');
        $o1 = PenawaranJadwal::where('urutan_penawaran', 1)->firstOrFail();
        $this->actingAs($this->studentUser)
            ->post('/siswa/penawaran-jadwal/' . $o1->id . '/tolak', ['alasan_penolakan' => 'Alasan penolakan pertama'])
            ->assertRedirect('/siswa/penawaran-jadwal');

        // Offer #2 -> rejected
        $this->actingAs($this->owner)
            ->post('/owner/pengajuan-jadwal/' . $o1->id . '/tawarkan-ulang', ['kelas_id' => $this->kelasEl1SlotB->id])
            ->assertRedirect('/owner/dashboard');
        $o2 = PenawaranJadwal::where('urutan_penawaran', 2)->firstOrFail();
        $this->actingAs($this->studentUser)
            ->post('/siswa/penawaran-jadwal/' . $o2->id . '/tolak', ['alasan_penolakan' => 'Alasan penolakan kedua'])
            ->assertRedirect('/siswa/penawaran-jadwal');

        // Offer #3 -> rejected -> process CLOSED with closed_at
        $this->actingAs($this->owner)
            ->post('/owner/pengajuan-jadwal/' . $o2->id . '/tawarkan-ulang', ['kelas_id' => $this->kelasEl1SlotA->id])
            ->assertRedirect('/owner/dashboard');
        $o3 = PenawaranJadwal::where('urutan_penawaran', 3)->firstOrFail();
        $this->actingAs($this->studentUser)
            ->post('/siswa/penawaran-jadwal/' . $o3->id . '/tolak', ['alasan_penolakan' => 'Alasan penolakan ketiga'])
            ->assertRedirect('/siswa/penawaran-jadwal');

        $o3->refresh();
        $this->assertSame(PenawaranJadwal::STATUS_DITUTUP, $o3->status_penawaran);
        $this->assertNotNull($o3->closed_at);
        $this->assertSame(PenawaranJadwal::STATUS_DITUTUP, $this->pendaftaran->fresh()->status);

        // Attempt 4th offer -> REJECTED by system
        $this->actingAs($this->owner)
            ->post('/owner/pengajuan-jadwal/' . $o3->id . '/tawarkan-ulang', ['kelas_id' => $this->kelasEl1SlotB->id])
            ->assertSessionHasErrors('penawaran');
        $this->assertSame(3, PenawaranJadwal::where('pendaftaran_id', $this->pendaftaran->id)->count());

        // Student sees closed notice and clicks Daftar Ulang -> creates BRAND NEW Pendaftaran
        $this->actingAs($this->studentUser)->get('/siswa/penawaran-jadwal')
            ->assertOk()
            ->assertSee(PenawaranJadwal::STATUS_DITUTUP)
            ->assertSee('Daftar Ulang');

        $this->actingAs($this->studentUser)->post('/siswa/daftar-ulang', [
            'pilihan_hari' => 'Selasa / Kamis / Sabtu',
            'pilihan_waktu' => '16.30–18.00',
        ])->assertRedirect('/siswa/penawaran-jadwal');

        $newPendaftaran = Pendaftaran::where('siswa_id', $this->pendaftaran->siswa_id)
            ->where('id', '!=', $this->pendaftaran->id)
            ->firstOrFail();

        $this->assertSame('Menunggu Penempatan Owner', $newPendaftaran->status);
        $this->assertNotNull($o3->fresh()->closed_at);
        $this->assertSame(PenawaranJadwal::STATUS_DITUTUP, $this->pendaftaran->fresh()->status);

        // Old 3-offer history is preserved and NOT mixed with new registration
        $this->assertSame(3, PenawaranJadwal::where('pendaftaran_id', $this->pendaftaran->id)->count());
        $this->assertSame(0, PenawaranJadwal::where('pendaftaran_id', $newPendaftaran->id)->count());

        // New registration starts again at Offer #1 and student can accept Offer #1
        $this->actingAs($this->owner)
            ->post('/owner/penawaran/' . $newPendaftaran->id, ['kelas_id' => $this->kelasEl1SlotB->id])
            ->assertRedirect('/owner/dashboard');

        $newOffer1 = PenawaranJadwal::where('pendaftaran_id', $newPendaftaran->id)->firstOrFail();
        $this->assertSame(1, $newOffer1->urutan_penawaran);

        $this->actingAs($this->studentUser)
            ->post('/siswa/penawaran-jadwal/' . $newOffer1->id . '/terima')
            ->assertRedirect('/siswa/pembayaran');

        $this->assertSame(PenawaranJadwal::STATUS_DITERIMA, $newOffer1->fresh()->status_penawaran);
    }
}
