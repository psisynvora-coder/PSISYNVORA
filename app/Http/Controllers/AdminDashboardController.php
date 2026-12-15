<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\PembayaranTransaksi;
use App\Models\Pendaftaran;
use App\Models\QrisSetting;
use App\Models\WaitingList;
use App\Models\WhatsappNotification;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class AdminDashboardController extends Controller
{
    private function officialWaitingListQuery(bool $hasEligibilityCols, ?string $jalur = null, ?WaitingListService $service = null)
    {
        $trackService = $service ?? new WaitingListService();
        $placedWlIds = \Illuminate\Support\Facades\DB::table('penempatan_kelas')->pluck('waiting_list_id');

        return WaitingList::with([
            'pendaftaran.siswa',
            'pendaftaran.level',
            'pendaftaran.jadwal',
            'kelas.level',
            'kelas.jadwal',
        ])
            ->where('status', 'Menunggu')
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->whereNotIn('id', $placedWlIds)
            ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols, $jalur, $trackService) {
                if ($hasEligibilityCols) {
                    $q->where('penempatan_oleh_owner', true)
                        ->whereNotNull('kelas_id')
                        ->whereNotNull('level_id')
                        ->where('status_pembayaran', 'Terverifikasi');
                } else {
                    $q->whereNotNull('level_id')
                        ->whereIn('status', [
                            'Pembayaran Terverifikasi',
                            'Pembayaran Diverifikasi',
                            'Terverifikasi',
                            'Menunggu dalam Waiting List',
                        ]);
                }

                if ($jalur !== null) {
                    $trackService->applyTrackFilterToPendaftaranQuery($q, $jalur);
                }
            });
    }

    private function buildAllEightCategoryClasses(WaitingListService $service)
    {
        $levels = Level::with(['kelas.jadwal'])
            ->orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();

        $rows = collect();

        foreach ($levels as $level) {
            $categoryName = trim($level->jenis_kelas . ' ' . $level->nama_level);
            $validClasses = $level->kelas->reject(fn (Kelas $k) => $k->requiresOwnerJenjangAssignment());

            if ($validClasses->isEmpty()) {
                $rows->push([
                    'option_key' => 'level:' . $level->id,
                    'id' => null,
                    'level_id' => $level->id,
                    'jenjang_pendidikan' => null,
                    'is_kelas_historis' => false,
                    'jenis_kelas' => $level->jenis_kelas,
                    'nama_level' => $level->nama_level,
                    'nama' => $categoryName,
                    'nama_kelompok' => $categoryName,
                    'jadwal' => 'Belum memiliki jadwal',
                    'nama_guru' => null,
                    'periode_mulai' => null,
                    'jumlah_siswa' => 0,
                    'sisa_slot' => 0,
                    'kapasitas' => 13,
                    'status_kelas' => 'Belum Dimulai',
                    'status_kelompok' => 'Belum memiliki jadwal',
                    'status_penerimaan' => 'Belum Tersedia',
                    'terkunci_dua_bulan' => false,
                    'is_eligible' => false,
                ]);
                continue;
            }

            foreach ($validClasses->sortBy('jadwal_id') as $kelas) {
                $kapasitas = min((int) ($kelas->kuota ?? 13), 13);
                $jumlahSiswa = (int) ($kelas->jumlah_siswa ?? 0);
                $hasSchedule = $kelas->jadwal_id !== null && $kelas->jadwal !== null;
                $materialSummary = $service->getMaterialProgressSummary($kelas);
                $ditutupMateri = $materialSummary['is_closed_by_material'];
                $statusKelas = $service->resolveClassStatus($kelas);
                $statusPenerimaan = $service->resolveAdmissionStatus($kelas);
                $statusKelompok = !$hasSchedule ? 'Belum memiliki jadwal' : $statusPenerimaan;
                $isEligible = $service->isClassAcceptingStudents($kelas);
                $sisaSlot = $isEligible ? max(0, $kapasitas - $jumlahSiswa) : 0;

                $rows->push([
                    'option_key' => 'kelas:' . $kelas->id,
                    'id' => $kelas->id,
                    'level_id' => $level->id,
                    'jenjang_pendidikan' => Kelas::normalizeJenjangGroup($kelas->jenjang_pendidikan),
                    'is_kelas_historis' => $kelas->requiresOwnerJenjangAssignment(),
                    'jenis_kelas' => $level->jenis_kelas,
                    'nama_level' => $level->nama_level,
                    'nama' => $categoryName,
                    'nama_kelompok' => $kelas->displayCleanGroupName(),
                    'jadwal' => $hasSchedule ? $kelas->jadwal->deskripsi : 'Belum memiliki jadwal',
                    'nama_guru' => $kelas->nama_guru ?? null,
                    'periode_mulai' => $kelas->periode_mulai,
                    'jumlah_siswa' => $jumlahSiswa,
                    'sisa_slot' => $sisaSlot,
                    'kapasitas' => $kapasitas,
                    'status_kelas' => $statusKelas,
                    'status_kelompok' => $statusKelompok,
                    'status_penerimaan' => $statusPenerimaan,
                    'terkunci_dua_bulan' => $ditutupMateri,
                    'material_summary' => $materialSummary,
                    'is_eligible' => $isEligible,
                ]);
            }
        }

        return $rows;
    }

    private function pendingOwnerPlacementQuery(bool $hasEligibilityCols)
    {
        $placedWlIds = \Illuminate\Support\Facades\DB::table('penempatan_kelas')->pluck('waiting_list_id');

        return Pendaftaran::with(['siswa', 'level', 'jadwal', 'kelas.level', 'kelas.jadwal'])
            ->whereNotIn('status', [
                'Ditempatkan',
                'Dibatalkan',
                'Dibatalkan oleh Siswa',
                'Dibatalkan Siswa',
            ])
            ->when(Schema::hasColumn('pendaftarans', 'status_alur'), function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('status_alur')
                        ->orWhereNotIn('status_alur', [
                            Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
                            Pendaftaran::STATUS_ALUR_KEDALUWARSA,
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
                $q->where('status', 'Ditempatkan')
                    ->orWhereIn('id', $placedWlIds);
            });
    }

    private function enrichPendaftaranStatus(Pendaftaran $p, bool $hasEligibilityCols): Pendaftaran
    {
        $tesEvaluated = $p->tesPenempatan !== null
            && $p->tesPenempatan->dinilai_at !== null
            && $p->tesPenempatan->level_id !== null;
        $hasOwnerComplete = $hasEligibilityCols
            ? ((bool) $p->penempatan_oleh_owner && $p->kelas_id !== null && $p->level_id !== null)
            : ($p->level_id !== null);

        $riwayatLower = mb_strtolower(trim((string) $p->riwayat_kursus));
        $pernahKursus = str_contains($riwayatLower, 'pernah') && !str_contains($riwayatLower, 'belum');
        $statusLower = mb_strtolower(trim((string) $p->status));

        // Status Tes Penempatan
        if (!$pernahKursus) {
            $statusTes = 'Tidak perlu tes';
        } elseif ($hasOwnerComplete || $tesEvaluated || str_contains($statusLower, 'sudah dites') || str_contains($statusLower, 'selesai tes')) {
            $statusTes = 'Sudah dites oleh Owner';
        } else {
            $statusTes = 'Wajib tes penempatan (Owner)';
        }

        // Status Penempatan
        if ($statusLower === 'ditempatkan') {
            $statusPenempatan = 'Sudah ditempatkan';
        } elseif ($hasOwnerComplete) {
            $statusPenempatan = 'Sudah ditentukan Owner';
        } elseif ($statusLower === 'menunggu konfirmasi siswa') {
            $statusPenempatan = 'Menunggu konfirmasi siswa';
        } elseif ($p->level_id !== null && ($hasEligibilityCols ? $p->kelas_id === null : false)) {
            $statusPenempatan = $tesEvaluated ? 'Menunggu penawaran jadwal Owner' : 'Kelas & level ditentukan (Menunggu jadwal)';
        } elseif (str_contains($statusLower, 'sudah dites') || str_contains($statusLower, 'selesai tes')) {
            $statusPenempatan = 'Sudah dites (Menunggu kelas Owner)';
        } elseif ($pernahKursus) {
            $statusPenempatan = 'Menunggu tes penempatan';
        } else {
            $statusPenempatan = 'Belum diperiksa Owner';
        }

        $p->status_tes_penempatan = $statusTes;
        $p->status_penempatan_owner = $statusPenempatan;
        $p->has_owner_complete = $hasOwnerComplete;
        $p->preferensi_jadwal = $p->jadwal ? $p->jadwal->deskripsi : '-';

        // Separate payment status label (never conflated with Owner placement; never show bill before eligible)
        $statusAlur = Schema::hasColumn('pendaftarans', 'status_alur') ? (string) ($p->status_alur ?? '') : '';
        if ($statusAlur === Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA || str_contains($statusLower, 'dibatalkan')) {
            $p->status_pembayaran_label = 'Dibatalkan';
        } elseif ($statusAlur === Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS) {
            $p->status_pembayaran_label = 'Belum Diperlukan';
        } elseif ($hasEligibilityCols) {
            $payLower = mb_strtolower(trim((string) ($p->status_pembayaran ?? '')));
            if ($payLower === 'terverifikasi') {
                $p->status_pembayaran_label = 'Terverifikasi';
            } elseif ($payLower === 'menunggu konfirmasi owner') {
                $p->status_pembayaran_label = 'Menunggu Konfirmasi Owner';
            } elseif ($payLower === 'perlu perbaikan') {
                $p->status_pembayaran_label = 'Perlu Perbaikan';
            } elseif (in_array($payLower, ['menunggu verifikasi', 'menunggu pemeriksaan admin'], true) && !empty($p->bukti_pembayaran)) {
                $p->status_pembayaran_label = 'Menunggu Pemeriksaan Admin';
            } elseif (!$hasOwnerComplete) {
                $p->status_pembayaran_label = 'Belum Tersedia';
            } elseif (!empty($p->metode_pembayaran) && empty($p->bukti_pembayaran)) {
                $p->status_pembayaran_label = 'Menunggu Pembayaran';
            } else {
                $p->status_pembayaran_label = 'Menunggu Pembayaran';
            }
        } else {
            $p->status_pembayaran_label = $p->status;
        }

        return $p;
    }

    private function applyCalonSiswaStatusFilter($query, string $statusFilter, bool $hasEligibilityCols): void
    {
        if ($statusFilter === '') {
            return;
        }

        if (!$hasEligibilityCols) {
            switch ($statusFilter) {
                case 'Menunggu Penempatan Owner':
                case 'Menunggu Penempatan':
                case 'Pendaftaran Berhasil':
                    $query->whereNull('level_id')->where('status', '!=', 'Ditempatkan');
                    break;
                case 'Menunggu Pembayaran':
                    $query->whereNotNull('level_id')
                        ->whereIn('status', ['Menunggu', 'Menunggu Pembayaran', 'Menunggu Pembayaran DP', 'Belum Bayar']);
                    break;
                case 'Menunggu Verifikasi Pembayaran':
                    $query->whereIn('status', ['Menunggu Verifikasi Pembayaran', 'Menunggu Verifikasi', 'Belum Diverifikasi']);
                    break;
                case 'Perlu Perbaikan Pembayaran':
                    $query->whereIn('status', ['Perlu Perbaikan Pembayaran', 'Pembayaran Ditolak', 'Perlu Perbaikan']);
                    break;
                case 'Menunggu dalam Waiting List':
                    $query->whereNotNull('level_id')
                        ->whereIn('status', ['Pembayaran Terverifikasi', 'Pembayaran Diverifikasi', 'Terverifikasi', 'Menunggu dalam Waiting List'])
                        ->whereHas('waitingList', fn ($q) => $q->where('status', 'Menunggu'));
                    break;
                case 'Ditempatkan':
                    $query->where(function ($q) {
                        $q->whereNotNull('level_id')->orWhere('status', 'Ditempatkan');
                    });
                    break;
                default:
                    $query->where('status', $statusFilter);
                    break;
            }
            return;
        }

        $cancelledStatuses = ['Dibatalkan', 'Dibatalkan oleh Siswa', 'Dibatalkan Siswa'];
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');

        switch ($statusFilter) {
            case 'Menunggu Penempatan Owner':
            case 'Menunggu Penempatan':
            case 'Pendaftaran Berhasil':
                $query->whereNotIn('status', array_merge(['Ditempatkan'], $cancelledStatuses))
                    ->when($hasAlurCol, function ($q) {
                        $q->where(function ($sub) {
                            $sub->whereNull('status_alur')
                                ->orWhereNotIn('status_alur', [
                                    Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
                                    Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                                ]);
                        });
                    })
                    ->where(function ($q) {
                        $q->where('penempatan_oleh_owner', false)
                            ->orWhereNull('kelas_id')
                            ->orWhereNull('level_id');
                    });
                break;

            case 'Menunggu Pembayaran':
                $query->whereNotIn('status', $cancelledStatuses)
                    ->where('penempatan_oleh_owner', true)
                    ->whereNotNull('kelas_id')
                    ->whereNotNull('level_id')
                    ->whereNull('bukti_pembayaran')
                    ->where(function ($q) {
                        $q->whereNull('status_pembayaran')
                            ->orWhereIn('status_pembayaran', ['', 'Belum Bayar', 'Menunggu', 'Menunggu Pembayaran', 'Menunggu Bukti Pembayaran']);
                    });
                break;

            case 'Menunggu Verifikasi Pembayaran':
            case 'Menunggu Pemeriksaan Admin':
                $pendingPayStatuses = [
                    'Menunggu Pemeriksaan Admin',
                    'Menunggu Verifikasi',
                    'Menunggu Konfirmasi Owner',
                ];
                $hasTxTable = Schema::hasTable('pembayaran_transaksis');
                $query->whereNotIn('status', $cancelledStatuses)
                    ->where(function ($q) use ($pendingPayStatuses, $hasTxTable) {
                        $q->where(function ($sub) use ($pendingPayStatuses) {
                            $sub->whereIn('status_pembayaran', $pendingPayStatuses)
                                ->whereNotNull('bukti_pembayaran');
                        });
                        if ($hasTxTable) {
                            $q->orWhereHas('pembayaranTransaksis', function ($txq) use ($pendingPayStatuses) {
                                $txq->whereIn('status', $pendingPayStatuses);
                            });
                        }
                    });
                break;

            case 'Menunggu Konfirmasi Owner':
                $query->whereNotIn('status', $cancelledStatuses)
                    ->where('status_pembayaran', 'Menunggu Konfirmasi Owner');
                break;

            case 'Perlu Perbaikan Pembayaran':
                $query->whereNotIn('status', $cancelledStatuses)
                    ->where('status_pembayaran', 'Perlu Perbaikan');
                break;

            case 'Menunggu dalam Waiting List':
                $placedWlIds = \Illuminate\Support\Facades\DB::table('penempatan_kelas')->pluck('waiting_list_id');
                $query->whereNotIn('status', $cancelledStatuses)
                    ->where('penempatan_oleh_owner', true)
                    ->whereNotNull('kelas_id')
                    ->whereNotNull('level_id')
                    ->where('status_pembayaran', 'Terverifikasi')
                    ->whereHas('waitingList', function ($q) use ($placedWlIds) {
                        $q->where('status', 'Menunggu')
                            ->whereNotIn('id', $placedWlIds);
                        if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                            $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                        }
                    });
                break;

            case 'Ditempatkan':
                $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->where('penempatan_oleh_owner', true)
                            ->whereNotNull('kelas_id')
                            ->whereNotNull('level_id');
                    })->orWhere('status', 'Ditempatkan');
                });
                break;
        }
    }

    public function index(WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        // 1. Calon Siswa Baru (total registrations & today's increment)
        $calonSiswaCount = Pendaftaran::count();
        $calonSiswaHariIniCount = Pendaftaran::whereDate('created_at', now()->toDateString())->count();

        // 2. Menunggu Pemeriksaan / Verifikasi Admin (sinkron dengan Verifikasi Pembayaran & Sidebar Admin, termasuk DP & Pelunasan)
        $cancelledStatuses = ['Dibatalkan', 'Dibatalkan oleh Siswa', 'Dibatalkan Siswa'];
        $menungguVerifikasiQuery = Pendaftaran::whereNotIn('status', $cancelledStatuses);
        if ($hasEligibilityCols) {
            $pendingPayStatuses = [
                'Menunggu Pemeriksaan Admin',
                'Menunggu Verifikasi',
                'Menunggu Konfirmasi Owner',
            ];
            $hasTxTable = Schema::hasTable('pembayaran_transaksis');
            $menungguVerifikasiQuery->where(function ($q) use ($pendingPayStatuses, $hasTxTable) {
                $q->where(function ($sub) use ($pendingPayStatuses) {
                    $sub->whereIn('status_pembayaran', $pendingPayStatuses)
                        ->whereNotNull('bukti_pembayaran');
                });
                if ($hasTxTable) {
                    $q->orWhereHas('pembayaranTransaksis', function ($txq) use ($pendingPayStatuses) {
                        $txq->whereIn('status', $pendingPayStatuses);
                    });
                }
            });
        } else {
            $menungguVerifikasiQuery->whereIn('status', [
                'Menunggu Verifikasi Pembayaran',
                'Menunggu Verifikasi',
                'Belum Diverifikasi',
            ]);
        }
        $menungguVerifikasiCount = $menungguVerifikasiQuery->count();

        // 3. Official Waiting List (strictly BOTH Owner placement AND Admin verified payment)
        $officialWlQuery = $this->officialWaitingListQuery($hasEligibilityCols);
        $waitingListCount = (clone $officialWlQuery)->count();

        $waitingListTerbaru = (clone $officialWlQuery)
            ->orderByRaw('CASE WHEN ranking IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('ranking', 'asc')
            ->orderByDesc('skor_saw')
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        // 4. All 8 Class Categories & Active Groups (strictly max 13 & 2-month closure enforced)
        $kelasAktifList = $this->buildAllEightCategoryClasses($service);
        $kelompokKelasAktifCount = $kelasAktifList->where('status_kelompok', 'Aktif')->count();
        $kelasMendekatiPenuhCount = $kelasAktifList->filter(
            fn ($k) => $k['status_kelompok'] === 'Aktif' && (int) $k['jumlah_siswa'] >= 10
        )->count();
        $kelasBelumJadwalCount = $kelasAktifList->where('status_kelompok', 'Belum memiliki jadwal')->count();

        $activeClassesOnly = $kelasAktifList->filter(fn ($k) => $k['id'] !== null && in_array($k['status_kelompok'], ['Aktif', 'Penuh'], true));
        $totalSiswaDiKelasAktif = (int) $activeClassesOnly->sum('jumlah_siswa');
        $totalKapasitasKelasAktif = (int) $activeClassesOnly->sum(fn ($k) => min((int) ($k['kapasitas'] ?? 13), 13));
        $keterisianKelasPersen = $totalKapasitasKelasAktif > 0
            ? (int) min(100, round(($totalSiswaDiKelasAktif / $totalKapasitasKelasAktif) * 100))
            : 0;

        // 4b. Grafik Perkembangan Pendaftaran (sumber tunggal dari tabel pendaftarans, zona waktu WITA)
        $chartSeries = Pendaftaran::buildRegistrationChartSeries('Asia/Makassar');
        $chart7DaysLabels = $chartSeries['chart7DaysLabels'];
        $chart7DaysValues = $chartSeries['chart7DaysValues'];
        $chartMonthlyLabels = $chartSeries['chartMonthlyLabels'];
        $chartMonthlyValues = $chartSeries['chartMonthlyValues'];
        $calonSiswaHariIniCount = (int) ($chart7DaysValues[count($chart7DaysValues) - 1] ?? 0);

        // 5. Pending Owner placement decisions (single source of truth shared with calonSiswa)
        $menungguProsesPenempatanCount = $this->pendingOwnerPlacementQuery($hasEligibilityCols)->count();

        // 6. Tugas dinamis lain & Notifikasi kelas baru dibuka oleh Owner
        $siapSawCount = (clone $officialWlQuery)->whereNull('ranking')->count();
        $siapPenempatanCount = (clone $officialWlQuery)->whereNotNull('ranking')->count();
        $dpKedaluwarsaCount = Schema::hasColumn('pendaftarans', 'status_alur')
            ? Pendaftaran::where('status_alur', Pendaftaran::STATUS_ALUR_KEDALUWARSA)
                ->where('sumber_dp_pembukaan_kelas', true)
                ->count()
            : 0;
        $notifikasiKelasDibuka = Schema::hasTable('notifikasi_admins')
            ? \App\Models\NotifikasiAdmin::with(['kelas.level', 'kelas.jadwal'])
                ->where('user_id', Auth::id())
                ->orderByDesc('tanggal_kirim')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $pendaftaranTerbaru = Pendaftaran::with(['siswa', 'level', 'jadwal', 'kelas.level', 'kelas.jadwal'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'calonSiswaCount',
            'calonSiswaHariIniCount',
            'menungguVerifikasiCount',
            'waitingListCount',
            'kelompokKelasAktifCount',
            'kelasMendekatiPenuhCount',
            'kelasBelumJadwalCount',
            'totalSiswaDiKelasAktif',
            'totalKapasitasKelasAktif',
            'keterisianKelasPersen',
            'menungguProsesPenempatanCount',
            'siapSawCount',
            'siapPenempatanCount',
            'dpKedaluwarsaCount',
            'notifikasiKelasDibuka',
            'pendaftaranTerbaru',
            'waitingListTerbaru',
            'kelasAktifList',
            'chart7DaysLabels',
            'chart7DaysValues',
            'chartMonthlyLabels',
            'chartMonthlyValues'
        ));
    }

    public function calonSiswa(Request $request, WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $search = trim((string) $request->query('q', $request->query('search', '')));
        $statusFilter = trim((string) $request->query('status', ''));
        $mode = trim((string) $request->query('filter', ''));
        $onlyPendingOwner = $mode === 'menunggu_owner';

        $query = $onlyPendingOwner
            ? $this->pendingOwnerPlacementQuery($hasEligibilityCols)->with('tesPenempatan')->orderByDesc('id')
            : Pendaftaran::with(['siswa', 'level', 'jadwal', 'kelas.level', 'kelas.jadwal', 'tesPenempatan'])->orderByDesc('id');

        if ($search !== '') {
            $query->whereHas('siswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_whatsapp', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== '' && !$onlyPendingOwner) {
            $this->applyCalonSiswaStatusFilter($query, $statusFilter, $hasEligibilityCols);
        }

        $pendaftarans = $query->paginate(15)->withQueryString();
        $pendaftarans->through(fn (Pendaftaran $p) => $this->enrichPendaftaranStatus($p, $hasEligibilityCols));
        $totalPendaftar = Pendaftaran::count();
        $menungguOwnerCount = $this->pendingOwnerPlacementQuery($hasEligibilityCols)->count();

        $menungguPembayaranQuery = Pendaftaran::query();
        $this->applyCalonSiswaStatusFilter($menungguPembayaranQuery, 'Menunggu Pembayaran', $hasEligibilityCols);
        $menungguPembayaranCount = $menungguPembayaranQuery->count();

        $menungguVerifikasiQuery = Pendaftaran::query();
        $this->applyCalonSiswaStatusFilter($menungguVerifikasiQuery, 'Menunggu Verifikasi Pembayaran', $hasEligibilityCols);
        $menungguVerifikasiCount = $menungguVerifikasiQuery->count();

        $perluPerbaikanQuery = Pendaftaran::query();
        $this->applyCalonSiswaStatusFilter($perluPerbaikanQuery, 'Perlu Perbaikan Pembayaran', $hasEligibilityCols);
        $perluPerbaikanCount = $perluPerbaikanQuery->count();

        $waitingListCount = $this->officialWaitingListQuery($hasEligibilityCols)->count();
        $kelompokKelasCount = $this->buildAllEightCategoryClasses($service)->where('status_kelompok', 'Aktif')->count();

        return view('admin.calon-siswa', compact(
            'pendaftarans',
            'totalPendaftar',
            'menungguOwnerCount',
            'menungguPembayaranCount',
            'menungguVerifikasiCount',
            'perluPerbaikanCount',
            'waitingListCount',
            'kelompokKelasCount',
            'search',
            'statusFilter',
            'onlyPendingOwner',
            'hasEligibilityCols'
        ));
    }

    public function waitingList(Request $request, WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');

        $levelFilter = $request->query('level_id');
        $jadwalFilter = $request->query('jadwal_id');
        $jenjangFilter = $request->query('jenjang')
            ? Kelas::normalizeJenjangGroup((string) $request->query('jenjang'))
            : null;
        $search = trim((string) $request->query('q', ''));
        $activeTab = trim((string) $request->query('tab', 'resmi'));
        if (!in_array($activeTab, ['resmi', 'pernah_kursus', 'menunggu_dp', 'daftar_minat'], true)) {
            $activeTab = 'resmi';
        }

        // 1. Waiting List Resmi TERPISAH antara Jalur Siswa Baru & Jalur Siswa Pernah Kursus (keduanya siap SAW)
        $baseBaruQuery = $this->officialWaitingListQuery($hasEligibilityCols, WaitingListService::JALUR_SISWA_BARU, $service);
        $basePernahQuery = $this->officialWaitingListQuery($hasEligibilityCols, WaitingListService::JALUR_PERNAH_KURSUS, $service);

        $statWlSiswaBaru = (clone $baseBaruQuery)->count();
        $statWlPernahKursus = (clone $basePernahQuery)->count();
        $statWlResmi = $statWlSiswaBaru + $statWlPernahKursus;

        $applyOfficialFilters = function ($q) use ($levelFilter, $jadwalFilter, $jenjangFilter, $search) {
            $q->orderByRaw('CASE WHEN ranking IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('ranking', 'asc')
                ->orderByDesc('skor_saw')
                ->orderBy('id', 'asc');

            if ($levelFilter) {
                $q->whereHas('kelas', fn ($kq) => $kq->where('level_id', $levelFilter));
            }
            if ($jadwalFilter) {
                $q->whereHas('kelas', fn ($kq) => $kq->where('jadwal_id', $jadwalFilter));
            }
            if ($jenjangFilter) {
                $rawJenjangs = Kelas::rawValuesForJenjangGroup($jenjangFilter);
                $q->whereHas('pendaftaran', fn ($pq) => $pq->whereIn('jenjang_pendidikan', $rawJenjangs));
            }
            if ($search !== '') {
                $q->whereHas('pendaftaran.siswa', function ($sq) use ($search) {
                    $sq->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_whatsapp', 'like', "%{$search}%");
                });
            }

            return $q;
        };

        $waitingListsBaru = $applyOfficialFilters(clone $baseBaruQuery)->get();
        $waitingListsPernah = $applyOfficialFilters(clone $basePernahQuery)->get();
        $waitingLists = $activeTab === 'pernah_kursus' ? $waitingListsPernah : $waitingListsBaru;

        // 2. Tab 2: Menunggu Pembayaran DP (termasuk peminat kedaluwarsa DP yang bisa dikirim ulang notifikasi)
        $baseMenungguDpQuery = Pendaftaran::with(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal'])
            ->whereNotIn('status', ['Ditempatkan', 'Dibatalkan', 'Dibatalkan oleh Siswa', 'Dibatalkan Siswa', 'Menunggu Pembukaan Kelas'])
            ->where(function ($q) use ($hasEligibilityCols, $hasAlurCol) {
                if ($hasEligibilityCols) {
                    $q->where('penempatan_oleh_owner', true)
                        ->whereNotNull('kelas_id')
                        ->where(function ($sub) {
                            $sub->whereNull('status_pembayaran')
                                ->orWhereNotIn('status_pembayaran', ['Terverifikasi']);
                        });
                } elseif ($hasAlurCol) {
                    $q->whereIn('status_alur', [Pendaftaran::STATUS_ALUR_MENUNGGU_DP, Pendaftaran::STATUS_ALUR_KEDALUWARSA]);
                }
            });

        $statMenungguDp = (clone $baseMenungguDpQuery)->count();

        $menungguDpQuery = (clone $baseMenungguDpQuery)
            ->orderByRaw($hasAlurCol ? "CASE WHEN status_alur = 'Kedaluwarsa' THEN 0 ELSE 1 END ASC" : 'id DESC')
            ->orderByDesc('id');

        if ($levelFilter) {
            $menungguDpQuery->where(function ($q) use ($levelFilter) {
                $q->where('level_id', $levelFilter)
                    ->orWhereHas('kelas', fn ($kq) => $kq->where('level_id', $levelFilter));
            });
        }
        if ($jadwalFilter) {
            $menungguDpQuery->where(function ($q) use ($jadwalFilter) {
                $q->where('jadwal_id', $jadwalFilter)
                    ->orWhereHas('kelas', fn ($kq) => $kq->where('jadwal_id', $jadwalFilter));
            });
        }
        if ($jenjangFilter) {
            $rawJenjangs = Kelas::rawValuesForJenjangGroup($jenjangFilter);
            $menungguDpQuery->whereIn('jenjang_pendidikan', $rawJenjangs);
        }
        if ($search !== '') {
            $menungguDpQuery->whereHas('siswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_whatsapp', 'like', "%{$search}%");
            });
        }

        $menungguDpList = $menungguDpQuery->get();

        // 3. Tab 3: Daftar Minat — Pembukaan Kelas (Opsi B, Tanpa DP, Non-SAW)
        $baseOpeningQuery = WaitingList::with(['pendaftaran.siswa', 'level', 'jadwal'])
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS);
            })
            ->whereIn('status', ['Menunggu Pembukaan Kelas', 'Menunggu Konfirmasi Keikutsertaan', 'Menunggu Pembayaran']);

        $statDaftarMinat = (clone $baseOpeningQuery)->count();

        $openingQuery = (clone $baseOpeningQuery)
            ->orderBy('tgl_masuk', 'asc')
            ->orderBy('id', 'asc');

        if ($levelFilter && Schema::hasColumn('waiting_lists', 'level_id')) {
            $openingQuery->where('level_id', $levelFilter);
        }
        if ($jadwalFilter && Schema::hasColumn('waiting_lists', 'jadwal_id')) {
            $openingQuery->where('jadwal_id', $jadwalFilter);
        }
        if ($jenjangFilter) {
            $rawJenjangs = Kelas::rawValuesForJenjangGroup($jenjangFilter);
            $openingQuery->whereHas('pendaftaran', fn ($pq) => $pq->whereIn('jenjang_pendidikan', $rawJenjangs));
        }
        if ($search !== '') {
            $openingQuery->whereHas('pendaftaran.siswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_whatsapp', 'like', "%{$search}%");
            });
        }

        $openingWaitingLists = $openingQuery->get();

        $peminatKedaluwarsa = $hasAlurCol
            ? Pendaftaran::with(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal'])
                ->where('status_alur', Pendaftaran::STATUS_ALUR_KEDALUWARSA)
                ->where('sumber_dp_pembukaan_kelas', true)
                ->orderByDesc('updated_at')
                ->get()
            : collect();

        // 4. Informasi ringkas kelas-kelas terbuka agar Admin tahu kelas apa yang terbuka & jumlah siswanya
        $openClasses = Kelas::with(['level', 'jadwal'])
            ->whereNotNull('jadwal_id')
            ->get()
            ->filter(fn (Kelas $k) => $service->isClassAcceptingStudents($k))
            ->map(function (Kelas $k) use ($service) {
                $maxKuota = min((int) ($k->kuota ?? 13), 13);
                $aktif = (int) ($k->jumlah_siswa ?? 0);
                $sisa = max(0, $maxKuota - $aktif);
                $namaKelas = $k->level ? trim($k->level->jenis_kelas . ' ' . $k->level->nama_level) : 'Kelas #' . $k->id;
                $jadwalText = $k->jadwal ? $k->jadwal->deskripsi : '-';
                $usiaMinggu = $k->periode_mulai
                    ? max(0, (int) \Carbon\Carbon::parse($k->periode_mulai)->diffInWeeks(now()))
                    : null;

                return [
                    'id' => $k->id,
                    'level_id' => $k->level_id,
                    'jadwal_id' => $k->jadwal_id,
                    'jenjang_pendidikan' => $k->jenjang_pendidikan,
                    'nama' => $namaKelas,
                    'nama_kelompok' => $k->displayGroupName(),
                    'jadwal' => $jadwalText,
                    'aktif' => $aktif,
                    'kuota' => $maxKuota,
                    'sisa' => $sisa,
                    'status_penerimaan' => $service->resolveAdmissionStatus($k),
                    'usia_text' => $usiaMinggu !== null ? ($usiaMinggu . ' minggu') : 'Baru dibuka',
                ];
            })
            ->values();

        $statKelasTerbuka = $openClasses->count();

        $selectedKelasInfo = null;
        if ($levelFilter || $jadwalFilter) {
            $selectedKelasInfo = $openClasses->first(function (array $row) use ($levelFilter, $jadwalFilter) {
                if ($levelFilter && (string) $row['level_id'] !== (string) $levelFilter) {
                    return false;
                }
                if ($jadwalFilter && (string) $row['jadwal_id'] !== (string) $jadwalFilter) {
                    return false;
                }
                return true;
            });
        }

        $levels = Level::orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();
        $jadwals = Jadwal::orderBy('id')->get();

        return view('admin.waiting-list', compact(
            'waitingLists',
            'waitingListsBaru',
            'waitingListsPernah',
            'menungguDpList',
            'openingWaitingLists',
            'peminatKedaluwarsa',
            'openClasses',
            'selectedKelasInfo',
            'statWlResmi',
            'statWlSiswaBaru',
            'statWlPernahKursus',
            'statMenungguDp',
            'statDaftarMinat',
            'statKelasTerbuka',
            'levels',
            'jadwals',
            'levelFilter',
            'jadwalFilter',
            'jenjangFilter',
            'search',
            'activeTab'
        ));
    }

    public function dataKelas(Request $request, WaitingListService $service)
    {
        $jenisFilter = trim((string) $request->query('jenis', ''));
        $levelFilter = trim((string) $request->query('level', ''));
        $jenjangFilter = $request->query('jenjang')
            ? Kelas::normalizeJenjangGroup((string) $request->query('jenjang'))
            : null;

        $allRows = $this->buildAllEightCategoryClasses($service);

        $filteredRows = $allRows->filter(function ($row) use ($jenisFilter, $levelFilter, $jenjangFilter) {
            if ($jenisFilter !== '' && $row['jenis_kelas'] !== $jenisFilter) {
                return false;
            }
            if ($levelFilter !== '' && $row['nama_level'] !== $levelFilter) {
                return false;
            }
            if ($jenjangFilter !== null && ($row['jenjang_pendidikan'] ?? null) !== $jenjangFilter) {
                return false;
            }
            return true;
        })->values();

        $levels = Level::orderByRaw("CASE jenis_kelas WHEN 'Children' THEN 1 WHEN 'Elementary' THEN 2 WHEN 'Intermediate' THEN 3 WHEN 'Conversation' THEN 4 ELSE 5 END ASC")
            ->orderBy('nama_level')
            ->get();
        $jadwals = Jadwal::orderBy('id')->get();

        return view('admin.data-kelas', compact(
            'filteredRows',
            'levels',
            'jadwals',
            'jenisFilter',
            'levelFilter',
            'jenjangFilter'
        ));
    }

    public function storeKelas(Request $request)
    {
        abort(403, 'Pembukaan kelompok kelas baru merupakan kewenangan eksklusif Owner IEC. Admin hanya memantau Data Kelas.');
    }

    public function prosesSaw(Request $request, WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $placedWlIds = \Illuminate\Support\Facades\DB::table('penempatan_kelas')->pluck('waiting_list_id');
        $wlCountsByKelas = $this->officialWaitingListQuery($hasEligibilityCols)
            ->whereNotIn('id', $placedWlIds)
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $kelasOptions = $this->buildAllEightCategoryClasses($service)
            ->filter(function ($opt) {
                return !empty($opt['id'])
                    && empty($opt['is_kelas_historis'])
                    && !empty($opt['jenjang_pendidikan'])
                    && !empty($opt['is_eligible']);
            })
            ->map(function ($opt) use ($wlCountsByKelas) {
                $opt['wl_count'] = (int) ($wlCountsByKelas[$opt['id']] ?? 0);
                return $opt;
            })
            ->values();

        $isDummyMode = $request->query('mode') === 'uji';
        $requestedKey = (string) $request->query('kelompok', '');
        $requestedKelasId = $request->query('kelas_id');

        if ($requestedKey !== '') {
            $selectedOption = $kelasOptions->firstWhere('option_key', $requestedKey);
        } elseif ($requestedKelasId) {
            $selectedOption = $kelasOptions->firstWhere('id', (int) $requestedKelasId);
        } else {
            // Prioritaskan kelompok kelas aktif yang memiliki kandidat resmi waiting list
            $selectedOption = $kelasOptions->first(fn ($opt) => $opt['wl_count'] > 0)
                ?: $kelasOptions->first();
        }

        $selectedKelas = ($selectedOption && $selectedOption['id'])
            ? Kelas::with(['level', 'jadwal'])->find($selectedOption['id'])
            : null;

        $kriteria = KriteriaSaw::orderBy('kode')->get()->map(function ($kr) {
            if ($kr->kode === 'C3') {
                $kr->nama_kriteria = 'Ketersediaan Guru';
            }
            return $kr;
        });
        $kriteriaByKode = $kriteria->keyBy('kode');
        $totalBobot = round((float) $kriteria->sum('bobot'), 2);
        $kriteriaValid = $kriteriaByKode->has('C1')
            && $kriteriaByKode->has('C2')
            && $kriteriaByKode->has('C3')
            && $totalBobot === 1.00
            && round((float) $kriteriaByKode['C1']->bobot, 2) === 0.40
            && round((float) $kriteriaByKode['C2']->bobot, 2) === 0.35
            && round((float) $kriteriaByKode['C3']->bobot, 2) === 0.25;

        $sawComparison = $selectedKelas
            ? $service->getSawComparisonForKelas($selectedKelas->id)
            : [
                'weights' => ['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25],
                'extrema' => [
                    'C1' => ['max' => 0.0, 'min' => 0.0],
                    'C2' => ['max' => 0.0, 'min' => 0.0],
                    'C3' => ['max' => 0.0, 'min' => 0.0],
                ],
                'tracks' => [
                    WaitingListService::JALUR_SISWA_BARU => [],
                    WaitingListService::JALUR_PERNAH_KURSUS => [],
                ],
                'top_siswa_baru' => null,
                'top_pernah_kursus' => null,
                'recommended_winner' => null,
            ];

        $sawItemByWlId = [];
        foreach ([WaitingListService::JALUR_SISWA_BARU, WaitingListService::JALUR_PERNAH_KURSUS] as $tk) {
            foreach ($sawComparison['tracks'][$tk] as $row) {
                $sawItemByWlId[$row['wl_id']] = $row;
            }
        }

        $enrichSawCandidate = function (WaitingList $wl) use ($kriteriaByKode, $selectedKelas, $service, $sawItemByWlId) {
            $vals = \Illuminate\Support\Facades\DB::table('nilai_saws')
                ->where('waiting_list_id', $wl->id)
                ->pluck('nilai', 'kriteria_saw_id');

            $fresh = $service->resolveCriteriaForCandidate($wl, $selectedKelas);
            $sawRow = $sawItemByWlId[$wl->id] ?? null;

            $wl->raw_c1 = $sawRow ? (float) $sawRow['c1'] : (float) ($fresh['C1'] ?? 1.0);
            $wl->raw_c2 = $sawRow ? (float) $sawRow['c2'] : (float) ($fresh['C2'] ?? 1.0);
            $wl->raw_c3 = $sawRow ? (float) $sawRow['c3'] : (float) ($fresh['C3'] ?? 1.0);
            $wl->vi_precise = $sawRow ? (float) $sawRow['vi'] : null;
            $wl->jalur_antrean = $service->resolveStudentTrack($wl->pendaftaran);
            $wl->jalur_label = $service->getTrackLabel($wl->jalur_antrean);

            $wl->nilai_c1 = $kriteriaByKode->has('C1') && $vals->has($kriteriaByKode['C1']->id)
                ? number_format((float) $vals[$kriteriaByKode['C1']->id], 2, ',', '.')
                : '—';
            $wl->nilai_c2 = $kriteriaByKode->has('C2') && $vals->has($kriteriaByKode['C2']->id)
                ? number_format((float) $vals[$kriteriaByKode['C2']->id], 2, ',', '.')
                : '—';
            $wl->nilai_c3 = $kriteriaByKode->has('C3') && $vals->has($kriteriaByKode['C3']->id)
                ? number_format((float) $vals[$kriteriaByKode['C3']->id], 2, ',', '.')
                : '—';

            return $wl;
        };

        $candidatesBaru = $selectedKelas
            ? $this->officialWaitingListQuery($hasEligibilityCols, WaitingListService::JALUR_SISWA_BARU, $service)
                ->where('kelas_id', $selectedKelas->id)
                ->whereNotIn('id', $placedWlIds)
                ->orderByRaw('CASE WHEN ranking IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('ranking', 'asc')
                ->orderByDesc('skor_saw')
                ->orderBy('id', 'asc')
                ->get()
                ->map($enrichSawCandidate)
            : collect();

        $candidatesPernah = $selectedKelas
            ? $this->officialWaitingListQuery($hasEligibilityCols, WaitingListService::JALUR_PERNAH_KURSUS, $service)
                ->where('kelas_id', $selectedKelas->id)
                ->whereNotIn('id', $placedWlIds)
                ->orderByRaw('CASE WHEN ranking IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('ranking', 'asc')
                ->orderByDesc('skor_saw')
                ->orderBy('id', 'asc')
                ->get()
                ->map($enrichSawCandidate)
            : collect();

        $candidates = $candidatesBaru->concat($candidatesPernah)->values();

        $weights = [
            'C1' => $kriteriaByKode->has('C1') ? (float) $kriteriaByKode['C1']->bobot : 0.40,
            'C2' => $kriteriaByKode->has('C2') ? (float) $kriteriaByKode['C2']->bobot : 0.35,
            'C3' => $kriteriaByKode->has('C3') ? (float) $kriteriaByKode['C3']->bobot : 0.25,
        ];

        $liveBreakdownRows = $candidates->map(function ($c) use ($selectedOption) {
            return [
                'nama' => $c->pendaftaran && $c->pendaftaran->siswa ? $c->pendaftaran->siswa->nama : '-',
                'jalur' => $c->jalur_label,
                'kelompok' => $selectedOption ? $selectedOption['nama'] : '-',
                'jadwal' => $selectedOption ? $selectedOption['jadwal'] : '-',
                'status' => $c->status,
                'c1' => $c->raw_c1,
                'c2' => $c->raw_c2,
                'c3' => $c->raw_c3,
            ];
        })->all();

        $sawBreakdown = $isDummyMode
            ? $service->getSawSimulationDummyBreakdown()
            : $service->buildSawBreakdown($liveBreakdownRows, $weights);

        $slotTersedia = $selectedOption ? $selectedOption['sisa_slot'] : 0;
        $terkunciDuaBulan = $selectedOption ? $selectedOption['terkunci_dua_bulan'] : false;
        $kelasEligible = $selectedOption ? $selectedOption['is_eligible'] : false;

        $canRunSaw = !$isDummyMode && $selectedKelas !== null && $kelasEligible && $kriteriaValid && $candidates->isNotEmpty();
        $hasSavedSawResults = !$isDummyMode && $candidates->isNotEmpty()
            && $candidates->every(fn ($c) => $c->ranking !== null && $c->skor_saw !== null);
        $canProceedPlacement = !$isDummyMode && $selectedKelas !== null && $kelasEligible && $hasSavedSawResults;

        return view('admin.proses-saw', compact(
            'kelasOptions',
            'selectedOption',
            'selectedKelas',
            'kriteria',
            'totalBobot',
            'kriteriaValid',
            'candidates',
            'candidatesBaru',
            'candidatesPernah',
            'sawComparison',
            'slotTersedia',
            'terkunciDuaBulan',
            'kelasEligible',
            'canRunSaw',
            'hasSavedSawResults',
            'canProceedPlacement',
            'isDummyMode',
            'sawBreakdown'
        ));
    }

    public function hitungSaw(Request $request, WaitingListService $service)
    {
        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
        ]);

        $kelasId = (int) $request->input('kelas_id');

        try {
            $results = $service->computeSawForKelas($kelasId);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.proses-saw', ['kelas_id' => $kelasId])
                ->withErrors(['saw' => $e->getMessage()]);
        }

        return redirect()->route('admin.proses-saw', ['kelas_id' => $kelasId])
            ->with('success', 'Perhitungan SAW berhasil diperbarui untuk ' . count($results) . ' siswa resmi pada waiting list.');
    }

    public function penempatanSiswa(Request $request, WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $kelasOptions = $this->buildAllEightCategoryClasses($service)
            ->filter(function ($opt) {
                return !empty($opt['id'])
                    && empty($opt['is_kelas_historis'])
                    && !empty($opt['jenjang_pendidikan'])
                    && !empty($opt['is_eligible']);
            })
            ->values();

        $requestedKey = (string) $request->query('kelompok', '');
        $requestedKelasId = $request->query('kelas_id');

        if ($requestedKey !== '') {
            $selectedOption = $kelasOptions->firstWhere('option_key', $requestedKey);
        } elseif ($requestedKelasId) {
            $selectedOption = $kelasOptions->firstWhere('id', (int) $requestedKelasId);
        } else {
            $selectedOption = $kelasOptions->first();
        }

        $selectedKelas = ($selectedOption && $selectedOption['id'])
            ? Kelas::with(['level', 'jadwal'])->find($selectedOption['id'])
            : null;

        $placedWlIds = \Illuminate\Support\Facades\DB::table('penempatan_kelas')->pluck('waiting_list_id');
        $sawComparison = $selectedKelas
            ? $service->getSawComparisonForKelas($selectedKelas->id)
            : [
                'weights' => ['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25],
                'extrema' => [
                    'C1' => ['max' => 0.0, 'min' => 0.0],
                    'C2' => ['max' => 0.0, 'min' => 0.0],
                    'C3' => ['max' => 0.0, 'min' => 0.0],
                ],
                'tracks' => [
                    WaitingListService::JALUR_SISWA_BARU => [],
                    WaitingListService::JALUR_PERNAH_KURSUS => [],
                ],
                'top_siswa_baru' => null,
                'top_pernah_kursus' => null,
                'recommended_winner' => null,
            ];

        $viByWlId = [];
        foreach ([WaitingListService::JALUR_SISWA_BARU, WaitingListService::JALUR_PERNAH_KURSUS] as $tk) {
            foreach ($sawComparison['tracks'][$tk] as $row) {
                $viByWlId[$row['wl_id']] = (float) $row['vi'];
            }
        }

        $candidatesBaru = $selectedKelas
            ? $this->officialWaitingListQuery($hasEligibilityCols, WaitingListService::JALUR_SISWA_BARU, $service)
                ->where('kelas_id', $selectedKelas->id)
                ->whereNotIn('id', $placedWlIds)
                ->orderByRaw('CASE WHEN ranking IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('ranking', 'asc')
                ->orderByDesc('skor_saw')
                ->orderBy('id', 'asc')
                ->get()
                ->each(function (WaitingList $wl) use ($viByWlId) {
                    $wl->vi_precise = $viByWlId[$wl->id] ?? null;
                })
            : collect();

        $candidatesPernah = $selectedKelas
            ? $this->officialWaitingListQuery($hasEligibilityCols, WaitingListService::JALUR_PERNAH_KURSUS, $service)
                ->where('kelas_id', $selectedKelas->id)
                ->whereNotIn('id', $placedWlIds)
                ->orderByRaw('CASE WHEN ranking IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('ranking', 'asc')
                ->orderByDesc('skor_saw')
                ->orderBy('id', 'asc')
                ->get()
                ->each(function (WaitingList $wl) use ($viByWlId) {
                    $wl->vi_precise = $viByWlId[$wl->id] ?? null;
                })
            : collect();

        $candidates = $candidatesBaru->concat($candidatesPernah)->values();

        $kapasitas = $selectedOption ? $selectedOption['kapasitas'] : 13;
        $terisi = $selectedOption ? $selectedOption['jumlah_siswa'] : 0;
        $terkunciDuaBulan = $selectedOption ? $selectedOption['terkunci_dua_bulan'] : false;
        $slotTersedia = $selectedOption ? $selectedOption['sisa_slot'] : 0;

        $fairPriority = $selectedKelas ? $service->resolveNextPriorityCandidateForKelas($selectedKelas->id) : null;
        $topCandidateId = $fairPriority ? (int) $fairPriority['wl_id'] : null;

        return view('admin.penempatan-siswa', compact(
            'kelasOptions',
            'selectedOption',
            'selectedKelas',
            'candidates',
            'candidatesBaru',
            'candidatesPernah',
            'sawComparison',
            'fairPriority',
            'kapasitas',
            'terisi',
            'slotTersedia',
            'terkunciDuaBulan',
            'topCandidateId'
        ));
    }

    public function prosesPenempatan(WaitingList $waitingList, WaitingListService $service)
    {
        try {
            $service->placeStudentFromWaitingList($waitingList);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.penempatan-siswa', ['kelas_id' => $waitingList->kelas_id])
                ->withErrors(['penempatan' => $e->getMessage()]);
        }

        return redirect()->route('admin.penempatan-siswa', ['kelas_id' => $waitingList->kelas_id])
            ->with('success', 'Siswa berhasil ditempatkan sesuai urutan peringkat SAW.');
    }

    public function verifikasiPembayaran(Request $request, WaitingListService $service)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'status_pembayaran');
        $hasDetailCols = Schema::hasColumn('pendaftarans', 'metode_pembayaran')
            && Schema::hasColumn('pendaftarans', 'nominal_dp');

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $jenisFilter = trim((string) $request->query('jenis', ''));
        $metodeFilter = trim((string) $request->query('metode', ''));
        $jalurFilter = trim((string) $request->query('jalur', ''));

        $allMapped = Pendaftaran::with(['siswa', 'level', 'jadwal', 'kelas.level', 'kelas.jadwal', 'verifier'])
            ->whereNotIn('status', [
                'Menunggu Pembukaan Kelas',
                'Menunggu Penawaran Jadwal',
                'Menunggu Konfirmasi Siswa',
                'Menunggu Keputusan Siswa',
                'Menunggu Konfirmasi Keikutsertaan',
                'Dibatalkan oleh Siswa',
                'Dibatalkan',
            ])
            ->whereDoesntHave('waitingList', function ($q) {
                if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                    $q->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS)
                        ->whereIn('status', [
                            'Menunggu Pembukaan Kelas',
                            'Menunggu Keputusan Siswa',
                            'Menunggu Konfirmasi Keikutsertaan',
                            'Dibatalkan',
                        ]);
                }
            })
            ->when($hasEligibilityCols, function ($q) {
                $q->orderByRaw("CASE WHEN status_pembayaran IN ('Menunggu Pemeriksaan Admin', 'Menunggu Verifikasi', 'Menunggu Konfirmasi Owner') THEN 0 WHEN status_pembayaran = 'Perlu Perbaikan' THEN 1 WHEN status_pembayaran = 'Menunggu Bukti Pembayaran' THEN 2 WHEN status_pembayaran = 'Belum Bayar' THEN 3 ELSE 4 END ASC");
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (Pendaftaran $p) use ($service, $hasDetailCols, $hasEligibilityCols) {
                $lvl = ($p->kelas && $p->kelas->level) ? $p->kelas->level : $p->level;
                $jenis = $lvl ? $lvl->jenis_kelas : null;
                $nominal = ($hasDetailCols && $p->nominal_dp)
                    ? (int) $p->nominal_dp
                    : $service->resolveNominalDp($jenis);

                $p->resolved_nominal_dp = $nominal;
                $summary = $service->getPaymentSummary($p);
                $p->payment_summary = $summary;
                $p->resolved_total_biaya = $summary['total_biaya'];
                $p->resolved_total_terverifikasi = $summary['total_terverifikasi'];
                $p->resolved_sisa_tagihan = $summary['sisa_tagihan'];
                $p->resolved_status_tagihan = $summary['status_tagihan'];
                $p->pending_tx = $summary['pending_tx'];
                $p->latest_tx = $summary['latest_tx'];
                $activeRawJenis = $summary['pending_tx']
                    ? $summary['pending_tx']->jenis_pembayaran
                    : ($summary['latest_tx'] ? $summary['latest_tx']->jenis_pembayaran : PembayaranTransaksi::JENIS_PENDAFTARAN);
                $p->resolved_jenis_pembayaran = PembayaranTransaksi::displayJenisLabel($activeRawJenis);
                $p->resolved_total_biaya = PembayaranTransaksi::isMonthlyType($activeRawJenis)
                    ? (int) ($summary['biaya_kursus_bulanan'] ?? 0)
                    : (int) ($summary['biaya_pendaftaran'] ?? $summary['total_biaya']);
                $p->resolved_nominal_transaksi = $summary['pending_tx']
                    ? (int) $summary['pending_tx']->nominal
                    : ($summary['latest_tx'] ? (int) $summary['latest_tx']->nominal : (int) ($nominal ?? 0));
                $p->has_proof_file = !empty($p->bukti_pembayaran)
                    && Storage::disk('local')->exists($p->bukti_pembayaran);

                $metode = $p->pending_tx
                    ? $p->pending_tx->metode_pembayaran
                    : ($p->latest_tx
                        ? $p->latest_tx->metode_pembayaran
                        : (($hasDetailCols && !empty($p->metode_pembayaran)) ? $p->metode_pembayaran : null));

                $pendingStatus = $p->pending_tx ? (string) $p->pending_tx->status : '';
                $latestStatus = $p->latest_tx ? (string) $p->latest_tx->status : '';
                $rawPay = $hasEligibilityCols ? trim((string) ($p->status_pembayaran ?? '')) : '';
                $rawPayLower = mb_strtolower($rawPay);

                if (
                    in_array($pendingStatus, [PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN, 'Menunggu Verifikasi'], true)
                    || (in_array($rawPayLower, ['menunggu pemeriksaan admin', 'menunggu verifikasi'], true) && !empty($p->bukti_pembayaran) && $pendingStatus !== PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER)
                ) {
                    $resolvedStatus = 'Menunggu Pemeriksaan Admin';
                    $canAdminVerify = true;
                } elseif (
                    $pendingStatus === PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER
                    || $latestStatus === PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER
                    || $rawPayLower === 'menunggu konfirmasi owner'
                ) {
                    // Transaksi lama berstatus Menunggu Konfirmasi Owner tetap dapat diperiksa ulang dan diverifikasi final oleh Admin
                    $resolvedStatus = 'Menunggu Konfirmasi Owner';
                    $canAdminVerify = !empty($p->bukti_pembayaran) || ($p->pending_tx && !empty($p->pending_tx->bukti_pembayaran));
                } elseif (
                    $latestStatus === PembayaranTransaksi::STATUS_PERLU_PERBAIKAN
                    || $rawPayLower === 'perlu perbaikan'
                ) {
                    $resolvedStatus = 'Perlu Perbaikan';
                    $canAdminVerify = false;
                } elseif (
                    $summary['is_lunas']
                    || $summary['has_verified_dp']
                    || $rawPayLower === 'terverifikasi'
                ) {
                    $resolvedStatus = 'Terverifikasi';
                    $canAdminVerify = false;
                } else {
                    $resolvedStatus = 'Menunggu Pembayaran';
                    $canAdminVerify = false;
                }

                $p->resolved_metode = $metode ?: 'Belum Dipilih';
                $p->resolved_status_pembayaran = $resolvedStatus;
                $p->can_admin_verify = $canAdminVerify;
                $p->jalur_key = $service->resolveStudentTrack($p);
                $p->jalur_label = $service->getTrackLabel($p->jalur_key);

                $statusAlur = Schema::hasColumn('pendaftarans', 'status_alur') ? (string) ($p->status_alur ?? '') : '';
                $blockedForCash = in_array($statusAlur, [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
                    Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
                    Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                    'menunggu_konfirmasi_pembukaan',
                    'tidak_berminat_pembukaan',
                ], true);
                $p->can_record_cash = $service->hasOwnerPlacement($p)
                    && !$blockedForCash
                    && !$summary['is_lunas']
                    && (int) $summary['sisa_tagihan'] > 0
                    && !$summary['has_pending_tx'];
                $p->cash_has_verified_dp = (bool) $summary['has_verified_dp'];
                $p->cash_default_jenis = $summary['has_verified_dp'] ? 'Pelunasan' : 'DP';
                $p->cash_nominal_dp = (int) $summary['nominal_dp'];
                $p->cash_nominal_lunas = (int) $summary['total_biaya'];
                $p->cash_nominal_pelunasan = (int) $summary['sisa_tagihan'];

                return $p;
            });

        // 4 Statistik Aktual dari Database (sebelum filter)
        $statMenungguAdmin = $allMapped->where('resolved_status_pembayaran', 'Menunggu Pemeriksaan Admin')->count();
        $statMenungguOwner = $allMapped->where('resolved_status_pembayaran', 'Menunggu Konfirmasi Owner')->count();
        $statPerluPerbaikan = $allMapped->where('resolved_status_pembayaran', 'Perlu Perbaikan')->count();
        $statTerverifikasi = $allMapped->where('resolved_status_pembayaran', 'Terverifikasi')->count();
        $statJalurBaru = $allMapped->where('jalur_key', WaitingListService::JALUR_SISWA_BARU)->count();
        $statJalurPernah = $allMapped->where('jalur_key', WaitingListService::JALUR_PERNAH_KURSUS)->count();

        // Terapkan filter (search nama/WA, jalur, status, jenis DP/Lunas/Pelunasan, metode QRIS/Tunai)
        $filtered = $allMapped->filter(function (Pendaftaran $p) use ($search, $statusFilter, $jenisFilter, $metodeFilter, $jalurFilter) {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $nama = mb_strtolower((string) ($p->siswa?->nama ?? ''));
                $wa = mb_strtolower((string) ($p->siswa?->no_whatsapp ?? ''));
                if (!str_contains($nama, $needle) && !str_contains($wa, $needle)) {
                    return false;
                }
            }
            if ($jalurFilter !== '' && $p->jalur_key !== $jalurFilter) {
                return false;
            }
            if ($statusFilter !== '' && $p->resolved_status_pembayaran !== $statusFilter) {
                return false;
            }
            if ($jenisFilter !== '' && mb_strtolower((string) $p->resolved_jenis_pembayaran) !== mb_strtolower($jenisFilter)) {
                return false;
            }
            if ($metodeFilter !== '' && mb_strtolower((string) $p->resolved_metode) !== mb_strtolower($metodeFilter)) {
                return false;
            }
            return true;
        })->values();

        $perPage = 10;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $pendaftarans = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('admin.verifikasi-pembayaran', compact(
            'pendaftarans',
            'hasEligibilityCols',
            'hasDetailCols',
            'statMenungguAdmin',
            'statMenungguOwner',
            'statPerluPerbaikan',
            'statTerverifikasi',
            'statJalurBaru',
            'statJalurPernah',
            'search',
            'statusFilter',
            'jenisFilter',
            'metodeFilter',
            'jalurFilter'
        ));
    }

    public function lihatBuktiPembayaran(Pendaftaran $pendaftaran)
    {
        if (!$pendaftaran->bukti_pembayaran || !Storage::disk('local')->exists($pendaftaran->bukti_pembayaran)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return response()->file(storage_path('app/' . ltrim($pendaftaran->bukti_pembayaran, '/')));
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
        $keputusan = (string) $request->input('keputusan', '');
        $isPerbaikan = $keputusan === 'perbaikan';

        $request->validate([
            'keputusan' => ['required', 'in:valid,perbaikan'],
            'catatan_pembayaran' => $isPerbaikan
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
            'referensi_transaksi' => ['nullable', 'string', 'max:100'],
            'tanggal_bayar' => ['nullable', 'date'],
        ], [
            'keputusan.required' => 'Silakan pilih keputusan verifikasi pembayaran.',
            'keputusan.in' => 'Keputusan Admin harus berupa Verifikasi Final (valid) atau Minta Perbaikan (perbaikan).',
            'catatan_pembayaran.required' => 'Alasan perbaikan wajib diisi apabila meminta perbaikan bukti pembayaran.',
            'catatan_pembayaran.min' => 'Alasan perbaikan minimal berisi 5 karakter.',
        ]);

        $transaksiId = $request->filled('transaksi_id') ? (int) $request->input('transaksi_id') : null;
        $targetTx = ($transaksiId && Schema::hasTable('pembayaran_transaksis'))
            ? PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->where('id', $transaksiId)->first()
            : null;
        $proofPath = $targetTx ? $targetTx->bukti_pembayaran : $pendaftaran->bukti_pembayaran;
        $isCashTx = $targetTx && mb_strtolower((string) $targetTx->metode_pembayaran) === 'tunai';

        if (!$isCashTx && empty($proofPath)) {
            return redirect()->route('admin.verifikasi-pembayaran')
                ->withErrors(['verifikasi' => 'Verifikasi tidak dapat dilakukan karena bukti pembayaran belum diunggah.']);
        }

        try {
            $service->verifyPaymentByAdmin(
                $pendaftaran,
                !$isPerbaikan,
                $request->input('catatan_pembayaran'),
                (int) Auth::id(),
                $transaksiId,
                $request->input('referensi_transaksi'),
                $request->input('tanggal_bayar')
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.verifikasi-pembayaran')
                ->withErrors(['verifikasi' => $e->getMessage()]);
        }

        $msg = !$isPerbaikan
            ? 'Pembayaran berhasil diverifikasi secara final oleh Admin. Identitas lengkap transaksi dan verifikator otomatis tercatat di laporan Owner.'
            : 'Permintaan perbaikan bukti pembayaran berhasil disimpan dan dikirim ke siswa (Perlu Perbaikan).';

        return redirect()->route('admin.verifikasi-pembayaran')->with('success', $msg);
    }

    public function catatPembayaranTunai(Request $request, Pendaftaran $pendaftaran, WaitingListService $service)
    {
        $validated = $request->validate([
            'jenis_pembayaran' => ['required', 'in:DP,Lunas,Pelunasan'],
            'penerima_tunai' => ['nullable', 'string', 'max:150'],
            'nomor_kuitansi' => ['nullable', 'string', 'max:60'],
            'tanggal_bayar' => ['nullable', 'date'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
            'bukti_kuitansi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'konfirmasi_tunai_diterima' => ['accepted'],
        ], [
            'jenis_pembayaran.required' => 'Pilih jenis pembayaran tunai (DP, Lunas, atau Pelunasan).',
            'jenis_pembayaran.in' => 'Jenis pembayaran tunai tidak valid.',
            'bukti_kuitansi.mimes' => 'Format bukti kuitansi harus JPG, PNG, WEBP, atau PDF.',
            'bukti_kuitansi.max' => 'Ukuran file bukti kuitansi maksimal 4 MB.',
            'konfirmasi_tunai_diterima.accepted' => 'Centang konfirmasi bahwa uang tunai telah benar-benar diterima di IEC.',
        ]);

        try {
            $tx = $service->recordAndVerifyCashPaymentByAdmin(
                $pendaftaran,
                $validated['jenis_pembayaran'],
                (int) Auth::id(),
                $validated['penerima_tunai'] ?? null,
                $validated['nomor_kuitansi'] ?? null,
                $validated['tanggal_bayar'] ?? null,
                $validated['catatan_pembayaran'] ?? null
            );

            if ($request->hasFile('bukti_kuitansi')) {
                $storedPath = $request->file('bukti_kuitansi')->store('bukti-pembayaran', 'local');
                $tx->update(['bukti_pembayaran' => $storedPath]);
                if (empty($pendaftaran->bukti_pembayaran)) {
                    $pendaftaran->update(['bukti_pembayaran' => $storedPath]);
                }
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.verifikasi-pembayaran')
                ->withErrors(['verifikasi' => $e->getMessage()]);
        }

        $kwt = $tx->nomor_kuitansi ?: $tx->formattedCode();

        return redirect()->route('admin.verifikasi-pembayaran')->with(
            'success',
            'Pembayaran tunai (' . $tx->jenis_pembayaran . ' Rp ' . number_format((int) $tx->nominal, 0, ',', '.') . ' • Kuitansi ' . $kwt . ') berhasil dicatat, diverifikasi final, dan otomatis masuk ke Laporan Keuangan Owner.'
        );
    }

    public function riwayatWhatsapp(Request $request, WhatsAppService $whatsAppService)
    {
        $search = trim((string) $request->query('q', ''));
        $jenisFilter = trim((string) $request->query('jenis', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $tanggalFilter = trim((string) $request->query('tanggal', ''));

        $integrationConfigured = $whatsAppService->isConfigured();
        $integrationStatus = $whatsAppService->integrationStatusLabel();

        if (!Schema::hasTable('whatsapp_notifications')) {
            $notifications = collect();
            return view('admin.riwayat-whatsapp', compact(
                'notifications',
                'integrationConfigured',
                'integrationStatus',
                'search',
                'jenisFilter',
                'statusFilter',
                'tanggalFilter'
            ));
        }

        $query = WhatsappNotification::with('siswa')
            ->whereIn('jenis_notifikasi', WhatsappNotification::ALLOWED_TYPES)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tujuan', 'like', "%{$search}%")
                    ->orWhereHas('siswa', fn ($sq) => $sq->where('nama', 'like', "%{$search}%"));
            });
        }

        if ($jenisFilter !== '' && in_array($jenisFilter, WhatsappNotification::ALLOWED_TYPES, true)) {
            $query->where('jenis_notifikasi', $jenisFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status_pengiriman', $statusFilter);
        }

        if ($tanggalFilter !== '') {
            $query->whereDate('created_at', $tanggalFilter);
        }

        $notifications = $query->get();

        return view('admin.riwayat-whatsapp', compact(
            'notifications',
            'integrationConfigured',
            'integrationStatus',
            'search',
            'jenisFilter',
            'statusFilter',
            'tanggalFilter'
        ));
    }

    public function retryWhatsapp(WhatsappNotification $notification, WhatsAppService $whatsAppService)
    {
        try {
            $whatsAppService->retryFailedNotification($notification);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.riwayat-whatsapp')->withErrors(['whatsapp' => $e->getMessage()]);
        }

        return redirect()->route('admin.riwayat-whatsapp')
            ->with('success', 'Pengiriman ulang notifikasi WhatsApp telah diproses.');
    }

    public function pengaturanQris()
    {
        return redirect()->route('admin.dashboard')
            ->withErrors(['akses' => 'Akses ke Pengaturan QRIS tidak tersedia untuk akun Admin.']);
    }

    public function uploadQris(Request $request)
    {
        abort(403, 'Pengelolaan rekening resmi dan QRIS merupakan kewenangan eksklusif Owner IEC.');
    }

    public function toggleQris(Request $request)
    {
        abort(403, 'Pengelolaan rekening resmi dan QRIS merupakan kewenangan eksklusif Owner IEC.');
    }

    public function tampilkanGambarQris()
    {
        $setting = QrisSetting::current();
        if (!$setting || !$setting->hasImageFile()) {
            abort(404, 'Gambar QRIS tidak ditemukan.');
        }

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$setting->is_active && (!$user || !$user->hasAnyRole(['Owner', 'Admin']))) {
            abort(404, 'QRIS sedang tidak aktif.');
        }

        return Storage::disk('public')->response($setting->image_path);
    }

    public function kirimUlangNotifikasiDp(Pendaftaran $pendaftaran, \App\Services\AturanPembukaanService $aturanService)
    {
        try {
            $aturanService->resendExpiredDpNotificationByAdmin($pendaftaran);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['waiting_list' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'Notifikasi pembayaran DP berhasil dikirim ulang. Status siswa kembali ke Menunggu DP dengan batas waktu baru.');
    }
}
