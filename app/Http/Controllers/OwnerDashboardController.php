<?php

namespace App\Http\Controllers;

use App\Models\ChatPesan;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Notifikasi;
use App\Models\PembayaranStatusHistory;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\QrisSetting;
use App\Models\RekeningResmi;
use App\Models\Siswa;
use App\Models\TesPenempatan;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class OwnerDashboardController extends Controller
{
    public function index(WaitingListService $service, AturanPembukaanService $aturanService)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $totalPendaftar = Pendaftaran::count();

        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');

        $officialWlQuery = WaitingList::where('status', 'Menunggu')
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->whereNotIn('id', $placedWlIds)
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
            $baseCatWl = $kelasIds->isEmpty()
                ? null
                : WaitingList::where('status', 'Menunggu')
                    ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                        $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                    })
                    ->whereIn('kelas_id', $kelasIds)
                    ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols) {
                        if ($hasEligibilityCols) {
                            $q->where('penempatan_oleh_owner', true)
                                ->whereNotNull('kelas_id')
                                ->where('status_pembayaran', 'Terverifikasi');
                        }
                    });

            $wlCountBaru = $baseCatWl
                ? (clone $baseCatWl)->whereHas('pendaftaran', fn ($q) => $service->applyTrackFilterToPendaftaranQuery($q, WaitingListService::JALUR_SISWA_BARU))->count()
                : 0;
            $wlCountPernah = $baseCatWl
                ? (clone $baseCatWl)->whereHas('pendaftaran', fn ($q) => $service->applyTrackFilterToPendaftaranQuery($q, WaitingListService::JALUR_PERNAH_KURSUS))->count()
                : 0;
            $wlCount = $wlCountBaru + $wlCountPernah;

            return [
                'nama' => trim($level->jenis_kelas . ' ' . $level->nama_level),
                'count' => $wlCount,
                'count_baru' => $wlCountBaru,
                'count_pernah' => $wlCountPernah,
                'pct' => min(100, round(($wlCount / 13) * 100)),
            ];
        });

        // Candidates waiting for Owner's confirmation or first schedule offer
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');
        $hasOffersTable = Schema::hasTable('penawaran_jadwals');

        $pendingOwnerCandidates = Pendaftaran::with(['siswa', 'jadwal', 'level', 'kelas.level', 'kelas.jadwal'])
            ->whereNotIn('status', [
                'Ditempatkan',
                'Dibatalkan',
                'Dibatalkan oleh Siswa',
                'Dibatalkan Siswa',
                'Menunggu Pembukaan Kelas',
                'Tidak Melanjutkan Tawaran Kelas',
                'Kedaluwarsa',
            ])
            ->when($hasAlurCol, function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('status_alur')
                        ->orWhereNotIn('status_alur', [
                            Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
                            Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                            Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN,
                            Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                            Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                            Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                            Pendaftaran::STATUS_ALUR_WAITING_LIST,
                            Pendaftaran::STATUS_ALUR_DITEMPATKAN,
                            Pendaftaran::STATUS_ALUR_DIKONFIRMASI,
                        ]);
                });
            })
            ->when($hasOffersTable, function ($q) {
                // Jika Owner SUDAH mengirim penawaran aktif/diterima/ditutup, jangan tampilkan lagi di antrean Penawaran Pertama
                $q->whereDoesntHave('penawaranJadwals', function ($oq) {
                    $oq->whereIn('status_penawaran', [
                        PenawaranJadwal::STATUS_MENUNGGU_RESPONS,
                        PenawaranJadwal::STATUS_DITERIMA,
                        PenawaranJadwal::STATUS_TIDAK_SESUAI,
                        PenawaranJadwal::STATUS_DITUTUP,
                        PenawaranJadwal::STATUS_DIBATALKAN,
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
                $q->whereIn('status', ['Ditempatkan', 'Menunggu Pembukaan Kelas'])->orWhereIn('id', $placedWlIds);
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

        $allActiveClassesForWarnings = Kelas::with(['level', 'jadwal'])
            ->whereNotNull('jadwal_id')
            ->get();

        $reopenableKelas = $allActiveClassesForWarnings
            ->filter(function (Kelas $k) use ($service) {
                $maxKuota = min((int) ($k->kuota ?? 13), 13);
                return $service->resolveAdmissionStatus($k) === 'Penuh'
                    && (int) $k->jumlah_siswa < $maxKuota
                    && !$service->isClassClosedByMaterial($k)
                    && $service->resolveClassStatus($k) !== 'Selesai';
            })
            ->values();

        $materialWarnings = $allActiveClassesForWarnings
            ->map(function (Kelas $k) use ($service) {
                $summary = $service->getMaterialProgressSummary($k);
                if (!$summary['is_warning']) {
                    return null;
                }
                return [
                    'kelas_id' => $k->id,
                    'nama_kelompok' => $k->displayCleanGroupName(),
                    'jadwal' => $k->jadwal ? $k->jadwal->deskripsi : '-',
                    'label' => $summary['label'],
                    'message' => $summary['warning_message'],
                ];
            })
            ->filter()
            ->values();

        $recentVerifiedPayments = Schema::hasTable('pembayaran_transaksis')
            ? PembayaranTransaksi::with([
                'pendaftaran.siswa',
                'pendaftaran.level',
                'pendaftaran.jadwal',
                'pendaftaran.kelas.level',
                'pendaftaran.kelas.jadwal',
                'verifier',
                'adminReviewer',
            ])
                ->where('status', PembayaranTransaksi::STATUS_TERVERIFIKASI)
                ->orderByDesc('verified_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get()
            : collect();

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

        $openingRules = $aturanService->getRules();
        $openingEligibilityMap = [];
        $kelolaJenjangOptions = Kelas::KELOMPOK_JENJANG;
        foreach ($levels as $lvl) {
            foreach ($jadwals as $jdw) {
                foreach ($kelolaJenjangOptions as $jenjangGroup) {
                    $evalJenjang = $aturanService->evaluateGroupEligibility((int) $lvl->id, (int) $jdw->id, $openingRules, $jenjangGroup);
                    $openingEligibilityMap[$lvl->id . ':' . $jdw->id . ':' . $jenjangGroup] = [
                        'jenjang_pendidikan' => $jenjangGroup,
                        'jumlah_calon_siswa' => $evalJenjang['jumlah_calon_siswa'],
                        'jumlah_peminat' => $evalJenjang['jumlah_peminat'],
                        'jumlah_waiting_list' => $evalJenjang['jumlah_waiting_list'],
                        'min_siswa' => $evalJenjang['min_siswa'],
                        'max_siswa' => $evalJenjang['max_siswa'],
                        'kekurangan_siswa' => $evalJenjang['kekurangan_siswa'],
                        'memenuhi_batas_minimum' => $evalJenjang['memenuhi_batas_minimum'],
                        'melebihi_kuota_maksimal' => $evalJenjang['melebihi_kuota_maksimal'],
                        'status_pembukaan' => $evalJenjang['status_pembukaan'],
                        'pesan_minimum' => $evalJenjang['pesan_minimum'],
                        'periode_terpenuhi' => $evalJenjang['periode_terpenuhi'],
                        'ujian_terpenuhi' => $evalJenjang['ujian_terpenuhi'],
                        'kelas_tersedia' => $evalJenjang['kelas_tersedia'],
                        'is_layak' => $evalJenjang['is_layak'],
                        'alasan' => $evalJenjang['alasan'],
                    ];
                }
            }
        }

        $chatSummaryBySiswa = [];
        if (Schema::hasTable('chat_pesans') && $pendingOwnerCandidates->isNotEmpty()) {
            $candidateSiswaIds = $pendingOwnerCandidates->pluck('siswa_id')->filter()->unique()->values();
            if ($candidateSiswaIds->isNotEmpty()) {
                $chatRows = ChatPesan::whereIn('siswa_id', $candidateSiswaIds)
                    ->selectRaw("siswa_id, COUNT(*) as total, SUM(CASE WHEN pengirim_role = 'Siswa' AND dibaca_at IS NULL THEN 1 ELSE 0 END) as unread")
                    ->groupBy('siswa_id')
                    ->get();
                foreach ($chatRows as $cr) {
                    $chatSummaryBySiswa[(int) $cr->siswa_id] = [
                        'total' => (int) $cr->total,
                        'unread' => (int) $cr->unread,
                    ];
                }
            }
        }

        $candidateMeta = [];
        foreach ($pendingOwnerCandidates as $cand) {
            $isPrior = $aturanService->isPriorCourseStudent($cand);
            $resolvedLevel = $cand->level;
            if (!$resolvedLevel && !$isPrior) {
                $resolvedLevel = $aturanService->resolveEntryLevelForBeginner((string) $cand->jenjang_pendidikan);
            }

            $availStatus = 'Belum Ditentukan';
            $availTone = 'amber';
            $availDetail = 'Menunggu evaluasi tes penempatan offline';
            $sisaSlot = 0;

            if ($resolvedLevel && $cand->jadwal_id) {
                $avail = $aturanService->evaluateScheduleAvailability($resolvedLevel, (int) $cand->jadwal_id, $cand->jenjang_pendidikan);
                $availStatus = $avail['status_jadwal'];
                if ($avail['can_open'] && $avail['kelas']) {
                    $kap = min((int) ($avail['kelas']->kuota ?? 13), 13);
                    $sisaSlot = max(0, $kap - (int) $avail['kelas']->jumlah_siswa);
                    $availTone = 'green';
                    $availDetail = 'Kelompok aktif tersedia (sisa ' . $sisaSlot . ' slot)';
                } elseif ($availStatus === 'Belum Dibuka') {
                    $availTone = 'amber';
                    $availDetail = 'Belum ada kelompok dibuka pada jadwal ini';
                } elseif ($availStatus === 'Penuh') {
                    $availTone = 'danger';
                    $availDetail = 'Kelompok penuh (13/13 siswa)';
                } else {
                    $availTone = 'danger';
                    $availDetail = 'Kelompok tidak menerima siswa baru (' . $availStatus . ')';
                }
            } elseif ($resolvedLevel) {
                $availStatus = 'Belum Dibuka';
                $availTone = 'amber';
                $availDetail = 'Preferensi jadwal belum dipilih';
            }

            $candidateMeta[$cand->id] = [
                'is_prior' => $isPrior,
                'resolved_level_id' => $resolvedLevel ? (int) $resolvedLevel->id : null,
                'resolved_level_label' => $resolvedLevel
                    ? trim($resolvedLevel->jenis_kelas . ' ' . $resolvedLevel->nama_level)
                    : null,
                'avail_status' => $availStatus,
                'avail_tone' => $availTone,
                'avail_detail' => $availDetail,
                'sisa_slot' => $sisaSlot,
            ];
        }

        $fonnteConfigured = app(WhatsAppService::class)->isConfigured();
        $chartSeries = Pendaftaran::buildRegistrationChartSeries('Asia/Makassar');
        $chart7DaysLabels = $chartSeries['chart7DaysLabels'];
        $chart7DaysValues = $chartSeries['chart7DaysValues'];
        $chartMonthlyLabels = $chartSeries['chartMonthlyLabels'];
        $chartMonthlyValues = $chartSeries['chartMonthlyValues'];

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
            'materialWarnings',
            'recentVerifiedPayments',
            'pendingOwnerPayments',
            'openingRules',
            'openingEligibilityMap',
            'chatSummaryBySiswa',
            'candidateMeta',
            'fonnteConfigured',
            'kelolaJenjangOptions',
            'chart7DaysLabels',
            'chart7DaysValues',
            'chartMonthlyLabels',
            'chartMonthlyValues'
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
            // Owner tidak boleh melewati konfirmasi siswa: kelas final & tagihan DP baru ada
            // setelah siswa menerima penawaran. Endpoint ini hanya mengirim penawaran.
            $service->sendScheduleOfferByOwner($pendaftaran, $kelas, Auth::id(), false);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['penempatan' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penawaran konfirmasi jadwal berhasil dikirim. Siswa perlu mengonfirmasi sebelum masuk ke pembayaran DP.');
    }

    public function previewPenawaranWa(
        Request $request,
        Pendaftaran $pendaftaran,
        WaitingListService $wlService,
        WhatsAppService $waService
    ) {
        $validated = $request->validate([
            'mode' => ['required', 'in:kirim_kelas,opsi_a,opsi_b,opsi_c,kirim_tidak_tersedia'],
            'kelas_id' => ['nullable', 'required_if:mode,kirim_kelas', 'required_if:mode,opsi_a', 'exists:kelas,id'],
        ], [
            'kelas_id.required_if' => 'Pilih kelompok kelas aktif terlebih dahulu sebelum melihat pratinjau pesan.',
        ]);

        $mode = (string) $validated['mode'];
        $kelas = null;

        if (in_array($mode, ['kirim_kelas', 'opsi_a'], true)) {
            $kelas = Kelas::with(['level', 'jadwal'])->findOrFail((int) $validated['kelas_id']);
            if (!$wlService->isClassAcceptingStudents($kelas, $pendaftaran->jenjang_pendidikan)) {
                return response()->json([
                    'message' => 'Kelompok kelas yang dipilih tidak menerima siswa baru (penuh, >= 2 bulan, ditutup, atau jenjang tidak sesuai).',
                ], 422);
            }
            if ($pendaftaran->level_id && (int) $kelas->level_id !== (int) $pendaftaran->level_id) {
                return response()->json([
                    'message' => 'Kategori/level kelompok kelas tidak sesuai dengan penempatan siswa.',
                ], 422);
            }
        }

        return response()->json($waService->buildOfferPreviewPayload($pendaftaran, $mode, $kelas));
    }

    public function kirimPenawaranPertama(Request $request, Pendaftaran $pendaftaran, WaitingListService $service)
    {
        $rawMode = (string) $request->input('mode', 'kirim_kelas');
        if (in_array($rawMode, ['opsi_b', 'opsi_c', 'kirim_tidak_tersedia'], true)) {
            $optionMode = $rawMode === 'opsi_c' ? 'opsi_c' : 'opsi_b';
            $aturanService = app(AturanPembukaanService::class);
            $rules = $aturanService->getRules();

            // Opsi B maupun Opsi C TIDAK otomatis membatalkan/menempatkan pendaftaran;
            // siswa tetap melakukan konfirmasi pilihan melalui website Synvora IEC.
            $pUpdate = [
                'status' => 'Menunggu Konfirmasi Siswa',
            ];
            if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $pUpdate['kelas_id'] = null;
            }
            if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                $pUpdate['penempatan_oleh_owner'] = false;
            }
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM;
                $pUpdate['batas_waktu_pilihan_at'] = now()->addHours(max(1, (int) ($rules['batas_waktu_pilihan_jam'] ?? 48)));
                $pUpdate['pengingat_pilihan_sent_at'] = null;
            }
            $pendaftaran->update($pUpdate);

            $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
            if ($pendaftaran->siswa) {
                $pendaftaran->siswa->update(['status' => 'Menunggu Konfirmasi Siswa']);
                $lvlName = $pendaftaran->level ? trim($pendaftaran->level->jenis_kelas . ' ' . $pendaftaran->level->nama_level) : 'Kelompok tujuan';
                $jdwName = $pendaftaran->jadwal ? $pendaftaran->jadwal->deskripsi : '-';
                \App\Models\Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
                \App\Models\Notifikasi::create([
                    'siswa_id' => $pendaftaran->siswa_id,
                    'jenis_notifikasi' => 'Penempatan',
                    'judul' => $optionMode === 'opsi_c'
                        ? 'Informasi Pembatalan / Penawaran Jadwal'
                        : 'Pemberitahuan Menunggu Pembukaan Kelas (Opsi B)',
                    'pesan' => $optionMode === 'opsi_c'
                        ? "Jadwal pilihan awal ({$jdwName}) untuk {$lvlName} saat ini belum tersedia. Jika tidak ingin menunggu pembukaan kelas, Anda dapat mengonfirmasi pembatalan melalui menu Penawaran Jadwal di website IEC."
                        : "Jadwal pilihan awal ({$jdwName}) untuk {$lvlName} saat ini belum tersedia. Silakan buka menu Penawaran Jadwal untuk mengonfirmasi pilihan menunggu pembukaan kelas (belum perlu membayar DP).",
                    'tanggal_kirim' => now(),
                    'status_baca' => false,
                ]);
            }

            $labelOpsi = $optionMode === 'opsi_c' ? 'Informasi Pembatalan' : 'Pemberitahuan Menunggu Kelas Dibuka';

            return redirect()->route('owner.dashboard')
                ->with('success', $labelOpsi . ' berhasil dikirim. Notifikasi langsung ditampilkan di Dashboard Siswa.');
        }

        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
        ], [
            'kelas_id.required' => 'Pilih kelompok kelas aktif yang akan ditawarkan.',
        ]);

        $kelas = Kelas::with(['level', 'jadwal'])->findOrFail($validated['kelas_id']);

        try {
            $offer = $service->sendScheduleOfferByOwner($pendaftaran, $kelas, Auth::id(), false);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors(['penempatan' => $e->getMessage()]);
        }

        return redirect()->route('owner.dashboard')
            ->with('success', 'Penawaran jadwal berhasil dikirim. Notifikasi langsung ditampilkan di Dashboard Siswa (Status: Menunggu Respons Siswa).');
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

        // Only eligible classes matching the SAME jenis kelas, level (level_id), AND jenjang group
        $targetLevelId = $offer->kelas ? $offer->kelas->level_id : $pendaftaran->level_id;
        $studentJenjang = $pendaftaran->jenjang_pendidikan;
        $alternativeClasses = Kelas::with(['level', 'jadwal'])
            ->where('level_id', $targetLevelId)
            ->when($studentJenjang && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($studentJenjang) {
                $q->forJenjangGroup($studentJenjang);
            })
            ->whereNotNull('jadwal_id')
            ->orderBy('jadwal_id')
            ->get()
            ->filter(fn (Kelas $k) => $service->isClassAcceptingStudents($k, $studentJenjang) && $k->jadwal !== null)
            ->values();

        $waHistory = Schema::hasTable('whatsapp_notifications')
            ? WhatsappNotification::where('pendaftaran_id', $pendaftaran->id)
                ->orderByDesc('id')
                ->get()
            : collect();
        $latestWa = $waHistory->first();

        return view('owner.penawaran-detail', compact(
            'offer',
            'pendaftaran',
            'history',
            'alternativeClasses',
            'waHistory',
            'latestWa'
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
            'jenjang_pendidikan' => ['nullable', 'in:SD,SMP,SMA,SMK,SMA/SMK,Umum'],
            'nama_kelompok' => ['nullable', 'string', 'max:120'],
            'nama_guru' => ['required', 'string', 'max:120'],
            'periode_mulai' => ['required', 'date'],
            'kuota' => ['nullable', 'integer', 'min:5', 'max:13'],
        ], [
            'level_id.required' => 'Pilih jenis kelas dan level.',
            'jadwal_id.required' => 'Pilih jadwal kelas.',
            'jenjang_pendidikan.in' => 'Kelompok jenjang harus salah satu dari SD, SMP, SMA/SMK, atau Umum.',
            'nama_guru.required' => 'Nama guru pengajar wajib diisi.',
            'periode_mulai.required' => 'Tanggal mulai kelas wajib diisi.',
            'kuota.min' => 'Kapasitas kelas minimal adalah 5 siswa.',
            'kuota.max' => 'Kapasitas maksimal kelas adalah 13 siswa.',
        ]);

        if (!empty($validated['jenjang_pendidikan'])) {
            $validated['jenjang_pendidikan'] = Kelas::normalizeJenjangGroup((string) $validated['jenjang_pendidikan']);
        }

        try {
            $result = $aturanService->openEligibleGroupByOwner(
                (int) $validated['level_id'],
                (int) $validated['jadwal_id'],
                $validated
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.dashboard')->withErrors([
                'kelas' => $e->getMessage(),
            ]);
        }

        if (!empty($result['already_opened'])) {
            return redirect()->route('owner.dashboard')
                ->with('success', 'Kelompok kelas ini sudah dibuka sebelumnya (tidak ada notifikasi ganda yang dikirim).');
        }

        $linkedCount = (int) ($result['notified_count'] ?? 0);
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
            'jenjang_pendidikan' => ['nullable', 'in:SD,SMP,SMA,SMK,SMA/SMK,Umum'],
            'nama_kelompok' => ['nullable', 'string', 'max:120'],
            'nama_guru' => ['nullable', 'string', 'max:120'],
            'periode_mulai' => ['nullable', 'date'],
            'kuota' => ['nullable', 'integer', 'min:5', 'max:13'],
        ], [
            'level_id.required' => 'Pilih jenis kelas dan level.',
            'jadwal_id.required' => 'Pilih jadwal kelompok kelas.',
            'jenjang_pendidikan.in' => 'Kelompok jenjang harus salah satu dari SD, SMP, SMA/SMK, atau Umum.',
            'kuota.min' => 'Kapasitas minimal kelompok kelas adalah 5 siswa.',
            'kuota.max' => 'Kapasitas maksimal kelompok kelas adalah 13 siswa.',
        ]);

        if (!empty($validated['jenjang_pendidikan'])) {
            $validated['jenjang_pendidikan'] = Kelas::normalizeJenjangGroup((string) $validated['jenjang_pendidikan']);
        }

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
            "Kelompok kelas berhasil resmi dibuka oleh Owner. {$notified} siswa DP terverifikasi telah dihubungkan ke kelas baru dan siap dihitung peringkat SAW oleh Admin."
        );
    }

    public function bukaPeriodeKonfirmasi(Request $request, AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'level_id' => ['required', 'exists:levels,id'],
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'jenjang_pendidikan' => ['nullable', 'in:SD,SMP,SMA,SMK,SMA/SMK,Umum'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'jenjang_pendidikan.in' => 'Kelompok jenjang harus salah satu dari SD, SMP, SMA/SMK, atau Umum.',
        ]);

        $jenjangGroup = !empty($validated['jenjang_pendidikan'])
            ? Kelas::normalizeJenjangGroup((string) $validated['jenjang_pendidikan'])
            : null;

        try {
            $result = $aturanService->openConfirmationPeriodByOwner(
                (int) $validated['level_id'],
                (int) $validated['jadwal_id'],
                (int) Auth::id(),
                $validated['catatan'] ?? null,
                $jenjangGroup
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['kelas' => $e->getMessage()]);
        }

        $periode = $result['periode'];
        $namaKelas = $periode->displayGroupName();
        $namaJadwal = $periode->jadwal ? $periode->jadwal->deskripsi : '-';

        return redirect()->back()->with(
            'success',
            'Periode konfirmasi & pembayaran DP selama 48 jam untuk ' . $namaKelas . ' (' . $namaJadwal . ') berhasil dibuka hingga ' . $periode->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA. Permintaan konfirmasi telah ditampilkan di Dashboard ' . $result['invited_count'] . ' siswa Daftar Minat.'
        );
    }

    public function tetapkanJenjangKelasLama(Request $request, Kelas $kelas, AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'jenjang_pendidikan' => ['required', 'in:SD,SMP,SMA,SMK,SMA/SMK,Umum'],
            'nama_kelompok' => ['nullable', 'string', 'max:120'],
        ], [
            'jenjang_pendidikan.required' => 'Pilih kelompok jenjang untuk kelas ini.',
            'jenjang_pendidikan.in' => 'Kelompok jenjang harus salah satu dari SD, SMP, SMA/SMK, atau Umum.',
        ]);

        try {
            $updated = $aturanService->assignJenjangToLegacyClassByOwner(
                $kelas,
                $validated['jenjang_pendidikan'],
                $validated['nama_kelompok'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['kelas' => $e->getMessage()]);
        }

        return redirect()->back()->with(
            'success',
            'Kelompok jenjang ' . $updated->jenjang_pendidikan . ' berhasil ditetapkan untuk kelas ' . $updated->displayGroupName() . '.'
        );
    }

    public function perpanjangPeriodeKonfirmasi(
        Request $request,
        PeriodePembukaanKelas $periode,
        AturanPembukaanService $aturanService
    ) {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
            'reopen_expired' => ['nullable', 'boolean'],
        ]);

        try {
            $updated = $aturanService->extendConfirmationPeriodByOwner(
                $periode,
                (int) Auth::id(),
                $validated['catatan'] ?? null,
                (bool) ($validated['reopen_expired'] ?? true)
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['kelas' => $e->getMessage()]);
        }

        return redirect()->back()->with(
            'success',
            'Periode konfirmasi & pembayaran DP berhasil diperpanjang +48 jam hingga ' . $updated->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA (perpanjangan ke-' . $updated->jumlah_perpanjangan . ').'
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
            ->when(Schema::hasColumn('kelas', 'jenjang_pendidikan'), fn ($q) => $q->whereNotNull('jenjang_pendidikan'))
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
            $k = $service->syncClassLifecycle($k);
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
            $isUjianTerlaksana = $rawUjian === 'terlaksana';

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

            $legacyInspection = $k->requiresOwnerJenjangAssignment()
                ? $service->inspectLegacyClassJenjangEligibility($k)
                : null;
            $materialSummary = $service->getMaterialProgressSummary($k);

            return [
                'id' => $k->id,
                'jenjang_pendidikan' => Kelas::normalizeJenjangGroup($k->jenjang_pendidikan),
                'is_kelas_historis' => $k->requiresOwnerJenjangAssignment(),
                'legacy_inspection' => $legacyInspection,
                'nama_kelompok' => $namaKelompok,
                'nama_kelompok_lengkap' => $k->displayCleanGroupName(),
                'jadwal' => $jadwalText,
                'nama_guru' => $k->nama_guru ?: '—',
                'raw_nama_guru' => $k->nama_guru ?: '',
                'jumlah_siswa' => (int) ($k->jumlah_siswa ?? 0),
                'kapasitas' => min((int) ($k->kuota ?? 13), 13),
                'status_penerimaan' => $service->resolveAdmissionStatus($k),
                'raw_status_penerimaan' => mb_strtolower(trim((string) $k->status)) === 'ditutup' ? 'Ditutup' : 'Dibuka',
                'material_summary' => $materialSummary,
                'raw_total_pertemuan' => $materialSummary['total_pertemuan'],
                'raw_pertemuan_terlaksana' => $materialSummary['pertemuan_terlaksana'],
                'raw_batas_peringatan_materi' => $materialSummary['batas_peringatan'],
                'raw_batas_penutupan_materi' => $materialSummary['batas_penutupan'],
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
                'perlu_tindak_lanjut' => $perluTindakLanjut || $materialSummary['is_warning'],
                'ringkasan_ujian' => $ringkasanUjian,
                'catatan_evaluasi' => $catatanEvaluasi,
            ];
        });

        $periodeSelesaiCount = $monitoringRows->where('status_periode', 'Selesai')->count();
        $ujianTerlaksanaCount = $monitoringRows->where('status_ujian', 'Terlaksana')->count();
        $perluTindakLanjutCount = $monitoringRows->where('perlu_tindak_lanjut', true)->count();
        $materialWarnings = $monitoringRows
            ->filter(fn ($r) => !empty($r['material_summary']['is_warning']))
            ->values();

        return view('owner.monitoring', compact(
            'selectedPeriode',
            'periodeOptions',
            'monitoringRows',
            'periodeSelesaiCount',
            'ujianTerlaksanaCount',
            'perluTindakLanjutCount',
            'materialWarnings'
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
            'status_penerimaan' => ['nullable', 'in:Dibuka,Ditutup'],
            'total_pertemuan' => ['nullable', 'integer', 'min:1', 'max:200'],
            'pertemuan_terlaksana' => ['nullable', 'integer', 'min:0', 'max:200'],
            'batas_peringatan_materi' => ['nullable', 'integer', 'min:1', 'max:200'],
            'batas_penutupan_materi' => ['nullable', 'integer', 'min:1', 'max:200'],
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

        $totalPertemuan = isset($validated['total_pertemuan']) && $validated['total_pertemuan'] !== ''
            ? (int) $validated['total_pertemuan']
            : null;
        $pertemuanTerlaksana = isset($validated['pertemuan_terlaksana']) && $validated['pertemuan_terlaksana'] !== ''
            ? (int) $validated['pertemuan_terlaksana']
            : 0;
        $batasPeringatan = isset($validated['batas_peringatan_materi']) && $validated['batas_peringatan_materi'] !== ''
            ? (int) $validated['batas_peringatan_materi']
            : null;
        $batasPenutupan = isset($validated['batas_penutupan_materi']) && $validated['batas_penutupan_materi'] !== ''
            ? (int) $validated['batas_penutupan_materi']
            : null;

        if ($batasPeringatan !== null && $batasPenutupan !== null && $batasPeringatan > $batasPenutupan) {
            return redirect()->route('owner.monitoring')
                ->withErrors(['batas_peringatan_materi' => 'Batas peringatan materi tidak boleh lebih besar dari batas penutupan penerimaan.']);
        }

        $updateData = [
            'nama_guru' => isset($validated['nama_guru']) && trim((string) $validated['nama_guru']) !== ''
                ? trim((string) $validated['nama_guru'])
                : null,
            'periode_mulai' => $validated['periode_mulai'] ?? $kelas->periode_mulai,
            'periode_selesai' => $validated['periode_selesai'] ?? null,
            'status_periode' => $validated['status_periode'],
            'status_ujian' => $validated['status_ujian'],
        ];

        if (Schema::hasColumn('kelas', 'total_pertemuan')) {
            $updateData['total_pertemuan'] = $totalPertemuan;
        }
        if (Schema::hasColumn('kelas', 'pertemuan_terlaksana')) {
            $updateData['pertemuan_terlaksana'] = $pertemuanTerlaksana;
        }
        if (Schema::hasColumn('kelas', 'batas_peringatan_materi')) {
            $updateData['batas_peringatan_materi'] = $batasPeringatan;
        }
        if (Schema::hasColumn('kelas', 'batas_penutupan_materi')) {
            $updateData['batas_penutupan_materi'] = $batasPenutupan;
        }

        $reachedMaterialCutoff = $batasPenutupan !== null && $pertemuanTerlaksana >= $batasPenutupan;
        $reachedFullMaterial = $totalPertemuan !== null && $pertemuanTerlaksana >= $totalPertemuan;
        $periodEndedByDate = !empty($updateData['periode_selesai'])
            && \Carbon\Carbon::parse($updateData['periode_selesai'])->endOfDay()->isPast();
        $isPeriodCompleted = $validated['status_periode'] === 'Selesai' || $reachedFullMaterial || $periodEndedByDate;

        if ($isPeriodCompleted) {
            $updateData['status_periode'] = 'Selesai';
            $updateData['status_ujian'] = 'Terlaksana';
            $updateData['status'] = 'Ditutup';
            $validated['status_ujian'] = 'Terlaksana';
        } elseif ($reachedMaterialCutoff || ($validated['status_penerimaan'] ?? null) === 'Ditutup') {
            $updateData['status'] = 'Ditutup';
        } elseif (($validated['status_penerimaan'] ?? null) === 'Dibuka') {
            $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
            $updateData['status'] = (int) $kelas->jumlah_siswa >= $maxKuota ? 'Penuh' : 'Dibuka';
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
        $namaKelompok = $kelas->displayCleanGroupName();

        return redirect()->route('owner.monitoring')
            ->with('success', "Data periode dan ujian untuk {$namaKelompok} berhasil diperbarui.");
    }

    public function evaluasi(Request $request, WaitingListService $service, AturanPembukaanService $aturanService)
    {
        $selectedLevelId = $request->query('level_id') ? (int) $request->query('level_id') : null;
        $selectedHasil = trim((string) $request->query('hasil', ''));
        $selectedJenjang = $request->query('jenjang')
            ? Kelas::normalizeJenjangGroup((string) $request->query('jenjang'))
            : null;

        $levels = Level::with(['kelas.jadwal'])
            ->orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $rules = $aturanService->getRules();
        $allRows = $this->buildEightCategoryEvaluationRows($levels, $service, $rules);

        $filteredRows = $allRows->filter(function (array $row) use ($selectedLevelId, $selectedHasil) {
            if ($selectedLevelId !== null && $row['level_id'] !== $selectedLevelId) {
                return false;
            }
            if ($selectedHasil !== '' && $row['hasil'] !== $selectedHasil) {
                return false;
            }
            return true;
        })->values();

        // Evaluasi per kelompok (jenjang_group + level + jadwal) berbasis peminat + waiting_list untuk tombol "Buka Kelompok" Owner
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');
        $allQueuePendaftarans = Pendaftaran::with(['siswa', 'level', 'jadwal', 'waitingList'])
            ->whereNotNull('level_id')
            ->whereNotNull('jadwal_id')
            ->where('status', '!=', 'Ditempatkan')
            ->when($hasAlurCol, function ($q) {
                $q->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                    Pendaftaran::STATUS_ALUR_WAITING_LIST,
                    Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                ]);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->orderBy('tgl_daftar')
            ->orderBy('id')
            ->get();

        $groupedPendaftarans = $allQueuePendaftarans->groupBy(function (Pendaftaran $p) {
            $jg = Kelas::normalizeJenjangGroup($p->jenjang_pendidikan) ?? 'Umum';
            return $p->level_id . ':' . $p->jadwal_id . ':' . $jg;
        });

        $formatJadwalRingkas = function (?\App\Models\Jadwal $jadwal, int $jadwalId): string {
            if (!$jadwal) {
                return 'Jadwal #' . $jadwalId;
            }
            $hariRaw = mb_strtolower((string) $jadwal->hari);
            if (str_contains($hariRaw, 'senin')) {
                $hariShort = 'Sen, Rab, Jum';
            } elseif (str_contains($hariRaw, 'selasa')) {
                $hariShort = 'Sel, Kam, Sab';
            } else {
                $hariShort = trim((string) $jadwal->hari);
            }
            $mulai = $jadwal->jam_mulai ? substr(str_replace(':', '.', (string) $jadwal->jam_mulai), 0, 5) : '';
            $selesai = $jadwal->jam_selesai ? substr(str_replace(':', '.', (string) $jadwal->jam_selesai), 0, 5) : '';
            if ($mulai !== '' && $selesai !== '') {
                return $hariShort . ' · ' . $mulai . ' – ' . $selesai;
            }

            return $jadwal->deskripsi ?: ('Jadwal #' . $jadwalId);
        };

        $groupEvaluations = $groupedPendaftarans->map(function ($items) use ($aturanService, $rules, $formatJadwalRingkas) {
            /** @var Pendaftaran $p */
            $p = $items->first();
            $jenjangGroup = Kelas::normalizeJenjangGroup($p->jenjang_pendidikan) ?? 'Umum';
            $eval = $aturanService->evaluateGroupEligibility((int) $p->level_id, (int) $p->jadwal_id, $rules, $jenjangGroup);
            $levelNama = $p->level ? trim($p->level->jenis_kelas . ' ' . $p->level->nama_level) : 'Kelompok #' . $p->level_id;
            $eval['jenjang_pendidikan'] = $jenjangGroup;
            $eval['level_nama'] = $levelNama;
            $eval['nama_kelompok'] = $levelNama . ' – ' . $jenjangGroup;
            $eval['nama_kelompok_tabel'] = $levelNama . ' (' . $jenjangGroup . ')';
            $eval['jadwal_deskripsi'] = $p->jadwal ? $p->jadwal->deskripsi : 'Jadwal #' . $p->jadwal_id;
            $eval['jadwal_ringkas'] = $formatJadwalRingkas($p->jadwal, (int) $p->jadwal_id);

            $eval['calon_siswas'] = $items->map(function (Pendaftaran $cand) {
                $statusBayar = trim((string) ($cand->status_pembayaran ?? ''));
                $wl = $cand->waitingList;
                $isVerifiedDp = $statusBayar === 'Terverifikasi'
                    && $wl !== null
                    && $wl->status === 'Menunggu'
                    && (!Schema::hasColumn('waiting_lists', 'waiting_list_type') || $wl->waiting_list_type === WaitingList::TYPE_PENEMPATAN);

                if ($isVerifiedDp) {
                    $dpLabel = 'DP Terverifikasi';
                    $dpTone = 'green';
                } elseif (in_array($statusBayar, ['Menunggu Verifikasi', 'Menunggu Pemeriksaan Admin', 'Menunggu Konfirmasi Owner'], true)) {
                    $dpLabel = 'Menunggu Verifikasi Admin';
                    $dpTone = 'amber';
                } elseif ($statusBayar === 'Perlu Perbaikan') {
                    $dpLabel = 'Perlu Perbaikan Bukti';
                    $dpTone = 'red';
                } else {
                    $dpLabel = 'Belum Bayar DP';
                    $dpTone = 'gray';
                }

                $riwayatLower = mb_strtolower(trim((string) $cand->riwayat_kursus));
                $isPernah = str_contains($riwayatLower, 'pernah') && !str_contains($riwayatLower, 'belum');

                return [
                    'nama' => $cand->siswa ? $cand->siswa->nama : ('Siswa #' . $cand->siswa_id),
                    'jenjang' => $cand->jenjang_pendidikan ?: '-',
                    'jalur' => $isPernah ? 'Pernah Kursus' : 'Siswa Baru',
                    'dp_label' => $dpLabel,
                    'dp_tone' => $dpTone,
                    'status_alur' => $cand->status ?: '-',
                ];
            })->values()->all();

            return $eval;
        })->filter(function (array $g) use ($selectedLevelId, $selectedHasil, $selectedJenjang) {
            if ($selectedLevelId !== null && (int) $g['level_id'] !== $selectedLevelId) {
                return false;
            }
            if ($selectedJenjang !== null && ($g['jenjang_pendidikan'] ?? null) !== $selectedJenjang) {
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
            'selectedHasil',
            'selectedJenjang',
            'rules'
        ));
    }

    public function jalankanEvaluasi(WaitingListService $service, AturanPembukaanService $aturanService)
    {
        $levels = Level::with(['kelas.jadwal'])
            ->orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $rows = $this->buildEightCategoryEvaluationRows($levels, $service, $aturanService->getRules());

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

    private function buildEightCategoryEvaluationRows($levels, WaitingListService $service, array $rules)
    {
        $minSiswa = max(AturanPembukaanService::MIN_SISWA_PEMBUKAAN, (int) ($rules['min_siswa'] ?? AturanPembukaanService::MIN_SISWA_PEMBUKAAN));
        $maxSiswa = min(AturanPembukaanService::MAX_SISWA_PEMBUKAAN, max($minSiswa, (int) ($rules['max_siswa'] ?? AturanPembukaanService::MAX_SISWA_PEMBUKAAN)));
        $wajibPeriode = (bool) ($rules['prasyarat_periode_selesai'] ?? true);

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

        return $levels->map(function (Level $level) use ($service, $hasEligibilityCols, $placedWlIds, $examCountsByKelas, $minSiswa, $maxSiswa, $wajibPeriode) {
            $nama = trim($level->jenis_kelas . ' ' . $level->nama_level);
            $kelasIds = $level->kelas->pluck('id');

            $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');

            // Peminat Daftar Minat Opsi B (belum bayar DP — TIDAK dihitung sebagai syarat minimal buka kelas)
            $peminatCount = Pendaftaran::where('level_id', $level->id)
                ->when($hasAlurCol, function ($q) {
                    $q->whereIn('status_alur', [
                        Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                        Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    ]);
                }, function ($q) {
                    $q->where('status', 'Menunggu Pembukaan Kelas');
                })
                ->count();

            // Hanya siswa dengan DP Terverifikasi Admin yang dihitung sebagai syarat minimal 5 pembukaan kelas
            $waitingListCount = Pendaftaran::where('level_id', $level->id)
                ->where('status_pembayaran', 'Terverifikasi')
                ->where('status', '!=', 'Ditempatkan')
                ->whereHas('waitingList', function ($wq) use ($placedWlIds) {
                    $wq->where('status', 'Menunggu')
                        ->whereNotIn('id', $placedWlIds);
                    if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                        $wq->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                    }
                })
                ->count();

            $antreanCount = $waitingListCount;

            // Abaikan kelas historis lama (jenjang_pendidikan = null) agar tidak tercampur ke perhitungan kelompok baru
            $nonLegacyClasses = $level->kelas->reject(fn (Kelas $k) => $k->requiresOwnerJenjangAssignment());
            $latestKelas = $nonLegacyClasses->sortByDesc('id')->first();
            $periodeSelesai = false;
            $ujianTerlaksana = false;
            $ditutupMateri = false;

            if (!$latestKelas) {
                $periodeUjianLabel = 'Belum memiliki kelompok';
            } else {
                $periodeSelesai = mb_strtolower(trim((string) $latestKelas->status_periode)) === 'selesai';
                $rawUjian = mb_strtolower(trim((string) $latestKelas->status_ujian));
                $ujianTerlaksana = $rawUjian === 'terlaksana';
                $ditutupMateri = $service->isClassClosedByMaterial($latestKelas);

                if ($periodeSelesai && $ujianTerlaksana) {
                    $periodeUjianLabel = 'Selesai / Ujian Terlaksana';
                } elseif ($ditutupMateri && $ujianTerlaksana) {
                    $periodeUjianLabel = 'Ditutup (Batas Materi) / Ujian Terlaksana';
                } elseif ($ditutupMateri) {
                    $periodeUjianLabel = 'Ditutup (Batas Materi) / Ujian Belum';
                } elseif ($periodeSelesai) {
                    $periodeUjianLabel = 'Periode Selesai / Ujian Belum';
                } else {
                    $periodeUjianLabel = 'Sedang Berjalan / Ujian Belum';
                }
            }

            // Kelas sebelumnya yang Ditutup (Batas Materi) TIDAK otomatis berarti ujian terlaksana
            $periodeOk = (!$latestKelas) || !$wajibPeriode || $periodeSelesai || $ditutupMateri;
            $ujianOk = (!$latestKelas) || $ujianTerlaksana;
            $kesiapanPeriode = $periodeOk && $ujianOk;
            $kekuranganSiswa = max(0, $minSiswa - $waitingListCount);
            $memenuhiBatasMinimum = $waitingListCount >= $minSiswa;
            // Kandidat DP terverifikasi boleh > 13; kapasitas kelas maks 13 diterapkan saat penempatan SAW
            $melebihiKuotaMaksimal = false;
            $memenuhiKuotaMinimal = $memenuhiBatasMinimum;
            $isLayak = $memenuhiKuotaMinimal && $kesiapanPeriode;

            $hasil = $isLayak ? 'Layak' : 'Belum';
            if (!$memenuhiBatasMinimum) {
                $status = AturanPembukaanService::STATUS_TIDAK_DAPAT_DIBUKA;
            } elseif ($isLayak) {
                $status = 'Siap Dibuka';
            } elseif (!$ujianOk) {
                $status = 'Menunggu Ujian Terlaksana';
            } else {
                $status = 'Menunggu';
            }

            if ($isLayak) {
                $catatan = "Memenuhi syarat pembukaan kelompok baru ({$waitingListCount} siswa DP terverifikasi Admin; Daftar Minat Opsi B: {$peminatCount} siswa; kapasitas kelas maks. {$maxSiswa} siswa saat penempatan SAW; periode & ujian siap).";
            } elseif (!$memenuhiBatasMinimum) {
                $catatan = AturanPembukaanService::PESAN_BELUM_MINIMUM
                    . " Saat ini {$waitingListCount} siswa DP terverifikasi (minimum {$minSiswa} siswa DP terverifikasi, kekurangan {$kekuranganSiswa} siswa; Daftar Minat Opsi B: {$peminatCount} siswa).";
            } elseif (!$ujianOk) {
                $catatan = 'Ujian kelas sebelumnya belum terlaksana (pembukaan kelompok baru wajib menunggu status ujian Terlaksana meskipun kelas sebelumnya sudah Ditutup).';
            } else {
                $catatan = 'Periode pembelajaran kelompok sebelumnya belum selesai.';
            }

            return [
                'level_id' => $level->id,
                'latest_kelas_id' => $latestKelas ? $latestKelas->id : null,
                'nama' => $nama,
                'jumlah_kelompok' => $nonLegacyClasses->count(),
                'peminat' => $peminatCount,
                'waiting_list' => $waitingListCount,
                'dp_terverifikasi' => $waitingListCount,
                'antrean' => $waitingListCount,
                'min_siswa' => $minSiswa,
                'max_siswa' => $maxSiswa,
                'kekurangan_siswa' => $kekuranganSiswa,
                'memenuhi_batas_minimum' => $memenuhiBatasMinimum,
                'melebihi_kuota_maksimal' => $melebihiKuotaMaksimal,
                'ujian_terpenuhi' => $ujianOk,
                'periode_terpenuhi' => $periodeOk,
                'pesan_minimum' => !$memenuhiBatasMinimum ? AturanPembukaanService::PESAN_BELUM_MINIMUM : null,
                'pendaftaran_ditutup' => false,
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

        // Daftar kelompok menunggu pembukaan (sinkron dengan Evaluasi Pembukaan Kelas & Verifikasi DP Admin)
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');
        $queuePendaftarans = Pendaftaran::with(['siswa', 'level', 'jadwal', 'waitingList'])
            ->whereNotNull('level_id')
            ->whereNotNull('jadwal_id')
            ->where('status', '!=', 'Ditempatkan')
            ->when($hasAlurCol, function ($q) {
                $q->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                    Pendaftaran::STATUS_ALUR_WAITING_LIST,
                    Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                ]);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->orderBy('tgl_daftar')
            ->orderBy('id')
            ->get();

        $formatJadwalRingkas = function (?\App\Models\Jadwal $jadwal, int $jadwalId): string {
            if (!$jadwal) {
                return 'Jadwal #' . $jadwalId;
            }
            $hariRaw = mb_strtolower((string) $jadwal->hari);
            if (str_contains($hariRaw, 'senin')) {
                $hariShort = 'Sen, Rab, Jum';
            } elseif (str_contains($hariRaw, 'selasa')) {
                $hariShort = 'Sel, Kam, Sab';
            } else {
                $hariShort = trim((string) $jadwal->hari);
            }
            $mulai = $jadwal->jam_mulai ? substr(str_replace(':', '.', (string) $jadwal->jam_mulai), 0, 5) : '';
            $selesai = $jadwal->jam_selesai ? substr(str_replace(':', '.', (string) $jadwal->jam_selesai), 0, 5) : '';
            if ($mulai !== '' && $selesai !== '') {
                return $hariShort . ' · ' . $mulai . ' – ' . $selesai;
            }

            return $jadwal->deskripsi ?: ('Jadwal #' . $jadwalId);
        };

        $groupEvaluations = $queuePendaftarans
            ->groupBy(function (Pendaftaran $p) {
                $jg = Kelas::normalizeJenjangGroup($p->jenjang_pendidikan) ?? 'Umum';
                return $p->level_id . ':' . $p->jadwal_id . ':' . $jg;
            })
            ->map(function ($items) use ($aturanService, $rules, $formatJadwalRingkas) {
                /** @var Pendaftaran $p */
                $p = $items->first();
                $jenjangGroup = Kelas::normalizeJenjangGroup($p->jenjang_pendidikan) ?? 'Umum';
                $eval = $aturanService->evaluateGroupEligibility((int) $p->level_id, (int) $p->jadwal_id, $rules, $jenjangGroup);
                $levelNama = $p->level ? trim($p->level->jenis_kelas . ' ' . $p->level->nama_level) : 'Kelompok #' . $p->level_id;
                $eval['jenjang_pendidikan'] = $jenjangGroup;
                $eval['level_nama'] = $levelNama;
                $eval['nama_kelompok'] = $levelNama . ' – ' . $jenjangGroup;
                $eval['nama_kelompok_tabel'] = $levelNama . ' (' . $jenjangGroup . ')';
                $eval['jadwal_deskripsi'] = $p->jadwal ? $p->jadwal->deskripsi : 'Jadwal #' . $p->jadwal_id;
                $eval['jadwal_ringkas'] = $formatJadwalRingkas($p->jadwal, (int) $p->jadwal_id);

                $eval['calon_siswas'] = $items->map(function (Pendaftaran $cand) {
                    $statusBayar = trim((string) ($cand->status_pembayaran ?? ''));
                    $wl = $cand->waitingList;
                    $isVerifiedDp = $statusBayar === 'Terverifikasi'
                        && $wl !== null
                        && $wl->status === 'Menunggu'
                        && (!Schema::hasColumn('waiting_lists', 'waiting_list_type') || $wl->waiting_list_type === WaitingList::TYPE_PENEMPATAN);

                    if ($isVerifiedDp) {
                        $dpLabel = 'DP Terverifikasi';
                        $dpTone = 'green';
                    } elseif (in_array($statusBayar, ['Menunggu Verifikasi', 'Menunggu Pemeriksaan Admin', 'Menunggu Konfirmasi Owner'], true)) {
                        $dpLabel = 'Menunggu Verifikasi Admin';
                        $dpTone = 'amber';
                    } elseif ($statusBayar === 'Perlu Perbaikan') {
                        $dpLabel = 'Perlu Perbaikan Bukti';
                        $dpTone = 'red';
                    } else {
                        $dpLabel = 'Belum Bayar DP';
                        $dpTone = 'gray';
                    }

                    $riwayatLower = mb_strtolower(trim((string) $cand->riwayat_kursus));
                    $isPernah = str_contains($riwayatLower, 'pernah') && !str_contains($riwayatLower, 'belum');

                    return [
                        'nama' => $cand->siswa ? $cand->siswa->nama : ('Siswa #' . $cand->siswa_id),
                        'jenjang' => $cand->jenjang_pendidikan ?: '-',
                        'jalur' => $isPernah ? 'Pernah Kursus' : 'Siswa Baru',
                        'dp_label' => $dpLabel,
                        'dp_tone' => $dpTone,
                    ];
                })->values()->all();

                return $eval;
            })
            ->reject(fn (array $g) => ($g['status_pembukaan'] ?? '') === 'Sudah Dibuka')
            ->sortByDesc('is_layak')
            ->values();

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
            'groupEvaluations',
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
            'min_siswa' => ['required', 'integer', 'min:5', 'max:13'],
            'max_siswa' => ['required', 'integer', 'min:5', 'max:13', 'gte:min_siswa'],
            'prasyarat_periode_selesai' => ['nullable', 'boolean'],
            'prasyarat_ujian_terlaksana' => ['nullable', 'boolean'],
            'batas_waktu_pilihan_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'batas_waktu_dp_jam' => ['nullable', 'integer', 'min:1', 'max:168'],
            'komponen_tes_text' => ['nullable', 'string', 'max:1000'],
        ], [
            'min_siswa.required' => 'Minimal siswa pembukaan kelompok wajib diisi.',
            'min_siswa.min' => 'Jumlah minimum siswa untuk membuka kelas adalah 5 orang.',
            'max_siswa.min' => 'Kapasitas maksimal kelas minimal adalah 5 siswa.',
            'max_siswa.max' => 'Kapasitas maksimal kelompok kelas IEC tidak boleh melebihi 13 siswa.',
            'max_siswa.gte' => 'Maksimal siswa harus lebih besar atau sama dengan minimal siswa.',
        ]);

        $existingRules = $aturanService->getRules();
        $savePayload = [
            'min_siswa' => $validated['min_siswa'],
            'max_siswa' => $validated['max_siswa'],
            'prasyarat_periode_selesai' => $request->has('prasyarat_periode_selesai')
                ? $request->boolean('prasyarat_periode_selesai')
                : (bool) ($existingRules['prasyarat_periode_selesai'] ?? true),
            'prasyarat_ujian_terlaksana' => $request->has('prasyarat_ujian_terlaksana')
                ? $request->boolean('prasyarat_ujian_terlaksana')
                : (bool) ($existingRules['prasyarat_ujian_terlaksana'] ?? true),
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
            ->with('success', 'Aturan pembukaan kelas berhasil disimpan.');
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
        $isInitialTersedia = ($tes->status_jadwal_awal ?? '') === 'Tersedia';

        $msg = $isInitialTersedia
            ? "Nilai tersimpan. Kategori & level {$kelasLabel} ditetapkan. Jadwal pilihan awal siswa tersedia — silakan kirim penawaran konfirmasi jadwal kepada siswa."
            : "Nilai tersimpan. Kategori & level {$kelasLabel} ditetapkan (Status: Menunggu Penawaran Jadwal). Silakan kirim jadwal alternatif atau pemberitahuan pilihan jadwal kepada siswa.";

        return redirect()->route('owner.aturan')->with('success', $msg);
    }

    public function tesPenempatan(Request $request, AturanPembukaanService $aturanService, WaitingListService $waitingListService)
    {
        $levels = Level::orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $existingTestsByPendaftaran = Schema::hasTable('tes_penempatans')
            ? TesPenempatan::with(['level', 'jadwal', 'jadwalAwal', 'jadwalAkhir', 'kelas.level', 'kelas.jadwal', 'owner'])
                ->get()
                ->keyBy('pendaftaran_id')
            : collect();

        $allActiveClasses = Kelas::with(['level', 'jadwal'])
            ->whereNotNull('jadwal_id')
            ->orderByDesc('id')
            ->get();

        $waByPendaftaran = Schema::hasTable('whatsapp_notifications')
            ? WhatsappNotification::orderByDesc('id')
                ->get()
                ->groupBy('pendaftaran_id')
            : collect();

        $waService = app(WhatsAppService::class);

        // Hanya calon siswa dengan riwayat_kursus = Pernah (Belum Pernah tidak mengikuti tes penempatan)
        $allPriorStudents = Pendaftaran::with([
            'siswa',
            'level',
            'jadwal',
            'kelas.level',
            'kelas.jadwal',
            'waitingList',
            'penawaranJadwals.kelas.level',
            'penawaranJadwals.kelas.jadwal',
        ])
            ->whereRaw("LOWER(riwayat_kursus) LIKE '%pernah%'")
            ->whereRaw("LOWER(riwayat_kursus) NOT LIKE '%belum%'")
            ->orderByDesc('id')
            ->get()
            ->map(function (Pendaftaran $p) use ($existingTestsByPendaftaran, $allActiveClasses, $waByPendaftaran, $aturanService, $waitingListService, $waService) {
                $tes = $existingTestsByPendaftaran->get($p->id);
                $isEvaluated = $tes !== null
                    && $tes->dinilai_at !== null
                    && $tes->level_id !== null
                    && in_array($tes->status_hasil, [
                        TesPenempatan::STATUS_SUDAH_DINILAI,
                        TesPenempatan::STATUS_SELESAI_PENEMPATAN,
                    ], true);

                $jadwalAwal = ($tes && $tes->jadwalAwal) ? $tes->jadwalAwal : $p->jadwal;
                $targetLevel = ($tes && $tes->level) ? $tes->level : $p->level;

                $statusJadwalAwal = $tes && $tes->status_jadwal_awal
                    ? $tes->status_jadwal_awal
                    : 'Belum Dicek';
                $acceptingInitialClass = null;
                $alternativeClasses = collect();

                if ($targetLevel && $jadwalAwal) {
                    $matchingInitial = $allActiveClasses
                        ->where('level_id', (int) $targetLevel->id)
                        ->where('jadwal_id', (int) $jadwalAwal->id)
                        ->filter(fn (Kelas $k) => $k->matchesStudentJenjang($p->jenjang_pendidikan))
                        ->values();

                    $acceptingInitialClass = $matchingInitial->first(
                        fn (Kelas $k) => $waitingListService->isClassAcceptingStudents($k, $p->jenjang_pendidikan)
                    );

                    if ($acceptingInitialClass) {
                        $statusJadwalAwal = 'Tersedia';
                    } elseif ($matchingInitial->isNotEmpty()) {
                        $statusJadwalAwal = $waitingListService->resolveAdmissionStatus($matchingInitial->first());
                    } else {
                        $statusJadwalAwal = 'Belum Dibuka';
                    }

                    $alternativeClasses = $allActiveClasses
                        ->where('level_id', (int) $targetLevel->id)
                        ->filter(fn (Kelas $k) => (int) $k->jadwal_id !== (int) $jadwalAwal->id
                            && $k->matchesStudentJenjang($p->jenjang_pendidikan)
                            && $waitingListService->isClassAcceptingStudents($k, $p->jenjang_pendidikan))
                        ->values();
                }

                $offersHistory = $p->penawaranJadwals->sortByDesc('id')->values();
                $latestOffer = $offersHistory->first();
                $hasPendingOffer = $latestOffer && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_MENUNGGU_RESPONS;

                $statusAlur = Schema::hasColumn('pendaftarans', 'status_alur') ? (string) ($p->status_alur ?? '') : '';
                $statusLower = mb_strtolower(trim((string) $p->status));
                $paySummary = $waitingListService->getPaymentSummary($p);

                // Tentukan status penawaran & kategori ringkasan yang akurat
                if (!$isEvaluated) {
                    $offerStatusLabel = 'Menunggu Evaluasi Owner';
                    $offerStatusTone = 'blue';
                    $stageBucket = 'menunggu_evaluasi';
                } elseif (
                    $statusAlur === Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA
                    || in_array($statusLower, ['dibatalkan', 'dibatalkan oleh siswa', 'dibatalkan siswa'], true)
                ) {
                    $offerStatusLabel = 'Dibatalkan Siswa';
                    $offerStatusTone = 'red';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_KEDALUWARSA) {
                    $offerStatusLabel = 'Kedaluwarsa';
                    $offerStatusTone = 'red';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN) {
                    $offerStatusLabel = 'Tidak Berminat';
                    $offerStatusTone = 'gray';
                    $stageBucket = 'selesai_penawaran';
                } elseif (
                    $statusAlur === Pendaftaran::STATUS_ALUR_DITEMPATKAN
                    || $statusAlur === Pendaftaran::STATUS_ALUR_DIKONFIRMASI
                    || $statusLower === 'ditempatkan'
                ) {
                    $offerStatusLabel = 'Sudah Ditempatkan';
                    $offerStatusTone = 'green';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_WAITING_LIST || ($p->waitingList && $p->waitingList->waiting_list_type === WaitingList::TYPE_PENEMPATAN)) {
                    $offerStatusLabel = 'Masuk Waiting List';
                    $offerStatusTone = 'green';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP) {
                    $offerStatusLabel = 'Menunggu Verifikasi DP';
                    $offerStatusTone = 'yellow';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_MENUNGGU_DP) {
                    $offerStatusLabel = 'Menunggu Pembayaran DP';
                    $offerStatusTone = 'blue';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS) {
                    $offerStatusLabel = 'Menunggu Pembukaan Kelas';
                    $offerStatusTone = 'yellow';
                    $stageBucket = 'selesai_penawaran';
                } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN) {
                    $offerStatusLabel = 'Konfirmasi 48 Jam Dibuka';
                    $offerStatusTone = 'yellow';
                    $stageBucket = 'menunggu_konfirmasi';
                } elseif (
                    $hasPendingOffer
                    || $statusAlur === Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM
                    || ($tes && $tes->keputusan_siswa === TesPenempatan::KEPUTUSAN_MENUNGGU)
                ) {
                    $offerStatusLabel = 'Menunggu Konfirmasi Siswa';
                    $offerStatusTone = 'yellow';
                    $stageBucket = 'menunggu_konfirmasi';
                } else {
                    $offerStatusLabel = 'Menunggu Penawaran Jadwal';
                    $offerStatusTone = 'blue';
                    $stageBucket = 'menunggu_penawaran';
                }

                $waHistory = $waByPendaftaran->get($p->id, collect());
                $latestWa = $waHistory->first();

                return [
                    'pendaftaran' => $p,
                    'tes' => $tes,
                    'is_evaluated' => $isEvaluated,
                    'status_evaluasi' => $isEvaluated ? 'Sudah Dievaluasi' : 'Belum Dievaluasi',
                    'jadwal_awal' => $jadwalAwal,
                    'target_level' => $targetLevel,
                    'status_jadwal_awal' => $statusJadwalAwal,
                    'accepting_initial_class' => $acceptingInitialClass,
                    'alternative_classes' => $alternativeClasses,
                    'offers_history' => $offersHistory,
                    'latest_offer' => $latestOffer,
                    'has_pending_offer' => $hasPendingOffer,
                    'offer_status_label' => $offerStatusLabel,
                    'offer_status_tone' => $offerStatusTone,
                    'stage_bucket' => $stageBucket,
                    'payment_summary' => $paySummary,
                    'wa_history' => $waHistory,
                    'latest_wa' => $latestWa,
                    'jadwal_tes_wa_url' => ($tes && $tes->jadwal_tes_at)
                        ? $waService->buildPlacementTestScheduleWaUrl($p, $tes)
                        : null,
                ];
            });

        $pendingCandidates = $allPriorStudents->where('is_evaluated', false)->values();
        $evaluatedCandidates = $allPriorStudents->where('is_evaluated', true)->values();

        $belumDievaluasiCount = $pendingCandidates->count();
        $sudahDievaluasiCount = $evaluatedCandidates->count();
        $menungguKonfirmasiCount = $evaluatedCandidates->where('stage_bucket', 'menunggu_konfirmasi')->count();
        $selesaiPenawaranCount = $evaluatedCandidates->where('stage_bucket', 'selesai_penawaran')->count();

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $activeTab = trim((string) $request->query('tab', $pendingCandidates->isNotEmpty() ? 'menunggu' : 'riwayat'));
        if (!in_array($activeTab, ['menunggu', 'riwayat'], true)) {
            $activeTab = 'menunggu';
        }

        $filteredEvaluatedCandidates = $evaluatedCandidates->filter(function (array $item) use ($search, $statusFilter) {
            if ($search !== '') {
                $nama = mb_strtolower((string) ($item['pendaftaran']->siswa?->nama ?? ''));
                $wa = mb_strtolower((string) ($item['pendaftaran']->siswa?->no_whatsapp ?? ''));
                $qLower = mb_strtolower($search);
                if (!str_contains($nama, $qLower) && !str_contains($wa, $qLower)) {
                    return false;
                }
            }
            if ($statusFilter !== '' && $item['offer_status_label'] !== $statusFilter) {
                return false;
            }

            return true;
        })->values();

        $selectedId = $request->query('pendaftaran_id') ? (int) $request->query('pendaftaran_id') : null;
        $selectedItem = $selectedId
            ? $allPriorStudents->first(fn (array $item) => (int) $item['pendaftaran']->id === $selectedId)
            : null;

        return view('owner.tes-penempatan', compact(
            'levels',
            'allPriorStudents',
            'pendingCandidates',
            'evaluatedCandidates',
            'filteredEvaluatedCandidates',
            'selectedItem',
            'belumDievaluasiCount',
            'sudahDievaluasiCount',
            'menungguKonfirmasiCount',
            'selesaiPenawaranCount',
            'search',
            'statusFilter',
            'activeTab'
        ));
    }

    public function simpanJadwalTesPenempatan(Request $request, Pendaftaran $pendaftaran, AturanPembukaanService $aturanService)
    {
        if (!$aturanService->isPriorCourseStudent($pendaftaran)) {
            return redirect()->route('owner.tes-penempatan')
                ->withErrors(['tes' => 'Penjadwalan tes penempatan hanya berlaku untuk siswa yang pernah kursus.']);
        }

        $validated = $request->validate([
            'tanggal_tes' => ['required', 'date'],
            'jam_tes' => ['required', 'date_format:H:i'],
            'catatan_jadwal_tes' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_tes.required' => 'Tanggal pelaksanaan tes wajib dipilih.',
            'jam_tes.required' => 'Jam pelaksanaan tes wajib diisi.',
            'jam_tes.date_format' => 'Format jam tes harus HH:MM (contoh: 16:00).',
        ]);

        try {
            $jadwalTesAtUtc = \Carbon\Carbon::createFromFormat(
                'Y-m-d H:i',
                $validated['tanggal_tes'] . ' ' . $validated['jam_tes'],
                'Asia/Makassar'
            )->utc();

            $tes = $aturanService->schedulePlacementTestByOwner(
                $pendaftaran,
                $jadwalTesAtUtc,
                $validated['catatan_jadwal_tes'] ?? null,
                (int) Auth::id()
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
                ->withInput()
                ->withErrors(['tes' => $e->getMessage()]);
        }

        $pendaftaran->loadMissing('siswa');
        $siswaNama = $pendaftaran->siswa ? $pendaftaran->siswa->nama : ('Siswa #' . $pendaftaran->siswa_id);
        $jadwalText = $tes->formattedJadwalTes() ?? ($validated['tanggal_tes'] . ' ' . $validated['jam_tes'] . ' WITA');
        $msg = "Jadwal tes offline untuk {$siswaNama} ({$jadwalText}) berhasil disimpan ke portal siswa.";

        $waService = app(WhatsAppService::class);
        $waScheduleUrl = $waService->buildPlacementTestScheduleWaUrl($pendaftaran, $tes);

        if ($waService->isConfigured() && Schema::hasTable('whatsapp_notifications')) {
            $latestWa = WhatsappNotification::where('pendaftaran_id', $pendaftaran->id)->latest('id')->first();
            if ($latestWa && str_starts_with((string) $latestWa->idempotency_key, 'penempatan:jadwal_tes:')) {
                if ($latestWa->status_pengiriman === WhatsappNotification::STATUS_TERKIRIM) {
                    $msg .= ' Pemberitahuan WhatsApp berhasil terkirim.';
                } elseif ($latestWa->status_pengiriman === WhatsappNotification::STATUS_DILEWATI) {
                    $msg .= ' WhatsApp dilewati karena siswa belum mengaktifkan izin notifikasi WA.';
                } elseif ($latestWa->status_pengiriman === WhatsappNotification::STATUS_GAGAL) {
                    $msg .= ' Catatan: pengiriman WhatsApp gagal (' . ($latestWa->keterangan_kesalahan ?: 'periksa koneksi Fonnte') . ').';
                }
            }
        }

        $redirect = redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
            ->with('success', $msg);

        if ($waScheduleUrl) {
            $redirect->with([
                'wa_schedule_url' => $waScheduleUrl,
                'wa_schedule_student' => $siswaNama,
                'wa_schedule_text' => $jadwalText,
            ]);
        }

        return $redirect;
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

        $existingTes = Schema::hasTable('tes_penempatans')
            ? TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first()
            : null;
        $jadwalAcuanId = ($existingTes && $existingTes->jadwal_awal_id)
            ? (int) $existingTes->jadwal_awal_id
            : (int) $pendaftaran->jadwal_id;

        if (!$jadwalAcuanId) {
            return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
                ->withErrors(['tes' => 'Siswa belum memiliki preferensi jadwal pilihan awal.']);
        }

        try {
            $tes = $aturanService->saveOwnerPlacementTest($pendaftaran, [
                'explicit_level_selection' => true,
                'level_id' => $targetLevel->id,
                'jadwal_id' => $jadwalAcuanId,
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
        $isInitialTersedia = ($tes->status_jadwal_awal ?? '') === 'Tersedia';

        $msg = $isInitialTersedia
            ? "Keputusan penempatan untuk {$siswaNama} ({$levelNama}) berhasil disimpan. Jadwal pilihan awal tersedia — buka Detail untuk mengirim penawaran konfirmasi kepada siswa."
            : "Keputusan penempatan untuk {$siswaNama} ({$levelNama}) berhasil disimpan (Status: Menunggu Penawaran Jadwal). Buka Detail untuk mengirim jadwal alternatif atau pemberitahuan Opsi B/C.";

        return redirect()->route('owner.tes-penempatan')
            ->with('success', $msg);
    }

    public function kirimPenawaranDariTes(
        Request $request,
        Pendaftaran $pendaftaran,
        WaitingListService $waitingListService,
        AturanPembukaanService $aturanService
    ) {
        if (!$aturanService->isPriorCourseStudent($pendaftaran)) {
            return redirect()->route('owner.tes-penempatan')
                ->withErrors(['tes' => 'Pengiriman penawaran dari halaman ini khusus untuk siswa yang pernah kursus.']);
        }

        $validated = $request->validate([
            'mode' => ['required', 'in:kirim_kelas,kirim_tidak_tersedia'],
            'kelas_id' => ['nullable', 'required_if:mode,kirim_kelas', 'exists:kelas,id'],
        ], [
            'kelas_id.required_if' => 'Pilih kelompok kelas yang akan ditawarkan kepada siswa.',
        ]);

        try {
            if ($validated['mode'] === 'kirim_tidak_tersedia') {
                $aturanService->sendUnavailableScheduleNoticeByOwner($pendaftaran, (int) Auth::id());
                $msg = 'Pemberitahuan jadwal belum tersedia berhasil dikirim ke siswa (Status: Menunggu Konfirmasi Siswa — Opsi B / Opsi C).';
            } else {
                $kelas = Kelas::with(['level', 'jadwal'])->findOrFail((int) $validated['kelas_id']);
                $hasExisting = Schema::hasTable('penawaran_jadwals')
                    && PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                        ->whereIn('status_penawaran', [
                            PenawaranJadwal::STATUS_TIDAK_SESUAI,
                            PenawaranJadwal::STATUS_MENUNGGU_RESPONS,
                        ])
                        ->exists();
                $waitingListService->sendScheduleOfferByOwner($pendaftaran, $kelas, Auth::id(), $hasExisting);
                $msg = 'Penawaran jadwal berhasil dikirim ke siswa (Status: Menunggu Konfirmasi Siswa).';
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
                ->withErrors(['tes' => $e->getMessage()]);
        }

        $latestWa = Schema::hasTable('whatsapp_notifications')
            ? WhatsappNotification::where('pendaftaran_id', $pendaftaran->id)->latest('id')->first()
            : null;
        if ($latestWa) {
            if ($latestWa->status_pengiriman === WhatsappNotification::STATUS_TERKIRIM) {
                $msg .= ' Pemberitahuan WhatsApp berhasil terkirim.';
            } elseif ($latestWa->status_pengiriman === WhatsappNotification::STATUS_GAGAL) {
                $msg .= ' Catatan: pengiriman WhatsApp gagal (' . ($latestWa->keterangan_kesalahan ?: 'periksa konfigurasi Fonnte') . ') dan dapat dicoba ulang pada detail siswa.';
            } elseif ($latestWa->status_pengiriman === WhatsappNotification::STATUS_DILEWATI) {
                $msg .= ' Pemberitahuan WhatsApp dilewati karena siswa belum mengaktifkan izin notifikasi WA.';
            }
        }

        return redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $pendaftaran->id])
            ->with('success', $msg);
    }

    public function retryWhatsapp(Request $request, WhatsappNotification $notification, WhatsAppService $whatsAppService)
    {
        try {
            $updated = $whatsAppService->retryFailedNotification($notification);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['whatsapp' => $e->getMessage()]);
        }

        $redirectTo = $request->input('redirect_to') === 'penawaran_detail' && $request->filled('offer_id')
            ? redirect()->route('owner.pengajuan-jadwal.detail', (int) $request->input('offer_id'))
            : ($notification->pendaftaran_id
                ? redirect()->route('owner.tes-penempatan', ['pendaftaran_id' => $notification->pendaftaran_id])
                : redirect()->route('owner.tes-penempatan'));

        if ($updated->status_pengiriman === WhatsappNotification::STATUS_GAGAL) {
            return $redirectTo->withErrors([
                'whatsapp' => 'Pengiriman ulang WhatsApp masih gagal: ' . ($updated->keterangan_kesalahan ?: 'Periksa konfigurasi gateway Fonnte.'),
            ]);
        }

        return $redirectTo->with('success', 'Pengiriman ulang pemberitahuan WhatsApp berhasil diproses (Status: ' . $updated->status_pengiriman . ').');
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
        return $this->serveLocalPaymentProof($pendaftaran->bukti_pembayaran, 'Bukti pembayaran tidak ditemukan.');
    }

    public function lihatBuktiTransaksi(PembayaranTransaksi $transaksi)
    {
        return $this->serveLocalPaymentProof($transaksi->bukti_pembayaran, 'Bukti pembayaran transaksi tidak ditemukan.');
    }

    private function serveLocalPaymentProof(?string $path, string $notFoundMessage)
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        if (!$path || !$disk->exists($path)) {
            abort(404, $notFoundMessage);
        }

        return $disk->response($path);
    }

    public function prosesVerifikasiPembayaran(Request $request, Pendaftaran $pendaftaran, WaitingListService $service)
    {
        return redirect()->route('owner.laporan')->with(
            'success',
            'Verifikasi pembayaran dilakukan secara final oleh Admin IEC setelah pencocokan riwayat transaksi QRIS BSI Merchant / laporan resmi. Owner cukup memantau laporan lengkap tanpa perlu menekan tombol persetujuan lagi.'
        );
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
        $selectedJenis = trim((string) $request->input('jenis', ''));
        $selectedJalur = trim((string) $request->input('jalur', ''));
        $selectedStatus = trim((string) $request->input('status', ''));
        $selectedPeriode = trim((string) $request->input('periode', ''));
        $filterTanggal = trim((string) $request->input('tanggal', ''));
        $filterBulan = trim((string) $request->input('bulan', ''));
        $filterTahun = trim((string) $request->input('tahun', ''));
        $filterMulai = trim((string) $request->input('tanggal_mulai', ''));
        $filterSelesai = trim((string) $request->input('tanggal_selesai', ''));
        $search = trim((string) $request->input('q', ''));

        $levels = Level::orderBy('jenis_kelas')->orderBy('nama_level')->get();

        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');
        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');

        $totalCalonSiswa = Pendaftaran::when($selectedLevelId, fn ($q) => $q->where('level_id', $selectedLevelId))->count();
        $totalWaitingList = WaitingList::where('status', 'Menunggu')
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->whereNotIn('id', $placedWlIds)
            ->whereHas('pendaftaran', function ($pq) use ($selectedLevelId, $hasEligibilityCols) {
                if ($selectedLevelId) {
                    $pq->where('level_id', $selectedLevelId);
                }
                if ($hasEligibilityCols) {
                    $pq->where('penempatan_oleh_owner', true)
                        ->whereNotNull('kelas_id')
                        ->whereNotNull('level_id')
                        ->where('status_pembayaran', 'Terverifikasi');
                } else {
                    $pq->whereNotNull('level_id')
                        ->whereIn('status', ['Pembayaran Terverifikasi', 'Terverifikasi', 'Menunggu dalam Waiting List']);
                }
            })
            ->count();
        $totalKelompokKelas = Kelas::when($selectedLevelId, fn ($q) => $q->where('level_id', $selectedLevelId))
            ->when(Schema::hasColumn('kelas', 'jenjang_pendidikan'), fn ($q) => $q->whereNotNull('jenjang_pendidikan'))
            ->count();
        $kapasitasMaksimal = 13;

        // Tentukan rentang periode (bekerja konsisten di MySQL & SQLite)
        $periodStart = null;
        $periodEnd = null;
        if ($selectedPeriode === 'harian' && $filterTanggal !== '') {
            try {
                $d = \Carbon\Carbon::parse($filterTanggal);
                $periodStart = $d->copy()->startOfDay();
                $periodEnd = $d->copy()->endOfDay();
            } catch (\Throwable $e) {
            }
        } elseif ($selectedPeriode === 'bulanan' && $filterBulan !== '') {
            try {
                $d = \Carbon\Carbon::parse($filterBulan . '-01');
                $periodStart = $d->copy()->startOfMonth()->startOfDay();
                $periodEnd = $d->copy()->endOfMonth()->endOfDay();
            } catch (\Throwable $e) {
            }
        } elseif ($selectedPeriode === 'tahunan' && $filterTahun !== '' && ctype_digit($filterTahun)) {
            $yearInt = (int) $filterTahun;
            if ($yearInt >= 2000 && $yearInt <= 2100) {
                $periodStart = \Carbon\Carbon::create($yearInt, 1, 1, 0, 0, 0);
                $periodEnd = \Carbon\Carbon::create($yearInt, 12, 31, 23, 59, 59);
            }
        } elseif ($selectedPeriode === 'rentang') {
            if ($filterMulai !== '') {
                try {
                    $periodStart = \Carbon\Carbon::parse($filterMulai)->startOfDay();
                } catch (\Throwable $e) {
                }
            }
            if ($filterSelesai !== '') {
                try {
                    $periodEnd = \Carbon\Carbon::parse($filterSelesai)->endOfDay();
                } catch (\Throwable $e) {
                }
            }
        }

        $hasTxTable = Schema::hasTable('pembayaran_transaksis');
        $hasTanggalBayarCol = $hasTxTable && Schema::hasColumn('pembayaran_transaksis', 'tanggal_bayar');
        $hasKuitansiCol = $hasTxTable && Schema::hasColumn('pembayaran_transaksis', 'nomor_kuitansi');
        $hasRefCol = $hasTxTable && Schema::hasColumn('pembayaran_transaksis', 'referensi_transaksi');

        $danaTerverifikasi = 0;
        $txTerverifikasiCount = 0;
        $danaMenunggu = 0;
        $txMenungguCount = 0;
        $txPerluPerbaikanCount = 0;
        $totalQris = 0;
        $txQrisCount = 0;
        $totalTunai = 0;
        $txTunaiCount = 0;
        $totalDp = 0;
        $txDpCount = 0;
        $totalPelunasan = 0;
        $txPelunasanCount = 0;
        $totalLunasLangsung = 0;
        $txLunasLangsungCount = 0;
        $totalJalurBaru = 0;
        $txJalurBaruCount = 0;
        $totalJalurPernah = 0;
        $txJalurPernahCount = 0;
        $danaPerMetode = collect();
        $transaksiTerbaru = new \Illuminate\Pagination\LengthAwarePaginator(collect(), 0, 15);
        $siswaLunasCount = 0;
        $siswaDpCount = 0;

        if ($hasTxTable) {
            $dateExpr = $hasTanggalBayarCol
                ? 'COALESCE(tanggal_bayar, verified_at, created_at)'
                : 'COALESCE(verified_at, created_at)';

            $baseTxQuery = PembayaranTransaksi::query()
                ->when($selectedLevelId, function ($q) use ($selectedLevelId) {
                    $q->whereHas('pendaftaran', fn ($pq) => $pq->where('level_id', $selectedLevelId));
                })
                ->when($selectedMetode !== '', function ($q) use ($selectedMetode) {
                    $q->where('metode_pembayaran', $selectedMetode);
                })
                ->when($selectedJenis !== '', function ($q) use ($selectedJenis) {
                    if ($selectedJenis === PembayaranTransaksi::JENIS_PENDAFTARAN) {
                        $q->whereIn('jenis_pembayaran', PembayaranTransaksi::REGISTRATION_TYPES);
                    } elseif ($selectedJenis === PembayaranTransaksi::JENIS_KURSUS_BULANAN) {
                        $q->whereIn('jenis_pembayaran', PembayaranTransaksi::MONTHLY_TYPES);
                    } else {
                        $q->where('jenis_pembayaran', $selectedJenis);
                    }
                })
                ->when(in_array($selectedJalur, [WaitingListService::JALUR_SISWA_BARU, WaitingListService::JALUR_PERNAH_KURSUS], true), function ($q) use ($selectedJalur, $service) {
                    $q->whereHas('pendaftaran', function ($pq) use ($selectedJalur, $service) {
                        $service->applyTrackFilterToPendaftaranQuery($pq, $selectedJalur);
                    });
                })
                ->when($periodStart !== null, function ($q) use ($dateExpr, $periodStart) {
                    $q->whereRaw("{$dateExpr} >= ?", [$periodStart->toDateTimeString()]);
                })
                ->when($periodEnd !== null, function ($q) use ($dateExpr, $periodEnd) {
                    $q->whereRaw("{$dateExpr} <= ?", [$periodEnd->toDateTimeString()]);
                })
                ->when($search !== '', function ($q) use ($search, $hasKuitansiCol, $hasRefCol) {
                    $cleanId = preg_replace('/[^0-9]/', '', $search);
                    $q->where(function ($sub) use ($search, $cleanId, $hasKuitansiCol, $hasRefCol) {
                        $sub->whereHas('pendaftaran.siswa', function ($sq) use ($search) {
                            $sq->where('nama', 'like', '%' . $search . '%')
                                ->orWhere('no_whatsapp', 'like', '%' . $search . '%');
                        });
                        if ($cleanId !== '' && (int) $cleanId > 0) {
                            $sub->orWhere('pembayaran_transaksis.id', (int) $cleanId);
                        }
                        if ($hasKuitansiCol) {
                            $sub->orWhere('nomor_kuitansi', 'like', '%' . $search . '%');
                        }
                        if ($hasRefCol) {
                            $sub->orWhere('referensi_transaksi', 'like', '%' . $search . '%');
                        }
                    });
                });

            // RINGKASAN KEUANGAN: HANYA menghitung transaksi berstatus 'Terverifikasi'
            $verifiedQuery = (clone $baseTxQuery)->where('status', PembayaranTransaksi::STATUS_TERVERIFIKASI);
            $danaTerverifikasi = (int) (clone $verifiedQuery)->sum('nominal');
            $txTerverifikasiCount = (int) (clone $verifiedQuery)->count();

            $totalQris = (int) (clone $verifiedQuery)->where('metode_pembayaran', 'QRIS')->sum('nominal');
            $txQrisCount = (int) (clone $verifiedQuery)->where('metode_pembayaran', 'QRIS')->count();
            $totalTunai = (int) (clone $verifiedQuery)->where('metode_pembayaran', 'Tunai')->sum('nominal');
            $txTunaiCount = (int) (clone $verifiedQuery)->where('metode_pembayaran', 'Tunai')->count();

            $totalDp = (int) (clone $verifiedQuery)
                ->whereIn('jenis_pembayaran', PembayaranTransaksi::REGISTRATION_TYPES)
                ->sum('nominal');
            $txDpCount = (int) (clone $verifiedQuery)
                ->whereIn('jenis_pembayaran', PembayaranTransaksi::REGISTRATION_TYPES)
                ->count();
            $totalPelunasan = (int) (clone $verifiedQuery)
                ->whereIn('jenis_pembayaran', PembayaranTransaksi::MONTHLY_TYPES)
                ->sum('nominal');
            $txPelunasanCount = (int) (clone $verifiedQuery)
                ->whereIn('jenis_pembayaran', PembayaranTransaksi::MONTHLY_TYPES)
                ->count();
            $totalLunasLangsung = (int) (clone $verifiedQuery)
                ->where('jenis_pembayaran', PembayaranTransaksi::JENIS_LUNAS)
                ->sum('nominal');
            $txLunasLangsungCount = (int) (clone $verifiedQuery)
                ->where('jenis_pembayaran', PembayaranTransaksi::JENIS_LUNAS)
                ->count();

            $verifiedBaruQuery = (clone $verifiedQuery)->whereHas('pendaftaran', function ($pq) use ($service) {
                $service->applyTrackFilterToPendaftaranQuery($pq, WaitingListService::JALUR_SISWA_BARU);
            });
            $totalJalurBaru = (int) (clone $verifiedBaruQuery)->sum('nominal');
            $txJalurBaruCount = (int) (clone $verifiedBaruQuery)->count();

            $verifiedPernahQuery = (clone $verifiedQuery)->whereHas('pendaftaran', function ($pq) use ($service) {
                $service->applyTrackFilterToPendaftaranQuery($pq, WaitingListService::JALUR_PERNAH_KURSUS);
            });
            $totalJalurPernah = (int) (clone $verifiedPernahQuery)->sum('nominal');
            $txJalurPernahCount = (int) (clone $verifiedPernahQuery)->count();

            $pendingQuery = (clone $baseTxQuery)->whereIn('status', PembayaranTransaksi::PENDING_STATUSES);
            $danaMenunggu = (int) (clone $pendingQuery)->sum('nominal');
            $txMenungguCount = (int) (clone $pendingQuery)->count();
            $txPerluPerbaikanCount = (int) (clone $baseTxQuery)
                ->where('status', PembayaranTransaksi::STATUS_PERLU_PERBAIKAN)
                ->count();

            $danaPerMetode = (clone $verifiedQuery)
                ->select('metode_pembayaran', DB::raw('COUNT(*) as jumlah_transaksi'), DB::raw('SUM(nominal) as total_nominal'))
                ->groupBy('metode_pembayaran')
                ->orderByDesc('total_nominal')
                ->get();

            $tableQuery = (clone $baseTxQuery)
                ->when($selectedStatus !== '', function ($q) use ($selectedStatus) {
                    $q->where('status', $selectedStatus);
                })
                ->with([
                    'pendaftaran.siswa',
                    'pendaftaran.level',
                    'pendaftaran.jadwal',
                    'pendaftaran.kelas.level',
                    'pendaftaran.kelas.jadwal',
                    'verifier',
                    'adminReviewer',
                ])
                ->orderByRaw("{$dateExpr} DESC")
                ->orderByDesc('id');

            $transaksiTerbaru = $tableQuery->paginate(15)->withQueryString();

            $pagePendaftaranIds = $transaksiTerbaru->getCollection()
                ->pluck('pendaftaran_id')
                ->filter()
                ->unique()
                ->values();

            $historiesByPendaftaran = Schema::hasTable('pembayaran_status_histories') && $pagePendaftaranIds->isNotEmpty()
                ? PembayaranStatusHistory::with(['actor', 'transaksi'])
                    ->whereIn('pendaftaran_id', $pagePendaftaranIds)
                    ->orderByDesc('changed_at')
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('pendaftaran_id')
                : collect();

            $allTxByPendaftaran = $pagePendaftaranIds->isNotEmpty()
                ? PembayaranTransaksi::with(['verifier', 'adminReviewer'])
                    ->whereIn('pendaftaran_id', $pagePendaftaranIds)
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('pendaftaran_id')
                : collect();

            $summaryCache = [];
            foreach ($transaksiTerbaru as $tx) {
                $p = $tx->pendaftaran;
                if ($p) {
                    $pid = $p->id;
                    if (!isset($summaryCache[$pid])) {
                        $summaryCache[$pid] = $service->getPaymentSummary($p);
                    }
                    $tx->tagihan_summary = $summaryCache[$pid];
                    $tx->jalur_key = $service->resolveStudentTrack($p);
                    $tx->jalur_label = $service->getTrackLabel($tx->jalur_key);
                } else {
                    $tx->tagihan_summary = null;
                    $tx->jalur_key = WaitingListService::JALUR_SISWA_BARU;
                    $tx->jalur_label = 'Siswa Baru';
                }

                $lvl = ($p && $p->kelas && $p->kelas->level) ? $p->kelas->level : ($p ? $p->level : null);
                $jdw = ($p && $p->kelas && $p->kelas->jadwal) ? $p->kelas->jadwal : ($p ? $p->jadwal : null);
                $payMoment = $tx->tanggal_bayar ?? $tx->created_at;
                $verifMoment = $tx->verified_at;
                $reviewMoment = $tx->admin_reviewed_at;

                $pHistRows = ($p ? ($historiesByPendaftaran->get($p->id) ?? collect()) : collect())
                    ->map(function ($h) {
                        return [
                            'waktu' => $h->changed_at ? \Carbon\Carbon::parse($h->changed_at)->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-',
                            'dari' => $h->status_sebelumnya ?: '-',
                            'ke' => $h->status_baru ?: '-',
                            'pelaku' => $h->actor ? $h->actor->name : 'Sistem',
                            'catatan' => $h->catatan ?: '—',
                        ];
                    })
                    ->values()
                    ->all();

                $pTxRows = ($p ? ($allTxByPendaftaran->get($p->id) ?? collect()) : collect())
                    ->map(function (PembayaranTransaksi $t) {
                        return [
                            'kode' => $t->formattedCode(),
                            'jenis' => $t->jenis_pembayaran,
                            'metode' => $t->metode_pembayaran,
                            'nominal' => 'Rp ' . number_format((int) $t->nominal, 0, ',', '.'),
                            'status' => $t->status,
                            'waktu' => $t->created_at ? $t->created_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-',
                            'proof_url' => !empty($t->bukti_pembayaran) ? route('owner.verifikasi-pembayaran.transaksi.bukti', $t->id) : null,
                            'kuitansi' => $t->nomor_kuitansi ?? null,
                            'catatan' => $t->catatan ?: ($t->admin_review_note ?: ''),
                        ];
                    })
                    ->values()
                    ->all();

                $tx->detail_payload = [
                    'kode' => $tx->formattedCode(),
                    'id' => $tx->id,
                    'nama_siswa' => ($p && $p->siswa) ? $p->siswa->nama : '-',
                    'wa_siswa' => ($p && $p->siswa) ? $p->siswa->no_whatsapp : '-',
                    'jalur' => $tx->jalur_label,
                    'kelas' => $lvl ? trim($lvl->jenis_kelas . ' ' . $lvl->nama_level) : 'Belum ditentukan',
                    'jadwal' => $jdw ? $jdw->deskripsi : '-',
                    'jenis' => $tx->jenis_pembayaran ?: 'DP',
                    'metode' => $tx->metode_pembayaran ?: '-',
                    'nominal' => 'Rp ' . number_format((int) $tx->nominal, 0, ',', '.'),
                    'status' => $tx->status,
                    'tanggal_bayar' => $payMoment ? \Carbon\Carbon::parse($payMoment)->timezone('Asia/Makassar')->format('d M Y') : '-',
                    'waktu_bayar' => $payMoment ? \Carbon\Carbon::parse($payMoment)->timezone('Asia/Makassar')->format('H.i') . ' WITA' : '-',
                    'verifikator' => $tx->verifier ? $tx->verifier->name : '—',
                    'waktu_verifikasi' => $verifMoment ? $verifMoment->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '—',
                    'admin_reviewer' => $tx->adminReviewer ? $tx->adminReviewer->name : '—',
                    'waktu_review' => $reviewMoment ? $reviewMoment->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '—',
                    'referensi_transaksi' => $tx->referensi_transaksi ?? null,
                    'nomor_kuitansi' => $tx->nomor_kuitansi ?? null,
                    'penerima_tunai' => $tx->penerima_tunai ?? null,
                    'catatan' => trim((string) ($tx->catatan ?: $tx->admin_review_note ?: '—')),
                    'proof_url' => !empty($tx->bukti_pembayaran) ? route('owner.verifikasi-pembayaran.transaksi.bukti', $tx->id) : null,
                    'histories' => $pHistRows,
                    'all_transactions' => $pTxRows,
                ];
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
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_lists.waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->whereNotIn('waiting_lists.id', $placedWlIds)
            ->join('pendaftarans', 'pendaftarans.id', '=', 'waiting_lists.pendaftaran_id')
            ->when($hasEligibilityCols, function ($q) {
                $q->where('pendaftarans.penempatan_oleh_owner', true)
                    ->whereNotNull('pendaftarans.kelas_id')
                    ->whereNotNull('pendaftarans.level_id')
                    ->where('pendaftarans.status_pembayaran', 'Terverifikasi');
            }, function ($q) {
                $q->whereNotNull('pendaftarans.level_id')
                    ->whereIn('pendaftarans.status', ['Pembayaran Terverifikasi', 'Terverifikasi', 'Menunggu dalam Waiting List']);
            })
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

        $riwayatStatusPembayaran = Schema::hasTable('pembayaran_status_histories')
            ? PembayaranStatusHistory::with(['pendaftaran.siswa', 'transaksi', 'actor'])
                ->when($selectedLevelId, function ($q) use ($selectedLevelId) {
                    $q->whereHas('pendaftaran', fn ($pq) => $pq->where('level_id', $selectedLevelId));
                })
                ->when($selectedMetode !== '', function ($q) use ($selectedMetode) {
                    $q->whereHas('transaksi', fn ($tq) => $tq->where('metode_pembayaran', $selectedMetode));
                })
                ->when(in_array($selectedJalur, [WaitingListService::JALUR_SISWA_BARU, WaitingListService::JALUR_PERNAH_KURSUS], true), function ($q) use ($selectedJalur, $service) {
                    $q->whereHas('pendaftaran', function ($pq) use ($selectedJalur, $service) {
                        $service->applyTrackFilterToPendaftaranQuery($pq, $selectedJalur);
                    });
                })
                ->when($periodStart !== null, fn ($q) => $q->where('changed_at', '>=', $periodStart))
                ->when($periodEnd !== null, fn ($q) => $q->where('changed_at', '<=', $periodEnd))
                ->when($search !== '', function ($q) use ($search, $hasKuitansiCol, $hasRefCol) {
                    $cleanId = preg_replace('/[^0-9]/', '', $search);
                    $q->where(function ($sub) use ($search, $cleanId, $hasKuitansiCol, $hasRefCol) {
                        $sub->whereHas('pendaftaran.siswa', function ($sq) use ($search) {
                            $sq->where('nama', 'like', '%' . $search . '%')
                                ->orWhere('no_whatsapp', 'like', '%' . $search . '%');
                        });
                        if ($cleanId !== '' && (int) $cleanId > 0) {
                            $sub->orWhere('pembayaran_transaksi_id', (int) $cleanId);
                        }
                        if ($hasKuitansiCol || $hasRefCol) {
                            $sub->orWhereHas('transaksi', function ($tq) use ($search, $hasKuitansiCol, $hasRefCol) {
                                $tq->where(function ($tSub) use ($search, $hasKuitansiCol, $hasRefCol) {
                                    if ($hasKuitansiCol) {
                                        $tSub->orWhere('nomor_kuitansi', 'like', '%' . $search . '%');
                                    }
                                    if ($hasRefCol) {
                                        $tSub->orWhere('referensi_transaksi', 'like', '%' . $search . '%');
                                    }
                                });
                            });
                        }
                    });
                })
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->limit(30)
                ->get()
            : collect();

        return view('owner.laporan', compact(
            'levels',
            'selectedLevelId',
            'selectedMetode',
            'selectedJenis',
            'selectedJalur',
            'selectedStatus',
            'selectedPeriode',
            'filterTanggal',
            'filterBulan',
            'filterTahun',
            'filterMulai',
            'filterSelesai',
            'search',
            'totalCalonSiswa',
            'totalWaitingList',
            'totalKelompokKelas',
            'kapasitasMaksimal',
            'danaTerverifikasi',
            'txTerverifikasiCount',
            'danaMenunggu',
            'txMenungguCount',
            'txPerluPerbaikanCount',
            'totalQris',
            'txQrisCount',
            'totalTunai',
            'txTunaiCount',
            'totalDp',
            'txDpCount',
            'totalPelunasan',
            'txPelunasanCount',
            'totalLunasLangsung',
            'txLunasLangsungCount',
            'totalJalurBaru',
            'txJalurBaruCount',
            'totalJalurPernah',
            'txJalurPernahCount',
            'danaPerMetode',
            'transaksiTerbaru',
            'riwayatStatusPembayaran',
            'siswaLunasCount',
            'siswaDpCount',
            'wlSummaryRows',
            'qrisActive'
        ));
    }

    public function getChatSiswa(Siswa $siswa, WhatsAppService $whatsAppService)
    {
        $messages = collect();

        if (Schema::hasTable('chat_pesans')) {
            ChatPesan::where('siswa_id', $siswa->id)
                ->where('pengirim_role', ChatPesan::ROLE_SISWA)
                ->whereNull('dibaca_at')
                ->update(['dibaca_at' => now()]);

            $messages = ChatPesan::with('pengirim:id,name')
                ->where('siswa_id', $siswa->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->map(function (ChatPesan $m) {
                    return [
                        'id' => $m->id,
                        'pengirim_role' => $m->pengirim_role,
                        'pengirim_nama' => $m->pengirim ? $m->pengirim->name : $m->pengirim_role,
                        'topik' => $m->topik,
                        'pesan' => $m->pesan,
                        'kirim_whatsapp' => (bool) $m->kirim_whatsapp,
                        'wa_status' => $m->wa_status,
                        'wa_error' => $m->wa_error,
                        'waktu' => $m->created_at
                            ? $m->created_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                            : '-',
                    ];
                })
                ->values();
        }

        return response()->json([
            'siswa' => [
                'id' => $siswa->id,
                'nama' => $siswa->nama,
                'no_whatsapp' => $siswa->no_whatsapp,
                'jenjang_pendidikan' => $siswa->jenjang_pendidikan,
                'whatsapp_consent' => $siswa->hasActiveWhatsappConsent(),
            ],
            'fonnte_configured' => $whatsAppService->isConfigured(),
            'messages' => $messages,
        ]);
    }

    public function kirimChatSiswa(Request $request, Siswa $siswa, WhatsAppService $whatsAppService)
    {
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
            'topik' => ['nullable', 'string', 'in:' . implode(',', ChatPesan::TOPIK_OPTIONS)],
            'pendaftaran_id' => ['nullable', 'integer'],
            'kirim_whatsapp' => ['nullable', 'boolean'],
        ], [
            'pesan.required' => 'Isi pesan wajib ditulis sebelum dikirim.',
            'pesan.max' => 'Panjang pesan maksimal 2000 karakter.',
        ]);

        if (!Schema::hasTable('chat_pesans')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tabel chat belum tersedia. Jalankan migrasi database terlebih dahulu.'], 500);
            }
            return redirect()->route('owner.dashboard')->withErrors(['chat' => 'Tabel chat belum tersedia.']);
        }

        $pendaftaranId = null;
        if (!empty($validated['pendaftaran_id'])) {
            $ownedPendaftaran = Pendaftaran::where('id', (int) $validated['pendaftaran_id'])
                ->where('siswa_id', $siswa->id)
                ->first();
            $pendaftaranId = $ownedPendaftaran ? $ownedPendaftaran->id : null;
        }

        $topik = $validated['topik'] ?? 'Pendaftaran';
        $kirimWa = $request->boolean('kirim_whatsapp');

        // 1. Simpan pesan internal terlebih dahulu
        $chat = ChatPesan::create([
            'siswa_id' => $siswa->id,
            'pendaftaran_id' => $pendaftaranId,
            'pengirim_user_id' => Auth::id(),
            'pengirim_role' => ChatPesan::ROLE_OWNER,
            'topik' => $topik,
            'pesan' => trim($validated['pesan']),
            'kirim_whatsapp' => $kirimWa,
            'wa_status' => ChatPesan::WA_TIDAK_DIKIRIM,
        ]);

        // 2. Catat notifikasi in-app agar siswa melihat pemberitahuan di portal
        if (Schema::hasTable('notifikasis')) {
            Notifikasi::create([
                'siswa_id' => $siswa->id,
                'jenis_notifikasi' => 'Pendaftaran',
                'judul' => 'Pesan dari Owner IEC (' . $topik . ')',
                'pesan' => mb_substr(trim($validated['pesan']), 0, 250),
                'tanggal_kirim' => now(),
                'status_baca' => false,
            ]);
        }

        // 3. Jika diminta kirim via WhatsApp/Fonnte, laporkan status pengiriman secara akurat
        if ($kirimWa) {
            $waResult = $whatsAppService->sendChatMessageViaFonnte($siswa, trim($validated['pesan']), $topik);
            $chat->update([
                'wa_nomor_tujuan' => $waResult['nomor_tujuan'],
                'wa_status' => $waResult['status'],
                'wa_message_id' => $waResult['message_id'],
                'wa_error' => $waResult['error'],
                'wa_sent_at' => $waResult['sent_at'],
            ]);
            $chat->refresh();
        }

        $feedback = 'Pesan internal berhasil disimpan untuk ' . $siswa->nama . '.';
        if ($kirimWa) {
            if ($chat->wa_status === ChatPesan::WA_TERKIRIM) {
                $feedback .= ' Pesan WhatsApp via Fonnte berhasil terkirim.';
            } elseif ($chat->wa_status === ChatPesan::WA_DILEWATI) {
                $feedback .= ' Pengiriman WhatsApp dilewati: ' . $chat->wa_error;
            } else {
                $feedback .= ' Pengiriman WhatsApp GAGAL: ' . ($chat->wa_error ?: 'Fonnte gagal atau perangkat terputus.');
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $feedback,
                'chat' => [
                    'id' => $chat->id,
                    'pengirim_role' => $chat->pengirim_role,
                    'pengirim_nama' => Auth::user() ? Auth::user()->name : 'Owner',
                    'topik' => $chat->topik,
                    'pesan' => $chat->pesan,
                    'kirim_whatsapp' => (bool) $chat->kirim_whatsapp,
                    'wa_status' => $chat->wa_status,
                    'wa_error' => $chat->wa_error,
                    'waktu' => $chat->created_at
                        ? $chat->created_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
                        : '-',
                ],
            ], 201);
        }

        return redirect()->route('owner.dashboard')->with('success', $feedback);
    }
}
