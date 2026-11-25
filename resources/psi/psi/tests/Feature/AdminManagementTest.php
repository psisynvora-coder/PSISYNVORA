<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Level;
use App\Models\SawCalculation;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    protected function getAdmin()
    {
        return User::where('role', 'admin')->first();
    }

    public function test_admin_dashboard_has_clickable_action_management_links()
    {
        $admin = $this->getAdmin();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Aksi Pengelolaan');
        $response->assertSee(route('admin.saw.index'));
        $response->assertSee(route('admin.placements.index'));
        $response->assertSee(route('admin.class-groups.index'));
        $response->assertSee(route('admin.student-accounts.index'));
        $response->assertSee('Cek Akun Siswa (Lupa Username / Password)');
    }

    public function test_admin_can_access_saw_page_and_calculate_saw()
    {
        $admin = $this->getAdmin();
        $group = ClassGroup::first();

        // 1. Akses halaman Proses SAW
        $response = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group->id]));
        $response->assertStatus(200);
        $response->assertSee('Proses SAW');
        $response->assertSee('Hasil Perankingan');

        // 2. Eksekusi Hitung SAW
        $calcResponse = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
        ]);

        $calcResponse->assertRedirect();
        $calcResponse->assertSessionHas('success');

        // Pastikan kalkulasi tersimpan di database
        $this->assertDatabaseHas('saw_calculations', [
            'class_group_id' => $group->id,
        ]);
        $this->assertDatabaseHas('saw_scores', [
            'rank' => 1,
        ]);
    }

    public function test_admin_can_access_placements_and_place_student()
    {
        $admin = $this->getAdmin();
        $group = ClassGroup::where('status', 'dibuka')->first();
        $latestCalculation = SawCalculation::where('class_group_id', $group->id)->latest('id')->first();

        $unplacedInSamePath = CandidateStudent::where('target_level_id', $group->level_id)
            ->where('has_course_experience', false)
            ->where('preferred_schedule_id', $group->schedule_slot_id)
            ->whereDoesntHave('placement')
            ->where('status', '!=', 'ditempatkan')
            ->whereHas('waitingList', function ($wq) use ($group) {
                $wq->where('status', 'menunggu')->where('level_id', $group->level_id);
            })
            ->whereHas('sawScores', function ($sq) use ($latestCalculation) {
                if ($latestCalculation) {
                    $sq->where('saw_calculation_id', $latestCalculation->id);
                }
            })
            ->with(['sawScores' => function ($sq) use ($latestCalculation) {
                if ($latestCalculation) {
                    $sq->where('saw_calculation_id', $latestCalculation->id);
                }
            }])
            ->get()
            ->sortBy(function ($c) {
                return $c->sawScores->first()?->rank ?? 9999;
            })
            ->values();

        $candidate = $unplacedInSamePath->first();

        // 1. Akses halaman Penempatan Siswa
        $response = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => $group->id]));
        $response->assertStatus(200);
        $response->assertSee('Penempatan Siswa');

        // 2. Simpan penempatan jika kandidat ada
        if ($candidate) {
            $placeResponse = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $candidate->id,
                'class_group_id' => $group->id,
            ]);

            $placeResponse->assertRedirect();
            $this->assertDatabaseHas('student_placements', [
                'candidate_student_id' => $candidate->id,
                'class_group_id' => $group->id,
            ]);

            // Bersihkan penempatan pengujian agar slot grup tidak habis pada iterasi pengujian berikutnya
            \App\Models\StudentPlacement::where('candidate_student_id', $candidate->id)
                ->where('class_group_id', $group->id)
                ->delete();
            $candidate->update(['status' => 'menunggu']);
            \App\Models\WaitingList::where('candidate_student_id', $candidate->id)->update(['status' => 'menunggu']);
        }
    }

    public function test_admin_can_access_class_groups_page()
    {
        $admin = $this->getAdmin();
        $response = $this->actingAs($admin)->get(route('admin.class-groups.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Kelas');
        $response->assertSee('Kelompok kelas IEC');
    }

    public function test_admin_can_access_candidate_students_page()
    {
        $admin = $this->getAdmin();
        $response = $this->actingAs($admin)->get(route('admin.candidate-students.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Calon Siswa');
        $response->assertSee('Daftar calon siswa');
    }

    public function test_admin_can_access_waiting_lists_page()
    {
        $admin = $this->getAdmin();
        $response = $this->actingAs($admin)->get(route('admin.waiting-lists.index'));

        $response->assertStatus(200);
        $response->assertSee('Waiting List');
        $response->assertSee('Antrean Calon Siswa');
    }

    public function test_admin_can_view_and_reset_student_username_and_password()
    {
        $admin = $this->getAdmin();
        $candidate = CandidateStudent::with('user')->whereNotNull('user_id')->latest()->first();

        // 1. Admin melihat halaman data calon siswa (terdapat tombol Akun Login & modal USN/Password)
        $response = $this->actingAs($admin)->get(route('admin.candidate-students.index'));
        $response->assertStatus(200);
        $response->assertSee('Akun Login');
        $response->assertSee($candidate->user->username);

        // 2. Admin memberikan / mereset password baru untuk siswa yang lupa password
        $resetResponse = $this->actingAs($admin)->post(route('admin.candidate-students.reset-password', $candidate->id), [
            'new_password' => 'baruPass123',
        ]);

        $resetResponse->assertRedirect();
        $resetResponse->assertSessionHas('success');

        // Pastikan plain_password dan hash terupdate
        $candidate->user->refresh();
        $this->assertEquals('baruPass123', $candidate->user->plain_password);

        // 3. Siswa dapat login dengan username dan password baru yang diberikan admin
        $loginResponse = $this->post(route('login.post'), [
            'role' => 'siswa',
            'username' => $candidate->user->username,
            'password' => 'baruPass123',
        ]);

        $loginResponse->assertRedirect(route('siswa.dashboard'));
    }

    public function test_admin_can_access_student_accounts_dedicated_page_and_search()
    {
        $admin = $this->getAdmin();
        $candidate = CandidateStudent::with('user')->first();

        // 1. Akses halaman khusus bantuan akun siswa
        $response = $this->actingAs($admin)->get(route('admin.student-accounts.index'));
        $response->assertStatus(200);
        $response->assertSee('Bantuan Akun Siswa');
        $response->assertSee('Daftar Akun Siswa');
        $response->assertSee('Panduan Lupa Password');

        // 2. Cari berdasarkan nama kandidat
        $searchResponse = $this->actingAs($admin)->get(route('admin.student-accounts.index', ['search' => $candidate->name]));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee($candidate->name);
        $searchResponse->assertSee($candidate->user->username);
        $searchResponse->assertSee('Salin USN');
        $searchResponse->assertSee('Reset Password');

        // 3. Reset password dari halaman khusus akun siswa
        $resetResponse = $this->actingAs($admin)->post(route('admin.student-accounts.reset-password', $candidate->id), [
            'new_password' => 'resetDariHalamanAkun',
        ]);
        $resetResponse->assertRedirect();
        $resetResponse->assertSessionHas('success');

        $candidate->user->refresh();
        $this->assertEquals('resetDariHalamanAkun', $candidate->user->plain_password);
    }

    public function test_saw_ranking_integrates_with_class_group_placement_and_separate_statuses()
    {
        $admin = $this->getAdmin();
        $group = ClassGroup::first();

        // Hitung SAW terlebih dahulu
        $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group->id]));
        $response->assertStatus(200);

        // 1. Pastikan kolom Status SAW dan tombol Lanjut ke Penempatan muncul
        $response->assertSee('Status SAW');
        $response->assertSee('Lanjut ke Penempatan Siswa');

        // 2. Pastikan tulisan nomor batch disembunyikan dari tampilan
        $response->assertDontSee('Batch: ' . SawCalculation::where('class_group_id', $group->id)->latest()->first()->batch_code);

        // 3. Pastikan alur penempatan siswa terintegrasi di halaman penempatan
        $placementResponse = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => $group->id]));
        $placementResponse->assertStatus(200);
        $placementResponse->assertSee('Penempatan Siswa');
        $placementResponse->assertSee('Tempatkan');
        $placementResponse->assertSee('Informasi Penempatan');
    }

    public function test_admin_dashboard_terminology_updated()
    {
        $admin = $this->getAdmin();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        // Pastikan istilah diperbarui sesuai PRD
        $response->assertSee('Jumlah Siswa');
        $response->assertSee('Jumlah Kelas');
    }

    public function test_admin_waiting_lists_page_has_filter_dropdowns_and_export_button()
    {
        $admin = $this->getAdmin();
        $response = $this->actingAs($admin)->get(route('admin.waiting-lists.index'));

        $response->assertStatus(200);
        $response->assertSee('Semua Kelompok &amp; Jadwal', false);
        $response->assertSee('Jika dipilih Semua Kelompok &amp; Jadwal, maka seluruh data waiting list akan diekspor.', false);
        $response->assertSee('Ekspor Daftar');
        $response->assertSee('Antrean Calon Siswa');
    }

    public function test_admin_can_export_waiting_list_csv_with_all_nine_fields_and_unplaced_only()
    {
        $admin = $this->getAdmin();

        // 1. Ekspor seluruh data tanpa mengubah filter
        $response = $this->actingAs($admin)->get(route('admin.waiting-lists.export'));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        // Verifikasi 9 kolom header sesuai SRS SYNVORA
        $this->assertStringContainsString('Posisi Antrean', $content);
        $this->assertStringContainsString('Nomor Registrasi', $content);
        $this->assertStringContainsString('Nama Calon Siswa', $content);
        $this->assertStringContainsString('Nomor WhatsApp', $content);
        $this->assertStringContainsString('Jenis Kelas', $content);
        $this->assertStringContainsString('Level', $content);
        $this->assertStringContainsString('Kelompok Jadwal', $content);
        $this->assertStringContainsString('Tanggal Pendaftaran', $content);
        $this->assertStringContainsString('Status', $content);

        // Verifikasi bahwa siswa yang sudah ditempatkan tidak ada di hasil ekspor
        $placedCandidateIds = \App\Models\StudentPlacement::pluck('candidate_student_id')->toArray();
        $placedCandidates = \App\Models\CandidateStudent::whereIn('id', $placedCandidateIds)->get();
        foreach ($placedCandidates as $placed) {
            $this->assertStringNotContainsString($placed->registration_number, $content);
        }

        // 2. Ekspor dengan filter level / kelompok tertentu
        $level = \App\Models\Level::where('id', 1)->first();
        $expectedLevelCount = \App\Models\WaitingList::where('level_id', $level->id)
            ->where('status', 'menunggu')
            ->whereDoesntHave('candidateStudent.placement')
            ->count();

        $responseLevel = $this->actingAs($admin)->get(route('admin.waiting-lists.export', ['level_id' => $level->id]));
        $responseLevel->assertStatus(200);
        $contentLevel = $responseLevel->streamedContent();
        $linesLevel = array_values(array_filter(explode("\n", trim($contentLevel))));
        // Jumlah baris data = total baris dikurangi 1 (baris header)
        $this->assertEquals($expectedLevelCount, count($linesLevel) - 1);

        // 3. Ekspor dengan filter jadwal tertentu
        $slot = \App\Models\ScheduleSlot::where('id', 2)->first();
        $expectedSlotCount = \App\Models\WaitingList::where('schedule_slot_id', $slot->id)
            ->where('status', 'menunggu')
            ->whereDoesntHave('candidateStudent.placement')
            ->count();

        $responseSlot = $this->actingAs($admin)->get(route('admin.waiting-lists.export', ['schedule_slot_id' => $slot->id]));
        $responseSlot->assertStatus(200);
        $contentSlot = $responseSlot->streamedContent();
        $linesSlot = array_values(array_filter(explode("\n", trim($contentSlot))));
        $this->assertEquals($expectedSlotCount, count($linesSlot) - 1);

        // 4. Ekspor dengan kedua filter (kelompok dan jadwal)
        $expectedCombinedCount = \App\Models\WaitingList::where('level_id', $level->id)
            ->where('schedule_slot_id', $slot->id)
            ->where('status', 'menunggu')
            ->whereDoesntHave('candidateStudent.placement')
            ->count();

        $responseBoth = $this->actingAs($admin)->get(route('admin.waiting-lists.export', [
            'level_id' => $level->id,
            'schedule_slot_id' => $slot->id
        ]));
        $responseBoth->assertStatus(200);
        $contentBoth = $responseBoth->streamedContent();
        $linesBoth = array_values(array_filter(explode("\n", trim($contentBoth))));
        $this->assertEquals($expectedCombinedCount, count($linesBoth) - 1);
    }

    public function test_saw_process_dynamic_for_all_groups_and_handles_all_conditions()
    {
        $admin = $this->getAdmin();

        // 1. Pengujian: Pilih Children Level 1 (Sore B)
        $group1 = ClassGroup::where('id', 1)->first();
        // Pastikan terhitung
        $this->actingAs($admin)->post(route('admin.saw.calculate'), ['class_group_id' => $group1->id]);
        $response1 = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group1->id]));
        $response1->assertStatus(200);
        $response1->assertSee($group1->name);
        $response1->assertSee('Hasil Perankingan');
        $response1->assertSee('Skor Akhir (V)');

        // 2. Pengujian: Pilih Elementary Level 1 (Sore A)
        $group2 = ClassGroup::where('id', 2)->first();
        $calcRes = $this->actingAs($admin)->post(route('admin.saw.calculate'), ['class_group_id' => $group2->id]);
        $calcRes->assertRedirect(route('admin.saw.index', ['class_group_id' => $group2->id]));
        $response2 = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group2->id]));
        $response2->assertStatus(200);
        $response2->assertSee($group2->name);
        $response2->assertSee('Hasil Perankingan');
        $response2->assertSee('Skor Akhir (V)');

        // 3. Pengujian: Pilih kelompok yang belum memiliki waiting list (0 antrean)
        $emptyGroup = ClassGroup::where('id', 4)->first(); // Intermediate Level 2 (Malam)
        $responseEmpty = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $emptyGroup->id]));
        $responseEmpty->assertStatus(200);
        $responseEmpty->assertSee('Belum ada calon siswa yang menunggu pada kelompok ini');
        $responseEmpty->assertSee('Tidak Ada Antrean');

        // Pastikan POST ditolak jika antrean kosong
        $postEmpty = $this->actingAs($admin)->post(route('admin.saw.calculate'), ['class_group_id' => $emptyGroup->id]);
        $postEmpty->assertSessionHasErrors('error');

        // 4. Pengujian: Pilih kelompok yang kapasitasnya sudah penuh (slot tersedia = 0)
        $fullGroup = ClassGroup::updateOrCreate(
            ['code' => 'TEST-FULL-01'],
            [
                'name' => 'Kelas Penuh Test',
                'level_id' => 1,
                'schedule_slot_id' => 1,
                'max_capacity' => 0, // Slot tersedia = 0
                'is_active' => true,
            ]
        );

        $responseFull = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $fullGroup->id]));
        $responseFull->assertStatus(200);
        $responseFull->assertSee('Kapasitas kelompok sudah penuh');
        $responseFull->assertSee('Kapasitas Penuh');

        // Pastikan POST ditolak jika kapasitas penuh
        $postFull = $this->actingAs($admin)->post(route('admin.saw.calculate'), ['class_group_id' => $fullGroup->id]);
        $postFull->assertSessionHasErrors('error');
    }

    public function test_saw_button_behavior_adapts_to_calculation_state_and_supports_recalculation()
    {
        $admin = $this->getAdmin();
        $group = ClassGroup::where('id', 2)->first(); // Elementary Level 1 (Kelompok sah SAW)

        // 1. Sebelum dihitung: tombol adalah "Hitung SAW", bukan "Hitung Ulang SAW"
        // Hapus kalkulasi sebelumnya jika ada
        SawCalculation::where('class_group_id', $group->id)->delete();

        $responseBefore = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group->id]));
        $responseBefore->assertStatus(200);
        $responseBefore->assertSee('Hitung SAW');
        $responseBefore->assertDontSee('Hitung Ulang SAW');

        // 2. Jalankan perhitungan pertama
        $calcResponse = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
        ]);
        $calcResponse->assertRedirect(route('admin.saw.index', ['class_group_id' => $group->id]));
        $calcResponse->assertSessionHas('success');

        // 3. Setelah dihitung: tombol berubah menjadi "Hitung Ulang SAW" dan modal konfirmasi tersedia
        $responseAfter = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group->id]));
        $responseAfter->assertStatus(200);
        $responseAfter->assertSee('Hitung Ulang SAW');
        $responseAfter->assertSee('Konfirmasi Hitung Ulang SAW');
        $responseAfter->assertSee('Ya, Hitung Ulang');

        // 4. Eksekusi hitung ulang (recalculate) dengan action_type=recalculate
        $recalcResponse = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
            'action_type' => 'recalculate',
        ]);
        $recalcResponse->assertRedirect(route('admin.saw.index', ['class_group_id' => $group->id]));
        $recalcResponse->assertSessionHas('success');
        $this->assertStringContainsString('Perhitungan ulang SAW berhasil diproses', session('success'));
    }

    public function test_placement_page_shows_start_date_and_consistent_capacity()
    {
        $admin = $this->getAdmin();
        $group = ClassGroup::where('id', 1)->first();

        $response = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => $group->id]));
        $response->assertStatus(200);

        // 1. Informasi Tanggal Mulai dan Status Kelas (Dibuka/Ditutup)
        $response->assertSee('Tanggal Mulai');
        $response->assertSee('Status Kelas');
        $response->assertSee($group->is_open ? 'Dibuka' : 'Ditutup');

        // 2. Konsistensi kapasitas
        $response->assertSee('Kapasitas Maksimal');
        $response->assertSee((string) $group->max_capacity);
        $response->assertSee('Sudah Terisi');
        $response->assertSee((string) $group->enrolled_count);
        $response->assertSee('Slot Tersedia');
        $response->assertSee((string) $group->remaining_slots);

        // 3. Tab penempatan
        $response->assertSee('Calon Siswa (Menunggu Penempatan)');
        $response->assertSee('Siswa yang Sudah Ditempatkan');
    }

    public function test_placement_rules_two_months_closed_and_saw_ranking_order()
    {
        $admin = $this->getAdmin();

        // 1. Pengujian Aturan Kelas Berjalan: jika kelas berjalan > 2 bulan, status menjadi Ditutup dan tolak penempatan
        $closedGroup = ClassGroup::updateOrCreate(
            ['code' => 'TEST-2MONTHS-01'],
            [
                'name' => 'Kelas Berjalan 2 Bulan Test',
                'level_id' => 1,
                'schedule_slot_id' => 1,
                'min_capacity' => 5,
                'max_capacity' => 13,
                'start_date' => Carbon::now()->subMonths(3), // Berjalan 3 bulan
                'is_active' => true,
            ]
        );

        $this->assertFalse($closedGroup->is_open);
        $this->assertEquals('Ditutup', $closedGroup->class_status_label);

        $closedPage = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => $closedGroup->id]));
        $closedPage->assertStatus(200);
        $closedPage->assertSee('Ditutup');
        $closedPage->assertSee('Kelas telah berjalan selama 2 bulan');

        // Ambil kandidat belum ditempatkan
        $candidate = CandidateStudent::where('target_level_id', 1)->whereDoesntHave('placement')->first();
        if ($candidate) {
            $postClosed = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $candidate->id,
                'class_group_id' => $closedGroup->id,
            ]);
            $postClosed->assertSessionHasErrors('error');
        }

        // 2. Pengujian Update Tanggal Mulai Kelas oleh Admin
        $updateDateRes = $this->actingAs($admin)->post(route('admin.class-groups.update-start-date', $closedGroup->id), [
            'start_date' => Carbon::now()->subDays(5)->format('Y-m-d'),
        ]);
        $updateDateRes->assertRedirect();
        $closedGroup->refresh();
        $this->assertTrue($closedGroup->is_open);
        $this->assertEquals('Dibuka', $closedGroup->class_status_label);
    }

    public function test_placement_and_saw_workflow_integration_with_placed_students_and_history()
    {
        $admin = $this->getAdmin();

        // Cari siswa yang sudah ditempatkan (Annur atau Aisyah) di Group 8 atau Group 2 / 1
        $annur = CandidateStudent::where('name', 'like', '%annur%')->first()
            ?? CandidateStudent::where('status', 'ditempatkan')->first();
        $this->assertNotNull($annur, 'Data calon siswa Annur harus ada');

        // Pastikan status Annur adalah ditempatkan
        $this->assertEquals('ditempatkan', $annur->status);
        $this->assertNotNull($annur->placement, 'Annur harus memiliki placement');

        $group = $annur->placement->classGroup;
        $this->assertNotNull($group, 'Annur placement harus terhubung ke classGroup');

        // 1. Kunjungi halaman Penempatan Siswa untuk kelompok Annur
        $placementPage = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => $group->id]));
        $placementPage->assertStatus(200);

        // Pertahankan tombol "Buka Proses SAW Kelompok Ini" dengan class_group_id kelompok
        $placementPage->assertSee('Buka Proses SAW Kelompok Ini');
        $placementPage->assertSee(route('admin.saw.index', ['class_group_id' => $group->id]));

        // Dua Tab Penempatan
        $placementPage->assertSee('Calon Siswa (Menunggu Penempatan)');
        $placementPage->assertSee('Siswa yang Sudah Ditempatkan');

        // Annur harus berada di tab Siswa yang Sudah Ditempatkan dengan status Diterima di Kelas
        $placementPage->assertSee($annur->name);
        $placementPage->assertSee('Diterima di Kelas');

        // Tombol dan modal "Lihat Riwayat SAW"
        $placementPage->assertSee('Lihat Riwayat SAW');
        $placementPage->assertSee('sawHistoryModal');

        // Konsistensi kapasitas
        $this->assertEquals(13, $group->max_capacity);
        $this->assertEquals($group->enrolled_count, $group->placements()->whereIn('confirmation_status', ['bersedia', 'menunggu'])->count());
        $this->assertEquals(max(0, 13 - $group->enrolled_count), $group->remaining_slots);

        // 2. Kunjungi halaman Proses SAW untuk kelompok tersebut
        $sawPage = $this->actingAs($admin)->get(route('admin.saw.index', ['class_group_id' => $group->id]));
        $sawPage->assertStatus(200);

        // Annur (siswa yang sudah ditempatkan) TIDAK boleh masuk ke alternatif perhitungan SAW
        $sawPage->assertDontSee('REG-202611-0042');
        $sawPage->assertDontSee('REG-202611-0018');

        // Hitung SAW untuk kelompok tersebut: pastikan berjalan tanpa menyertakan siswa yang sudah ditempatkan
        $calculateRes = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
        ]);
        $calculateRes->assertRedirect();

        // Verifikasi hasil perhitungan SAW terakhir tidak memuat siswa yang berstatus 'ditempatkan'
        $latestCalc = \App\Models\SawCalculation::where('class_group_id', $group->id)->latest()->first();
        if ($latestCalc) {
            $placedInScores = \App\Models\SawScore::where('saw_calculation_id', $latestCalc->id)
                ->whereHas('candidateStudent', function ($q) {
                    $q->where('status', 'ditempatkan');
                })->count();
            $this->assertEquals(0, $placedInScores, 'Siswa yang sudah ditempatkan tidak boleh masuk ke perhitungan SAW');
        }
    }

    public function test_comprehensive_student_placement_validations_and_srs_rules()
    {
        $admin = $this->getAdmin();

        // 1. Setup Kelompok Kelas Uji Coba (Elementary Level 1)
        $levelElem = Level::where('name', 'Elementary Level 1')->first() ?? Level::find(3);
        $slot = ScheduleSlot::first();

        $group = ClassGroup::create([
            'code' => 'TEST-GRP-' . uniqid(),
            'name' => 'Elementary Test Validasi',
            'level_id' => $levelElem->id,
            'schedule_slot_id' => $slot->id,
            'min_capacity' => 5,
            'max_capacity' => 13,
            'start_date' => Carbon::now()->subDays(5),
            'status' => 'dibuka',
            'is_active' => true,
        ]);

        // Buat 2 calon siswa untuk antrean kelompok ini
        $u1 = User::create([
            'name' => 'Siswa Validasi 1',
            'username' => 'svalidasi1' . uniqid(),
            'email' => 'sval1' . uniqid() . '@iec.ac.id',
            'role' => 'siswa',
            'password' => bcrypt('password123'),
        ]);
        $cand1 = CandidateStudent::create([
            'user_id' => $u1->id,
            'registration_number' => 'REG-VAL-' . uniqid(),
            'name' => 'Siswa Validasi 1',
            'whatsapp' => '0812' . rand(10000000, 99999999),
            'education_level' => 'SMA',
            'has_course_experience' => false,
            'target_level_id' => $levelElem->id,
            'preferred_schedule_id' => $slot->id,
            'placement_test_status' => 'tidak_perlu',
            'registered_at' => Carbon::now()->subDays(10),
            'status' => 'menunggu',
        ]);
        WaitingList::create([
            'candidate_student_id' => $cand1->id,
            'level_id' => $levelElem->id,
            'schedule_slot_id' => $slot->id,
            'queue_number' => 1,
            'status' => 'menunggu',
        ]);

        $u2 = User::create([
            'name' => 'Siswa Validasi 2',
            'username' => 'svalidasi2' . uniqid(),
            'email' => 'sval2' . uniqid() . '@iec.ac.id',
            'role' => 'siswa',
            'password' => bcrypt('password123'),
        ]);
        $cand2 = CandidateStudent::create([
            'user_id' => $u2->id,
            'registration_number' => 'REG-VAL-' . uniqid(),
            'name' => 'Siswa Validasi 2',
            'whatsapp' => '0812' . rand(10000000, 99999999),
            'education_level' => 'SMP',
            'has_course_experience' => false,
            'target_level_id' => $levelElem->id,
            'preferred_schedule_id' => $slot->id,
            'placement_test_status' => 'tidak_perlu',
            'registered_at' => Carbon::now()->subDays(5),
            'status' => 'menunggu',
        ]);
        WaitingList::create([
            'candidate_student_id' => $cand2->id,
            'level_id' => $levelElem->id,
            'schedule_slot_id' => $slot->id,
            'queue_number' => 2,
            'status' => 'menunggu',
        ]);

        // Skenario 1: Penempatan tanpa hasil SAW harus ditolak
        $resNoSaw = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand1->id,
            'class_group_id' => $group->id,
        ]);
        $resNoSaw->assertSessionHasErrors('error');

        // Skenario 2: Penempatan pada kelompok yang tidak sesuai harus ditolak (SMA ke Children Level 1)
        $childrenGroup = ClassGroup::where('level_id', 1)->first();
        if ($childrenGroup) {
            $resWrongLevel = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $cand1->id,
                'class_group_id' => $childrenGroup->id,
            ]);
            $resWrongLevel->assertSessionHasErrors('error');
        }

        // Sekarang jalankan perhitungan SAW untuk kelompok ini
        $calcRes = $this->actingAs($admin)->post(route('admin.saw.calculate'), [
            'class_group_id' => $group->id,
        ]);
        $calcRes->assertRedirect();

        // Ambil kalkulasi SAW yang baru dibuat
        $calc = \App\Models\SawCalculation::where('class_group_id', $group->id)->latest()->first();
        $this->assertNotNull($calc);

        $cand1Score = \App\Models\SawScore::where('saw_calculation_id', $calc->id)->where('candidate_student_id', $cand1->id)->first();
        $cand2Score = \App\Models\SawScore::where('saw_calculation_id', $calc->id)->where('candidate_student_id', $cand2->id)->first();
        $this->assertNotNull($cand1Score);
        $this->assertNotNull($cand2Score);
        $this->assertLessThan($cand2Score->rank, $cand1Score->rank);

        // Skenario 3: Penempatan yang melanggar urutan ranking harus ditolak
        $resViolateRank = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $cand2->id,
            'class_group_id' => $group->id,
        ]);
        $resViolateRank->assertSessionHasErrors('error');

        // Skenario 4: Penempatan dengan hasil SAW valid & ranking prioritas harus berhasil
        $candToPlace = $cand1;
        $resPlaceSuccess = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $candToPlace->id,
            'class_group_id' => $group->id,
        ]);
        $resPlaceSuccess->assertRedirect();
        $resPlaceSuccess->assertSessionHas('success');

        // Skenario 5: Riwayat SAW harus tetap tersedia setelah penempatan
        $candToPlace->refresh();
        $this->assertNotNull($candToPlace->placement);
        $this->assertEquals($cand1Score->id, $candToPlace->placement->saw_score_id);
        $this->assertNotNull($candToPlace->placement->sawScore);

        // Skenario 6: Status Waiting List harus berubah setelah penempatan berhasil
        $wlCand = WaitingList::where('candidate_student_id', $candToPlace->id)->first();
        $this->assertEquals('ditempatkan', $wlCand->status);
        $this->assertEquals('ditempatkan', $candToPlace->status);

        // Skenario 7: Penempatan siswa yang sama untuk kedua kalinya harus ditolak
        $resPlaceDuplicate = $this->actingAs($admin)->post(route('admin.placements.store'), [
            'candidate_student_id' => $candToPlace->id,
            'class_group_id' => $group->id,
        ]);
        $resPlaceDuplicate->assertSessionHasErrors('error');

        // Skenario 8: Penempatan ketika kapasitas kelas sudah penuh harus ditolak
        $group->update(['max_capacity' => 1]); // Set kapasitas maksimal = 1 (sudah terisi 1)
        $group->refresh();
        $this->assertEquals(0, $group->remaining_slots);

        if ($cand2Score) {
            $cand2ToPlace = $cand2;
            $resFull = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $cand2ToPlace->id,
                'class_group_id' => $group->id,
            ]);
            $resFull->assertSessionHasErrors('error');
        }

        // Skenario 9: Penempatan pada kelas yang sudah berjalan selama 2 bulan harus ditolak
        $group->update([
            'max_capacity' => 13,
            'start_date' => Carbon::now()->subMonths(3), // Berjalan 3 bulan
        ]);
        $group->refresh();
        $this->assertFalse($group->is_open);

        if ($cand2Score) {
            $cand2ToPlace = $cand2;
            $resClosed = $this->actingAs($admin)->post(route('admin.placements.store'), [
                'candidate_student_id' => $cand2ToPlace->id,
                'class_group_id' => $group->id,
            ]);
            $resClos ed->assertSessionHasErrors('error');
        }

        // Skenario 10: Data pada kedua tab harus sesuai dengan status siswa sebenarnya
        $placementView = $this->actingAs($admin)->get(route('admin.placements.index', ['class_group_id' => $group->id]));
        $placementView->assertStatus(200);

        // Siswa yang sudah ditempatkan harus muncul di tab Siswa yang Sudah Ditempatkan
        $placementView->assertSee($candToPlace->name);
        $placementView->assertSee('Diterima di Kelas');

        // Bersihkan data kelompok dan kandidat uji coba agar database tetap bersih
        $candToPlace->placement?->delete();
        $group->sawCalculations()->delete();
        $group->delete();
        $cand1->delete();
        $cand2->delete();
        $u1->delete();
        $u2->delete();
    }
}
