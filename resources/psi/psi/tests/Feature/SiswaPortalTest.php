<?php

namespace Tests\Feature;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\StudentNotification;
use App\Models\StudentPlacement;
use App\Models\User;
use Tests\TestCase;

class SiswaPortalTest extends TestCase
{
    protected function getSiswa()
    {
        return User::where('role', 'siswa')->where('username', 'nur')->first();
    }

    public function test_siswa_can_access_dashboard_with_real_queue_data()
    {
        $siswa = $this->getSiswa();
        $response = $this->actingAs($siswa)->get(route('siswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Selamat datang, ' . $siswa->name);
        $response->assertSee('Status Waiting List');
        $response->assertSee('Posisi Antrean');
        $response->assertSee('Tahapan Pendaftaran');
    }

    public function test_siswa_can_access_courses_page()
    {
        $siswa = $this->getSiswa();
        $response = $this->actingAs($siswa)->get(route('siswa.courses'));

        $response->assertStatus(200);
        $response->assertSee('Informasi Kelas');
        $response->assertSee('Kelompok tujuan Anda');
    }

    public function test_siswa_can_access_waiting_list_status_page()
    {
        $siswa = $this->getSiswa();
        $response = $this->actingAs($siswa)->get(route('siswa.waiting-list'));

        $response->assertStatus(200);
        $response->assertSee('Status Waiting List');
        $response->assertSee('STATUS SAAT INI');
        $response->assertSee('Data pendaftaran');
    }

    public function test_siswa_can_access_queue_position_page()
    {
        $siswa = $this->getSiswa();
        $response = $this->actingAs($siswa)->get(route('siswa.queue-position'));

        $response->assertStatus(200);
        $response->assertSee('Posisi Antrean');
        $response->assertSee('POSISI ANDA');
        $response->assertSee('Di depan Anda');
        $response->assertSee('Setelah Anda');
    }

    public function test_siswa_can_access_confirmation_page_and_confirm_participation()
    {
        $siswa = $this->getSiswa();
        $candidate = $siswa->candidateStudent;
        $group = ClassGroup::first();

        // Buat penempatan untuk siswa agar form konfirmasi aktif
        $placement = StudentPlacement::updateOrCreate(
            ['candidate_student_id' => $candidate->id],
            [
                'class_group_id' => $group->id,
                'placed_by' => User::where('role', 'admin')->first()->id,
                'confirmation_status' => 'menunggu',
            ]
        );

        $response = $this->actingAs($siswa)->get(route('siswa.confirmation'));
        $response->assertStatus(200);
        $response->assertSee('Konfirmasi Keikutsertaan');
        $response->assertSee('Penempatan Kelas Tersedia');

        // Submit konfirmasi "bersedia"
        $postResponse = $this->actingAs($siswa)->post(route('siswa.confirmation.store'), [
            'status' => 'bersedia',
            'notes' => 'Saya bersedia hadir tepat waktu.',
        ]);

        $postResponse->assertRedirect();
        $this->assertDatabaseHas('student_placements', [
            'id' => $placement->id,
            'confirmation_status' => 'bersedia',
        ]);
        $this->assertDatabaseHas('candidate_students', [
            'id' => $candidate->id,
            'status' => 'dikonfirmasi',
        ]);
    }

    public function test_siswa_can_access_notifications_and_mark_as_read()
    {
        $siswa = $this->getSiswa();
        
        $notif = StudentNotification::create([
            'user_id' => $siswa->id,
            'category' => 'pendaftaran',
            'title' => 'Pengujian Notifikasi Baru',
            'message' => 'Ini adalah pesan notifikasi pengujian.',
            'is_read' => false,
        ]);

        $response = $this->actingAs($siswa)->get(route('siswa.notifications'));
        $response->assertStatus(200);
        $response->assertSee('Pengujian Notifikasi Baru');

        // Tandai dibaca
        $readResponse = $this->actingAs($siswa)->post(route('siswa.notifications.read', $notif->id));
        $readResponse->assertRedirect();
        
        $this->assertDatabaseHas('student_notifications', [
            'id' => $notif->id,
            'is_read' => true,
        ]);
    }
}

