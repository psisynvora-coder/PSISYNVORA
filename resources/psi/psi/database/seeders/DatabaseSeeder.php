<?php

namespace Database\Seeders;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\ClassOpeningEvaluation;
use App\Models\ClassOpeningRule;
use App\Models\Course;
use App\Models\Level;
use App\Models\SawCriterion;
use App\Models\ScheduleSlot;
use App\Models\StudentNotification;
use App\Models\StudentPlacement;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Pengguna (RBAC: Owner, Admin, Siswa)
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

        // 2. Program Kursus (4 jenis kelas sesuai PRD & Desain)
        $coursesData = [
            [
                'code' => 'CHILDREN',
                'name' => 'Children',
                'description' => 'Program pengenalan dan penguasaan bahasa Inggris untuk anak usia sekolah dasar.',
                'target_audience' => 'Siswa SD',
                'registration_fee' => 265000,
                'price' => 205000,
                'price_unit' => 'Bulan',
            ],
            [
                'code' => 'ELEMENTARY',
                'name' => 'Elementary',
                'description' => 'Program dasar tata bahasa, kosakata, dan komunikasi awal.',
                'target_audience' => 'Siswa SMP / SMA / Pemula',
                'registration_fee' => 270000,
                'price' => 210000,
                'price_unit' => 'Bulan',
            ],
            [
                'code' => 'INTERMEDIATE',
                'name' => 'Intermediate',
                'description' => 'Program pengembangan kemampuan berbahasa Inggris tingkat menengah secara komprehensif.',
                'target_audience' => 'Siswa SMA / Mahasiswa / Umum',
                'registration_fee' => 275000,
                'price' => 215000,
                'price_unit' => 'Bulan',
            ],
            [
                'code' => 'CONVERSATION',
                'name' => 'Conversation',
                'description' => 'Program pelatihan kelancaran berbicara dan percakapan aktif bahasa Inggris.',
                'target_audience' => 'Mahasiswa / Karyawan / Umum',
                'registration_fee' => 295000,
                'price' => 220000,
                'price_unit' => 'Bulan',
            ],
        ];

        $courses = [];
        foreach ($coursesData as $c) {
            $courses[$c['code']] = Course::updateOrCreate(['code' => $c['code']], $c);
        }

        // 3. Level Kursus (4 jenis kelas x 2 level = 8 level)
        $levelsData = [
            ['code' => 'CHILDREN', 'num' => 1, 'name' => 'Children Level 1', 'exam' => false],
            ['code' => 'CHILDREN', 'num' => 2, 'name' => 'Children Level 2', 'exam' => true],
            ['code' => 'ELEMENTARY', 'num' => 1, 'name' => 'Elementary Level 1', 'exam' => false],
            ['code' => 'ELEMENTARY', 'num' => 2, 'name' => 'Elementary Level 2', 'exam' => true],
            ['code' => 'INTERMEDIATE', 'num' => 1, 'name' => 'Intermediate Level 1', 'exam' => false],
            ['code' => 'INTERMEDIATE', 'num' => 2, 'name' => 'Intermediate Level 2', 'exam' => true],
            ['code' => 'CONVERSATION', 'num' => 1, 'name' => 'Conversation Level 1', 'exam' => false],
            ['code' => 'CONVERSATION', 'num' => 2, 'name' => 'Conversation Level 2', 'exam' => true],
        ];

        $levels = [];
        foreach ($levelsData as $ld) {
            $levels[$ld['name']] = Level::firstOrCreate(
                [
                    'course_id' => $courses[$ld['code']]->id,
                    'level_number' => $ld['num'],
                ],
                [
                    'name' => $ld['name'],
                    'description' => $ld['name'] . ' pada program ' . $courses[$ld['code']]->name,
                    'requires_exam' => $ld['exam'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Jadwal Kursus (Schedule Slots sesuai wireframe)
        $slotsData = [
            ['days_code' => 'SEN_RAB_JUM', 'days' => 'Senin, Rabu, Jumat', 'time_start' => '15.00', 'time_end' => '16.30', 'label' => 'Sen/Rab/Jum 15.00–16.30'],
            ['days_code' => 'SEN_RAB_JUM', 'days' => 'Senin, Rabu, Jumat', 'time_start' => '16.30', 'time_end' => '18.00', 'label' => 'Sen/Rab/Jum 16.30–18.00'],
            ['days_code' => 'SEN_RAB_JUM', 'days' => 'Senin, Rabu, Jumat', 'time_start' => '19.00', 'time_end' => '20.30', 'label' => 'Sen/Rab/Jum 19.00–20.30'],
            ['days_code' => 'SEL_KAM_SAB', 'days' => 'Selasa, Kamis, Sabtu', 'time_start' => '15.00', 'time_end' => '16.30', 'label' => 'Sel/Kam/Sab 15.00–16.30'],
            ['days_code' => 'SEL_KAM_SAB', 'days' => 'Selasa, Kamis, Sabtu', 'time_start' => '16.30', 'time_end' => '18.00', 'label' => 'Sel/Kam/Sab 16.30–18.00'],
            ['days_code' => 'SEL_KAM_SAB', 'days' => 'Selasa, Kamis, Sabtu', 'time_start' => '19.00', 'time_end' => '20.30', 'label' => 'Sel/Kam/Sab 19.00–20.30'],
        ];

        $scheduleSlots = [];
        foreach ($slotsData as $sd) {
            $scheduleSlots[$sd['label']] = ScheduleSlot::firstOrCreate(['label' => $sd['label']], $sd);
        }

        // 5. Kelompok Kelas (Class Groups) sesuai wireframe Admin - Data Kelas
        $groupsData = [
            [
                'name' => 'Children Level 1 (Sore B)',
                'code' => 'GRP-CH1-01',
                'level' => 'Children Level 1',
                'slot' => 'Sel/Kam/Sab 16.30–18.00',
                'min' => 5, 'max' => 13,
                'period' => 'berjalan', 'exam' => 'menunggu', 'status' => 'dibuka',
            ],
            [
                'name' => 'Children Level 1 (Malam)',
                'code' => 'GRP-CH1-02',
                'level' => 'Children Level 1',
                'slot' => 'Sel/Kam/Sab 19.00–20.30',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
            [
                'name' => 'Elementary Level 1 (Sore A)',
                'code' => 'GRP-EL1-01',
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
            [
                'name' => 'Elementary Level 1 (Malam)',
                'code' => 'GRP-EL1-02',
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 19.00–20.30',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
            [
                'name' => 'Elementary Level 2 (Reguler)',
                'code' => 'GRP-EL2-01',
                'level' => 'Elementary Level 2',
                'slot' => 'Sen/Rab/Jum 16.30–18.00',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
            [
                'name' => 'Intermediate Level 2 (Malam)',
                'code' => 'GRP-IN2-01',
                'level' => 'Intermediate Level 2',
                'slot' => 'Sen/Rab/Jum 19.00–20.30',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
            [
                'name' => 'Conversation Level 1 (Malam)',
                'code' => 'GRP-CV1-01',
                'level' => 'Conversation Level 1',
                'slot' => 'Sel/Kam/Sab 19.00–20.30',
                'min' => 5, 'max' => 13,
                'period' => 'berjalan', 'exam' => 'menunggu', 'status' => 'berjalan',
            ],
            [
                'name' => 'Conversation Level 2 (Sore)',
                'code' => 'GRP-CV2-01',
                'level' => 'Conversation Level 2',
                'slot' => 'Sel/Kam/Sab 15.00–16.30',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
            [
                'name' => 'Children Level 2 (Sore A)',
                'code' => 'GRP-CH2-01',
                'level' => 'Children Level 2',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'min' => 5, 'max' => 13,
                'period' => 'berjalan', 'exam' => 'belum', 'status' => 'berjalan',
            ],
            [
                'name' => 'Intermediate Level 1 (Sore B)',
                'code' => 'GRP-IN1-01',
                'level' => 'Intermediate Level 1',
                'slot' => 'Sel/Kam/Sab 16.30–18.00',
                'min' => 5, 'max' => 13,
                'period' => 'selesai', 'exam' => 'terlaksana', 'status' => 'dibuka',
            ],
        ];

        $groups = [];
        foreach ($groupsData as $gd) {
            $groups[$gd['code']] = ClassGroup::firstOrCreate(
                ['code' => $gd['code']],
                [
                    'level_id' => $levels[$gd['level']]->id,
                    'schedule_slot_id' => $scheduleSlots[$gd['slot']]->id,
                    'name' => $gd['name'],
                    'min_capacity' => $gd['min'],
                    'max_capacity' => $gd['max'],
                    'period_status' => $gd['period'],
                    'exam_status' => $gd['exam'],
                    'status' => $gd['status'],
                    'is_active' => true,
                ]
            );
        }

        // 6. Kriteria SAW (PRD Bab 9: C1 0.40, C2 0.35, C3 0.25)
        $sawCriteriaData = [
            [
                'code' => 'C1',
                'name' => 'Lama Menunggu',
                'weight' => 0.40,
                'type' => 'benefit',
                'description' => 'Dihitung berdasarkan jumlah hari sejak tanggal pendaftaran calon siswa.',
            ],
            [
                'code' => 'C2',
                'name' => 'Kecocokan Jadwal',
                'weight' => 0.35,
                'type' => 'benefit',
                'description' => 'Tingkat kecocokan pilihan jadwal calon siswa dengan jadwal kelompok kelas yang tersedia.',
            ],
            [
                'code' => 'C3',
                'name' => 'Kesediaan Mengikuti Kelas Berjalan',
                'weight' => 0.25,
                'type' => 'benefit',
                'description' => 'Kesediaan calon siswa untuk langsung bergabung ke dalam kelas yang sudah diproses buka.',
            ],
        ];

        foreach ($sawCriteriaData as $sc) {
            SawCriterion::firstOrCreate(['code' => $sc['code']], $sc);
        }

        // 7. Aturan Pembukaan Kelas (Rule-Based Method)
        ClassOpeningRule::firstOrCreate(
            ['id' => 1],
            [
                'min_students' => 5,
                'max_students' => 13,
                'require_previous_period_completed' => true,
                'require_previous_exam_completed' => true,
                'rule_no_experience_placement' => 'Penempatan awal berdasarkan jenjang pendidikan.',
                'rule_with_experience_placement' => 'Wajib mengikuti tes penempatan terlebih dahulu.',
                'is_active' => true,
                'updated_by' => $owner->id,
            ]
        );

        // 8. Calon Siswa & Waiting List (Sesuai dengan screenshot dan PRD)
        $candidatesData = [
            [
                'username' => 'aisyah',
                'name' => 'Aisyah Putri',
                'whatsapp' => '081234567801',
                'education' => 'SMA',
                'has_exp' => false,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'menunggu',
                'days_ago' => 14,
            ],
            [
                'username' => 'rizky',
                'name' => 'Rizky Maulana',
                'whatsapp' => '081234567802',
                'education' => 'SD',
                'has_exp' => false,
                'level' => 'Children Level 1',
                'slot' => 'Sel/Kam/Sab 16.30–18.00',
                'status' => 'menunggu',
                'days_ago' => 12,
            ],
            [
                'username' => 'dewi',
                'name' => 'Dewi Lestari',
                'whatsapp' => '081234567803',
                'education' => 'SMA',
                'has_exp' => false,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'menunggu',
                'days_ago' => 10,
            ],
            [
                'username' => 'nur',
                'name' => 'Nur',
                'whatsapp' => '081234567804',
                'education' => 'SMA',
                'has_exp' => false,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'menunggu',
                'days_ago' => 7,
            ],
            [
                'username' => 'bima',
                'name' => 'Bima Saputra',
                'whatsapp' => '081234567805',
                'education' => 'SMA',
                'has_exp' => true,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 19.00–20.30',
                'status' => 'menunggu',
                'days_ago' => 5,
            ],
            [
                'username' => 'citra',
                'name' => 'Citra Kirana',
                'whatsapp' => '081234567806',
                'education' => 'SMP',
                'has_exp' => false,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'menunggu',
                'days_ago' => 9,
            ],
            [
                'username' => 'dimas',
                'name' => 'Dimas Anggara',
                'whatsapp' => '081234567807',
                'education' => 'SMA',
                'has_exp' => false,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'menunggu',
                'days_ago' => 8,
            ],
            [
                'username' => 'fajar',
                'name' => 'Fajar Pratama',
                'whatsapp' => '081234567808',
                'education' => 'SD',
                'has_exp' => false,
                'level' => 'Children Level 1',
                'slot' => 'Sel/Kam/Sab 16.30–18.00',
                'status' => 'menunggu',
                'days_ago' => 6,
            ],
            [
                'username' => 'gita',
                'name' => 'Gita Gutawa',
                'whatsapp' => '081234567809',
                'education' => 'SD',
                'has_exp' => false,
                'level' => 'Children Level 1',
                'slot' => 'Sel/Kam/Sab 16.30–18.00',
                'status' => 'menunggu',
                'days_ago' => 4,
            ],
            [
                'username' => 'hendra',
                'name' => 'Hendra Setiawan',
                'whatsapp' => '081234567810',
                'education' => 'Mahasiswa/Umum',
                'has_exp' => true,
                'level' => 'Elementary Level 2',
                'slot' => 'Sen/Rab/Jum 16.30–18.00',
                'status' => 'menunggu',
                'days_ago' => 11,
            ],
            [
                'username' => 'indah',
                'name' => 'Indah Permata',
                'whatsapp' => '081234567811',
                'education' => 'Mahasiswa/Umum',
                'has_exp' => false,
                'level' => 'Elementary Level 2',
                'slot' => 'Sen/Rab/Jum 16.30–18.00',
                'status' => 'menunggu',
                'days_ago' => 9,
            ],
            [
                'username' => 'joko',
                'name' => 'Joko Susilo',
                'whatsapp' => '081234567812',
                'education' => 'SMA',
                'has_exp' => false,
                'level' => 'Elementary Level 1',
                'slot' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'menunggu',
                'days_ago' => 3,
            ],
        ];

        $queueCounter = [];
        $regNumber = 1;

        foreach ($candidatesData as $cd) {
            // Buat akun user siswa
            $userSiswa = User::firstOrCreate(
                ['username' => $cd['username']],
                [
                    'name' => $cd['name'],
                    'email' => $cd['username'] . '@student.iec.ac.id',
                    'phone' => $cd['whatsapp'],
                    'role' => 'siswa',
                    'password' => Hash::make('password'),
                    'plain_password' => 'password',
                    'is_active' => true,
                ]
            );

            $targetLevel = $levels[$cd['level']];
            $prefSlot = $scheduleSlots[$cd['slot']];
            $registeredAt = Carbon::now()->subDays($cd['days_ago']);

            // Buat data calon siswa
            $candidate = CandidateStudent::firstOrCreate(
                ['registration_number' => sprintf('REG-%s-%04d', date('Ym'), $regNumber++)],
                [
                    'user_id' => $userSiswa->id,
                    'name' => $cd['name'],
                    'whatsapp' => $cd['whatsapp'],
                    'education_level' => $cd['education'],
                    'has_course_experience' => $cd['has_exp'],
                    'preferred_schedule_id' => $prefSlot->id,
                    'target_level_id' => $targetLevel->id,
                    'placement_test_status' => $cd['has_exp'] ? 'menunggu_tes' : 'tidak_perlu',
                    'registered_at' => $registeredAt,
                    'status' => $cd['status'],
                ]
            );

            // Buat antrean waiting list
            $queueKey = $targetLevel->id . '_' . $prefSlot->id;
            $queueCounter[$queueKey] = ($queueCounter[$queueKey] ?? 0) + 1;

            WaitingList::firstOrCreate(
                ['candidate_student_id' => $candidate->id],
                [
                    'level_id' => $targetLevel->id,
                    'schedule_slot_id' => $prefSlot->id,
                    'queue_number' => $queueCounter[$queueKey],
                    'status' => 'menunggu',
                ]
            );

            // Tambahkan notifikasi contoh untuk akun "nur" persis seperti di desain
            if ($cd['username'] === 'nur') {
                StudentNotification::create([
                    'user_id' => $userSiswa->id,
                    'category' => 'pendaftaran',
                    'title' => 'Pendaftaran berhasil',
                    'message' => 'Data pendaftaran berhasil dicatat. Anda terdaftar pada waiting list untuk kelompok tujuan Elementary Level 1.',
                    'is_read' => true,
                    'read_at' => Carbon::now()->subDays(6),
                ]);

                StudentNotification::create([
                    'user_id' => $userSiswa->id,
                    'category' => 'antrean',
                    'title' => 'Perubahan status antrean',
                    'message' => 'Status waiting list Anda diperbarui. Posisi Anda saat ini 7 dari 12 pendaftar.',
                    'is_read' => false,
                ]);

                StudentNotification::create([
                    'user_id' => $userSiswa->id,
                    'category' => 'penempatan',
                    'title' => 'Informasi penempatan',
                    'message' => 'Informasi kelas akan muncul setelah penempatan. Konfirmasi keikutsertaan belum tersedia.',
                    'is_read' => false,
                ]);
            }
        }

        // 9. Simpan Evaluasi Kelayakan Pembukaan Kelas (Sesuai wireframe Owner — Evaluasi Pembukaan Kelas)
        ClassOpeningEvaluation::create([
            'class_group_id' => $groups['GRP-EL1-01']->id,
            'evaluated_by' => $owner->id,
            'waiting_count' => 7,
            'min_quota' => 5,
            'max_quota' => 13,
            'is_quota_eligible' => true,
            'is_period_completed' => true,
            'is_exam_completed' => true,
            'result' => 'layak',
            'status' => 'diproses',
            'notes' => 'Memenuhi syarat kuota (7 calon siswa), periode sebelumnya selesai, dan ujian telah terlaksana.',
            'evaluated_at' => Carbon::now()->subDays(1),
        ]);

        ClassOpeningEvaluation::create([
            'class_group_id' => $groups['GRP-CH1-01']->id,
            'evaluated_by' => $owner->id,
            'waiting_count' => 3,
            'min_quota' => 5,
            'max_quota' => 13,
            'is_quota_eligible' => false,
            'is_period_completed' => false,
            'is_exam_completed' => false,
            'result' => 'belum_layak',
            'status' => 'menunggu',
            'notes' => 'Kuota belum mencapai batas minimal 5 siswa dan periode sedang berjalan.',
            'evaluated_at' => Carbon::now()->subDays(1),
        ]);

        ClassOpeningEvaluation::create([
            'class_group_id' => $groups['GRP-IN2-01']->id,
            'evaluated_by' => $owner->id,
            'waiting_count' => 0,
            'min_quota' => 5,
            'max_quota' => 13,
            'is_quota_eligible' => false,
            'is_period_completed' => true,
            'is_exam_completed' => true,
            'result' => 'layak',
            'status' => 'diproses',
            'notes' => 'Periode dan ujian selesai. Menunggu pemenuhan antrean calon siswa.',
            'evaluated_at' => Carbon::now()->subDays(1),
        ]);
    }
}
