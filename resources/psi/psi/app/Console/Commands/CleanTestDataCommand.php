<?php

namespace App\Console\Commands;

use App\Models\CandidateStudent;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\SawScore;
use App\Models\SawCalculation;
use App\Models\StudentPlacement;
use App\Models\StudentNotification;
use App\Models\ClassGroup;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanTestDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clean:test-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bersihkan data dummy pengujian dan pertahankan tepat 5 calon siswa terkontrol untuk demonstrasi STQA IEC';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai pembersihan data pengujian IEC...');

        // 5 Siswa Uji Terkontrol yang Dipertahankan:
        // 1. Rizky Maulana (ID: 2, REG-202611-0002) - SD, Belum kursus -> Children Level 1 (Sore B)
        // 2. Aisyah Putri (ID: 1, REG-202611-0001) - SMA, Belum kursus -> Elementary Level 1 (Sore A)
        // 3. Joko Susilo (ID: 12, REG-202611-0012) - Umum, Belum kursus -> Elementary Level 1 (Malam)
        // 4. Bima Saputra (ID: 5, REG-202611-0005) - SMA, Pernah kursus -> Sudah Tes Owner
        // 5. Hendra Setiawan (ID: 10, REG-202611-0010) - Umum, Pernah kursus -> Menunggu Tes Owner
        $keepCandidateIds = [1, 2, 5, 10, 12];

        DB::beginTransaction();

        try {
            $beforeCand = CandidateStudent::count();

            // Ambil seluruh kandidat yang akan dihapus
            $candidatesToDelete = CandidateStudent::whereNotIn('id', $keepCandidateIds)->get();
            $deleteCandIds = $candidatesToDelete->pluck('id')->toArray();
            $deleteUserIds = $candidatesToDelete->pluck('user_id')->filter()->toArray();

            // 1. Hapus notifikasi siswa yang akan dihapus
            StudentNotification::whereIn('user_id', $deleteUserIds)->delete();

            // 2. Hapus StudentPlacement untuk siswa dummy
            StudentPlacement::whereIn('candidate_student_id', $deleteCandIds)->delete();

            // 3. Hapus WaitingList untuk siswa dummy
            WaitingList::whereIn('candidate_student_id', $deleteCandIds)->delete();

            // 4. Hapus SawScore lama
            SawScore::query()->delete();

            // 5. Hapus SawCalculation lama
            SawCalculation::query()->delete();

            // 6. Hapus record CandidateStudent dummy
            CandidateStudent::whereIn('id', $deleteCandIds)->delete();

            // 7. Hapus akun User siswa dummy (hanya role siswa, akun Admin & Owner TIDAK DISENTUH)
            User::whereIn('id', $deleteUserIds)->where('role', 'siswa')->delete();

            $keptUserIds = CandidateStudent::whereIn('id', $keepCandidateIds)->pluck('user_id')->filter()->toArray();
            User::where('role', 'siswa')->whereNotIn('id', $keptUserIds)->delete();

            // 8. Normalisasi Status & Relasi 5 Siswa Terkontrol:
            $admin = User::where('role', 'admin')->first();
            $owner = User::where('role', 'owner')->first();

            // SISWA 1: Rizky Maulana (SD, Belum Kursus, Siap SAW / Antrean Children Sore)
            $rizky = CandidateStudent::find(2);
            if ($rizky) {
                $rizky->update([
                    'status' => 'menunggu',
                    'has_course_experience' => false,
                    'education_level' => 'SD',
                    'target_level_id' => 1,
                    'preferred_schedule_id' => 5,
                    'placement_test_status' => 'tidak_perlu',
                    'registered_at' => Carbon::now()->subDays(12),
                ]);
                StudentPlacement::where('candidate_student_id', 2)->delete();
                WaitingList::updateOrCreate(
                    ['candidate_student_id' => 2],
                    [
                        'level_id' => 1,
                        'schedule_slot_id' => 5,
                        'queue_number' => 1,
                        'status' => 'menunggu',
                    ]
                );
            }

            // SISWA 2: Aisyah Putri (SMA, Belum Kursus, Ditempatkan di Group 2 Elementary Level 1 Sore A)
            $aisyah = CandidateStudent::find(1);
            if ($aisyah) {
                $aisyah->update([
                    'status' => 'ditempatkan',
                    'has_course_experience' => false,
                    'education_level' => 'SMA',
                    'target_level_id' => 3,
                    'preferred_schedule_id' => 1,
                    'placement_test_status' => 'tidak_perlu',
                    'registered_at' => Carbon::now()->subDays(14),
                ]);
                WaitingList::updateOrCreate(
                    ['candidate_student_id' => 1],
                    [
                        'level_id' => 3,
                        'schedule_slot_id' => 1,
                        'queue_number' => 1,
                        'status' => 'ditempatkan',
                    ]
                );
                StudentPlacement::updateOrCreate(
                    ['candidate_student_id' => 1],
                    [
                        'class_group_id' => 2,
                        'saw_score_id' => null,
                        'placed_by' => $admin?->id ?? 2,
                        'placement_date' => Carbon::now()->subDays(2),
                        'confirmation_status' => 'bersedia',
                        'confirmed_at' => Carbon::now()->subDays(2),
                        'notes' => 'Jalur Siswa Baru (SAW) — Diterima di Kelas',
                    ]
                );
            }

            // SISWA 3: Joko Susilo (Umum, Belum Kursus, Antrean Elementary Level 1 Malam)
            $joko = CandidateStudent::find(12);
            if ($joko) {
                $joko->update([
                    'status' => 'menunggu',
                    'has_course_experience' => false,
                    'education_level' => 'Mahasiswa/Umum',
                    'target_level_id' => 3,
                    'preferred_schedule_id' => 3,
                    'placement_test_status' => 'tidak_perlu',
                    'registered_at' => Carbon::now()->subDays(3),
                ]);
                StudentPlacement::where('candidate_student_id', 12)->delete();
                WaitingList::updateOrCreate(
                    ['candidate_student_id' => 12],
                    [
                        'level_id' => 3,
                        'schedule_slot_id' => 3,
                        'queue_number' => 1,
                        'status' => 'menunggu',
                    ]
                );
            }

            // SISWA 4: Bima Saputra (SMA, Pernah Kursus, Sudah Dinilai Owner & Siap Ditempatkan)
            $bima = CandidateStudent::find(5);
            if ($bima) {
                $bima->update([
                    'status' => 'menunggu',
                    'has_course_experience' => true,
                    'education_level' => 'SMA',
                    'target_level_id' => 3,
                    'preferred_schedule_id' => 1,
                    'placement_test_status' => 'selesai',
                    'placement_test_score' => 85.00,
                    'placement_test_notes' => 'Hasil tes menunjukkan penguasaan dasar baik, ditempatkan di Elementary Level 1.',
                    'assessed_by' => $owner?->id ?? 1,
                    'assessed_at' => Carbon::now()->subDays(1),
                    'confirmation_status' => 'bersedia',
                    'confirmed_at' => Carbon::now()->subHours(12),
                    'registered_at' => Carbon::now()->subDays(5),
                ]);
                StudentPlacement::where('candidate_student_id', 5)->delete();
                WaitingList::updateOrCreate(
                    ['candidate_student_id' => 5],
                    [
                        'level_id' => 3,
                        'schedule_slot_id' => 1,
                        'queue_number' => 2,
                        'status' => 'menunggu',
                    ]
                );
            }

            // SISWA 5: Hendra Setiawan (Umum, Pernah Kursus, Menunggu Tes Owner)
            $hendra = CandidateStudent::find(10);
            if ($hendra) {
                $hendra->update([
                    'status' => 'menunggu_tes',
                    'has_course_experience' => true,
                    'education_level' => 'Mahasiswa/Umum',
                    'target_level_id' => null,
                    'preferred_schedule_id' => null,
                    'placement_test_status' => 'menunggu_tes',
                    'placement_test_score' => null,
                    'placement_test_notes' => null,
                    'assessed_by' => null,
                    'assessed_at' => null,
                    'confirmation_status' => 'menunggu',
                    'confirmed_at' => null,
                    'registered_at' => Carbon::now()->subDays(1),
                ]);
                StudentPlacement::where('candidate_student_id', 10)->delete();
                WaitingList::where('candidate_student_id', 10)->delete();
            }

            // 9. Kalkulasi SAW untuk Group 1 (Children Level 1 Sore B)
            $group1 = ClassGroup::find(1);
            if ($group1 && $rizky) {
                $calc1 = SawCalculation::create([
                    'batch_code' => 'SAW-' . date('Ym') . '-001',
                    'class_group_id' => 1,
                    'processed_by' => $admin?->id ?? 2,
                    'total_candidates' => 1,
                    'status' => 'selesai',
                    'notes' => 'Perhitungan SAW reguler kelompok Children Level 1 (Sore B)',
                ]);

                SawScore::create([
                    'saw_calculation_id' => $calc1->id,
                    'candidate_student_id' => 2,
                    'c1_raw' => 12,
                    'c2_raw' => 100,
                    'c3_raw' => 100,
                    'c1_normalized' => 1.0000,
                    'c2_normalized' => 1.0000,
                    'c3_normalized' => 1.0000,
                    'final_score' => 1.0000,
                    'rank' => 1,
                ]);
            }

            DB::commit();

            $afterCand = CandidateStudent::count();
            $this->info("Pembersihan selesai! Data calon siswa dari {$beforeCand} berkurang menjadi {$afterCand}.");
            return 0;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Gagal membersihkan data: ' . $e->getMessage());
            return 1;
        }
    }
}
