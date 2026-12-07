<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\Level;
use App\Models\ScheduleSlot;
use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    public function test_public_home_page_is_accessible()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Mulai langkah Anda');
        $response->assertSee('International English Course');
    }

    public function test_public_courses_page_is_accessible()
    {
        $response = $this->get('/informasi-kelas');
        $response->assertStatus(200);
        $response->assertSee('Informasi Kelas IEC');
        $response->assertSee('Children');
        $response->assertSee('Elementary');
        $response->assertSee('Rp. 265.000');
        $response->assertSee('Rp. 205.000');
        $response->assertSee(route('login'));
    }

    public function test_home_page_shows_class_prices_and_login_link_on_register_button()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Rp. 265.000');
        $response->assertSee('Rp. 205.000');
        $response->assertSee('Rp. 270.000');
        $response->assertSee('Rp. 210.000');
        $response->assertSee(route('login'));
    }

    public function test_public_about_page_is_accessible()
    {
        $response = $this->get('/tentang-kami');
        $response->assertStatus(200);
        $response->assertSee('Tentang International English Course');
    }

    public function test_registration_page_is_accessible()
    {
        $response = $this->get('/daftar');
        $response->assertStatus(200);
        $response->assertSee('Pendaftaran');
        $response->assertSee('Calon Siswa Baru');
    }

    public function test_login_page_is_accessible()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Selamat datang');
        $response->assertSee('kembali di IEC.');
    }

    public function test_login_with_valid_admin_credentials()
    {
        $response = $this->post('/login', [
            'role' => 'admin',
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_login_with_valid_owner_credentials()
    {
        $response = $this->post('/login', [
            'role' => 'owner',
            'username' => 'owner',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_login_with_valid_siswa_credentials()
    {
        $response = $this->post('/login', [
            'role' => 'siswa',
            'username' => 'nur',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('siswa.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_role_middleware_blocks_unauthorized_access()
    {
        $siswa = User::where('role', 'siswa')->first();
        $this->actingAs($siswa);

        // Siswa mencoba akses admin dashboard
        $response = $this->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_new_student_registration_creates_account_and_waiting_list()
    {
        $slot = ScheduleSlot::first();
        $uniquePhone = '0812' . rand(10000000, 99999999);

        $response = $this->post('/daftar', [
            'name' => 'Fadhil Pratama',
            'whatsapp' => $uniquePhone,
            'education_level' => 'SMA',
            'has_course_experience' => 0,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));
        $this->assertDatabaseHas('candidate_students', [
            'name' => 'Fadhil Pratama',
            'whatsapp' => $uniquePhone,
        ]);
        $this->assertDatabaseHas('users', [
            'name' => 'Fadhil Pratama',
            'role' => 'siswa',
        ]);
        $this->assertDatabaseHas('waiting_lists', [
            'status' => 'menunggu',
        ]);
    }

    public function test_new_student_without_course_experience_is_placed_in_elementary_unless_sd()
    {
        $slot = ScheduleSlot::first();

        // 1. Siswa SD tanpa pengalaman kursus -> masuk Children Level 1
        $this->post('/daftar', [
            'name' => 'Adit Siswa SD',
            'whatsapp' => '081299990001',
            'education_level' => 'SD',
            'has_course_experience' => 0,
            'preferred_schedule_id' => $slot->id,
        ]);
        $candSD = CandidateStudent::with('targetLevel')->where('whatsapp', '081299990001')->first();
        $this->assertNotNull($candSD);
        $this->assertEquals('Children Level 1', $candSD->targetLevel->name);

        // 2. Siswa Mahasiswa/Umum tanpa pengalaman kursus -> langsung masuk Elementary Level 1
        $this->post('/daftar', [
            'name' => 'Rahmat Mahasiswa',
            'whatsapp' => '081299990002',
            'education_level' => 'Mahasiswa/Umum',
            'has_course_experience' => 0,
            'preferred_schedule_id' => $slot->id,
        ]);
        $candMhs = CandidateStudent::with('targetLevel')->where('whatsapp', '081299990002')->first();
        $this->assertNotNull($candMhs);
        $this->assertEquals('Elementary Level 1', $candMhs->targetLevel->name);

        // 3. Siswa SMP tanpa pengalaman kursus -> langsung masuk Elementary Level 1
        $this->post('/daftar', [
            'name' => 'Dimas Siswa SMP',
            'whatsapp' => '081299990003',
            'education_level' => 'SMP',
            'has_course_experience' => 0,
            'preferred_schedule_id' => $slot->id,
        ]);
        $candSMP = CandidateStudent::with('targetLevel')->where('whatsapp', '081299990003')->first();
        $this->assertNotNull($candSMP);
        $this->assertEquals('Elementary Level 1', $candSMP->targetLevel->name);
    }

    public function test_login_page_has_forgot_account_help_modal()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Lupa username / password?');
        $response->assertSee('forgotAccountModal');
    }

    public function test_new_student_with_course_experience_gets_menunggu_tes_and_no_initial_waiting_list()
    {
        $slot = ScheduleSlot::first();

        // Pendaftaran calon siswa pernah kursus (Jalur B - SRS FR-025 & FR-026)
        $response = $this->post('/daftar', [
            'name' => 'Budi Pernah Kursus',
            'whatsapp' => '081299990888',
            'education_level' => 'SMA',
            'has_course_experience' => 1,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertRedirect(route('siswa.dashboard'));

        $cand = CandidateStudent::where('whatsapp', '081299990888')->first();
        $this->assertNotNull($cand);
        $this->assertEquals('menunggu_tes', $cand->status);
        $this->assertEquals('menunggu_tes', $cand->placement_test_status);
        $this->assertNull($cand->target_level_id, 'Sistem tidak boleh menentukan kelompok kelas secara otomatis');

        // Belum boleh dimasukkan ke Waiting List sebelum mengikuti tes
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNull($wl, 'Calon siswa pernah kursus belum boleh masuk waiting list sebelum dinilai Owner');
    }

    public function test_owner_can_assess_placement_test_and_student_enters_waiting_list()
    {
        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner);

        // Kunjungi halaman tes penempatan
        $page = $this->get(route('owner.placement-tests.index'));
        $page->assertStatus(200);
        $page->assertSee('Tes Penempatan Calon Siswa');

        // Buat calon siswa menunggu tes
        $slot = ScheduleSlot::first();
        $targetLevel = Level::where('name', 'like', '%Intermediate%')->first() ?? Level::skip(1)->first();

        $uniq = uniqid();
        $testUser = User::create([
            'name' => 'Siswa Tes Owner',
            'username' => 'ownertest' . $uniq,
            'email' => 'ownertest' . $uniq . '@example.com',
            'phone' => '0812' . rand(10000000, 99999999),
            'role' => 'siswa',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'is_active' => true,
        ]);

        $cand = CandidateStudent::create([
            'user_id' => $testUser->id,
            'registration_number' => 'REG-TEST-' . $uniq,
            'name' => 'Siswa Tes Owner',
            'whatsapp' => $testUser->phone,
            'education_level' => 'Mahasiswa/Umum',
            'has_course_experience' => true,
            'preferred_schedule_id' => $slot->id,
            'target_level_id' => null,
            'placement_test_status' => 'menunggu_tes',
            'status' => 'menunggu_tes',
        ]);

        // Owner menilai tes penempatan
        $postRes = $this->post(route('owner.placement-tests.assess', $cand->id), [
            'placement_test_score' => 85.50,
            'target_level_id' => $targetLevel->id,
            'preferred_schedule_id' => $slot->id,
            'placement_test_notes' => 'Kemampuan grammar baik, direkomendasikan ke Intermediate Level 1.',
        ]);

        $postRes->assertRedirect(route('owner.placement-tests.index'));
        $postRes->assertSessionHas('success');

        $cand->refresh();
        $this->assertEquals('selesai', $cand->placement_test_status);
        $this->assertEquals(85.50, (float) $cand->placement_test_score);
        $this->assertEquals($targetLevel->id, $cand->target_level_id);
        $this->assertEquals('menunggu', $cand->status);

        // Setelah Owner menyimpan keputusan, sistem memasukkan calon siswa ke Waiting List dengan status Menunggu
        $wl = WaitingList::where('candidate_student_id', $cand->id)->first();
        $this->assertNotNull($wl);
        $this->assertEquals('menunggu', $wl->status);
        $this->assertEquals($targetLevel->id, $wl->level_id);
    }

    public function test_admin_cannot_assess_placement_test()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $cand = CandidateStudent::where('has_course_experience', true)->first();
        if ($cand) {
            $response = $this->post(route('owner.placement-tests.assess', $cand->id), [
                'placement_test_score' => 90,
                'target_level_id' => 1,
                'preferred_schedule_id' => 1,
            ]);
            // Harus di-block oleh role:owner middleware
            $response->assertStatus(403);
        }
    }

    public function test_active_or_placed_student_cannot_re_register_into_waiting_list()
    {
        // Cari siswa yang sudah ditempatkan
        $placedCand = CandidateStudent::where('status', 'ditempatkan')->first();
        $this->assertNotNull($placedCand);

        $slot = ScheduleSlot::first();

        // Mencoba mendaftar kembali dengan nomor WA yang sama
        $response = $this->post('/daftar', [
            'name' => $placedCand->name,
            'whatsapp' => $placedCand->whatsapp,
            'education_level' => 'SD',
            'has_course_experience' => 0,
            'preferred_schedule_id' => $slot->id,
        ]);

        $response->assertSessionHasErrors('whatsapp');
    }
}

