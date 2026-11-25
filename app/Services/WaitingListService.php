<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KriteriaSaw;
use App\Models\Level;
use App\Models\Notifikasi;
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
     * Checks whether a class group can still accept new students
     * (capacity < 13 AND not running >= 2 months).
     */
    public function isClassAcceptingStudents(Kelas $kelas): bool
    {
        $maxKuota = min((int) ($kelas->kuota ?? 13), 13);
        if ((int) $kelas->jumlah_siswa >= $maxKuota) {
            return false;
        }

        if ($this->isClassRunningTwoMonths($kelas)) {
            return false;
        }

        return mb_strtolower((string) $kelas->status) !== 'ditutup';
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

            // C1: Lama Menunggu
            $c1 = $storedValues->has($kriteriaList['C1']->id)
                ? (float) $storedValues[$kriteriaList['C1']->id]
                : ($wl->lama_menunggu > 0
                    ? (float) $wl->lama_menunggu
                    : ($wl->tgl_masuk ? (float) max(1, Carbon::parse($wl->tgl_masuk)->diffInDays(now()) + 1) : null));

            // C2: Kecocokan Jadwal
            $c2 = $storedValues->has($kriteriaList['C2']->id)
                ? (float) $storedValues[$kriteriaList['C2']->id]
                : $this->resolveScheduleMatchScore($wl, $kelas);

            // C3: Kesediaan Mengikuti Kelas Berjalan
            $c3 = $storedValues->has($kriteriaList['C3']->id)
                ? (float) $storedValues[$kriteriaList['C3']->id]
                : $this->resolveWillingnessScore($wl->kesediaan_kelas_berjalan);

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
        $pendaftaran->update(['status' => 'Ditempatkan']);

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
        } elseif ($paymentStatus === 'menunggu verifikasi') {
            $pendaftaran->status = 'Menunggu Verifikasi Pembayaran';
        } elseif ($paymentStatus === 'perlu perbaikan') {
            $pendaftaran->status = 'Perlu Perbaikan Pembayaran';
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

        // Mark any previous rejected offers as followed up (without deleting/overwriting history)
        PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
            ->where('status_pengajuan', PenawaranJadwal::PENGAJUAN_MENUNGGU_OWNER)
            ->update(['status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI]);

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
            $pendaftaran->nominal_dp = $this->resolveNominalDp($jenisKelas);
        }
        $pendaftaran->status = PenawaranJadwal::STATUS_MENUNGGU_RESPONS;
        $pendaftaran->save();

        $this->createNotificationOnce(
            $pendaftaran->siswa_id,
            'Penempatan',
            $nextOrder > 1 ? 'Penawaran jadwal baru tersedia' : 'Penawaran penempatan kelas',
            'Owner IEC telah mengirimkan penawaran jadwal (' . ($kelas->level ? $kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level : 'Kelas') . ' — ' . ($kelas->jadwal ? $kelas->jadwal->deskripsi : '-') . '). Silakan berikan respons melalui menu Penawaran Jadwal.'
        );

        app(WhatsAppService::class)->queuePlacementNotification($pendaftaran->fresh(), $offer->id);

        return $offer->fresh();
    }

    /**
     * Student accepts the offered schedule -> proceeds to DP payment (NOT waiting list yet).
     */
    public function acceptScheduleOfferByStudent(PenawaranJadwal $offer): PenawaranJadwal
    {
        if ($offer->status_penawaran !== PenawaranJadwal::STATUS_MENUNGGU_RESPONS) {
            throw new InvalidArgumentException('Penawaran jadwal ini sudah direspons sebelumnya.');
        }

        $offer->update([
            'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
            'responded_at' => now(),
        ]);

        $pendaftaran = $offer->pendaftaran;
        if ($pendaftaran) {
            $pendaftaran->status = 'Menunggu Pembayaran';
            $pendaftaran->save();
        }

        return $offer->fresh();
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
     * Student chooses payment method (QRIS or Tunai) before uploading proof.
     */
    public function selectPaymentMethod(Pendaftaran $pendaftaran, string $metode): Pendaftaran
    {
        if (!in_array($metode, ['QRIS', 'Tunai'], true)) {
            throw new InvalidArgumentException('Metode pembayaran yang tersedia hanya QRIS atau Tunai.');
        }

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
        $pendaftaran->status = 'Menunggu Pembayaran';
        $pendaftaran->save();

        return $pendaftaran->fresh();
    }

    /**
     * Student uploads manual DP payment proof (QRIS or Tunai).
     * Nominal DP is always computed server-side from official IEC tariffs.
     */
    public function submitPaymentProof(Pendaftaran $pendaftaran, string $buktiPath, string $metode = 'Tunai'): Pendaftaran
    {
        if (!in_array($metode, ['QRIS', 'Tunai'], true)) {
            throw new InvalidArgumentException('Metode pembayaran yang tersedia hanya QRIS atau Tunai.');
        }

        $currentPayStatus = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));
        if (in_array($currentPayStatus, ['menunggu verifikasi', 'terverifikasi'], true)) {
            throw new InvalidArgumentException('Bukti pembayaran sudah dikirim dan tidak dapat dikirim ulang saat ini.');
        }

        $pendaftaran->loadMissing(['level', 'kelas.level']);
        $jenisKelas = ($pendaftaran->kelas && $pendaftaran->kelas->level)
            ? $pendaftaran->kelas->level->jenis_kelas
            : ($pendaftaran->level ? $pendaftaran->level->jenis_kelas : null);

        $pendaftaran->bukti_pembayaran = $buktiPath;
        $pendaftaran->status_pembayaran = 'Menunggu Verifikasi';
        $pendaftaran->catatan_pembayaran = null;
        $pendaftaran->status = 'Menunggu Verifikasi Pembayaran';

        if (Schema::hasColumn('pendaftarans', 'metode_pembayaran')) {
            $pendaftaran->metode_pembayaran = $metode;
        }
        if (Schema::hasColumn('pendaftarans', 'nominal_dp') && $jenisKelas) {
            $pendaftaran->nominal_dp = $this->resolveNominalDp($jenisKelas);
        }

        $pendaftaran->save();

        return $pendaftaran->fresh();
    }

    /**
     * Admin verifies DP payment proof (valid or needs revision) and stores verification history.
     */
    public function verifyPaymentByAdmin(
        Pendaftaran $pendaftaran,
        bool $isValid,
        ?string $catatan = null,
        ?int $adminUserId = null
    ): Pendaftaran {
        if (!$isValid) {
            $pendaftaran->status_pembayaran = 'Perlu Perbaikan';
            $pendaftaran->catatan_pembayaran = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;
            $pendaftaran->verified_at = null;
            if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                $pendaftaran->verified_by = $adminUserId;
            }
            $pendaftaran->status = 'Perlu Perbaikan Pembayaran';
            $pendaftaran->save();

            return $pendaftaran->fresh();
        }

        $pendaftaran->status_pembayaran = 'Terverifikasi';
        $pendaftaran->catatan_pembayaran = $catatan;
        $pendaftaran->verified_at = now();
        if (Schema::hasColumn('pendaftarans', 'verified_by')) {
            $pendaftaran->verified_by = $adminUserId;
        }

        if (!$this->hasOwnerPlacement($pendaftaran)) {
            $pendaftaran->status = 'Menunggu Penempatan';
        }

        $pendaftaran->save();

        $this->createNotificationOnce(
            $pendaftaran->siswa_id,
            'Pendaftaran',
            'Pembayaran DP terverifikasi',
            'Pembayaran DP Anda telah berhasil diverifikasi.'
        );

        // Automatically enroll into waiting list only if Owner placement is also ready
        $this->tryEnrollWaitingList($pendaftaran->fresh());

        return $pendaftaran->fresh();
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

        $waitingList = WaitingList::firstOrCreate(
            ['pendaftaran_id' => $pendaftaran->id],
            [
                'kelas_id' => $resolvedKelasId,
                'tgl_masuk' => now(),
                'lama_menunggu' => 0,
                'kesediaan_kelas_berjalan' => 'Bersedia',
                'status' => 'Menunggu',
            ]
        );

        if ($resolvedKelasId && $waitingList->kelas_id !== $resolvedKelasId) {
            $waitingList->kelas_id = $resolvedKelasId;
            $waitingList->save();
        }

        if ($pendaftaran->status !== 'Ditempatkan') {
            $pendaftaran->status = 'Menunggu dalam Waiting List';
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
