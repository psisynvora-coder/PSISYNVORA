<?php

namespace App\Http\Controllers;

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\ClassOpeningEvaluation;
use App\Models\ClassOpeningRule;
use App\Models\Level;
use App\Models\ScheduleSlot;
use App\Models\StudentNotification;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    /**
     * Dashboard Owner
     */
    public function dashboard()
    {
        $totalCandidates = CandidateStudent::count();
        $totalWaiting = WaitingList::where('status', 'menunggu')->count();
        $totalGroups = ClassGroup::count();
        $totalWaitingTest = CandidateStudent::where('has_course_experience', true)
            ->where('placement_test_status', 'menunggu_tes')
            ->count();
        $rules = ClassOpeningRule::where('is_active', true)->first() ?? new ClassOpeningRule([
            'min_students' => 5,
            'max_students' => 13,
            'require_previous_period_completed' => true,
            'require_previous_exam_completed' => true,
        ]);

        // Ringkasan Waiting List per Level
        $levelsSummary = Level::with(['course'])->get()->map(function ($lvl) {
            $waitingCount = WaitingList::where('level_id', $lvl->id)
                ->where('status', 'menunggu')
                ->count();
            return [
                'id' => $lvl->id,
                'name' => $lvl->name,
                'course' => $lvl->course?->name,
                'waiting_count' => $waitingCount,
                'percentage' => min(100, round(($waitingCount / 13) * 100)),
                'is_quota_eligible' => ($waitingCount >= 5 && $waitingCount <= 13),
            ];
        });

        // Hasil Evaluasi Pembukaan Kelas (terbaru)
        $evaluations = ClassOpeningEvaluation::with(['classGroup.level', 'classGroup.scheduleSlot'])
            ->latest('evaluated_at')
            ->take(5)
            ->get();

        return view('owner.dashboard', compact(
            'totalCandidates',
            'totalWaiting',
            'totalGroups',
            'totalWaitingTest',
            'rules',
            'levelsSummary',
            'evaluations'
        ));
    }

    /**
     * Halaman Tes Penempatan Calon Siswa (Kewenangan Khusus Owner - SRS FR-025 & FR-026)
     */
    public function placementTests(Request $request)
    {
        $courses = \App\Models\Course::with('levels')->get();
        $levels = Level::where('is_active', true)->orderBy('id')->get();
        $scheduleSlots = ScheduleSlot::where('is_active', true)->get();
        $classGroups = ClassGroup::with(['level.course', 'scheduleSlot'])->where('is_active', true)->get();

        $query = CandidateStudent::with(['user', 'preferredSchedule', 'targetLevel.course', 'assessedByOwner', 'placement.classGroup'])
            ->where('has_course_experience', true);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('registration_number', 'like', "%{$search}%")
                  ->orWhere('whatsapp', 'like', "%{$search}%");
            });
        }

        $allCandidates = $query->latest('registered_at')->get();

        // Format nama kelompok tujuan jika ada
        foreach ($allCandidates as $cand) {
            $matched = $classGroups->first(function($g) use ($cand) {
                return $g->level_id === $cand->target_level_id && $g->schedule_slot_id === $cand->preferred_schedule_id;
            }) ?? $classGroups->firstWhere('level_id', $cand->target_level_id);

            $cand->target_group_display = $matched 
                ? str_replace([' (', ')'], [' - ', ''], $matched->name) 
                : (($cand->targetLevel?->name ?? 'Level') . ($cand->preferredSchedule ? ' - ' . $cand->preferredSchedule->label : ''));
            $cand->target_class_group_id = $matched?->id;
        }

        // 1. Kategori Menunggu Tes (belum dinilai)
        $waitingTestCandidates = $allCandidates->where('placement_test_status', 'menunggu_tes')->values();

        // 2. Kategori Tes Selesai (sudah dinilai & masuk waiting list, belum ditempatkan)
        $finishedTestCandidates = $allCandidates->where('placement_test_status', 'selesai')
            ->filter(function ($c) {
                return $c->status !== 'ditempatkan' && !$c->placement;
            })->values();

        // 3. Kategori Keputusan Tersimpan (seluruh riwayat keputusan Owner yang tersimpan)
        $savedDecisionCandidates = $allCandidates->where('placement_test_status', 'selesai')->values();

        $totalWaitingTest = $waitingTestCandidates->count();
        $totalFinishedTest = $finishedTestCandidates->count();
        $totalSavedDecisions = $savedDecisionCandidates->count();

        // Candidates untuk backward compatibility
        $candidates = $allCandidates;

        return view('owner.placement-tests', compact(
            'candidates',
            'waitingTestCandidates',
            'finishedTestCandidates',
            'savedDecisionCandidates',
            'totalWaitingTest',
            'totalFinishedTest',
            'totalSavedDecisions',
            'courses',
            'levels',
            'scheduleSlots',
            'classGroups'
        ));
    }

    /**
     * Tentukan Jadwal Tes Penempatan oleh Owner
     */
    public function schedulePlacementTest(Request $request, CandidateStudent $candidateStudent)
    {
        if (!$candidateStudent->has_course_experience) {
            return back()->with('error', 'Calon siswa ini tidak memerlukan tes penempatan karena belum pernah kursus.');
        }

        $validated = $request->validate([
            'placement_test_date' => ['required', 'date'],
            'placement_test_info' => ['nullable', 'string', 'max:500'],
        ], [
            'placement_test_date.required' => 'Tanggal dan waktu tes penempatan wajib diisi.',
            'placement_test_date.date' => 'Format tanggal dan waktu tes tidak valid.',
        ]);

        $candidateStudent->update([
            'placement_test_date' => $validated['placement_test_date'],
            'placement_test_info' => $validated['placement_test_info'] ?? null,
        ]);

        // Buat Notifikasi Internal untuk Siswa
        if ($candidateStudent->user_id) {
            $dateFormatted = Carbon::parse($validated['placement_test_date'])->translatedFormat('l, d F Y - H:i') . ' WIB';
            $infoText = !empty($validated['placement_test_info']) ? ' Keterangan: ' . $validated['placement_test_info'] : '';
            StudentNotification::create([
                'user_id' => $candidateStudent->user_id,
                'category' => 'pendaftaran',
                'title' => 'Jadwal Tes Penempatan Telah Ditentukan',
                'message' => "Owner telah menjadwalkan tes penempatan Anda pada {$dateFormatted}.{$infoText}",
                'is_read' => false,
            ]);
        }

        return redirect()->route('owner.placement-tests.index')
            ->with('success', "Jadwal tes penempatan untuk calon siswa {$candidateStudent->name} berhasil disimpan.");
    }

    /**
     * Simpan Hasil Tes Penempatan & Penentuan Level/Jadwal oleh Owner (SRS FR-026)
     */
    public function assessPlacementTest(Request $request, CandidateStudent $candidateStudent)
    {
        if (!$candidateStudent->has_course_experience) {
            return back()->with('error', 'Calon siswa ini tidak memerlukan tes penempatan karena belum pernah kursus.');
        }

        $validated = $request->validate([
            'placement_test_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_level_id' => ['required', 'exists:levels,id'],
            'preferred_schedule_id' => ['required', 'exists:schedule_slots,id'],
            'placement_test_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'placement_test_score.required' => 'Skor hasil tes penempatan wajib diisi.',
            'placement_test_score.min' => 'Skor minimal adalah 0.',
            'placement_test_score.max' => 'Skor maksimal adalah 100.',
            'target_level_id.required' => 'Pilih level tujuan hasil penilaian Owner.',
            'preferred_schedule_id.required' => 'Pilih kelompok jadwal hasil penetapan Owner.',
        ]);

        DB::transaction(function () use ($candidateStudent, $validated) {
            // 1. Simpan keputusan Owner
            $candidateStudent->update([
                'placement_test_status' => 'selesai',
                'placement_test_score' => $validated['placement_test_score'],
                'placement_test_notes' => $validated['placement_test_notes'] ?? null,
                'target_level_id' => $validated['target_level_id'],
                'preferred_schedule_id' => $validated['preferred_schedule_id'],
                'assessed_by' => Auth::id(),
                'assessed_at' => Carbon::now(),
                'confirmation_status' => 'menunggu',
                'status' => 'menunggu',
            ]);

            // 2. Sistem memasukkan calon siswa ke Waiting List dengan status Menunggu
            $currentQueue = WaitingList::where('level_id', $validated['target_level_id'])
                ->where('schedule_slot_id', $validated['preferred_schedule_id'])
                ->where('status', 'menunggu')
                ->count() + 1;

            WaitingList::updateOrCreate(
                ['candidate_student_id' => $candidateStudent->id],
                [
                    'level_id' => $validated['target_level_id'],
                    'schedule_slot_id' => $validated['preferred_schedule_id'],
                    'queue_number' => $currentQueue,
                    'status' => 'menunggu',
                ]
            );

            // 3. Notifikasi kepada Siswa
            $level = Level::find($validated['target_level_id']);
            if ($candidateStudent->user_id) {
                StudentNotification::create([
                    'user_id' => $candidateStudent->user_id,
                    'category' => 'penempatan',
                    'title' => 'Hasil Tes Penempatan Telah Ditetapkan',
                    'message' => "Owner telah menilai tes penempatan Anda (Skor: {$validated['placement_test_score']}) dan menentukan kelompok tujuan {$level->name}. Silakan buka menu Status Pendaftaran untuk melakukan konfirmasi keikutsertaan.",
                    'is_read' => false,
                ]);
            }
        });

        return redirect()->route('owner.placement-tests.index')
            ->with('success', "Hasil tes penempatan dan keputusan kelompok untuk {$candidateStudent->name} berhasil disimpan. Silakan pantau konfirmasi keikutsertaan siswa.");
    }

    /**
     * Monitoring Periode & Ujian
     */
    public function monitoring(Request $request)
    {
        $query = ClassGroup::with(['level.course', 'scheduleSlot']);

        if ($request->filled('period_status') && $request->period_status !== 'all') {
            $query->where('period_status', $request->period_status);
        }

        $classGroups = $query->get();
        $totalGroups = ClassGroup::count();
        $completedPeriods = ClassGroup::where('period_status', 'selesai')->count();
        $completedExams = ClassGroup::where('exam_status', 'terlaksana')->count();

        return view('owner.monitoring', compact(
            'classGroups',
            'totalGroups',
            'completedPeriods',
            'completedExams'
        ));
    }

    /**
     * Halaman Aturan Pembukaan Kelas
     */
    public function rules()
    {
        $rules = ClassOpeningRule::where('is_active', true)->first() ?? new ClassOpeningRule([
            'min_students' => 5,
            'max_students' => 13,
            'require_previous_period_completed' => true,
            'require_previous_exam_completed' => true,
            'rule_no_experience_placement' => 'Penempatan awal berdasarkan jenjang pendidikan.',
            'rule_with_experience_placement' => 'Wajib mengikuti tes penempatan terlebih dahulu.',
        ]);

        return view('owner.rules', compact('rules'));
    }

    /**
     * Simpan Perubahan Aturan Pembukaan Kelas
     */
    public function updateRules(Request $request)
    {
        $validated = $request->validate([
            'min_students' => 'required|integer|min:1|max:50',
            'max_students' => 'required|integer|min:1|gte:min_students|max:50',
            'require_previous_period_completed' => 'nullable|boolean',
            'require_previous_exam_completed' => 'nullable|boolean',
            'rule_no_experience_placement' => 'nullable|string|max:255',
            'rule_with_experience_placement' => 'nullable|string|max:255',
        ]);

        $rules = ClassOpeningRule::where('is_active', true)->first();

        if (!$rules) {
            $rules = new ClassOpeningRule();
            $rules->is_active = true;
        }

        $rules->min_students = $validated['min_students'];
        $rules->max_students = $validated['max_students'];
        $rules->require_previous_period_completed = $request->has('require_previous_period_completed');
        $rules->require_previous_exam_completed = $request->has('require_previous_exam_completed');
        $rules->rule_no_experience_placement = $validated['rule_no_experience_placement'] ?? 'Penempatan awal berdasarkan jenjang pendidikan.';
        $rules->rule_with_experience_placement = $validated['rule_with_experience_placement'] ?? 'Wajib mengikuti tes penempatan terlebih dahulu.';
        $rules->updated_by = Auth::id();
        $rules->save();

        return redirect()->route('owner.rules')->with('success', 'Aturan pembukaan kelas berhasil diperbarui.');
    }

    /**
     * Halaman Evaluasi Pembukaan Kelas
     */
    public function evaluations(Request $request)
    {
        $classGroups = ClassGroup::with(['level', 'scheduleSlot'])->get();
        $rule = ClassOpeningRule::where('is_active', true)->first();
        $minQuota = $rule->min_students ?? 5;
        $maxQuota = $rule->max_students ?? 13;

        $query = ClassOpeningEvaluation::with(['classGroup.level.course', 'classGroup.scheduleSlot']);

        if ($request->filled('class_group_id') && $request->class_group_id !== 'all') {
            $query->where('class_group_id', $request->class_group_id);
        }

        if ($request->filled('result') && $request->result !== 'all') {
            $query->where('result', $request->result);
        }

        $evaluations = $query->latest('evaluated_at')->get();

        // Selected group for details card
        $selectedGroupId = $request->get('selected_group_id', $evaluations->first()?->class_group_id ?? $classGroups->first()?->id);
        $selectedGroup = ClassGroup::with(['level.course', 'scheduleSlot'])->find($selectedGroupId);
        $selectedEvaluation = $selectedGroup ? ClassOpeningEvaluation::where('class_group_id', $selectedGroup->id)->latest('evaluated_at')->first() : null;

        return view('owner.evaluations', compact(
            'classGroups',
            'evaluations',
            'selectedGroup',
            'selectedEvaluation',
            'minQuota',
            'maxQuota'
        ));
    }

    /**
     * Jalankan Evaluasi Pembukaan Kelas (Rule-Based Evaluation Engine)
     */
    public function evaluateOpening(Request $request)
    {
        $rule = ClassOpeningRule::where('is_active', true)->first();
        $min = $rule->min_students ?? 5;
        $max = $rule->max_students ?? 13;
        $reqPeriod = $rule ? $rule->require_previous_period_completed : true;
        $reqExam = $rule ? $rule->require_previous_exam_completed : true;

        $targetGroupId = $request->get('class_group_id');
        $groupsQuery = ClassGroup::query();

        if ($targetGroupId && $targetGroupId !== 'all') {
            $groupsQuery->where('id', $targetGroupId);
        }

        $groups = $groupsQuery->get();

        foreach ($groups as $group) {
            $waitingCount = $group->waiting_list_count;
            $isQuotaEligible = ($waitingCount >= $min && $waitingCount <= $max);
            $isPeriodEligible = (!$reqPeriod || $group->period_status === 'selesai');
            $isExamEligible = (!$reqExam || $group->exam_status === 'terlaksana');

            $isEligible = ($isQuotaEligible && $isPeriodEligible && $isExamEligible);
            $result = $isEligible ? 'layak' : 'belum_layak';
            $status = $isEligible ? 'diproses' : 'menunggu';

            $notes = $isEligible
                ? "Memenuhi syarat kuota ({$waitingCount} calon siswa), periode sebelumnya selesai, dan ujian telah terlaksana."
                : "Belum memenuhi prasyarat pembukaan kelas lengkap.";

            ClassOpeningEvaluation::create([
                'class_group_id' => $group->id,
                'evaluated_by' => Auth::id(),
                'waiting_count' => $waitingCount,
                'min_quota' => $min,
                'max_quota' => $max,
                'is_quota_eligible' => $isQuotaEligible,
                'is_period_completed' => $isPeriodEligible,
                'is_exam_completed' => $isExamEligible,
                'result' => $result,
                'status' => $status,
                'notes' => $notes,
                'evaluated_at' => Carbon::now(),
            ]);
        }

        return redirect()->route('owner.evaluations')
            ->with('success', 'Evaluasi pembukaan kelas berbasis aturan berhasil dijalankan.');
    }

    /**
     * Halaman Laporan Operasional IEC
     */
    public function reports(Request $request)
    {
        $totalCandidates = CandidateStudent::count();
        $totalWaiting = WaitingList::where('status', 'menunggu')->count();
        $totalGroups = ClassGroup::count();
        $rule = ClassOpeningRule::where('is_active', true)->first();
        $maxCapacity = $rule->max_students ?? 13;

        $levelsSummary = Level::with(['course'])->get()->map(function ($lvl) use ($maxCapacity) {
            $waitingCount = WaitingList::where('level_id', $lvl->id)
                ->where('status', 'menunggu')
                ->count();
            return [
                'id' => $lvl->id,
                'name' => $lvl->name,
                'course' => $lvl->course?->name,
                'waiting_count' => $waitingCount,
                'percentage' => min(100, round(($waitingCount / $maxCapacity) * 100)),
            ];
        });

        $query = ClassGroup::with(['level.course', 'scheduleSlot']);

        if ($request->filled('level_id') && $request->level_id !== 'all') {
            $query->where('level_id', $request->level_id);
        }

        $classGroups = $query->get();

        if ($request->has('print')) {
            return view('owner.reports-print', compact(
                'totalCandidates',
                'totalWaiting',
                'totalGroups',
                'maxCapacity',
                'levelsSummary',
                'classGroups'
            ));
        }

        return view('owner.reports', compact(
            'totalCandidates',
            'totalWaiting',
            'totalGroups',
            'maxCapacity',
            'levelsSummary',
            'classGroups'
        ));
    }
}

