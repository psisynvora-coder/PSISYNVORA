<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Level;
use App\Models\ScheduleSlot;
use App\Models\StudentPlacement;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Tests\TestCase;

class PlacementTestSchedulingAndConfirmationTest extends TestCase
{
    /**
     * Helper untuk mendapatkan Admin
     */
    protected function getAdmin(): User
    {
        return User::where('role', 'admin')->first();
    }

    /**
     * Helper untuk mendapatkan Owner
     */
    protected function getOwner(): User
    {
        return User::where('role', 'owner')->first();
    }

    /**
     * Test alur lengkap: Owner menjadwalkan tes, menginput hasil tes,
     * siswa melihat status pendaftaran & melakukan konfirmasi keikutsertaan,
     * dan Admin menempatkan siswa berdasarkan keputusan Owner dan kapasitas kelas (tanpa SAW & tanpa FIFO).
     */
    public function test_full_owner_scheduling_student_confirmation_and_admin_placement_flow()
    {
        $admin = $this->getAdmin();
        $owner = $this->getOwner();
        $slot = ScheduleSlot::first();
        $targetLevel = Level::where('name', 'like', '%Intermediate%')->first() ?? Level::find(5);
        $targetGroup = ClassGroup::where('level_id', $targetLevel->id)->first() ?? ClassGroup::first();
        $targetLevel = $targetGroup->level;

        $uniquePhone = '0819' . rand(10000000, 99999999);

        // 1. Siswa Pernah Kursus Mendaftar
        $regResponse = $this->post(route('register.store'), [
            'name' => 'Fajar Siswa Pernah Kursus',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 1,
        ]);
        $regResponse->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertEquals('menunggu_tes', $cand->status);
        $this->assertEquals('menunggu_tes', $cand->placement_test_status);
        $this->assertNull($cand->placement_test_date);

        // 2. Dashboard Siswa & Halaman Status Pendaftaran: Menampilkan Status "Menunggu Tes Penempatan"
        $statusPage = $this->actingAs($cand->user)->get(route('siswa.registration-status'));
        $statusPage->assertStatus(200);
        $statusPage->assertSee('Menunggu Tes Penempatan');
        $statusPage->assertSee('menunggu penetapan tanggal dan waktu tes penempatan oleh');
        $statusPage->assertDontSee('Konfirmasi Diperlukan Sebelum Penempatan'); // Belum ada form konfirmasi
        $statusPage->assertDontSee(route('siswa.registration-status.confirm'));

        // 3. Siswa Mencoba Konfirmasi Sebelum Keputusan Owner -> Wajib Ditolak
        $rejectConfirm = $this->actingAs($cand->user)->post(route('siswa.registration-status.confirm'));
        $rejectConfirm->assertSessionHasErrors('error');

        // 4. Owner Melihat Daftar Calon Siswa & Menjadwalkan Tes Penempatan
        $ownerPage = $this->actingAs($owner)->get(route('owner.placement-tests.index'));
        $ownerPage->assertStatus(200);
        $ownerPage->assertSee($cand->name);
        $ownerPage->assertSee('Jadwalkan');

        $testScheduleTime = Carbon::now()->addDays(2)->setHour(10)->setMinute(0)->format('Y-m-d\TH:i');
        $scheduleResponse = $this->actingAs($owner)->post(route('owner.placement-tests.schedule', $cand->id), [
            'placement_test_date' => $testScheduleTime,
            'placement_test_info' => 'Gedung IEC Lt. 2 Ruang B, harap hadir 15 menit sebelum tes.',
        ]);
        $scheduleResponse->assertSessionHas('success');

        $cand->refresh();
        $this->assertNotNull($cand->placement_test_date);
        $this->assertEquals('Gedung IEC Lt. 2 Ruang B, harap hadir 15 menit sebelum tes.', $cand->placement_test_info);

        // 5. Dashboard Siswa: Menampilkan Tanggal, Waktu, dan Informasi Tes
        $statusPageAfterSchedule = $this->actingAs($cand->user)->get(route('siswa.registration-status'));
        $statusPageAfterSchedule->assertStatus(200);
        $statusPageAfterSchedule->assertSee('Jadwal Tes Penempatan Telah Ditetapkan');
        $statusPageAfterSchedule->assertSee('Gedung IEC Lt. 2 Ruang B');

        // 6. Owner Mencatat Hasil Tes Siswa & Menentukan Jenis Kelas, Level, dan Jadwal
        $assessResponse = $this->actingAs($owner)->post(route('owner.placement-tests.assess', $cand->id), [
            'placement_test_score' => 88,
            'target_level_id' => $targetLevel->id,
            'preferred_schedule_id' => $targetGroup->schedule_slot_id ?? $slot->id,
            'placement_test_notes' => 'Kemampuan Intermediate sangat baik dan direkomendasikan pada kelompok ini.',
        ]);
        $assessResponse->assertSessionHas('success');

        $cand->refresh();
        $this->assertEquals('selesai', $cand->placement_test_status);
        $this->assertEquals(88, (int) $cand->placement_test_score);
        $this->assertEquals($targetLevel->id, $cand->target_level_id);
        $this->assertEquals('menunggu', $cand->confirmation_status);

        // Masuk Waiting List kelompok tersebut
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals($targetLevel->id, $wl->level_id);

        // 7. Admin Tidak Boleh Menempatkan Siswa Sebelum Persyaratan Konfirmasi Terpenuhi
        $rejectNoConfirm = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand->id,
            'class_group_id' => $targetGroup->id,
        ]);
        $rejectNoConfirm->assertSessionHasErrors('error');
        $this->assertNull(StudentPlacement::where('candidate_student_id', $cand->id)->first());

        // 8. Siswa Melihat Nilai, Kelas, Level, Jadwal dan Tombol "Konfirmasi Keikutsertaan"
        $statusPageWithResult = $this->actingAs($cand->user)->get(route('siswa.registration-status'));
        $statusPageWithResult->assertStatus(200);
        $statusPageWithResult->assertSee('88 Poin');
        $statusPageWithResult->assertSee($targetLevel->name);
        $statusPageWithResult->assertSee('Konfirmasi Keikutsertaan');

        // 9. Siswa Melakukan Konfirmasi Keikutsertaan
        $confirmResponse = $this->actingAs($cand->user)->post(route('siswa.registration-status.confirm'));
        $confirmResponse->assertSessionHas('success');

        $cand->refresh();
        $this->assertEquals('bersedia', $cand->confirmation_status);
        $this->assertNotNull($cand->confirmed_at);

        // Halaman Siswa Menampilkan Konfirmasi Berhasil Diterima
        $statusPageAfterConfirm = $this->actingAs($cand->user)->get(route('siswa.registration-status'));
        $statusPageAfterConfirm->assertStatus(200);
        $statusPageAfterConfirm->assertSee('Konfirmasi Keikutsertaan Berhasil Diterima');

        // 10. Admin Memproses Penempatan Berdasarkan Keputusan Owner & Kapasitas Kelas (Tanpa SAW & Tanpa FIFO)
        $targetGroup->update([
            'start_date' => Carbon::now()->subDays(5)->toDateString(),
            'is_active' => true,
            'status' => 'dibuka',
        ]);

        // Pastikan kelompok memiliki slot tersedia
        while ($targetGroup->remaining_slots <= 0) {
            StudentPlacement::where('class_group_id', $targetGroup->id)->latest('id')->first()?->delete();
            $targetGroup->refresh();
        }

        // Penempatan berhasil tanpa harus menjalankan SAW pada kelompok tersebut
        $placementResponse = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand->id,
            'class_group_id' => $targetGroup->id,
        ]);
        $placementResponse->assertSessionHas('success');

        $cand->refresh();
        $this->assertEquals('ditempatkan', $cand->status);
        $placement = StudentPlacement::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($placement);
        $this->assertEquals($targetGroup->id, $placement->class_group_id);
        $this->assertEquals('bersedia', $placement->confirmation_status);

        // 11. Jika Kapasitas Kelompok Penuh (13 siswa) -> Penempatan Ditolak, Siswa Tetap Menunggu Slot
        // Simulasikan grup penuh dengan mengisi sisa slot hingga remaining_slots = 0
        $createdPlacements = [];
        while ($targetGroup->remaining_slots > 0) {
            $dummyCand = CandidateStudent::create([
                'user_id' => null,
                'registration_number' => 'REG-DUMMY-' . rand(1000, 9999),
                'name' => 'Dummy Full Student',
                'whatsapp' => '0899' . rand(10000000, 99999999),
                'education_level' => 'SMA',
                'has_course_experience' => 0,
                'status' => 'ditempatkan',
            ]);
            $p = StudentPlacement::create([
                'candidate_student_id' => $dummyCand->id,
                'class_group_id' => $targetGroup->id,
                'placed_by' => $admin->id,
                'placement_date' => Carbon::now(),
                'confirmation_status' => 'bersedia',
            ]);
            $createdPlacements[] = [$dummyCand, $p];
            $targetGroup->refresh();
        }

        $this->assertEquals(0, $targetGroup->remaining_slots);

        // Siswa lain yang sudah konfirmasi mencoba ditempatkan pada kelompok yang penuh
        $candOther = CandidateStudent::create([
            'user_id' => null,
            'registration_number' => 'REG-OTHER-' . rand(1000, 9999),
            'name' => 'Siswa Lain Menunggu Slot',
            'whatsapp' => '0898' . rand(10000000, 99999999),
            'education_level' => 'SMA',
            'has_course_experience' => 1,
            'placement_test_status' => 'selesai',
            'placement_test_score' => 90,
            'target_level_id' => $targetGroup->level_id,
            'preferred_schedule_id' => $targetGroup->schedule_slot_id,
            'confirmation_status' => 'bersedia',
            'status' => 'menunggu',
        ]);
        WaitingList::create([
            'candidate_student_id' => $candOther->id,
            'level_id' => $targetGroup->level_id,
            'schedule_slot_id' => $targetGroup->schedule_slot_id,
            'queue_number' => 99,
            'status' => 'menunggu',
        ]);

        $fullGroupPlacement = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $candOther->id,
            'class_group_id' => $targetGroup->id,
        ]);
        $fullGroupPlacement->assertSessionHasErrors('error');
        $this->assertNull(StudentPlacement::where('candidate_student_id', $candOther->id)->first());

        // Cleanup
        foreach ($createdPlacements as [$dCand, $dPlacement]) {
            $dPlacement->delete();
            $dCand->delete();
        }
        $placement->delete();
        $wl->delete();
        $cand->user?->delete();
        $cand->delete();
        WaitingList::where('candidate_student_id', $candOther->id)->delete();
        $candOther->delete();
    }
}
