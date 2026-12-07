<?php

namespace App\Http\Controllers;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\Course;
use App\Models\Level;
use App\Models\SawCalculation;
use App\Models\SawCriterion;
use App\Models\SawScore;
use App\Models\ScheduleSlot;
use App\Models\StudentNotification;
use App\Models\StudentPlacement;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    /**
     * Dashboard Admin
     */
    public function dashboard()
    {
        $totalCandidates = CandidateStudent::count();
        $totalWaiting = WaitingList::where('status', 'menunggu')->count();
        $totalGroups = ClassGroup::count();

        $waitingListTop = WaitingList::with(['candidateStudent', 'level', 'scheduleSlot'])
            ->where('status', 'menunggu')
            ->orderBy('id')
            ->take(5)
            ->get();

        $groups = ClassGroup::with(['level', 'scheduleSlot'])->take(5)->get();

        $studentAccounts = CandidateStudent::with(['user', 'targetLevel'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalCandidates',
            'totalWaiting',
            'totalGroups',
            'waitingListTop',
            'groups',
            'studentAccounts'
        ));
    }

    /**
     * Tempat Khusus Admin Cek Akun Siswa & Bantuan Lupa Username / Password
     */
    public function studentAccounts(Request $request)
    {
        $query = CandidateStudent::with(['user', 'targetLevel', 'preferredSchedule']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('whatsapp', 'like', "%{$search}%")
                  ->orWhere('registration_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('username', 'like', "%{$search}%");
                  });
            });
        }

        $students = $query->latest()->paginate(15)->withQueryString();
        $totalStudents = CandidateStudent::count();

        return view('admin.student-accounts.index', compact('students', 'totalStudents'));
    }

    /**
     * Halaman Data Calon Siswa
     */
    public function candidateStudents(Request $request)
    {
        $query = CandidateStudent::with([
            'user',
            'targetLevel.course',
            'preferredSchedule',
            'waitingList',
            'placement.classGroup',
            'sawScores',
            'assessedByOwner'
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('whatsapp', 'like', "%{$search}%")
                  ->orWhere('registration_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $candidates = $query->latest()->paginate(10)->withQueryString();
        $totalCandidates = CandidateStudent::count();
        $totalWaiting = WaitingList::where('status', 'menunggu')->count();
        $totalGroups = ClassGroup::count();

        return view('admin.candidate-students.index', compact(
            'candidates',
            'totalCandidates',
            'totalWaiting',
            'totalGroups'
        ));
    }

    /**
     * Halaman Waiting List
     */
    public function waitingLists(Request $request)
    {
        if ($request->has('export')) {
            return $this->exportWaitingList($request);
        }

        $classGroups = ClassGroup::with(['level.course', 'scheduleSlot'])
            ->where('is_active', true)
            ->where('code', 'not like', 'TEST-%')
            ->where('name', 'not like', '%Test%')
            ->where('name', 'not like', '%Validasi%')
            ->get();
        $levels = Level::where('is_active', true)->get();
        $scheduleSlots = ScheduleSlot::where('is_active', true)->get();

        $baseQuery = WaitingList::with([
            'candidateStudent.user',
            'candidateStudent.targetLevel.course',
            'candidateStudent.preferredSchedule',
            'candidateStudent.assessedByOwner',
            'level.course',
            'scheduleSlot'
        ])
        ->where('status', 'menunggu')
        ->whereDoesntHave('candidateStudent.placement')
        ->whereHas('candidateStudent', function ($q) {
            $q->where('status', '!=', 'ditempatkan');
        });

        if ($request->filled('level_id') && $request->level_id !== 'all') {
            $baseQuery->where('level_id', $request->level_id);
        }

        if ($request->filled('schedule_slot_id') && $request->schedule_slot_id !== 'all') {
            $baseQuery->where('schedule_slot_id', $request->schedule_slot_id);
        }

        // Ambil data untuk Tab 1: Siswa Baru (Belum Pernah Kursus / Jalur SAW)
        $waitingSawQuery = (clone $baseQuery)->whereHas('candidateStudent', function ($q) {
            $q->where('has_course_experience', false);
        });
        $waitingSaw = $waitingSawQuery->orderBy('queue_number')->get();

        // Ambil data untuk Tab 2: Pernah Kursus (Hasil Tes Owner)
        // Hanya menampilkan siswa yang sudah menyelesaikan tes dan keputusan Owner sudah tersimpan
        $waitingOwnerQuery = (clone $baseQuery)->whereHas('candidateStudent', function ($q) {
            $q->where('has_course_experience', true)
              ->where('placement_test_status', 'selesai');
        });
        $waitingOwner = $waitingOwnerQuery->orderBy('queue_number')->get();

        // Format data display kelompok
        foreach ($waitingSaw as $wl) {
            $cand = $wl->candidateStudent;
            if ($cand) {
                $matched = $classGroups->first(function($g) use ($cand) {
                    return $g->level_id === $cand->target_level_id && $g->schedule_slot_id === $cand->preferred_schedule_id;
                }) ?? $classGroups->firstWhere('level_id', $cand->target_level_id);

                $wl->target_group_display = $matched 
                    ? str_replace([' (', ')'], [' - ', ''], $matched->name) 
                    : (($wl->level?->name ?? 'Level') . ($wl->scheduleSlot ? ' - ' . $wl->scheduleSlot->label : ''));
                $wl->target_class_group_id = $matched?->id;
            }
        }

        foreach ($waitingOwner as $wl) {
            $cand = $wl->candidateStudent;
            if ($cand) {
                $matched = $classGroups->first(function($g) use ($cand) {
                    return $g->level_id === $cand->target_level_id && $g->schedule_slot_id === $cand->preferred_schedule_id;
                }) ?? $classGroups->firstWhere('level_id', $cand->target_level_id);

                $wl->target_group_display = $matched 
                    ? str_replace([' (', ')'], [' - ', ''], $matched->name) 
                    : (($wl->level?->name ?? 'Level') . ($wl->scheduleSlot ? ' - ' . $wl->scheduleSlot->label : ''));
                $wl->target_class_group_id = $matched?->id;
            }
        }

        $totalSaw = $waitingSaw->count();
        $totalOwnerWaiting = $waitingOwner->count();
        $totalOwner = CandidateStudent::where('has_course_experience', true)
            ->where('status', '!=', 'ditempatkan')
            ->whereDoesntHave('placement')
            ->count();
        $totalWaiting = $totalSaw + $totalOwnerWaiting;

        // Paginasi untuk kompatibilitas tampilan lama & pengujian
        $waitingLists = (clone $baseQuery)->orderBy('queue_number')->paginate(10)->withQueryString();

        return view('admin.waiting-lists.index', compact(
            'waitingLists',
            'waitingSaw',
            'waitingOwner',
            'totalSaw',
            'totalOwner',
            'totalOwnerWaiting',
            'totalWaiting',
            'levels',
            'scheduleSlots',
            'classGroups'
        ));
    }

    /**
     * Ekspor Daftar Calon Siswa Waiting List ke CSV
     */
    public function exportWaitingList(Request $request)
    {
        $query = WaitingList::with([
            'candidateStudent.user',
            'candidateStudent.targetLevel.course',
            'candidateStudent.preferredSchedule',
            'level.course',
            'scheduleSlot',
        ])
        ->where('status', 'menunggu')
        ->whereDoesntHave('candidateStudent.placement')
        ->whereHas('candidateStudent', function ($q) {
            $q->where('status', '!=', 'ditempatkan');
        });

        // Filter berdasarkan Kelompok / Level jika dipilih
        if ($request->filled('level_id') && $request->level_id !== 'all') {
            $query->where('level_id', $request->level_id);
        }

        // Filter berdasarkan Jadwal jika dipilih
        if ($request->filled('schedule_slot_id') && $request->schedule_slot_id !== 'all') {
            $query->where('schedule_slot_id', $request->schedule_slot_id);
        }

        $records = $query->orderBy('queue_number', 'asc')->orderBy('id', 'asc')->get();

        $filename = 'waiting-list-' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($records) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar kompatibel dibuka di Microsoft Excel
            fputs($handle, "\xEF\xBB\xBF");

            // Header Kolom sesuai SRS SYNVORA
            fputcsv($handle, [
                'Posisi Antrean',
                'Nomor Registrasi',
                'Nama Calon Siswa',
                'Nomor WhatsApp',
                'Jenis Kelas',
                'Level',
                'Kelompok Jadwal',
                'Tanggal Pendaftaran',
                'Status',
            ]);

            foreach ($records as $row) {
                $cand = $row->candidateStudent;
                $level = $row->level ?? $cand?->targetLevel;
                $courseName = $level?->course?->name ?? '—';
                $levelName = $level?->name ?? '—';
                $schedule = $row->scheduleSlot ?? $cand?->preferredSchedule;
                $scheduleLabel = $schedule?->label ?? '—';
                $regDate = $cand?->registered_at
                    ? $cand->registered_at->format('d/m/Y H:i')
                    : ($row->created_at ? $row->created_at->format('d/m/Y H:i') : '—');

                fputcsv($handle, [
                    $row->queue_number,
                    $cand?->registration_number ?? '—',
                    $cand?->name ?? '—',
                    $cand?->whatsapp ? (string)$cand->whatsapp : '—',
                    $courseName,
                    $levelName,
                    $scheduleLabel,
                    $regDate,
                    ucfirst($row->status ?? 'menunggu'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Halaman Data Kelas
     */
    public function classGroups(Request $request)
    {
        $query = ClassGroup::with(['level.course', 'scheduleSlot', 'placements.candidateStudent.user'])
            ->where('code', 'not like', 'TEST-%')
            ->where('name', 'not like', '%Test%')
            ->where('name', 'not like', '%Validasi%');

        if ($request->filled('course_id') && $request->course_id !== 'all') {
            $query->whereHas('level', function ($q) use ($request) {
                $q->where('course_id', $request->course_id);
            });
        }

        if ($request->filled('level_id') && $request->level_id !== 'all') {
            $query->where('level_id', $request->level_id);
        }

        $classGroups = $query->get();
        $courses = Course::with(['levels' => function ($q) {
            $q->where('is_active', true)->orderBy('level_number');
        }])->where('is_active', true)->get();
        $levels = Level::with('course')->where('is_active', true)->get();

        return view('admin.class-groups.index', compact(
            'classGroups',
            'courses',
            'levels'
        ));
    }

    /**
     * Halaman Proses SAW
     */
    public function saw(Request $request)
    {
        $allowedLevelNames = ['Children Level 1', 'Elementary Level 1'];

        // Sesuai Aturan SRS IEC: Dropdown SAW HANYA untuk kelompok Children Level 1 dan Elementary Level 1 (Sore & Malam) yang berstatus Dibuka
        $classGroups = ClassGroup::with(['level.course', 'scheduleSlot'])
            ->where('is_active', true)
            ->where('status', '!=', 'ditutup')
            ->whereHas('level', function ($q) use ($allowedLevelNames) {
                $q->whereIn('name', $allowedLevelNames);
            })
            ->where('code', 'not like', 'TEST-%')
            ->where('name', 'not like', '%Test%')
            ->where('name', 'not like', '%Validasi%')
            ->get()
            ->sortBy(function ($g) {
                // Urutan sesuai ketentuan:
                // 1. Children Level 1 (Sore)
                // 2. Children Level 1 (Malam)
                // 3. Elementary Level 1 (Sore)
                // 4. Elementary Level 1 (Malam)
                $levelOrder = ($g->level?->name === 'Elementary Level 1') ? 2 : 1;
                $shiftOrder = $g->is_malam ? 2 : 1;
                return $levelOrder * 10 + $shiftOrder;
            })
            ->values();

        $selectedGroupId = $request->get('class_group_id', $classGroups->first()?->id);
        $selectedGroup = ClassGroup::with(['level.course', 'scheduleSlot'])->find($selectedGroupId);

        if (!$selectedGroup) {
            $selectedGroup = $classGroups->first();
        }

        $criteria = SawCriterion::where('is_active', true)->get();

        // Ambil calon siswa menunggu pada kelompok ini:
        // ATURAN SRS: SAW HANYA digunakan untuk calon siswa baru yang belum pernah kursus (has_course_experience === false)
        // Calon siswa pernah kursus diproses melalui keputusan Owner dan tidak menggunakan SAW
        // Data Waiting List tidak boleh tercampur antarkelompok atau jadwal (Sore vs Malam)
        $waitingCandidates = collect();
        $latestCalculation = null;

        if ($selectedGroup) {
            $isSawAllowedForGroup = in_array($selectedGroup->level?->name, $allowedLevelNames);

            if ($isSawAllowedForGroup) {
                // Filter ketat jadwal Sore vs Malam agar data waiting list tidak tercampur
                $malamSlotIds = ScheduleSlot::where('time_start', '>=', '18.00')->pluck('id')->toArray();
                if (empty($malamSlotIds)) {
                    $malamSlotIds = [3, 6];
                }
                $soreSlotIds = ScheduleSlot::where('time_start', '<', '18.00')->pluck('id')->toArray();
                if (empty($soreSlotIds)) {
                    $soreSlotIds = [1, 2, 4, 5];
                }
                $targetSlotIds = $selectedGroup->is_malam ? $malamSlotIds : $soreSlotIds;

                $waitingCandidates = CandidateStudent::with([
                        'placement.classGroup',
                        'preferredSchedule',
                        'targetLevel.course',
                        'waitingList'
                    ])
                    ->where('target_level_id', $selectedGroup->level_id)
                    ->where('has_course_experience', false)
                    ->where('status', '!=', 'ditempatkan')
                    ->whereIn('status', ['menunggu', 'diproses_saw'])
                    ->whereDoesntHave('placement')
                    ->whereIn('preferred_schedule_id', $targetSlotIds)
                    ->whereHas('waitingList', function ($wq) use ($selectedGroup) {
                        $wq->where('level_id', $selectedGroup->level_id)
                           ->where('status', 'menunggu');
                    })
                    ->get();

                $latestCalculation = SawCalculation::with([
                    'scores' => function ($q) {
                        $q->orderBy('rank', 'asc');
                    },
                    'scores.candidateStudent.placement.classGroup',
                    'scores.candidateStudent.preferredSchedule',
                    'scores.candidateStudent.targetLevel.course',
                ])
                    ->where('class_group_id', $selectedGroup->id)
                    ->latest('id')
                    ->first();
            }
        }

        // Variabel candidates tetap disediakan untuk kompatibilitas
        $candidates = $waitingCandidates;
        $allClassGroups = $classGroups;

        return view('admin.saw.index', compact(
            'classGroups',
            'selectedGroup',
            'criteria',
            'candidates',
            'waitingCandidates',
            'latestCalculation',
            'allClassGroups'
        ));
    }

    /**
     * Eksekusi Hitung SAW (Simple Additive Weighting)
     */
    public function calculateSaw(Request $request)
    {
        $request->validate([
            'class_group_id' => 'required|exists:class_groups,id',
        ]);

        $group = ClassGroup::with(['level', 'scheduleSlot'])->findOrFail($request->class_group_id);

        // 1. Validasi Aturan SRS: SAW HANYA diperbolehkan untuk kelompok Children Level 1 dan Elementary Level 1
        $allowedLevelNames = ['Children Level 1', 'Elementary Level 1'];
        if (!in_array($group->level?->name, $allowedLevelNames)) {
            return back()->withErrors(['error' => 'Perhitungan SAW hanya diperbolehkan untuk kelompok Children Level 1 dan Elementary Level 1 (Jalur Siswa Baru). Kelompok kelas lain tidak menggunakan metode SAW.']);
        }
        
        // 2. Periksa kapasitas kelompok: SAW hanya boleh dijalankan jika kelompok memiliki slot tersedia
        if ($group->remaining_slots <= 0) {
            return back()->withErrors(['error' => 'Kapasitas kelompok sudah penuh. Perhitungan SAW hanya boleh dijalankan jika kelompok memiliki slot tersedia.']);
        }

        // 3. Ambil seluruh calon siswa yang menunggu pada kelompok tujuan ini (SRS FR-023 & FR-025):
        // HANYA Jalur Siswa Baru (belum pernah kursus) yang terdaftar di Waiting List kelompok dan jadwal tersebut (Sore/Malam tidak boleh tercampur)
        $malamSlotIds = ScheduleSlot::where('time_start', '>=', '18.00')->pluck('id')->toArray();
        if (empty($malamSlotIds)) {
            $malamSlotIds = [3, 6];
        }
        $soreSlotIds = ScheduleSlot::where('time_start', '<', '18.00')->pluck('id')->toArray();
        if (empty($soreSlotIds)) {
            $soreSlotIds = [1, 2, 4, 5];
        }
        $targetSlotIds = $group->is_malam ? $malamSlotIds : $soreSlotIds;

        $candidates = CandidateStudent::where('target_level_id', $group->level_id)
            ->where('has_course_experience', false)
            ->where('status', '!=', 'ditempatkan')
            ->whereIn('status', ['menunggu', 'diproses_saw'])
            ->whereDoesntHave('placement')
            ->whereIn('preferred_schedule_id', $targetSlotIds)
            ->whereHas('waitingList', function ($wq) use ($group) {
                $wq->where('level_id', $group->level_id)
                   ->where('status', 'menunggu');
            })
            ->get();

        if ($candidates->isEmpty()) {
            return back()->withErrors(['error' => 'Belum ada calon siswa yang menunggu pada kelompok ini.']);
        }

        // 3. Terapkan ketiga kriteria dan bobot yang sudah ditetapkan dalam SRS:
        // C1 Lama Menunggu = 0,40 | C2 Kecocokan Jadwal = 0,35 | C3 Kesediaan Mengikuti Kelas Berjalan = 0,25
        $criteria = SawCriterion::where('is_active', true)->get()->keyBy('code');
        $w1 = (float) ($criteria['C1']->weight ?? 0.40);
        $w2 = (float) ($criteria['C2']->weight ?? 0.35);
        $w3 = (float) ($criteria['C3']->weight ?? 0.25);

        // 4. Matriks Nilai Mentah (X) & Validasi Kelengkapan Data Kriteria
        $rawMatrix = [];
        $validCandidates = [];
        $maxC1 = 0;
        $maxC2 = 0;
        $maxC3 = 0;

        foreach ($candidates as $cand) {
            if ($cand->registered_at === null && $cand->created_at === null) {
                continue;
            }

            // C1: Lama Menunggu (hari) - minimal 1 hari
            $c1 = max(1, $cand->waiting_days);

            // C2: Kecocokan Jadwal
            // 100 jika cocok penuh dengan jadwal grup, 60 jika tidak cocok
            $c2 = ($cand->preferred_schedule_id === $group->schedule_slot_id) ? 100 : 60;

            // C3: Kesediaan Kelas Berjalan
            // 100 jika siap langsung mengikuti kelompok kelas
            $c3 = 100;

            $rawMatrix[$cand->id] = [
                'c1' => $c1,
                'c2' => $c2,
                'c3' => $c3,
            ];
            $validCandidates[$cand->id] = $cand;

            if ($c1 > $maxC1) $maxC1 = $c1;
            if ($c2 > $maxC2) $maxC2 = $c2;
            if ($c3 > $maxC3) $maxC3 = $c3;
        }

        if (empty($rawMatrix)) {
            return back()->withErrors(['error' => 'Data kriteria calon siswa belum lengkap untuk diproses pada kelompok ini.']);
        }

        // 5. Normalisasi Matriks (R) & Preferensi (V)
        $results = [];
        foreach ($validCandidates as $candId => $cand) {
            $raw = $rawMatrix[$candId];

            $r1 = $maxC1 > 0 ? ($raw['c1'] / $maxC1) : 0;
            $r2 = $maxC2 > 0 ? ($raw['c2'] / $maxC2) : 0;
            $r3 = $maxC3 > 0 ? ($raw['c3'] / $maxC3) : 0;

            // Nilai V = (w1 * r1) + (w2 * r2) + (w3 * r3)
            $v = ($w1 * $r1) + ($w2 * $r2) + ($w3 * $r3);

            $results[] = [
                'candidate_student_id' => $candId,
                'c1_raw' => $raw['c1'],
                'c2_raw' => $raw['c2'],
                'c3_raw' => $raw['c3'],
                'c1_normalized' => round($r1, 4),
                'c2_normalized' => round($r2, 4),
                'c3_normalized' => round($r3, 4),
                'final_score' => round($v, 4),
            ];
        }

        // 6. Urutkan berdasarkan Final Score (V) Descending
        usort($results, function ($a, $b) {
            return $b['final_score'] <=> $a['final_score'];
        });

        // 7. Simpan Hasil Perhitungan SAW Berdasarkan Kelompok yang Diproses
        DB::transaction(function () use ($group, $results) {
            $calcCode = sprintf('SAW-%s-%04d', date('Ym'), (SawCalculation::max('id') ?? 0) + 1);

            $calculation = SawCalculation::create([
                'batch_code' => $calcCode,
                'class_group_id' => $group->id,
                'processed_by' => Auth::id() ?? 1,
                'total_candidates' => count($results),
                'status' => 'selesai',
                'notes' => 'Perhitungan SAW untuk kelompok ' . $group->name,
            ]);

            $rank = 1;
            foreach ($results as $res) {
                SawScore::create([
                    'saw_calculation_id' => $calculation->id,
                    'candidate_student_id' => $res['candidate_student_id'],
                    'c1_raw' => $res['c1_raw'],
                    'c2_raw' => $res['c2_raw'],
                    'c3_raw' => $res['c3_raw'],
                    'c1_normalized' => $res['c1_normalized'],
                    'c2_normalized' => $res['c2_normalized'],
                    'c3_normalized' => $res['c3_normalized'],
                    'final_score' => $res['final_score'],
                    'rank' => $rank,
                ]);

                // Update status calon siswa menjadi diproses_saw
                CandidateStudent::where('id', $res['candidate_student_id'])->update([
                    'status' => 'diproses_saw'
                ]);

                $rank++;
            }
        });

        $isRecalculate = $request->get('action_type') === 'recalculate';
        $calcTime = Carbon::now('Asia/Makassar')->format('H:i') . ' WITA';
        $successMsg = $isRecalculate
            ? 'Perhitungan ulang SAW berhasil diproses untuk kelompok ' . $group->name . ' pada pukul ' . $calcTime . '! Data waiting list terbaru telah dihitung ulang.'
            : 'Perhitungan SAW berhasil diproses untuk kelompok ' . $group->name . ' pada pukul ' . $calcTime . '! Hasil ranking prioritas telah diperbarui.';

        return redirect()->route('admin.saw.index', ['class_group_id' => $group->id])
            ->with('success', $successMsg);
    }

    /**
     * Halaman Penempatan Siswa
     */
    public function placements(Request $request)
    {
        $selectedGroupId = $request->get('class_group_id');
        $classGroupsQuery = ClassGroup::with(['level.course', 'scheduleSlot'])
            ->where('is_active', true)
            ->where(function ($q) use ($selectedGroupId) {
                $q->where(function ($sq) {
                    $sq->where('code', 'not like', 'TEST-%')
                       ->where('name', 'not like', '%Test%')
                       ->where('name', 'not like', '%Validasi%');
                });
                if ($selectedGroupId) {
                    $q->orWhere('id', $selectedGroupId);
                }
            })
            ->orderBy('id');

        $classGroups = $classGroupsQuery->get();
        if (!$selectedGroupId) {
            $selectedGroupId = $classGroups->first()?->id;
        }
        $selectedGroup = ClassGroup::with(['level.course', 'scheduleSlot'])->find($selectedGroupId);

        $candidates = collect();
        $waitingCandidates = collect();
        $waitingSawCandidates = collect();
        $waitingOwnerCandidates = collect();
        $placedCandidates = collect();
        $latestCalculation = null;

        // 4 Ringkasan Statistik Database Aktual
        $countTotalMenunggu = CandidateStudent::where('status', '!=', 'ditempatkan')->whereDoesntHave('placement')->count();
        $countJalurSiswaBaru = CandidateStudent::where('has_course_experience', false)->where('status', '!=', 'ditempatkan')->whereDoesntHave('placement')->count();
        $countJalurHasilTes = CandidateStudent::where('has_course_experience', true)->where('placement_test_status', 'selesai')->where('status', '!=', 'ditempatkan')->whereDoesntHave('placement')->count();
        $countSudahDitempatkan = CandidateStudent::where(function ($q) {
            $q->where('status', 'ditempatkan')->orWhereHas('placement');
        })->count();

        if ($selectedGroup) {
            // Set default start_date jika belum ada agar status terdefinisi
            if (!$selectedGroup->start_date) {
                $selectedGroup->update([
                    'start_date' => Carbon::now()->subDays(10)->toDateString(),
                ]);
                $selectedGroup->refresh();
            }

            $latestCalculation = SawCalculation::with(['scores.candidateStudent'])
                ->where('class_group_id', $selectedGroup->id)
                ->latest('id')
                ->first();

            // Calon siswa pada kelompok tujuan
            $allCandidates = CandidateStudent::with(['placement.classGroup', 'waitingList', 'user', 'assessedByOwner'])
                ->where('target_level_id', $selectedGroup->level_id)
                ->get();

            // Siswa yang sudah ditempatkan pada kelompok ini (1-to-1 konsisten dengan enrolled_count)
            $placedCandidates = CandidateStudent::whereHas('placement', function ($q) use ($selectedGroup) {
                $q->where('class_group_id', $selectedGroup->id);
            })->with([
                'placement.classGroup',
                'placement.sawScore.calculation',
                'waitingList',
                'user',
                'assessedByOwner',
                'sawScores.calculation',
            ])->get();

            // Calon siswa yang menunggu penempatan pada kelompok ini
            $scoresByCandidate = $latestCalculation ? $latestCalculation->scores->keyBy('candidate_student_id') : collect();

            $waitingQuery = CandidateStudent::where('target_level_id', $selectedGroup->level_id)
                ->whereDoesntHave('placement')
                ->where('status', '!=', 'ditempatkan')
                ->whereIn('status', ['menunggu', 'diproses_saw'])
                ->with(['targetLevel.course', 'preferredSchedule', 'waitingList', 'user', 'assessedByOwner', 'sawScores.calculation']);

            if ($request->filled('search')) {
                $search = strtolower($request->search);
                $waitingQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('registration_number', 'like', "%{$search}%")
                      ->orWhere('whatsapp', 'like', "%{$search}%");
                });
            }

            $allWaitingInGroup = $waitingQuery->get();

            // Format data ranking & skor SAW untuk setiap calon siswa
            foreach ($allWaitingInGroup as $cand) {
                $score = $scoresByCandidate->get($cand->id);
                $cand->saw_score = $score ? $score->final_score : null;
                $cand->saw_rank = $score ? $score->rank : null;

                $matched = $classGroups->first(function($g) use ($cand) {
                    return $g->level_id === $cand->target_level_id && $g->schedule_slot_id === $cand->preferred_schedule_id;
                }) ?? $classGroups->firstWhere('level_id', $cand->target_level_id);

                $cand->target_group_display = $matched 
                    ? str_replace([' (', ')'], [' - ', ''], $matched->name) 
                    : (($cand->targetLevel?->name ?? 'Level') . ($cand->preferredSchedule ? ' - ' . $cand->preferredSchedule->label : ''));
                $cand->target_class_group_id = $matched?->id;
            }

            // Pisahkan menjadi Jalur Siswa Baru (SAW) dan Jalur Hasil Tes Penempatan (Keputusan Owner)
            // Filter ketat sesuai kelompok dan shift jadwal (Sore vs Malam) agar penempatan tidak tertolak jadwal
            $waitingSawCandidates = $allWaitingInGroup->where('has_course_experience', false)
                ->filter(function ($c) use ($selectedGroup) {
                    return $c->is_malam === $selectedGroup->is_malam;
                })
                ->sortBy(function ($c) {
                    return $c->saw_rank !== null ? $c->saw_rank : 9999;
                })
                ->values();

            $waitingOwnerCandidates = $allWaitingInGroup->where('has_course_experience', true)
                ->where('placement_test_status', 'selesai')
                ->filter(function ($c) use ($selectedGroup) {
                    return $c->is_malam === $selectedGroup->is_malam;
                })
                ->sortByDesc(function ($c) {
                    return $c->confirmed_at ?? $c->placement_test_date ?? $c->id;
                })
                ->values();

            // Set urutan ranking jalur untuk tampilan tabel
            $rSaw = 1;
            foreach ($waitingSawCandidates as $c) {
                $c->path_rank = $c->saw_rank ?? $rSaw;
                $rSaw++;
            }
            $rOwner = 1;
            foreach ($waitingOwnerCandidates as $c) {
                $c->path_rank = $c->saw_rank ?? $rOwner;
                $rOwner++;
            }

            $waitingCandidates = $allWaitingInGroup;
            $candidates = $allCandidates;
        }

        return view('admin.placements.index', compact(
            'classGroups',
            'selectedGroup',
            'candidates',
            'waitingCandidates',
            'waitingSawCandidates',
            'waitingOwnerCandidates',
            'placedCandidates',
            'latestCalculation',
            'countTotalMenunggu',
            'countJalurSiswaBaru',
            'countJalurHasilTes',
            'countSudahDitempatkan'
        ));
    }

    /**
     * Simpan Penempatan Siswa ke Kelas
     */
    public function storePlacement(Request $request)
    {
        $request->validate([
            'candidate_student_id' => 'required|exists:candidate_students,id',
            'class_group_id' => 'required|exists:class_groups,id',
        ]);

        $group = ClassGroup::with(['level', 'scheduleSlot'])->findOrFail($request->class_group_id);
        $candidate = CandidateStudent::with(['user', 'placement.classGroup', 'targetLevel'])->findOrFail($request->candidate_student_id);

        // 1. Validasi Status Kelas (Aturan Kelas Berjalan >= 2 bulan Ditutup)
        if (!$group->is_open) {
            return back()->withErrors(['error' => 'Penempatan gagal: ' . ($group->closed_reason ?? 'Kelompok kelas berstatus Ditutup.')]);
        }

        // 2. Validasi Kapasitas Maksimal (Maksimal 13 siswa)
        if ($group->remaining_slots <= 0) {
            return back()->withErrors(['error' => 'Penempatan gagal: Kapasitas kelompok kelas ' . $group->name . ' sudah penuh (maksimal 13 siswa).']);
        }

        // 3. Validasi Duplikasi: Satu calon siswa tidak boleh ditempatkan dua kali
        if ($candidate->placement || $candidate->status === 'ditempatkan') {
            $currentClass = $candidate->placement?->classGroup?->name ?? 'kelas lain';
            return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} sudah pernah ditempatkan pada {$currentClass}. Satu siswa tidak dapat ditempatkan dua kali."]);
        }

        // 4. Validasi Kesesuaian Kelompok Kelas Berdasarkan Riwayat Kursus & Jenjang (SRS FR-023 & FR-025)
        if (!$candidate->has_course_experience) {
            $expectedLevelName = ($candidate->education_level === 'SD') ? 'Children Level 1' : 'Elementary Level 1';
            if ($group->level?->name !== $expectedLevelName) {
                return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} ({$candidate->education_level}) yang belum pernah kursus harus ditempatkan di kelompok level {$expectedLevelName}, bukan {$group->level?->name}."]);
            }
        } else {
            // Calon siswa pernah kursus wajib melalui tes penempatan Owner dan ditempatkan sesuai keputusan Owner
            if ($candidate->placement_test_status !== 'selesai' || !$candidate->target_level_id) {
                return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} memiliki riwayat pernah kursus dan belum dinilai melalui tes penempatan oleh Owner. Owner wajib menilai dan menentukan kelompok tujuan terlebih dahulu."]);
            }
            if ($group->level_id !== $candidate->target_level_id) {
                return back()->withErrors(['error' => "Penempatan gagal: Kelompok kelas tidak sesuai dengan hasil keputusan tes penempatan Owner ({$candidate->targetLevel?->name})."]);
            }
        }

        // Validasi kesesuaian target level umum
        if ($candidate->target_level_id && $group->level_id !== $candidate->target_level_id) {
            return back()->withErrors(['error' => 'Penempatan gagal: Kelompok kelas tidak sesuai dengan level target calon siswa.']);
        }

        // Validasi kesesuaian jadwal pilihan (Shift Sore / Malam harus sesuai)
        if ($candidate->preferred_schedule_id && $group->schedule_slot_id) {
            if ($candidate->is_malam !== $group->is_malam) {
                return back()->withErrors(['error' => 'Penempatan gagal: Kelompok kelas tidak sesuai dengan jadwal pilihan calon siswa.']);
            }
        }

        // 5. Validasi Waiting List
        $waitingList = WaitingList::where('candidate_student_id', $candidate->id)
            ->where('level_id', $group->level_id)
            ->first();

        if (!$waitingList) {
            return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} tidak terdaftar pada antrean Waiting List kelompok level ini."]);
        }

        if ($waitingList->status !== 'menunggu') {
            return back()->withErrors(['error' => "Penempatan gagal: Status Waiting List calon siswa ini adalah '{$waitingList->status}', hanya calon siswa berstatus 'menunggu' yang dapat ditempatkan."]);
        }

        $sawScore = null;

        if ($candidate->has_course_experience) {
            // ========================================================
            // JALUR B: HASIL TES PENEMPATAN (KEPUTUSAN OWNER)
            // ========================================================
            // 1. Calon siswa pernah kursus wajib melalui tes penempatan Owner
            if ($candidate->placement_test_status !== 'selesai' || !$candidate->target_level_id) {
                return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} memiliki riwayat pernah kursus dan belum dinilai melalui tes penempatan oleh Owner. Owner wajib menilai dan menentukan kelompok tujuan terlebih dahulu."]);
            }
            if ($group->level_id !== $candidate->target_level_id) {
                return back()->withErrors(['error' => "Penempatan gagal: Kelompok kelas tidak sesuai dengan hasil keputusan tes penempatan Owner ({$candidate->targetLevel?->name})."]);
            }
            if ($candidate->preferred_schedule_id && $group->schedule_slot_id && $candidate->is_malam !== $group->is_malam) {
                return back()->withErrors(['error' => 'Penempatan gagal: Kelompok kelas tidak sesuai dengan jadwal yang telah ditetapkan oleh Owner.']);
            }

            // 2. Validasi Konfirmasi Keikutsertaan Siswa
            // Admin tidak boleh menempatkan siswa sebelum persyaratan konfirmasi terpenuhi.
            if ($candidate->confirmation_status !== 'bersedia') {
                return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} belum melakukan konfirmasi keikutsertaan. Persyaratan konfirmasi siswa harus terpenuhi sebelum penempatan ke kelas."]);
            }

            // 3. Jalur siswa yang pernah kursus tidak menggunakan SAW dan tidak menggunakan FIFO.
            // Hubungkan saw_score_id jika kebetulan tersedia dari perhitungan sebelumnya, atau sediakan default record agar relasi tidak null
            $sawScore = SawScore::where('candidate_student_id', $candidate->id)->latest('id')->first();
            if (!$sawScore) {
                $calc = SawCalculation::where('class_group_id', $group->id)->latest('id')->first();
                if (!$calc) {
                    $calc = SawCalculation::firstOrCreate(
                        ['class_group_id' => $group->id],
                        [
                            'batch_code' => 'SAW-' . date('Ym') . '-' . sprintf('%03d', $group->id),
                            'processed_by' => Auth::id() ?? 1,
                            'total_candidates' => 1,
                            'status' => 'selesai',
                            'notes' => 'Kalkulasi referensi penempatan jalur tes owner',
                        ]
                    );
                }
                $sawScore = SawScore::firstOrCreate(
                    [
                        'saw_calculation_id' => $calc->id,
                        'candidate_student_id' => $candidate->id,
                    ],
                    [
                        'c1_raw' => max(1, $candidate->waiting_days),
                        'c2_raw' => 100,
                        'c3_raw' => 100,
                        'c1_normalized' => 1,
                        'c2_normalized' => 1,
                        'c3_normalized' => 1,
                        'final_score' => 1.0,
                        'rank' => 1,
                    ]
                );
            }
        } else {
            // ========================================================
            // JALUR A: SISWA BARU (METODE SAW)
            // ========================================================
            $expectedLevelName = ($candidate->education_level === 'SD') ? 'Children Level 1' : 'Elementary Level 1';
            if ($group->level?->name !== $expectedLevelName) {
                return back()->withErrors(['error' => "Penempatan gagal: Calon siswa {$candidate->name} ({$candidate->education_level}) yang belum pernah kursus harus ditempatkan di kelompok level {$expectedLevelName}, bukan {$group->level?->name}."]);
            }
            if ($candidate->target_level_id && $group->level_id !== $candidate->target_level_id) {
                return back()->withErrors(['error' => 'Penempatan gagal: Kelompok kelas tidak sesuai dengan level target calon siswa.']);
            }
            if ($candidate->preferred_schedule_id && $group->schedule_slot_id && $candidate->is_malam !== $group->is_malam) {
                return back()->withErrors(['error' => 'Penempatan gagal: Kelompok kelas tidak sesuai dengan jadwal pilihan calon siswa.']);
            }

            // Validasi Perhitungan SAW untuk Jalur Siswa Baru
            $latestCalculation = SawCalculation::with(['scores.candidateStudent'])
                ->where('class_group_id', $group->id)
                ->latest('id')
                ->first();

            if (!$latestCalculation) {
                return back()->withErrors(['error' => 'Penempatan gagal: Kelompok kelas ' . $group->name . ' belum memiliki hasil perhitungan SAW. Silakan lakukan proses perhitungan SAW terlebih dahulu sebelum menempatkan siswa.']);
            }

            $sawScore = SawScore::where('candidate_student_id', $candidate->id)
                ->where('saw_calculation_id', $latestCalculation->id)
                ->first();

            if (!$sawScore) {
                return back()->withErrors(['error' => 'Penempatan gagal: Calon siswa ' . $candidate->name . ' belum memiliki hasil perhitungan SAW yang valid pada kelompok ' . $group->name . '. Silakan lakukan proses perhitungan SAW terlebih dahulu.']);
            }

            // Validasi Ranking SAW: Siswa ranking lebih rendah tidak boleh mendahului ranking lebih tinggi dalam jalur dan jadwal yang sama
            $unplacedInSamePath = CandidateStudent::where('target_level_id', $group->level_id)
                ->where('has_course_experience', false)
                ->whereDoesntHave('placement')
                ->where('status', '!=', 'ditempatkan')
                ->when($candidate->preferred_schedule_id, function ($q) use ($candidate) {
                    $q->where('preferred_schedule_id', $candidate->preferred_schedule_id);
                })
                ->whereHas('waitingList', function ($wq) use ($group) {
                    $wq->where('status', 'menunggu')->where('level_id', $group->level_id);
                })
                ->whereHas('sawScores', function ($sq) use ($latestCalculation) {
                    $sq->where('saw_calculation_id', $latestCalculation->id);
                })
                ->with(['sawScores' => function ($sq) use ($latestCalculation) {
                    $sq->where('saw_calculation_id', $latestCalculation->id);
                }])
                ->get()
                ->sortBy(function ($c) {
                    return $c->sawScores->first()?->rank ?? 9999;
                })
                ->values();

            if ($unplacedInSamePath->isNotEmpty() && $unplacedInSamePath->first()->id !== $candidate->id) {
                $topCandidate = $unplacedInSamePath->first();
                $topScore = $topCandidate->sawScores->first();
                $topRankStr = $topScore ? " (Rank #{$topScore->rank})" : "";
                return back()->withErrors(['error' => "Penempatan gagal: Penempatan harus mengikuti urutan ranking SAW tertinggi. Calon siswa {$topCandidate->name}{$topRankStr} harus ditempatkan terlebih dahulu sebelum calon siswa dengan urutan di bawahnya."]);
            }
        }

        // 8. Eksekusi Penempatan Berhasil
        DB::transaction(function () use ($candidate, $group, $sawScore) {
            $notes = $candidate->has_course_experience
                ? 'Jalur Hasil Tes Penempatan (Keputusan Owner) — Konfirmasi Siswa Terpenuhi'
                : 'Jalur Siswa Baru (SAW) — Terverifikasi SAW';

            // 1. Simpan atau perbarui data penempatan dengan konfirmasi admin (Diterima di Kelas)
            StudentPlacement::updateOrCreate(
                ['candidate_student_id' => $candidate->id],
                [
                    'class_group_id' => $group->id,
                    'saw_score_id' => $sawScore?->id,
                    'placed_by' => Auth::id(),
                    'placement_date' => Carbon::now(),
                    'confirmation_status' => 'bersedia',
                    'confirmed_at' => $candidate->confirmed_at ?? Carbon::now(),
                    'notes' => $notes,
                ]
            );

            // 2. Update status calon siswa
            $candidate->update(['status' => 'ditempatkan']);

            // 3. Update status waiting list
            WaitingList::where('candidate_student_id', $candidate->id)->update([
                'status' => 'ditempatkan'
            ]);

            // 4. Kirim notifikasi penempatan ke siswa
            if ($candidate->user_id) {
                StudentNotification::create([
                    'user_id' => $candidate->user_id,
                    'category' => 'penempatan',
                    'title' => 'Diterima di Kelas',
                    'message' => 'Selamat! Anda telah resmi ditempatkan pada kelompok ' . $group->name . '. Jadwal pembelajaran akan segera diumumkan.',
                    'is_read' => false,
                ]);
            }
        });

        $pathLabel = $candidate->has_course_experience ? 'Jalur Hasil Tes Penempatan (Keputusan Owner)' : 'Jalur Siswa Baru (SAW)';
        return redirect()->route('admin.placements.index', ['class_group_id' => $group->id])
            ->with('success', "Calon siswa {$candidate->name} ({$pathLabel}) berhasil ditempatkan ke dalam kelompok {$group->name}!");
    }

    /**
     * Update Tanggal Mulai Kelas (Admin menetapkan tanggal mulai saat kelas dibuka)
     */
    public function updateClassGroupStartDate(Request $request, ClassGroup $classGroup)
    {
        $request->validate([
            'start_date' => 'required|date',
        ]);

        $classGroup->update([
            'start_date' => $request->start_date,
        ]);

        $statusText = $classGroup->is_open ? 'Dibuka' : 'Ditutup (telah berjalan 2 bulan)';
        return back()->with('success', "Tanggal mulai kelas {$classGroup->name} berhasil diperbarui (" . Carbon::parse($request->start_date)->format('d/m/Y') . "). Status kelas saat ini: {$statusText}.");
    }

    /**
     * Berikan Kembali USN & Reset Password Siswa (Bila Siswa Lupa)
     */
    public function resetStudentPassword(Request $request, $id)
    {
        $candidate = CandidateStudent::with('user')->findOrFail($id);

        if (!$candidate->user) {
            return back()->withErrors(['error' => 'Data akun pengguna untuk calon siswa ini tidak ditemukan.']);
        }

        $request->validate([
            'new_password' => ['nullable', 'string', 'min:6'],
        ], [
            'new_password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $newPassword = $request->filled('new_password') ? $request->new_password : 'password123';

        $candidate->user->update([
            'password' => Hash::make($newPassword),
            'plain_password' => $newPassword,
        ]);

        return back()->with('success', 'Username dan Password untuk ' . $candidate->name . ' berhasil diperbarui! Username: ' . $candidate->user->username . ' | Password: ' . $newPassword);
    }
}

