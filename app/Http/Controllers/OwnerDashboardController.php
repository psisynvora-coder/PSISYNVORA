<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Level;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class OwnerDashboardController extends Controller
{
    public function index(WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $totalPendaftar = Pendaftaran::count();

        $officialWlQuery = WaitingList::where('status', 'Menunggu')
            ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols) {
                if ($hasEligibilityCols) {
                    $q->where('penempatan_oleh_owner', true)
                        ->whereNotNull('kelas_id')
                        ->whereNotNull('level_id')
                        ->where('status_pembayaran', 'Terverifikasi');
                } else {
                    $q->whereNotNull('level_id')
                        ->whereIn('status', ['Pembayaran Terverifikasi', 'Terverifikasi', 'Menunggu dalam Waiting List']);
                }
            });

        $waitingListCount = (clone $officialWlQuery)->count();

        // All 8 categories with waiting list counts and active class availability
        $levels = Level::with(['kelas.jadwal'])
            ->orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $eligibleKelasList = collect();
        $kelompokAktifCount = 0;

        $waitingListPerKategori = $levels->map(function (Level $level) use ($service, $hasEligibilityCols, &$eligibleKelasList, &$kelompokAktifCount) {
            foreach ($level->kelas as $k) {
                if ($service->isClassAcceptingStudents($k) && $k->jadwal_id !== null && $k->jadwal !== null) {
                    $kelompokAktifCount++;
                    $eligibleKelasList->push($k);
                }
            }

            $kelasIds = $level->kelas->pluck('id');
            $wlCount = $kelasIds->isEmpty()
                ? 0
                : WaitingList::where('status', 'Menunggu')
                    ->whereIn('kelas_id', $kelasIds)
                    ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols) {
                        if ($hasEligibilityCols) {
                            $q->where('penempatan_oleh_owner', true)
                                ->whereNotNull('kelas_id')
                                ->where('status_pembayaran', 'Terverifikasi');
                        }
                    })
                    ->count();

            return [
                'nama' => trim($level->jenis_kelas . ' ' . $level->nama_level),
                'count' => $wlCount,
                'pct' => min(100, round(($wlCount / 13) * 100)),
            ];
        });

        // Candidates waiting for Owner's initial placement decision
        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');
        $pendingOwnerCandidates = Pendaftaran::with(['siswa', 'jadwal'])
            ->where('status', '!=', 'Ditempatkan')
            ->where(function ($q) use ($hasEligibilityCols) {
                if ($hasEligibilityCols) {
                    $q->where('penempatan_oleh_owner', false)
                        ->orWhereNull('kelas_id')
                        ->orWhereNull('level_id');
                } else {
                    $q->whereNull('level_id');
                }
            })
            ->whereDoesntHave('waitingList', function ($q) use ($placedWlIds) {
                $q->where('status', 'Ditempatkan')->orWhereIn('id', $placedWlIds);
            })
            ->orderBy('id')
            ->get();

        $menungguOwnerCount = $pendingOwnerCandidates->count();

        // Schedule change requests submitted by students
        $scheduleChangeRequests = Schema::hasTable('penawaran_jadwals')
            ? PenawaranJadwal::with(['pendaftaran.siswa', 'kelas.level', 'kelas.jadwal'])
                ->where('status_penawaran', PenawaranJadwal::STATUS_TIDAK_SESUAI)
                ->where('status_pengajuan', PenawaranJadwal::PENGAJUAN_MENUNGGU_OWNER)
                ->orderByDesc('responded_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('owner.dashboard', compact(
            'totalPendaftar',
            'waitingListCount',
            'kelompokAktifCount',
            'menungguOwnerCount',
            'waitingListPerKategori',
            'pendingOwnerCandidates',
            'eligibleKelasList',
            'scheduleChangeRequests'
        ));
    }

    public function tetapkanPenempatan(Request $request, Pendaftaran $pendaftaran, WaitingListService $service)
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
        ], [
            'kelas_id.required' => 'Pilih kelompok kelas penempatan terlebih dahulu.',
        ]);

        $kelas = Kelas::with(['level', 'jadwal'])->findOrFail($validated['kelas_id']);

        try {
            $service->assignPlacementByOwner($pendaftaran, $kelas);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['penempatan' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penempatan Owner berhasil ditetapkan. Tagihan DP kini tersedia di portal siswa.');
    }

    public function kirimPenawaranPertama(Request $request, Pendaftaran $pendaftaran, WaitingListService $service)
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
        ], [
            'kelas_id.required' => 'Pilih kelompok kelas aktif yang akan ditawarkan.',
        ]);

        $kelas = Kelas::with(['level', 'jadwal'])->findOrFail($validated['kelas_id']);

        try {
            $service->sendScheduleOfferByOwner($pendaftaran, $kelas, Auth::id(), false);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['penempatan' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penawaran jadwal pertama berhasil dikirim ke siswa (Status: Menunggu Respons Siswa).');
    }

    public function detailPengajuanJadwal(PenawaranJadwal $offer, WaitingListService $service)
    {
        $offer->load(['pendaftaran.siswa', 'pendaftaran.jadwal', 'kelas.level', 'kelas.jadwal', 'owner']);

        $pendaftaran = $offer->pendaftaran;
        $history = PenawaranJadwal::with(['kelas.level', 'kelas.jadwal', 'owner'])
            ->where('pendaftaran_id', $pendaftaran->id)
            ->orderByDesc('urutan_penawaran')
            ->orderByDesc('id')
            ->get();

        // Only eligible classes matching the SAME jenis kelas & level (level_id)
        $targetLevelId = $offer->kelas ? $offer->kelas->level_id : $pendaftaran->level_id;
        $alternativeClasses = Kelas::with(['level', 'jadwal'])
            ->where('level_id', $targetLevelId)
            ->whereNotNull('jadwal_id')
            ->orderBy('jadwal_id')
            ->get()
            ->filter(fn (Kelas $k) => $service->isClassAcceptingStudents($k) && $k->jadwal !== null)
            ->values();

        return view('owner.penawaran-detail', compact(
            'offer',
            'pendaftaran',
            'history',
            'alternativeClasses'
        ));
    }

    public function kirimPenawaranJadwalBaru(Request $request, PenawaranJadwal $offer, WaitingListService $service)
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
        ], [
            'kelas_id.required' => 'Pilih kelompok kelas alternatif yang tersedia.',
        ]);

        $kelas = Kelas::with(['level', 'jadwal'])->findOrFail($validated['kelas_id']);

        try {
            $service->sendScheduleOfferByOwner($offer->pendaftaran, $kelas, Auth::id(), true);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.pengajuan-jadwal.detail', $offer->id)
                ->withErrors(['penawaran' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penawaran jadwal baru berhasil dikirim ke siswa. Riwayat penawaran sebelumnya tetap tersimpan.');
    }
}
