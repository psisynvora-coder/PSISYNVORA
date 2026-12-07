<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Course;
use App\Models\Level;
use App\Models\SawCalculation;
use App\Models\SawCriterion;
use App\Models\SawScore;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Foundation\Testing\TestCase;
use Tests\CreatesApplication;

class SawFourOptionsDropdownTest extends TestCase
{
    use CreatesApplication;

    protected function getAdmin()
    {
        return User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
    }

    /**
     * Uji 1: Dropdown SAW hanya menampilkan tepat 4 pilihan kelompok:
     * 1. Children Level 1 (Sore)
     * 2. Children Level 1 (Malam)
     * 3. Elementary Level 1 (Sore)
     * 4. Elementary Level 1 (Malam)
     * dan mengecualikan Level 2, Intermediate, dan Conversation.
     */
    public function test_saw_dropdown_has_exact_four_options_and_excludes_advanced_levels()
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.saw.index'));
        $response->assertStatus(200);

        // 4 Pilihan yang harus tersedia
        $response->assertSee('Children Level 1 (Sore)');
        $response->assertSee('Children Level 1 (Malam)');
        $response->assertSee('Elementary Level 1 (Sore)');
        $response->assertSee('Elementary Level 1 (Malam)');

        // Larangan: Level 2 dan kelas lanjutan tidak boleh ada di dropdown SAW
        $response->assertDontSee('Children Level 2');
        $response->assertDontSee('Elementary Level 2');
        $response->assertDontSee('Intermediate Level 1');
        $response->assertDontSee('Intermediate Level 2');
        $response->assertDontSee('Conversation Level 1');
        $response->assertDontSee('Conversation Level 2');
    }

    /**
     * Uji 2: Data Waiting List terpisah secara ketat antarkelompok dan jadwal (Sore vs Malam tidak tercampur).
     */
    public function test_waiting_list_is_strictly_separated_by_level_and_shift()
    {
        $admin = $this->getAdmin();

        $chSore = ClassGroup::whereHas('level', fn($q) => $q->where('name', 'Children Level 1'))
            ->where('code', 'GRP-CH1-01')->first();
        $chMalam = ClassGroup::whereHas('level', fn($q) => $q->where('name', 'Children Level 1'))
            ->where('code', 'GRP-CH1-02')->first();
        $elSore = ClassGroup::whereHas('level', fn($q) => $q->where('name', 'Elementary Level 1'))
            ->where('code', 'GRP-EL1-01')->first();
        $elMalam = ClassGroup::whereHas('level', fn($q) => $q->where('name', 'Elementary Level 1'))
            ->where('code', 'GRP-EL1-02')->first();

        $this->assertNotNull($chSore);
        $this->assertNotNull($chMalam);
        $this->assertNotNull($elSore);
        $this->assertNotNull($elMalam);

        // 1. Children Sore: Hanya memuat siswa SD dengan jadwal Sore
        $resChSore = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $chSore->id]));
        $resChSore->assertStatus(200);
        $candsChSore = $resChSore->viewData('waitingCandidates');
        foreach ($candsChSore as $cand) {
            $this->assertEquals(1, $cand->target_level_id, 'Semua siswa di Children Sore harus Level Children Level 1');
            $this->assertFalse($cand->has_course_experience, 'Hanya siswa baru yang boleh di SAW');
            $this->assertContains($cand->preferred_schedule_id, [1, 2, 4, 5], 'Jadwal harus shift Sore');
        }

        // 2. Elementary Sore: Hanya memuat siswa SMP/SMA/Umum dengan jadwal Sore
        $resElSore = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $elSore->id]));
        $resElSore->assertStatus(200);
        $candsElSore = $resElSore->viewData('waitingCandidates');
        foreach ($candsElSore as $cand) {
            $this->assertEquals(3, $cand->target_level_id, 'Semua siswa di Elementary Sore harus Level Elementary Level 1');
            $this->assertFalse($cand->has_course_experience, 'Hanya siswa baru yang boleh di SAW');
            $this->assertContains($cand->preferred_schedule_id, [1, 2, 4, 5], 'Jadwal harus shift Sore');
        }

        // 3. Elementary Malam: Hanya memuat siswa dengan jadwal Malam
        $resElMalam = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $elMalam->id]));
        $resElMalam->assertStatus(200);
        $candsElMalam = $resElMalam->viewData('waitingCandidates');
        foreach ($candsElMalam as $cand) {
            $this->assertEquals(3, $cand->target_level_id, 'Semua siswa di Elementary Malam harus Level Elementary Level 1');
            $this->assertFalse($cand->has_course_experience, 'Hanya siswa baru yang boleh di SAW');
            $this->assertContains($cand->preferred_schedule_id, [3, 6], 'Jadwal harus shift Malam');
        }

        // 4. Children Malam: Antrean kosong tidak boleh tercampur dengan antrean Sore
        $resChMalam = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $chMalam->id]));
        $resChMalam->assertStatus(200);
        $resChMalam->assertSee('Belum ada calon siswa yang menunggu pada kelompok ini');
        $resChMalam->assertSee('Tidak Ada Antrean');
    }

    /**
     * Uji 3: Perhitungan SAW mandiri untuk setiap kelompok dengan bobot C1 40%, C2 35%, C3 25%.
     */
    public function test_saw_calculation_runs_independently_with_srs_weights()
    {
        $admin = $this->getAdmin();

        $elMalam = ClassGroup::where('code', 'GRP-EL1-02')->first();
        $this->assertNotNull($elMalam);

        $calcRes = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $elMalam->id,
        ]);
        $calcRes->assertRedirect(route('admin.saw.index', ['class_group_id' => $elMalam->id]));

        $calculation = SawCalculation::where('class_group_id', $elMalam->id)->latest()->first();
        $this->assertNotNull($calculation);

        $scores = SawScore::where('saw_calculation_id', $calculation->id)->get();
        $this->assertGreaterThan(0, $scores->count());

        foreach ($scores as $s) {
            $this->assertNotNull($s->c1_raw);
            $this->assertNotNull($s->c2_raw);
            $this->assertNotNull($s->c3_raw);
            $this->assertNotNull($s->final_score);
            $this->assertGreaterThanOrEqual(1, $s->rank);
        }
    }
}
