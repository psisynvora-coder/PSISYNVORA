<?php

namespace App\Http\Controllers;

use App\Models\CandidateStudent;
use App\Models\Course;
use App\Models\Level;
use App\Models\ScheduleSlot;
use App\Models\StudentNotification;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    /**
     * Tampilkan Halaman Form Pendaftaran Waiting List
     */
    public function showRegistrationForm()
    {
        $scheduleSlots = ScheduleSlot::where('is_active', true)->get();
        $levels = Level::with('course')->orderBy('id')->get();
        $courses = Course::where('is_active', true)->orderBy('id')->get();
        return view('pages.register', compact('scheduleSlots', 'levels', 'courses'));
    }

    /**
     * Proses Pendaftaran Calon Siswa Baru
     */
    public function storeRegistration(Request $request)
    {
        $isExperienced = $request->boolean('has_course_experience');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,16}$/'],
            'education_level' => ['required', 'in:SD,SMP,SMA,Mahasiswa/Umum'],
            'has_course_experience' => ['required', 'boolean'],
            'preferred_schedule_id' => $isExperienced ? ['nullable'] : ['required', 'exists:schedule_slots,id'],
            'target_level_id' => ['nullable'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'education_level.required' => 'Pilih jenjang pendidikan Anda.',
            'education_level.in' => 'Jenjang pendidikan yang dipilih tidak valid.',
            'has_course_experience.required' => 'Pilih riwayat kursus bahasa Inggris Anda.',
            'preferred_schedule_id.required' => 'Pilih salah satu jadwal pembelajaran.',
        ]);

        $edu = $validated['education_level'];
        $hasExp = (bool) $validated['has_course_experience'];

        // 1. Cegah pendaftaran ulang jika nomor WhatsApp sudah terdaftar sebagai siswa aktif/ditempatkan
        $alreadyActiveOrPlaced = CandidateStudent::where('whatsapp', $validated['whatsapp'])
            ->where(function ($q) {
                $q->where('status', 'ditempatkan')
                  ->orWhereHas('placement', function ($pq) {
                      $pq->whereIn('confirmation_status', ['bersedia', 'menunggu']);
                  });
            })
            ->exists();

        if ($alreadyActiveOrPlaced) {
            throw ValidationException::withMessages([
                'whatsapp' => 'Nomor WhatsApp ini sudah terdaftar sebagai siswa aktif/ditempatkan di IEC dan tidak dapat dimasukkan kembali ke antrean waiting list.',
            ]);
        }

        // 2. Identifikasi Pilihan Kelas / Level jika disediakan oleh pengguna
        $levelInput = $request->input('target_level_id') 
            ?? $request->input('level_id') 
            ?? $request->input('target_level') 
            ?? $request->input('class_type')
            ?? $request->input('course_id');

        $chosenLevel = null;
        if (!empty($levelInput)) {
            if (is_numeric($levelInput)) {
                $chosenLevel = Level::with('course')->find($levelInput);
                if (!$chosenLevel) {
                    $chosenLevel = Level::with('course')->where('course_id', $levelInput)->first();
                }
            } else {
                $chosenLevel = Level::with('course')->where('name', $levelInput)->first();
                if (!$chosenLevel) {
                    $courseMatch = Course::where('name', 'like', $levelInput . '%')->first();
                    if ($courseMatch) {
                        $chosenLevel = Level::with('course')->where('course_id', $courseMatch->id)->first();
                    }
                }
            }
        }

        // 3. Validasi Kesesuaian Jenjang Pendidikan dan Jenis Kelas (SRS FR-025 & FR-026)
        if ($chosenLevel) {
            $courseName = $chosenLevel->course?->name ?? (str_contains($chosenLevel->name, 'Children') ? 'Children' : (str_contains($chosenLevel->name, 'Elementary') ? 'Elementary' : (str_contains($chosenLevel->name, 'Intermediate') ? 'Intermediate' : 'Conversation')));
            $isLevel2 = str_contains($chosenLevel->name, 'Level 2');

            if (!$hasExp) {
                // JALUR A: CALON SISWA BELUM PERNAH KURSUS
                if ($edu === 'SD') {
                    if ($courseName !== 'Children') {
                        throw ValidationException::withMessages([
                            'target_level_id' => "Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SD, sedangkan kelas {$courseName} diperuntukkan bagi siswa SMP/SMA/Mahasiswa/Umum. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Children Level 1.",
                        ]);
                    }
                    if ($isLevel2) {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Children Level 1.',
                        ]);
                    }
                } elseif ($edu === 'SMP') {
                    if ($courseName === 'Children') {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SMP, sedangkan kelas Children diperuntukkan bagi siswa SD. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.',
                        ]);
                    }
                    if ($isLevel2) {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Elementary Level 1.',
                        ]);
                    }
                    if ($courseName !== 'Elementary') {
                        throw ValidationException::withMessages([
                            'target_level_id' => "Pilihan kelas tidak sesuai. Kelas {$courseName} diperuntukkan bagi tingkat lanjutan. Untuk siswa jenjang SMP yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.",
                        ]);
                    }
                } elseif ($edu === 'SMA') {
                    if ($courseName === 'Children') {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SMA, sedangkan kelas Children diperuntukkan bagi siswa SD. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.',
                        ]);
                    }
                    if ($isLevel2) {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Elementary Level 1.',
                        ]);
                    }
                    if ($courseName !== 'Elementary') {
                        throw ValidationException::withMessages([
                            'target_level_id' => "Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SMA, namun untuk siswa yang belum pernah mengikuti kursus tidak dapat langsung masuk ke kelas {$courseName}. Kelompok yang sesuai adalah Elementary Level 1.",
                        ]);
                    }
                } elseif ($edu === 'Mahasiswa/Umum') {
                    if ($courseName === 'Children') {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah Mahasiswa/Umum, sedangkan kelas Children diperuntukkan bagi siswa SD. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.',
                        ]);
                    }
                    if ($isLevel2) {
                        throw ValidationException::withMessages([
                            'target_level_id' => 'Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Elementary Level 1.',
                        ]);
                    }
                    if ($courseName !== 'Elementary') {
                        throw ValidationException::withMessages([
                            'target_level_id' => "Pilihan kelas tidak sesuai. Kelas {$courseName} mensyaratkan pengalaman kursus sebelumnya dan evaluasi tes penempatan Owner. Untuk calon siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.",
                        ]);
                    }
                }
            } else {
                // JALUR B: CALON SISWA PERNAH KURSUS
                // Validasi kesesuaian kategori audiens dari Informasi Kelas
                if ($edu === 'SD' && $courseName !== 'Children') {
                    throw ValidationException::withMessages([
                        'target_level_id' => "Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SD, sedangkan kelas {$courseName} diperuntukkan bagi siswa SMP/SMA/Mahasiswa/Umum. Siswa SD diarahkan ke kategori Children.",
                    ]);
                }
                if ($edu !== 'SD' && $courseName === 'Children') {
                    throw ValidationException::withMessages([
                        'target_level_id' => "Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah {$edu}, sedangkan kelas Children diperuntukkan bagi siswa SD.",
                    ]);
                }
            }
        }

        return DB::transaction(function () use ($validated, $request, $hasExp, $chosenLevel) {
            // 4. Generate username unik
            $baseUsername = Str::slug(explode(' ', trim($validated['name']))[0], '');
            if (empty($baseUsername)) {
                $baseUsername = 'siswa';
            }
            $username = strtolower($baseUsername);
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = strtolower($baseUsername) . $counter;
                $counter++;
            }

            // Password default untuk akun pendaftar
            $defaultPassword = 'password123';

            // 5. Buat Akun Pengguna (Siswa)
            $user = User::create([
                'name' => $validated['name'],
                'username' => $username,
                'email' => $username . '@student.iec.ac.id',
                'phone' => $validated['whatsapp'],
                'role' => 'siswa',
                'password' => Hash::make($defaultPassword),
                'plain_password' => $defaultPassword,
                'is_active' => true,
            ]);

            // 6. Generate Nomor Registrasi Unik
            $prefix = sprintf('REG-%s-', date('Ym'));
            $maxReg = CandidateStudent::where('registration_number', 'like', $prefix . '%')
                ->orderBy('registration_number', 'desc')
                ->value('registration_number');

            $nextSeq = 1;
            if ($maxReg && preg_match('/REG-\d{6}-(\d{4})/', $maxReg, $m)) {
                $nextSeq = (int)$m[1] + 1;
            } else {
                $nextSeq = CandidateStudent::whereYear('created_at', date('Y'))
                    ->whereMonth('created_at', date('m'))
                    ->count() + 1;
            }

            $regNumber = sprintf('REG-%s-%04d', date('Ym'), $nextSeq);
            while (CandidateStudent::where('registration_number', $regNumber)->exists()) {
                $nextSeq++;
                $regNumber = sprintf('REG-%s-%04d', date('Ym'), $nextSeq);
            }

            if (!$hasExp) {
                // JALUR A: CALON SISWA BELUM PERNAH KURSUS
                // Tentukan kelompok awal otomatis berdasarkan jenjang pendidikan (SRS FR-025 & FR-026):
                // - SD: Children Level 1
                // - SMP, SMA, dan Umum: Elementary Level 1
                if ($chosenLevel) {
                    $targetLevel = $chosenLevel;
                } else {
                    $targetLevelName = ($validated['education_level'] === 'SD') ? 'Children Level 1' : 'Elementary Level 1';
                    $targetLevel = Level::where('name', $targetLevelName)->first() ?? Level::first();
                }

                // Simpan Data Calon Siswa (status: menunggu, placement_test_status: tidak_perlu)
                $candidate = CandidateStudent::create([
                    'user_id' => $user->id,
                    'registration_number' => $regNumber,
                    'name' => $validated['name'],
                    'whatsapp' => $validated['whatsapp'],
                    'education_level' => $validated['education_level'],
                    'has_course_experience' => false,
                    'preferred_schedule_id' => $validated['preferred_schedule_id'],
                    'target_level_id' => $targetLevel->id,
                    'placement_test_status' => 'tidak_perlu',
                    'registered_at' => Carbon::now(),
                    'status' => 'menunggu',
                ]);

                // Masukkan calon siswa ke Waiting List dengan status Menunggu
                $currentQueue = WaitingList::where('level_id', $targetLevel->id)
                    ->where('schedule_slot_id', $validated['preferred_schedule_id'])
                    ->where('status', 'menunggu')
                    ->count() + 1;

                WaitingList::create([
                    'candidate_student_id' => $candidate->id,
                    'level_id' => $targetLevel->id,
                    'schedule_slot_id' => $validated['preferred_schedule_id'],
                    'queue_number' => $currentQueue,
                    'status' => 'menunggu',
                ]);

                // Buat Notifikasi Awal Siswa
                StudentNotification::create([
                    'user_id' => $user->id,
                    'category' => 'pendaftaran',
                    'title' => 'Pendaftaran Berhasil',
                    'message' => 'Data pendaftaran berhasil dicatat. Anda terdaftar pada waiting list untuk kelompok tujuan ' . $targetLevel->name . '.',
                    'is_read' => false,
                ]);

                $sessionLevel = $targetLevel->name;
            } else {
                // JALUR B: CALON SISWA PERNAH KURSUS
                // 1. Sistem TIDAK boleh menentukan hasil tes atau kelompok kelas secara otomatis
                // 2. Sistem memberikan status Menunggu Tes
                // 3. Calon siswa BELUM boleh dimasukkan ke Waiting List sebelum mengikuti tes
                // 4. Jenis kelas, level, dan jadwal akan ditentukan oleh Owner berdasarkan hasil tes
                $candidate = CandidateStudent::create([
                    'user_id' => $user->id,
                    'registration_number' => $regNumber,
                    'name' => $validated['name'],
                    'whatsapp' => $validated['whatsapp'],
                    'education_level' => $validated['education_level'],
                    'has_course_experience' => true,
                    'preferred_schedule_id' => null, // Ditentukan oleh Owner melalui tes penempatan
                    'target_level_id' => null, // Ditentukan oleh Owner melalui tes penempatan
                    'placement_test_status' => 'menunggu_tes',
                    'registered_at' => Carbon::now(),
                    'status' => 'menunggu_tes',
                ]);

                // Buat Notifikasi Awal Siswa
                StudentNotification::create([
                    'user_id' => $user->id,
                    'category' => 'pendaftaran',
                    'title' => 'Pendaftaran Berhasil - Menunggu Tes Penempatan',
                    'message' => 'Data pendaftaran berhasil dicatat. Karena Anda pernah mengikuti kursus bahasa Inggris sebelumnya, Anda berstatus "Menunggu Tes" untuk mengikuti tes penempatan yang dikoordinasikan oleh Owner sebelum penentuan kelompok dan waiting list.',
                    'is_read' => false,
                ]);

                $sessionLevel = 'Menunggu Tes Penempatan (Ditentukan Owner)';
            }

            // Langsung login siswa agar bisa memantau dashboard
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('siswa.dashboard')->with('registration_success', [
                'name' => $user->name,
                'username' => $user->username,
                'default_password' => $defaultPassword,
                'reg_number' => $regNumber,
                'level' => $sessionLevel,
            ]);
        });
    }
}

