<?php

namespace Tests\Feature;

use App\Models\ClassGroup;
use App\Models\ClassOpeningRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerModuleTest extends TestCase
{
    protected function getOwnerUser(): User
    {
        return User::where('role', 'owner')->first() ?? User::factory()->create([
            'role' => 'owner',
            'password' => bcrypt('password'),
        ]);
    }

    protected function getSiswaUser(): User
    {
        return User::where('role', 'siswa')->first() ?? User::factory()->create([
            'role' => 'siswa',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_owner_can_access_dashboard()
    {
        $owner = $this->getOwnerUser();

        $response = $this->actingAs($owner)->get(route('owner.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Owner');
        $response->assertSee('CALON SISWA BARU');
        $response->assertSee('WAITING LIST');
        $response->assertSee('KELOMPOK KELAS');
        $response->assertSee('Monitoring Periode & Ujian', false);
        $response->assertSee('Ringkasan Waiting List per Kelompok');
    }

    public function test_owner_can_access_monitoring_page()
    {
        $owner = $this->getOwnerUser();

        $response = $this->actingAs($owner)->get(route('owner.monitoring'));

        $response->assertStatus(200);
        $response->assertSee('Monitoring Periode & Ujian', false);
        $response->assertSee('Pemantauan kelompok kelas');
        $response->assertSee('Lihat laporan');
        $response->assertSee('Evaluasi pembukaan kelas');
    }

    public function test_owner_can_access_and_update_rules()
    {
        $owner = $this->getOwnerUser();

        $response = $this->actingAs($owner)->get(route('owner.rules'));
        $response->assertStatus(200);
        $response->assertSee('Aturan Pembukaan Kelas');
        $response->assertSee('Minimal calon siswa');
        $response->assertSee('Maksimal per kelompok');

        // Test update rules
        $postResponse = $this->actingAs($owner)->post(route('owner.rules.update'), [
            'min_students' => 6,
            'max_students' => 14,
            'require_previous_period_completed' => 1,
            'require_previous_exam_completed' => 1,
            'rule_no_experience_placement' => 'Penempatan awal jenjang pendidikan.',
            'rule_with_experience_placement' => 'Wajib tes.',
        ]);

        $postResponse->assertRedirect(route('owner.rules'));
        $postResponse->assertSessionHas('success');

        $this->assertDatabaseHas('class_opening_rules', [
            'min_students' => 6,
            'max_students' => 14,
            'require_previous_period_completed' => 1,
            'require_previous_exam_completed' => 1,
        ]);
    }

    public function test_owner_can_access_evaluations_and_run_evaluation()
    {
        $owner = $this->getOwnerUser();

        $response = $this->actingAs($owner)->get(route('owner.evaluations'));
        $response->assertStatus(200);
        $response->assertSee('Evaluasi Pembukaan Kelas');
        $response->assertSee('Hasil evaluasi per kelompok');
        $response->assertSee('Evaluasi ulang');

        // Run evaluation
        $postResponse = $this->actingAs($owner)->post(route('owner.evaluations.process'));
        $postResponse->assertRedirect(route('owner.evaluations'));
        $postResponse->assertSessionHas('success');
    }

    public function test_owner_can_access_reports_and_print_view()
    {
        $owner = $this->getOwnerUser();

        $response = $this->actingAs($owner)->get(route('owner.reports'));
        $response->assertStatus(200);
        $response->assertSee('Laporan Operasional IEC');
        $response->assertSee('Ringkasan waiting list per kelompok');
        $response->assertSee('Catatan laporan');

        $printResponse = $this->actingAs($owner)->get(route('owner.reports', ['print' => 1]));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('INTERNATIONAL ENGLISH COURSE (IEC)');
        $printResponse->assertSee('Cetak / Simpan PDF');
    }

    public function test_non_owner_cannot_access_owner_pages()
    {
        $siswa = $this->getSiswaUser();

        $response = $this->actingAs($siswa)->get(route('owner.dashboard'));
        $response->assertStatus(403);

        $response2 = $this->actingAs($siswa)->get(route('owner.monitoring'));
        $response2->assertStatus(403);
    }
}

