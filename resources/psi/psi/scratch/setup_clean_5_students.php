<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CandidateStudent;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\SawScore;
use App\Models\SawCalculation;
use App\Models\StudentPlacement;
use App\Models\StudentNotification;
use App\Models\ClassGroup;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

DB::beginTransaction();

try {
    $admin = User::firstOrCreate(
        ['username' => 'admin'],
        [
            'name' => 'Admin Operasional IEC',
            'email' => 'admin@iec.ac.id',
            'phone' => '081122334466',
            'role' => 'admin',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );

    $owner = User::firstOrCreate(
        ['username' => 'owner'],
        [
            'name' => 'Hepi Nur Taqwa (Owner IEC)',
            'email' => 'owner@iec.ac.id',
            'phone' => '081122334455',
            'role' => 'owner',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );

    // Siswa 1: Aisyah Putri (SMA, Ditempatkan di Group 2)
    $uAisyah = User::firstOrCreate(
        ['username' => 'aisyah'],
        [
            'name' => 'Aisyah Putri',
            'email' => 'aisyah@student.iec.ac.id',
            'phone' => '081234567801',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );
    $aisyah = CandidateStudent::updateOrCreate(
        ['registration_number' => 'REG-202611-0001'],
        [
            'user_id' => $uAisyah->id,
            'name' => 'Aisyah Putri',
            'whatsapp' => '081234567801',
            'education_level' => 'SMA',
            'has_course_experience' => false,
            'target_level_id' => 3, // Elementary Level 1
            'preferred_schedule_id' => 1, // Sen/Rab/Jum 15.00–16.30 (Sore)
            'placement_test_status' => 'tidak_perlu',
            'status' => 'ditempatkan',
            'registered_at' => Carbon::now()->subDays(14),
        ]
    );
    WaitingList::updateOrCreate(
        ['candidate_student_id' => $aisyah->id],
        [
            'level_id' => 3,
            'schedule_slot_id' => 1,
            'queue_number' => 1,
            'status' => 'ditempatkan',
        ]
    );
    StudentPlacement::updateOrCreate(
        ['candidate_student_id' => $aisyah->id],
        [
            'class_group_id' => 2,
            'saw_score_id' => null,
            'placed_by' => $admin->id,
            'placement_date' => Carbon::now()->subDays(2),
            'confirmation_status' => 'bersedia',
            'confirmed_at' => Carbon::now()->subDays(2),
            'notes' => 'Jalur Siswa Baru (SAW) — Diterima di Kelas',
        ]
    );

    // Siswa 2: Rizky Maulana (SD, Belum Kursus, Antrean Children Sore)
    $uRizky = User::firstOrCreate(
        ['username' => 'rizky'],
        [
            'name' => 'Rizky Maulana',
            'email' => 'rizky@student.iec.ac.id',
            'phone' => '081234567802',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );
    $rizky = CandidateStudent::updateOrCreate(
        ['registration_number' => 'REG-202611-0002'],
        [
            'user_id' => $uRizky->id,
            'name' => 'Rizky Maulana',
            'whatsapp' => '081234567802',
            'education_level' => 'SD',
            'has_course_experience' => false,
            'target_level_id' => 1, // Children Level 1
            'preferred_schedule_id' => 5, // Sel/Kam/Sab 16.30–18.00 (Sore)
            'placement_test_status' => 'tidak_perlu',
            'status' => 'menunggu',
            'registered_at' => Carbon::now()->subDays(12),
        ]
    );
    StudentPlacement::where('candidate_student_id', $rizky->id)->delete();
    WaitingList::updateOrCreate(
        ['candidate_student_id' => $rizky->id],
        [
            'level_id' => 1,
            'schedule_slot_id' => 5,
            'queue_number' => 1,
            'status' => 'menunggu',
        ]
    );

    // Siswa 3: Nur (SMA, Belum Kursus, Antrean Elementary Sore)
    $uNur = User::firstOrCreate(
        ['username' => 'nur'],
        [
            'name' => 'Nur',
            'email' => 'nur@student.iec.ac.id',
            'phone' => '081234567804',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );
    $nur = CandidateStudent::updateOrCreate(
        ['registration_number' => 'REG-202611-0004'],
        [
            'user_id' => $uNur->id,
            'name' => 'Nur',
            'whatsapp' => '081234567804',
            'education_level' => 'SMA',
            'has_course_experience' => false,
            'target_level_id' => 3, // Elementary Level 1
            'preferred_schedule_id' => 1, // Sen/Rab/Jum 15.00–16.30 (Sore)
            'placement_test_status' => 'tidak_perlu',
            'status' => 'menunggu',
            'registered_at' => Carbon::now()->subDays(7),
        ]
    );
    StudentPlacement::where('candidate_student_id', $nur->id)->delete();
    WaitingList::updateOrCreate(
        ['candidate_student_id' => $nur->id],
        [
            'level_id' => 3,
            'schedule_slot_id' => 1,
            'queue_number' => 1,
            'status' => 'menunggu',
        ]
    );

    // Siswa 4: Bima Saputra (SMA, Pernah Kursus, Sudah Dinilai Owner & Siap Ditempatkan)
    $uBima = User::firstOrCreate(
        ['username' => 'bima'],
        [
            'name' => 'Bima Saputra',
            'email' => 'bima@student.iec.ac.id',
            'phone' => '081234567805',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );
    $bima = CandidateStudent::updateOrCreate(
        ['registration_number' => 'REG-202611-0005'],
        [
            'user_id' => $uBima->id,
            'name' => 'Bima Saputra',
            'whatsapp' => '081234567805',
            'education_level' => 'SMA',
            'has_course_experience' => true,
            'target_level_id' => 3, // Elementary Level 1
            'preferred_schedule_id' => 1, // Sen/Rab/Jum 15.00–16.30 (Sore)
            'placement_test_status' => 'selesai',
            'placement_test_score' => 85.00,
            'placement_test_notes' => 'Hasil tes menunjukkan kemampuan dasar baik, ditempatkan di Elementary Level 1.',
            'assessed_by' => $owner->id,
            'assessed_at' => Carbon::now()->subDays(1),
            'confirmation_status' => 'bersedia',
            'confirmed_at' => Carbon::now()->subHours(12),
            'status' => 'menunggu',
            'registered_at' => Carbon::now()->subDays(5),
        ]
    );
    StudentPlacement::where('candidate_student_id', $bima->id)->delete();
    WaitingList::updateOrCreate(
        ['candidate_student_id' => $bima->id],
        [
            'level_id' => 3,
            'schedule_slot_id' => 1,
            'queue_number' => 2,
            'status' => 'menunggu',
        ]
    );

    // Siswa 5: Hendra Setiawan (Umum, Pernah Kursus, Menunggu Tes Owner)
    $uHendra = User::firstOrCreate(
        ['username' => 'hendra'],
        [
            'name' => 'Hendra Setiawan',
            'email' => 'hendra@student.iec.ac.id',
            'phone' => '081234567810',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );
    $hendra = CandidateStudent::updateOrCreate(
        ['registration_number' => 'REG-202611-0010'],
        [
            'user_id' => $uHendra->id,
            'name' => 'Hendra Setiawan',
            'whatsapp' => '081234567810',
            'education_level' => 'Mahasiswa/Umum',
            'has_course_experience' => true,
            'target_level_id' => null,
            'preferred_schedule_id' => null,
            'placement_test_status' => 'menunggu_tes',
            'placement_test_score' => null,
            'placement_test_notes' => null,
            'assessed_by' => null,
            'assessed_at' => null,
            'confirmation_status' => 'menunggu',
            'confirmed_at' => null,
            'status' => 'menunggu_tes',
            'registered_at' => Carbon::now()->subDays(1),
        ]
    );
    StudentPlacement::where('candidate_student_id', $hendra->id)->delete();
    WaitingList::where('candidate_student_id', $hendra->id)->delete();

    // Siswa 6: Joko Susilo (Umum, Belum Kursus, Antrean Elementary Malam)
    $uJoko = User::firstOrCreate(
        ['username' => 'joko'],
        [
            'name' => 'Joko Susilo',
            'email' => 'joko@student.iec.ac.id',
            'phone' => '081234567812',
            'role' => 'siswa',
            'password' => Hash::make('password'),
            'plain_password' => 'password',
            'is_active' => true,
        ]
    );
    $joko = CandidateStudent::updateOrCreate(
        ['registration_number' => 'REG-202611-0012'],
        [
            'user_id' => $uJoko->id,
            'name' => 'Joko Susilo',
            'whatsapp' => '081234567812',
            'education_level' => 'Mahasiswa/Umum',
            'has_course_experience' => false,
            'target_level_id' => 3, // Elementary Level 1
            'preferred_schedule_id' => 3, // Sen/Rab/Jum 19.00–20.30 (Malam)
            'placement_test_status' => 'tidak_perlu',
            'status' => 'menunggu',
            'registered_at' => Carbon::now()->subDays(3),
        ]
    );
    StudentPlacement::where('candidate_student_id', $joko->id)->delete();
    WaitingList::updateOrCreate(
        ['candidate_student_id' => $joko->id],
        [
            'level_id' => 3,
            'schedule_slot_id' => 3,
            'queue_number' => 1,
            'status' => 'menunggu',
        ]
    );

    // Hapus seluruh kandidat selain 6 siswa ini
    $keepIds = [$aisyah->id, $rizky->id, $nur->id, $bima->id, $hendra->id, $joko->id];
    $toDelete = CandidateStudent::whereNotIn('id', $keepIds)->get();
    $delCandIds = $toDelete->pluck('id')->toArray();
    $delUserIds = $toDelete->pluck('user_id')->filter()->toArray();

    StudentNotification::whereIn('user_id', $delUserIds)->delete();
    StudentPlacement::whereIn('candidate_student_id', $delCandIds)->delete();
    WaitingList::whereIn('candidate_student_id', $delCandIds)->delete();
    SawScore::whereIn('candidate_student_id', $delCandIds)->delete();
    CandidateStudent::whereIn('id', $delCandIds)->delete();
    User::whereIn('id', $delUserIds)->where('role', 'siswa')->delete();

    // Hapus SawScores & SawCalculations lama dan hitung baru
    SawScore::query()->delete();
    SawCalculation::query()->delete();

    // Hitung SAW untuk Group 1 (Children Sore) -> Rizky Maulana Rank #1
    $calc1 = SawCalculation::create([
        'batch_code' => 'SAW-' . date('Ym') . '-001',
        'class_group_id' => 1,
        'processed_by' => $admin->id,
        'total_candidates' => 1,
        'status' => 'selesai',
        'notes' => 'Perhitungan SAW kelompok Children Level 1 (Sore B)',
    ]);
    SawScore::create([
        'saw_calculation_id' => $calc1->id,
        'candidate_student_id' => $rizky->id,
        'c1_raw' => 12,
        'c2_raw' => 100,
        'c3_raw' => 100,
        'c1_normalized' => 1.0000,
        'c2_normalized' => 1.0000,
        'c3_normalized' => 1.0000,
        'final_score' => 1.0000,
        'rank' => 1,
    ]);

    // Hitung SAW untuk Group 2 (Elementary Sore) -> Nur Rank #1
    $calc2 = SawCalculation::create([
        'batch_code' => 'SAW-' . date('Ym') . '-002',
        'class_group_id' => 2,
        'processed_by' => $admin->id,
        'total_candidates' => 1,
        'status' => 'selesai',
        'notes' => 'Perhitungan SAW kelompok Elementary Level 1 (Sore A)',
    ]);
    SawScore::create([
        'saw_calculation_id' => $calc2->id,
        'candidate_student_id' => $nur->id,
        'c1_raw' => 7,
        'c2_raw' => 100,
        'c3_raw' => 100,
        'c1_normalized' => 1.0000,
        'c2_normalized' => 1.0000,
        'c3_normalized' => 1.0000,
        'final_score' => 1.0000,
        'rank' => 1,
    ]);

    // Hitung SAW untuk Group 61 (Elementary Malam) -> Joko Susilo Rank #1
    $calc61 = SawCalculation::create([
        'batch_code' => 'SAW-' . date('Ym') . '-061',
        'class_group_id' => 61,
        'processed_by' => $admin->id,
        'total_candidates' => 1,
        'status' => 'selesai',
        'notes' => 'Perhitungan SAW kelompok Elementary Level 1 (Malam)',
    ]);
    SawScore::create([
        'saw_calculation_id' => $calc61->id,
        'candidate_student_id' => $joko->id,
        'c1_raw' => 3,
        'c2_raw' => 100,
        'c3_raw' => 100,
        'c1_normalized' => 1.0000,
        'c2_normalized' => 1.0000,
        'c3_normalized' => 1.0000,
        'final_score' => 1.0000,
        'rank' => 1,
    ]);

    DB::commit();
    echo "Setup data bersih berhasil diselesaikan." . PHP_EOL;

} catch (\Exception $e) {
    DB::rollBack();
    echo "Error: " . $e->getMessage() . PHP_EOL;
}
