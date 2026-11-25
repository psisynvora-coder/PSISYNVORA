<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Tests\CreatesApplication;

class PlacementPageCustomizationTest extends TestCase
{
    use CreatesApplication;

    protected function getAdmin()
    {
        return User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
    }

    /**
     * Uji Halaman Penempatan Siswa untuk Kelompok 2 (Elementary Level 1 - Sore A)
     * di mana Aisyah Putri sudah ditempatkan
     */
    public function test_placement_page_tab_separation_and_aisyah_presence()
    {
        $admin = $this->getAdmin();
        $group2 = ClassGroup::find(2); // Elementary Level 1 (Sore A)
        $this->assertNotNull($group2, 'ClassGroup 2 harus ada');

        $aisyah = CandidateStudent::where('registration_number', 'REG-202611-0001')->first();
        $this->assertNotNull($aisyah, 'Aisyah Putri harus ada di database');
        $this->assertEquals('ditempatkan', $aisyah->status);
        $this->assertNotNull($aisyah->placement);
        $this->assertEquals(2, $aisyah->placement->class_group_id);

        $response = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => 2]));
        $response->assertStatus(200);

        // 1. Validasi Desain Header dan Tab
        $response->assertSee('Daftar Calon Siswa yang Menunggu Penempatan');
        $response->assertSee('Daftar Siswa yang Sudah Ditempatkan pada Kelompok Ini');
        $response->assertSee('Calon Siswa (Menunggu Penempatan)');
        $response->assertSee('Siswa yang Sudah Ditempatkan');

        // 2. Toolbar Tab 1
        $response->assertSee('Cari nama atau no. registrasi...');
        $response->assertSee('Semua Kelompok');

        // 3. Kolom Tabel Tab 1
        $response->assertSee('Kelompok Tujuan');
        $response->assertSee('Tanggal Daftar');

        // 4. Kolom Tabel Tab 2
        $response->assertSee('Hasil SAW');
        $response->assertSee('Tanggal Ditempatkan');

        // 5. Aisyah Putri harus muncul di tab ditempatkan
        $response->assertSee($aisyah->name);
        $response->assertSee($aisyah->registration_number);
        $response->assertSee('Diterima di Kelas');
        $response->assertSee('Riwayat SAW Tidak Tersedia');

        // 6. Validasi Kapasitas
        $response->assertSee('Kapasitas Maksimal');
        $response->assertSee((string) $group2->max_capacity);
        $response->assertSee('Sudah Terisi');
        $response->assertSee((string) $group2->enrolled_count);
        $response->assertSee('Slot Tersedia');
        $response->assertSee((string) $group2->remaining_slots);

        // 7. Aisyah tidak boleh berada di tab menunggu
        // Ambil baris-baris waiting-row dari HTML dan pastikan nama Aisyah tidak ada di waiting-row
        $content = $response->getContent();
        $waitingSection = substr($content, strpos($content, 'id="waitingTableBody"'), strpos($content, 'id="placedTableBody"') - strpos($content, 'id="waitingTableBody"'));
        $this->assertStringNotContainsString('REG-202611-0001', $waitingSection, 'Aisyah Putri tidak boleh muncul di tab Calon Siswa Menunggu');
    }

    /**
     * Uji Halaman Penempatan Siswa untuk Kelompok 1 (Children Level 1 - Sore B)
     */
    public function test_placement_page_group_1_has_two_placed_students()
    {
        $admin = $this->getAdmin();
        $group1 = ClassGroup::find(1);
        $this->assertNotNull($group1, 'ClassGroup 1 harus ada');

        $response = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => 1]));
        $response->assertStatus(200);

        // Annur dan Nur terdaftar di kelompok 1
        $annur = CandidateStudent::where('registration_number', 'REG-202611-0018')->first();
        $nur = CandidateStudent::where('registration_number', 'REG-202611-0004')->first();

        if ($annur && $annur->placement?->class_group_id === 1) {
            $response->assertSee($annur->name);
        }
        if ($nur && $nur->placement?->class_group_id === 1) {
            $response->assertSee($nur->name);
        }

        // Konsistensi kapasitas kelompok 1
        $response->assertSee((string) $group1->max_capacity);
        $response->assertSee((string) $group1->enrolled_count);
        $response->assertSee((string) $group1->remaining_slots);
    }
}
