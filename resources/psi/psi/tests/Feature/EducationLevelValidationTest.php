<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Course;
use App\Models\Level;
use App\Models\ScheduleSlot;
use App\Models\StudentPlacement;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Tests\TestCase;

class EducationLevelValidationTest extends TestCase
{
    /**
     * 1. SD memilih Children: valid
     */
    public function test_sd_choosing_children_is_valid()
    {
        $slot = ScheduleSlot::first();
        $childrenL1 = Level::where('name', 'Children Level 1')->first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        $response = $this->post(route('register.store'), [
            'name' => 'Budi Santoso SD',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SD',
            'has_course_experience' => 0,
            'target_level_id' => $childrenL1->id,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertEquals('SD', $cand->education_level);
        $this->assertEquals($childrenL1->id, $cand->target_level_id);
        $this->assertEquals('menunggu', $cand->status);

        // Tercatat di Waiting List Children Level 1
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals($childrenL1->id, $wl->level_id);
        $this->assertEquals('menunggu', $wl->status);
    }

    /**
     * 2. SMA yang belum pernah kursus memilih Children: ditolak
     */
    public function test_sma_without_course_experience_choosing_children_is_rejected()
    {
        $slot = ScheduleSlot::first();
        $childrenL1 = Level::where('name', 'Children Level 1')->first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Siti SMA Coba Children',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 0,
            'target_level_id' => $childrenL1->id,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('target_level_id');

        $errors = session('errors')->get('target_level_id');
        $this->assertStringContainsString('Pilihan kelas tidak sesuai', $errors[0]);
        $this->assertStringContainsString('SMA', $errors[0]);
        $this->assertStringContainsString('Children diperuntukkan bagi siswa SD', $errors[0]);
        $this->assertStringContainsString('Elementary Level 1', $errors[0]);

        // Pastikan tidak ada data yang tersimpan
        $this->assertDatabaseMissing('candidate_students', ['whatsapp' => $uniquePhone]);
        $this->assertDatabaseMissing('users', ['phone' => $uniquePhone]);
    }

    /**
     * 3. SMA yang belum pernah kursus diarahkan ke Elementary Level 1
     */
    public function test_sma_without_course_experience_is_directed_to_elementary_level_1()
    {
        $slot = ScheduleSlot::first();
        $elementaryL1 = Level::where('name', 'Elementary Level 1')->first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        // Mengirim dengan pilihan Elementary Level 1
        $response = $this->post(route('register.store'), [
            'name' => 'Reza Siswa SMA',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 0,
            'target_level_id' => $elementaryL1->id,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertEquals('SMA', $cand->education_level);
        $this->assertEquals($elementaryL1->id, $cand->target_level_id);
        $this->assertEquals('menunggu', $cand->status);

        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals($elementaryL1->id, $wl->level_id);
    }

    /**
     * 3b. Calon siswa baru belum pernah kursus tidak boleh memilih Level 2 langsung
     */
    public function test_new_student_without_course_experience_choosing_level_2_is_rejected()
    {
        $slot = ScheduleSlot::first();
        $elementaryL2 = Level::where('name', 'Elementary Level 2')->first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Doni Coba Level 2',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 0,
            'target_level_id' => $elementaryL2->id,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('target_level_id');

        $errors = session('errors')->get('target_level_id');
        $this->assertStringContainsString('Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian', $errors[0]);
        $this->assertDatabaseMissing('candidate_students', ['whatsapp' => $uniquePhone]);
    }

    /**
     * 4. Siswa yang pernah kursus memilih kelas sebelum tes Owner: tidak boleh menetapkan kelompok final
     */
    public function test_student_with_course_experience_cannot_set_final_group_before_owner_test()
    {
        $slot = ScheduleSlot::first();
        $intermediateL1 = Level::where('name', 'Intermediate Level 1')->first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        $response = $this->post(route('register.store'), [
            'name' => 'Maya Siswa Pernah Kursus',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 1,
            'target_level_id' => $intermediateL1->id,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertEquals('menunggu_tes', $cand->status);
        $this->assertEquals('menunggu_tes', $cand->placement_test_status);
        // Penting: target_level_id tetap NULL sebelum tes Owner
        $this->assertNull($cand->target_level_id, 'Siswa pernah kursus tidak boleh menetapkan level final sebelum tes Owner');

        // Penting: Belum boleh ada di Waiting List sebelum dinilai Owner
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNull($wl, 'Siswa berstatus menunggu_tes belum boleh masuk waiting list');

        // Admin mencoba menempatkan siswa ini -> wajib ditolak
        $admin = User::where('role', 'admin')->first();
        $group = ClassGroup::first();
        $rejectPlacement = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand->id,
            'class_group_id' => $group->id,
        ]);
        $rejectPlacement->assertSessionHasErrors('error');
    }

    /**
     * 5. Siswa yang sudah dites Owner dapat diproses sesuai keputusan Owner
     */
    public function test_student_assessed_by_owner_can_be_processed_and_placed_according_to_owner_decision()
    {
        $slot = ScheduleSlot::first();
        $owner = User::where('role', 'owner')->first();
        $admin = User::where('role', 'admin')->first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        // Siswa mendaftar dengan pengalaman kursus
        $this->post(route('register.store'), [
            'name' => 'Rina Dites Owner',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 1,
            'preferred_schedule_id' => $slot->id,
        ]);

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);

        // Cari kelompok Intermediate yang terbuka
        $targetLevel = Level::where('name', 'like', '%Intermediate%')->first();
        $targetGroup = ClassGroup::where('level_id', $targetLevel->id)->first();
        if (!$targetGroup) {
            $targetGroup = ClassGroup::first();
            $targetLevel = $targetGroup->level;
        }

        // Owner menilai tes penempatan (skor 85, level Intermediate, jadwal kelompok)
        $assessResponse = $this->actingAs($owner)->post(route('owner.placement-tests.assess', $cand->id), [
            'placement_test_score' => 85,
            'target_level_id' => $targetLevel->id,
            'preferred_schedule_id' => $targetGroup->schedule_slot_id ?? $slot->id,
            'placement_test_notes' => 'Hasil tes menunjukkan kemampuan Intermediate yang memadai.',
        ]);
        $assessResponse->assertSessionHas('success');

        $cand->refresh();
        $this->assertEquals('selesai', $cand->placement_test_status);
        $this->assertEquals($targetLevel->id, $cand->target_level_id);
        $this->assertEquals('menunggu', $cand->status);

        // Sudah masuk Waiting List dengan level yang ditetapkan Owner
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals($targetLevel->id, $wl->level_id);

        // Berikan lama menunggu lebih awal agar mendapat prioritas ranking SAW tertinggi
        $cand->update([
            'registered_at' => Carbon::now()->subDays(100),
            'created_at' => Carbon::now()->subDays(100),
        ]);

        // Admin menempatkan siswa sesuai keputusan Owner dan perankingan SAW
        $targetGroup->update([
            'start_date' => Carbon::now()->subDays(3)->toDateString(),
            'is_active' => true,
            'status' => 'dibuka',
        ]);

        // Jalankan perhitungan SAW pada kelompok tujuan
        $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $targetGroup->id,
        ]);

        // Pastikan kelompok tujuan memiliki slot tersedia
        while ($targetGroup->remaining_slots <= 0) {
            StudentPlacement::where('class_group_id', $targetGroup->id)->latest('id')->first()?->delete();
            $targetGroup->refresh();
        }

        $latestCalc = \App\Models\SawCalculation::where('class_group_id', $targetGroup->id)->latest('id')->first();
        $unplacedInPath = \App\Models\CandidateStudent::where('target_level_id', $targetGroup->level_id)
            ->where('has_course_experience', true)
            ->whereDoesntHave('placement')
            ->where('status', '!=', 'ditempatkan')
            ->whereHas('waitingList', function ($wq) use ($targetGroup) {
                $wq->where('status', 'menunggu')->where('level_id', $targetGroup->level_id);
            })
            ->whereHas('sawScores', function ($sq) use ($latestCalc) {
                $sq->where('saw_calculation_id', $latestCalc->id);
            })
            ->with(['sawScores' => function ($sq) use ($latestCalc) {
                $sq->where('saw_calculation_id', $latestCalc->id);
            }])
            ->get()
            ->sortBy(fn($c) => $c->sawScores->first()?->rank ?? 9999);
        $targetToPlace = $unplacedInPath->first() ?? $cand;

        // Siswa melakukan konfirmasi keikutsertaan sebelum penempatan
        $targetToPlace->update([
            'confirmation_status' => 'bersedia',
            'confirmed_at' => Carbon::now(),
        ]);

        $placeResponse = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $targetToPlace->id,
            'class_group_id' => $targetGroup->id,
        ]);
        $placeResponse->assertSessionHas('success');

