<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Level;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\WaitingList;
use Tests\TestCase;

class NewRegistrationFlowTest extends TestCase
{
    /**
     * Jalur A: Siswa Belum Pernah Kursus Jenjang SD
     * - Ditempatkan otomatis ke Children Level 1
     * - Wajib memilih jadwal
     * - Masuk waiting list dengan status menunggu
     */
    public function test_unexperienced_sd_automatically_directed_to_children_l1_and_enters_waiting_list()
    {
        $slot = ScheduleSlot::first();
        $uniquePhone = '0815' . rand(10000000, 99999999);

        $response = $this->post(route('register.store'), [
            'name' => 'Siswa SD Baru',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SD',
            'has_course_experience' => 0,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertEquals('SD', $cand->education_level);
        $this->assertEquals('Children Level 1', $cand->targetLevel->name);
        $this->assertEquals('menunggu', $cand->status);
        $this->assertEquals('tidak_perlu', $cand->placement_test_status);
        $this->assertEquals($slot->id, $cand->preferred_schedule_id);

        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals($cand->target_level_id, $wl->level_id);
        $this->assertEquals($slot->id, $wl->schedule_slot_id);
        $this->assertEquals('menunggu', $wl->status);

        // Cleanup
        $wl->delete();
        $cand->user?->delete();
        $cand->delete();
    }

    /**
     * Jalur A: Siswa Belum Pernah Kursus Jenjang SMP/SMA/Umum
     * - Ditempatkan otomatis ke Elementary Level 1
     * - Wajib memilih jadwal
     * - Masuk waiting list dengan status menunggu
     */
    public function test_unexperienced_smp_sma_umum_automatically_directed_to_elementary_l1()
    {
        $slot = ScheduleSlot::first();

        foreach (['SMP', 'SMA', 'Mahasiswa/Umum'] as $edu) {
            $uniquePhone = '0816' . rand(10000000, 99999999);

            $response = $this->post(route('register.store'), [
                'name' => 'Siswa Baru ' . $edu,
                'whatsapp' => $uniquePhone,
                'education_level' => $edu,
                'has_course_experience' => 0,
                'preferred_schedule_id' => $slot->id,
            ]);

            $response->assertRedirect(route('siswa.dashboard'));

            $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
            $this->assertNotNull($cand);
            $this->assertEquals('Elementary Level 1', $cand->targetLevel->name);
            $this->assertEquals('menunggu', $cand->status);
            $this->assertEquals('tidak_perlu', $cand->placement_test_status);

            $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
            $this->assertNotNull($wl);
            $this->assertEquals($cand->target_level_id, $wl->level_id);

            // Cleanup
            $wl->delete();
            $cand->user?->delete();
            $cand->delete();
        }
    }

    /**
     * Jalur A: Siswa Belum Pernah Kursus wajib memilih jadwal
     */
    public function test_unexperienced_student_must_select_schedule()
    {
        $uniquePhone = '0817' . rand(10000000, 99999999);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Siswa Tanpa Jadwal',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 0,
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('preferred_schedule_id');
        $this->assertDatabaseMissing('candidate_students', ['whatsapp' => $uniquePhone]);
    }

    /**
     * Jalur B: Siswa Pernah Kursus
     * - Tidak mengisi kelas, level, dan jadwal
     * - Menjadi status menunggu_tes
     * - Belum masuk waiting list
     * - Owner dapat mengisi hasil tes dan menetapkan kelas, level, dan jadwal
     */
    public function test_experienced_student_registers_without_schedule_and_level_and_waits_for_owner_test()
    {
        $uniquePhone = '0818' . rand(10000000, 99999999);

        // Mendaftar tanpa preferred_schedule_id dan tanpa target_level_id
        $response = $this->post(route('register.store'), [
            'name' => 'Siswa Pernah Kursus Baru',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 1,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertEquals('menunggu_tes', $cand->status);
        $this->assertEquals('menunggu_tes', $cand->placement_test_status);
        $this->assertNull($cand->target_level_id);
        $this->assertNull($cand->preferred_schedule_id);

        // Belum masuk waiting list
        $this->assertDatabaseMissing('waiting_lists', ['candidate_student_id' => $cand->id]);

        // Owner melakukan tes penempatan
        $owner = User::where('role', 'owner')->first();
        $targetLevel = Level::where('name', 'Intermediate Level 1')->first();
        $slot = ScheduleSlot::first();

        $assessResponse = $this->actingAs($owner)->post(route('owner.placement-tests.assess', $cand->id), [
            'placement_test_score' => 90,
            'target_level_id' => $targetLevel->id,
            'preferred_schedule_id' => $slot->id,
            'placement_test_notes' => 'Tingkat intermediate sesuai kemampuan tes percakapan.',
        ]);

        $assessResponse->assertSessionHas('success');

        $cand->refresh();
        $this->assertEquals('menunggu', $cand->status);
        $this->assertEquals('selesai', $cand->placement_test_status);
        $this->assertEquals($targetLevel->id, $cand->target_level_id);
        $this->assertEquals($slot->id, $cand->preferred_schedule_id);
        $this->assertEquals(90, $cand->placement_test_score);

        // Sekarang sudah masuk waiting list kelompok tujuan
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals($targetLevel->id, $wl->level_id);
        $this->assertEquals($slot->id, $wl->schedule_slot_id);
        $this->assertEquals('menunggu', $wl->status);

        // Cleanup
        $wl->delete();
        $cand->user?->delete();
        $cand->delete();
    }
}
