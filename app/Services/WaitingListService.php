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

        $studentJadwal = $wl->pendaftaran ? $wl->pendaftaran->jadwal : null;
        if ($studentJadwal && (int) $studentJadwal->id === (int) $kelas->jadwal_id) {
            return 3.0; // Guru tersedia penuh pada jadwal yang cocok dengan kelas aktif
        }

        return 2.0; // Guru tersedia pada kelas aktif dengan penyesuaian jadwal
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

        if ($this->isClassRunningTwoMonths($kelas)) {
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
     * (has schedule, not Selesai, capacity < 13, not running >= 2 months, and admission is Aktif).
     */
    public function isClassAcceptingStudents(Kelas $kelas): bool
    {
        return $this->resolveAdmissionStatus($kelas) === 'Aktif';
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

        if ($wasFull && !$this->isClassRunningTwoMonths($kelas) && $this->resolveClassStatus($kelas) !== 'Selesai') {
            $kelas->status = 'Penuh';
            if (Schema::hasColumn('kelas', 'owner_approved_reopen')) {
                $kelas->owner_approved_reopen = false;
            }
        }

        $kelas->save();

        return $kelas->fresh();
    }

    /**
     * Owner explicitly approves reopening admission for a class group (< 13 students AND < 2 months).
     */
    public function reopenAdmissionByOwner(Kelas $kelas): Kelas
    {
        if ($kelas->jadwal_id === null) {
            throw new InvalidArgumentException('Kelas yang belum memiliki jadwal tidak dapat dibuka penerimaannya.');
        }

        if ($this->resolveClassStatus($kelas) === 'Selesai') {
            throw new InvalidArgumentException('Kelas yang sudah selesai tidak dapat dibuka kembali penerimaannya.');
        }

        if ($this->isClassRunningTwoMonths($kelas)) {
            throw new InvalidArgumentException('Kelas sudah berjalan 2 bulan atau lebih sehingga penerimaan ditutup permanen. Silakan buka kelompok kelas baru.');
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
            'kuota' => min(max(1, (int) ($data['kuota'] ?? 13)), 13),
            'jumlah_siswa' => 0,
            'periode_mulai' => $periodeMulai,
            'status_periode' => $statusPeriode,
            'status_ujian' => 'Belum',
            'status' => 'Dibuka',
        ];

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
     * Computes SAW ranking strictly for official waiting list candidates in an eligible class group
     * using IEC's configured criteria & weights from kriteria_saws (C1:0.40, C2:0.35, C3:0.25, total=1.00).
     * Persists C1/C2/C3 into nilai_saws and saves skor_saw & ranking to waiting_lists.
     */
    public function computeSawForKelas(int $kelasId): array
    {
        $kelas = Kelas::with(['level', 'jadwal'])->find($kelasId);
        if (!$kelas) {
            throw new InvalidArgumentException('Kelompok kelas tidak ditemukan.');
        }

        if ($this->isClassRunningTwoMonths($kelas)) {
            throw new InvalidArgumentException('Kelompok kelas ini sudah berjalan minimal 2 bulan dan ditutup untuk penerimaan siswa baru.');
        }

        if (!$this->isClassAcceptingStudents($kelas)) {
            throw new InvalidArgumentException('Kelompok kelas sudah penuh atau ditutup sehingga tidak dapat diproses SAW.');
        }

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

        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $placedWlIds = DB::table('penempatan_kelas')->pluck('waiting_list_id');

        $candidates = WaitingList::with(['pendaftaran.siswa', 'pendaftaran.jadwal', 'kelas.jadwal'])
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

        if ($candidates->isEmpty()) {
            throw new InvalidArgumentException('Belum ada siswa resmi dalam waiting list untuk kelompok ini.');
        }

        $rawScores = [];
        $incompleteNames = [];

        foreach ($candidates as $wl) {
            $storedValues = DB::table('nilai_saws')
                ->where('waiting_list_id', $wl->id)
                ->pluck('nilai', 'kriteria_saw_id');

            // C1: Lama Menunggu — dihitung dari TANGGAL PENDAFTARAN (tgl_daftar), bukan tanggal bayar DP
            $tglDaftar = $wl->pendaftaran?->tgl_daftar;
            $c1 = $storedValues->has($kriteriaList['C1']->id)
                ? (float) $storedValues[$kriteriaList['C1']->id]
                : ($tglDaftar
                    ? (float) max(1, Carbon::parse($tglDaftar)->startOfDay()->diffInDays(now()->startOfDay()) + 1)
                    : ($wl->lama_menunggu > 0
                        ? (float) $wl->lama_menunggu
                        : ($wl->tgl_masuk ? (float) max(1, Carbon::parse($wl->tgl_masuk)->diffInDays(now()) + 1) : null)));

            // C2: Kecocokan Jadwal
            $c2 = $storedValues->has($kriteriaList['C2']->id)
                ? (float) $storedValues[$kriteriaList['C2']->id]
                : $this->resolveScheduleMatchScore($wl, $kelas);

            // C3: Ketersediaan Guru (berdasarkan ketersediaan jadwal & pengajar pada kelas tujuan)
            $c3 = $storedValues->has($kriteriaList['C3']->id)
                ? (float) $storedValues[$kriteriaList['C3']->id]
                : $this->resolveTeacherAvailabilityScore($wl, $kelas);

            if ($c1 === null || $c1 <= 0 || $c2 === null || $c2 <= 0 || $c3 === null || $c3 <= 0) {
                $incompleteNames[] = ($wl->pendaftaran && $wl->pendaftaran->siswa)
                    ? $wl->pendaftaran->siswa->nama
                    : 'WaitingList #' . $wl->id;
                continue;
            }

            $rawScores[$wl->id] = [
                'wl' => $wl,
                'C1' => $c1,
                'C2' => $c2,
                'C3' => $c3,
            ];
        }

        if (!empty($incompleteNames)) {
            throw new InvalidArgumentException(
                'Data kriteria SAW wajib belum lengkap untuk: ' . implode(', ', $incompleteNames) . '.'
            );
        }

        $extrema = [];
        foreach (['C1', 'C2', 'C3'] as $kode) {
            $colVals = array_column($rawScores, $kode);
            $extrema[$kode] = [
                'max' => max($colVals),
                'min' => min($colVals),
            ];
        }

        $scoredRows = [];
        foreach ($rawScores as $wlId => $row) {
            $vi = 0.0;
            foreach (['C1', 'C2', 'C3'] as $kode) {
                $kr = $kriteriaList[$kode];
                $val = $row[$kode];
                $isCost = mb_strtolower((string) $kr->jenis) === 'cost';
                $normalized = $isCost
                    ? ($extrema[$kode]['min'] / $val)
                    : ($val / $extrema[$kode]['max']);
                $vi += ((float) $kr->bobot) * $normalized;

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

            $scoredRows[] = [
                'wl_id' => $wlId,
                'vi' => round($vi, 4),
                'skor_saw' => round($vi, 2),
                'tgl_masuk' => $row['wl']->tgl_masuk ? Carbon::parse($row['wl']->tgl_masuk)->timestamp : 0,
            ];
        }

        // Sort highest Vi to lowest Vi; deterministic tie-breaker by earliest tgl_masuk then id
        usort($scoredRows, function (array $a, array $b) {
            if ($b['vi'] !== $a['vi']) {
                return $b['vi'] <=> $a['vi'];
            }
            if ($a['tgl_masuk'] !== $b['tgl_masuk']) {
                return $a['tgl_masuk'] <=> $b['tgl_masuk'];
            }
            return $a['wl_id'] <=> $b['wl_id'];
        });

        $sawResults = [];
        $rank = 1;
        foreach ($scoredRows as $item) {
            $sawResults[$item['wl_id']] = [
                'skor_saw' => $item['skor_saw'],
                'ranking' => $rank++,
            ];
        }

        $this->applySawRankings($sawResults);

        return $sawResults;
    }

    private function resolveScheduleMatchScore(WaitingList $wl, Kelas $kelas): ?float
    {
        if (!$wl->pendaftaran || !$wl->pendaftaran->jadwal_id || !$kelas->jadwal_id) {
            return null;
        }

        if ((int) $wl->pendaftaran->jadwal_id === (int) $kelas->jadwal_id) {
            return 5.0;
        }

        $prefHari = $wl->pendaftaran->jadwal ? $wl->pendaftaran->jadwal->hari : null;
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
            throw new InvalidArgumentException('Kelompok kelas tidak menerima siswa baru (kapasitas penuh atau sudah berjalan minimal 2 bulan).');
        }

        if ($waitingList->ranking === null) {
            throw new InvalidArgumentException('Harap lakukan perhitungan SAW terlebih dahulu sebelum menempatkan siswa.');
        }

        // Enforce SAW order: must place the highest-ranked waiting candidate in this class first
        $topCandidate = WaitingList::where('status', 'Menunggu')
            ->where('kelas_id', $kelas->id)
            ->whereNotNull('ranking')
            ->orderBy('ranking', 'asc')
            ->orderByDesc('skor_saw')
            ->first();

        if ($topCandidate && (int) $topCandidate->id !== (int) $waitingList->id) {
            throw new InvalidArgumentException('Penempatan harus mengikuti urutan peringkat SAW tertinggi terlebih dahulu.');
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

        if (
            mb_strtolower((string) $kelas->status_periode) === 'berjalan'
            && $kelas->periode_mulai
            && Carbon::parse($kelas->periode_mulai)->addMonths(2)->lessThanOrEqualTo(now())
        ) {
            throw new InvalidArgumentException('Kelas yang sudah berjalan selama 2 bulan tidak menerima siswa baru.');
        }

        $kelas->loadMissing(['level', 'jadwal']);
        if (!$this->isClassAcceptingStudents($kelas)) {
            throw new InvalidArgumentException('Kelompok kelas yang dipilih tidak menerima siswa baru (penuh, ditutup, atau sudah berjalan >= 2 bulan).');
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
        if (!$this->isClassAcceptingStudents($kelas) || !$kelas->jadwal_id) {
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

        if ($isFollowUpOffer && $pendaftaran->level_id && (int) $kelas->level_id !== (int) $pendaftaran->level_id) {
            throw new InvalidArgumentException('Jadwal alternatif harus tetap sesuai dengan jenis kelas dan level yang telah ditentukan Owner.');
        }

        $jenisKelas = $kelas->level ? $kelas->level->jenis_kelas : null;

        // Mark any previous rejected offers as followed up, and cancel any still-pending older offers
        return DB::transaction(function () use ($pendaftaran, $kelas, $ownerId, $jenisKelas, $existingCount) {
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
                $pendaftaran->nominal_dp = $this->resolveNominalDp($jenisKelas, $kelas->level ? $kelas->level->nama_level : null);
            }
            $pendaftaran->status = PenawaranJadwal::STATUS_MENUNGGU_RESPONS;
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

            app(WhatsAppService::class)->queuePlacementNotification($pendaftaran->fresh(), $offer->id);

            return $offer->fresh();
        });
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

            $pendaftaran->level_id = null;
            if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $pendaftaran->kelas_id = null;
            }
            if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                $pendaftaran->penempatan_oleh_owner = false;
            }
            if (Schema::hasColumn('pendaftarans', 'nominal_dp')) {
                $pendaftaran->nominal_dp = null;
            }
            $pendaftaran->status = 'Menunggu Keputusan Owner';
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
        return DB::transaction(function () use ($offer) {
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
            if (!$kelas || !$kelas->jadwal_id || !$this->isClassAcceptingStudents($kelas)) {
                throw new InvalidArgumentException('Kelas dan jadwal pada penawaran ini sudah tidak tersedia atau penuh. Hubungi Owner IEC untuk penawaran baru.');
            }

            $offer->update([
                'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                'responded_at' => now(),
            ]);

            $pendaftaran = $offer->pendaftaran;
            if ($pendaftaran) {
                $pendaftaran->level_id = $kelas->level_id;
                $pendaftaran->jadwal_id = $kelas->jadwal_id;
                if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                    $pendaftaran->kelas_id = $kelas->id;
                }
                if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                    $pendaftaran->penempatan_oleh_owner = true;
                }
                if (Schema::hasColumn('pendaftarans', 'nominal_dp') && $kelas->level) {
                    $pendaftaran->nominal_dp = $this->resolveNominalDp($kelas->level->jenis_kelas, $kelas->level->nama_level);
                }
                $pendaftaran->status = 'Menunggu Pembayaran DP';
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                    $pendaftaran->batas_waktu_pilihan_at = null;
                }
                $pendaftaran->save();
            }

            return $offer->fresh();
        });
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
    public function assertEligibleForDpPayment(Pendaftaran $pendaftaran): void
    {
        $pendaftaran->refresh();
        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');

        if ($hasEligibilityCols && (!$pendaftaran->penempatan_oleh_owner || !$pendaftaran->kelas_id || !$pendaftaran->level_id)) {
            throw new InvalidArgumentException('Pembayaran DP belum dapat dilakukan karena Owner IEC belum memberikan penawaran kelas dan jadwal.');
        }

        if (!$hasEligibilityCols && !$pendaftaran->level_id) {
            throw new InvalidArgumentException('Pembayaran DP belum dapat dilakukan sebelum Owner IEC menetapkan kelas Anda.');
        }

        if (Schema::hasTable('penawaran_jadwals')) {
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

        if (Schema::hasColumn('pendaftarans', 'status_alur')) {
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_KEDALUWARSA) {
                throw new InvalidArgumentException('Batas waktu pembayaran DP telah habis (kedaluwarsa). Hubungi Admin IEC untuk pengiriman ulang notifikasi.');
            }
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA) {
                throw new InvalidArgumentException('Pendaftaran ini sudah dibatalkan oleh siswa sehingga pembayaran DP tidak dapat dilakukan.');
            }
            if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS) {
                throw new InvalidArgumentException('Kelas pilihan Anda belum dibuka sehingga Anda belum perlu membayar DP.');
            }
        }

        if ($pendaftaran->kelas_id) {
            $kelas = Kelas::with(['level', 'jadwal'])->find($pendaftaran->kelas_id);
            if (!$kelas || !$kelas->jadwal_id || !$kelas->level_id) {
                throw new InvalidArgumentException('Data kelas atau jadwal yang disetujui sudah tidak valid. Hubungi Admin/Owner IEC.');
            }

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

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $createdTx?->id,
                    'status_sebelumnya' => $previousPayStatus,
                    'status_baru' => 'Menunggu Verifikasi',
                    'catatan' => 'Siswa mengunggah bukti pembayaran ' . $jenisPembayaran . ' (' . $metode . ').',
                    'changed_by' => auth()->id(),
                    'changed_at' => now(),
                ]);
            }

            return $pendaftaran->fresh();
        });
    }

    /**
     * Resolve total course fee (Bayar Lunas = biaya_pendaftaran + biaya_kursus) from server config.
     */
    public function resolveTotalBiayaKursus(?string $jenisKelas): ?int
    {
        if (!$jenisKelas) {
            return null;
        }

        $programs = config('iec_payment.programs', []);
        if (isset($programs[$jenisKelas])) {
            $p = $programs[$jenisKelas];
            $daftar = (int) ($p['biaya_pendaftaran'] ?? 0);
            $kursus = (int) ($p['biaya_kursus'] ?? 0);
            $total = $daftar + $kursus;

            return $total > 0 ? $total : null;
        }

        return $this->resolveNominalDp($jenisKelas);
    }

    /**
     * Computes authoritative payment ledger summary from database for a registration.
     */
    public function getPaymentSummary(Pendaftaran $pendaftaran): array
    {
        $pendaftaran->loadMissing(['level', 'kelas.level']);
        $lvl = ($pendaftaran->kelas && $pendaftaran->kelas->level)
            ? $pendaftaran->kelas->level
            : $pendaftaran->level;
        $jenisKelas = $lvl ? $lvl->jenis_kelas : null;
        $namaLevel = $lvl ? $lvl->nama_level : null;

        $totalBiaya = $this->resolveTotalBiayaKursus($jenisKelas) ?? 0;
        $nominalDp = $this->resolveNominalDp($jenisKelas, $namaLevel)
            ?? (Schema::hasColumn('pendaftarans', 'nominal_dp') && $pendaftaran->nominal_dp ? (int) $pendaftaran->nominal_dp : 0);

        $hasTxTable = Schema::hasTable('pembayaran_transaksis');
        $transactions = $hasTxTable
            ? PembayaranTransaksi::with(['verifier', 'adminReviewer'])
                ->where('pendaftaran_id', $pendaftaran->id)
                ->orderBy('id')
                ->get()
            : collect();

        if ($transactions->isNotEmpty()) {
            $verifiedTotal = (int) $transactions
                ->where('status', PembayaranTransaksi::STATUS_TERVERIFIKASI)
                ->sum('nominal');
            $pendingTx = $transactions->first(fn (PembayaranTransaksi $t) => in_array($t->status, PembayaranTransaksi::PENDING_STATUSES, true));
            $latestTx = $transactions->last();
            $hasVerifiedDp = $transactions
                ->where('status', PembayaranTransaksi::STATUS_TERVERIFIKASI)
                ->whereIn('jenis_pembayaran', [PembayaranTransaksi::JENIS_DP, PembayaranTransaksi::JENIS_LUNAS])
                ->isNotEmpty();
        } else {
            // Backwards compatibility for legacy records without pembayaran_transaksis rows
            $rawPayLower = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            $hasVerifiedDp = $rawPayLower === 'terverifikasi';
            $verifiedTotal = $hasVerifiedDp ? $nominalDp : 0;
            $pendingTx = null;
            $latestTx = null;
        }

        $sisaTagihan = max(0, $totalBiaya - $verifiedTotal);
        $isLunas = $totalBiaya > 0 && $verifiedTotal >= $totalBiaya;

        if ($isLunas) {
            $statusTagihan = 'Lunas';
        } elseif ($pendingTx) {
            if ($pendingTx->status === PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER) {
                $statusTagihan = PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER;
            } else {
                $statusTagihan = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
            }
        } elseif ($latestTx && $latestTx->status === PembayaranTransaksi::STATUS_PERLU_PERBAIKAN) {
            $statusTagihan = 'Perlu Perbaikan';
        } elseif ($hasVerifiedDp && $sisaTagihan > 0) {
            $statusTagihan = 'DP Terverifikasi';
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
            'total_biaya' => $totalBiaya,
            'nominal_dp' => $nominalDp,
            'total_terverifikasi' => $verifiedTotal,
            'sisa_tagihan' => $sisaTagihan,
            'has_verified_dp' => $hasVerifiedDp,
            'is_lunas' => $isLunas,
            'has_pending_tx' => $pendingTx !== null,
            'pending_tx' => $pendingTx,
            'latest_tx' => $latestTx,
            'status_tagihan' => $statusTagihan,
            'transactions' => $transactions,
        ];
    }

    /**
     * Student uploads manual payment proof (DP, Lunas, or Pelunasan sisa tagihan) via QRIS or Tunai.
     * Nominal is ALWAYS computed and validated server-side against official IEC fees and remaining balance.
     */
    public function submitPaymentProof(
        Pendaftaran $pendaftaran,
        string $buktiPath,
        string $metode = 'Tunai',
        string $jenisPembayaran = PembayaranTransaksi::JENIS_DP
    ): Pendaftaran {
        if (!in_array($metode, ['QRIS', 'Tunai'], true)) {
            throw new InvalidArgumentException('Metode pembayaran yang tersedia hanya QRIS atau Tunai.');
        }

        if (!in_array($jenisPembayaran, [PembayaranTransaksi::JENIS_DP, PembayaranTransaksi::JENIS_LUNAS, PembayaranTransaksi::JENIS_PELUNASAN], true)) {
            throw new InvalidArgumentException('Jenis pembayaran tidak valid. Pilih Bayar DP, Bayar Lunas, atau Pelunasan.');
        }

        return DB::transaction(function () use ($pendaftaran, $buktiPath, $metode, $jenisPembayaran) {
            $this->assertEligibleForDpPayment($pendaftaran);

            $summary = $this->getPaymentSummary($pendaftaran);

            if ($summary['is_lunas'] || $summary['sisa_tagihan'] <= 0) {
                throw new InvalidArgumentException('Seluruh biaya kursus Anda sudah Lunas. Tidak dapat mengirim pembayaran lagi.');
            }

            if ($summary['has_pending_tx']) {
                throw new InvalidArgumentException('Masih terdapat transaksi pembayaran yang menunggu verifikasi Admin. Tidak dapat mengirim transaksi ganda.');
            }

            // Legacy check when pembayaran_transaksis has no rows yet
            $currentPayStatus = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
            if ($summary['transactions']->isEmpty() && $currentPayStatus === 'menunggu verifikasi') {
                throw new InvalidArgumentException('Bukti pembayaran sudah dikirim dan tidak dapat dikirim ulang saat ini.');
            }

            if ($jenisPembayaran === PembayaranTransaksi::JENIS_DP) {
                if ($summary['has_verified_dp']) {
                    throw new InvalidArgumentException('DP Anda sudah terverifikasi. Silakan pilih Pelunasan untuk membayar sisa tagihan.');
                }
                $nominal = min($summary['nominal_dp'], $summary['sisa_tagihan']);
            } elseif ($jenisPembayaran === PembayaranTransaksi::JENIS_LUNAS) {
                if ($summary['total_terverifikasi'] > 0) {
                    throw new InvalidArgumentException('Anda sudah memiliki pembayaran DP terverifikasi. Silakan pilih Pelunasan sisa tagihan.');
                }
                $nominal = $summary['total_biaya'];
            } else {
                // Pelunasan sisa tagihan setelah DP terverifikasi
                if (!$summary['has_verified_dp']) {
                    throw new InvalidArgumentException('Pelunasan sisa tagihan hanya tersedia setelah pembayaran DP diverifikasi Admin.');
                }
                $nominal = $summary['sisa_tagihan'];
            }

            if ($nominal <= 0 || $nominal > $summary['sisa_tagihan']) {
                throw new InvalidArgumentException('Nominal pembayaran tidak valid atau melebihi sisa tagihan.');
            }

            $createdTx = null;
            if (Schema::hasTable('pembayaran_transaksis')) {
                $createdTx = PembayaranTransaksi::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'jenis_pembayaran' => $jenisPembayaran,
                    'metode_pembayaran' => $metode,
                    'nominal' => $nominal,
                    'bukti_pembayaran' => $buktiPath,
                    'status' => PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
                ]);
            }

            $previousPayStatus = $pendaftaran->status_pembayaran ?? 'Menunggu Pembayaran';
            $pendaftaran->bukti_pembayaran = $buktiPath;
            $pendaftaran->catatan_pembayaran = null;
            if (!$summary['has_verified_dp']) {
                $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pendaftaran->status_alur = Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP;
                    $pendaftaran->batas_waktu_dp_at = null;
                }
            }
            $pendaftaran->status = PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN;

            if (Schema::hasColumn('pendaftarans', 'metode_pembayaran')) {
                $pendaftaran->metode_pembayaran = $metode;
            }
            if (Schema::hasColumn('pendaftarans', 'nominal_dp') && $jenisPembayaran === PembayaranTransaksi::JENIS_DP) {
                $pendaftaran->nominal_dp = $nominal;
            } elseif (Schema::hasColumn('pendaftarans', 'nominal_dp') && !$pendaftaran->nominal_dp) {
                $pendaftaran->nominal_dp = $summary['nominal_dp'];
            }

            $pendaftaran->save();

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
     * TAHAP 2 — Pemeriksaan Administratif oleh Admin:
     * - $teruskanKeOwner = true  -> status menjadi "Menunggu Konfirmasi Owner" (Admin TIDAK boleh set Terverifikasi!).
     * - $teruskanKeOwner = false -> status menjadi "Perlu Perbaikan" (WAJIB isi alasan perbaikan).
     */
    public function reviewPaymentByAdmin(
        Pendaftaran $pendaftaran,
        bool $teruskanKeOwner,
        ?string $catatan,
        int $adminUserId,
        ?int $transaksiId = null
    ): Pendaftaran {
        $cleanNote = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;
        if (!$teruskanKeOwner && ($cleanNote === null || mb_strlen($cleanNote) < 5)) {
            throw new InvalidArgumentException('Alasan perbaikan wajib diisi (minimal 5 karakter) apabila meminta perbaikan bukti pembayaran.');
        }

        return DB::transaction(function () use ($pendaftaran, $teruskanKeOwner, $cleanNote, $adminUserId, $transaksiId) {
            $pendaftaran = Pendaftaran::where('id', $pendaftaran->id)->lockForUpdate()->firstOrFail();

            $targetTx = null;
            if (Schema::hasTable('pembayaran_transaksis')) {
                $txQuery = PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->lockForUpdate();
                $targetTx = $transaksiId
                    ? (clone $txQuery)->where('id', $transaksiId)->first()
                    : (clone $txQuery)
                        ->whereIn('status', [
                            PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
                            PembayaranTransaksi::STATUS_MENUNGGU_VERIFIKASI,
                        ])
                        ->latest('id')
                        ->first();

                if (!$targetTx) {
                    throw new InvalidArgumentException('Tidak ada transaksi berstatus Menunggu Pemeriksaan Admin yang dapat diperiksa.');
                }

                if (!in_array($targetTx->status, [
                    PembayaranTransaksi::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
                    PembayaranTransaksi::STATUS_MENUNGGU_VERIFIKASI,
                ], true)) {
                    throw new InvalidArgumentException('Transaksi ini berstatus ' . $targetTx->status . ' dan tidak dapat diperiksa ulang oleh Admin.');
                }
            }

            $prevStatus = $targetTx ? $targetTx->status : ($pendaftaran->status_pembayaran ?? 'Menunggu Pemeriksaan Admin');
            $hasAdminCols = Schema::hasTable('pembayaran_transaksis') && Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_by');

            if (!$teruskanKeOwner) {
                if ($targetTx) {
                    $txUpdate = [
                        'status' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => $cleanNote,
                    ];
                    if ($hasAdminCols) {
                        $txUpdate['admin_reviewed_by'] = $adminUserId;
                        $txUpdate['admin_reviewed_at'] = now();
                        $txUpdate['admin_review_note'] = $cleanNote;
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
                        'status_sebelumnya' => $prevStatus,
                        'status_baru' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => $cleanNote,
                        'changed_by' => $adminUserId,
                        'changed_at' => now(),
                    ]);
                }

                return $pendaftaran->fresh();
            }

            // Bukti sesuai -> teruskan kepada Owner (Menunggu Konfirmasi Owner)
            if ($targetTx) {
                $txUpdate = [
                    'status' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
                    'catatan' => $cleanNote,
                ];
                if ($hasAdminCols) {
                    $txUpdate['admin_reviewed_by'] = $adminUserId;
                    $txUpdate['admin_reviewed_at'] = now();
                    $txUpdate['admin_review_note'] = $cleanNote ?: 'Pemeriksaan administratif Admin selesai, diteruskan ke Owner.';
                }
                $targetTx->update($txUpdate);
            }

            $summaryAfter = $this->getPaymentSummary($pendaftaran->fresh());
            if (!$summaryAfter['has_verified_dp']) {
                $pendaftaran->status_pembayaran = PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER;
                $pendaftaran->status = PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER;
            }
            $pendaftaran->save();

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $targetTx?->id,
                    'status_sebelumnya' => $prevStatus,
                    'status_baru' => PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER,
                    'catatan' => $cleanNote ?: 'Lolos pemeriksaan administratif Admin, diteruskan ke Owner untuk konfirmasi dana.',
                    'changed_by' => $adminUserId,
                    'changed_at' => now(),
                ]);
            }

            return $pendaftaran->fresh();
        });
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
        ?int $transaksiId = null
    ): Pendaftaran {
        return DB::transaction(function () use ($pendaftaran, $isValid, $catatan, $adminUserId, $transaksiId) {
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

            if (!$isValid) {
                $cleanNote = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;
                $txPrevStatus = $targetTx ? $targetTx->status : $previousPayStatus;
                if ($targetTx) {
                    $targetTx->update([
                        'status' => PembayaranTransaksi::STATUS_PERLU_PERBAIKAN,
                        'catatan' => $cleanNote,
                        'verified_by' => $adminUserId,
                        'verified_at' => null,
                    ]);
                }

                $summaryAfterReject = $this->getPaymentSummary($pendaftaran->fresh());
                $pendaftaran->catatan_pembayaran = $cleanNote;
                if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                    $pendaftaran->verified_by = $adminUserId;
                }

                // Jika DP sebelumnya sudah terverifikasi (yang ditolak adalah pelunasan), JANGAN batalkan status verifikasi DP
                if (!$summaryAfterReject['has_verified_dp']) {
                    $pendaftaran->status_pembayaran = 'Perlu Perbaikan';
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
                        'status_sebelumnya' => $txPrevStatus,
                        'status_baru' => 'Perlu Perbaikan',
                        'catatan' => $cleanNote,
                        'changed_by' => $adminUserId,
                        'changed_at' => now(),
                    ]);
                }

                return $pendaftaran->fresh();
            }

            $txPrevStatus = $targetTx ? $targetTx->status : $previousPayStatus;
            if ($targetTx) {
                $targetTx->update([
                    'status' => PembayaranTransaksi::STATUS_TERVERIFIKASI,
                    'catatan' => $catatan,
                    'verified_by' => $adminUserId,
                    'verified_at' => now(),
                ]);
            }

            $pendaftaran->status_pembayaran = 'Terverifikasi';
            $pendaftaran->catatan_pembayaran = $catatan;
            $pendaftaran->verified_at = now();
            if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                $pendaftaran->verified_by = $adminUserId;
            }

            if (Schema::hasTable('pembayaran_status_histories')) {
                PembayaranStatusHistory::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'pembayaran_transaksi_id' => $targetTx?->id,
                    'status_sebelumnya' => $txPrevStatus,
                    'status_baru' => 'Terverifikasi',
                    'catatan' => $catatan,
                    'changed_by' => $adminUserId,
                    'changed_at' => now(),
                ]);
            }

            $summaryAfterVerify = $this->getPaymentSummary($pendaftaran->fresh());

            if (!$this->hasOwnerPlacement($pendaftaran)) {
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
                : 'Pembayaran DP Anda telah berhasil diverifikasi. Sisa tagihan: Rp ' . number_format($summaryAfterVerify['sisa_tagihan'], 0, ',', '.') . '.';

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
     * Enrolls a student into waiting_lists ONLY when BOTH prerequisites are fulfilled:
     * 1) Owner has determined jenis kelas, level, and jadwal group.
     * 2) Admin has verified DP payment as valid.
     * Guarantees no duplicate waiting_lists rows for the same pendaftaran.
     */
    public function tryEnrollWaitingList(Pendaftaran $pendaftaran): ?WaitingList
    {
        if (!$this->hasOwnerPlacement($pendaftaran) || !$this->isPaymentVerified($pendaftaran)) {
            return null;
        }

        $resolvedKelasId = (Schema::hasColumn('pendaftarans', 'kelas_id') && $pendaftaran->kelas_id)
            ? $pendaftaran->kelas_id
            : Kelas::where('level_id', $pendaftaran->level_id)
                ->where('jadwal_id', $pendaftaran->jadwal_id)
                ->value('id');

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
