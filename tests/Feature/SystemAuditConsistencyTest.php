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
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemAuditConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private WaitingListService $service;
    private User $admin;
    private User $owner;
    private User $siswa;
    private Jadwal $jadwal;
    private array $levels = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new WaitingListService();

        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Siswa']);

        $this->admin = User::create([
            'name' => 'Admin Audit',
            'username' => 'admin_audit',
            'email' => 'admin_audit@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Admin@123'),
        ]);
        $this->admin->assignRole('Admin');

        $this->owner = User::create([
            'name' => 'Owner Audit',
            'username' => 'owner_audit',
            'email' => 'owner_audit@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Owner@123'),
        ]);
        $this->owner->assignRole('Owner');

        $this->siswa = User::create([
            'name' => 'Siswa Audit',
            'username' => 'siswa_audit',
            'email' => 'siswa_audit@iec.test',
            'status' => 'aktif',
            'password' => Hash::make('Siswa@123'),
        ]);
        $this->siswa->assignRole('Siswa');

        foreach (['Children', 'Elementary', 'Intermediate', 'Conversation'] as $jenis) {
            foreach (['Level 1', 'Level 2'] as $lvl) {
                $this->levels["$jenis $lvl"] = Level::create([
                    'jenis_kelas' => $jenis,
                    'nama_level' => $lvl,
                ]);
            }
        }

        $this->jadwal = Jadwal::create([
            'hari' => 'Senin/Rabu/Jumat',
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:30:00',
            'deskripsi' => 'Sen/Rab/Jum 15.00â€“16.30',
        ]);

        KriteriaSaw::create(['kode' => 'C1', 'nama_kriteria' => 'Lama Menunggu', 'jenis' => 'Benefit', 'bobot' => 0.40]);
        KriteriaSaw::create(['kode' => 'C2', 'nama_kriteria' => 'Kecocokan Jadwal', 'jenis' => 'Benefit', 'bobot' => 0.35]);
        KriteriaSaw::create(['kode' => 'C3', 'nama_kriteria' => 'Kesediaan Kelas Berjalan', 'jenis' => 'Benefit', 'bobot' => 0.25]);
    }

    public function test_all_eight_class_categories_appear_and_full_and_two_month_classes_block_admission(): void
    {
        $kelasFull = Kelas::create([
            'level_id' => $this->levels['Children Level 1']->id,
            'jadwal_id' => $this->jadwal->id,
            'jenjang_pendidikan' => 'Umum',
            'kuota' => 13,
            'jumlah_siswa' => 13,
            'periode_mulai' => now()->subWeeks(2)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Penuh',
        ]);

        $kelasTwoMonths = Kelas::create([
            'level_id' => $this->levels['Elementary Level 1']->id,
            'jadwal_id' => $this->jadwal->id,
            'jenjang_pendidikan' => 'Umum',
            'kuota' => 13,
            'jumlah_siswa' => 8,
            'periode_mulai' => now()->subMonths(3)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $this->assertFalse($this->service->isClassAcceptingStudents($kelasFull));
        $this->assertFalse($this->service->isClassAcceptingStudents($kelasTwoMonths));

        $resp = $this->actingAs($this->admin)->get('/admin/data-kelas')->assertOk();
        foreach (array_keys($this->levels) as $catName) {
            $resp->assertSee($catName);
        }
        $resp->assertSee('Penuh')->assertSee('Ditutup');
    }

    public function test_saw_computation_and_strict_saw_order_placement_across_modules(): void
    {
        $kelasOpen = Kelas::create([
            'level_id' => $this->levels['Intermediate Level 1']->id,
            'jadwal_id' => $this->jadwal->id,
            'jenjang_pendidikan' => 'Umum',
            'kuota' => 13,
            'jumlah_siswa' => 11,
            'periode_mulai' => now()->subWeeks(1)->toDateString(),
            'status_periode' => 'Berjalan',
            'status' => 'Dibuka',
        ]);

        $s1 = Siswa::create([
            'nama' => 'Kandidat Lama',
            'no_whatsapp' => '081211111111',
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(14)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p1 = Pendaftaran::create([
            'siswa_id' => $s1->id,
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'jadwal_id' => $this->jadwal->id,
            'tgl_daftar' => now()->subDays(14),
            'status' => 'Menunggu Penempatan',
        ]);
        $this->service->assignPlacementByOwner($p1, $kelasOpen);
        $this->service->submitPaymentProof($p1->fresh(), 'bukti/s1.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p1->fresh(), true, null, $this->admin->id);
        $wl1 = WaitingList::where('pendaftaran_id', $p1->id)->firstOrFail();
        $wl1->update(['lama_menunggu' => 14, 'kesediaan_kelas_berjalan' => 'Bersedia']);

        $s2 = Siswa::create([
            'nama' => 'Kandidat Baru',
            'no_whatsapp' => '081222222222',
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->subDays(2)->toDateString(),
            'status' => 'Menunggu',
        ]);
        $p2 = Pendaftaran::create([
            'siswa_id' => $s2->id,
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'jadwal_id' => $this->jadwal->id,
            'tgl_daftar' => now()->subDays(2),
            'status' => 'Menunggu Penempatan',
        ]);
        $this->service->assignPlacementByOwner($p2, $kelasOpen);
        $this->service->submitPaymentProof($p2->fresh(), 'bukti/s2.jpg', 'Tunai');
        $this->service->verifyPaymentByAdmin($p2->fresh(), true, null, $this->admin->id);
        $wl2 = WaitingList::where('pendaftaran_id', $p2->id)->firstOrFail();
        $wl2->update(['lama_menunggu' => 2, 'kesediaan_kelas_berjalan' => 'Tidak Bersedia']);

        // Run SAW via controller endpoint
        $this->actingAs($this->admin)->post('/admin/proses-saw/hitung', [
            'kelas_id' => $kelasOpen->id,
        ])->assertRedirect('/admin/proses-saw?kelas_id=' . $kelasOpen->id);

        $wl1->refresh();
        $wl2->refresh();
        $this->assertSame(1, (int) $wl1->ranking);
        $this->assertSame(2, (int) $wl2->ranking);

        // Attempting to place Rank #2 before Rank #1 must be rejected
        $this->actingAs($this->admin)->post('/admin/penempatan-siswa/' . $wl2->id)
            ->assertSessionHasErrors('penempatan');

        // Placing Rank #1 succeeds and increments class student count to 12
        $this->actingAs($this->admin)->post('/admin/penempatan-siswa/' . $wl1->id)
            ->assertRedirect('/admin/penempatan-siswa?kelas_id=' . $kelasOpen->id);

        $this->assertSame(12, (int) $kelasOpen->fresh()->jumlah_siswa);
        $this->assertSame('Ditempatkan', $wl1->fresh()->status);
    }

    public function test_level_1_to_level_2_exam_progression_rule(): void
    {
        $kelas = Kelas::create([
            'level_id' => $this->levels['Conversation Level 1']->id,
            'jadwal_id' => $this->jadwal->id,
            'jenjang_pendidikan' => 'Umum',
            'kuota' => 13,
            'jumlah_siswa' => 5,
            'status_periode' => 'Selesai',
            'status' => 'Dibuka',
        ]);

        $siswaPass = Siswa::create([
            'nama' => 'Siswa Lulus',
            'no_whatsapp' => '081233333333',
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Aktif',
        ]);
        DB::table('hasil_ujians')->insert([
            'siswa_id' => $siswaPass->id,
            'kelas_id' => $kelas->id,
            'level_id' => $this->levels['Conversation Level 1']->id,
            'tgl_ujian' => now()->toDateString(),
            'status_hasil' => 'Lulus',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $siswaFail = Siswa::create([
            'nama' => 'Siswa Mengulang',
            'no_whatsapp' => '081244444444',
            'jenjang_pendidikan' => 'Umum',
            'riwayat_kursus' => 'Belum pernah',
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Aktif',
        ]);
        DB::table('hasil_ujians')->insert([
            'siswa_id' => $siswaFail->id,
            'kelas_id' => $kelas->id,
            'level_id' => $this->levels['Conversation Level 1']->id,
            'tgl_ujian' => now()->toDateString(),
            'status_hasil' => 'Tidak Lulus',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue($this->service->canAdvanceToLevel2($siswaPass->id, 'Conversation'));
        $this->assertFalse($this->service->canAdvanceToLevel2($siswaFail->id, 'Conversation'));
    }

    public function test_rbac_enforcement_across_siswa_admin_and_owner(): void
    {
        $this->actingAs($this->siswa)->get('/siswa/dashboard')->assertOk();
        $this->actingAs($this->siswa)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->siswa)->get('/owner/dashboard')->assertForbidden();

        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($this->admin)->get('/siswa/dashboard')->assertForbidden();
        $this->actingAs($this->admin)->get('/owner/dashboard')->assertForbidden();

        $this->actingAs($this->owner)->get('/owner/dashboard')->assertOk();
        $this->actingAs($this->owner)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->owner)->get('/siswa/dashboard')->assertForbidden();
    }
}