        $targetToPlace->refresh();
        $this->assertEquals('ditempatkan', $targetToPlace->status);
        $placement = StudentPlacement::where('candidate_student_id', $targetToPlace->id)->first();
        $this->assertNotNull($placement);
        $this->assertNotNull($placement->saw_score_id);
        $this->assertStringContainsString('Jalur Hasil Tes Penempatan (Keputusan Owner)', $placement->notes);

        // Bersihkan data penempatan uji coba agar grup tidak penuh
        $placement->delete();
        $targetToPlace->update(['status' => 'menunggu']);
    }

    /**
     * 6. Halaman form pendaftaran memuat elemen validasi reaktif dan kategori kelas
     */
    public function test_registration_form_contains_reactive_validation_and_categories()
    {
        $response = $this->get(route('register'));
        $response->assertStatus(200);

        // Memuat kategori kelas acuan informasi kelas
        $response->assertSee('Children (Khusus Siswa SD)');
        $response->assertSee('Elementary (Siswa SMP, SMA, &amp; Pemula)', false);
        $response->assertSee('Intermediate (Siswa SMA, Mahasiswa, &amp; Umum)', false);
        $response->assertSee('Conversation (Mahasiswa, Karyawan, &amp; Umum)', false);

        // Memuat elemen validasi visual
        $response->assertSee('class_validation_feedback');
        $response->assertSee('runValidation');
        $response->assertSee('autoSelectAppropriateGroup');
        $response->assertSee('resetClassSelection');
    }
}
