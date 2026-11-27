<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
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

        // Active offers waiting for student approval or unpaid DP (can be cancelled by Owner if schedule changes)
        $activeOffers = Schema::hasTable('penawaran_jadwals')
            ? PenawaranJadwal::with(['pendaftaran.siswa', 'kelas.level', 'kelas.jadwal'])
                ->whereIn('status_penawaran', [
                    PenawaranJadwal::STATUS_MENUNGGU_RESPONS,
                    PenawaranJadwal::STATUS_DITERIMA,
                ])
                ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols) {
                    $q->where('status', '!=', 'Ditempatkan');
                    if ($hasEligibilityCols) {
                        $q->whereNotIn('status_pembayaran', ['Menunggu Verifikasi', 'Terverifikasi']);
                    }
                })
                ->orderByDesc('offered_at')
                ->get()
            : collect();

        $jadwals = Jadwal::orderBy('id')->get();

        $reopenableKelas = Kelas::with(['level', 'jadwal'])
            ->whereNotNull('jadwal_id')
            ->get()
            ->filter(function (Kelas $k) use ($service) {
                $maxKuota = min((int) ($k->kuota ?? 13), 13);
                return $service->resolveAdmissionStatus($k) === 'Penuh'
                    && (int) $k->jumlah_siswa < $maxKuota
                    && !$service->isClassRunningTwoMonths($k)
                    && $service->resolveClassStatus($k) !== 'Selesai';
            })
            ->values();

        return view('owner.dashboard', compact(
            'totalPendaftar',
            'waitingListCount',
            'kelompokAktifCount',
            'menungguOwnerCount',
            'waitingListPerKategori',
            'pendingOwnerCandidates',
            'eligibleKelasList',
            'scheduleChangeRequests',
            'activeOffers',
            'levels',
            'jadwals',
            'reopenableKelas'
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

    public function batalkanPenawaran(Request $request, PenawaranJadwal $offer, WaitingListService $service)
    {
        try {
            $service->cancelScheduleOfferByOwner($offer, $request->input('alasan'));
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['penawaran' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penawaran jadwal berhasil dibatalkan. Anda dapat mengirimkan penawaran kelas baru.');
    }

    public function storeKelasBaru(Request $request, WaitingListService $service)
    {
        $validated = $request->validate([
            'level_id' => ['required', 'exists:levels,id'],
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'nama_guru' => ['required', 'string', 'max:120'],
            'periode_mulai' => ['required', 'date'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:13'],
        ], [
            'level_id.required' => 'Pilih jenis kelas dan level.',
            'jadwal_id.required' => 'Pilih jadwal kelas.',
            'nama_guru.required' => 'Nama guru pengajar wajib diisi.',
            'periode_mulai.required' => 'Tanggal mulai kelas wajib diisi.',
            'kuota.max' => 'Kapasitas maksimal kelas adalah 13 siswa.',
        ]);

        $service->openNewClassGroupByOwner($validated);

        return redirect()->route('owner.dashboard')
            ->with('success', 'Kelompok kelas baru berhasil dibuka dan aktif menerima siswa.');
    }

    public function bukaPenerimaanKelas(Kelas $kelas, WaitingListService $service)
    {
        try {
            $service->reopenAdmissionByOwner($kelas);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['kelas' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penerimaan siswa untuk kelompok kelas berhasil dibuka kembali oleh Owner.');
    }

    public function monitoring(Request $request, WaitingListService $service)
    {
        $selectedPeriode = trim((string) $request->query('periode', ''));

        $allKelas = Kelas::with(['level', 'jadwal'])
            ->orderByDesc('periode_mulai')
            ->orderBy('id')
            ->get();

        // Build real period options strictly from existing periode_mulai values in DB (YYYY-MM)
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $periodeOptions = $allKelas
            ->filter(fn (Kelas $k) => !empty($k->periode_mulai))
            ->map(function (Kelas $k) use ($bulanIndo) {
                $dt = \Carbon\Carbon::parse($k->periode_mulai);
                return [
                    'value' => $dt->format('Y-m'),
                    'label' => ($bulanIndo[(int) $dt->format('n')] ?? $dt->format('F')) . ' ' . $dt->format('Y'),
                ];
            })
            ->unique('value')
            ->sortByDesc('value')
            ->values();

        $filteredKelas = $selectedPeriode !== ''
            ? $allKelas->filter(function (Kelas $k) use ($selectedPeriode) {
                return !empty($k->periode_mulai)
                    && \Carbon\Carbon::parse($k->periode_mulai)->format('Y-m') === $selectedPeriode;
            })->values()
            : $allKelas;

        $kelasIds = $filteredKelas->pluck('id')->all();

        // Actual exam records grouped by kelas_id
        $examStatsByKelas = (Schema::hasTable('hasil_ujians') && !empty($kelasIds))
            ? DB::table('hasil_ujians')
                ->whereIn('kelas_id', $kelasIds)
                ->selectRaw("kelas_id, MAX(tgl_ujian) as tgl_ujian_terakhir, COUNT(*) as total_peserta, SUM(CASE WHEN LOWER(status_hasil) = 'lulus' THEN 1 ELSE 0 END) as total_lulus")
                ->groupBy('kelas_id')
                ->get()
                ->keyBy('kelas_id')
            : collect();

        // Latest evaluation record per kelas_id (if any)
        $evalByKelas = (Schema::hasTable('evaluasi_kelas') && !empty($kelasIds))
            ? DB::table('evaluasi_kelas')
                ->whereIn('kelas_id', $kelasIds)
                ->orderByDesc('tgl_evaluasi')
                ->orderByDesc('id')
                ->get()
                ->unique('kelas_id')
                ->keyBy('kelas_id')
            : collect();

        $formatDate = function ($dateVal) use ($bulanIndo): string {
            if (empty($dateVal)) {
                return '—';
            }
            $dt = \Carbon\Carbon::parse($dateVal);
            $shortMonths = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];
            return $dt->format('d') . ' ' . ($shortMonths[(int) $dt->format('n')] ?? $dt->format('M')) . ' ' . $dt->format('Y');
        };

        $monitoringRows = $filteredKelas->map(function (Kelas $k) use ($service, $examStatsByKelas, $evalByKelas, $formatDate) {
            $namaKelompok = $k->level
                ? trim($k->level->jenis_kelas . ' ' . $k->level->nama_level)
                : 'Kelompok #' . $k->id;
            $jadwalText = $k->jadwal ? $k->jadwal->deskripsi : 'Belum memiliki jadwal';

            $rawPeriode = mb_strtolower(trim((string) $k->status_periode));
            if ($rawPeriode === 'selesai') {
                $statusPeriode = 'Selesai';
                $statusPeriodeTone = 'green';
            } elseif ($rawPeriode === 'menunggu konfirmasi') {
                $statusPeriode = 'Menunggu Konfirmasi';
                $statusPeriodeTone = 'yellow';
            } elseif ($rawPeriode === 'belum dimulai' || ($k->periode_mulai && \Carbon\Carbon::parse($k->periode_mulai)->startOfDay()->isFuture() && $rawPeriode !== 'berjalan')) {
                $statusPeriode = 'Belum Dimulai';
                $statusPeriodeTone = 'gray';
            } elseif (!empty($k->periode_selesai) && \Carbon\Carbon::parse($k->periode_selesai)->endOfDay()->isPast()) {
                $statusPeriode = 'Menunggu Konfirmasi';
                $statusPeriodeTone = 'yellow';
            } else {
                $statusPeriode = 'Sedang Berjalan';
                $statusPeriodeTone = 'blue';
            }

            $examStat = $examStatsByKelas->get($k->id);
            $rawUjian = mb_strtolower(trim((string) $k->status_ujian));
            $isUjianTerlaksana = in_array($rawUjian, ['terlaksana', 'sudah', 'selesai'], true)
                || ($examStat && (int) $examStat->total_peserta > 0);

            $statusUjian = $isUjianTerlaksana ? 'Terlaksana' : 'Belum Terlaksana';
            $statusUjianTone = $isUjianTerlaksana ? 'green' : 'gray';
            $tglUjian = ($examStat && !empty($examStat->tgl_ujian_terakhir))
                ? $formatDate($examStat->tgl_ujian_terakhir)
                : '—';

            $perluTindakLanjut = ($statusPeriode !== 'Selesai') || (!$isUjianTerlaksana);

            $eval = $evalByKelas->get($k->id);
            $ringkasanUjian = ($examStat && (int) $examStat->total_peserta > 0)
                ? ((int) $examStat->total_peserta . ' peserta (' . (int) $examStat->total_lulus . ' lulus, ' . max(0, (int) $examStat->total_peserta - (int) $examStat->total_lulus) . ' tidak lulus)')
                : 'Belum ada data hasil ujian tercatat.';

            $catatanEvaluasi = $eval
                ? trim(($eval->hasil ? 'Hasil: ' . $eval->hasil : '')
                    . ($eval->status ? ' • Status: ' . $eval->status : '')
                    . (!empty($eval->catatan) ? ' — ' . $eval->catatan : ''))
                : 'Belum ada catatan evaluasi untuk kelompok kelas ini.';

            return [
                'id' => $k->id,
                'nama_kelompok' => $namaKelompok,
                'jadwal' => $jadwalText,
                'nama_guru' => $k->nama_guru ?: '—',
                'jumlah_siswa' => (int) ($k->jumlah_siswa ?? 0),
                'kapasitas' => min((int) ($k->kuota ?? 13), 13),
                'status_penerimaan' => $service->resolveAdmissionStatus($k),
                'tgl_mulai' => $formatDate($k->periode_mulai),
                'tgl_selesai' => $formatDate($k->periode_selesai),
                'status_periode' => $statusPeriode,
                'status_periode_tone' => $statusPeriodeTone,
                'tgl_ujian' => $tglUjian,
                'status_ujian' => $statusUjian,
                'status_ujian_tone' => $statusUjianTone,
                'perlu_tindak_lanjut' => $perluTindakLanjut,
                'ringkasan_ujian' => $ringkasanUjian,
                'catatan_evaluasi' => $catatanEvaluasi,
            ];
        });

        $periodeSelesaiCount = $monitoringRows->where('status_periode', 'Selesai')->count();
        $ujianTerlaksanaCount = $monitoringRows->where('status_ujian', 'Terlaksana')->count();
        $perluTindakLanjutCount = $monitoringRows->where('perlu_tindak_lanjut', true)->count();

        return view('owner.monitoring', compact(
            'selectedPeriode',
            'periodeOptions',
            'monitoringRows',
            'periodeSelesaiCount',
            'ujianTerlaksanaCount',
            'perluTindakLanjutCount'
        ));
    }
}
