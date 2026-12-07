<?php

namespace App\Http\Controllers;

use App\Models\CandidateStudent;
use App\Models\Course;
use App\Models\StudentNotification;
use App\Models\StudentPlacement;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SiswaController extends Controller
{
    /**
     * Helper untuk mengambil data calon siswa yang sedang login
     */
    protected function getCandidate()
    {
        $user = Auth::user();
        return CandidateStudent::with([
            'targetLevel.course',
            'preferredSchedule',
            'waitingList',
            'placement.classGroup.scheduleSlot',
            'assessedByOwner',
        ])->where('user_id', $user->id)->first();
    }

    /**
     * Halaman Status Pendaftaran Siswa
     */
    public function registrationStatus()
    {
        $candidate = $this->getCandidate();
        $targetGroup = null;

        if ($candidate && $candidate->target_level_id) {
            $query = \App\Models\ClassGroup::with(['level.course', 'scheduleSlot'])
                ->where('level_id', $candidate->target_level_id);
            if ($candidate->preferred_schedule_id) {
                $query->where('schedule_slot_id', $candidate->preferred_schedule_id);
            }
            $targetGroup = $query->first() ?? \App\Models\ClassGroup::where('level_id', $candidate->target_level_id)->first();
        }

        return view('siswa.registration-status', compact('candidate', 'targetGroup'));
    }

    /**
     * Konfirmasi Keikutsertaan Siswa Berdasarkan Keputusan Owner
     */
    public function confirmRegistrationStatus(Request $request)
    {
        $candidate = $this->getCandidate();

        if (!$candidate) {
            return back()->withErrors(['error' => 'Data calon siswa tidak ditemukan.']);
        }

        // Siswa tidak dapat mengonfirmasi sebelum keputusan Owner tersedia
        if ($candidate->placement_test_status !== 'selesai' || !$candidate->target_level_id) {
            return back()->withErrors(['error' => 'Konfirmasi belum dapat dilakukan karena hasil tes penempatan dan keputusan Owner belum tersedia.']);
        }

        if ($candidate->confirmation_status === 'bersedia') {
            return back()->with('info', 'Anda sudah melakukan konfirmasi keikutsertaan sebelumnya.');
        }

        DB::transaction(function () use ($candidate) {
            $candidate->update([
                'confirmation_status' => 'bersedia',
                'confirmed_at' => Carbon::now(),
            ]);

            StudentNotification::create([
                'user_id' => Auth::id(),
                'category' => 'penempatan',
                'title' => 'Konfirmasi Keikutsertaan Berhasil',
                'message' => 'Konfirmasi keikutsertaan Anda telah berhasil diterima pada ' . Carbon::now()->translatedFormat('d F Y H:i') . ' WIB. Data Anda siap diproses untuk penempatan ke kelompok kelas.',
                'is_read' => false,
            ]);
        });

        return back()->with('success', 'Konfirmasi keikutsertaan berhasil diterima! Status Anda telah tercatat dan sedang menunggu proses penempatan oleh Admin.');
    }

    /**
     * Dashboard Siswa
     */
    public function dashboard()
    {
        $user = Auth::user();
        $candidate = $this->getCandidate();
        $waitingList = $candidate?->waitingList;

        $queuePos = $waitingList ? $waitingList->position_in_queue : 0;
        $totalQueue = $waitingList ? $waitingList->total_in_queue : 0;
        $notifications = $user->notifications()->latest()->take(3)->get();
        $placement = $candidate?->placement;

        return view('siswa.dashboard', compact(
            'candidate',
            'waitingList',
            'queuePos',
            'totalQueue',
            'notifications',
            'placement'
        ));
    }

    /**
     * Halaman Informasi Kelas Khusus Siswa
     */
    public function courses()
    {
        $candidate = $this->getCandidate();
        $courses = Course::with(['levels' => function ($q) {
            $q->where('is_active', true)->orderBy('level_number');
        }])->where('is_active', true)->get();

        return view('siswa.courses', compact('candidate', 'courses'));
    }

    /**
     * Halaman Status Waiting List
     */
    public function waitingList()
    {
        $candidate = $this->getCandidate();
        $waitingList = $candidate?->waitingList;
        $queuePos = $waitingList ? $waitingList->position_in_queue : 0;
        $totalQueue = $waitingList ? $waitingList->total_in_queue : 0;

        return view('siswa.waiting-list', compact(
            'candidate',
            'waitingList',
            'queuePos',
            'totalQueue'
        ));
    }

    /**
     * Halaman Posisi Antrean Realtime
     */
    public function queuePosition()
    {
        $candidate = $this->getCandidate();
        $waitingList = $candidate?->waitingList;

        $queuePos = $waitingList ? $waitingList->position_in_queue : 0;
        $totalQueue = $waitingList ? $waitingList->total_in_queue : 0;
        $aheadCount = max(0, $queuePos - 1);
        $behindCount = max(0, $totalQueue - $queuePos);

        return view('siswa.queue-position', compact(
            'candidate',
            'waitingList',
            'queuePos',
            'totalQueue',
            'aheadCount',
            'behindCount'
        ));
    }

    /**
     * Halaman Konfirmasi Keikutsertaan
     */
    public function confirmation()
    {
        $candidate = $this->getCandidate();
        $placement = $candidate?->placement;

        return view('siswa.confirmation', compact('candidate', 'placement'));
    }

    /**
     * Proses Simpan Konfirmasi Keikutsertaan Siswa
     */
    public function saveConfirmation(Request $request)
    {
        $request->validate([
            'status' => 'required|in:bersedia,tidak_bersedia',
            'notes' => 'nullable|string|max:500',
        ]);

        $candidate = $this->getCandidate();
        if (!$candidate || !$candidate->placement) {
            return back()->withErrors(['error' => 'Anda belum ditempatkan ke dalam kelas, konfirmasi belum tersedia.']);
        }

        $placement = $candidate->placement;
        $status = $request->status;

        DB::transaction(function () use ($placement, $candidate, $status, $request) {
            $placement->update([
                'confirmation_status' => $status,
                'confirmed_at' => Carbon::now(),
                'notes' => $request->notes,
            ]);

            $candidate->update([
                'status' => ($status === 'bersedia') ? 'dikonfirmasi' : 'menolak',
            ]);

            // Kirim notifikasi konfirmasi
            StudentNotification::create([
                'user_id' => Auth::id(),
                'category' => 'penempatan',
                'title' => 'Konfirmasi keikutsertaan tersimpan',
                'message' => 'Status konfirmasi Anda telah tercatat sebagai: ' . ($status === 'bersedia' ? 'Bersedia Mengikuti Kelas' : 'Tidak Bersedia') . '.',
                'is_read' => false,
            ]);
        });

        $msg = ($status === 'bersedia')
            ? 'Terima kasih! Konfirmasi kehadiran Anda telah berhasil dicatat. Sampai jumpa di kelas IEC.'
            : 'Konfirmasi tidak bersedia telah tercatat. Data Anda telah diperbarui.';

        return back()->with('success', $msg);
    }

    /**
     * Halaman Notifikasi Siswa
     */
    public function notifications(Request $request)
    {
        $user = Auth::user();
        $category = $request->get('category', 'all');

        $query = $user->notifications()->latest();
        if ($category !== 'all' && in_array($category, ['pendaftaran', 'antrean', 'penempatan'])) {
            $query->where('category', $category);
        }

        $notifications = $query->paginate(10)->withQueryString();
        $unreadCount = $user->notifications()->where('is_read', false)->count();

        return view('siswa.notifications', compact('notifications', 'category', 'unreadCount'));
    }

    /**
     * Tandai Notifikasi Sudah Dibaca
     */
    public function markNotificationRead($id)
    {
        $notif = Auth::user()->notifications()->findOrFail($id);
        $notif->update([
            'is_read' => true,
            'read_at' => Carbon::now(),
        ]);

        return back()->with('success', 'Notifikasi telah ditandai sebagai dibaca.');
    }
}

