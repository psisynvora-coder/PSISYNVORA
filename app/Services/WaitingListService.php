<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Notifikasi;
use App\Models\PembayaranStatusHistory;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class WaitingListService
{
    public const JALUR_SISWA_BARU = 'siswa_baru';
    public const JALUR_PERNAH_KURSUS = 'pernah_kursus';

    /**
     * Resolves the official IEC Waiting List track strictly from riwayat_kursus:
     * - 'pernah_kursus': students with prior English course history (placement test + Owner level decision)
     * - 'siswa_baru': beginners who have never taken an English course before
     */
    public function resolveStudentTrack(?Pendaftaran $pendaftaran): string
    {
        if (!$pendaftaran) {
            return self::JALUR_SISWA_BARU;
        }

        $raw = mb_strtolower(trim((string) $pendaftaran->riwayat_kursus));

        return (str_contains($raw, 'pernah') && !str_contains($raw, 'belum'))
            ? self::JALUR_PERNAH_KURSUS
            : self::JALUR_SISWA_BARU;
    }

    public function getTrackLabel(string $jalur): string
    {
        return $jalur === self::JALUR_PERNAH_KURSUS
            ? 'Siswa Pernah Kursus'
            : 'Siswa Baru';
    }

    /**
     * Applies a deterministic SQL filter on a Pendaftaran query for a specific student track.
     */
    public function applyTrackFilterToPendaftaranQuery($query, string $jalur): void
    {
        if ($jalur === self::JALUR_PERNAH_KURSUS) {
            $query->whereRaw("LOWER(COALESCE(riwayat_kursus, '')) LIKE '%pernah%'")
                ->whereRaw("LOWER(COALESCE(riwayat_kursus, '')) NOT LIKE '%belum%'");

            return;
        }

        $query->where(function ($sub) {
            $sub->whereNull('riwayat_kursus')
                ->orWhereRaw("LOWER(riwayat_kursus) LIKE '%belum%'")
                ->orWhereRaw("LOWER(riwayat_kursus) NOT LIKE '%pernah%'");
        });
    }

    /**
     * Single standard criteria evaluator used across BOTH tracks (Siswa Baru & Pernah Kursus)
     * and BOTH backend SAW computation and Admin SAW preview so scales never diverge.
     *
     * @return array{C1: ?float, C2: ?float, C3: ?float}
     */
    public function resolveCriteriaForCandidate(WaitingList $wl, Kelas $kelas): array
    {
        // C1: Lama Menunggu — dihitung segar dari TANGGAL PENDAFTARAN (tgl_daftar), bukan tanggal bayar DP
        $tglDaftar = $wl->pendaftaran?->tgl_daftar;
        $c1 = $tglDaftar
            ? (float) max(1, Carbon::parse($tglDaftar)->startOfDay()->diffInDays(now()->startOfDay()) + 1)
            : ($wl->lama_menunggu > 0
                ? (float) $wl->lama_menunggu
                : ($wl->tgl_masuk ? (float) max(1, Carbon::parse($wl->tgl_masuk)->diffInDays(now()) + 1) : null));

        // C2: Kecocokan Jadwal (skala seragam 1 / 3 / 5)
        $c2 = $this->resolveScheduleMatchScore($wl, $kelas);

        // C3: Ketersediaan Guru (skala seragam 1 / 2 / 3)
        $c3 = $this->resolveTeacherAvailabilityScore($wl, $kelas);

        return [
            'C1' => $c1,
            'C2' => $c2,
            'C3' => $c3,
        ];
    }

    /**
     * Resolve official IEC DP tariff from server config based on jenis_kelas.
     * Students cannot override or manipulate this value.
     */
    public function resolveNominalDp(?string $jenisKelas): ?int
    {
        if (!$jenisKelas) {
            return null;
        }

        $programs = config('iec_payment.programs', []);
        if (isset($programs[$jenisKelas]['dp'])) {
            return (int) $programs[$jenisKelas]['dp'];
        }

        $tariffs = config('iec_payment.dp_tariffs', []);

        return isset($tariffs[$jenisKelas]) ? (int) $tariffs[$jenisKelas] : null;
    }

    /**
     * Evaluates C3 (Ketersediaan Guru) from class schedule & teacher availability data
     * rather than student willingness.
     */
    public function resolveTeacherAvailabilityScore(WaitingList $wl, Kelas $kelas): float
    {
        if (!$kelas->jadwal_id || !$kelas->jadwal) {
            return 1.0;
        }

        $sisaSlot = max(0, min((int) ($kelas->kuota ?? 13), 13) - (int) ($kelas->jumlah_siswa ?? 0));
        if ($sisaSlot <= 0 || !$this->isClassAcceptingStudents($kelas)) {
            return 1.0;
        }

        $studentJadwal = $wl->pendaftaran ? $this->resolveOriginalPreferredJadwal($wl->pendaftaran) : null;
        if ($studentJadwal && (int) $studentJadwal->id === (int) $kelas->jadwal_id) {
            return 3.0; // Guru tersedia penuh pada jadwal yang cocok dengan kelas aktif
        }

        return 2.0; // Guru tersedia pada kelas aktif dengan penyesuaian jadwal
    }

    /**
     * Mengambil preferensi jadwal awal siswa (mengutamakan tes_penempatans.jadwal_awal_id
     * apabila siswa berpindah ke jadwal alternatif Opsi A, agar skor C2/C3 SAW akurat).
     */
    private function resolveOriginalPreferredJadwal(Pendaftaran $pendaftaran): ?\App\Models\Jadwal
    {
        if (Schema::hasTable('tes_penempatans') && Schema::hasColumn('tes_penempatans', 'jadwal_awal_id')) {
            $tes = $pendaftaran->relationLoaded('tesPenempatan')
                ? $pendaftaran->tesPenempatan
                : \App\Models\TesPenempatan::with('jadwalAwal')->where('pendaftaran_id', $pendaftaran->id)->first();

            if ($tes && $tes->jadwal_awal_id) {
                return $tes->jadwalAwal ?: \App\Models\Jadwal::find($tes->jadwal_awal_id);
            }
        }

        return $pendaftaran->jadwal ?: ($pendaftaran->jadwal_id ? \App\Models\Jadwal::find($pendaftaran->jadwal_id) : null);
    }

    /**
     * Pure SAW Benefit calculation returning complete 6-step breakdown:
     * 1) Data awal & Matriks keputusan (xij), 2) Max per kriteria,
     * 3) Normalisasi rij = xij / max(xij), 4) Perkalian bobot (w * rij),
     * 5) Nilai preferensi akhir Vi, 6) Peringkat tertinggi ke terendah.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array{C1: float, C2: float, C3: float} $weights
     */
    public function buildSawBreakdown(array $rows, array $weights = ['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25]): array
    {
        if (empty($rows)) {
            return [
                'weights' => $weights,
                'extrema' => ['C1' => 0.0, 'C2' => 0.0, 'C3' => 0.0],
                'rows' => [],
            ];
        }

        $maxC1 = max(array_map(fn ($r) => (float) $r['c1'], $rows));
        $maxC2 = max(array_map(fn ($r) => (float) $r['c2'], $rows));
        $maxC3 = max(array_map(fn ($r) => (float) $r['c3'], $rows));

        $computed = [];
        foreach ($rows as $idx => $r) {
            $c1 = (float) $r['c1'];
            $c2 = (float) $r['c2'];
            $c3 = (float) $r['c3'];

            $r1 = $maxC1 > 0 ? ($c1 / $maxC1) : 0.0;
            $r2 = $maxC2 > 0 ? ($c2 / $maxC2) : 0.0;
            $r3 = $maxC3 > 0 ? ($c3 / $maxC3) : 0.0;

            $w1 = $weights['C1'] * $r1;
            $w2 = $weights['C2'] * $r2;
            $w3 = $weights['C3'] * $r3;
            $vi = $w1 + $w2 + $w3;

            $computed[] = array_merge($r, [
                'orig_index' => $idx,
                'c1' => round($c1, 2),
                'c2' => round($c2, 2),
                'c3' => round($c3, 2),
                'r1' => round($r1, 4),
                'r2' => round($r2, 4),
                'r3' => round($r3, 4),
                'w1' => round($w1, 4),
                'w2' => round($w2, 4),
                'w3' => round($w3, 4),
                'vi' => round($vi, 4),
            ]);
        }

        usort($computed, function ($a, $b) {
            if ($b['vi'] <=> $a['vi']) {
                return $b['vi'] <=> $a['vi'];
            }
            return $a['orig_index'] <=> $b['orig_index'];
        });

        foreach ($computed as $i => &$item) {
            $item['ranking'] = $i + 1;
            unset($item['orig_index']);
        }
        unset($item);

        return [
            'weights' => $weights,
            'extrema' => [
                'C1' => round($maxC1, 2),
                'C2' => round($maxC2, 2),
                'C3' => round($maxC3, 2),
            ],
            'rows' => $computed,
        ];
    }

    /**
     * Mode DATA UJI terpisah (in-memory, tidak menyentuh database asli):
     * 3 siswa dummy Level 1 untuk simulasi & validasi rumus SAW.
     */
    public function getSawSimulationDummyBreakdown(): array
    {
        $dummyRows = [
            [
                'nama' => '[DATA UJI] Raka Pratama',
                'kelompok' => 'Elementary Level 1',
                'jadwal' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'DATA UJI — Menunggu',
                'c1' => 15,
                'c2' => 3,
                'c3' => 3,
            ],
            [
                'nama' => '[DATA UJI] Sinta Dewi',
                'kelompok' => 'Elementary Level 1',
                'jadwal' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'DATA UJI — Menunggu',
                'c1' => 10,
                'c2' => 3,
                'c3' => 2,
            ],
            [
                'nama' => '[DATA UJI] Fajar Hidayat',
                'kelompok' => 'Elementary Level 1',
                'jadwal' => 'Sen/Rab/Jum 15.00–16.30',
                'status' => 'DATA UJI — Menunggu',
                'c1' => 12,
                'c2' => 2,
                'c3' => 3,
            ],
        ];

        return $this->buildSawBreakdown($dummyRows, ['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25]);
    }

    /**
     * Resolves the class execution status (Status Kelas):
     * Belum Dimulai | Berjalan | Selesai
     */
    public function resolveClassStatus(Kelas $kelas): string
    {
        $raw = mb_strtolower(trim((string) $kelas->status_periode));

        if ($raw === 'selesai') {
            return 'Selesai';
        }

        if ($raw === 'belum dimulai') {
            return 'Belum Dimulai';
        }

        if ($kelas->periode_mulai && Carbon::parse($kelas->periode_mulai)->startOfDay()->isFuture() && $raw !== 'berjalan') {
            return 'Belum Dimulai';
        }

        return 'Berjalan';
    }

    /**
     * Evaluates actual material learning progress recorded for a class group.
     * Never invents percentages or closure limits: warning/closure ONLY trigger
     * when Owner has explicitly configured batas_peringatan_materi / batas_penutupan_materi.
     *
     * @return array{
     *   total_pertemuan: ?int,
     *   pertemuan_terlaksana: int,
     *   persen_materi: ?int,
     *   batas_peringatan: ?int,
     *   batas_penutupan: ?int,
     *   has_material_data: bool,
     *   is_warning: bool,
     *   is_closed_by_material: bool,
     *   label: string,
     *   warning_message: ?string,
     *   closed_reason: ?string
     * }
     */
    public function getMaterialProgressSummary(Kelas $kelas): array
    {
        $hasTotalCol = Schema::hasColumn('kelas', 'total_pertemuan');
        $hasDoneCol = Schema::hasColumn('kelas', 'pertemuan_terlaksana');
        $hasWarnCol = Schema::hasColumn('kelas', 'batas_peringatan_materi');
        $hasCloseCol = Schema::hasColumn('kelas', 'batas_penutupan_materi');

        $total = ($hasTotalCol && $kelas->total_pertemuan !== null && (int) $kelas->total_pertemuan > 0)
            ? (int) $kelas->total_pertemuan
            : null;
        $done = $hasDoneCol ? max(0, (int) ($kelas->pertemuan_terlaksana ?? 0)) : 0;
        $batasPeringatan = ($hasWarnCol && $kelas->batas_peringatan_materi !== null && (int) $kelas->batas_peringatan_materi > 0)
            ? (int) $kelas->batas_peringatan_materi
            : null;
        $batasPenutupan = ($hasCloseCol && $kelas->batas_penutupan_materi !== null && (int) $kelas->batas_penutupan_materi > 0)
            ? (int) $kelas->batas_penutupan_materi
            : null;

        $persen = ($total !== null && $total > 0)
            ? (int) min(100, round(($done / $total) * 100))
            : null;

        // Evaluasi umur periode kelas:
        // - < 2 bulan: tetap rekrut siswa baru (selama kuota < 13 & belum batas materi Owner)
        // - Mendekati 2 bulan (45-59 hari): peringatan menjelang penutupan penerimaan
        // - >= 2 bulan (lebih dari 2 bulan sejak mulai) atau <= 14 hari menuju periode_selesai: langsung otomatis tutup penerimaan
        $daysElapsed = null;
        $daysUntilEnd = null;
        $isOverTwoMonths = false;
        $isPeriodAlmostOver = false;
        $isPeriodWarningWindow = false;
        $isPeriodFinished = $this->resolveClassStatus($kelas) === 'Selesai'
            || ($total !== null && $done >= $total);

        if (!empty($kelas->periode_mulai)) {
            $start = Carbon::parse($kelas->periode_mulai)->startOfDay();
            if ($start->lessThanOrEqualTo(now()->startOfDay())) {
                $daysElapsed = $start->diffInDays(now()->startOfDay());
                if ($start->copy()->addMonths(2)->lessThanOrEqualTo(now()->startOfDay())) {
                    $isOverTwoMonths = true;
                } elseif ($daysElapsed >= 45) {
                    $isPeriodWarningWindow = true;
                }
            }
        }

        if (!empty($kelas->periode_selesai)) {
            $end = Carbon::parse($kelas->periode_selesai)->endOfDay();
            if ($end->isPast()) {
                $isPeriodFinished = true;
                $isPeriodAlmostOver = true;
            } else {
                $daysUntilEnd = now()->startOfDay()->diffInDays($end->copy()->startOfDay());
                if ($daysUntilEnd <= 14) {
                    $isPeriodAlmostOver = true;
                }
            }
        }

        $isClosedByOwnerMaterialLimit = $batasPenutupan !== null && $done >= $batasPenutupan;
        $isClosedByMaterial = $isClosedByOwnerMaterialLimit
            || $isPeriodFinished
            || $isOverTwoMonths
            || $isPeriodAlmostOver;

        $isAlreadyClosed = $isClosedByMaterial
            || mb_strtolower(trim((string) $kelas->status)) === 'ditutup';

        $isWarning = !$isAlreadyClosed && (
            ($batasPeringatan !== null && $done >= $batasPeringatan)
            || $isPeriodWarningWindow
        );

        $progressText = $total !== null
            ? "{$done}/{$total} pertemuan" . ($persen !== null ? " ({$persen}%)" : '')
            : ($done > 0 ? "{$done} pertemuan" : 'Belum dicatat');

        $groupName = $kelas->displayCleanGroupName();
        $warningMessage = null;
        if ($isWarning) {
            if ($batasPeringatan !== null && $done >= $batasPeringatan) {
                $warningMessage = "{$groupName}: Materi pembelajaran hampir selesai ({$progressText}). Segera tutup penerimaan siswa baru.";
            } else {
                $warningMessage = "{$groupName}: Kelas mendekati batas 2 bulan masa berjalan. Penerimaan siswa baru akan segera ditutup otomatis.";
            }
        }

        $closedReason = null;
        if ($isClosedByOwnerMaterialLimit) {
            $closedReason = "Penerimaan siswa baru ditutup otomatis karena perkembangan materi ({$progressText}) telah mencapai batas penutupan yang ditetapkan Owner ({$batasPenutupan} pertemuan).";
        } elseif ($isPeriodFinished) {
            $closedReason = 'Penerimaan siswa baru ditutup otomatis karena periode kelas telah selesai.';
        } elseif ($isOverTwoMonths) {
            $closedReason = 'Penerimaan siswa baru ditutup otomatis karena kelas telah berjalan lebih dari 2 bulan.';
        } elseif ($isPeriodAlmostOver) {
            $closedReason = 'Penerimaan siswa baru ditutup otomatis karena periode kelas hampir selesai.';
        }

        return [
            'total_pertemuan' => $total,
            'pertemuan_terlaksana' => $done,
            'persen_materi' => $persen,
            'batas_peringatan' => $batasPeringatan,
            'batas_penutupan' => $batasPenutupan,
            'days_elapsed' => $daysElapsed,
            'days_until_end' => $daysUntilEnd,
            'has_material_data' => $total !== null || $done > 0 || $batasPeringatan !== null || $batasPenutupan !== null,
            'is_warning' => $isWarning,
            'is_closed_by_material' => $isClosedByMaterial,
            'is_period_finished' => $isPeriodFinished,
            'label' => $progressText,
            'warning_message' => $warningMessage,
            'closed_reason' => $closedReason,
        ];
    }

    /**
     * Otomatis menyinkronkan status periode, penerimaan, dan ujian kelas:
     * - Jika periode kelas sudah sampai selesai (status_periode = Selesai, periode_selesai terlewati,
     *   atau pertemuan mencapai total_pertemuan), maka status_periode = 'Selesai', status_ujian = 'Terlaksana',
     *   dan status = 'Ditutup'.
     * - Jika penerimaan tertutup otomatis karena materi/hampir 3 bulan, status = 'Ditutup'.
     */
    public function syncClassLifecycle(Kelas $kelas): Kelas
    {
        $summary = $this->getMaterialProgressSummary($kelas);
        $updates = [];

        if ($summary['is_period_finished']) {
            if (mb_strtolower(trim((string) $kelas->status_periode)) !== 'selesai') {
                $updates['status_periode'] = 'Selesai';
            }
            if (mb_strtolower(trim((string) $kelas->status_ujian)) !== 'terlaksana') {
                $updates['status_ujian'] = 'Terlaksana';
                if (Schema::hasColumn('kelas', 'tgl_ujian') && empty($kelas->tgl_ujian)) {
                    $updates['tgl_ujian'] = $kelas->periode_selesai
                        ? Carbon::parse($kelas->periode_selesai)->toDateString()
                        : now()->toDateString();
                }
            }
            if (mb_strtolower(trim((string) $kelas->status)) !== 'ditutup') {
                $updates['status'] = 'Ditutup';
            }
        } elseif ($summary['is_closed_by_material'] && mb_strtolower(trim((string) $kelas->status)) !== 'ditutup') {
            $updates['status'] = 'Ditutup';
        }

        if (!empty($updates)) {
            $kelas->update($updates);
            $kelas->refresh();
        }

        return $kelas;
    }

    public function isClassClosedByMaterial(Kelas $kelas): bool
    {
        return $this->getMaterialProgressSummary($kelas)['is_closed_by_material'];
    }

    public function isClassNearMaterialEnd(Kelas $kelas): bool
    {
        return $this->getMaterialProgressSummary($kelas)['is_warning'];
    }

    /**
     * Resolves the student admission status (Status Penerimaan):
     * Aktif | Penuh | Ditutup | Belum Tersedia
     */
    public function resolveAdmissionStatus(Kelas $kelas): string
    {
        $hasSchedule = $kelas->jadwal_id !== null
            && (!$kelas->relationLoaded('jadwal') || $kelas->jadwal !== null);

        if (!$hasSchedule) {
            return 'Belum Tersedia';
        }

        if ($this->resolveClassStatus($kelas) === 'Selesai') {
            return 'Ditutup';
        }

        if ($this->isClassClosedByMaterial($kelas)) {
            return 'Ditutup';
        }

        $rawStatus = mb_strtolower(trim((string) $kelas->status));
        if ($rawStatus === 'ditutup') {
            return 'Ditutup';
        }

        $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
        if ((int) $kelas->jumlah_siswa >= $maxKuota) {
            return 'Penuh';
        }

        // If previously full and a student withdrew, admission stays 'Penuh' until Owner explicitly approves reopening.
        if ($rawStatus === 'penuh' && !(bool) ($kelas->owner_approved_reopen ?? false)) {
            return 'Penuh';
        }

        return 'Aktif';
    }

    /**
     * Checks whether a class group can still accept new students
     * (has schedule, assigned jenjang group, not Selesai, capacity < 13, not running >= 2 months, and admission is Aktif).
     */
    public function isClassAcceptingStudents(Kelas $kelas, ?string $studentJenjang = null): bool
    {
        if ($this->resolveAdmissionStatus($kelas) !== 'Aktif') {
            return false;
        }

        if (Schema::hasColumn('kelas', 'jenjang_pendidikan')) {
            if ($kelas->requiresOwnerJenjangAssignment()) {
                return false;
            }

            if ($studentJenjang !== null && trim($studentJenjang) !== '') {
                return $kelas->matchesStudentJenjang($studentJenjang);
            }
        }

        return true;
    }

    /**
     * Validates that a class group has a valid assigned jenjang group (not legacy null)
     * and matches the given student's normalized jenjang group (SD, SMP, SMA/SMK, or Umum).
     */
    public function assertClassCompatibleWithStudentJenjang(
        Kelas $kelas,
        ?Pendaftaran $pendaftaran = null,
        string $actionLabel = 'penempatan kelas'
    ): void {
        if (!Schema::hasColumn('kelas', 'jenjang_pendidikan')) {
            return;
        }

        if ($kelas->requiresOwnerJenjangAssignment()) {
            throw new InvalidArgumentException("Kelas historis yang belum memiliki identitas jenjang tidak dapat digunakan untuk {$actionLabel}.");
        }

        if ($pendaftaran && $pendaftaran->jenjang_pendidikan !== null && trim((string) $pendaftaran->jenjang_pendidikan) !== '') {
            if (!$kelas->matchesStudentJenjang($pendaftaran->jenjang_pendidikan)) {
                $studentGroup = Kelas::normalizeJenjangGroup($pendaftaran->jenjang_pendidikan) ?? (string) $pendaftaran->jenjang_pendidikan;
                throw new InvalidArgumentException("Kelompok kelas ({$kelas->displayGroupName()}) tidak sesuai dengan kelompok jenjang pendidikan siswa ({$studentGroup}) untuk {$actionLabel}.");
            }
        }
    }

    /**
     * Inspects a legacy class (jenjang_pendidikan = null) across all student relation tables
     * (pendaftarans.kelas_id, waiting_lists.kelas_id, penempatan_kelas.kelas_id) and checks
     * any unverified aggregate headcount discrepancy (jumlah_siswa > recorded linked students).
     * Never moves, deletes, or mutates existing students or aggregate counts.
     *
     * @return array{
     *   kelas_id: int,
     *   current_jenjang_pendidikan: ?string,
     *   is_legacy_null: bool,
     *   aggregate_jumlah_siswa: int,
     *   recorded_student_count: int,
     *   unverified_aggregate_count: int,
     *   has_unverified_aggregate: bool,
     *   linked_students: array<int, array{pendaftaran_id: int, siswa_id: ?int, nama: string, raw_jenjang: ?string, normalized_jenjang: ?string, sources: array<int, string>}>,
     *   detected_jenjang_groups: array<int, string>,
     *   detected_jenjang_group: ?string,
     *   is_mixed_jenjang: bool,
     *   has_unidentified_record: bool,
     *   can_assign_jenjang: bool,
     *   status_kelayakan: string,
     *   reason: string
     * }
     */
    public function inspectLegacyClassJenjangEligibility(Kelas $kelas): array
    {
        $linkedByKey = [];
        $registerStudent = function (int $pendaftaranId, ?int $siswaId, string $nama, ?string $rawJenjang, string $source) use (&$linkedByKey): void {
            $key = 'p:' . $pendaftaranId;
            $normalized = Kelas::normalizeJenjangGroup($rawJenjang);

            if (!isset($linkedByKey[$key])) {
                $linkedByKey[$key] = [
                    'pendaftaran_id' => $pendaftaranId,
                    'siswa_id' => $siswaId,
                    'nama' => $nama,
                    'raw_jenjang' => $rawJenjang,
                    'normalized_jenjang' => $normalized,
                    'sources' => [$source],
                ];
            } elseif (!in_array($source, $linkedByKey[$key]['sources'], true)) {
                $linkedByKey[$key]['sources'][] = $source;
            }
        };

        // 1. Pendaftarans langsung pada kelas_id (kecuali dibatalkan siswa)
        if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
            $pendaftarans = Pendaftaran::with('siswa')
                ->where('kelas_id', $kelas->id)
                ->when(Schema::hasColumn('pendaftarans', 'status_alur'), function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNull('status_alur')
                            ->orWhere('status_alur', '!=', Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA);
                    });
                })
                ->get();

            foreach ($pendaftarans as $p) {
                $rawStatus = mb_strtolower(trim((string) $p->status));
                if (in_array($rawStatus, ['dibatalkan', 'dibatalkan oleh siswa', 'dibatalkan siswa'], true)) {
                    continue;
                }
                $registerStudent(
                    (int) $p->id,
                    $p->siswa_id ? (int) $p->siswa_id : null,
                    $p->siswa?->nama ?? ('Siswa #' . $p->id),
                    $p->jenjang_pendidikan ?: $p->siswa?->jenjang_pendidikan,
                    'pendaftarans'
                );
            }
        }

        // 2. Waiting Lists aktif/menunggu pada kelas_id
        $waitingLists = WaitingList::with('pendaftaran.siswa')
            ->where('kelas_id', $kelas->id)
            ->where('status', '!=', 'Dibatalkan')
            ->get();

        foreach ($waitingLists as $wl) {
            $p = $wl->pendaftaran;
            if (!$p) {
                continue;
            }
            $registerStudent(
                (int) $p->id,
                $p->siswa_id ? (int) $p->siswa_id : null,
                $p->siswa?->nama ?? ('Siswa #' . $p->id),
                $p->jenjang_pendidikan ?: $p->siswa?->jenjang_pendidikan,
                'waiting_lists'
            );
        }

        // 3. Penempatan kelas melalui relasi waiting_lists -> pendaftarans
        if (Schema::hasTable('penempatan_kelas')) {
            $penempatanRows = DB::table('penempatan_kelas')
                ->join('waiting_lists', 'waiting_lists.id', '=', 'penempatan_kelas.waiting_list_id')
                ->join('pendaftarans', 'pendaftarans.id', '=', 'waiting_lists.pendaftaran_id')
                ->leftJoin('siswas', 'siswas.id', '=', 'pendaftarans.siswa_id')
                ->where('penempatan_kelas.kelas_id', $kelas->id)
                ->select([
                    'pendaftarans.id as pendaftaran_id',
                    'pendaftarans.siswa_id as siswa_id',
                    'siswas.nama as nama_siswa',
                    'pendaftarans.jenjang_pendidikan as pendaftaran_jenjang',
                    'siswas.jenjang_pendidikan as siswa_jenjang',
                ])
                ->get();

            foreach ($penempatanRows as $row) {
                $registerStudent(
                    (int) $row->pendaftaran_id,
                    $row->siswa_id ? (int) $row->siswa_id : null,
                    $row->nama_siswa ?? ('Siswa #' . $row->pendaftaran_id),
                    $row->pendaftaran_jenjang ?: $row->siswa_jenjang,
                    'penempatan_kelas'
                );
            }
        }

        $linkedStudents = array_values($linkedByKey);
        $recordedCount = count($linkedStudents);
        $aggregateCount = max(0, (int) ($kelas->jumlah_siswa ?? 0));
        $unverifiedAggregateCount = max(0, $aggregateCount - $recordedCount);
        $hasUnverifiedAggregate = $unverifiedAggregateCount > 0;

        $detectedGroups = [];
        $hasUnidentifiedRecord = false;
        foreach ($linkedStudents as $student) {
            if ($student['normalized_jenjang'] === null) {
                $hasUnidentifiedRecord = true;
                continue;
            }
            if (!in_array($student['normalized_jenjang'], $detectedGroups, true)) {
                $detectedGroups[] = $student['normalized_jenjang'];
            }
        }

        $isMixedJenjang = count($detectedGroups) > 1;
        $detectedGroup = count($detectedGroups) === 1 && !$hasUnidentifiedRecord ? $detectedGroups[0] : null;

        $canAssign = !$hasUnverifiedAggregate && !$isMixedJenjang && !$hasUnidentifiedRecord;

        if ($hasUnverifiedAggregate) {
            $statusKelayakan = 'historis_agregat_tidak_terverifikasi';
            $reason = "Kelas memiliki {$aggregateCount} siswa pada jumlah agregat, tetapi hanya {$recordedCount} siswa yang memiliki record relasi individu (selisih {$unverifiedAggregateCount} siswa tidak dapat diverifikasi jenjangnya). Kelas wajib tetap menjadi kelas historis dengan jenjang null.";
        } elseif ($isMixedJenjang) {
            $statusKelayakan = 'historis_jenjang_campuran';
            $reason = 'Siswa yang terhubung berasal dari lebih dari satu kelompok jenjang (' . implode(', ', $detectedGroups) . '). Kelas wajib tetap menjadi kelas historis dengan jenjang null.';
        } elseif ($hasUnidentifiedRecord) {
            $statusKelayakan = 'historis_data_jenjang_kosong';
            $reason = 'Terdapat siswa terhubung yang belum memiliki data jenjang pendidikan valid sehingga penetapan satu jenjang tidak diizinkan.';
        } elseif ($recordedCount > 0) {
            $statusKelayakan = 'layak_tunggal';
            $reason = "Seluruh {$recordedCount} siswa terhubung berasal dari kelompok jenjang {$detectedGroup} tanpa selisih agregat. Aman untuk ditetapkan ke {$detectedGroup}.";
        } else {
            $statusKelayakan = 'layak_kosong';
            $reason = 'Belum ada siswa terhubung maupun angka agregat pada kelas ini. Owner dapat menetapkan kelompok jenjang.';
        }

        return [
            'kelas_id' => (int) $kelas->id,
            'current_jenjang_pendidikan' => $kelas->jenjang_pendidikan,
            'is_legacy_null' => $kelas->requiresOwnerJenjangAssignment(),
            'aggregate_jumlah_siswa' => $aggregateCount,
            'recorded_student_count' => $recordedCount,
            'unverified_aggregate_count' => $unverifiedAggregateCount,
            'has_unverified_aggregate' => $hasUnverifiedAggregate,
            'linked_students' => $linkedStudents,
            'detected_jenjang_groups' => $detectedGroups,
            'detected_jenjang_group' => $detectedGroup,
            'is_mixed_jenjang' => $isMixedJenjang,
            'has_unidentified_record' => $hasUnidentifiedRecord,
            'can_assign_jenjang' => $canAssign,
            'status_kelayakan' => $statusKelayakan,
            'reason' => $reason,
        ];
    }

    /**
     * Owner safely assigns a jenjang group to a legacy class ONLY when:
     * 1) No unverified aggregate headcount exists (jumlah_siswa == recorded linked students), AND
     * 2) All linked students belong to the exact same normalized jenjang group (or class is empty).
     * Mixed/unverified classes remain historical with jenjang_pendidikan = null without modifying students.
     */
    public function assignJenjangToLegacyClassByOwner(
        Kelas $kelas,
        string $jenjangGroup,
        ?string $namaKelompok = null
    ): Kelas {
        $normalizedTarget = Kelas::normalizeJenjangGroup($jenjangGroup);
        if (!$normalizedTarget) {
            throw new InvalidArgumentException('Kelompok jenjang harus salah satu dari: SD, SMP, SMA/SMK, atau Umum.');
        }

        return DB::transaction(function () use ($kelas, $normalizedTarget, $namaKelompok) {
            $lockedKelas = Kelas::with(['level', 'jadwal'])->lockForUpdate()->findOrFail($kelas->id);
            $inspection = $this->inspectLegacyClassJenjangEligibility($lockedKelas);

            if (!$inspection['can_assign_jenjang']) {
                throw new InvalidArgumentException($inspection['reason']);
            }

            if ($inspection['detected_jenjang_group'] !== null && $inspection['detected_jenjang_group'] !== $normalizedTarget) {
                throw new InvalidArgumentException(
                    "Seluruh siswa terhubung pada kelas ini berjenjang {$inspection['detected_jenjang_group']}, sehingga tidak dapat ditetapkan ke {$normalizedTarget}."
                );
            }

            $update = ['jenjang_pendidikan' => $normalizedTarget];
            if (Schema::hasColumn('kelas', 'nama_kelompok')) {
                if ($namaKelompok !== null && trim($namaKelompok) !== '') {
                    $update['nama_kelompok'] = trim($namaKelompok);
                } elseif (empty($lockedKelas->nama_kelompok)) {
                    $update['nama_kelompok'] = Kelas::buildCanonicalGroupName($lockedKelas->level, $normalizedTarget, $lockedKelas->id);
                }
            }

            $lockedKelas->update($update);

            return $lockedKelas->fresh(['level', 'jadwal']);
        });
    }

    /**
     * Records a student withdrawal from a class group.
     * If the class was full (13/13 or status Penuh), admission does NOT automatically reopen;
     * Owner must explicitly approve reopening (only if class < 2 months).
     */
    public function recordStudentWithdrawal(Kelas $kelas): Kelas
    {
        $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
        $wasFull = ((int) $kelas->jumlah_siswa >= $maxKuota)
            || mb_strtolower(trim((string) $kelas->status)) === 'penuh';

        $kelas->jumlah_siswa = max(0, (int) $kelas->jumlah_siswa - 1);

        if ($wasFull && !$this->isClassClosedByMaterial($kelas) && $this->resolveClassStatus($kelas) !== 'Selesai') {
            $kelas->status = 'Penuh';
            if (Schema::hasColumn('kelas', 'owner_approved_reopen')) {
                $kelas->owner_approved_reopen = false;
            }
        }

        $kelas->save();

        return $kelas->fresh();
    }

    /**
     * Owner explicitly approves reopening admission for a class group (< 13 students AND materi belum mencapai batas penutupan).
     */
    public function reopenAdmissionByOwner(Kelas $kelas): Kelas
    {
        if ($kelas->jadwal_id === null) {
            throw new InvalidArgumentException('Kelas yang belum memiliki jadwal tidak dapat dibuka penerimaannya.');
        }

        if ($this->resolveClassStatus($kelas) === 'Selesai') {
            throw new InvalidArgumentException('Kelas yang sudah selesai tidak dapat dibuka kembali penerimaannya.');
        }

        if ($this->isClassClosedByMaterial($kelas)) {
            throw new InvalidArgumentException('Perkembangan materi kelas ini telah mencapai batas penutupan penerimaan. Silakan buka kelompok kelas baru atau sesuaikan batas materi terlebih dahulu.');
        }

        $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
        if ((int) $kelas->jumlah_siswa >= $maxKuota) {
            throw new InvalidArgumentException('Kapasitas kelas masih penuh (maksimal 13 siswa).');
        }

        $kelas->status = 'Dibuka';
        if (Schema::hasColumn('kelas', 'owner_approved_reopen')) {
            $kelas->owner_approved_reopen = true;
        }
        $kelas->save();

        return $kelas->fresh();
    }

    /**
     * Owner opens a brand-new class group without modifying any previously closed class.
     */
    public function openNewClassGroupByOwner(array $data): Kelas
    {
        $periodeMulai = $data['periode_mulai'] ?? now()->toDateString();
        $statusPeriode = Carbon::parse($periodeMulai)->startOfDay()->isFuture()
            ? 'Belum Dimulai'
            : 'Berjalan';

        $payload = [
            'level_id' => (int) $data['level_id'],
            'jadwal_id' => (int) $data['jadwal_id'],
            'kuota' => min(max(5, (int) ($data['kuota'] ?? 13)), 13),
            'jumlah_siswa' => 0,
            'periode_mulai' => $periodeMulai,
            'status_periode' => $statusPeriode,
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ];

        $normalizedJenjang = null;
        if (Schema::hasColumn('kelas', 'jenjang_pendidikan') && !empty($data['jenjang_pendidikan'])) {
            $normalizedJenjang = Kelas::normalizeJenjangGroup((string) $data['jenjang_pendidikan']);
            if (!$normalizedJenjang) {
                throw new InvalidArgumentException('Kelompok jenjang kelas harus salah satu dari: SD, SMP, SMA/SMK, atau Umum.');
            }
            $payload['jenjang_pendidikan'] = $normalizedJenjang;
        }

        if (Schema::hasColumn('kelas', 'nama_kelompok')) {
            if (!empty($data['nama_kelompok']) && trim((string) $data['nama_kelompok']) !== '') {
                $payload['nama_kelompok'] = trim((string) $data['nama_kelompok']);
            } elseif ($normalizedJenjang !== null) {
                $levelModel = Level::find((int) $data['level_id']);
                $payload['nama_kelompok'] = Kelas::buildCanonicalGroupName($levelModel, $normalizedJenjang);
            }
        }

        if (Schema::hasColumn('kelas', 'nama_guru')) {
            $payload['nama_guru'] = isset($data['nama_guru']) && trim((string) $data['nama_guru']) !== ''
                ? trim((string) $data['nama_guru'])
                : null;
        }

        if (Schema::hasColumn('kelas', 'owner_approved_reopen')) {
            $payload['owner_approved_reopen'] = false;
        }

        return Kelas::create($payload);
    }

    public function isClassRunningTwoMonths(Kelas $kelas): bool
    {
        return mb_strtolower((string) $kelas->status_periode) === 'berjalan'
            && $kelas->periode_mulai
            && Carbon::parse($kelas->periode_mulai)->addMonths(2)->lessThanOrEqualTo(now());
    }

    /**
     * Level progression rule: advancing to Level 2 requires passing the Level 1 exam
     * of the same jenis_kelas. Failing students must repeat Level 1.
     */
    public function canAdvanceToLevel2(int $siswaId, string $jenisKelas): bool
    {
        $level1 = Level::where('jenis_kelas', $jenisKelas)
            ->where('nama_level', 'Level 1')
            ->first();

        if (!$level1) {
            return false;
        }

        $latestExam = DB::table('hasil_ujians')
            ->where('siswa_id', $siswaId)
            ->where('level_id', $level1->id)
            ->orderByDesc('tgl_ujian')
            ->orderByDesc('id')
            ->first();

        return $latestExam !== null && mb_strtolower((string) $latestExam->status_hasil) === 'lulus';
    }

    /**
     * Guard backend kenaikan level: siswa yang sudah memiliki hasil ujian Level 1 di IEC
     * hanya boleh ke Level 2 (jenis kelas yang sama) bila hasil ujian terakhirnya 'lulus'.
     * Jika tidak lulus, siswa harus mengulang Level 1. Siswa tanpa riwayat ujian Level 1 di IEC
     * (mis. hasil tes penempatan offline) tidak dibatasi oleh aturan ini. Data historis tidak diubah.
     */
    public function assertLevelProgressionAllowed(?int $siswaId, ?int $levelId): void
    {
        if (!$siswaId || !$levelId || !Schema::hasTable('hasil_ujians')) {
            return;
        }

        $target = Level::find($levelId);
        if (!$target || mb_strtolower(trim((string) $target->nama_level)) !== 'level 2') {
            return;
        }

        $level1 = Level::where('jenis_kelas', $target->jenis_kelas)
            ->where('nama_level', 'Level 1')
            ->first();
        if (!$level1) {
            return;
        }

        $latestExam = DB::table('hasil_ujians')
            ->where('siswa_id', $siswaId)
            ->where('level_id', $level1->id)
            ->orderByDesc('tgl_ujian')
            ->orderByDesc('id')
            ->first();

        if ($latestExam !== null && mb_strtolower((string) $latestExam->status_hasil) !== 'lulus') {
            throw new InvalidArgumentException('Siswa belum dinyatakan lulus ujian ' . $target->jenis_kelas . ' Level 1, sehingga harus mengulang Level 1 sebelum naik ke Level 2.');
        }
    }

    /**
     * Computes SAW ranking strictly for official waiting list candidates in an eligible class group
     * using IEC's configured criteria & weights from kriteria_saws (C1:0.40, C2:0.35, C3:0.25, total=1.00).
     *
     * Pemisahan jalur & normalisasi adil:
     * - Data kandidat dan peringkat (#1..#N) dipisahkan antara Jalur Siswa Baru dan Jalur Siswa Pernah Kursus.
     * - Dasar pembanding normalisasi (max/min C1, C2, C3) menggunakan referensi bersama kelompok kelas (kelas_id)
     *   yang sama agar nilai akhir Vi kedua jalur berada pada skala identik dan dapat dibandingkan secara adil
     *   ketika memperebutkan slot pada kelas yang sama.
     * - Tidak pernah mengubah keputusan kategori/level Owner pada pendaftaran maupun tes penempatan.
     */
    public function computeSawForKelas(int $kelasId): array
    {
        $kelas = Kelas::with(['level', 'jadwal'])->find($kelasId);
        if (!$kelas) {
            throw new InvalidArgumentException('Kelompok kelas tidak ditemukan.');
        }

        if ($this->isClassClosedByMaterial($kelas)) {
            throw new InvalidArgumentException('Penerimaan siswa baru pada kelompok kelas ini sudah ditutup karena perkembangan materi telah mencapai batas penutupan.');
        }

        if (!$this->isClassAcceptingStudents($kelas)) {
            throw new InvalidArgumentException('Kelompok kelas sudah penuh atau ditutup sehingga tidak dapat diproses SAW.');
        }

        $kriteriaList = $this->loadValidatedSawCriteria();

        $candidates = $this->loadOfficialSawCandidatesForKelas($kelasId);
        if ($candidates->isEmpty()) {
            throw new InvalidArgumentException('Belum ada siswa resmi dalam waiting list untuk kelompok ini.');
        }

        $evaluation = $this->evaluateSeparatedTracksWithSharedReference($candidates, $kelas, $kriteriaList, true);

        $sawResults = [];
        foreach ([self::JALUR_SISWA_BARU, self::JALUR_PERNAH_KURSUS] as $trackKey) {
            foreach ($evaluation['tracks'][$trackKey] as $item) {
                $sawResults[$item['wl_id']] = [
                    'skor_saw' => $item['skor_saw'],
                    'ranking' => $item['ranking'],
                ];
            }
        }

        $this->applySawRankings($sawResults);

        return $sawResults;
    }

    /**
     * Evaluates separated track rankings (Siswa Baru vs Pernah Kursus) on a class group using ONE
     * shared normalization reference (max/min C1, C2, C3) and determines the fair cross-track
     * priority winner for the next available seat without merging the two Waiting List queues.
     *
     * @return array{
     *     weights: array{C1: float, C2: float, C3: float},
     *     extrema: array{C1: array{max: float, min: float}, C2: array{max: float, min: float}, C3: array{max: float, min: float}},
     *     tracks: array{siswa_baru: array<int, array<string, mixed>>, pernah_kursus: array<int, array<string, mixed>>},
     *     top_siswa_baru: ?array<string, mixed>,
     *     top_pernah_kursus: ?array<string, mixed>,
     *     recommended_winner: ?array<string, mixed>
     * }
     */
    public function getSawComparisonForKelas(int $kelasId): array
    {
        $kelas = Kelas::with(['level', 'jadwal'])->find($kelasId);
        $defaultWeights = ['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25];
        $emptyResult = [
            'weights' => $defaultWeights,
            'extrema' => [
                'C1' => ['max' => 0.0, 'min' => 0.0],
                'C2' => ['max' => 0.0, 'min' => 0.0],
                'C3' => ['max' => 0.0, 'min' => 0.0],
            ],
            'tracks' => [
                self::JALUR_SISWA_BARU => [],
                self::JALUR_PERNAH_KURSUS => [],
            ],
            'top_siswa_baru' => null,
            'top_pernah_kursus' => null,
            'recommended_winner' => null,
        ];

        if (!$kelas) {
            return $emptyResult;
        }

        try {
            $kriteriaList = $this->loadValidatedSawCriteria();
        } catch (InvalidArgumentException $e) {
            return $emptyResult;
        }

        $candidates = $this->loadOfficialSawCandidatesForKelas($kelasId);
        if ($candidates->isEmpty()) {
            return $emptyResult;
        }

        return $this->evaluateSeparatedTracksWithSharedReference($candidates, $kelas, $kriteriaList, false);
    }

    /**
     * Returns the fair highest-priority ranked waiting candidate across BOTH tracks
     * (Siswa Baru & Pernah Kursus) on the exact same class group (kelas_id) using
     * the shared normalization reference and deterministic tie-breaker.
     */
    public function resolveNextPriorityCandidateForKelas(int $kelasId): ?array
    {
        $comparison = $this->getSawComparisonForKelas($kelasId);

        $rankedTops = [];
        foreach ([$comparison['top_siswa_baru'], $comparison['top_pernah_kursus']] as $top) {
            if ($top !== null && $top['wl']->ranking !== null) {
                $rankedTops[] = $top;
            }
        }

        if (empty($rankedTops)) {
            return null;
        }

        usort($rankedTops, fn (array $a, array $b) => $this->compareSawItems($a, $b));

        return $rankedTops[0];
    }

    private function loadValidatedSawCriteria()
    {
        $kriteriaList = KriteriaSaw::orderBy('kode')->get()->keyBy('kode');
        foreach (['C1', 'C2', 'C3'] as $kode) {
            if (!$kriteriaList->has($kode)) {
                throw new InvalidArgumentException("Konfigurasi kriteria SAW ({$kode}) belum lengkap di database.");
            }
        }

        $totalBobot = round(
            (float) $kriteriaList['C1']->bobot +
            (float) $kriteriaList['C2']->bobot +
            (float) $kriteriaList['C3']->bobot,
            2
        );
        if ($totalBobot !== 1.00) {
            throw new InvalidArgumentException("Total bobot kriteria SAW harus tepat 1,00 (saat ini: {$totalBobot}).");
        }

        $expectedWeights = ['C1' => 0.40, 'C2' => 0.35, 'C3' => 0.25];
        foreach ($expectedWeights as $kode => $expectedBobot) {
            if (round((float) $kriteriaList[$kode]->bobot, 2) !== $expectedBobot) {
                throw new InvalidArgumentException(
                    "Bobot kriteria {$kode} harus tepat " . number_format($expectedBobot, 2, '.', '') . '.'
                );
            }
        }

        return $kriteriaList;
    }

    private function loadOfficialSawCandidatesForKelas(int $kelasId)
    {
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');

        return WaitingList::with(['pendaftaran.siswa', 'pendaftaran.jadwal', 'pendaftaran.level', 'kelas.jadwal', 'kelas.level'])
            ->where('status', 'Menunggu')
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->where('kelas_id', $kelasId)
            ->whereNotIn('id', $placedWlIds)
            ->whereHas('pendaftaran', function ($q) use ($hasEligibilityCols, $kelasId) {
                if ($hasEligibilityCols) {
                    $q->where('penempatan_oleh_owner', true)
                        ->where('kelas_id', $kelasId)
                        ->whereNotNull('level_id')
                        ->where('status_pembayaran', 'Terverifikasi');
                }
            })
            ->get();
    }

    /**
     * Core single-standard SAW computation:
     * 1) Evaluates C1, C2, C3 freshly for every candidate with the exact same definitions.
     * 2) Computes ONE shared group extrema (max/min) across candidates competing for the same kelas_id.
     * 3) Computes normalized values (rij), weighted sum (Vi, 4-decimal precision), and persists nilai_saws when $persistValues is true.
     * 4) Ranks Jalur Siswa Baru (#1..#N) and Jalur Pernah Kursus (#1..#M) strictly separately.
     * 5) Compares #1 of each track fairly on the identical scale to recommend the next seat recipient.
     */
    private function evaluateSeparatedTracksWithSharedReference($candidates, Kelas $kelas, $kriteriaList, bool $persistValues): array
    {
        $rawScores = [];
        $incompleteNames = [];

        foreach ($candidates as $wl) {
            $criteria = $this->resolveCriteriaForCandidate($wl, $kelas);
            $c1 = $criteria['C1'];
            $c2 = $criteria['C2'];
            $c3 = $criteria['C3'];

            if ($c1 === null || $c1 <= 0 || $c2 === null || $c2 <= 0 || $c3 === null || $c3 <= 0) {
                $incompleteNames[] = ($wl->pendaftaran && $wl->pendaftaran->siswa)
                    ? $wl->pendaftaran->siswa->nama
                    : 'WaitingList #' . $wl->id;
                continue;
            }

            $tglDaftarTs = ($wl->pendaftaran && $wl->pendaftaran->tgl_daftar)
                ? Carbon::parse($wl->pendaftaran->tgl_daftar)->timestamp
                : ($wl->tgl_masuk ? Carbon::parse($wl->tgl_masuk)->timestamp : 0);

            $rawScores[$wl->id] = [
                'wl' => $wl,
                'jalur' => $this->resolveStudentTrack($wl->pendaftaran),
                'C1' => $c1,
                'C2' => $c2,
                'C3' => $c3,
                'tgl_daftar_ts' => $tglDaftarTs,
                'tgl_masuk_ts' => $wl->tgl_masuk ? Carbon::parse($wl->tgl_masuk)->timestamp : 0,
            ];
        }

        if (!empty($incompleteNames) && $persistValues) {
            throw new InvalidArgumentException(
                'Data kriteria SAW wajib belum lengkap untuk: ' . implode(', ', $incompleteNames) . '.'
            );
        }

        $weights = [
            'C1' => (float) $kriteriaList['C1']->bobot,
            'C2' => (float) $kriteriaList['C2']->bobot,
            'C3' => (float) $kriteriaList['C3']->bobot,
        ];

        if (empty($rawScores)) {
            return [
                'weights' => $weights,
                'extrema' => [
                    'C1' => ['max' => 0.0, 'min' => 0.0],
                    'C2' => ['max' => 0.0, 'min' => 0.0],
                    'C3' => ['max' => 0.0, 'min' => 0.0],
                ],
                'tracks' => [
                    self::JALUR_SISWA_BARU => [],
                    self::JALUR_PERNAH_KURSUS => [],
                ],
                'top_siswa_baru' => null,
                'top_pernah_kursus' => null,
                'recommended_winner' => null,
            ];
        }

        // Referensi ekstremum bersama pada kelompok kelas (kelas_id) yang sama agar nilai lintas jalur sebanding
        $extrema = [];
        foreach (['C1', 'C2', 'C3'] as $kode) {
            $colVals = array_column($rawScores, $kode);
            $extrema[$kode] = [
                'max' => (float) max($colVals),
                'min' => (float) min($colVals),
            ];
        }

        $trackBuckets = [
            self::JALUR_SISWA_BARU => [],
            self::JALUR_PERNAH_KURSUS => [],
        ];

        foreach ($rawScores as $wlId => $row) {
            $vi = 0.0;
            $norm = [];
            $weighted = [];

            foreach (['C1', 'C2', 'C3'] as $kode) {
                $kr = $kriteriaList[$kode];
                $val = $row[$kode];
                $isCost = mb_strtolower((string) $kr->jenis) === 'cost';
                $normalized = $isCost
                    ? ($extrema[$kode]['min'] / $val)
                    : ($val / $extrema[$kode]['max']);
                $wVal = ((float) $kr->bobot) * $normalized;

                $norm[$kode] = round($normalized, 4);
                $weighted[$kode] = round($wVal, 4);
                $vi += $wVal;

                if ($persistValues) {
                    DB::table('nilai_saws')->updateOrInsert(
                        [
                            'waiting_list_id' => $wlId,
                            'kriteria_saw_id' => $kr->id,
                        ],
                        [
                            'nilai' => round($val, 2),
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }

            $trackBuckets[$row['jalur']][] = [
                'wl_id' => $wlId,
                'wl' => $row['wl'],
                'jalur' => $row['jalur'],
                'jalur_label' => $this->getTrackLabel($row['jalur']),
                'c1' => round($row['C1'], 2),
                'c2' => round($row['C2'], 2),
                'c3' => round($row['C3'], 2),
                'r1' => $norm['C1'],
                'r2' => $norm['C2'],
                'r3' => $norm['C3'],
                'w1' => $weighted['C1'],
                'w2' => $weighted['C2'],
                'w3' => $weighted['C3'],
                'vi' => round($vi, 4),
                'skor_saw' => round($vi, 2),
                'tgl_daftar_ts' => $row['tgl_daftar_ts'],
                'tgl_masuk_ts' => $row['tgl_masuk_ts'],
            ];
        }

        // Pemeringkatan internal TERPISAH untuk masing-masing jalur (#1..#N per jalur)
        foreach ([self::JALUR_SISWA_BARU, self::JALUR_PERNAH_KURSUS] as $trackKey) {
            usort($trackBuckets[$trackKey], fn (array $a, array $b) => $this->compareSawItems($a, $b));
            foreach ($trackBuckets[$trackKey] as $idx => &$item) {
                $item['ranking'] = $idx + 1;
            }
            unset($item);
        }

        $topBaru = $trackBuckets[self::JALUR_SISWA_BARU][0] ?? null;
        $topPernah = $trackBuckets[self::JALUR_PERNAH_KURSUS][0] ?? null;

        $recommendedWinner = null;
        if ($topBaru && $topPernah) {
            $cmp = $this->compareSawItems($topBaru, $topPernah);
            $recommendedWinner = $cmp <= 0 ? $topBaru : $topPernah;
        } else {
            $recommendedWinner = $topBaru ?? $topPernah;
        }

        return [
            'weights' => $weights,
            'extrema' => $extrema,
            'tracks' => $trackBuckets,
            'top_siswa_baru' => $topBaru,
            'top_pernah_kursus' => $topPernah,
            'recommended_winner' => $recommendedWinner,
        ];
    }

    /**
     * Deterministic fair SAW comparator (no automatic bias toward either track):
     * 1) Highest 4-decimal Vi
     * 2) Longest waiting duration (earliest tgl_daftar / highest C1 — weight 40%)
     * 3) Earliest Waiting List entry (tgl_masuk)
     * 4) Smallest waiting_lists.id
     */
    private function compareSawItems(array $a, array $b): int
    {
        if ($b['vi'] !== $a['vi']) {
            return $b['vi'] <=> $a['vi'];
        }
        if ($a['tgl_daftar_ts'] !== $b['tgl_daftar_ts']) {
            return $a['tgl_daftar_ts'] <=> $b['tgl_daftar_ts'];
        }
        if ($a['tgl_masuk_ts'] !== $b['tgl_masuk_ts']) {
            return $a['tgl_masuk_ts'] <=> $b['tgl_masuk_ts'];
        }

        return $a['wl_id'] <=> $b['wl_id'];
    }

    private function resolveScheduleMatchScore(WaitingList $wl, Kelas $kelas): ?float
    {
        if (!$wl->pendaftaran || !$kelas->jadwal_id) {
            return null;
        }

        $prefJadwal = $this->resolveOriginalPreferredJadwal($wl->pendaftaran);
        if (!$prefJadwal) {
            return null;
        }

        if ((int) $prefJadwal->id === (int) $kelas->jadwal_id) {
            return 5.0;
        }

        $prefHari = $prefJadwal->hari;
        $kelasHari = $kelas->jadwal ? $kelas->jadwal->hari : null;

        return ($prefHari && $kelasHari && $prefHari === $kelasHari) ? 3.0 : 1.0;
    }

    private function resolveWillingnessScore(?string $kesediaan): ?float
    {
        $val = mb_strtolower(trim((string) $kesediaan));
        if ($val === '') {
            return null;
        }

        return $val === 'bersedia' ? 5.0 : 1.0;
    }

    /**
     * Places an official waiting list candidate into their class group following SAW ranking,
     * respecting max 13 capacity and the 2-month running class restriction.
     */
    public function placeStudentFromWaitingList(WaitingList $waitingList): void
    {
        $waitingList->loadMissing(['pendaftaran.siswa', 'kelas.level', 'kelas.jadwal']);
        $kelas = $waitingList->kelas;
        $pendaftaran = $waitingList->pendaftaran;

        if (!$kelas || !$pendaftaran) {
            throw new InvalidArgumentException('Data kelas atau pendaftaran tidak lengkap.');
        }

        if (!$this->isClassAcceptingStudents($kelas)) {
            throw new InvalidArgumentException('Kelompok kelas tidak menerima siswa baru (kapasitas penuh atau penerimaan sudah ditutup).');
        }

        if ($waitingList->ranking === null) {
            throw new InvalidArgumentException('Harap lakukan perhitungan SAW terlebih dahulu sebelum menempatkan siswa.');
        }

        // Enforce fair SAW priority order across BOTH separated tracks (Siswa Baru & Pernah Kursus)
        // on the same class group using the shared normalization reference & deterministic tie-breaker.
        $targetTrack = $this->resolveStudentTrack($pendaftaran);
        $topInSameTrack = WaitingList::where('status', 'Menunggu')
            ->where('kelas_id', $kelas->id)
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->whereNotNull('ranking')
            ->whereHas('pendaftaran', function ($q) use ($targetTrack) {
                $this->applyTrackFilterToPendaftaranQuery($q, $targetTrack);
            })
            ->orderBy('ranking', 'asc')
            ->orderByDesc('skor_saw')
            ->orderBy('id', 'asc')
            ->first();

        if ($topInSameTrack && (int) $topInSameTrack->id !== (int) $waitingList->id) {
            throw new InvalidArgumentException('Penempatan harus mengikuti urutan peringkat SAW tertinggi pada jalur siswa tersebut terlebih dahulu.');
        }

        $fairPriority = $this->resolveNextPriorityCandidateForKelas($kelas->id);
        if ($fairPriority && (int) $fairPriority['wl_id'] !== (int) $waitingList->id) {
            $winnerNama = ($fairPriority['wl']->pendaftaran && $fairPriority['wl']->pendaftaran->siswa)
                ? $fairPriority['wl']->pendaftaran->siswa->nama
                : 'Kandidat #' . $fairPriority['wl_id'];
            throw new InvalidArgumentException(
                'Penempatan harus mendahulukan kandidat dengan nilai SAW tertinggi lintas jalur pada kelompok ini (' .
                $winnerNama . ' — ' . $fairPriority['jalur_label'] . ', nilai SAW ' . number_format((float) $fairPriority['vi'], 4, ',', '.') . ').'
            );
        }

        $penempatanKelasId = DB::table('penempatan_kelas')->insertGetId([
            'waiting_list_id' => $waitingList->id,
            'kelas_id' => $kelas->id,
            'tgl_penempatan' => now()->toDateString(),
            'status' => 'Ditempatkan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $waitingList->update(['status' => 'Ditempatkan']);
        $pUpdate = ['status' => 'Ditempatkan'];
        if (Schema::hasColumn('pendaftarans', 'status_alur')) {
            $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_DITEMPATKAN;
        }
        $pendaftaran->update($pUpdate);

        $newCount = (int) $kelas->jumlah_siswa + 1;
        $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
        $kelas->update([
            'jumlah_siswa' => $newCount,
            'status' => $newCount >= $maxKuota ? 'Penuh' : $kelas->status,
        ]);

        $this->createNotificationOnce(
            $pendaftaran->siswa_id,
            'Penempatan',
            'Hasil penempatan kelas tersedia',
            'Anda telah mendapatkan penempatan kelas. Silakan periksa informasi kelas dan lakukan konfirmasi keikutsertaan.'
        );

        // Trigger WhatsApp Notification 2: Konfirmasi Keikutsertaan (only when entering confirmation stage)
        app(WhatsAppService::class)->queueConfirmationNotification($pendaftaran->fresh(), (int) $penempatanKelasId);
    }

    /**
     * Owner determines jenis kelas, level, jadwal group, and official DP tariff.
     * Validates max 13 capacity and the 2-month running class restriction.
     */
    public function assignPlacementByOwner(Pendaftaran $pendaftaran, Kelas $kelas): Pendaftaran
    {
        $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
        if ((int) $kelas->jumlah_siswa >= $maxKuota) {
            throw new InvalidArgumentException('Kelompok kelas sudah mencapai kapasitas maksimal 13 siswa.');
        }

        if ($this->isClassClosedByMaterial($kelas)) {
            throw new InvalidArgumentException('Penerimaan siswa baru pada kelas ini sudah ditutup karena perkembangan materi telah mencapai batas penutupan.');
        }

        $kelas->loadMissing(['level', 'jadwal']);
        $this->assertClassCompatibleWithStudentJenjang($kelas, $pendaftaran, 'penempatan siswa');
        if (!$this->isClassAcceptingStudents($kelas, $pendaftaran->jenjang_pendidikan)) {
            throw new InvalidArgumentException('Kelompok kelas yang dipilih tidak menerima siswa baru (penuh atau penerimaan sudah ditutup).');
        }

        $riwayatLower = mb_strtolower(trim((string) $pendaftaran->riwayat_kursus));
        $isPriorCourse = str_contains($riwayatLower, 'pernah') && !str_contains($riwayatLower, 'belum');
        if (!$isPriorCourse && $pendaftaran->level_id && (int) $kelas->level_id !== (int) $pendaftaran->level_id) {
            throw new InvalidArgumentException('Siswa yang belum pernah kursus sudah ditetapkan otomatis pada Level 1 sesuai jenjang pendidikan; pilih jadwal yang sesuai dengan Level 1 tersebut.');
        }

        $jenisKelas = $kelas->level ? $kelas->level->jenis_kelas : null;
        $namaKelas = $kelas->level ? trim($kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level) : 'Kelompok Kelas';
        $namaJadwal = $kelas->jadwal ? $kelas->jadwal->deskripsi : '-';

        $pendaftaran->level_id = $kelas->level_id;
        $pendaftaran->jadwal_id = $kelas->jadwal_id;
        if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
            $pendaftaran->kelas_id = $kelas->id;
        }
        if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
            $pendaftaran->penempatan_oleh_owner = true;
        }
        if (Schema::hasColumn('pendaftarans', 'penempatan_at')) {
            $pendaftaran->penempatan_at = now();
        }

        if (Schema::hasColumn('pendaftarans', 'nominal_dp')) {
            $pendaftaran->nominal_dp = $this->resolveNominalDp($jenisKelas);
        }

        $paymentStatus = mb_strtolower((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar'));
        if ($paymentStatus === '' || $paymentStatus === 'belum bayar') {
            $pendaftaran->status = 'Menunggu Pembayaran';
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                $pendaftaran->batas_waktu_pilihan_at = null;
            }
        } elseif ($paymentStatus === 'menunggu verifikasi') {
            $pendaftaran->status = 'Menunggu Verifikasi Pembayaran';
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP;
            }
        } elseif ($paymentStatus === 'perlu perbaikan') {
            $pendaftaran->status = 'Perlu Perbaikan Pembayaran';
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
            }
        }

        $pendaftaran->save();

        $this->createNotificationOnce(
            $pendaftaran->siswa_id,
            'Penempatan',
            'Penempatan kelas ditentukan',
            'Penempatan kelas Anda telah ditentukan: ' . $namaKelas . ' (' . $namaJadwal . '). Silakan lakukan pembayaran DP.'
        );

        // Trigger WhatsApp Notification 1: Penempatan Kelas (only if student consented)
        app(WhatsAppService::class)->queuePlacementNotification($pendaftaran->fresh());

        // Automatically enroll into waiting list if payment is already verified
        $this->tryEnrollWaitingList($pendaftaran->fresh());

        return $pendaftaran->fresh();
    }

    /**
     * Owner sends a schedule offer (initial or replacement after student rejection).
     * Preserves complete history of all previous offers without overwriting them.
     */
    public function sendScheduleOfferByOwner(
        Pendaftaran $pendaftaran,
        Kelas $kelas,
        ?int $ownerId = null,
        bool $isFollowUpOffer = false
    ): PenawaranJadwal {
        $kelas->loadMissing(['level', 'jadwal']);
        $this->assertClassCompatibleWithStudentJenjang($kelas, $pendaftaran, 'penawaran jadwal');
        $this->assertLevelProgressionAllowed((int) $pendaftaran->siswa_id, (int) $kelas->level_id);
        if (!$this->isClassAcceptingStudents($kelas, $pendaftaran->jenjang_pendidikan) || !$kelas->jadwal_id) {
            throw new InvalidArgumentException('Kelompok kelas yang dipilih tidak tersedia, penuh, ditutup (≥ 2 bulan), atau belum memiliki jadwal.');
        }

        if ($pendaftaran->status === PenawaranJadwal::STATUS_DITUTUP) {
            throw new InvalidArgumentException('Proses penawaran untuk pendaftaran ini telah ditutup karena mencapai batas maksimal 3 kali penawaran.');
        }

        $alreadyAccepted = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
            ->where('status_penawaran', PenawaranJadwal::STATUS_DITERIMA)
            ->exists();
        if ($alreadyAccepted) {
            throw new InvalidArgumentException('Siswa sudah menyetujui penawaran jadwal pada pendaftaran ini.');
        }

        $existingCount = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->count();
        if ($existingCount >= PenawaranJadwal::MAX_OFFERS) {
            throw new InvalidArgumentException('Batas maksimal 3 kali penawaran jadwal dalam satu proses pendaftaran telah tercapai.');
        }

        $kelas->loadMissing(['level', 'jadwal']);

        if ($pendaftaran->level_id && (int) $kelas->level_id !== (int) $pendaftaran->level_id) {
            throw new InvalidArgumentException('Jadwal alternatif harus tetap sesuai dengan jenis kelas dan level yang telah ditentukan untuk siswa.');
        }

        if (!$pendaftaran->level_id) {
            $riwayatLower = mb_strtolower(trim((string) $pendaftaran->riwayat_kursus));
            $isPrior = str_contains($riwayatLower, 'pernah') && !str_contains($riwayatLower, 'belum');
            if (!$isPrior) {
                $expectedJenis = mb_strtoupper(trim((string) $pendaftaran->jenjang_pendidikan)) === 'SD' ? 'Children' : 'Elementary';
                if ($kelas->level && ($kelas->level->jenis_kelas !== $expectedJenis || $kelas->level->nama_level !== 'Level 1')) {
                    throw new InvalidArgumentException('Siswa baru tanpa riwayat kursus hanya dapat ditawarkan kelompok ' . $expectedJenis . ' Level 1 sesuai jenjang pendidikan.');
                }
            }
        }

        $jenisKelas = $kelas->level ? $kelas->level->jenis_kelas : null;

        // Mark any previous rejected offers as followed up, and cancel any still-pending older offers
        $offer = DB::transaction(function () use ($pendaftaran, $kelas, $ownerId, $jenisKelas, $existingCount) {
            PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                ->where('status_pengajuan', PenawaranJadwal::PENGAJUAN_MENUNGGU_OWNER)
                ->update(['status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI]);

            PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                ->update([
                    'status_penawaran' => PenawaranJadwal::STATUS_DIBATALKAN,
                    'closed_at' => Schema::hasColumn('penawaran_jadwals', 'closed_at') ? now() : null,
                ]);

            $nextOrder = $existingCount + 1;

            $offer = PenawaranJadwal::create([
                'pendaftaran_id' => $pendaftaran->id,
                'kelas_id' => $kelas->id,
                'owner_id' => $ownerId,
                'urutan_penawaran' => $nextOrder,
                'status_penawaran' => PenawaranJadwal::STATUS_MENUNGGU_RESPONS,
                'status_pengajuan' => null,
                'offered_at' => now(),
            ]);

            // Jaga keputusan kategori & level Owner untuk siswa pernah kursus agar tidak pernah berubah oleh penawaran
            $isPriorCourse = $this->resolveStudentTrack($pendaftaran) === self::JALUR_PERNAH_KURSUS;
            if ($isPriorCourse && $pendaftaran->level_id && (int) $kelas->level_id !== (int) $pendaftaran->level_id) {
                throw new InvalidArgumentException('Kelompok kelas yang ditawarkan harus sesuai dengan kategori dan level hasil keputusan Owner.');
            }

            $existingTes = Schema::hasTable('tes_penempatans')
                ? \App\Models\TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first()
                : null;
            if ($isPriorCourse && $existingTes && $existingTes->level_id && (int) $kelas->level_id !== (int) $existingTes->level_id) {
                throw new InvalidArgumentException('Kelompok kelas yang ditawarkan tidak boleh mengubah kategori dan level hasil keputusan Owner.');
            }

            // Simpan preferensi jadwal awal siswa sebelum penawaran alternatif agar TIDAK PERNAH hilang / tertimpa
            $jadwalAwalId = ($existingTes && $existingTes->jadwal_awal_id)
                ? (int) $existingTes->jadwal_awal_id
                : (int) ($pendaftaran->jadwal_id ?: $kelas->jadwal_id);
            $isInitialScheduleOffer = (int) $kelas->jadwal_id === $jadwalAwalId;

            if (Schema::hasTable('tes_penempatans') && Schema::hasColumn('tes_penempatans', 'jadwal_awal_id')) {
                if ($existingTes) {
                    $tesSync = [
                        'jadwal_awal_id' => $jadwalAwalId,
                        'status_hasil' => \App\Models\TesPenempatan::STATUS_SUDAH_DINILAI,
                        'keputusan_penempatan' => $isInitialScheduleOffer
                            ? 'Penawaran Konfirmasi Jadwal Awal Dikirim'
                            : 'Penawaran Jadwal Alternatif Dikirim',
                    ];
                    if (Schema::hasColumn('tes_penempatans', 'keputusan_siswa')) {
                        $tesSync['keputusan_siswa'] = \App\Models\TesPenempatan::KEPUTUSAN_MENUNGGU;
                        $tesSync['keputusan_siswa_at'] = null;
                    }
                    $existingTes->update($tesSync);
                } elseif ($isPriorCourse) {
                    \App\Models\TesPenempatan::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'siswa_id' => $pendaftaran->siswa_id,
                        'owner_id' => $ownerId,
                        'level_id' => $kelas->level_id,
                        'jadwal_id' => $jadwalAwalId,
                        'jadwal_awal_id' => $jadwalAwalId,
                        'status_jadwal_awal' => $isInitialScheduleOffer ? 'Tersedia' : 'Belum Dibuka',
                        'keputusan_penempatan' => $isInitialScheduleOffer
                            ? 'Penawaran Konfirmasi Jadwal Awal Dikirim'
                            : 'Penawaran Jadwal Alternatif Dikirim',
                        'keputusan_siswa' => \App\Models\TesPenempatan::KEPUTUSAN_MENUNGGU,
                        'status_hasil' => \App\Models\TesPenempatan::STATUS_SUDAH_DINILAI,
                        'dinilai_at' => now(),
                    ]);
                }
            }

            if (!$pendaftaran->level_id) {
                $pendaftaran->level_id = $kelas->level_id;
            }
            // JANGAN menimpa jadwal_id (preferensi awal siswa) dan JANGAN tandai ditempatkan/wajib DP sebelum siswa konfirmasi!
            if (!$pendaftaran->jadwal_id) {
                $pendaftaran->jadwal_id = $jadwalAwalId;
            }
            if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $pendaftaran->kelas_id = null;
            }
            if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                $pendaftaran->penempatan_oleh_owner = false;
            }
            if (Schema::hasColumn('pendaftarans', 'penempatan_at')) {
                $pendaftaran->penempatan_at = null;
            }
            if (Schema::hasColumn('pendaftarans', 'nominal_dp')) {
                $pendaftaran->nominal_dp = $this->resolveNominalDp($jenisKelas, $kelas->level ? $kelas->level->nama_level : null);
            }
            $pendaftaran->status = 'Menunggu Konfirmasi Siswa';
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM;
                $batasJam = (int) (DB::table('aturan_pembukaan_kelas')
                    ->where('kode_aturan', 'BATAS_WAKTU_PILIHAN_JAM')
                    ->value('nilai_kondisi') ?? 48);
                $pendaftaran->batas_waktu_pilihan_at = now()->addHours(max(1, $batasJam));
                $pendaftaran->pengingat_pilihan_sent_at = null;
            }
            $pendaftaran->save();

            $this->createNotificationOnce(
                $pendaftaran->siswa_id,
                'Penempatan',
                $nextOrder > 1 ? 'Penawaran jadwal baru tersedia' : 'Penawaran penempatan kelas',
                'Owner IEC telah mengirimkan penawaran jadwal (' . ($kelas->level ? $kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level : 'Kelas') . ' — ' . ($kelas->jadwal ? $kelas->jadwal->deskripsi : '-') . '). Silakan berikan respons melalui menu Penawaran Jadwal.'
            );

            return $offer->fresh();
        });

        return $offer;
    }

    /**
     * Owner cancels or invalidates an active/unpaid schedule offer.
     * Prevents students from approving or paying DP for a cancelled/outdated offer.
     */
    public function cancelScheduleOfferByOwner(PenawaranJadwal $offer, ?string $alasan = null): PenawaranJadwal
    {
        return DB::transaction(function () use ($offer, $alasan) {
            $offer->refresh();
            $pendaftaran = $offer->pendaftaran;

            if (!$pendaftaran) {
                throw new InvalidArgumentException('Data pendaftaran untuk penawaran ini tidak ditemukan.');
            }

            $payLower = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            if (in_array($payLower, ['menunggu verifikasi', 'terverifikasi'], true)) {
                throw new InvalidArgumentException('Penawaran tidak dapat dibatalkan karena bukti pembayaran DP sedang diverifikasi atau sudah terverifikasi.');
            }

            if (in_array($offer->status_penawaran, [PenawaranJadwal::STATUS_DIBATALKAN, PenawaranJadwal::STATUS_DITUTUP], true)) {
                throw new InvalidArgumentException('Penawaran ini sudah dibatalkan atau ditutup sebelumnya.');
            }

            $update = [
                'status_penawaran' => PenawaranJadwal::STATUS_DIBATALKAN,
                'alasan_penolakan' => $alasan ? trim($alasan) : $offer->alasan_penolakan,
            ];
            if (Schema::hasColumn('penawaran_jadwals', 'closed_at')) {
                $update['closed_at'] = now();
            }
            $offer->update($update);

            $isPriorCourse = $this->resolveStudentTrack($pendaftaran) === self::JALUR_PERNAH_KURSUS;
            if (!$isPriorCourse) {
                $pendaftaran->level_id = null;
            }
            if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $pendaftaran->kelas_id = null;
            }
            if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                $pendaftaran->penempatan_oleh_owner = false;
            }
            if (Schema::hasColumn('pendaftarans', 'nominal_dp')) {
                $pendaftaran->nominal_dp = null;
            }
            if ($isPriorCourse && $pendaftaran->level_id) {
                $pendaftaran->status = 'Menunggu Penawaran Jadwal';
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER;
                    $pendaftaran->batas_waktu_pilihan_at = null;
                }
                if (Schema::hasTable('tes_penempatans')) {
                    \App\Models\TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->update([
                        'keputusan_siswa' => \App\Models\TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN,
                        'keputusan_siswa_at' => null,
                        'keputusan_penempatan' => 'Penawaran Dibatalkan Owner (Menunggu Penawaran Baru)',
                        'kelas_id' => null,
                        'status_hasil' => \App\Models\TesPenempatan::STATUS_SUDAH_DINILAI,
                    ]);
                }
            } else {
                $pendaftaran->status = 'Menunggu Keputusan Owner';
            }
            $pendaftaran->save();

            $this->createNotificationOnce(
                $pendaftaran->siswa_id,
                'Penempatan',
                'Penawaran kelas diperbarui oleh Owner',
                'Penawaran jadwal sebelumnya telah dibatalkan oleh Owner IEC. Silakan menunggu penawaran kelas terbaru.'
            );

            return $offer->fresh();
        });
    }

    /**
     * Student accepts the offered schedule -> proceeds to DP payment (NOT waiting list yet).
     * Strictly validates that the offer is active, latest, not cancelled, and class/schedule are still valid.
     */
    public function acceptScheduleOfferByStudent(PenawaranJadwal $offer): PenawaranJadwal
    {
        $savedOffer = DB::transaction(function () use ($offer) {
            $offer->refresh();

            if ($offer->status_penawaran === PenawaranJadwal::STATUS_DIBATALKAN) {
                throw new InvalidArgumentException('Penawaran kelas ini telah dibatalkan oleh Owner IEC dan tidak lagi berlaku.');
            }

            if ($offer->status_penawaran !== PenawaranJadwal::STATUS_MENUNGGU_RESPONS) {
                throw new InvalidArgumentException('Penawaran jadwal ini sudah direspons atau tidak lagi berlaku.');
            }

            $latestOffer = PenawaranJadwal::where('pendaftaran_id', $offer->pendaftaran_id)
                ->orderByDesc('urutan_penawaran')
                ->orderByDesc('id')
                ->first();

            if (!$latestOffer || (int) $latestOffer->id !== (int) $offer->id) {
                throw new InvalidArgumentException('Penawaran ini sudah digantikan oleh penawaran terbaru dari Owner IEC.');
            }

            $kelas = Kelas::with(['level', 'jadwal'])->find($offer->kelas_id);
            $offer->loadMissing('pendaftaran');
            if (!$kelas || !$kelas->jadwal_id) {
                throw new InvalidArgumentException('Kelas dan jadwal pada penawaran ini sudah tidak tersedia atau penuh. Hubungi Owner IEC untuk penawaran baru.');
            }
            $this->assertClassCompatibleWithStudentJenjang($kelas, $offer->pendaftaran, 'konfirmasi penawaran jadwal');
            if (!$this->isClassAcceptingStudents($kelas, $offer->pendaftaran?->jenjang_pendidikan)) {
                throw new InvalidArgumentException('Kelas dan jadwal pada penawaran ini sudah tidak tersedia atau penuh. Hubungi Owner IEC untuk penawaran baru.');
            }

            $offer->update([
                'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                'responded_at' => now(),
            ]);

            $pendaftaran = $offer->pendaftaran;
            if ($pendaftaran) {
                $existingTes = Schema::hasTable('tes_penempatans')
                    ? \App\Models\TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first()
                    : null;
                $jadwalAwalId = ($existingTes && $existingTes->jadwal_awal_id)
                    ? (int) $existingTes->jadwal_awal_id
                    : (int) ($pendaftaran->jadwal_id ?: $kelas->jadwal_id);

                $isInitialMatch = (int) $kelas->jadwal_id === (int) $jadwalAwalId;

                if (!$pendaftaran->level_id) {
                    $pendaftaran->level_id = $kelas->level_id;
                }
                $pendaftaran->jadwal_id = $kelas->jadwal_id;
                if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                    $pendaftaran->kelas_id = $kelas->id;
                }
                if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                    $pendaftaran->penempatan_oleh_owner = true;
                }
                if (Schema::hasColumn('pendaftarans', 'penempatan_at')) {
                    $pendaftaran->penempatan_at = now();
                }
                if (Schema::hasColumn('pendaftarans', 'nominal_dp') && $kelas->level) {
                    $pendaftaran->nominal_dp = $this->resolveNominalDp($kelas->level->jenis_kelas, $kelas->level->nama_level);
                }
                $pendaftaran->status = 'Menunggu Pembayaran DP';
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                    $pendaftaran->batas_waktu_pilihan_at = null;
                    if (Schema::hasColumn('pendaftarans', 'batas_waktu_dp_at')) {
                        $batasDpJam = (int) (DB::table('aturan_pembukaan_kelas')
                            ->where('kode_aturan', 'BATAS_WAKTU_DP_JAM')
                            ->value('nilai_kondisi') ?? 48);
                        $pendaftaran->batas_waktu_dp_at = now()->addHours(max(1, $batasDpJam));
                    }
                }
                $pendaftaran->save();

                if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                    WaitingList::where('pendaftaran_id', $pendaftaran->id)
                        ->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS)
                        ->delete();
                }

                // Simpan riwayat terpisah antara jadwal_awal_id dan jadwal_akhir_id
                if (Schema::hasTable('tes_penempatans') && Schema::hasColumn('tes_penempatans', 'keputusan_siswa')) {
                    \App\Models\TesPenempatan::updateOrCreate(
                        ['pendaftaran_id' => $pendaftaran->id],
                        [
                            'siswa_id' => $pendaftaran->siswa_id,
                            'level_id' => $pendaftaran->level_id,
                            'jadwal_id' => $kelas->jadwal_id,
                            'jadwal_awal_id' => $jadwalAwalId,
                            'jadwal_akhir_id' => $kelas->jadwal_id,
                            'kelas_id' => $kelas->id,
                            'keputusan_penempatan' => $isInitialMatch
                                ? 'Jadwal Pilihan Awal Dikonfirmasi Siswa'
                                : 'Jadwal Alternatif Disetujui Siswa',
                            'keputusan_siswa' => $isInitialMatch
                                ? \App\Models\TesPenempatan::KEPUTUSAN_OTOMATIS_TERSEDIA
                                : \App\Models\TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF,
                            'keputusan_siswa_at' => now(),
                            'status_hasil' => \App\Models\TesPenempatan::STATUS_SELESAI_PENEMPATAN,
                        ]
                    );
                }
            }

            if ($pendaftaran) {
                Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
            }

            return $offer->fresh();
        });

        // Kirim notifikasi WA tagihan DP (batas 48 jam) setelah persetujuan siswa tersimpan
        try {
            $freshP = $offer->pendaftaran ? $offer->pendaftaran->fresh() : null;
            if ($freshP) {
                app(WhatsAppService::class)->queueDpPaymentNotification($freshP);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal mengirim notifikasi WA DP setelah persetujuan penawaran', [
                'penawaran_id' => $offer->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $savedOffer;
    }

    /**
     * Student rejects the offered schedule with mandatory reason and optional alternative schedule.
     * Does NOT proceed to DP payment or waiting list.
     */
    public function rejectScheduleOfferByStudent(
        PenawaranJadwal $offer,
        string $alasan,
        ?string $alternatifHari = null,
        ?string $alternatifWaktu = null
    ): PenawaranJadwal {
        if ($offer->status_penawaran !== PenawaranJadwal::STATUS_MENUNGGU_RESPONS) {
            throw new InvalidArgumentException('Penawaran jadwal ini sudah direspons sebelumnya.');
        }

        $alasanClean = trim($alasan);
        if ($alasanClean === '') {
            throw new InvalidArgumentException('Alasan ketidaksesuaian jadwal wajib diisi.');
        }

        $isThirdOffer = (int) $offer->urutan_penawaran >= PenawaranJadwal::MAX_OFFERS;
        $now = now();

        $updateData = [
            'status_penawaran' => $isThirdOffer
                ? PenawaranJadwal::STATUS_DITUTUP
                : PenawaranJadwal::STATUS_TIDAK_SESUAI,
            'status_pengajuan' => $isThirdOffer
                ? PenawaranJadwal::PENGAJUAN_DITUTUP
                : PenawaranJadwal::PENGAJUAN_MENUNGGU_OWNER,
            'alasan_penolakan' => $alasanClean,
            'alternatif_hari' => $alternatifHari ? trim($alternatifHari) : null,
            'alternatif_waktu' => $alternatifWaktu ? trim($alternatifWaktu) : null,
            'responded_at' => $now,
        ];

        if ($isThirdOffer && Schema::hasColumn('penawaran_jadwals', 'closed_at')) {
            $updateData['closed_at'] = $now;
        }

        $offer->update($updateData);

        $pendaftaran = $offer->pendaftaran;
        if ($pendaftaran) {
            $pendaftaran->status = $isThirdOffer
                ? PenawaranJadwal::STATUS_DITUTUP
                : PenawaranJadwal::STATUS_TIDAK_SESUAI;
            $pendaftaran->save();
            Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
        }

        return $offer->fresh();
    }

    /**
     * Creates a brand-new registration after a previous registration was closed
     * due to reaching the 3-offer limit. Preserves all previous history cleanly.
     */
    public function createReRegistrationAfterClosedOffers(Pendaftaran $closedPendaftaran, ?int $newJadwalId = null): Pendaftaran
    {
        if ($closedPendaftaran->status !== PenawaranJadwal::STATUS_DITUTUP) {
            throw new InvalidArgumentException('Pendaftaran ulang hanya tersedia apabila proses penawaran sebelumnya sudah ditutup.');
        }

        $data = [
            'siswa_id' => $closedPendaftaran->siswa_id,
            'jenjang_pendidikan' => $closedPendaftaran->jenjang_pendidikan,
            'riwayat_kursus' => $closedPendaftaran->riwayat_kursus,
            'level_id' => null,
            'jadwal_id' => $newJadwalId ?: $closedPendaftaran->jadwal_id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ];

        if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
            $data['kelas_id'] = null;
            $data['penempatan_oleh_owner'] = false;
            $data['status_pembayaran'] = 'Belum Bayar';
        }

        return Pendaftaran::create($data);
    }

    /**
     * Strict backend gate ensuring DP payment is ONLY permitted when:
     * 1) Owner has determined/offered class placement,
     * 2) If an offer exists, the latest offer is explicitly approved by the student (not pending/rejected/cancelled/closed),
     * 3) The approved class & schedule are still valid and match the registration.
     */
    public function isOptionBConfirmedForPreOpeningDp(Pendaftaran $pendaftaran): bool
    {
        if (
            !Schema::hasColumn('pendaftarans', 'periode_pembukaan_id')
            || !Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_status')
        ) {
            return false;
        }

        return $pendaftaran->periode_pembukaan_id !== null
            && $pendaftaran->konfirmasi_pembukaan_status === 'berminat'
            && $pendaftaran->level_id !== null
            && $pendaftaran->jadwal_id !== null;
    }

    public function isEligibleForOfficialWaitingList(Pendaftaran $pendaftaran): bool
    {
        return $this->hasOwnerPlacement($pendaftaran) || $this->isOptionBConfirmedForPreOpeningDp($pendaftaran);
    }

    public function assertEligibleForDpPayment(Pendaftaran $pendaftaran): void
    {
        $pendaftaran->refresh();
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');
        $isOptionBConfirmed = $this->isOptionBConfirmedForPreOpeningDp($pendaftaran);

        if (Schema::hasColumn('pendaftarans', 'status_alur')) {
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN) {
                throw new InvalidArgumentException('Silakan konfirmasi kesediaan Anda mengikuti kelas yang dibuka di Dashboard Siswa terlebih dahulu sebelum melakukan pembayaran DP.');
            }
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN) {
                throw new InvalidArgumentException('Anda telah memilih untuk tidak melanjutkan tawaran pembukaan kelas ini sehingga pembayaran DP tidak diperlukan.');
            }
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_KEDALUWARSA) {
                throw new InvalidArgumentException('Batas waktu konfirmasi atau pembayaran DP 48 jam telah berakhir (kedaluwarsa). Hubungi Admin atau tunggu perpanjangan periode oleh Owner IEC.');
            }
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA) {
                throw new InvalidArgumentException('Pendaftaran ini sudah dibatalkan oleh siswa sehingga pembayaran DP tidak dapat dilakukan.');
            }
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS) {
                throw new InvalidArgumentException('Kelas pilihan Anda belum dibuka sehingga Anda belum perlu membayar DP.');
            }
        }

        if ($hasEligibilityCols && !$isOptionBConfirmed && (!$pendaftaran->penempatan_oleh_owner || !$pendaftaran->kelas_id || !$pendaftaran->level_id)) {
            throw new InvalidArgumentException('Pembayaran DP belum dapat dilakukan karena Owner IEC belum memberikan penawaran kelas dan jadwal.');
        }

        if (!$hasEligibilityCols && !$pendaftaran->level_id) {
            throw new InvalidArgumentException('Pembayaran DP belum dapat dilakukan sebelum Owner IEC menetapkan kelas Anda.');
        }

        // Untuk Opsi B pra-pembukaan: cek masa berlaku periode konfirmasi & pembayaran 48 jam
        if ($isOptionBConfirmed && !$this->isPaymentVerified($pendaftaran)) {
            $deadline = $pendaftaran->batas_waktu_dp_at;
            if (!$deadline && Schema::hasTable('periode_pembukaan_kelas') && $pendaftaran->periode_pembukaan_id) {
                $periode = \App\Models\PeriodePembukaanKelas::find($pendaftaran->periode_pembukaan_id);
                $deadline = $periode?->batas_akhir_at;
            }
            if ($deadline && now()->gt($deadline)) {
                throw new InvalidArgumentException('Periode konfirmasi dan pembayaran DP 48 jam telah berakhir pada ' . $deadline->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA.');
            }
        }

        if (!$isOptionBConfirmed && Schema::hasTable('penawaran_jadwals')) {
            $latestOffer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                ->orderByDesc('urutan_penawaran')
                ->orderByDesc('id')
                ->first();

            if ($latestOffer) {
                if ($latestOffer->status_penawaran === PenawaranJadwal::STATUS_DIBATALKAN) {
                    throw new InvalidArgumentException('Penawaran kelas sebelumnya telah dibatalkan oleh Owner IEC. Pembayaran DP ditolak.');
                }
                if ($latestOffer->status_penawaran === PenawaranJadwal::STATUS_MENUNGGU_RESPONS) {
                    throw new InvalidArgumentException('Anda wajib menyetujui penawaran kelas dari Owner terlebih dahulu sebelum melakukan pembayaran DP.');
                }
                if ($latestOffer->status_penawaran !== PenawaranJadwal::STATUS_DITERIMA) {
                    throw new InvalidArgumentException('Penawaran kelas belum disetujui atau sudah tidak berlaku. Pembayaran DP tidak diizinkan.');
                }
                if ($pendaftaran->kelas_id && (int) $latestOffer->kelas_id !== (int) $pendaftaran->kelas_id) {
                    throw new InvalidArgumentException('Data kelas pada penawaran yang disetujui sudah berubah. Silakan periksa penawaran terbaru dari Owner.');
                }
            }
        }

        if ($pendaftaran->kelas_id) {
            $kelas = Kelas::with(['level', 'jadwal'])->find($pendaftaran->kelas_id);
            if (!$kelas || !$kelas->jadwal_id || !$kelas->level_id) {
                throw new InvalidArgumentException('Data kelas atau jadwal yang disetujui sudah tidak valid. Hubungi Admin/Owner IEC.');
            }
            $this->assertClassCompatibleWithStudentJenjang($kelas, $pendaftaran, 'pembayaran DP');

            // Kasus tepi: kelompok dibuka lalu ditutup kembali sebelum siswa sempat membayar DP
            $isAlreadyVerifiedDp = $this->isPaymentVerified($pendaftaran);
            if (
                !$isAlreadyVerifiedDp
                && ($this->resolveAdmissionStatus($kelas) === 'Ditutup' || $this->resolveClassStatus($kelas) === 'Selesai')
            ) {
                throw new InvalidArgumentException('Kelompok kelas tujuan sudah ditutup kembali sebelum pembayaran DP diterima. Hubungi Admin IEC atau pilih jadwal aktif lain.');
            }
        }
    }

    /**
     * Student chooses payment method (QRIS or Tunai) before uploading proof.
     */
    public function selectPaymentMethod(Pendaftaran $pendaftaran, string $metode): Pendaftaran
    {
        if (!in_array($metode, ['QRIS', 'Tunai'], true)) {
            throw new InvalidArgumentException('Metode pembayaran yang tersedia hanya QRIS atau Tunai.');
        }

        return DB::transaction(function () use ($pendaftaran, $metode) {
            $this->assertEligibleForDpPayment($pendaftaran);

            $currentPayStatus = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            if (in_array($currentPayStatus, ['menunggu verifikasi', 'terverifikasi'], true)) {
                throw new InvalidArgumentException('Metode pembayaran tidak dapat diubah saat pembayaran sedang diverifikasi atau sudah terverifikasi.');
            }

            if (Schema::hasColumn('pendaftarans', 'metode_pembayaran')) {
                $pendaftaran->metode_pembayaran = $metode;
            }
            if (Schema::hasColumn('pendaftarans', 'status_pembayaran') && empty($pendaftaran->bukti_pembayaran)) {
                $pendaftaran->status_pembayaran = 'Menunggu Bukti Pembayaran';
            }
            $pendaftaran->status = 'Menunggu Pembayaran DP';
            $pendaftaran->save();

            return $pendaftaran->fresh();
        });
    }

    /**
     * Resolve official IEC one-time registration fee (Biaya Pendaftaran) from server config.
     */
    public function resolveBiayaPendaftaran(?string $jenisKelas): ?int
    {
        if (!$jenisKelas) {
            return null;
        }

        $programs = config('iec_payment.programs', []);
        if (isset($programs[$jenisKelas]['biaya_pendaftaran'])) {
            return (int) $programs[$jenisKelas]['biaya_pendaftaran'];
        }

        return $this->resolveNominalDp($jenisKelas);
    }

    /**
     * Resolve official IEC monthly course fee (Biaya Kursus Bulanan) from server config.
     */
    public function resolveBiayaKursusBulanan(?string $jenisKelas): ?int
    {
        if (!$jenisKelas) {
            return null;
        }

        $programs = config('iec_payment.programs', []);
        if (isset($programs[$jenisKelas]['biaya_kursus'])) {
            return (int) $programs[$jenisKelas]['biaya_kursus'];
        }

        return null;
    }

    /**
     * Resolve initial registration billing amount (Biaya Pendaftaran, dibayar 1x di awal).
     * Biaya kursus bulanan ditagihkan terpisah setiap bulan.
     */
    public function resolveTotalBiayaKursus(?string $jenisKelas): ?int
    {
        return $this->resolveBiayaPendaftaran($jenisKelas);
    }

    /**
     * Computes authoritative payment ledger summary from database for a registration.
     * Tagihan awal hanya Biaya Pendaftaran (sekali di awal); Kursus Bulanan ditagihkan terpisah.
     */
    public function getPaymentSummary(Pendaftaran $pendaftaran): array
    {
        $pendaftaran->loadMissing(['level', 'kelas.level']);
        $lvl = ($pendaftaran->kelas && $pendaftaran->kelas->level)
            ? $pendaftaran->kelas->level
            : $pendaftaran->level;
        $jenisKelas = $lvl ? $lvl->jenis_kelas : null;
        $namaLevel = $lvl ? $lvl->nama_level : null;

        $biayaPendaftaran = $this->resolveBiayaPendaftaran($jenisKelas)
            ?? (Schema::hasColumn('pendaftarans', 'nominal_dp') && $pendaftaran->nominal_dp ? (int) $pendaftaran->nominal_dp : 0);
        $biayaKursusBulanan = $this->resolveBiayaKursusBulanan($jenisKelas) ?? 0;

        // Tagihan awal = Biaya Pendaftaran saja (tidak digabung dengan kursus bulanan)
        $totalBiaya = $biayaPendaftaran;
        $nominalDp = $biayaPendaftaran;

        $hasTxTable = Schema::hasTable('pembayaran_transaksis');
        $transactions = $hasTxTable
            ? PembayaranTransaksi::with(['verifier', 'adminReviewer'])
                ->where('pendaftaran_id', $pendaftaran->id)
                ->orderBy('id')
                ->get()
            : collect();

        $monthlyVerifiedCount = 0;
        $monthlyVerifiedTotal = 0;
        $pendaftaranVerifiedTotal = 0;

        if ($transactions->isNotEmpty()) {
            $verifiedTxs = $transactions->where('status', PembayaranTransaksi::STATUS_TERVERIFIKASI);
            $verifiedTotal = (int) $verifiedTxs->sum('nominal');
            $pendingTx = $transactions->first(fn (PembayaranTransaksi $t) => in_array($t->status, PembayaranTransaksi::PENDING_STATUSES, true));
            $latestTx = $transactions->last();

            $regVerifiedTxs = $verifiedTxs->filter(fn (PembayaranTransaksi $t) => PembayaranTransaksi::isRegistrationType($t->jenis_pembayaran));
            $monthlyVerifiedTxs = $verifiedTxs->filter(fn (PembayaranTransaksi $t) => PembayaranTransaksi::isMonthlyType($t->jenis_pembayaran));

            $hasVerifiedDp = $regVerifiedTxs->isNotEmpty();
            $pendaftaranVerifiedTotal = (int) $regVerifiedTxs->sum('nominal');
            $monthlyVerifiedCount = $monthlyVerifiedTxs->count();
            $monthlyVerifiedTotal = (int) $monthlyVerifiedTxs->sum('nominal');
        } else {
            // Backwards compatibility for legacy records without pembayaran_transaksis rows
            $rawPayLower = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            $hasVerifiedDp = $rawPayLower === 'terverifikasi';
            $verifiedTotal = $hasVerifiedDp ? $biayaPendaftaran : 0;
            $pendaftaranVerifiedTotal = $verifiedTotal;
            $pendingTx = null;
            $latestTx = null;
        }

        // Sisa tagihan pendaftaran awal (0 jika Pendaftaran sudah terverifikasi)
        $sisaTagihan = $hasVerifiedDp ? 0 : max(0, $biayaPendaftaran - $pendaftaranVerifiedTotal);
        $isLunas = $biayaPendaftaran > 0 && $hasVerifiedDp;

        if ($pendingTx) {
            if ($pendingTx->status === PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER) {
                $statusTagihan = PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER;
            } else {
                $statusTagihan = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
            }
        } elseif ($latestTx && $latestTx->status === PembayaranTransaksi::STATUS_PERLU_PERBAIKAN) {
            $statusTagihan = 'Perlu Perbaikan';
        } elseif ($hasVerifiedDp) {
            $statusTagihan = 'Pendaftaran Terverifikasi';
        } else {
            $rawPayLower = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            if ($rawPayLower === 'menunggu konfirmasi owner') {
                $statusTagihan = PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER;
            } elseif (in_array($rawPayLower, ['menunggu pemeriksaan admin', 'menunggu verifikasi'], true)) {
                $statusTagihan = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
            } elseif ($rawPayLower === 'perlu perbaikan') {
                $statusTagihan = 'Perlu Perbaikan';
            } else {
                $statusTagihan = 'Menunggu Pembayaran';
            }
        }

        return [
            'biaya_pendaftaran' => $biayaPendaftaran,
            'biaya_kursus_bulanan' => $biayaKursusBulanan,
            'total_biaya' => $totalBiaya,
            'nominal_dp' => $nominalDp,
            'total_terverifikasi' => $verifiedTotal,
            'pendaftaran_terverifikasi' => $pendaftaranVerifiedTotal,
            'monthly_verified_count' => $monthlyVerifiedCount,
            'monthly_verified_total' => $monthlyVerifiedTotal,
            'sisa_tagihan' => $sisaTagihan,
            'has_verified_dp' => $hasVerifiedDp,
            'has_verified_pendaftaran' => $hasVerifiedDp,
            'is_lunas' => $isLunas,
            'has_pending_tx' => $pendingTx !== null,
            'pending_tx' => $pendingTx,
            'latest_tx' => $latestTx,
            'status_tagihan' => $statusTagihan,
            'transactions' => $transactions,
        ];
    }

    /**
     * Student uploads manual payment proof (Pendaftaran or Kursus Bulanan) via QRIS or Tunai.
     * Nominal is ALWAYS computed and validated server-side against official IEC catalog fees.
     */
    public function submitPaymentProof(
        Pendaftaran $pendaftaran,
        string $buktiPath,
        string $metode = 'Tunai',
        string $jenisPembayaran = PembayaranTransaksi::JENIS_PENDAFTARAN
    ): Pendaftaran {
        if (!in_array($metode, ['QRIS', 'Tunai'], true)) {
            throw new InvalidArgumentException('Metode pembayaran yang tersedia hanya QRIS atau Tunai.');
        }

        $allowedJenis = [
            PembayaranTransaksi::JENIS_PENDAFTARAN,
            PembayaranTransaksi::JENIS_KURSUS_BULANAN,
            PembayaranTransaksi::JENIS_DP,
            PembayaranTransaksi::JENIS_PELUNASAN,
            PembayaranTransaksi::JENIS_LUNAS,
        ];
        if (!in_array($jenisPembayaran, $allowedJenis, true)) {
            throw new InvalidArgumentException('Jenis pembayaran tidak valid. Pilih Pendaftaran atau Kursus Bulanan.');
        }

        return DB::transaction(function () use ($pendaftaran, $buktiPath, $metode, $jenisPembayaran) {
            $isMonthlyRequest = PembayaranTransaksi::isMonthlyType($jenisPembayaran);

            if (!$isMonthlyRequest) {
                $this->assertEligibleForDpPayment($pendaftaran);
            }

            $summary = $this->getPaymentSummary($pendaftaran);

            if ($summary['has_pending_tx']) {
                throw new InvalidArgumentException('Masih terdapat transaksi pembayaran yang menunggu verifikasi Admin. Tidak dapat mengirim transaksi ganda.');
            }

            // Legacy check when pembayaran_transaksis has no rows yet
            $currentPayStatus = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            if ($summary['transactions']->isEmpty() && $currentPayStatus === 'menunggu verifikasi') {
                throw new InvalidArgumentException('Bukti pembayaran sudah dikirim dan tidak dapat dikirim ulang saat ini.');
            }

            if ($isMonthlyRequest) {
                if (!$summary['has_verified_dp']) {
                    throw new InvalidArgumentException('Pembayaran Kursus Bulanan hanya tersedia setelah Biaya Pendaftaran diverifikasi Admin.');
                }
                $nominal = (int) $summary['biaya_kursus_bulanan'];
                if ($nominal <= 0) {
                    throw new InvalidArgumentException('Tarif Kursus Bulanan untuk kategori kelas Anda belum tersedia.');
                }
            } else {
                if ($summary['has_verified_dp']) {
                    throw new InvalidArgumentException('Biaya Pendaftaran Anda sudah terverifikasi (dibayar satu kali di awal). Silakan pilih Kursus Bulanan untuk pembayaran bulan berjalan.');
                }
                if ($jenisPembayaran === PembayaranTransaksi::JENIS_LUNAS) {
                    $nominal = (int) $summary['biaya_pendaftaran'] + (int) $summary['biaya_kursus_bulanan'];
                } else {
                    $nominal = (int) $summary['biaya_pendaftaran'];
                }
                if ($nominal <= 0) {
                    throw new InvalidArgumentException('Nominal Biaya Pendaftaran tidak valid.');
                }
            }

            $createdTx = null;
            if (Schema::hasTable('pembayaran_transaksis')) {
                $txPayload = [
                    'pendaftaran_id' => $pendaftaran->id,
                    'jenis_pembayaran' => $jenisPembayaran,
                    'metode_pembayaran' => $metode,
                    'nominal' => $nominal,
                    'bukti_pembayaran' => $buktiPath,
                    'status' => PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
                ];
                if (Schema::hasColumn('pembayaran_transaksis', 'tanggal_bayar')) {
                    $txPayload['tanggal_bayar'] = now();
                }
                $createdTx = PembayaranTransaksi::create($txPayload);
            }

            $previousPayStatus = $pendaftaran->status_pembayaran ?? 'Menunggu Pembayaran';
            if (!$summary['has_verified_dp']) {
                $pendaftaran->bukti_pembayaran = $buktiPath;
                $pendaftaran->catatan_pembayaran = null;
                $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
                $pendaftaran->status = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP;
                    $pendaftaran->batas_waktu_dp_at = null;
                }
                if (Schema::hasColumn('pendaftarans', 'metode_pembayaran')) {
                    $pendaftaran->metode_pembayaran = $metode;
                }
                if (Schema::hasColumn('pendaftarans', 'nominal_dp')) {
                    $pendaftaran->nominal_dp = (int) $summary['biaya_pendaftaran'];
                }
                $pendaftaran->save();
            }

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $createdTx?->id,
                    'status_sebelumnya' => $previousPayStatus,
                    'status_baru' => PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
                    'catatan' => 'Siswa mengunggah bukti pembayaran ' . $jenisPembayaran . ' (' . $metode . ').',
                    'changed_by' => auth()->id(),
                    'changed_at' => now(),
                ]);
            }

            return $pendaftaran->fresh();
        });
    }

    /**
     * Pemeriksaan & Verifikasi Final Pembayaran oleh Admin (kompatibilitas alias).
     * Tidak lagi meneruskan ke tahapan wajib "Menunggu Konfirmasi Owner".
     * - $isValid = true  -> status langsung menjadi "Terverifikasi" oleh Admin.
     * - $isValid = false -> status menjadi "Perlu Perbaikan" (WAJIB isi alasan perbaikan).
     */
    public function reviewPaymentByAdmin(
        Pendaftaran $pendaftaran,
        bool $isValid,
        ?string $catatan,
        int $adminUserId,
        ?int $transaksiId = null
    ): Pendaftaran {
        $cleanNote = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;
        if (!$isValid && ($cleanNote === null || mb_strlen($cleanNote) < 5)) {
            throw new InvalidArgumentException('Alasan perbaikan wajib diisi (minimal 5 karakter) apabila meminta perbaikan bukti pembayaran.');
        }

        return $this->verifyPaymentByAdmin($pendaftaran, $isValid, $cleanNote, $adminUserId, $transaksiId);
    }

    /**
     * TAHAP 3 — Konfirmasi Akhir Penerimaan Dana oleh Owner:
     * - $keputusan = 'konfirmasi'       -> Dana diterima di rekening/merchant resmi -> status Terverifikasi.
     * - $keputusan = 'tahan'            -> Dana belum diterima -> tahan konfirmasi (tetap Menunggu Konfirmasi Owner + catatan internal wajib).
     * - $keputusan = 'kembalikan_admin' -> Dana tidak sesuai -> kembalikan ke Admin (Menunggu Pemeriksaan Admin + catatan internal wajib).
     */
    public function confirmPaymentByOwner(
        Pendaftaran $pendaftaran,
        string $keputusan,
        ?string $catatanInternal,
        int $ownerUserId,
        ?int $transaksiId = null
    ): Pendaftaran {
        if (!in_array($keputusan, ['konfirmasi', 'tahan', 'kembalikan_admin', 'tolak'], true)) {
            throw new InvalidArgumentException('Keputusan konfirmasi Owner tidak valid.');
        }

        $cleanNote = ($catatanInternal !== null && trim($catatanInternal) !== '') ? trim($catatanInternal) : null;
        if (in_array($keputusan, ['tahan', 'kembalikan_admin', 'tolak'], true) && ($cleanNote === null || mb_strlen($cleanNote) < 5)) {
            throw new InvalidArgumentException('Alasan / catatan wajib diisi (minimal 5 karakter) apabila menolak, menahan, atau mengembalikan pembayaran.');
        }

        return DB::transaction(function () use ($pendaftaran, $keputusan, $cleanNote, $ownerUserId, $transaksiId) {
            $pendaftaran = Pendaftaran::where('id', $pendaftaran->id)->lockForUpdate()->firstOrFail();

            $targetTx = null;
            if (Schema::hasTable('pembayaran_transaksis')) {
                $txQuery = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->lockForUpdate();
                $targetTx = $transaksiId
                    ? (clone $txQuery)->where('id', $transaksiId)->first()
                    : (clone $txQuery)->where('status', PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER)->latest('id')->first();

                if ($transaksiId && !$targetTx) {
                    throw new InvalidArgumentException('Transaksi pembayaran tidak ditemukan untuk pendaftaran ini.');
                }

                if (!$targetTx) {
                    throw new InvalidArgumentException('Tidak ada transaksi berstatus Menunggu Konfirmasi Owner. Pastikan transaksi telah diperiksa oleh Admin terlebih dahulu.');
                }

                if ($targetTx->status === PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN) {
                    throw new InvalidArgumentException('Transaksi ini belum melewati pemeriksaan administratif Admin dan belum dapat dikonfirmasi oleh Owner.');
                }

                if ($targetTx->status !== PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER) {
                    throw new InvalidArgumentException('Transaksi ini berstatus ' . $targetTx->status . ' dan tidak dapat diproses ulang.');
                }
            }

            $hasOwnerNoteCol = Schema::hasTable('pembayaran_transaksis') && Schema::hasColumn('pembayaran_transaksis', 'owner_internal_note');

            if ($keputusan === 'tahan') {
                if ($targetTx && $hasOwnerNoteCol) {
                    $targetTx->update(['owner_internal_note' => $cleanNote]);
                }

                if (Schema::hasTable('pembayaran_status_histories')) {
                    PembayaranStatusHistory::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'pembayaran_transaksi_id' => $targetTx?->id,
                        'status_sebelumnya' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
                        'status_baru' => 'Ditahan Owner',
                        'catatan' => $cleanNote,
                        'changed_by' => $ownerUserId,
                        'changed_at' => now(),
                    ]);
                }

                return $pendaftaran->fresh();
            }

            if ($keputusan === 'tolak') {
                if ($targetTx) {
                    $txUpdate = [
                        'status' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => $cleanNote,
                    ];
                    if ($hasOwnerNoteCol) {
                        $txUpdate['owner_internal_note'] = $cleanNote;
                    }
                    $targetTx->update($txUpdate);
                }

                $summaryAfter = $this->getPaymentSummary($pendaftaran->fresh());
                $pendaftaran->catatan_pembayaran = $cleanNote;
                if (!$summaryAfter['has_verified_dp']) {
                    $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_PERLU_PERBAIKAN;
                    $pendaftaran->verified_at = null;
                    $pendaftaran->status = 'Perlu Perbaikan Pembayaran';
                    if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                        $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                    }
                }
                $pendaftaran->save();

                if (Schema::hasTable('pembayaran_status_histories')) {
                    PembayaranStatusHistory::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'pembayaran_transaksi_id' => $targetTx?->id,
                        'status_sebelumnya' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
                        'status_baru' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => 'Ditolak Owner: ' . $cleanNote,
                        'changed_by' => $ownerUserId,
                        'changed_at' => now(),
                    ]);
                }

                $this->createNotificationOnce(
                    $pendaftaran->siswa_id,
                    'Pendaftaran',
                    'Pembayaran Ditolak — Perlu Perbaikan',
                    'Pembayaran Anda ditolak oleh Owner IEC dengan alasan: ' . $cleanNote . '. Silakan unggah ulang bukti pembayaran yang sesuai.'
                );

                return $pendaftaran->fresh();
            }

            if ($keputusan === 'kembalikan_admin') {
                if ($targetTx) {
                    $txUpdate = ['status' => PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN];
                    if ($hasOwnerNoteCol) {
                        $txUpdate['owner_internal_note'] = $cleanNote;
                    }
                    $targetTx->update($txUpdate);
                }

                $summaryAfter = $this->getPaymentSummary($pendaftaran->fresh());
                if (!$summaryAfter['has_verified_dp']) {
                    $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
                    $pendaftaran->status = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
                }
                $pendaftaran->save();

                if (Schema::hasTable('pembayaran_status_histories')) {
                    PembayaranStatusHistory::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'pembayaran_transaksi_id' => $targetTx?->id,
                        'status_sebelumnya' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
                        'status_baru' => PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
                        'catatan' => 'Dikembalikan Owner ke Admin: ' . $cleanNote,
                        'changed_by' => $ownerUserId,
                        'changed_at' => now(),
                    ]);
                }

                return $pendaftaran->fresh();
            }

            // Konfirmasi Akhir Penerimaan Dana -> Terverifikasi
            if ($targetTx) {
                $txUpdate = [
                    'status' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                    'verified_by' => $ownerUserId,
                    'verified_at' => now(),
                ];
                if ($hasOwnerNoteCol && $cleanNote !== null) {
                    $txUpdate['owner_internal_note'] = $cleanNote;
                }
                $targetTx->update($txUpdate);
            }

            $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_TERVERIFIKASI;
            $pendaftaran->verified_at = now();
            if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                $pendaftaran->verified_by = $ownerUserId;
            }

            $summaryAfterVerify = $this->getPaymentSummary($pendaftaran->fresh());

            if (!$this->hasOwnerPlacement($pendaftaran)) {
                $pendaftaran->status = 'Pembayaran Terverifikasi';
            } else {
                $pendaftaran->status = 'Menunggu dalam Waiting List';
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_WAITING_LIST;
                    $pendaftaran->batas_waktu_dp_at = null;
                }
            }
            $pendaftaran->save();

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $targetTx?->id,
                    'status_sebelumnya' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
                    'status_baru' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                    'catatan' => $cleanNote ?: 'Dana dikonfirmasi diterima oleh Owner IEC.',
                    'changed_by' => $ownerUserId,
                    'changed_at' => now(),
                ]);
            }

            $verifyMsg = $summaryAfterVerify['is_lunas']
                ? 'Pembayaran Anda telah dikonfirmasi diterima oleh Owner IEC. Status tagihan Anda kini Lunas.'
                : 'Pembayaran DP Anda telah dikonfirmasi diterima oleh Owner IEC.';

            $this->createNotificationOnce(
                $pendaftaran->siswa_id,
                'Pendaftaran',
                $summaryAfterVerify['is_lunas'] ? 'Pembayaran Lunas Terverifikasi' : 'Pembayaran DP Terverifikasi',
                $verifyMsg
            );

            $this->tryEnrollWaitingList($pendaftaran->fresh());

            return $pendaftaran->fresh();
        });
    }

    /**
     * Owner verifies a payment transaction (DP, Lunas, or Pelunasan) with anti-double-verification lock
     * and full status history audit logging.
     */
    public function verifyPaymentByOwner(
        Pendaftaran $pendaftaran,
        bool $isValid,
        ?string $catatan = null,
        ?int $verifierUserId = null,
        ?int $transaksiId = null
    ): Pendaftaran {
        return $this->verifyPaymentByAdmin($pendaftaran, $isValid, $catatan, $verifierUserId, $transaksiId);
    }

    /**
     * Verifies a payment transaction (DP, Lunas, or Pelunasan) and updates ledger, status history, & waiting list status.
     * Protected with row locks against double verification and repeated processing.
     */
    public function verifyPaymentByAdmin(
        Pendaftaran $pendaftaran,
        bool $isValid,
        ?string $catatan = null,
        ?int $adminUserId = null,
        ?int $transaksiId = null,
        ?string $referensiTransaksi = null,
        ?string $tanggalBayar = null
    ): Pendaftaran {
        return DB::transaction(function () use ($pendaftaran, $isValid, $catatan, $adminUserId, $transaksiId, $referensiTransaksi, $tanggalBayar) {
            $pendaftaran = Pendaftaran::where('id', $pendaftaran->id)->lockForUpdate()->firstOrFail();
            $previousPayStatus = $pendaftaran->status_pembayaran ?? 'Belum Bayar';

            $targetTx = null;
            if (Schema::hasTable('pembayaran_transaksis')) {
                $txQuery = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->lockForUpdate();
                $targetTx = $transaksiId
                    ? (clone $txQuery)->where('id', $transaksiId)->first()
                    : (clone $txQuery)->whereIn('status', PembayaranTransaksi::PENDING_STATUSES)->latest('id')->first();

                if ($transaksiId && !$targetTx) {
                    throw new InvalidArgumentException('Transaksi pembayaran tidak ditemukan untuk pendaftaran ini.');
                }

                if ($targetTx && !in_array($targetTx->status, PembayaranTransaksi::PENDING_STATUSES, true)) {
                    throw new InvalidArgumentException('Transaksi pembayaran ini sudah diproses sebelumnya (' . $targetTx->status . ') dan tidak dapat diverifikasi ulang.');
                }

                if (!$targetTx && PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->exists()) {
                    throw new InvalidArgumentException('Tidak ada transaksi berstatus Menunggu Verifikasi yang dapat diproses (mencegah verifikasi ganda).');
                }
            } else {
                $lowerPrev = mb_strtolower(trim((string) $previousPayStatus));
                if (in_array($lowerPrev, ['terverifikasi', 'perlu perbaikan'], true)) {
                    throw new InvalidArgumentException('Status pembayaran pendaftaran ini sudah diproses sebelumnya (' . $previousPayStatus . ') dan tidak dapat diproses ulang.');
                }
            }

            $cleanNote = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;
            $hasAdminCols = Schema::hasTable('pembayaran_transaksis') && Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_by');

            if (!$isValid) {
                $txPrevStatus = $targetTx ? $targetTx->status : $previousPayStatus;
                if ($targetTx) {
                    $txUpdate = [
                        'status' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => $cleanNote,
                        'verified_by' => null,
                        'verified_at' => null,
                    ];
                    if ($hasAdminCols) {
                        $txUpdate['admin_reviewed_by'] = $adminUserId;
                        $txUpdate['admin_reviewed_at'] = now();
                        $txUpdate['admin_review_note'] = $cleanNote;
                    }
                    $targetTx->update($txUpdate);
                }

                $summaryAfterReject = $this->getPaymentSummary($pendaftaran->fresh());
                $pendaftaran->catatan_pembayaran = $cleanNote;

                // Jika DP sebelumnya sudah terverifikasi (yang ditolak adalah pelunasan), JANGAN batalkan status verifikasi DP.
                // Untuk keputusan 'perbaikan', JANGAN mencatat verified_by / verified_at sebagai terverifikasi.
                if (!$summaryAfterReject['has_verified_dp']) {
                    $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_PERLU_PERBAIKAN;
                    $pendaftaran->verified_at = null;
                    if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                        $pendaftaran->verified_by = null;
                    }
                    $pendaftaran->status = 'Perlu Perbaikan Pembayaran';
                    if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                        $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                    }
                }
                $pendaftaran->save();

                if (Schema::hasTable('pembayaran_status_histories')) {
                    PembayaranStatusHistory::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'pembayaran_transaksi_id' => $targetTx?->id,
                        'status_sebelumnya' => $txPrevStatus,
                        'status_baru' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => $cleanNote,
                        'changed_by' => $adminUserId,
                        'changed_at' => now(),
                    ]);
                }

                $this->createNotificationOnce(
                    $pendaftaran->siswa_id,
                    'Pendaftaran',
                    'Bukti pembayaran perlu perbaikan',
                    'Admin IEC meminta perbaikan bukti pembayaran Anda' . ($cleanNote ? ': ' . $cleanNote : '.') . ' Silakan unggah ulang bukti pembayaran yang sesuai.'
                );

                return $pendaftaran->fresh();
            }

            $txPrevStatus = $targetTx ? $targetTx->status : $previousPayStatus;
            $verifiedNow = now();
            $cleanRef = ($referensiTransaksi !== null && trim($referensiTransaksi) !== '') ? trim($referensiTransaksi) : null;
            $parsedPayAt = null;
            if ($tanggalBayar !== null && trim($tanggalBayar) !== '') {
                try {
                    $parsedPayAt = \Carbon\Carbon::parse($tanggalBayar);
                } catch (\Throwable $e) {
                    $parsedPayAt = null;
                }
            }

            if ($targetTx) {
                $txUpdate = [
                    'status' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                    'catatan' => $cleanNote,
                    'verified_by' => $adminUserId,
                    'verified_at' => $verifiedNow,
                ];
                if ($hasAdminCols) {
                    $txUpdate['admin_reviewed_by'] = $adminUserId;
                    $txUpdate['admin_reviewed_at'] = $verifiedNow;
                    $txUpdate['admin_review_note'] = $cleanNote ?: 'Bukti pembayaran dicocokkan dan diverifikasi final oleh Admin IEC.';
                }
                if (Schema::hasColumn('pembayaran_transaksis', 'referensi_transaksi') && $cleanRef !== null) {
                    $txUpdate['referensi_transaksi'] = $cleanRef;
                }
                if (Schema::hasColumn('pembayaran_transaksis', 'tanggal_bayar')) {
                    $txUpdate['tanggal_bayar'] = $parsedPayAt ?? ($targetTx->tanggal_bayar ?? $targetTx->created_at ?? $verifiedNow);
                }
                $targetTx->update($txUpdate);
            }

            $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_TERVERIFIKASI;
            $pendaftaran->catatan_pembayaran = $cleanNote;
            $pendaftaran->verified_at = $verifiedNow;
            if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                $pendaftaran->verified_by = $adminUserId;
            }

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $targetTx?->id,
                    'status_sebelumnya' => $txPrevStatus,
                    'status_baru' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                    'catatan' => $cleanNote ?: 'Pembayaran diverifikasi final oleh Admin IEC setelah pencocokan riwayat transaksi.',
                    'changed_by' => $adminUserId,
                    'changed_at' => $verifiedNow,
                ]);
            }

            $summaryAfterVerify = $this->getPaymentSummary($pendaftaran->fresh());

            if (!$this->isEligibleForOfficialWaitingList($pendaftaran)) {
                $pendaftaran->status = 'Menunggu Penempatan';
            } elseif ($summaryAfterVerify['is_lunas']) {
                if ($pendaftaran->status !== 'Ditempatkan') {
                    $pendaftaran->status = 'Lunas';
                }
            } else {
                if ($pendaftaran->status !== 'Ditempatkan') {
                    $pendaftaran->status = 'DP Terverifikasi';
                }
            }

            $pendaftaran->save();

            $notifTitle = $summaryAfterVerify['is_lunas']
                ? 'Pembayaran biaya kursus Lunas'
                : 'Pembayaran DP terverifikasi';
            $notifBody = $summaryAfterVerify['is_lunas']
                ? 'Seluruh biaya kursus Anda telah terverifikasi Lunas oleh Admin IEC.'
                : 'Pembayaran DP Anda telah diverifikasi final oleh Admin IEC. Sisa tagihan: Rp ' . number_format($summaryAfterVerify['sisa_tagihan'], 0, ',', '.') . '.';

            $this->createNotificationOnce(
                $pendaftaran->siswa_id,
                'Pendaftaran',
                $notifTitle,
                $notifBody
            );

            // Automatically enroll into waiting list only if Owner placement is also ready
            $this->tryEnrollWaitingList($pendaftaran->fresh());

            return $pendaftaran->fresh();
        });
    }

    /**
     * Pencatatan & Verifikasi Pembayaran Tunai (Cash) secara langsung oleh Admin IEC.
     * Tidak membutuhkan unggah bukti QRIS; menggunakan nomor kuitansi & identitas petugas penerima uang.
     * Nominal dihitung dan dikunci server-side dari tarif resmi IEC & sisa tagihan (anti-double-count).
     */
    public function recordAndVerifyCashPaymentByAdmin(
        Pendaftaran $pendaftaran,
        string $jenisPembayaran,
        int $adminUserId,
        ?string $penerimaTunai = null,
        ?string $nomorKuitansi = null,
        ?string $tanggalBayar = null,
        ?string $catatan = null
    ): PembayaranTransaksi {
        if (!in_array($jenisPembayaran, [PembayaranTransaksi::JENIS_DP, PembayaranTransaksi::JENIS_LUNAS, PembayaranTransaksi::JENIS_PELUNASAN], true)) {
            throw new InvalidArgumentException('Jenis pembayaran tunai tidak valid. Pilih DP, Lunas, atau Pelunasan.');
        }

        return DB::transaction(function () use (
            $pendaftaran,
            $jenisPembayaran,
            $adminUserId,
            $penerimaTunai,
            $nomorKuitansi,
            $tanggalBayar,
            $catatan
        ) {
            $pendaftaran = Pendaftaran::where('id', $pendaftaran->id)->lockForUpdate()->firstOrFail();

            // Pastikan pendaftaran berhak membayar (sudah ditetapkan kelas/jadwal atau siap bayar DP)
            $this->assertEligibleForDpPayment($pendaftaran);

            $summary = $this->getPaymentSummary($pendaftaran);

            if ($summary['is_lunas'] || $summary['sisa_tagihan'] <= 0) {
                throw new InvalidArgumentException('Seluruh biaya kursus siswa ini sudah Lunas. Tidak dapat mencatat pembayaran tambahan.');
            }

            if ($summary['has_pending_tx']) {
                throw new InvalidArgumentException('Masih terdapat transaksi menunggu pemeriksaan untuk pendaftaran ini. Selesaikan transaksi tersebut terlebih dahulu.');
            }

            if ($jenisPembayaran === PembayaranTransaksi::JENIS_DP) {
                if ($summary['has_verified_dp']) {
                    throw new InvalidArgumentException('Pembayaran DP siswa ini sudah terverifikasi. Pilih Pelunasan untuk mencatat sisa tagihan.');
                }
                $nominal = min($summary['nominal_dp'], $summary['sisa_tagihan']);
            } elseif ($jenisPembayaran === PembayaranTransaksi::JENIS_LUNAS) {
                if ($summary['total_terverifikasi'] > 0) {
                    throw new InvalidArgumentException('Siswa sudah memiliki DP terverifikasi. Gunakan jenis Pelunasan untuk sisa tagihan.');
                }
                $nominal = $summary['total_biaya'];
            } else {
                if (!$summary['has_verified_dp']) {
                    throw new InvalidArgumentException('Pelunasan hanya dapat dicatat setelah pembayaran DP terverifikasi.');
                }
                $nominal = $summary['sisa_tagihan'];
            }

            if ($nominal <= 0 || $nominal > $summary['sisa_tagihan']) {
                throw new InvalidArgumentException('Nominal pembayaran tunai tidak valid atau melebihi sisa tagihan.');
            }

            $now = now();
            $parsedTanggalBayar = $now;
            if ($tanggalBayar !== null && trim($tanggalBayar) !== '') {
                try {
                    $parsedTanggalBayar = \Carbon\Carbon::parse($tanggalBayar);
                } catch (\Throwable $e) {
                    $parsedTanggalBayar = $now;
                }
            }

            $adminUser = \App\Models\User::find($adminUserId);
            $cleanPenerima = ($penerimaTunai !== null && trim($penerimaTunai) !== '')
                ? trim($penerimaTunai)
                : ($adminUser ? $adminUser->name : 'Admin IEC');

            $cleanKuitansi = ($nomorKuitansi !== null && trim($nomorKuitansi) !== '')
                ? trim($nomorKuitansi)
                : $this->generateUniqueReceiptNumber($parsedTanggalBayar);

            if (Schema::hasColumn('pembayaran_transaksis', 'nomor_kuitansi')) {
                $existsKwt = PembayaranTransaksi::where('nomor_kuitansi', $cleanKuitansi)->exists();
                if ($existsKwt) {
                    throw new InvalidArgumentException('Nomor kuitansi "' . $cleanKuitansi . '" sudah digunakan oleh transaksi lain. Gunakan nomor kuitansi yang berbeda.');
                }
            }

            $cleanNote = ($catatan !== null && trim($catatan) !== '')
                ? trim($catatan)
                : 'Pembayaran tunai diterima langsung oleh ' . $cleanPenerima . ' (No. Kuitansi: ' . $cleanKuitansi . ').';

            $txPayload = [
                'pendaftaran_id' => $pendaftaran->id,
                'jenis_pembayaran' => $jenisPembayaran,
                'metode_pembayaran' => 'Tunai',
                'nominal' => $nominal,
                'bukti_pembayaran' => null,
                'status' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                'catatan' => $cleanNote,
                'verified_by' => $adminUserId,
                'verified_at' => $now,
            ];

            if (Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_by')) {
                $txPayload['admin_reviewed_by'] = $adminUserId;
                $txPayload['admin_reviewed_at'] = $now;
                $txPayload['admin_review_note'] = $cleanNote;
            }
            if (Schema::hasColumn('pembayaran_transaksis', 'nomor_kuitansi')) {
                $txPayload['nomor_kuitansi'] = $cleanKuitansi;
            }
            if (Schema::hasColumn('pembayaran_transaksis', 'penerima_tunai')) {
                $txPayload['penerima_tunai'] = $cleanPenerima;
            }
            if (Schema::hasColumn('pembayaran_transaksis', 'tanggal_bayar')) {
                $txPayload['tanggal_bayar'] = $parsedTanggalBayar;
            }

            $prevStatus = $pendaftaran->status_pembayaran ?? 'Belum Bayar';
            $tx = PembayaranTransaksi::create($txPayload);

            $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_TERVERIFIKASI;
            $pendaftaran->catatan_pembayaran = $cleanNote;
            $pendaftaran->verified_at = $now;
            if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                $pendaftaran->verified_by = $adminUserId;
            }
            if (Schema::hasColumn('pendaftarans', 'metode_pembayaran')) {
                $pendaftaran->metode_pembayaran = 'Tunai';
            }
            if (Schema::hasColumn('pendaftarans', 'nominal_dp') && $jenisPembayaran === PembayaranTransaksi::JENIS_DP) {
                $pendaftaran->nominal_dp = $nominal;
            } elseif (Schema::hasColumn('pendaftarans', 'nominal_dp') && !$pendaftaran->nominal_dp) {
                $pendaftaran->nominal_dp = $summary['nominal_dp'];
            }

            $summaryAfter = $this->getPaymentSummary($pendaftaran->fresh());
            if (!$this->isEligibleForOfficialWaitingList($pendaftaran)) {
                $pendaftaran->status = 'Menunggu Penempatan';
            } elseif ($summaryAfter['is_lunas']) {
                if ($pendaftaran->status !== 'Ditempatkan') {
                    $pendaftaran->status = 'Lunas';
                }
            } else {
                if ($pendaftaran->status !== 'Ditempatkan') {
                    $pendaftaran->status = 'DP Terverifikasi';
                }
            }
            $pendaftaran->save();

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $tx->id,
                    'status_sebelumnya' => $prevStatus,
                    'status_baru' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                    'catatan' => 'Pencatatan & verifikasi tunai (' . $jenisPembayaran . ') — Kuitansi ' . $cleanKuitansi . ', penerima: ' . $cleanPenerima . '.',
                    'changed_by' => $adminUserId,
                    'changed_at' => $now,
                ]);
            }

            $notifTitle = $summaryAfter['is_lunas']
                ? 'Pembayaran tunai Lunas terverifikasi'
                : 'Pembayaran tunai DP terverifikasi';
            $notifBody = $summaryAfter['is_lunas']
                ? 'Pembayaran tunai Anda (No. Kuitansi: ' . $cleanKuitansi . ') telah dicatat dan diverifikasi Lunas oleh Admin IEC.'
                : 'Pembayaran tunai DP Anda (No. Kuitansi: ' . $cleanKuitansi . ') telah dicatat dan diverifikasi Admin IEC. Sisa tagihan: Rp ' . number_format($summaryAfter['sisa_tagihan'], 0, ',', '.') . '.';

            $this->createNotificationOnce(
                $pendaftaran->siswa_id,
                'Pendaftaran',
                $notifTitle,
                $notifBody
            );

            $this->tryEnrollWaitingList($pendaftaran->fresh());

            return $tx->fresh(['pendaftaran.siswa', 'verifier', 'adminReviewer']);
        });
    }

    private function generateUniqueReceiptNumber(\Carbon\Carbon $date): string
    {
        $prefix = 'KWT-' . $date->format('Ymd') . '-';
        $seq = 1;
        if (Schema::hasTable('pembayaran_transaksis') && Schema::hasColumn('pembayaran_transaksis', 'nomor_kuitansi')) {
            $seq = PembayaranTransaksi::where('nomor_kuitansi', 'like', $prefix . '%')->count() + 1;
            while (PembayaranTransaksi::where('nomor_kuitansi', $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT))->exists()) {
                $seq++;
            }
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Enrolls a student into waiting_lists ONLY when BOTH prerequisites are fulfilled:
     * 1) Owner has determined jenis kelas, level, and jadwal group.
     * 2) Admin has verified DP payment as valid.
     * Guarantees no duplicate waiting_lists rows for the same pendaftaran.
     */
    public function tryEnrollWaitingList(Pendaftaran $pendaftaran): ?WaitingList
    {
        if (!$this->isEligibleForOfficialWaitingList($pendaftaran) || !$this->isPaymentVerified($pendaftaran)) {
            return null;
        }

        $resolvedKelasId = (Schema::hasColumn('pendaftarans', 'kelas_id') && $pendaftaran->kelas_id)
            ? $pendaftaran->kelas_id
            : null;
        if ($resolvedKelasId && Schema::hasColumn('kelas', 'jenjang_pendidikan')) {
            $linkedKelas = Kelas::find($resolvedKelasId);
            if (!$linkedKelas || $linkedKelas->requiresOwnerJenjangAssignment() || !$linkedKelas->matchesStudentJenjang($pendaftaran->jenjang_pendidikan)) {
                $resolvedKelasId = null;
            }
        }
        if (!$resolvedKelasId && !$this->isOptionBConfirmedForPreOpeningDp($pendaftaran)) {
            $matchingClasses = Kelas::where('level_id', $pendaftaran->level_id)
                ->where('jadwal_id', $pendaftaran->jadwal_id)
                ->when(Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($pendaftaran) {
                    $q->forJenjangGroup($pendaftaran->jenjang_pendidikan);
                })
                ->orderByDesc('id')
                ->get();

            $preferredClass = $matchingClasses->first(fn (Kelas $k) => $this->isClassAcceptingStudents($k, $pendaftaran->jenjang_pendidikan))
                ?? $matchingClasses->first();
            $resolvedKelasId = $preferredClass?->id;
        }

        $wlCreatePayload = [
            'kelas_id' => $resolvedKelasId,
            'tgl_masuk' => now(),
            'lama_menunggu' => 0,
            'kesediaan_kelas_berjalan' => 'Bersedia',
            'status' => 'Menunggu',
        ];
        if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
            $wlCreatePayload['waiting_list_type'] = WaitingList::TYPE_PENEMPATAN;
        }
        if (Schema::hasColumn('waiting_lists', 'level_id') && Schema::hasColumn('waiting_lists', 'jadwal_id')) {
            $wlCreatePayload['level_id'] = $pendaftaran->level_id;
            $wlCreatePayload['jadwal_id'] = $pendaftaran->jadwal_id;
        }

        $waitingList = WaitingList::firstOrCreate(
            ['pendaftaran_id' => $pendaftaran->id],
            $wlCreatePayload
        );

        $dirty = false;
        if ($resolvedKelasId && $waitingList->kelas_id !== $resolvedKelasId) {
            $waitingList->kelas_id = $resolvedKelasId;
            $dirty = true;
        }
        if (Schema::hasColumn('waiting_lists', 'waiting_list_type') && $waitingList->waiting_list_type !== WaitingList::TYPE_PENEMPATAN) {
            $waitingList->waiting_list_type = WaitingList::TYPE_PENEMPATAN;
            $dirty = true;
        }
        if ($waitingList->status !== 'Ditempatkan' && $waitingList->status !== 'Menunggu') {
            $waitingList->status = 'Menunggu';
            $dirty = true;
        }
        if ($dirty) {
            $waitingList->save();
        }

        if ($pendaftaran->status !== 'Ditempatkan') {
            $pendaftaran->status = 'Menunggu dalam Waiting List';
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_WAITING_LIST;
                $pendaftaran->batas_waktu_dp_at = null;
                $pendaftaran->batas_waktu_pilihan_at = null;
                $pendaftaran->sumber_dp_pembukaan_kelas = false;
            }
            $pendaftaran->save();
        }

        $this->createNotificationOnce(
            $pendaftaran->siswa_id,
            'Antrean',
            'Resmi masuk waiting list',
            'Anda telah resmi masuk waiting list IEC. Silakan periksa posisi antrean Anda.'
        );

        return $waitingList->fresh();
    }

    /**
     * Updates SAW score & ranking for waiting list entries and emits a notification
     * ONLY when a student's ranking position actually changes.
     *
     * @param array<int, array{skor_saw: float, ranking: int}> $sawResults Keyed by waiting_list_id
     */
    public function applySawRankings(array $sawResults): void
    {
        foreach ($sawResults as $waitingListId => $result) {
            $wl = WaitingList::with('pendaftaran')->find($waitingListId);
            if (!$wl || mb_strtolower((string) $wl->status) !== 'menunggu') {
                continue;
            }

            $oldRanking = $wl->ranking;
            $newRanking = (int) $result['ranking'];

            $wl->skor_saw = $result['skor_saw'];
            $wl->ranking = $newRanking;
            $wl->waktu_hitung_saw = now();
            $wl->save();

            if ($oldRanking !== null && (int) $oldRanking !== $newRanking && $wl->pendaftaran) {
                Notifikasi::create([
                    'siswa_id' => $wl->pendaftaran->siswa_id,
                    'jenis_notifikasi' => 'Antrean',
                    'judul' => 'Posisi antrean diperbarui',
                    'pesan' => 'Posisi antrean Anda telah diperbarui. Silakan periksa posisi terbaru.',
                    'tanggal_kirim' => now(),
                    'status_baca' => false,
                ]);
            }
        }
    }

    public function hasOwnerPlacement(Pendaftaran $pendaftaran): bool
    {
        if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner') && Schema::hasColumn('pendaftarans', 'kelas_id')) {
            return (bool) $pendaftaran->penempatan_oleh_owner
                && $pendaftaran->kelas_id !== null
                && $pendaftaran->level_id !== null;
        }

        return $pendaftaran->level_id !== null && $pendaftaran->jadwal_id !== null;
    }

    public function isPaymentVerified(Pendaftaran $pendaftaran): bool
    {
        if (Schema::hasColumn('pendaftarans', 'status_pembayaran')) {
            return mb_strtolower(trim((string) $pendaftaran->status_pembayaran)) === 'terverifikasi';
        }

        return in_array(
            mb_strtolower(trim((string) $pendaftaran->status)),
            ['pembayaran terverifikasi', 'terverifikasi', 'menunggu dalam waiting list'],
            true
        );
    }

    private function createNotificationOnce(int $siswaId, string $jenis, string $judul, string $pesan): void
    {
        if ($jenis === 'Penempatan') {
            Notifikasi::supersedeUnread($siswaId, 'Penempatan');
        }

        $exists = Notifikasi::where('siswa_id', $siswaId)
            ->where('jenis_notifikasi', $jenis)
            ->where('judul', $judul)
            ->where('pesan', $pesan)
            ->exists();

        if (!$exists) {
            Notifikasi::create([
                'siswa_id' => $siswaId,
                'jenis_notifikasi' => $jenis,
                'judul' => $judul,
                'pesan' => $pesan,
                'tanggal_kirim' => now(),
                'status_baca' => false,
            ]);
        }
    }
}
