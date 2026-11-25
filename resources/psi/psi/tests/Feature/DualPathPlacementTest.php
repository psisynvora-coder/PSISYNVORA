<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Level;
use App\Models\SawCalculation;
use App\Models\SawScore;
use App\Models\ScheduleSlot;
use App\Models\StudentPlacement;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\TestCase;
use Tests\CreatesApplication;

class DualPathPlacementTest extends TestCase
{
    use CreatesApplication;

    protected function getAdmin()
    {
        return User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
    }

    protected function getOwner()
    {
        return User::where('role', 'owner')->first() ?? User::factory()->create(['role' => 'owner']);
    }

    /**
     * PENGUJIAN JALUR A: SISWA BARU (BELUM PERNAH KURSUS) / JALUR SAW
     */
    public function test_jalur_saw_comprehensive_workflow()
    {
        $admin = $this->getAdmin();
        $slot = ScheduleSlot::first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        // 1. Pendaftaran Siswa Baru Berhasil
        $regResponse = $this->post(route('register.store'), [
            'name' => 'Siswa Jalur SAW Test',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => '0',
            'preferred_schedule_id' => $slot->id,
        ]);
        $regResponse->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertFalse($cand->has_course_experience);

        // 2. Kelompok Otomatis Sesuai Jenjang (SMA -> Elementary Level 1)
        $this->assertEquals('Elementary Level 1', $cand->targetLevel->name);

        // 3. Siswa Masuk Waiting List dengan Status Menunggu
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals('menunggu', $wl->status);
        $this->assertEquals($cand->target_level_id, $wl->level_id);

        // Cari atau siapkan kelompok kelas
        $group = ClassGroup::where('level_id', $cand->target_level_id)->first();
        $this->assertNotNull($group);

        // 4. Penempatan Tanpa SAW Ditolak
        // Hapus sementara perhitungan SAW lama untuk grup ini jika ada
        $calc = SawCalculation::where('class_group_id', $group->id)->latest('id')->first();
        if ($calc) {
            SawScore::where('saw_calculation_id', $calc->id)->where('candidate_student_id', $cand->id)->delete();
        }

        $failedPlacement = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand->id,
            'class_group_id' => $group->id,
        ]);
        $failedPlacement->assertSessionHasErrors('error');
        $this->assertNull(StudentPlacement::where('candidate_student_id', $cand->id)->first());

        // 5. SAW Berhasil Dihitung
        $calcResponse = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
        ]);
        $calcResponse->assertRedirect(route('admin.saw.index', ['class_group_id' => $group->id]));

        // 6. Ranking Ditampilkan dengan Benar
        $cand->refresh();
        $this->assertEquals('diproses_saw', $cand->status);
        $latestScore = SawScore::where('candidate_student_id', $cand->id)->latest('id')->first();
        $this->assertNotNull($latestScore);
        $this->assertGreaterThan(0, $latestScore->final_score);

        // 7. Penempatan Mengikuti Ranking Berhasil
        // Jika siswa berada di urutan atas atau dapat ditempatkan
        $topScore = SawScore::where('saw_calculation_id', $latestScore->saw_calculation_id)
            ->whereHas('candidateStudent', function ($q) use ($group) {
                $q->whereDoesntHave('placement')
                  ->where('status', '!=', 'ditempatkan')
                  ->whereHas('waitingList', function ($wq) use ($group) {
                      $wq->where('status', 'menunggu')->where('level_id', $group->level_id);
                  });
            })
            ->orderBy('rank', 'asc')
            ->first();

        $this->assertNotNull($topScore);
        $placeResponse = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $topScore->candidate_student_id,
            'class_group_id' => $group->id,
        ]);
        $placeResponse->assertSessionHas('success');

        $topCand = CandidateStudent::find($topScore->candidate_student_id);
        $this->assertEquals('ditempatkan', $topCand->status);
        $placement = StudentPlacement::where('candidate_student_id', $topCand->id)->first();
        $this->assertNotNull($placement);
        $this->assertEquals($topScore->id, $placement->saw_score_id);

        // Bersihkan data penempatan uji coba agar grup tidak penuh
        $placement->delete();
        $topCand->update(['status' => 'menunggu']);
    }

    /**
     * PENGUJIAN JALUR B: SISWA PERNAH MENGIKUTI KURSUS / JALUR TES OWNER
     */
    public function test_jalur_tes_owner_comprehensive_workflow()
    {
        $admin = $this->getAdmin();
        $owner = $this->getOwner();
        $slot = ScheduleSlot::first();
        $uniquePhone = '0813' . rand(10000000, 99999999);

        // 1. Pendaftaran Siswa Pernah Kursus Berhasil
        $regResponse = $this->post(route('register.store'), [
            'name' => 'Siswa Jalur Owner Test',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMP',
            'has_course_experience' => '1',
            'preferred_schedule_id' => $slot->id,
        ]);
        $regResponse->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', $uniquePhone)->first();
        $this->assertNotNull($cand);
        $this->assertTrue($cand->has_course_experience);

        // 2. Status Awal: Menunggu Tes
        $this->assertEquals('menunggu_tes', $cand->status);
        $this->assertEquals('menunggu_tes', $cand->placement_test_status);
        $this->assertNull($cand->target_level_id);

        // 3. Siswa BELUM Masuk Waiting List Kelompok
        $wlBefore = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNull($wlBefore, 'Calon siswa pernah kursus tidak boleh masuk waiting list sebelum tes Owner');

        // 4. Penempatan Tanpa Keputusan Owner Ditolak
        $group = ClassGroup::first();
        $rejectNoOwner = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand->id,
            'class_group_id' => $group->id,
        ]);
        $rejectNoOwner->assertSessionHasErrors('error');

        // 5. Owner Membuka Halaman Tes Penempatan dan Mencatat Hasil Tes
        $page = $this->actingAs($owner)->get(route('owner.placement-tests.index'));
        $page->assertStatus(200);
        $page->assertSee($cand->name);
        $page->assertSee('Input Hasil Tes');

        // 6. Owner Menyimpan Keputusan (Skor 88, Level Intermediate Level 1, Kelompok Jadwal)
        $targetLevel = Level::where('name', 'like', '%Intermediate%')->first() ?? Level::find(5);
        $targetGroup = ClassGroup::where('level_id', $targetLevel->id)->first();
        if (!$targetGroup) {
            $targetGroup = ClassGroup::first();
            $targetLevel = $targetGroup->level;
        }
        $targetScheduleId = $targetGroup->schedule_slot_id ?? $slot->id;

        $assessResponse = $this->actingAs($owner)->post(route('owner.placement-tests.assess', $cand->id), [
            'placement_test_score' => 88.5,
            'target_level_id' => $targetLevel->id,
            'preferred_schedule_id' => $targetScheduleId,
            'placement_test_notes' => 'Siswa memiliki dasar percakapan yang baik. Masuk Intermediate.',
        ]);
        $assessResponse->assertRedirect(route('owner.placement-tests.index'));
        $assessResponse->assertSessionHas('success');

        // 7. Keputusan Kelompok Owner Tersimpan
        $cand->refresh();
        $this->assertEquals('selesai', $cand->placement_test_status);
        $this->assertEquals(88.5, (float) $cand->placement_test_score);
        $this->assertEquals($targetLevel->id, $cand->target_level_id);
        $this->assertEquals('menunggu', $cand->status);

        // 8. Siswa Masuk Waiting List Setelah Keputusan Disimpan
        $wlAfter = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wlAfter, 'Siswa harus masuk ke waiting list setelah keputusan Owner tersimpan');
        $this->assertEquals('menunggu', $wlAfter->status);
        $this->assertEquals($targetLevel->id, $wlAfter->level_id);

        // 9. Siswa Jalur Hasil Tes Penempatan TIDAK Menggunakan SAW (Keputusan Owner & Konfirmasi)
        $cand->update(['confirmation_status' => 'bersedia', 'confirmed_at' => now()]);
        $scoreCheck = SawScore::where('candidate_student_id', $cand->id)->first();
        $this->assertNull($scoreCheck, 'Siswa jalur Hasil Tes Penempatan tidak menggunakan metode SAW');

        // 10. Penempatan ke Kelompok yang Salah Ditolak
        $wrongGroup = ClassGroup::where('level_id', '!=', $targetLevel->id)->first();
        if ($wrongGroup) {
            $wrongPlacement = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $cand->id,
                'class_group_id' => $wrongGroup->id,
            ]);
            $wrongPlacement->assertSessionHasErrors('error');
        }

        // 11. Penempatan Sesuai Keputusan Owner & Terverifikasi SAW Berhasil
        if ($targetGroup) {
            $targetGroup->update([
                'start_date' => Carbon::now()->subDays(5)->toDateString(),
                'is_active' => true,
                'status' => 'dibuka',
            ]);

            while ($targetGroup->remaining_slots <= 0) {
                StudentPlacement::where('class_group_id', $targetGroup->id)->latest('id')->first()?->delete();
                $targetGroup->refresh();
            }

            $latestCalc = SawCalculation::where('class_group_id', $targetGroup->id)->latest('id')->first();
            $unplacedInPath = CandidateStudent::where('target_level_id', $targetGroup->level_id)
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
            $candToPlace = $unplacedInPath->first() ?? $cand;

            // Siswa melakukan konfirmasi keikutsertaan sebelum penempatan
            $candToPlace->update([
                'confirmation_status' => 'bersedia',
                'confirmed_at' => Carbon::now(),
            ]);

            $placeOwnerResponse = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $candToPlace->id,
                'class_group_id' => $targetGroup->id,
            ]);
            $placeOwnerResponse->assertSessionHas('success');

            $candToPlace->refresh();
            $this->assertEquals('ditempatkan', $candToPlace->status);
            $placement = StudentPlacement::where('candidate_student_id', $candToPlace->id)->first();
            $this->assertNotNull($placement);
            $this->assertNotNull($placement->saw_score_id, 'Siswa jalur Hasil Tes Penempatan harus memiliki relasi saw_score_id');
            $this->assertStringContainsString('Jalur Hasil Tes Penempatan (Keputusan Owner)', $placement->notes);

            // Bersihkan data penempatan uji coba agar grup tidak penuh
            $placement->delete();
            $candToPlace->update(['status' => 'menunggu']);
        }
    }
}
