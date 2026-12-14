<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\PembayaranStatusHistory;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\QrisSetting;
use App\Models\RekeningResmi;
use App\Models\TesPenempatan;
use App\Models\WaitingList;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

        // Candidates waiting for Owner's confirmation or placement decision
        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');
        $pendingOwnerCandidates = Pendaftaran::with(['siswa', 'jadwal', 'level', 'kelas.level', 'kelas.jadwal'])
            ->whereNotIn('status', ['Ditempatkan', 'Dibatalkan', 'Dibatalkan oleh Siswa', 'Dibatalkan Siswa', 'Menunggu Pembukaan Kelas', 'Menunggu Keputusan Siswa', 'Kedaluwarsa'])
            ->when($hasAlurCol, function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('status_alur')
                        ->orWhereNotIn('status_alur', [
                            Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
                            Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                            Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                            Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM,
                        ]);
                });
            })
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

        $pendingOwnerPayments = Schema::hasTable('pembayaran_transaksis')
            ? PembayaranTransaksi::with([
                'pendaftaran.siswa',
                'pendaftaran.level',
                'pendaftaran.kelas.level',
                'pendaftaran.kelas.jadwal',
                'adminReviewer',
            ])
                ->where('status', PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER)
                ->orderBy('admin_reviewed_at')
                ->orderBy('id')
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
            'scheduleChangeRequests',
            'activeOffers',
            'levels',
            'jadwals',
            'reopenableKelas',
            'pendingOwnerPayments'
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

    public function storeKelasBaru(Request $request, WaitingListService $service, AturanPembukaanService $aturanService)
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

        $rules = $aturanService->getRules();
        $eval = $aturanService->evaluateGroupEligibility(
            (int) $validated['level_id'],
            (int) $validated['jadwal_id'],
            $rules
        );

        if ($eval['jumlah_calon_siswa'] < $rules['min_siswa']) {
            return redirect()->route('owner.dashboard')->withErrors([
                'kelas' => "Kelas belum dapat dibuka karena jumlah siswa ({$eval['jumlah_calon_siswa']} orang) belum memenuhi syarat minimal {$rules['min_siswa']} siswa.",
            ]);
        }

        if (!$eval['kelas_tersedia']) {
            return redirect()->route('owner.dashboard')->withErrors([
                'kelas' => $eval['alasan'],
            ]);
        }

        $peminatNames = Pendaftaran::with('siswa')
            ->where('level_id', (int) $validated['level_id'])
            ->where('jadwal_id', (int) $validated['jadwal_id'])
            ->when(Schema::hasColumn('pendaftarans', 'status_alur'), function ($q) {
                $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->get()
            ->map(fn (Pendaftaran $p) => $p->siswa ? $p->siswa->nama : 'Siswa #' . $p->siswa_id)
            ->values()
            ->all();

        $newClass = $service->openNewClassGroupByOwner($validated);
        if (Schema::hasColumn('kelas', 'opened_notified_at')) {
            $newClass->update(['opened_notified_at' => now()]);
        }
        $linkedCount = $aturanService->linkWaitingStudentsToNewClass($newClass);
        try {
            app(\App\Services\WhatsAppService::class)->notifyAdminsClassOpened($newClass, $peminatNames);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Admin class-opened notification failed', [
                'kelas_id' => $newClass->id,
                'error' => $e->getMessage(),
            ]);
        }

        $msg = $linkedCount > 0
            ? "Kelompok kelas baru berhasil dibuka dan {$linkedCount} siswa dari antrean Menunggu Pembukaan Kelas otomatis terhubung ke kelompok ini."
            : 'Kelompok kelas baru berhasil dibuka dan aktif menerima siswa.';

        return redirect()->route('owner.dashboard')->with('success', $msg);
    }

    public function bukaKelompokKelas(Request $request, AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'level_id' => ['required', 'exists:levels,id'],
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'nama_guru' => ['nullable', 'string', 'max:120'],
            'periode_mulai' => ['nullable', 'date'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:13'],
        ], [
            'level_id.required' => 'Pilih jenis kelas dan level.',
            'jadwal_id.required' => 'Pilih jadwal kelompok kelas.',
            'kuota.max' => 'Kapasitas maksimal kelompok kelas adalah 13 siswa.',
        ]);

        try {
            $result = $aturanService->openEligibleGroupByOwner(
                (int) $validated['level_id'],
                (int) $validated['jadwal_id'],
                $validated
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['kelas' => $e->getMessage()]);
        }

        if (!empty($result['already_opened'])) {
            return redirect()->back()->with('success', 'Kelompok kelas ini sudah dibuka sebelumnya (tidak ada notifikasi ganda yang dikirim).');
        }

        $notified = (int) ($result['notified_count'] ?? 0);

        return redirect()->back()->with(
            'success',
            "Kelompok kelas berhasil dibuka oleh Owner. {$notified} peminat telah diubah ke status Menunggu DP (batas bayar sesuai pengaturan)."
        );
    }

    public function bukaPenerimaanKelas(Kelas $kelas, WaitingListService $service, AturanPembukaanService $aturanService)
    {
        try {
            $service->reopenAdmissionByOwner($kelas);
            $kelas->refresh();
            $linkedCount = $aturanService->linkWaitingStudentsToNewClass($kelas);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['kelas' => $e->getMessage()]);
        }

        $msg = $linkedCount > 0
            ? "Penerimaan siswa berhasil dibuka kembali oleh Owner dan {$linkedCount} siswa yang menunggu otomatis diberi notifikasi."
            : 'Penerimaan siswa untuk kelompok kelas berhasil dibuka kembali oleh Owner.';

        return redirect()->route('owner.dashboard')->with('success', $msg);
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

            $rawTglUjian = null;
            if (Schema::hasColumn('kelas', 'tgl_ujian') && !empty($k->tgl_ujian)) {
                $rawTglUjian = \Carbon\Carbon::parse($k->tgl_ujian)->toDateString();
            } elseif ($examStat && !empty($examStat->tgl_ujian_terakhir)) {
                $rawTglUjian = \Carbon\Carbon::parse($examStat->tgl_ujian_terakhir)->toDateString();
            }
            $tglUjian = $rawTglUjian ? $formatDate($rawTglUjian) : '—';

            $perluTindakLanjut = ($statusPeriode !== 'Selesai') || (!$isUjianTerlaksana);

            $eval = $evalByKelas->get($k->id);
            $hasOwnerExamSummary = Schema::hasColumn('kelas', 'jumlah_lulus')
                && ($k->jumlah_lulus !== null || $k->jumlah_tidak_lulus !== null);

            if ($hasOwnerExamSummary) {
                $lulusCount = (int) ($k->jumlah_lulus ?? 0);
                $tidakLulusCount = (int) ($k->jumlah_tidak_lulus ?? 0);
                $totalPesertaUjian = $lulusCount + $tidakLulusCount;
                $ringkasanUjian = $totalPesertaUjian . ' peserta (' . $lulusCount . ' lulus, ' . $tidakLulusCount . ' tidak lulus)';
            } elseif ($examStat && (int) $examStat->total_peserta > 0) {
                $ringkasanUjian = (int) $examStat->total_peserta . ' peserta (' . (int) $examStat->total_lulus . ' lulus, ' . max(0, (int) $examStat->total_peserta - (int) $examStat->total_lulus) . ' tidak lulus)';
            } elseif ($isUjianTerlaksana) {
                $ringkasanUjian = 'Ujian terlaksana (rekap jumlah lulus belum diinput).';
            } else {
                $ringkasanUjian = 'Belum ada data hasil ujian tercatat.';
            }

            $ownerMonitoringNote = (Schema::hasColumn('kelas', 'catatan_monitoring') && !empty($k->catatan_monitoring))
                ? trim((string) $k->catatan_monitoring)
                : '';

            if ($eval && $ownerMonitoringNote !== '') {
                $catatanEvaluasi = trim(($eval->hasil ? 'Hasil: ' . $eval->hasil : '')
                    . ($eval->status ? ' • Status: ' . $eval->status : '')
                    . (!empty($eval->catatan) ? ' — ' . $eval->catatan : ''))
                    . ' | Catatan Owner: ' . $ownerMonitoringNote;
            } elseif ($eval) {
                $catatanEvaluasi = trim(($eval->hasil ? 'Hasil: ' . $eval->hasil : '')
                    . ($eval->status ? ' • Status: ' . $eval->status : '')
                    . (!empty($eval->catatan) ? ' — ' . $eval->catatan : ''));
            } elseif ($ownerMonitoringNote !== '') {
                $catatanEvaluasi = $ownerMonitoringNote;
            } else {
                $catatanEvaluasi = 'Belum ada catatan evaluasi untuk kelompok kelas ini.';
            }

            return [
                'id' => $k->id,
                'nama_kelompok' => $namaKelompok,
                'jadwal' => $jadwalText,
                'nama_guru' => $k->nama_guru ?: '—',
                'raw_nama_guru' => $k->nama_guru ?: '',
                'jumlah_siswa' => (int) ($k->jumlah_siswa ?? 0),
                'kapasitas' => min((int) ($k->kuota ?? 13), 13),
                'status_penerimaan' => $service->resolveAdmissionStatus($k),
                'tgl_mulai' => $formatDate($k->periode_mulai),
                'tgl_selesai' => $formatDate($k->periode_selesai),
                'raw_periode_mulai' => $k->periode_mulai ? \Carbon\Carbon::parse($k->periode_mulai)->toDateString() : '',
                'raw_periode_selesai' => $k->periode_selesai ? \Carbon\Carbon::parse($k->periode_selesai)->toDateString() : '',
                'raw_status_periode' => in_array($rawPeriode, ['belum dimulai', 'berjalan', 'selesai'], true)
                    ? ($rawPeriode === 'selesai' ? 'Selesai' : ($rawPeriode === 'belum dimulai' ? 'Belum Dimulai' : 'Berjalan'))
                    : 'Berjalan',
                'status_periode' => $statusPeriode,
                'status_periode_tone' => $statusPeriodeTone,
                'tgl_ujian' => $tglUjian,
                'raw_tgl_ujian' => $rawTglUjian ?: '',
                'raw_status_ujian' => $isUjianTerlaksana ? 'Terlaksana' : 'Belum',
                'status_ujian' => $statusUjian,
                'status_ujian_tone' => $statusUjianTone,
                'raw_jumlah_lulus' => Schema::hasColumn('kelas', 'jumlah_lulus') ? $k->jumlah_lulus : null,
                'raw_jumlah_tidak_lulus' => Schema::hasColumn('kelas', 'jumlah_tidak_lulus') ? $k->jumlah_tidak_lulus : null,
                'raw_catatan_monitoring' => $ownerMonitoringNote,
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

    public function perbaruiMonitoring(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'nama_guru' => ['nullable', 'string', 'max:120'],
            'periode_mulai' => ['nullable', 'date'],
            'periode_selesai' => ['nullable', 'date', 'after_or_equal:periode_mulai'],
            'status_periode' => ['required', 'in:Belum Dimulai,Berjalan,Selesai'],
            'status_ujian' => ['required', 'in:Belum,Terlaksana'],
            'tgl_ujian' => ['nullable', 'date'],
            'jumlah_lulus' => ['nullable', 'integer', 'min:0', 'max:13'],
            'jumlah_tidak_lulus' => ['nullable', 'integer', 'min:0', 'max:13'],
            'catatan_monitoring' => ['nullable', 'string', 'max:500'],
        ], [
            'periode_selesai.after_or_equal' => 'Tanggal selesai periode tidak boleh lebih awal dari tanggal mulai.',
            'status_periode.required' => 'Status periode wajib dipilih.',
            'status_ujian.required' => 'Status ujian wajib dipilih.',
            'jumlah_lulus.max' => 'Jumlah siswa lulus maksimal 13 sesuai kapasitas kelas IEC.',
            'jumlah_tidak_lulus.max' => 'Jumlah siswa tidak lulus maksimal 13 sesuai kapasitas kelas IEC.',
        ]);

        $updateData = [
            'nama_guru' => isset($validated['nama_guru']) && trim((string) $validated['nama_guru']) !== ''
                ? trim((string) $validated['nama_guru'])
                : null,
            'periode_mulai' => $validated['periode_mulai'] ?? $kelas->periode_mulai,
            'periode_selesai' => $validated['periode_selesai'] ?? null,
            'status_periode' => $validated['status_periode'],
            'status_ujian' => $validated['status_ujian'],
        ];

        if ($validated['status_periode'] === 'Selesai') {
            $updateData['status'] = 'Ditutup';
        }

        if (Schema::hasColumn('kelas', 'tgl_ujian')) {
            $updateData['tgl_ujian'] = $validated['status_ujian'] === 'Terlaksana'
                ? ($validated['tgl_ujian'] ?: now()->toDateString())
                : ($validated['tgl_ujian'] ?: null);
        }
        if (Schema::hasColumn('kelas', 'jumlah_lulus')) {
            $updateData['jumlah_lulus'] = $validated['status_ujian'] === 'Terlaksana'
                ? ($validated['jumlah_lulus'] ?? null)
                : null;
        }
        if (Schema::hasColumn('kelas', 'jumlah_tidak_lulus')) {
            $updateData['jumlah_tidak_lulus'] = $validated['status_ujian'] === 'Terlaksana'
                ? ($validated['jumlah_tidak_lulus'] ?? null)
                : null;
        }
        if (Schema::hasColumn('kelas', 'catatan_monitoring')) {
            $updateData['catatan_monitoring'] = isset($validated['catatan_monitoring']) && trim((string) $validated['catatan_monitoring']) !== ''
                ? trim((string) $validated['catatan_monitoring'])
                : null;
        }

        $kelas->update($updateData);

        $kelas->loadMissing('level');
        $namaKelompok = $kelas->level
            ? trim($kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level)
            : 'Kelompok #' . $kelas->id;

        return redirect()->route('owner.monitoring')
            ->with('success', "Data periode dan ujian untuk {$namaKelompok} berhasil diperbarui.");
    }

    public function evaluasi(Request $request, WaitingListService $service, AturanPembukaanService $aturanService)
    {
        $selectedLevelId = $request->query('level_id') ? (int) $request->query('level_id') : null;
        $selectedHasil = trim((string) $request->query('hasil', ''));

        $levels = Level::with(['kelas.jadwal'])
            ->orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $allRows = $this->buildEightCategoryEvaluationRows($levels, $service);

        $filteredRows = $allRows->filter(function (array $row) use ($selectedLevelId, $selectedHasil) {
            if ($selectedLevelId !== null && $row['level_id'] !== $selectedLevelId) {
                return false;
            }
            if ($selectedHasil !== '' && $row['hasil'] !== $selectedHasil) {
                return false;
            }
            return true;
        })->values();

        // Evaluasi per kelompok (level + jadwal) berbasis peminat + waiting_list untuk tombol "Buka kelas" Owner
        $rules = $aturanService->getRules();
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');
        $groupPairs = Pendaftaran::with(['level', 'jadwal'])
            ->whereNotNull('level_id')
            ->whereNotNull('jadwal_id')
            ->when($hasAlurCol, function ($q) {
                $q->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                    Pendaftaran::STATUS_ALUR_WAITING_LIST,
                ]);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->get()
            ->unique(fn (Pendaftaran $p) => $p->level_id . ':' . $p->jadwal_id);

        $groupEvaluations = $groupPairs->map(function (Pendaftaran $p) use ($aturanService, $rules) {
            $eval = $aturanService->evaluateGroupEligibility((int) $p->level_id, (int) $p->jadwal_id, $rules);
            $eval['nama_kelompok'] = $p->level ? trim($p->level->jenis_kelas . ' ' . $p->level->nama_level) : 'Kelompok #' . $p->level_id;
            $eval['jadwal_deskripsi'] = $p->jadwal ? $p->jadwal->deskripsi : 'Jadwal #' . $p->jadwal_id;

            return $eval;
        })->filter(function (array $g) use ($selectedLevelId, $selectedHasil) {
            if ($selectedLevelId !== null && (int) $g['level_id'] !== $selectedLevelId) {
                return false;
            }
            if ($selectedHasil === 'Layak' && !$g['is_layak']) {
                return false;
            }
            if ($selectedHasil === 'Belum' && $g['is_layak']) {
                return false;
            }

            return true;
        })->sortByDesc('is_layak')->values();

        return view('owner.evaluasi', compact(
            'levels',
            'filteredRows',
            'groupEvaluations',
            'selectedLevelId',
            'selectedHasil'
        ));
    }

    public function jalankanEvaluasi(WaitingListService $service)
    {
        $levels = Level::with(['kelas.jadwal'])
            ->orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $rows = $this->buildEightCategoryEvaluationRows($levels, $service);

        if (Schema::hasTable('evaluasi_kelas')) {
            foreach ($rows as $row) {
                if (!$row['latest_kelas_id']) {
                    continue;
                }
                DB::table('evaluasi_kelas')->insert([
                    'kelas_id' => $row['latest_kelas_id'],
                    'tgl_evaluasi' => now(),
                    'jumlah_calon_siswa' => $row['antrean'],
                    'hasil' => $row['hasil'],
                    'status' => $row['hasil'] === 'Layak' ? 'Diproses' : 'Menunggu',
                    'catatan' => $row['ringkasan_catatan'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('owner.evaluasi')
            ->with('success', 'Evaluasi pembukaan kelas untuk seluruh 8 kategori berhasil diperbarui sesuai data terbaru.');
    }

    private function buildEightCategoryEvaluationRows($levels, WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');
        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');

        $allKelasIds = $levels->flatMap(fn (Level $l) => $l->kelas->pluck('id'))->all();
        $examCountsByKelas = (Schema::hasTable('hasil_ujians') && !empty($allKelasIds))
            ? DB::table('hasil_ujians')
                ->whereIn('kelas_id', $allKelasIds)
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id')
            : collect();

        return $levels->map(function (Level $level) use ($service, $hasEligibilityCols, $placedWlIds, $examCountsByKelas) {
            $nama = trim($level->jenis_kelas . ' ' . $level->nama_level);
            $kelasIds = $level->kelas->pluck('id');

            $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');

            // Peminat yang belum bayar DP (status_alur = menunggu_pembukaan_kelas, kedaluwarsa TIDAK dihitung)
            $peminatCount = Pendaftaran::where('level_id', $level->id)
                ->when($hasAlurCol, function ($q) {
                    $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
                }, function ($q) {
                    $q->where('status', 'Menunggu Pembukaan Kelas');
                })
                ->count();

            $waitingListCount = $kelasIds->isEmpty()
                ? 0
                : WaitingList::where('status', 'Menunggu')
                    ->whereIn('kelas_id', $kelasIds)
                    ->whereNotIn('id', $placedWlIds)
                    ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols, $hasAlurCol) {
                        if ($hasAlurCol) {
                            $q->where('status_alur', Pendaftaran::STATUS_ALUR_WAITING_LIST);
                        } elseif ($hasEligibilityCols) {
                            $q->where('penempatan_oleh_owner', true)
                                ->whereNotNull('kelas_id')
                                ->where('status_pembayaran', 'Terverifikasi');
                        }
                    })
                    ->count();

            $antreanCount = $peminatCount + $waitingListCount;

            $latestKelas = $level->kelas->sortByDesc('id')->first();
            $periodeSelesai = false;
            $ujianTerlaksana = false;
            $berjalanDuaBulan = false;

            if (!$latestKelas) {
                $periodeUjianLabel = 'Belum memiliki kelompok';
            } else {
                $periodeSelesai = mb_strtolower(trim((string) $latestKelas->status_periode)) === 'selesai';
                $rawUjian = mb_strtolower(trim((string) $latestKelas->status_ujian));
                $ujianTerlaksana = in_array($rawUjian, ['terlaksana', 'sudah', 'selesai'], true)
                    || ((int) ($examCountsByKelas->get($latestKelas->id, 0)) > 0);
                $berjalanDuaBulan = $service->isClassRunningTwoMonths($latestKelas);

                if ($periodeSelesai && $ujianTerlaksana) {
                    $periodeUjianLabel = 'Selesai / Terlaksana';
                } elseif ($periodeSelesai) {
                    $periodeUjianLabel = 'Periode Selesai / Ujian Belum';
                } elseif ($berjalanDuaBulan) {
                    $periodeUjianLabel = 'Berjalan ≥ 2 bln (Ditutup)';
                } else {
                    $periodeUjianLabel = 'Sedang Berjalan / Belum Lengkap';
                }
            }

            $kesiapanPeriode = (!$latestKelas) || ($periodeSelesai && $ujianTerlaksana) || $berjalanDuaBulan;
            $memenuhiKuotaMinimal = $antreanCount >= 5 && $antreanCount <= 13;
            $isLayak = $memenuhiKuotaMinimal && $kesiapanPeriode;

            $hasil = $isLayak ? 'Layak' : 'Belum';
            $status = $antreanCount >= 13 && !$isLayak
                ? 'Pendaftaran Ditutup'
                : ($isLayak ? 'Siap Dibuka' : 'Menunggu');

            $catatan = $isLayak
                ? "Memenuhi syarat pembukaan kelompok baru ({$antreanCount} calon siswa: {$peminatCount} peminat + {$waitingListCount} waiting list, kondisi periode/ujian siap)."
                : ($antreanCount > 13
                    ? "Calon siswa melebihi batas maksimal 13 siswa ({$antreanCount} siswa). Pendaftaran kelompok ditutup."
                    : ($antreanCount < 5
                        ? "Calon siswa baru {$antreanCount} orang ({$peminatCount} peminat + {$waitingListCount} waiting list; minimal 5 siswa untuk membuka kelompok baru)."
                        : 'Periode pembelajaran atau ujian kelompok sebelumnya belum selesai.'));

            return [
                'level_id' => $level->id,
                'latest_kelas_id' => $latestKelas ? $latestKelas->id : null,
                'nama' => $nama,
                'jumlah_kelompok' => $level->kelas->count(),
                'peminat' => $peminatCount,
                'waiting_list' => $waitingListCount,
                'antrean' => $antreanCount,
                'pendaftaran_ditutup' => $antreanCount >= 13,
                'periode_ujian' => $periodeUjianLabel,
                'hasil' => $hasil,
                'status' => $status,
                'ringkasan_catatan' => $catatan,
            ];
        });
    }

    public function aturan(AturanPembukaanService $aturanService)
    {
        $rules = $aturanService->getRules();
        $statusInfo = $aturanService->getPrerequisiteAndQueueStatus($rules);

        $levels = Level::orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $jadwals = Jadwal::orderBy('id')->get();

        // Students who have prior course history (wajib tes penempatan Owner) or already have placement test records
        $existingTestsByPendaftaran = Schema::hasTable('tes_penempatans')
            ? TesPenempatan::with(['level', 'jadwal', 'kelas', 'owner'])
                ->get()
                ->keyBy('pendaftaran_id')
            : collect();

        $placementCandidates = Pendaftaran::with(['siswa', 'level', 'jadwal'])
            ->where(function ($q) use ($existingTestsByPendaftaran) {
                $q->where(function ($sub) {
                    $sub->whereRaw("LOWER(riwayat_kursus) LIKE '%pernah%'")
                        ->whereRaw("LOWER(riwayat_kursus) NOT LIKE '%belum%'");
                });
                if ($existingTestsByPendaftaran->isNotEmpty()) {
                    $q->orWhereIn('id', $existingTestsByPendaftaran->keys()->all());
                }
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (Pendaftaran $p) use ($existingTestsByPendaftaran) {
                $tes = $existingTestsByPendaftaran->get($p->id);
                return [
                    'pendaftaran' => $p,
                    'tes' => $tes,
                    'status_hasil' => $tes ? $tes->status_hasil : TesPenempatan::STATUS_BELUM_DINILAI,
                ];
            });

        $allSelectablePendaftarans = Pendaftaran::with(['siswa', 'jadwal'])
            ->where('status', '!=', 'Ditempatkan')
            ->whereRaw("LOWER(riwayat_kursus) LIKE '%pernah%'")
            ->whereRaw("LOWER(riwayat_kursus) NOT LIKE '%belum%'")
            ->orderByDesc('id')
            ->get();

        return view('owner.aturan', compact(
            'rules',
            'statusInfo',
            'levels',
            'jadwals',
            'placementCandidates',
            'allSelectablePendaftarans'
        ));
    }

    public function simpanTesPenempatanLangsung(Request $request, AturanPembukaanService $aturanService)
    {
        $request->validate([
            'pendaftaran_id' => ['required', 'exists:pendaftarans,id'],
        ], [
            'pendaftaran_id.required' => 'Pilih siswa yang akan dinilai terlebih dahulu.',
        ]);

        $pendaftaran = Pendaftaran::findOrFail((int) $request->input('pendaftaran_id'));

        return $this->simpanTesPenempatan($request, $pendaftaran, $aturanService);
    }

    public function simpanAturan(Request $request, AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'min_siswa' => ['required', 'integer', 'min:1', 'max:13'],
            'max_siswa' => ['required', 'integer', 'min:1', 'max:13', 'gte:min_siswa'],
            'prasyarat_periode_selesai' => ['nullable', 'boolean'],
            'prasyarat_ujian_terlaksana' => ['nullable', 'boolean'],
            'batas_waktu_pilihan_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'batas_waktu_dp_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'komponen_tes_text' => ['nullable', 'string', 'max:1000'],
        ], [
            'min_siswa.required' => 'Minimal siswa pembukaan kelompok wajib diisi.',
            'max_siswa.max' => 'Kapasitas maksimal kelompok kelas IEC tidak boleh melebihi 13 siswa.',
            'max_siswa.gte' => 'Maksimal siswa harus lebih besar atau sama dengan minimal siswa.',
        ]);

        $savePayload = [
            'min_siswa' => $validated['min_siswa'],
            'max_siswa' => $validated['max_siswa'],
            'prasyarat_periode_selesai' => $request->boolean('prasyarat_periode_selesai'),
            'prasyarat_ujian_terlaksana' => $request->boolean('prasyarat_ujian_terlaksana'),
            'komponen_tes_text' => $validated['komponen_tes_text'] ?? '',
        ];
        if (array_key_exists('batas_waktu_pilihan_jam', $validated) && $validated['batas_waktu_pilihan_jam'] !== null) {
            $savePayload['batas_waktu_pilihan_jam'] = $validated['batas_waktu_pilihan_jam'];
        }
        if (array_key_exists('batas_waktu_dp_jam', $validated) && $validated['batas_waktu_dp_jam'] !== null) {
            $savePayload['batas_waktu_dp_jam'] = $validated['batas_waktu_dp_jam'];
        }

        $aturanService->saveRules($savePayload);

        return redirect()->route('owner.aturan')
            ->with('success', 'Aturan pembukaan kelas dan konfigurasi penilaian tes berhasil disimpan.');
    }

    public function simpanTesPenempatan(Request $request, Pendaftaran $pendaftaran, AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'total_nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'level_id' => ['nullable', 'exists:levels,id'],
            'jadwal_id' => ['nullable', 'exists:jadwals,id'],
            'komponen_nama' => ['nullable', 'array'],
            'komponen_nama.*' => ['nullable', 'string', 'max:80'],
            'komponen_skor' => ['nullable', 'array'],
            'komponen_skor.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan_owner' => ['nullable', 'string', 'max:1000'],
        ], [
            'total_nilai.required' => 'Nilai hasil tes siswa wajib diisi agar sistem dapat menentukan kelas secara otomatis.',
            'total_nilai.max' => 'Nilai hasil tes maksimal 100.',
        ]);

        // Always use student's registered schedule preference unless explicitly provided
        $validated['jadwal_id'] = !empty($validated['jadwal_id'])
            ? (int) $validated['jadwal_id']
            : (int) $pendaftaran->jadwal_id;

        try {
            $tes = $aturanService->saveOwnerPlacementTest($pendaftaran, $validated, Auth::id());
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.aturan')->withErrors(['tes' => $e->getMessage()]);
        }

        $kelasLabel = $tes->level ? trim($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : 'Kelompok tujuan';

        $msg = $tes->status_hasil === TesPenempatan::STATUS_SELESAI_PENEMPATAN
            ? "Nilai tersimpan. Sistem otomatis menetapkan kelas {$kelasLabel} dan menghubungkan siswa ke kelompok yang tersedia."
            : "Nilai tersimpan. Sistem otomatis menetapkan kelas {$kelasLabel}. Karena kelompok belum dibuka/penuh, siswa masuk antrean Menunggu Pembukaan Kelas.";

        return redirect()->route('owner.aturan')->with('success', $msg);
    }

    public function tesPenempatan(Request $request)
    {
        $levels = Level::orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $existingTestsByPendaftaran = Schema::hasTable('tes_penempatans')
            ? TesPenempatan::with(['level', 'jadwal', 'kelas', 'owner'])
                ->get()
                ->keyBy('pendaftaran_id')
            : collect();

        // Hanya calon siswa dengan riwayat_kursus = Pernah (Belum Pernah tidak mengikuti tes penempatan)
        $allPriorStudents = Pendaftaran::with(['siswa', 'level', 'jadwal', 'kelas.level', 'kelas.jadwal'])
            ->whereRaw("LOWER(riwayat_kursus) LIKE '%pernah%'")
            ->whereRaw("LOWER(riwayat_kursus) NOT LIKE '%belum%'")
            ->orderByDesc('id')
            ->get()
            ->map(function (Pendaftaran $p) use ($existingTestsByPendaftaran) {
                $tes = $existingTestsByPendaftaran->get($p->id);
                $isEvaluated = $tes !== null
                    && $tes->dinilai_at !== null
                    && $tes->level_id !== null
                    && in_array($tes->status_hasil, [
                        TesPenempatan::STATUS_SUDAH_DINILAI,
                        TesPenempatan::STATUS_SELESAI_PENEMPATAN,
                    ], true);

                return [
                    'pendaftaran' => $p,
                    'tes' => $tes,
                    'is_evaluated' => $isEvaluated,
                    'status_evaluasi' => $isEvaluated ? $tes->status_hasil : TesPenempatan::STATUS_BELUM_DINILAI,
                ];
            });

        $pendingCandidates = $allPriorStudents->where('is_evaluated', false)->values();
        $evaluatedCandidates = $allPriorStudents->where('is_evaluated', true)->values();

        $selectedId = $request->query('pendaftaran_id') ? (int) $request->query('pendaftaran_id') : null;
        $selectedItem = $selectedId
            ? $allPriorStudents->first(fn (array $item) => (int) $item['pendaftaran']->id === $selectedId)
            : $pendingCandidates->first();

        return view('owner.tes-penempatan', compact(
            'levels',
            'pendingCandidates',
            'evaluatedCandidates',
            'selectedItem'
        ));
    }

    public function simpanEvaluasiTesPenempatan(Request $request, Pendaftaran $pendaftaran, AturanPembukaanService $aturanService)
    {
        if (!$aturanService->isPriorCourseStudent($pendaftaran)) {
            return redirect()->route('owner.tes-penempatan')
                ->withErrors(['tes' => 'Siswa dengan riwayat kursus Belum Pernah tidak mengikuti tes penempatan dan tetap mengikuti aturan siswa baru.']);
        }

        $validated = $request->validate([
            'jenis_kelas' => ['required', 'string', 'max:50'],
            'nama_level' => ['required', 'string', 'max:30'],
            'total_nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan_owner' => ['nullable', 'string', 'max:500'],
        ], [
            'jenis_kelas.required' => 'Pilih kategori kelas terlebih dahulu.',
            'nama_level.required' => 'Pilih level kelas terlebih dahulu.',
            'total_nilai.numeric' => 'Nilai tes harus berupa angka.',
        ]);

        $targetLevel = Level::where('jenis_kelas', $validated['jenis_kelas'])
            ->where('nama_level', $validated['nama_level'])
            ->first();

        if (!$targetLevel) {
            return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
                ->withInput()
                ->withErrors(['tes' => 'Kombinasi kategori kelas dan level tidak ditemukan di database.']);
        }

        if (!$pendaftaran->jadwal_id) {
            return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
                ->withErrors(['tes' => 'Siswa belum memiliki preferensi jadwal pilihan awal.']);
        }

        try {
            $tes = $aturanService->saveOwnerPlacementTest($pendaftaran, [
                'explicit_level_selection' => true,
                'level_id' => $targetLevel->id,
                'jadwal_id' => (int) $pendaftaran->jadwal_id,
                'total_nilai' => $validated['total_nilai'] ?? null,
                'catatan_owner' => $validated['catatan_owner'] ?? null,
            ], (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
                ->withInput()
                ->withErrors(['tes' => $e->getMessage()]);
        }

        $siswaNama = $pendaftaran->siswa ? $pendaftaran->siswa->nama : 'Siswa #' . $pendaftaran->siswa_id;
        $levelNama = $tes->level ? trim($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : trim($targetLevel->jenis_kelas . ' ' . $targetLevel->nama_level);

        return redirect()->route('owner.tes-penempatan')
            ->with('success', "Keputusan penempatan untuk {$siswaNama} ({$levelNama}) berhasil disimpan dan status penempatan telah diperbarui.");
    }

    // =========================================================================
    // WEWENANG KEUANGAN & VERIFIKASI PEMBAYARAN (EKSKLUSIF OWNER)
    // =========================================================================

    public function verifikasiPembayaran(WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'status_pembayaran');
        $hasDetailCols = Schema::hasColumn('pendaftarans', 'metode_pembayaran')
            && Schema::hasColumn('pendaftarans', 'nominal_dp');

        $pendaftarans = Pendaftaran::with(['siswa', 'level', 'jadwal', 'kelas.level', 'kelas.jadwal', 'verifier'])
            ->whereNotIn('status', [
                'Menunggu Pembukaan Kelas',
                'Menunggu Keputusan Siswa',
                'Menunggu Konfirmasi Keikutsertaan',
                'Dibatalkan oleh Siswa',
                'Dibatalkan',
            ])
            ->when($hasEligibilityCols, function ($q) {
                $q->orderByRaw("CASE WHEN status_pembayaran = 'Menunggu Verifikasi' THEN 0 WHEN status_pembayaran = 'Perlu Perbaikan' THEN 1 WHEN status_pembayaran = 'Menunggu Bukti Pembayaran' THEN 2 WHEN status_pembayaran = 'Belum Bayar' THEN 3 ELSE 4 END ASC");
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (Pendaftaran $p) use ($service, $hasDetailCols) {
                $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                $jenis = $lvl ? $lvl->jenis_kelas : null;
                $nominal = ($hasDetailCols && $p->nominal_dp)
                    ? (int) $p->nominal_dp
                    : $service->resolveNominalDp($jenis);

                $summary = $service->getPaymentSummary($p);
                $p->resolved_nominal_dp = $nominal;
                $p->payment_summary = $summary;
                $p->resolved_total_biaya = $summary['total_biaya'];
                $p->resolved_total_terverifikasi = $summary['total_terverifikasi'];
                $p->resolved_sisa_tagihan = $summary['sisa_tagihan'];
                $p->resolved_status_tagihan = $summary['status_tagihan'];
                $p->pending_tx = $summary['pending_tx'];
                $p->latest_tx = $summary['latest_tx'];
                $p->has_proof_file = !empty($p->bukti_pembayaran)
                    && Storage::disk('local')->exists($p->bukti_pembayaran);

                return $p;
            });

        $histories = Schema::hasTable('pembayaran_status_histories')
            ? PembayaranStatusHistory::with(['pendaftaran.siswa', 'transaksi', 'actor'])
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
            : collect();

        $menungguKonfirmasiOwner = Schema::hasTable('pembayaran_transaksis')
            ? PembayaranTransaksi::with(['pendaftaran.siswa', 'pendaftaran.level', 'adminReviewer'])
                ->where('status', PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER)
                ->orderBy('admin_reviewed_at')
                ->orderBy('id')
                ->get()
            : collect();

        return response()->json([
            'pendaftarans' => $pendaftarans,
            'menunggu_konfirmasi_owner' => $menungguKonfirmasiOwner,
            'histories' => $histories,
        ]);
    }

    public function lihatBuktiPembayaran(Pendaftaran $pendaftaran)
    {
        if (!$pendaftaran->bukti_pembayaran || !Storage::disk('local')->exists($pendaftaran->bukti_pembayaran)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($pendaftaran->bukti_pembayaran);
    }

    public function lihatBuktiTransaksi(PembayaranTransaksi $transaksi)
    {
        if (!$transaksi->bukti_pembayaran || !Storage::disk('local')->exists($transaksi->bukti_pembayaran)) {
            abort(404, 'Bukti pembayaran transaksi tidak ditemukan.');
        }

        return Storage::disk('local')->response($transaksi->bukti_pembayaran);
    }

    public function prosesVerifikasiPembayaran(Request $request, Pendaftaran $pendaftaran, WaitingListService $service)
    {
        $rawKeputusan = (string) $request->input('keputusan', '');
        $normalizedKeputusan = $rawKeputusan === 'valid' ? 'konfirmasi' : $rawKeputusan;
        $needsInternalNote = in_array($normalizedKeputusan, ['tahan', 'kembalikan_admin', 'tolak'], true);

        $request->validate([
            'keputusan' => ['required', 'in:konfirmasi,valid,tahan,kembalikan_admin,tolak'],
            'catatan_pembayaran' => $needsInternalNote
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ], [
            'keputusan.required' => 'Silakan pilih keputusan konfirmasi Owner.',
            'keputusan.in' => 'Keputusan Owner harus konfirmasi, tolak, tahan, atau kembalikan_admin.',
            'catatan_pembayaran.required' => 'Alasan wajib diisi apabila menolak, menahan, atau mengembalikan pembayaran.',
            'catatan_pembayaran.min' => 'Alasan minimal berisi 5 karakter.',
        ]);

        $transaksiId = $request->filled('transaksi_id') ? (int) $request->input('transaksi_id') : null;

        try {
            $service->confirmPaymentByOwner(
                $pendaftaran,
                $normalizedKeputusan,
                $request->input('catatan_pembayaran'),
                (int) Auth::id(),
                $transaksiId
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')
                ->withErrors(['verifikasi' => $e->getMessage()]);
        }

        $summaryAfter = $service->getPaymentSummary($pendaftaran->fresh());
        if ($normalizedKeputusan === 'konfirmasi') {
            $msg = $summaryAfter['is_lunas']
                ? 'Pembayaran disetujui oleh Owner. Status tagihan siswa kini Lunas (Terverifikasi).'
                : 'Pembayaran disetujui oleh Owner (Terverifikasi).';
        } elseif ($normalizedKeputusan === 'tolak') {
            $msg = 'Pembayaran ditolak oleh Owner dengan alasan tercatat. Status berubah menjadi Perlu Perbaikan.';
        } elseif ($normalizedKeputusan === 'kembalikan_admin') {
            $msg = 'Konfirmasi ditahan dan transaksi dikembalikan ke Admin untuk pemeriksaan ulang.';
        } else {
            $msg = 'Konfirmasi pembayaran ditahan oleh Owner dengan catatan pemeriksaan internal.';
        }

        return redirect()->route('owner.dashboard')->with('success', $msg);
    }

    public function kelolaRekening()
    {
        $rekening = RekeningResmi::activeBankSettings();
        $daftarRekening = Schema::hasTable('rekening_resmis')
            ? RekeningResmi::with('updater')->orderByDesc('id')->get()
            : collect();

        return response()->json([
            'active' => $rekening,
            'history' => $daftarRekening,
        ]);
    }

    public function simpanRekening(Request $request)
    {
        $validated = $request->validate([
            'nama_bank' => ['required', 'string', 'max:100'],
            'nama_pemilik' => ['required', 'string', 'max:150'],
            'nomor_rekening' => ['required', 'string', 'regex:/^[0-9\-\s]{6,40}$/'],
        ], [
            'nama_bank.required' => 'Nama bank resmi wajib diisi.',
            'nama_pemilik.required' => 'Nama pemilik rekening wajib diisi.',
            'nomor_rekening.required' => 'Nomor rekening resmi wajib diisi.',
            'nomor_rekening.regex' => 'Format nomor rekening tidak valid (hanya angka/spasi/strip, minimal 6 karakter).',
        ]);

        DB::transaction(function () use ($validated) {
            RekeningResmi::where('is_active', true)->update(['is_active' => false]);

            RekeningResmi::create([
                'nama_bank' => trim($validated['nama_bank']),
                'nama_pemilik' => trim($validated['nama_pemilik']),
                'nomor_rekening' => trim($validated['nomor_rekening']),
                'is_active' => true,
                'updated_by' => Auth::id(),
            ]);
        });

        return redirect()->route('owner.dashboard')
            ->with('success', 'Informasi rekening resmi IEC berhasil diperbarui oleh Owner.');
    }

    public function riwayatKeuangan()
    {
        $transaksis = Schema::hasTable('pembayaran_transaksis')
            ? PembayaranTransaksi::with(['pendaftaran.siswa', 'pendaftaran.level', 'adminReviewer', 'verifier'])
                ->orderByDesc('id')
                ->get()
            : collect();

        $histories = Schema::hasTable('pembayaran_status_histories')
            ? PembayaranStatusHistory::with(['pendaftaran.siswa', 'transaksi', 'actor'])
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        return response()->json([
            'transaksis' => $transaksis,
            'histories' => $histories,
        ]);
    }

    public function pengaturanQris(Request $request)
    {
        $qris = QrisSetting::current();
        $qrisHasImage = $qris && $qris->hasImageFile();
        $qrisActive = $qris && $qris->isAvailableForStudents();

        if ($request->wantsJson()) {
            return response()->json([
                'qris' => $qris,
                'has_image' => $qrisHasImage,
                'is_active' => $qrisActive,
            ]);
        }

        return view('owner.pengaturan-qris', compact('qris', 'qrisHasImage', 'qrisActive'));
    }

    public function uploadQris(Request $request)
    {
        $request->validate([
            'qris_image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:4096'],
        ], [
            'qris_image.required' => 'Silakan pilih foto QRIS resmi IEC terlebih dahulu.',
            'qris_image.mimes' => 'Format gambar QRIS harus JPG, JPEG, atau PNG.',
            'qris_image.max' => 'Ukuran file gambar QRIS maksimal 4 MB.',
        ]);

        $setting = QrisSetting::current() ?: new QrisSetting();
        $oldPath = $setting->image_path;
        $newPath = $request->file('qris_image')->store('qris', 'public');

        $setting->image_path = $newPath;
        $setting->is_active = true;
        $setting->updated_by = Auth::id();
        $setting->save();

        if ($oldPath && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $targetRoute = str_contains((string) url()->previous(), '/owner/pengaturan-qris')
            ? route('owner.pengaturan-qris')
            : route('owner.dashboard');

        return redirect($targetRoute)
            ->with('success', 'Gambar QRIS resmi IEC berhasil disimpan dan diaktifkan oleh Owner.');
    }

    public function toggleQris()
    {
        $targetRoute = str_contains((string) url()->previous(), '/owner/pengaturan-qris')
            ? route('owner.pengaturan-qris')
            : route('owner.dashboard');

        $setting = QrisSetting::current();
        if (!$setting || !$setting->hasImageFile()) {
            return redirect($targetRoute)
                ->withErrors(['qris' => 'Belum ada gambar QRIS yang diunggah. Unggah foto QRIS resmi IEC terlebih dahulu.']);
        }

        $setting->is_active = !$setting->is_active;
        $setting->updated_by = Auth::id();
        $setting->save();

        $msg = $setting->is_active
            ? 'QRIS resmi IEC berhasil diaktifkan oleh Owner.'
            : 'QRIS resmi IEC berhasil dinonaktifkan oleh Owner.';

        return redirect($targetRoute)->with('success', $msg);
    }

    public function laporan(Request $request, WaitingListService $service)
    {
        $selectedLevelId = $request->filled('level_id') ? (int) $request->input('level_id') : null;
        $selectedMetode = trim((string) $request->input('metode', ''));

        $levels = Level::orderBy('jenis_kelas')->orderBy('nama_level')->get();

        $totalCalonSiswa = Pendaftaran::when($selectedLevelId, fn ($q) => $q->where('level_id', $selectedLevelId))->count();
        $totalWaitingList = WaitingList::where('status', 'Menunggu')
            ->when($selectedLevelId, function ($q) use ($selectedLevelId) {
                $q->whereHas('pendaftaran', fn ($pq) => $pq->where('level_id', $selectedLevelId));
            })
            ->count();
        $totalKelompokKelas = Kelas::when($selectedLevelId, fn ($q) => $q->where('level_id', $selectedLevelId))->count();
        $kapasitasMaksimal = 13;

        $hasTxTable = Schema::hasTable('pembayaran_transaksis');
        $danaTerverifikasi = 0;
        $txTerverifikasiCount = 0;
        $danaMenunggu = 0;
        $txMenungguCount = 0;
        $danaPerMetode = collect();
        $transaksiTerbaru = collect();
        $siswaLunasCount = 0;
        $siswaDpCount = 0;

        if ($hasTxTable) {
            $baseTxQuery = PembayaranTransaksi::query()
                ->when($selectedLevelId, function ($q) use ($selectedLevelId) {
                    $q->whereHas('pendaftaran', fn ($pq) => $pq->where('level_id', $selectedLevelId));
                })
                ->when($selectedMetode !== '', function ($q) use ($selectedMetode) {
                    $q->where('metode_pembayaran', $selectedMetode);
                });

            $verifiedQuery = (clone $baseTxQuery)->where('status', PembayaranTransaksi::STATUS_TERVERIFIKASI);
            $danaTerverifikasi = (int) (clone $verifiedQuery)->sum('nominal');
            $txTerverifikasiCount = (int) (clone $verifiedQuery)->count();

            $pendingQuery = (clone $baseTxQuery)->whereIn('status', PembayaranTransaksi::PENDING_STATUSES);
            $danaMenunggu = (int) (clone $pendingQuery)->sum('nominal');
            $txMenungguCount = (int) (clone $pendingQuery)->count();

            $danaPerMetode = (clone $verifiedQuery)
                ->select('metode_pembayaran', DB::raw('COUNT(*) as jumlah_transaksi'), DB::raw('SUM(nominal) as total_nominal'))
                ->groupBy('metode_pembayaran')
                ->orderByDesc('total_nominal')
                ->get();

            $transaksiTerbaru = (clone $baseTxQuery)
                ->with(['pendaftaran.siswa', 'pendaftaran.level', 'pendaftaran.kelas.level', 'verifier'])
                ->latest()
                ->limit(15)
                ->get();

            $summaryCache = [];
            foreach ($transaksiTerbaru as $tx) {
                if ($tx->pendaftaran) {
                    $pid = $tx->pendaftaran->id;
                    if (!isset($summaryCache[$pid])) {
                        $summaryCache[$pid] = $service->getPaymentSummary($tx->pendaftaran);
                    }
                    $tx->tagihan_summary = $summaryCache[$pid];
                } else {
                    $tx->tagihan_summary = null;
                }
            }

            $verifiedPendaftaranIds = (clone $verifiedQuery)->distinct()->pluck('pendaftaran_id')->filter();
            if ($verifiedPendaftaranIds->isNotEmpty()) {
                $verifiedPendaftarans = Pendaftaran::with(['level', 'kelas.level'])
                    ->whereIn('id', $verifiedPendaftaranIds)
                    ->get();
                foreach ($verifiedPendaftarans as $vp) {
                    $sum = $summaryCache[$vp->id] ?? $service->getPaymentSummary($vp);
                    if (!empty($sum['is_lunas'])) {
                        $siswaLunasCount++;
                    } elseif (!empty($sum['has_verified_dp'])) {
                        $siswaDpCount++;
                    }
                }
            }
        }

        $wlCountsByLevel = WaitingList::where('waiting_lists.status', 'Menunggu')
            ->join('pendaftarans', 'pendaftarans.id', '=', 'waiting_lists.pendaftaran_id')
            ->select('pendaftarans.level_id', DB::raw('COUNT(*) as total'))
            ->groupBy('pendaftarans.level_id')
            ->pluck('total', 'level_id');

        $wlSummaryRows = $levels
            ->when($selectedLevelId, fn ($col) => $col->where('id', $selectedLevelId))
            ->map(function (Level $lvl) use ($wlCountsByLevel) {
                $count = (int) ($wlCountsByLevel->get($lvl->id) ?? 0);
                return [
                    'nama' => trim($lvl->jenis_kelas . ' ' . $lvl->nama_level),
                    'count' => $count,
                ];
            })
            ->values();

        $maxWlCount = max(1, (int) $wlSummaryRows->max('count'));
        $wlSummaryRows = $wlSummaryRows->map(function (array $row) use ($maxWlCount) {
            $row['pct'] = $row['count'] > 0 ? max(8, (int) round(($row['count'] / $maxWlCount) * 100)) : 0;
            return $row;
        });

        $qris = QrisSetting::current();
        $qrisActive = $qris && $qris->isAvailableForStudents();

        return view('owner.laporan', compact(
            'levels',
            'selectedLevelId',
            'selectedMetode',
            'totalCalonSiswa',
            'totalWaitingList',
            'totalKelompokKelas',
            'kapasitasMaksimal',
            'danaTerverifikasi',
            'txTerverifikasiCount',
            'danaMenunggu',
            'txMenungguCount',
            'danaPerMetode',
            'transaksiTerbaru',
            'siswaLunasCount',
            'siswaDpCount',
            'wlSummaryRows',
            'qrisActive'
        ));
    }
}
