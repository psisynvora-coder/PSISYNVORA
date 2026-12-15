<?php

namespace App\Services;

use App\Models\AturanPembukaanKelas;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Notifikasi;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\PeriodePembukaanKelas;
use App\Models\TesPenempatan;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

class AturanPembukaanService
{
    public const MIN_SISWA_PEMBUKAAN = 5;
    public const MAX_SISWA_PEMBUKAAN = 13;
    public const STATUS_TIDAK_DAPAT_DIBUKA = 'Tidak Dapat Dibuka';
    public const PESAN_BELUM_MINIMUM = 'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.';

    public function __construct(private WaitingListService $waitingListService) {}

    private function normalizeOptionalJenjangGroup(?string $jenjangGroup): ?string
    {
        if ($jenjangGroup === null || trim($jenjangGroup) === '') {
            return null;
        }

        $normalized = Kelas::normalizeJenjangGroup($jenjangGroup);
        if (!$normalized) {
            throw new InvalidArgumentException('Kelompok jenjang harus salah satu dari: SD, SMP, SMA/SMK, atau Umum.');
        }

        return $normalized;
    }

    public function inspectLegacyClassJenjangEligibility(Kelas $kelas): array
    {
        return $this->waitingListService->inspectLegacyClassJenjangEligibility($kelas);
    }

    public function assignJenjangToLegacyClassByOwner(
        Kelas $kelas,
        string $jenjangGroup,
        ?string $namaKelompok = null
    ): Kelas {
        return $this->waitingListService->assignJenjangToLegacyClassByOwner($kelas, $jenjangGroup, $namaKelompok);
    }

    public function getRules(): array
    {
        $rows = Schema::hasTable('aturan_pembukaan_kelas')
            ? AturanPembukaanKelas::all()->keyBy('kode_aturan')
            : collect();

        $minSiswa = max(
            self::MIN_SISWA_PEMBUKAAN,
            min(self::MAX_SISWA_PEMBUKAAN, (int) ($rows->get('MIN_CALON_SISWA')->nilai_kondisi ?? self::MIN_SISWA_PEMBUKAAN))
        );
        $maxSiswa = max(
            $minSiswa,
            min(self::MAX_SISWA_PEMBUKAAN, (int) ($rows->get('MAX_CALON_SISWA')->nilai_kondisi ?? self::MAX_SISWA_PEMBUKAAN))
        );
        $wajibPeriode = ($rows->get('PRASYARAT_PERIODE_SELESAI')->nilai_kondisi ?? '1') === '1';
        $wajibUjian = ($rows->get('PRASYARAT_UJIAN_TERLAKSANA')->nilai_kondisi ?? '1') === '1';
        $batasWaktuPilihanJam = max(1, min(168, (int) ($rows->get('BATAS_WAKTU_PILIHAN_JAM')->nilai_kondisi ?? 48)));
        $batasWaktuDpJam = max(1, min(168, (int) ($rows->get('BATAS_WAKTU_DP_JAM')->nilai_kondisi ?? 48)));

        $komponenRaw = $rows->get('KOMPONEN_TES_PENEMPATAN')->nilai_kondisi ?? null;
        $komponenTes = [];
        if ($komponenRaw) {
            $decoded = json_decode($komponenRaw, true);
            if (is_array($decoded)) {
                $komponenTes = array_values(array_filter(array_map('trim', $decoded)));
            }
        }

        return [
            'min_siswa' => $minSiswa,
            'max_siswa' => $maxSiswa,
            'prasyarat_periode_selesai' => $wajibPeriode,
            'prasyarat_ujian_terlaksana' => $wajibUjian,
            'batas_waktu_pilihan_jam' => $batasWaktuPilihanJam,
            'batas_waktu_dp_jam' => $batasWaktuDpJam,
            'komponen_tes' => $komponenTes,
        ];
    }

    public function saveRules(array $data): array
    {
        $rawMin = (int) ($data['min_siswa'] ?? self::MIN_SISWA_PEMBUKAAN);
        $rawMax = (int) ($data['max_siswa'] ?? self::MAX_SISWA_PEMBUKAAN);

        if ($rawMin < self::MIN_SISWA_PEMBUKAAN) {
            throw new InvalidArgumentException('Jumlah minimum siswa untuk membuka kelas adalah 5 orang.');
        }

        if ($rawMax > self::MAX_SISWA_PEMBUKAAN) {
            throw new InvalidArgumentException('Kapasitas maksimal kelompok kelas IEC adalah 13 siswa.');
        }

        if ($rawMax < $rawMin) {
            throw new InvalidArgumentException('Maksimal siswa harus lebih besar atau sama dengan minimal siswa.');
        }

        $minSiswa = max(self::MIN_SISWA_PEMBUKAAN, min(self::MAX_SISWA_PEMBUKAAN, $rawMin));
        $maxSiswa = max($minSiswa, min(self::MAX_SISWA_PEMBUKAAN, $rawMax));

        AturanPembukaanKelas::updateOrCreate(
            ['kode_aturan' => 'MIN_CALON_SISWA'],
            [
                'nama_aturan' => 'Minimal Siswa Pembukaan Kelompok',
                'deskripsi' => 'Jumlah minimal siswa dalam antrean pada kelompok jenis kelas, level, dan jadwal yang sama.',
                'nilai_kondisi' => (string) $minSiswa,
            ]
        );

        AturanPembukaanKelas::updateOrCreate(
            ['kode_aturan' => 'MAX_CALON_SISWA'],
            [
                'nama_aturan' => 'Maksimal Siswa per Kelompok',
                'deskripsi' => 'Kapasitas maksimal siswa per kelompok jadwal (maksimal 13 siswa).',
                'nilai_kondisi' => (string) $maxSiswa,
            ]
        );

        AturanPembukaanKelas::updateOrCreate(
            ['kode_aturan' => 'PRASYARAT_PERIODE_SELESAI'],
            [
                'nama_aturan' => 'Periode Sebelumnya Selesai',
                'deskripsi' => 'Periode pembelajaran sebelumnya wajib selesai sebelum evaluasi pembukaan kelompok.',
                'nilai_kondisi' => !empty($data['prasyarat_periode_selesai']) ? '1' : '0',
            ]
        );

        AturanPembukaanKelas::updateOrCreate(
            ['kode_aturan' => 'PRASYARAT_UJIAN_TERLAKSANA'],
            [
                'nama_aturan' => 'Ujian Periode Sebelumnya Terlaksana',
                'deskripsi' => 'Pelaksanaan ujian periode sebelumnya wajib terlaksana sebelum evaluasi pembukaan kelompok.',
                'nilai_kondisi' => !empty($data['prasyarat_ujian_terlaksana']) ? '1' : '0',
            ]
        );

        if (array_key_exists('batas_waktu_pilihan_jam', $data)) {
            $batasPilihan = max(1, min(168, (int) $data['batas_waktu_pilihan_jam']));
            AturanPembukaanKelas::updateOrCreate(
                ['kode_aturan' => 'BATAS_WAKTU_PILIHAN_JAM'],
                [
                    'nama_aturan' => 'Batas Waktu Memilih Opsi A/B/C (Jam)',
                    'deskripsi' => 'Batas waktu (dalam jam) bagi siswa untuk memilih opsi jadwal ketika kelas tujuan belum dibuka.',
                    'nilai_kondisi' => (string) $batasPilihan,
                ]
            );
        }

        if (array_key_exists('batas_waktu_dp_jam', $data)) {
            $batasDp = max(1, min(168, (int) $data['batas_waktu_dp_jam']));
            AturanPembukaanKelas::updateOrCreate(
                ['kode_aturan' => 'BATAS_WAKTU_DP_JAM'],
                [
                    'nama_aturan' => 'Batas Waktu Pembayaran DP Setelah Kelas Dibuka (Jam)',
                    'deskripsi' => 'Batas waktu (dalam jam) bagi peminat untuk membayar DP setelah kelas dibuka oleh Owner.',
                    'nilai_kondisi' => (string) $batasDp,
                ]
            );
        }

        if (array_key_exists('komponen_tes_text', $data)) {
            $lines = preg_split('/[\r\n,]+/', (string) $data['komponen_tes_text']);
            $komponen = array_values(array_unique(array_filter(array_map('trim', $lines ?: []))));

            AturanPembukaanKelas::updateOrCreate(
                ['kode_aturan' => 'KOMPONEN_TES_PENEMPATAN'],
                [
                    'nama_aturan' => 'Komponen Penilaian Tes Penempatan Owner',
                    'deskripsi' => 'Daftar komponen penilaian tes penempatan yang dikonfigurasi langsung oleh Owner IEC.',
                    'nilai_kondisi' => json_encode($komponen, JSON_UNESCAPED_UNICODE),
                ]
            );
        }

        return $this->getRules();
    }

    /**
     * Automatically resolves the IEC class & level based on student's education level
     * and placement test score according to Owner's official criteria:
     * - SD (Children): 10-50 (<= 59) => Children Level 1; 60-100 => Children Level 2
     * - SMP / SMA / SMK / Umum: 30-50 (<= 50) => Elementary Level 1; 51-75 => Intermediate Level 1; 76-100 => Conversation Level 1
     */
    public function resolveLevelByPlacementScore(string $jenjangPendidikan, float $score): ?Level
    {
        $jenjang = mb_strtoupper(trim($jenjangPendidikan));

        if ($jenjang === 'SD') {
            $jenisKelas = 'Children';
            $namaLevel = $score >= 60 ? 'Level 2' : 'Level 1';
        } else {
            $namaLevel = 'Level 1';
            if ($score >= 76) {
                $jenisKelas = 'Conversation';
            } elseif ($score >= 51) {
                $jenisKelas = 'Intermediate';
            } else {
                $jenisKelas = 'Elementary';
            }
        }

        return Level::where('jenis_kelas', $jenisKelas)
            ->where('nama_level', $namaLevel)
            ->first();
    }

    /**
     * Resolves initial class & level for students who have NEVER taken an English course before:
     * - SD => Children Level 1
     * - SMP / SMA / SMK / Umum => Elementary Level 1
     */
    public function resolveEntryLevelForBeginner(string $jenjangPendidikan): ?Level
    {
        $jenjang = mb_strtoupper(trim($jenjangPendidikan));
        $jenisKelas = $jenjang === 'SD' ? 'Children' : 'Elementary';

        return Level::where('jenis_kelas', $jenisKelas)
            ->where('nama_level', 'Level 1')
            ->first();
    }

    /**
     * Evaluates whether a target (level_id, jadwal_id) group can currently accept a new student
     * based on all IEC business rules:
     * - Maximum quota 13 students
     * - Schedule availability
     * - Class status (Aktif, not Selesai/Ditutup/Penuh)
     * - 2-month running lock (classes running >= 2 months do not accept new students)
     *
     * @return array{can_open: bool, kelas: ?Kelas, status_jadwal: string}
     */
    public function evaluateScheduleAvailability(Level $level, int $jadwalId, ?string $studentJenjang = null): array
    {
        $normalizedJenjang = $this->normalizeOptionalJenjangGroup($studentJenjang);

        $matchingClasses = Kelas::with(['level', 'jadwal'])
            ->where('level_id', $level->id)
            ->where('jadwal_id', $jadwalId)
            ->when($normalizedJenjang !== null && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                $q->forJenjangGroup($normalizedJenjang);
            })
            ->orderByDesc('id')
            ->get();

        $acceptingClass = $matchingClasses->first(
            fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k, $normalizedJenjang)
        );

        if ($acceptingClass) {
            return [
                'can_open' => true,
                'kelas' => $acceptingClass,
                'status_jadwal' => 'Tersedia',
            ];
        }

        $latestClass = $matchingClasses->first();
        $statusJadwal = $latestClass
            ? $this->waitingListService->resolveAdmissionStatus($latestClass)
            : 'Belum Dibuka';

        return [
            'can_open' => false,
            'kelas' => null,
            'status_jadwal' => $statusJadwal,
        ];
    }

    public function isPriorCourseStudent(Pendaftaran $pendaftaran): bool
    {
        $raw = mb_strtolower(trim((string) $pendaftaran->riwayat_kursus));
        return str_contains($raw, 'pernah') && !str_contains($raw, 'belum');
    }

    /**
     * Resolves the student's confirmed target Level (either from Owner's test/placement or automatically for beginners).
     */
    public function resolveTargetLevelForStudent(Pendaftaran $pendaftaran): ?Level
    {
        if ($pendaftaran->level_id) {
            return $pendaftaran->level ?: Level::find($pendaftaran->level_id);
        }

        if (!$this->isPriorCourseStudent($pendaftaran)) {
            return $this->resolveEntryLevelForBeginner((string) $pendaftaran->jenjang_pendidikan);
        }

        return null;
    }

    /**
     * 1-Step Student Schedule Decision (applies to BOTH Pernah Kursus after Owner test AND Belum Pernah Kursus):
     * - action = 'pilih_kelas': Student chooses an available active class for their resolved Level -> immediately accepted & ready for payment.
     * - action = 'tunggu_kelas': Student keeps their preferred schedule and enters Waiting List ("Menunggu Pembukaan Kelas").
     * - action = 'batalkan': Student cleanly cancels registration (never left hanging).
     */
    public function processOneStepStudentScheduleChoice(
        Pendaftaran $pendaftaran,
        string $action,
        ?int $kelasId = null,
        ?string $alasanPembatalan = null
    ): array
    {
        $targetLevel = $this->resolveTargetLevelForStudent($pendaftaran);

        if (!$targetLevel) {
            throw new InvalidArgumentException('Kelas dan level Anda belum ditetapkan. Untuk siswa yang pernah kursus, tunggu hasil tes penempatan dari Owner IEC.');
        }

        $isCurrentlyWaitingOpen = Schema::hasColumn('pendaftarans', 'status_alur')
            && $pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS;

        // Proteksi mutlak: setelah siswa mengunggah bukti pembayaran atau pembayaran diverifikasi,
        // perubahan keputusan tidak boleh dilakukan secara otomatis (harus melalui Admin & persetujuan Owner).
        $hasPaymentTransactions = Schema::hasTable('pembayaran_transaksis')
            && \App\Models\PembayaranTransaksi::where('pendaftaran_id', $pendaftaran->id)->exists();
        $hasSubmittedOrVerifiedPayment = $hasPaymentTransactions
            || !empty($pendaftaran->bukti_pembayaran)
            || in_array(mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? ''))), [
                'menunggu verifikasi',
                'menunggu pemeriksaan admin',
                'menunggu konfirmasi owner',
                'terverifikasi',
                'perlu perbaikan',
            ], true)
            || (Schema::hasColumn('pendaftarans', 'status_alur') && in_array($pendaftaran->status_alur, [
                Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                Pendaftaran::STATUS_ALUR_WAITING_LIST,
                Pendaftaran::STATUS_ALUR_DITEMPATKAN,
                Pendaftaran::STATUS_ALUR_DIKONFIRMASI,
            ], true));

        if ($hasSubmittedOrVerifiedPayment) {
            throw new InvalidArgumentException('Perubahan keputusan tidak dapat dilakukan secara otomatis setelah bukti pembayaran dikirim atau diverifikasi. Silakan hubungi Admin IEC untuk pengajuan perubahan yang memerlukan persetujuan Owner.');
        }

        // Enforce one-time decision lock if student already finalized a schedule choice,
        // EXCEPT when:
        // (1) currently in menunggu_pembukaan_kelas and switching to an active schedule (pilih_kelas) or cancelling, OR
        // (2) currently in Opsi A (menunggu_dp / KEPUTUSAN_PILIH_ALTERNATIF) BEFORE uploading any payment proof.
        $existingTes = Schema::hasTable('tes_penempatans')
            ? TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first()
            : null;

        if ($this->isPriorCourseStudent($pendaftaran) && $existingTes) {
            $hasSentOffer = Schema::hasTable('penawaran_jadwals')
                && PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                    ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                    ->exists();
            $offerExplicitlySent = $hasSentOffer
                || (Schema::hasColumn('pendaftarans', 'status_alur')
                    && $pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM)
                || $isCurrentlyWaitingOpen;

            if ($existingTes->keputusan_siswa === TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN && !$offerExplicitlySent) {
                throw new InvalidArgumentException('Owner belum mengirimkan penawaran jadwal untuk hasil penempatan Anda. Silakan tunggu sampai Owner mengirim penawaran jadwal.');
            }
        }

        $isOptionABeforePayment = (
            (Schema::hasColumn('pendaftarans', 'status_alur') && $pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_MENUNGGU_DP)
            || ($existingTes && $existingTes->keputusan_siswa === TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF)
        ) && !$hasSubmittedOrVerifiedPayment;

        if (
            $existingTes
            && $existingTes->keputusan_siswa_at !== null
            && !($isCurrentlyWaitingOpen && in_array($action, ['pilih_kelas', 'batalkan'], true))
            && !($isOptionABeforePayment && in_array($action, ['pilih_kelas', 'tunggu_kelas', 'batalkan'], true))
        ) {
            throw new InvalidArgumentException('Keputusan jadwal Anda sudah tercatat sebelumnya (' . $existingTes->keputusan_siswa . '). Siswa hanya diberikan satu kali kesempatan memilih; hubungi Admin IEC jika memerlukan koreksi.');
        }

        if (
            in_array(mb_strtolower((string) $pendaftaran->status), ['dibatalkan', 'dibatalkan oleh siswa', 'dibatalkan siswa'], true)
            || (Schema::hasColumn('pendaftarans', 'status_alur') && $pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA)
        ) {
            throw new InvalidArgumentException('Pendaftaran ini sudah dibatalkan dan tidak dapat diubah lagi.');
        }

        if (Schema::hasColumn('pendaftarans', 'status_alur') && $pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_KEDALUWARSA) {
            throw new InvalidArgumentException('Batas waktu pemilihan jadwal telah kedaluwarsa. Hubungi Admin IEC untuk informasi lebih lanjut.');
        }

        // Prevent duplicate active placements
        $alreadyPlaced = WaitingList::where('pendaftaran_id', $pendaftaran->id)
            ->where('status', 'Ditempatkan')
            ->exists();
        if ($alreadyPlaced || $pendaftaran->status === 'Ditempatkan') {
            throw new InvalidArgumentException('Anda sudah memiliki penempatan kelas aktif.');
        }

        return DB::transaction(function () use ($pendaftaran, $action, $kelasId, $alasanPembatalan, $targetLevel, $existingTes) {
            $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');
            $hasAlurCols = Schema::hasColumn('pendaftarans', 'status_alur');
            $hasWlGroupCols = Schema::hasColumn('waiting_lists', 'level_id') && Schema::hasColumn('waiting_lists', 'jadwal_id');
            $hasDecisionCols = Schema::hasTable('tes_penempatans') && Schema::hasColumn('tes_penempatans', 'keputusan_siswa');
            $jadwalAwalId = ($existingTes && $existingTes->jadwal_awal_id) ? (int) $existingTes->jadwal_awal_id : (int) $pendaftaran->jadwal_id;

            if ($action === 'batalkan') {
                $now = now();
                $pUpdate = ['status' => 'Dibatalkan oleh Siswa'];
                if ($hasEligibilityCols) {
                    $pUpdate['kelas_id'] = null;
                    $pUpdate['penempatan_oleh_owner'] = false;
                    $pUpdate['status_pembayaran'] = 'Belum Bayar';
                }
                if ($hasAlurCols) {
                    $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA;
                    $pUpdate['batas_waktu_pilihan_at'] = null;
                    $pUpdate['batas_waktu_dp_at'] = null;
                    $pUpdate['alasan_pembatalan'] = $alasanPembatalan !== null && trim($alasanPembatalan) !== '' ? trim($alasanPembatalan) : null;
                }
                $pendaftaran->update($pUpdate);

                // Tutup penawaran yang masih menunggu respons tanpa menghapus riwayat penawaran
                if (Schema::hasTable('penawaran_jadwals')) {
                    $offerClose = [
                        'status_penawaran' => PenawaranJadwal::STATUS_DIBATALKAN,
                        'status_pengajuan' => PenawaranJadwal::PENGAJUAN_DITUTUP,
                        'responded_at' => $now,
                    ];
                    if (Schema::hasColumn('penawaran_jadwals', 'closed_at')) {
                        $offerClose['closed_at'] = $now;
                    }
                    PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                        ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                        ->update($offerClose);
                }

                // Remove from active waiting list without deleting student history
                WaitingList::where('pendaftaran_id', $pendaftaran->id)->update(['status' => 'Dibatalkan']);
                if ($pendaftaran->siswa) {
                    $pendaftaran->siswa->update(['status' => 'Dibatalkan oleh Siswa']);
                }

                if ($hasDecisionCols) {
                    TesPenempatan::updateOrCreate(
                        ['pendaftaran_id' => $pendaftaran->id],
                        [
                            'siswa_id' => $pendaftaran->siswa_id,
                            'level_id' => $targetLevel->id,
                            'jadwal_awal_id' => $jadwalAwalId,
                            'kelas_id' => null,
                            'keputusan_siswa' => TesPenempatan::KEPUTUSAN_DIBATALKAN,
                            'keputusan_siswa_at' => $now,
                            'dibatalkan_at' => $now,
                            'status_hasil' => TesPenempatan::STATUS_SUDAH_DINILAI,
                        ]
                    );
                }

                return [
                    'redirect' => 'siswa.penawaran-jadwal',
                    'message' => 'Pendaftaran Anda telah dibatalkan (Dibatalkan oleh Siswa). Data pendaftaran tetap disimpan sebagai riwayat.',
                ];
            }

            if ($action === 'tunggu_kelas') {
                $now = now();
                $pUpdate = [
                    'level_id' => $targetLevel->id,
                    'jadwal_id' => $jadwalAwalId,
                    'status' => 'Menunggu Pembukaan Kelas',
                ];
                if ($hasEligibilityCols) {
                    $pUpdate['kelas_id'] = null;
                    $pUpdate['penempatan_oleh_owner'] = false;
                    $pUpdate['status_pembayaran'] = 'Belum Bayar';
                }
                if ($hasAlurCols) {
                    $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS;
                    $pUpdate['batas_waktu_pilihan_at'] = null;
                    $pUpdate['batas_waktu_dp_at'] = null;
                    $pUpdate['sumber_dp_pembukaan_kelas'] = false;
                }
                $pendaftaran->update($pUpdate);

                // Catat penolakan penawaran jadwal alternatif Owner (jika ada) tanpa menghapus riwayat & tanpa membatalkan pendaftaran
                if (Schema::hasTable('penawaran_jadwals')) {
                    PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                        ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                        ->update([
                            'status_penawaran' => PenawaranJadwal::STATUS_TIDAK_SESUAI,
                            'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                            'alasan_penolakan' => 'Siswa menolak jadwal alternatif dan memilih Opsi B (tetap menunggu jadwal pilihan awal).',
                            'responded_at' => $now,
                        ]);
                }

                $wlPayload = [
                    'kelas_id' => null,
                    'tgl_masuk' => $now,
                    'lama_menunggu' => max(0, (int) $now->diffInDays($pendaftaran->tgl_daftar ?? $now)),
                    'status' => 'Menunggu Pembukaan Kelas',
                ];
                if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                    $wlPayload['waiting_list_type'] = WaitingList::TYPE_PEMBUKAAN_KELAS;
                }
                if ($hasWlGroupCols) {
                    $wlPayload['level_id'] = $targetLevel->id;
                    $wlPayload['jadwal_id'] = $jadwalAwalId;
                }

                // Strict single waiting list row per pendaftaran (no duplicates)
                WaitingList::updateOrCreate(['pendaftaran_id' => $pendaftaran->id], $wlPayload);

                if ($pendaftaran->siswa) {
                    $pendaftaran->siswa->update(['status' => 'Menunggu Pembukaan Kelas']);
                }

                if ($hasDecisionCols) {
                    TesPenempatan::updateOrCreate(
                        ['pendaftaran_id' => $pendaftaran->id],
                        [
                            'siswa_id' => $pendaftaran->siswa_id,
                            'level_id' => $targetLevel->id,
                            'jadwal_id' => $jadwalAwalId,
                            'jadwal_awal_id' => $jadwalAwalId,
                            'jadwal_akhir_id' => $jadwalAwalId,
                            'kelas_id' => null,
                            'keputusan_penempatan' => 'Menunggu Pembukaan Kelas',
                            'keputusan_siswa' => TesPenempatan::KEPUTUSAN_TUNGGU_AWAL,
                            'keputusan_siswa_at' => $now,
                            'status_hasil' => TesPenempatan::STATUS_SUDAH_DINILAI,
                        ]
                    );
                }

                return [
                    'redirect' => 'siswa.penawaran-jadwal',
                    'message' => 'Keputusan disimpan. Anda masuk waiting list untuk ' . $targetLevel->jenis_kelas . ' ' . $targetLevel->nama_level . ' sesuai jadwal pilihan awal Anda (Status: Menunggu Pembukaan Kelas).',
                ];
            }

            // Default: 'pilih_kelas' -> Re-check quota & jenjang group with row lock before confirming
            $kelas = Kelas::with(['level', 'jadwal'])->lockForUpdate()->find($kelasId);
            if (!$kelas || (int) $kelas->level_id !== (int) $targetLevel->id) {
                throw new InvalidArgumentException('Kelompok kelas yang dipilih tidak sesuai dengan kategori kelas dan level hasil penempatan Anda.');
            }
            $this->waitingListService->assertClassCompatibleWithStudentJenjang($kelas, $pendaftaran, 'pemilihan kelas dan jadwal');
            if (!$this->waitingListService->isClassAcceptingStudents($kelas, $pendaftaran->jenjang_pendidikan)) {
                throw new InvalidArgumentException('Maaf, kuota jadwal alternatif yang Anda pilih sudah penuh atau ditutup. Silakan pilih jadwal lain yang masih tersedia.');
            }

            $now = now();
            $pUpdate = [
                'level_id' => $kelas->level_id,
                'jadwal_id' => $kelas->jadwal_id,
                'status' => 'Menunggu Pembayaran DP',
            ];
            if ($hasEligibilityCols) {
                $pUpdate['kelas_id'] = $kelas->id;
                $pUpdate['penempatan_oleh_owner'] = true;
            }
            if (Schema::hasColumn('pendaftarans', 'nominal_dp') && $kelas->level) {
                $pUpdate['nominal_dp'] = $this->waitingListService->resolveNominalDp($kelas->level->jenis_kelas, $kelas->level->nama_level);
            }
            if ($hasAlurCols) {
                $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                $pUpdate['batas_waktu_pilihan_at'] = null;
                $pUpdate['sumber_dp_pembukaan_kelas'] = false;
            }
            $pendaftaran->update($pUpdate);

            // Jika sebelumnya tercatat sebagai peminat pembukaan kelas, tutup baris Track 1 agar tidak terhitung ganda
            if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                WaitingList::where('pendaftaran_id', $pendaftaran->id)
                    ->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS)
                    ->delete();
            }

            // Record or accept the Owner's pending offer cleanly while preserving all history
            if (Schema::hasTable('penawaran_jadwals')) {
                $matchingPendingOffer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                    ->where('kelas_id', $kelas->id)
                    ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                    ->latest('id')
                    ->first();

                if ($matchingPendingOffer) {
                    $matchingPendingOffer->update([
                        'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                        'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                        'responded_at' => $now,
                    ]);
                    PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                        ->where('id', '!=', $matchingPendingOffer->id)
                        ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                        ->update([
                            'status_penawaran' => PenawaranJadwal::STATUS_TIDAK_SESUAI,
                            'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                            'responded_at' => $now,
                        ]);
                } else {
                    PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                        ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                        ->update([
                            'status_penawaran' => PenawaranJadwal::STATUS_TIDAK_SESUAI,
                            'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                            'alasan_penolakan' => 'Siswa memilih jadwal alternatif aktif lain pada kategori dan level yang sama.',
                            'responded_at' => $now,
                        ]);

                    $nextOrder = ((int) PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->max('urutan_penawaran')) + 1;
                    PenawaranJadwal::create([
                        'pendaftaran_id' => $pendaftaran->id,
                        'kelas_id' => $kelas->id,
                        'urutan_penawaran' => $nextOrder,
                        'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                        'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                        'offered_at' => $now,
                        'responded_at' => $now,
                    ]);
                }
            }

            $isInitialMatch = (int) $kelas->jadwal_id === (int) $jadwalAwalId;

            if ($hasDecisionCols) {
                TesPenempatan::updateOrCreate(
                    ['pendaftaran_id' => $pendaftaran->id],
                    [
                        'siswa_id' => $pendaftaran->siswa_id,
                        'level_id' => $kelas->level_id,
                        'jadwal_id' => $kelas->jadwal_id,
                        'jadwal_awal_id' => $jadwalAwalId,
                        'jadwal_akhir_id' => $kelas->jadwal_id,
                        'kelas_id' => $kelas->id,
                        'keputusan_penempatan' => $isInitialMatch
                            ? 'Jadwal Pilihan Awal Dikonfirmasi Siswa'
                            : 'Jadwal Alternatif Disetujui Siswa',
                        'keputusan_siswa' => $isInitialMatch
                            ? TesPenempatan::KEPUTUSAN_OTOMATIS_TERSEDIA
                            : TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF,
                        'keputusan_siswa_at' => $now,
                        'status_hasil' => TesPenempatan::STATUS_SELESAI_PENEMPATAN,
                    ]
                );
            }

            return [
                'redirect' => 'siswa.pembayaran',
                'message' => 'Jadwal ' . ($kelas->jadwal ? $kelas->jadwal->deskripsi : '-') . ' untuk ' . $targetLevel->jenis_kelas . ' ' . $targetLevel->nama_level . ' berhasil dikonfirmasi. Silakan lanjutkan ke pembayaran DP atau Lunas.',
            ];
        });
    }

    /**
     * Owner saves placement test scores and placement decision (level auto-determined + jadwal).
     * Never overrides Owner's decision; checks target class group availability:
     * - If target group is NOT opened yet OR is full/closed (>= 13 or >= 2 months),
     *   student enters waiting list with status "Menunggu Pembukaan Kelas" linked to (level_id, jadwal_id).
     * - If target group IS open and accepting (< 13 and < 2 months), links student to that class group
     *   and keeps placement test status "Selesai Penempatan".
     */
    public function saveOwnerPlacementTest(Pendaftaran $pendaftaran, array $data, int $ownerId): TesPenempatan
    {
        $jadwalId = (int) $data['jadwal_id'];
        $catatanOwner = isset($data['catatan_owner']) ? trim((string) $data['catatan_owner']) : null;

        // Build configurable component scores (or direct total score)
        $komponenNilai = [];
        $totalNilai = null;

        if (!empty($data['komponen_nama']) && is_array($data['komponen_nama'])) {
            $sum = 0.0;
            $hasScore = false;
            foreach ($data['komponen_nama'] as $idx => $nama) {
                $cleanName = trim((string) $nama);
                $rawScore = $data['komponen_skor'][$idx] ?? null;
                if ($cleanName === '' && ($rawScore === null || $rawScore === '')) {
                    continue;
                }
                $scoreVal = ($rawScore !== null && $rawScore !== '') ? (float) $rawScore : null;
                $komponenNilai[] = [
                    'nama' => $cleanName !== '' ? $cleanName : 'Penilaian ' . ($idx + 1),
                    'nilai' => $scoreVal,
                ];
                if ($scoreVal !== null) {
                    $sum += $scoreVal;
                    $hasScore = true;
                }
            }
            if ($hasScore) {
                $totalNilai = round($sum, 2);
            }
        }

        $existingTesRow = Schema::hasTable('tes_penempatans')
            ? TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first()
            : null;

        if ($totalNilai === null && isset($data['total_nilai']) && $data['total_nilai'] !== '' && $data['total_nilai'] !== null) {
            $totalNilai = round((float) $data['total_nilai'], 2);
        } elseif ($totalNilai === null && $existingTesRow && $existingTesRow->total_nilai !== null) {
            $totalNilai = (float) $existingTesRow->total_nilai;
        }

        // Jika Owner memilih langsung kategori kelas & level (explicit_level_selection atau level_id diisi),
        // hormati pilihan Owner tanpa menimpa dengan rumus/default Elementary.
        if (!empty($data['explicit_level_selection'])) {
            if (!$this->isPriorCourseStudent($pendaftaran)) {
                throw new InvalidArgumentException('Siswa dengan riwayat kursus Belum Pernah tidak mengikuti tes penempatan dan tetap mengikuti aturan siswa baru.');
            }
            $levelId = !empty($data['level_id']) ? (int) $data['level_id'] : null;
        } elseif (!empty($data['level_id'])) {
            $levelId = (int) $data['level_id'];
        } else {
            // Hanya gunakan resolusi otomatis dari skor apabila Owner tidak memilih level_id secara eksplisit
            $autoLevel = $totalNilai !== null
                ? $this->resolveLevelByPlacementScore((string) $pendaftaran->jenjang_pendidikan, $totalNilai)
                : null;

            $levelId = $autoLevel ? $autoLevel->id : null;
        }

        if (!$levelId) {
            throw new InvalidArgumentException('Kategori kelas dan level tujuan wajib dipilih.');
        }

        // Backend: Level 2 hanya jika ujian Level 1 (riwayat IEC) lulus; jika tidak lulus harus mengulang Level 1.
        $this->waitingListService->assertLevelProgressionAllowed((int) $pendaftaran->siswa_id, (int) $levelId);

        $jadwalAwalId = (int) ($pendaftaran->jadwal_id ?: $jadwalId);

        // Check existing matching class group for (jenjang_group, level_id, jadwal_id)
        $matchingClasses = Kelas::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when(Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($pendaftaran) {
                $q->forJenjangGroup($pendaftaran->jenjang_pendidikan);
            })
            ->orderByDesc('id')
            ->get();

        $acceptingClass = $matchingClasses->first(
            fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k, $pendaftaran->jenjang_pendidikan)
        );
        $fullOrClosedClass = $acceptingClass ? null : $matchingClasses->first();

        $statusJadwalAwal = 'Belum Dibuka';
        if ($acceptingClass) {
            $statusJadwalAwal = 'Tersedia';
        } elseif ($fullOrClosedClass) {
            $statusJadwalAwal = $this->waitingListService->resolveAdmissionStatus($fullOrClosedClass);
        }

        // Snapshot all active alternative class IDs for the EXACT same level_id & jenjang group (excluding jadwalAwalId)
        $alternatifKelasIds = $acceptingClass
            ? []
            : Kelas::where('level_id', $levelId)
                ->when(Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($pendaftaran) {
                    $q->forJenjangGroup($pendaftaran->jenjang_pendidikan);
                })
                ->whereNotNull('jadwal_id')
                ->where('jadwal_id', '!=', $jadwalAwalId)
                ->get()
                ->filter(fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k, $pendaftaran->jenjang_pendidikan))
                ->pluck('id')
                ->values()
                ->all();

        $tes = DB::transaction(function () use (
            $pendaftaran,
            $ownerId,
            $komponenNilai,
            $totalNilai,
            $levelId,
            $jadwalAwalId,
            $statusJadwalAwal,
            $alternatifKelasIds,
            $catatanOwner,
            $acceptingClass
        ) {
            $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');
            $hasWlGroupCols = Schema::hasColumn('waiting_lists', 'level_id')
                && Schema::hasColumn('waiting_lists', 'jadwal_id');
            $hasDecisionCols = Schema::hasColumn('tes_penempatans', 'keputusan_siswa');

            // Simpan hasil evaluasi & penetapan kategori/level Owner TERLEBIH DAHULU.
            // Status TIDAK langsung melompat ke Menunggu Pembayaran DP maupun Menunggu Keputusan Siswa
            // sebelum Owner benar-benar mengirimkan penawaran jadwal kepada siswa.
            $keputusan = $acceptingClass
                ? 'Jadwal Pilihan Awal Tersedia (Siap Dikirim Penawaran Konfirmasi)'
                : 'Jadwal Awal ' . $statusJadwalAwal . ' (Menunggu Penawaran Owner)';
            $keputusanSiswa = TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN;
            $statusHasil = TesPenempatan::STATUS_SUDAH_DINILAI;
            $kelasId = null;
            $wlStatus = 'Menunggu Penawaran Jadwal';
            $pendaftaranStatus = 'Menunggu Penawaran Jadwal';

            $tesPayload = [
                'siswa_id' => $pendaftaran->siswa_id,
                'owner_id' => $ownerId,
                'komponen_nilai' => !empty($komponenNilai) ? $komponenNilai : null,
                'total_nilai' => $totalNilai,
                'level_id' => $levelId,
                'jadwal_id' => $jadwalAwalId,
                'kelas_id' => $kelasId,
                'keputusan_penempatan' => $keputusan,
                'catatan_owner' => $catatanOwner,
                'status_hasil' => $statusHasil,
                'dinilai_at' => now(),
            ];
            if ($hasDecisionCols) {
                $tesPayload['jadwal_awal_id'] = $jadwalAwalId;
                $tesPayload['status_jadwal_awal'] = $statusJadwalAwal;
                $tesPayload['alternatif_kelas_ids'] = !empty($alternatifKelasIds) ? $alternatifKelasIds : null;
                $tesPayload['keputusan_siswa'] = $keputusanSiswa;
                $tesPayload['keputusan_siswa_at'] = null;
                $tesPayload['jadwal_akhir_id'] = null;
            }

            $tes = TesPenempatan::updateOrCreate(
                ['pendaftaran_id' => $pendaftaran->id],
                $tesPayload
            );

            $pUpdate = [
                'level_id' => $levelId,
                'jadwal_id' => $jadwalAwalId,
                'status' => $pendaftaranStatus,
            ];
            if ($hasEligibilityCols) {
                $pUpdate['kelas_id'] = null;
                $pUpdate['penempatan_oleh_owner'] = false;
            }
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER;
                $pUpdate['batas_waktu_pilihan_at'] = null;
                $pUpdate['pengingat_pilihan_sent_at'] = null;
            }
            $pendaftaran->update($pUpdate);

            // Sinkronkan waiting_list yang masih aktif (belum ditempatkan) agar level_id/kelas_id lama tidak tertinggal
            $existingWl = WaitingList::where('pendaftaran_id', $pendaftaran->id)
                ->where('status', '!=', 'Ditempatkan')
                ->first();
            if ($existingWl) {
                $wlSync = [
                    'kelas_id' => null,
                    'status' => $wlStatus,
                ];
                if ($hasWlGroupCols) {
                    $wlSync['level_id'] = $levelId;
                    $wlSync['jadwal_id'] = $jadwalAwalId;
                }
                $existingWl->update($wlSync);
            }

            if ($pendaftaran->siswa) {
                $pendaftaran->siswa->update([
                    'status' => $pendaftaranStatus,
                ]);

                $levelName = $tes->level ? trim($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : 'Kelompok tujuan';
                $jadwalName = $tes->jadwalAwal ? $tes->jadwalAwal->deskripsi : ($tes->jadwal ? $tes->jadwal->deskripsi : '-');

                Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
                Notifikasi::create([
                    'siswa_id' => $pendaftaran->siswa_id,
                    'jenis_notifikasi' => 'Penempatan',
                    'judul' => 'Hasil Tes & Penempatan Ditetapkan Owner',
                    'pesan' => $acceptingClass
                        ? "Owner IEC telah mengevaluasi tes penempatan Anda dan menetapkan {$levelName} dengan jadwal pilihan awal ({$jadwalName}) tersedia. Menunggu pengiriman penawaran konfirmasi dari Owner."
                        : "Owner IEC telah mengevaluasi hasil tes Anda dan menetapkan {$levelName}. Jadwal pilihan awal ({$jadwalName}) saat ini {$statusJadwalAwal}. Menunggu pengiriman penawaran jadwal dari Owner.",
                    'tanggal_kirim' => now(),
                    'status_baca' => false,
                ]);
            }

            return $tes->fresh(['pendaftaran', 'siswa', 'level', 'jadwal', 'jadwalAwal', 'jadwalAkhir', 'kelas']);
        });

        return $tes;
    }

    /**
     * Owner menetapkan jadwal hadir tes penempatan offline (hari, tanggal & jam WITA)
     * bagi siswa pernah kursus dan mengirim notifikasi ke portal siswa (+ WhatsApp jika aktif).
     */
    public function schedulePlacementTestByOwner(
        Pendaftaran $pendaftaran,
        Carbon $jadwalTesAtUtc,
        ?string $catatanJadwalTes,
        int $ownerId
    ): TesPenempatan {
        if (!$this->isPriorCourseStudent($pendaftaran)) {
            throw new InvalidArgumentException('Penjadwalan tes penempatan hanya berlaku untuk siswa yang pernah mengikuti kursus.');
        }

        $pendaftaran->loadMissing(['siswa', 'jadwal']);
        $cleanCatatan = $catatanJadwalTes !== null && trim($catatanJadwalTes) !== ''
            ? trim($catatanJadwalTes)
            : null;

        $tes = DB::transaction(function () use ($pendaftaran, $jadwalTesAtUtc, $cleanCatatan, $ownerId) {
            $existing = Schema::hasTable('tes_penempatans')
                ? TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first()
                : null;

            $tesPayload = [
                'siswa_id' => $pendaftaran->siswa_id,
                'owner_id' => $existing && $existing->owner_id ? $existing->owner_id : $ownerId,
                'jadwal_id' => $existing && $existing->jadwal_id ? $existing->jadwal_id : $pendaftaran->jadwal_id,
                'status_hasil' => $existing && $existing->status_hasil ? $existing->status_hasil : TesPenempatan::STATUS_BELUM_DINILAI,
                'jadwal_tes_at' => $jadwalTesAtUtc,
                'jadwal_tes_dikirim_at' => now(),
                'catatan_jadwal_tes' => $cleanCatatan,
            ];

            if (Schema::hasColumn('tes_penempatans', 'jadwal_awal_id')) {
                $tesPayload['jadwal_awal_id'] = $existing && $existing->jadwal_awal_id
                    ? $existing->jadwal_awal_id
                    : $pendaftaran->jadwal_id;
            }

            $saved = TesPenempatan::updateOrCreate(
                ['pendaftaran_id' => $pendaftaran->id],
                $tesPayload
            );

            if ($pendaftaran->siswa_id && Schema::hasTable('notifikasis')) {
                $jadwalLabel = $saved->formattedJadwalTes() ?? $jadwalTesAtUtc->copy()->timezone('Asia/Makassar')->format('d M Y • H.i') . ' WITA';
                Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
                Notifikasi::create([
                    'siswa_id' => $pendaftaran->siswa_id,
                    'jenis_notifikasi' => 'Penempatan',
                    'judul' => 'Jadwal Tes Penempatan Offline',
                    'pesan' => "Silakan hadir untuk mengikuti tes penempatan offline pada {$jadwalLabel} di Bimbingan Belajar IEC Parepare."
                        . ($cleanCatatan ? " Catatan: {$cleanCatatan}." : ''),
                    'tanggal_kirim' => now(),
                    'status_baca' => false,
                ]);
            }

            return $saved->fresh(['pendaftaran', 'siswa', 'level', 'jadwal', 'jadwalAwal', 'jadwalAkhir', 'kelas']);
        });

        try {
            $waService = app(WhatsAppService::class);
            if ($waService->isConfigured() && Schema::hasTable('whatsapp_notifications')) {
                $waService->queuePlacementTestScheduleNotification($pendaftaran, $tes);
            }
        } catch (Throwable $e) {
            Log::warning('Placement test schedule WA dispatch skipped/failed', [
                'pendaftaran_id' => $pendaftaran->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $tes;
    }

    /**
     * Owner mengirimkan pemberitahuan bahwa jadwal pilihan awal belum tersedia dan tidak ada
     * jadwal alternatif aktif yang sesuai, sehingga siswa memilih Opsi B (Daftar Minat) atau Opsi C (Batalkan).
     */
    public function sendUnavailableScheduleNoticeByOwner(Pendaftaran $pendaftaran, int $ownerId): TesPenempatan
    {
        if (!$this->isPriorCourseStudent($pendaftaran)) {
            throw new InvalidArgumentException('Pemberitahuan penawaran ini khusus untuk siswa yang pernah mengikuti kursus.');
        }

        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
        $tes = TesPenempatan::where('pendaftaran_id', $pendaftaran->id)->first();
        if (!$tes || !$tes->level_id || !$pendaftaran->level_id) {
            throw new InvalidArgumentException('Harap evaluasi dan tetapkan kategori serta level siswa terlebih dahulu.');
        }

        $jadwalAwalId = (int) ($tes->jadwal_awal_id ?: $pendaftaran->jadwal_id);
        $rules = $this->getRules();

        $updatedTes = DB::transaction(function () use ($pendaftaran, $tes, $ownerId, $jadwalAwalId, $rules) {
            $hasDecisionCols = Schema::hasColumn('tes_penempatans', 'keputusan_siswa');
            $tesUpdate = [
                'owner_id' => $tes->owner_id ?: $ownerId,
                'keputusan_penempatan' => 'Pemberitahuan Jadwal Belum Tersedia Terkirim (Opsi B / C)',
                'status_hasil' => TesPenempatan::STATUS_SUDAH_DINILAI,
            ];
            if ($hasDecisionCols) {
                $tesUpdate['jadwal_awal_id'] = $jadwalAwalId;
                $tesUpdate['keputusan_siswa'] = TesPenempatan::KEPUTUSAN_MENUNGGU;
                $tesUpdate['keputusan_siswa_at'] = null;
            }
            $tes->update($tesUpdate);

            $pUpdate = [
                'status' => 'Menunggu Konfirmasi Siswa',
                'jadwal_id' => $jadwalAwalId,
            ];
            if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $pUpdate['kelas_id'] = null;
            }
            if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                $pUpdate['penempatan_oleh_owner'] = false;
            }
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM;
                $pUpdate['batas_waktu_pilihan_at'] = now()->addHours($rules['batas_waktu_pilihan_jam']);
                $pUpdate['pengingat_pilihan_sent_at'] = null;
            }
            $pendaftaran->update($pUpdate);

            if ($pendaftaran->siswa) {
                $pendaftaran->siswa->update(['status' => 'Menunggu Konfirmasi Siswa']);
                $levelName = $tes->level ? trim($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : 'Kelompok tujuan';
                $jadwalName = $tes->jadwalAwal ? $tes->jadwalAwal->deskripsi : ($pendaftaran->jadwal ? $pendaftaran->jadwal->deskripsi : '-');

                Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
                Notifikasi::create([
                    'siswa_id' => $pendaftaran->siswa_id,
                    'jenis_notifikasi' => 'Penempatan',
                    'judul' => 'Pemberitahuan Penawaran Jadwal (Opsi B / Opsi C)',
                    'pesan' => "Jadwal pilihan awal ({$jadwalName}) untuk {$levelName} belum tersedia dan belum ada jadwal alternatif yang sesuai. Silakan buka menu Penawaran Jadwal untuk memilih Opsi B (Menunggu Pembukaan Kelas) atau Opsi C (Membatalkan Pendaftaran).",
                    'tanggal_kirim' => now(),
                    'status_baca' => false,
                ]);
            }

            return $tes->fresh(['pendaftaran', 'siswa', 'level', 'jadwal', 'jadwalAwal', 'jadwalAkhir', 'kelas']);
        });

        return $updatedTes;
    }

    /**
     * TAHAP A (Opsi B — Daftar Minat):
     * Owner membuka Periode Konfirmasi & Pembayaran DP selama 48 jam untuk kelompok (level_id, jadwal_id).
     * - Menampilkan permintaan konfirmasi kembali kepada SELURUH siswa Daftar Minat pada kelompok tersebut.
     * - TIDAK menganggap siswa otomatis setuju.
     * - TIDAK menjalankan SAW pada Daftar Minat.
     * - TIDAK menambahkan notifikasi eksternal (cukup in-app + Dashboard Siswa).
     */
    public function openConfirmationPeriodByOwner(
        int $levelId,
        int $jadwalId,
        int $ownerId,
        ?string $catatan = null,
        ?string $jenjangGroup = null
    ): array {
        $requestedJenjang = $this->normalizeOptionalJenjangGroup($jenjangGroup);

        $result = DB::transaction(function () use ($levelId, $jadwalId, $ownerId, $catatan, $requestedJenjang) {
            $peminatQuery = Pendaftaran::with(['siswa', 'level', 'jadwal'])
                ->where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS)
                ->when($requestedJenjang !== null, function ($q) use ($requestedJenjang) {
                    $q->whereIn('jenjang_pendidikan', Kelas::rawValuesForJenjangGroup($requestedJenjang));
                })
                ->lockForUpdate();

            $peminatList = $peminatQuery->get();

            if ($peminatList->isEmpty()) {
                throw new InvalidArgumentException('Belum ada siswa pada Daftar Minat (Opsi B) untuk kelompok jenjang, kategori, level, dan jadwal ini.');
            }

            $normalizedJenjang = $requestedJenjang;
            if ($normalizedJenjang === null) {
                $distinctGroups = $peminatList
                    ->map(fn (Pendaftaran $p) => Kelas::normalizeJenjangGroup($p->jenjang_pendidikan))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (count($distinctGroups) > 1) {
                    throw new InvalidArgumentException('Terdapat lebih dari satu kelompok jenjang pada Daftar Minat (' . implode(', ', $distinctGroups) . '); pilih kelompok jenjang secara terpisah sebelum membuka periode 48 jam.');
                }

                $normalizedJenjang = $distinctGroups[0] ?? null;
            }

            $this->syncExpiredConfirmationPeriods($levelId, $jadwalId, $normalizedJenjang);

            $alreadyOpen = Kelas::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->when($normalizedJenjang !== null && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                    $q->forJenjangGroup($normalizedJenjang);
                })
                ->orderByDesc('id')
                ->get()
                ->first(fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k, $normalizedJenjang));

            if ($alreadyOpen) {
                throw new InvalidArgumentException('Kelompok kelas pada jenjang, level, dan jadwal ini sudah dibuka dan sedang aktif.');
            }

            if (Schema::hasTable('periode_pembukaan_kelas')) {
                $activePeriod = PeriodePembukaanKelas::where('level_id', $levelId)
                    ->where('jadwal_id', $jadwalId)
                    ->when($normalizedJenjang !== null && Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                        $q->forJenjangGroup($normalizedJenjang);
                    })
                    ->whereIn('status', [PeriodePembukaanKelas::STATUS_AKTIF, PeriodePembukaanKelas::STATUS_DIPERPANJANG])
                    ->where('batas_akhir_at', '>', now())
                    ->lockForUpdate()
                    ->first();

                if ($activePeriod) {
                    throw new InvalidArgumentException('Periode konfirmasi & pembayaran 48 jam untuk kelompok kelas ini masih aktif hingga ' . $activePeriod->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA. Gunakan tombol Perpanjang jika perlu menambah waktu.');
                }
            }

            $now = now();
            $rules = $this->getRules();
            $durasiJam = max(48, (int) ($rules['batas_waktu_dp_jam'] ?? 48));
            $batasAkhir = $now->copy()->addHours($durasiJam);

            $periodePayload = [
                'level_id' => $levelId,
                'jadwal_id' => $jadwalId,
                'kelas_id' => null,
                'status' => PeriodePembukaanKelas::STATUS_AKTIF,
                'mulai_at' => $now,
                'batas_akhir_at' => $batasAkhir,
                'jumlah_perpanjangan' => 0,
                'dibuka_oleh' => $ownerId,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            ];
            if (Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan') && $normalizedJenjang !== null) {
                $periodePayload['jenjang_pendidikan'] = $normalizedJenjang;
            }

            $periode = PeriodePembukaanKelas::create($periodePayload);

            $level = Level::find($levelId);
            $jadwal = \App\Models\Jadwal::find($jadwalId);
            $namaKelas = $level ? trim($level->jenis_kelas . ' ' . $level->nama_level) : 'Kelas IEC';
            $namaJadwal = $jadwal ? $jadwal->deskripsi : '-';

            foreach ($peminatList as $p) {
                $pUpdate = [
                    'status' => 'Menunggu Konfirmasi 48 Jam',
                    'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    'kelas_id' => null,
                    'penempatan_oleh_owner' => false,
                    'batas_waktu_dp_at' => $batasAkhir,
                    'sumber_dp_pembukaan_kelas' => true,
                ];
                if (Schema::hasColumn('pendaftarans', 'periode_pembukaan_id')) {
                    $pUpdate['periode_pembukaan_id'] = $periode->id;
                    $pUpdate['konfirmasi_pembukaan_status'] = 'menunggu';
                    $pUpdate['konfirmasi_pembukaan_at'] = null;
                    $pUpdate['alasan_tidak_berminat'] = null;
                }
                $p->update($pUpdate);

                WaitingList::where('pendaftaran_id', $p->id)->update([
                    'kelas_id' => null,
                    'status' => 'Menunggu Konfirmasi 48 Jam',
                    'skor_saw' => null,
                    'ranking' => null,
                ]);

                if ($p->siswa_id) {
                    Notifikasi::supersedeUnread($p->siswa_id, 'Penempatan');
                    Notifikasi::create([
                        'siswa_id' => $p->siswa_id,
                        'jenis_notifikasi' => 'Penempatan',
                        'judul' => 'Konfirmasi Minat Kelas — Periode 48 Jam Dibuka',
                        'pesan' => "Owner IEC membuka periode konfirmasi & pembayaran DP selama 48 jam untuk {$namaKelas} ({$namaJadwal}). Konfirmasi minat Anda di Dashboard Siswa sebelum " . $batasAkhir->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA.',
                        'tanggal_kirim' => $now,
                        'status_baca' => false,
                    ]);
                }
            }

            return [
                'periode' => $periode->fresh(['level', 'jadwal']),
                'invited_count' => $peminatList->count(),
                'invited_ids' => $peminatList->pluck('id')->all(),
            ];
        });

        // Kirim pemberitahuan WhatsApp (Fonnte) ke seluruh siswa Opsi B yang diundang untuk konfirmasi 48 jam.
        // Kegagalan WhatsApp dicatat secara terpisah dan tidak membatalkan periode yang sudah dibuka.
        foreach ($result['invited_ids'] as $pId) {
            try {
                $pInvited = Pendaftaran::with(['siswa', 'level', 'jadwal'])->find($pId);
                if ($pInvited) {
                    app(WhatsAppService::class)->queueOptionBConfirmationPeriodNotification($pInvited, $result['periode']);
                }
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim WhatsApp pembukaan periode 48 jam Opsi B', [
                    'pendaftaran_id' => $pId,
                    'periode_id' => $result['periode']->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'periode' => $result['periode'],
            'invited_count' => $result['invited_count'],
        ];
    }

    /**
     * Owner memperpanjang Periode Konfirmasi & Pembayaran DP selama +48 jam.
     */
    public function extendConfirmationPeriodByOwner(
        PeriodePembukaanKelas $periode,
        int $ownerId,
        ?string $catatan = null,
        bool $reopenExpired = true
    ): PeriodePembukaanKelas {
        $syncResult = DB::transaction(function () use ($periode, $catatan, $reopenExpired) {
            $periode = PeriodePembukaanKelas::where('id', $periode->id)->lockForUpdate()->firstOrFail();

            if ($periode->status === PeriodePembukaanKelas::STATUS_RESMI_DIBUKA) {
                throw new InvalidArgumentException('Kelompok kelas untuk periode ini sudah resmi dibuka sehingga tidak perlu diperpanjang.');
            }

            $now = now();
            $baseTime = ($periode->batas_akhir_at && $periode->batas_akhir_at->gt($now))
                ? $periode->batas_akhir_at->copy()
                : $now->copy();
            $newDeadline = $baseTime->addHours(48);

            $periode->update([
                'status' => PeriodePembukaanKelas::STATUS_DIPERPANJANG,
                'batas_akhir_at' => $newDeadline,
                'jumlah_perpanjangan' => (int) $periode->jumlah_perpanjangan + 1,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : $periode->catatan,
            ]);

            $notifyIds = [];

            // Perbarui batas waktu bagi siswa yang masih menunggu konfirmasi atau menunggu DP
            Pendaftaran::where('periode_pembukaan_id', $periode->id)
                ->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                ])
                ->update(['batas_waktu_dp_at' => $newDeadline]);

            if ($reopenExpired) {
                // Aktifkan kembali siswa yang melewati periode 48 jam sebelumnya (tanpa menyentuh yang memilih Tidak Berminat)
                $expiredConf = Pendaftaran::where('periode_pembukaan_id', $periode->id)
                    ->where('status_alur', Pendaftaran::STATUS_ALUR_KEDALUWARSA)
                    ->where('konfirmasi_pembukaan_status', 'kedaluwarsa_konfirmasi')
                    ->get();
                foreach ($expiredConf as $p) {
                    $p->update([
                        'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                        'status' => 'Menunggu Konfirmasi 48 Jam',
                        'konfirmasi_pembukaan_status' => 'menunggu',
                        'batas_waktu_dp_at' => $newDeadline,
                    ]);
                    WaitingList::where('pendaftaran_id', $p->id)->update(['status' => 'Menunggu Konfirmasi 48 Jam']);
                    $notifyIds[] = $p->id;
                }

                $expiredDp = Pendaftaran::where('periode_pembukaan_id', $periode->id)
                    ->where('status_alur', Pendaftaran::STATUS_ALUR_KEDALUWARSA)
                    ->where('konfirmasi_pembukaan_status', 'kedaluwarsa_dp')
                    ->get();
                foreach ($expiredDp as $p) {
                    $p->update([
                        'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                        'status' => 'Menunggu Pembayaran DP',
                        'konfirmasi_pembukaan_status' => 'berminat',
                        'batas_waktu_dp_at' => $newDeadline,
                    ]);
                    WaitingList::where('pendaftaran_id', $p->id)->update(['status' => 'Menunggu Pembayaran']);
                    $notifyIds[] = $p->id;
                }
            }

            // Undang juga siswa Daftar Minat baru yang belum masuk periode ini pada kelompok jenjang, level, dan jadwal yang sama
            $periodeJenjang = Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan')
                ? $this->normalizeOptionalJenjangGroup($periode->jenjang_pendidikan)
                : null;
            $newInterest = Pendaftaran::where('level_id', $periode->level_id)
                ->where('jadwal_id', $periode->jadwal_id)
                ->when($periodeJenjang !== null, function ($q) use ($periodeJenjang) {
                    $q->whereIn('jenjang_pendidikan', Kelas::rawValuesForJenjangGroup($periodeJenjang));
                })
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS)
                ->get();
            foreach ($newInterest as $p) {
                $p->update([
                    'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    'status' => 'Menunggu Konfirmasi 48 Jam',
                    'periode_pembukaan_id' => $periode->id,
                    'konfirmasi_pembukaan_status' => 'menunggu',
                    'batas_waktu_dp_at' => $newDeadline,
                    'sumber_dp_pembukaan_kelas' => true,
                ]);
                WaitingList::where('pendaftaran_id', $p->id)->update([
                    'status' => 'Menunggu Konfirmasi 48 Jam',
                    'skor_saw' => null,
                    'ranking' => null,
                ]);
                $notifyIds[] = $p->id;
            }

            return [
                'periode' => $periode->fresh(['level', 'jadwal']),
                'notify_ids' => array_values(array_unique($notifyIds)),
                'extension_number' => (int) $periode->jumlah_perpanjangan,
            ];
        });

        foreach ($syncResult['notify_ids'] as $pId) {
            try {
                $pNotif = Pendaftaran::with(['siswa', 'level', 'jadwal'])->find($pId);
                if ($pNotif) {
                    app(WhatsAppService::class)->queueOptionBConfirmationPeriodNotification(
                        $pNotif,
                        $syncResult['periode'],
                        $syncResult['extension_number']
                    );
                }
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim WhatsApp perpanjangan periode 48 jam Opsi B', [
                    'pendaftaran_id' => $pId,
                    'periode_id' => $syncResult['periode']->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $syncResult['periode'];
    }

    /**
     * Mengevaluasi batas waktu 48 jam periode konfirmasi & pembayaran DP secara aman:
     * - Belum konfirmasi lewat 48 jam -> status_alur = kedaluwarsa, konfirmasi_pembukaan_status = kedaluwarsa_konfirmasi.
     * - Sudah konfirmasi tapi belum unggah bukti DP lewat 48 jam -> status_alur = kedaluwarsa, konfirmasi_pembukaan_status = kedaluwarsa_dp.
     * - Bukti pembayaran yang SUDAH diunggah sebelum batas waktu TIDAK PERNAH dijadikan kedaluwarsa agar Admin tetap bisa memverifikasinya.
     * - Riwayat minat dan pendaftaran tetap utuh; TIDAK masuk Waiting List SAW.
     */
    public function syncExpiredConfirmationPeriods(?int $levelId = null, ?int $jadwalId = null, ?string $jenjangGroup = null): array
    {
        if (!Schema::hasTable('periode_pembukaan_kelas') || !Schema::hasColumn('pendaftarans', 'periode_pembukaan_id')) {
            return ['expired_konfirmasi' => 0, 'expired_dp' => 0];
        }

        $normalizedJenjang = $this->normalizeOptionalJenjangGroup($jenjangGroup);
        $now = now();
        $expiredPeriods = PeriodePembukaanKelas::whereIn('status', [
            PeriodePembukaanKelas::STATUS_AKTIF,
            PeriodePembukaanKelas::STATUS_DIPERPANJANG,
        ])
            ->where('batas_akhir_at', '<=', $now)
            ->when($levelId, fn ($q) => $q->where('level_id', $levelId))
            ->when($jadwalId, fn ($q) => $q->where('jadwal_id', $jadwalId))
            ->when($normalizedJenjang !== null && Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                $q->forJenjangGroup($normalizedJenjang);
            })
            ->get();

        $expiredKonfirmasi = 0;
        $expiredDp = 0;

        foreach ($expiredPeriods as $periode) {
            // 1. Belum merespons konfirmasi hingga lewat 48 jam
            $unconfirmed = Pendaftaran::with('siswa')
                ->where('periode_pembukaan_id', $periode->id)
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN)
                ->get();

            foreach ($unconfirmed as $p) {
                $p->update([
                    'status_alur' => Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                    'status' => 'Kedaluwarsa',
                    'konfirmasi_pembukaan_status' => 'kedaluwarsa_konfirmasi',
                ]);
                WaitingList::where('pendaftaran_id', $p->id)
                    ->where('status', '!=', 'Ditempatkan')
                    ->update(['status' => 'Kedaluwarsa']);
                $expiredKonfirmasi++;
            }

            // 2. Sudah konfirmasi berminat, tetapi belum membayar / belum mengunggah bukti sampai lewat 48 jam
            $unpaid = Pendaftaran::with('siswa')
                ->where('periode_pembukaan_id', $periode->id)
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_DP)
                ->get();

            foreach ($unpaid as $p) {
                // Lindungi siswa yang SUDAH mengunggah bukti sebelum batas 48 jam (atau sudah terverifikasi)
                $hasSubmittedOrVerified = !empty($p->bukti_pembayaran)
                    || $this->waitingListService->isPaymentVerified($p)
                    || (Schema::hasTable('pembayaran_transaksis')
                        && PembayaranTransaksi::where('pendaftaran_id', $p->id)
                            ->whereIn('status', array_merge(PembayaranTransaksi::PENDING_STATUSES, [PembayaranTransaksi::STATUS_TERVERIFIKASI]))
                            ->exists());

                if ($hasSubmittedOrVerified) {
                    continue;
                }

                $p->update([
                    'status_alur' => Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                    'status' => 'Kedaluwarsa',
                    'konfirmasi_pembukaan_status' => 'kedaluwarsa_dp',
                ]);
                WaitingList::where('pendaftaran_id', $p->id)
                    ->where('status', '!=', 'Ditempatkan')
                    ->update(['status' => 'Kedaluwarsa']);
                $expiredDp++;
            }
        }

        return [
            'expired_konfirmasi' => $expiredKonfirmasi,
            'expired_dp' => $expiredDp,
        ];
    }

    /**
     * Menghubungkan seluruh siswa DP terverifikasi pra-pembukaan (kelas_id = null, waiting_list_type = penempatan)
     * ke kelas baru yang baru saja resmi dibuka oleh Owner.
     * - TIDAK menduplikasi baris waiting_lists.
     * - TIDAK menandai siswa sudah ditempatkan (status tetap 'Menunggu' untuk dihitung SAW oleh Admin).
     * - TIDAK menjalankan SAW pada siswa Daftar Minat yang belum bayar DP.
     */
    public function linkWaitingStudentsToNewClass(Kelas $newClass): int
    {
        if (!Schema::hasColumn('waiting_lists', 'level_id') || !Schema::hasColumn('waiting_lists', 'jadwal_id')) {
            return 0;
        }

        $newClass->loadMissing(['level', 'jadwal']);
        if (!$this->waitingListService->isClassAcceptingStudents($newClass)) {
            return 0;
        }

        $classJenjang = Schema::hasColumn('kelas', 'jenjang_pendidikan')
            ? $this->normalizeOptionalJenjangGroup($newClass->jenjang_pendidikan)
            : null;
        if (Schema::hasColumn('kelas', 'jenjang_pendidikan') && $classJenjang === null) {
            return 0;
        }

        $verifiedPreOpeningWls = WaitingList::with('pendaftaran')
            ->whereNull('kelas_id')
            ->where('level_id', $newClass->level_id)
            ->where('jadwal_id', $newClass->jadwal_id)
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->where('status', 'Menunggu')
            ->whereHas('pendaftaran', function ($q) use ($classJenjang) {
                $q->where('status_pembayaran', 'Terverifikasi');
                if ($classJenjang !== null) {
                    $q->whereIn('jenjang_pendidikan', Kelas::rawValuesForJenjangGroup($classJenjang));
                }
            })
            ->orderBy('id')
            ->get();

        $linked = 0;
        foreach ($verifiedPreOpeningWls as $wl) {
            $wl->update([
                'kelas_id' => $newClass->id,
                'status' => 'Menunggu',
            ]);

            if ($wl->pendaftaran) {
                $pUpdate = [
                    'kelas_id' => $newClass->id,
                    'penempatan_oleh_owner' => true,
                    'status' => 'Menunggu dalam Waiting List',
                ];
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_WAITING_LIST;
                    $pUpdate['batas_waktu_dp_at'] = null;
                }
                $wl->pendaftaran->update($pUpdate);
            }

            $linked++;
        }

        return $linked;
    }

    /**
     * Konfirmasi minat kembali siswa Opsi B pada Periode Konfirmasi 48 Jam (atau Track 1):
     * - Jika Masih Berminat: mencatat waktu konfirmasi, status -> menunggu_dp dalam sisa jendela 48 jam.
     *   Baru masuk Waiting List SAW SETELAH siswa bayar DP & Admin memverifikasi!
     * - Jika Tidak Berminat: mencatat tidak_berminat tanpa menghapus riwayat pendaftaran/minat; TIDAK masuk SAW.
     */
    public function confirmTrackOneClassOpening(
        Pendaftaran $pendaftaran,
        bool $bersedia,
        ?string $alasanTidakBerminat = null
    ): array {
        $this->syncExpiredConfirmationPeriods($pendaftaran->level_id, $pendaftaran->jadwal_id, $pendaftaran->jenjang_pendidikan);
        $pendaftaran->refresh();

        $hasPeriode = Schema::hasColumn('pendaftarans', 'periode_pembukaan_id') && $pendaftaran->periode_pembukaan_id !== null;
        if (!$hasPeriode && !$pendaftaran->kelas_id) {
            throw new InvalidArgumentException('Periode konfirmasi pembukaan kelas belum dibuka untuk pendaftaran ini.');
        }

        if (Schema::hasColumn('pendaftarans', 'status_alur') && $pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_KEDALUWARSA) {
            throw new InvalidArgumentException('Periode konfirmasi 48 jam telah berakhir (kedaluwarsa). Hubungi Admin atau tunggu perpanjangan periode dari Owner IEC.');
        }

        if (
            Schema::hasColumn('pendaftarans', 'status_alur')
            && $pendaftaran->status_alur !== Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN
            && !in_array($pendaftaran->status, ['Menunggu Konfirmasi 48 Jam', 'Menunggu Konfirmasi Keikutsertaan'], true)
        ) {
            throw new InvalidArgumentException('Konfirmasi pembukaan kelas tidak tersedia untuk status pendaftaran saat ini.');
        }

        $periode = ($hasPeriode && Schema::hasTable('periode_pembukaan_kelas'))
            ? PeriodePembukaanKelas::find($pendaftaran->periode_pembukaan_id)
            : null;

        if ($periode && now()->gt($periode->batas_akhir_at)) {
            $this->syncExpiredConfirmationPeriods($periode->level_id, $periode->jadwal_id);
            throw new InvalidArgumentException('Periode konfirmasi 48 jam telah berakhir pada ' . $periode->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA.');
        }

        return DB::transaction(function () use ($pendaftaran, $bersedia, $alasanTidakBerminat, $periode) {
            $pendaftaran = Pendaftaran::where('id', $pendaftaran->id)->lockForUpdate()->firstOrFail();
            $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->first();
            $now = now();
            $cleanAlasan = ($alasanTidakBerminat !== null && trim($alasanTidakBerminat) !== '') ? trim($alasanTidakBerminat) : null;

            if (!$bersedia) {
                $pUpdate = [
                    'status' => 'Tidak Melanjutkan Tawaran Kelas',
                    'batas_waktu_dp_at' => null,
                ];
                if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                    $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN;
                }
                if (Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_status')) {
                    $pUpdate['konfirmasi_pembukaan_status'] = 'tidak_berminat';
                    $pUpdate['konfirmasi_pembukaan_at'] = $now;
                    $pUpdate['alasan_tidak_berminat'] = $cleanAlasan;
                }
                $pendaftaran->update($pUpdate);

                if ($wl) {
                    $wl->update([
                        'status' => 'Tidak Berminat',
                        'skor_saw' => null,
                        'ranking' => null,
                    ]);
                }

                return [
                    'redirect' => 'siswa.dashboard',
                    'message' => 'Keputusan Anda tercatat (Tidak Berminat). Riwayat pendaftaran dan minat Anda tetap tersimpan dengan aman dan Anda tidak dimasukkan ke Waiting List SAW.',
                ];
            }

            $batasDpAt = $periode ? $periode->batas_akhir_at : ($pendaftaran->batas_waktu_dp_at ?? $now->copy()->addHours(48));

            $pUpdate = [
                'status' => 'Menunggu Pembayaran DP',
                'batas_waktu_dp_at' => $batasDpAt,
                'sumber_dp_pembukaan_kelas' => true,
            ];
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
            }
            if (Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_status')) {
                $pUpdate['konfirmasi_pembukaan_status'] = 'berminat';
                $pUpdate['konfirmasi_pembukaan_at'] = $now;
            }
            $pendaftaran->update($pUpdate);

            if ($wl) {
                $wl->update([
                    'status' => 'Menunggu Pembayaran',
                    'skor_saw' => null,
                    'ranking' => null,
                ]);
            }
            if ($pendaftaran->siswa) {
                $pendaftaran->siswa->update(['status' => 'Menunggu Pembayaran']);
            }

            if ($pendaftaran->kelas_id && Schema::hasTable('penawaran_jadwals')) {
                $nextOrder = ((int) PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->max('urutan_penawaran')) + 1;
                PenawaranJadwal::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'kelas_id' => $pendaftaran->kelas_id,
                    'urutan_penawaran' => $nextOrder,
                    'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                    'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                    'offered_at' => $now,
                    'responded_at' => $now,
                ]);
            }

            return [
                'redirect' => 'siswa.pembayaran',
                'message' => 'Konfirmasi minat Anda tercatat. Silakan selesaikan pembayaran DP sebelum ' . $batasDpAt->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA agar dapat diverifikasi Admin dan masuk Waiting List resmi.',
            ];
        });
    }

    /**
     * Returns per-(level_id, jadwal_id) waiting counts and prerequisite status (strictly per group, never mixed).
     */
    public function getPrerequisiteAndQueueStatus(array $rules): array
    {
        $allKelas = Kelas::with(['level', 'jadwal'])->get();

        $periodeSelesaiTotal = 0;
        $ujianTerlaksanaTotal = 0;
        foreach ($allKelas as $k) {
            if (mb_strtolower(trim((string) $k->status_periode)) === 'selesai') {
                $periodeSelesaiTotal++;
            }
            $rawUjian = mb_strtolower(trim((string) $k->status_ujian));
            if ($rawUjian === 'terlaksana') {
                $ujianTerlaksanaTotal++;
            }
        }

        $totalKelas = $allKelas->count();

        // Pisahkan antrean per kelompok (jenjang_group, level_id, jadwal_id):
        // 1) Daftar Minat Opsi B (belum bayar DP) vs 2) Waiting List resmi DP Terverifikasi Admin
        $queueByGroup = collect();
        if (Schema::hasColumn('waiting_lists', 'level_id') && Schema::hasColumn('waiting_lists', 'jadwal_id')) {
            $minSiswa = max(self::MIN_SISWA_PEMBUKAAN, (int) ($rules['min_siswa'] ?? self::MIN_SISWA_PEMBUKAAN));
            $maxSiswa = min(self::MAX_SISWA_PEMBUKAAN, max($minSiswa, (int) ($rules['max_siswa'] ?? self::MAX_SISWA_PEMBUKAAN)));

            $peminatByGroup = WaitingList::with(['level', 'jadwal', 'pendaftaran'])
                ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                    $q->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS);
                })
                ->where('status', 'Menunggu Pembukaan Kelas')
                ->whereNotNull('level_id')
                ->whereNotNull('jadwal_id')
                ->get()
                ->groupBy(function (WaitingList $wl) {
                    $jenjang = Kelas::normalizeJenjangGroup($wl->pendaftaran?->jenjang_pendidikan) ?? 'Umum';
                    return $wl->level_id . ':' . $wl->jadwal_id . ':' . $jenjang;
                });

            $dpVerifiedByGroup = WaitingList::with(['level', 'jadwal', 'pendaftaran'])
                ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                    $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                })
                ->where('status', 'Menunggu')
                ->whereNotNull('level_id')
                ->whereNotNull('jadwal_id')
                ->whereHas('pendaftaran', function ($q) {
                    $q->where('status_pembayaran', 'Terverifikasi')
                        ->where('status', '!=', 'Ditempatkan');
                })
                ->get()
                ->groupBy(function (WaitingList $wl) {
                    $jenjang = Kelas::normalizeJenjangGroup($wl->pendaftaran?->jenjang_pendidikan) ?? 'Umum';
                    return $wl->level_id . ':' . $wl->jadwal_id . ':' . $jenjang;
                });

            $allGroupKeys = $peminatByGroup->keys()->merge($dpVerifiedByGroup->keys())->unique()->values();

            $queueByGroup = $allGroupKeys->map(function (string $groupKey) use ($peminatByGroup, $dpVerifiedByGroup, $minSiswa, $maxSiswa) {
                $peminatItems = $peminatByGroup->get($groupKey, collect());
                $dpItems = $dpVerifiedByGroup->get($groupKey, collect());
                $sample = $dpItems->first() ?? $peminatItems->first();

                $jenjang = Kelas::normalizeJenjangGroup($sample->pendaftaran?->jenjang_pendidikan) ?? 'Umum';
                $peminatCount = $peminatItems->count();
                $dpVerifiedCount = $dpItems->count();
                $kekurangan = max(0, $minSiswa - $dpVerifiedCount);
                $memenuhiMinimal = $dpVerifiedCount >= $minSiswa;

                $kelompokNama = $sample->level ? trim($sample->level->jenis_kelas . ' ' . $sample->level->nama_level) : '-';

                return [
                    'level_id' => $sample->level_id,
                    'jadwal_id' => $sample->jadwal_id,
                    'jenjang_pendidikan' => $jenjang,
                    'kelompok' => $kelompokNama,
                    'kelompok_lengkap' => $kelompokNama . ' – ' . $jenjang,
                    'jadwal' => $sample->jadwal ? $sample->jadwal->deskripsi : '-',
                    'jumlah_antrean' => $peminatCount,
                    'jumlah_peminat' => $peminatCount,
                    'jumlah_dp_terverifikasi' => $dpVerifiedCount,
                    'min_siswa' => $minSiswa,
                    'max_siswa' => $maxSiswa,
                    'kekurangan_siswa' => $kekurangan,
                    'memenuhi_minimal' => $memenuhiMinimal,
                    'status_pembukaan' => $memenuhiMinimal
                        ? 'Memenuhi Batas Minimum'
                        : self::STATUS_TIDAK_DAPAT_DIBUKA,
                ];
            })->values();
        }

        return [
            'total_kelas' => $totalKelas,
            'periode_selesai_count' => $periodeSelesaiTotal,
            'ujian_terlaksana_count' => $ujianTerlaksanaTotal,
            'periode_terpenuhi' => $totalKelas > 0 && $periodeSelesaiTotal > 0,
            'ujian_terpenuhi' => $totalKelas > 0 && $ujianTerlaksanaTotal > 0,
            'queue_by_group' => $queueByGroup,
        ];
    }

    /**
     * Evaluasi kelayakan pembukaan kelompok kelas (Arsitektur 2 Tahap + Rule-Based IF-THEN):
     * - Tahap A (Periode Konfirmasi & DP 48 Jam): dapat dibuka Owner saat ada Daftar Minat Opsi B.
     * - Tahap B (Pengesahan Pembukaan Kelas Resmi): WAJIB minimal 5 siswa DP Terverifikasi Admin.
     *   Kandidat DP Terverifikasi BOLEH > 13 (tidak ditolak!); kapasitas kelas tetap maks 13 saat penempatan SAW.
     */
    public function evaluateGroupEligibility(int $levelId, int $jadwalId, ?array $rules = null, ?string $jenjangGroup = null): array
    {
        $normalizedJenjang = $this->normalizeOptionalJenjangGroup($jenjangGroup);
        $this->syncExpiredConfirmationPeriods($levelId, $jadwalId, $normalizedJenjang);

        $rules = $rules ?? $this->getRules();
        $hasAlur = Schema::hasColumn('pendaftarans', 'status_alur');
        $rawJenjangValues = $normalizedJenjang !== null ? Kelas::rawValuesForJenjangGroup($normalizedJenjang) : null;

        // 1. Peminat Daftar Minat Opsi B (belum membayar DP — TIDAK dihitung sebagai DP terverifikasi!)
        $peminatMenungguPeriodeCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($rawJenjangValues !== null, fn ($q) => $q->whereIn('jenjang_pendidikan', $rawJenjangValues))
            ->when($hasAlur, function ($q) {
                $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->count();

        $peminatMenungguKonfirmasiCount = $hasAlur
            ? Pendaftaran::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->when($rawJenjangValues !== null, fn ($q) => $q->whereIn('jenjang_pendidikan', $rawJenjangValues))
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN)
                ->count()
            : 0;

        $peminatCount = $peminatMenungguPeriodeCount + $peminatMenungguKonfirmasiCount;

        $konfirmasiBerminatCount = ($hasAlur && Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_status'))
            ? Pendaftaran::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->when($rawJenjangValues !== null, fn ($q) => $q->whereIn('jenjang_pendidikan', $rawJenjangValues))
                ->where('konfirmasi_pembukaan_status', 'berminat')
                ->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                ])
                ->count()
            : 0;

        // 2. Siswa DP Terverifikasi Admin (syarat mutlak minimal 5 untuk pengesahan pembukaan kelas per kelompok jenjang!)
        $verifiedDpCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($rawJenjangValues !== null, fn ($q) => $q->whereIn('jenjang_pendidikan', $rawJenjangValues))
            ->where('status_pembayaran', 'Terverifikasi')
            ->where('status', '!=', 'Ditempatkan')
            ->whereHas('waitingList', function ($wq) {
                $wq->where('status', 'Menunggu');
                if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                    $wq->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                }
            })
            ->count();

        // 2b. Siswa yang sudah membayar/mengunggah bukti DP tetapi masih menunggu verifikasi Admin (TIDAK masuk hitungan minimal 5!)
        $menungguVerifikasiDpCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($rawJenjangValues !== null, fn ($q) => $q->whereIn('jenjang_pendidikan', $rawJenjangValues))
            ->whereIn('status_pembayaran', [
                'Menunggu Verifikasi',
                'Menunggu Pemeriksaan Admin',
                'Menunggu Konfirmasi Owner',
            ])
            ->where('status', '!=', 'Ditempatkan')
            ->count();

        $sudahBayarDpCount = $verifiedDpCount + $menungguVerifikasiDpCount;
        $jumlahCalon = $verifiedDpCount;

        // 3. Cek periode konfirmasi 48 jam terbaru untuk kelompok ini
        $activePeriode = Schema::hasTable('periode_pembukaan_kelas')
            ? PeriodePembukaanKelas::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->when($normalizedJenjang !== null && Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                    $q->forJenjangGroup($normalizedJenjang);
                })
                ->whereIn('status', [PeriodePembukaanKelas::STATUS_AKTIF, PeriodePembukaanKelas::STATUS_DIPERPANJANG])
                ->latest('id')
                ->first()
            : null;

        // 4. Cek kelas sebelumnya pada jenjang, level & jadwal ini (kelas lama jenjang=null tidak dicampur saat jenjang ditetapkan)
        $existingClasses = Kelas::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($normalizedJenjang !== null && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                $q->forJenjangGroup($normalizedJenjang);
            })
            ->orderByDesc('id')
            ->get();

        $latestKelas = $existingClasses->first();
        $alreadyOpenClass = $existingClasses->first(function (Kelas $k) {
            return $this->waitingListService->isClassAcceptingStudents($k);
        });

        $kelasTersedia = $alreadyOpenClass === null;
        $periodeSelesai = true;
        $ujianTerlaksana = true;

        if ($latestKelas) {
            $periodeSelesai = mb_strtolower(trim((string) $latestKelas->status_periode)) === 'selesai'
                || $this->waitingListService->isClassClosedByMaterial($latestKelas);

            $rawUjian = mb_strtolower(trim((string) $latestKelas->status_ujian));
            $ujianTerlaksana = $rawUjian === 'terlaksana';
        }

        $periodeOk = !$rules['prasyarat_periode_selesai'] || $periodeSelesai;
        $ujianOk = $latestKelas ? $ujianTerlaksana : true;
        $minSiswa = max(self::MIN_SISWA_PEMBUKAAN, (int) ($rules['min_siswa'] ?? self::MIN_SISWA_PEMBUKAAN));
        $maxSiswa = min(self::MAX_SISWA_PEMBUKAAN, max($minSiswa, (int) ($rules['max_siswa'] ?? self::MAX_SISWA_PEMBUKAAN)));
        $kekuranganSiswa = max(0, $minSiswa - $verifiedDpCount);
        $memenuhiBatasMinimum = $verifiedDpCount >= $minSiswa;
        // Kandidat SAW boleh > 13; kapasitas kelas maksimal 13 diterapkan saat penempatan oleh Admin
        $melebihiKuotaMaksimal = false;
        $pendaftaranDitutup = false;

        $alasanParts = [];
        if (!$memenuhiBatasMinimum) {
            $alasanParts[] = self::PESAN_BELUM_MINIMUM
                . " Saat ini {$verifiedDpCount} siswa DP terverifikasi (minimum {$minSiswa} siswa DP terverifikasi, kekurangan {$kekuranganSiswa} siswa; Daftar Minat Opsi B: {$peminatCount} siswa).";
        }
        if (!$periodeOk) {
            $alasanParts[] = 'Periode kelas sebelumnya belum selesai.';
        }
        if (!$ujianOk) {
            $alasanParts[] = 'Ujian kelas sebelumnya belum terlaksana (pembukaan kelompok baru wajib menunggu status ujian Terlaksana).';
        }
        if (!$kelasTersedia) {
            $alasanParts[] = 'Kelompok kelas pada level dan jadwal ini sudah dibuka dan sedang aktif.';
        }

        $isLayak = $memenuhiBatasMinimum
            && $periodeOk
            && $ujianOk
            && $kelasTersedia;

        if (!$kelasTersedia) {
            $statusPembukaan = 'Sudah Dibuka';
        } elseif ($isLayak) {
            $statusPembukaan = 'Layak Dibuka';
        } elseif (!$memenuhiBatasMinimum) {
            $statusPembukaan = $activePeriode && $activePeriode->isActiveWindow()
                ? 'Periode Konfirmasi 48 Jam Aktif'
                : self::STATUS_TIDAK_DAPAT_DIBUKA;
        } elseif (!$ujianOk) {
            $statusPembukaan = 'Menunggu Ujian Terlaksana';
        } else {
            $statusPembukaan = 'Belum Memenuhi Prasyarat';
        }

        $alasan = $isLayak
            ? "Layak dibuka: {$verifiedDpCount} siswa DP terverifikasi Admin (minimum {$minSiswa} siswa; kapasitas kelas maksimal {$maxSiswa} siswa gabungan saat penempatan SAW), periode & ujian siap."
            : implode(' ', $alasanParts);

        $canOpenConfirmationPeriod = $kelasTersedia
            && $peminatMenungguPeriodeCount > 0
            && (!$activePeriode || !$activePeriode->isActiveWindow());

        $canExtendConfirmationPeriod = $kelasTersedia
            && $activePeriode !== null
            && in_array($activePeriode->status, [PeriodePembukaanKelas::STATUS_AKTIF, PeriodePembukaanKelas::STATUS_DIPERPANJANG], true);

        $terisiKelasAktif = $alreadyOpenClass ? (int) $alreadyOpenClass->jumlah_siswa : 0;
        $sisaKapasitas = max(0, $maxSiswa - $terisiKelasAktif);
        $statusKelompokKelas = $alreadyOpenClass ? (string) ($alreadyOpenClass->status ?: 'Dibuka') : 'Belum Dibuka';

        return [
            'level_id' => $levelId,
            'jadwal_id' => $jadwalId,
            'jenjang_pendidikan' => $normalizedJenjang,
            'jumlah_peminat' => $peminatCount,
            'jumlah_peminat_menunggu_periode' => $peminatMenungguPeriodeCount,
            'jumlah_peminat_menunggu_konfirmasi' => $peminatMenungguKonfirmasiCount,
            'jumlah_konfirmasi_berminat' => $konfirmasiBerminatCount,
            'jumlah_sudah_bayar_dp' => $sudahBayarDpCount,
            'jumlah_menunggu_verifikasi' => $menungguVerifikasiDpCount,
            'jumlah_dp_terverifikasi' => $verifiedDpCount,
            'jumlah_waiting_list' => $verifiedDpCount,
            'jumlah_calon_siswa' => $jumlahCalon,
            'min_siswa' => $minSiswa,
            'max_siswa' => $maxSiswa,
            'kapasitas_maksimal' => $maxSiswa,
            'sisa_kapasitas' => $sisaKapasitas,
            'status_kelompok_kelas' => $statusKelompokKelas,
            'kekurangan_siswa' => $kekuranganSiswa,
            'memenuhi_batas_minimum' => $memenuhiBatasMinimum,
            'melebihi_kuota_maksimal' => $melebihiKuotaMaksimal,
            'status_pembukaan' => $statusPembukaan,
            'pesan_minimum' => !$memenuhiBatasMinimum ? self::PESAN_BELUM_MINIMUM : null,
            'pendaftaran_ditutup' => $pendaftaranDitutup,
            'periode_terpenuhi' => $periodeOk,
            'ujian_terpenuhi' => $ujianOk,
            'kelas_tersedia' => $kelasTersedia,
            'is_layak' => $isLayak,
            'alasan' => $alasan,
            'already_open_kelas' => $alreadyOpenClass,
            'active_periode' => $activePeriode,
            'can_open_confirmation_period' => $canOpenConfirmationPeriod,
            'can_extend_confirmation_period' => $canExtendConfirmationPeriod,
        ];
    }

    /**
     * TAHAP B — Pengesahan Pembukaan Kelompok Kelas oleh Owner:
     * Wajib memenuhi >= 5 siswa DP terverifikasi Admin (kandidat boleh > 13).
     * Menghubungkan seluruh siswa DP terverifikasi ke kelas baru (tetap status Menunggu untuk SAW Admin).
     */
    public function openEligibleGroupByOwner(int $levelId, int $jadwalId, array $data = []): array
    {
        return DB::transaction(function () use ($levelId, $jadwalId, $data) {
            $rules = $this->getRules();
            $normalizedJenjang = $this->normalizeOptionalJenjangGroup($data['jenjang_pendidikan'] ?? null);

            if ($normalizedJenjang === null) {
                $candidateGroups = Pendaftaran::where('level_id', $levelId)
                    ->where('jadwal_id', $jadwalId)
                    ->where('status_pembayaran', 'Terverifikasi')
                    ->where('status', '!=', 'Ditempatkan')
                    ->whereHas('waitingList', function ($wq) {
                        $wq->where('status', 'Menunggu');
                        if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                            $wq->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                        }
                    })
                    ->pluck('jenjang_pendidikan')
                    ->map(fn ($j) => Kelas::normalizeJenjangGroup($j))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (count($candidateGroups) > 1) {
                    throw new InvalidArgumentException('Terdapat lebih dari satu kelompok jenjang pada antrean DP terverifikasi (' . implode(', ', $candidateGroups) . '); tentukan kelompok jenjang yang akan dibuka agar tidak tercampur.');
                }

                $normalizedJenjang = $candidateGroups[0] ?? null;
            }

            if ($normalizedJenjang === null && Schema::hasColumn('kelas', 'jenjang_pendidikan')) {
                throw new InvalidArgumentException('Kelompok jenjang pendidikan (SD, SMP, SMA/SMK, atau Umum) wajib ditentukan saat membuka kelompok kelas baru.');
            }

            // Pengaman klik ganda (atomic lock pada kelas aktif di jenjang+level+jadwal ini)
            $existingOpened = Kelas::with(['level', 'jadwal'])
                ->where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->when($normalizedJenjang !== null && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                    $q->forJenjangGroup($normalizedJenjang);
                })
                ->whereNotNull('opened_notified_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existingOpened && $this->waitingListService->isClassAcceptingStudents($existingOpened, $normalizedJenjang)) {
                return [
                    'already_opened' => true,
                    'kelas' => $existingOpened,
                    'notified_count' => 0,
                    'peminat_names' => [],
                    'evaluation' => $this->evaluateGroupEligibility($levelId, $jadwalId, $rules, $normalizedJenjang),
                ];
            }

            $eval = $this->evaluateGroupEligibility($levelId, $jadwalId, $rules, $normalizedJenjang);
            if (!$eval['is_layak']) {
                throw new InvalidArgumentException($eval['alasan']);
            }

            $newClassPayload = [
                'level_id' => $levelId,
                'jadwal_id' => $jadwalId,
                'nama_guru' => !empty($data['nama_guru']) ? trim((string) $data['nama_guru']) : 'Pengajar IEC',
                'periode_mulai' => $data['periode_mulai'] ?? now()->toDateString(),
                'kuota' => min(
                    max(self::MIN_SISWA_PEMBUKAAN, (int) ($data['kuota'] ?? $rules['max_siswa'])),
                    self::MAX_SISWA_PEMBUKAAN
                ),
            ];
            if ($normalizedJenjang !== null) {
                $newClassPayload['jenjang_pendidikan'] = $normalizedJenjang;
            }
            if (!empty($data['nama_kelompok'])) {
                $newClassPayload['nama_kelompok'] = trim((string) $data['nama_kelompok']);
            }

            $newClass = $this->waitingListService->openNewClassGroupByOwner($newClassPayload);

            if (Schema::hasColumn('kelas', 'opened_notified_at')) {
                $newClass->opened_notified_at = now();
                $newClass->save();
            }

            // Tandai periode konfirmasi 48 jam terkait sebagai resmi dibuka
            if (Schema::hasTable('periode_pembukaan_kelas')) {
                PeriodePembukaanKelas::where('level_id', $levelId)
                    ->where('jadwal_id', $jadwalId)
                    ->when($normalizedJenjang !== null && Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan'), function ($q) use ($normalizedJenjang) {
                        $q->forJenjangGroup($normalizedJenjang);
                    })
                    ->whereIn('status', [PeriodePembukaanKelas::STATUS_AKTIF, PeriodePembukaanKelas::STATUS_DIPERPANJANG])
                    ->update([
                        'status' => PeriodePembukaanKelas::STATUS_RESMI_DIBUKA,
                        'kelas_id' => $newClass->id,
                    ]);
            }

            // Simpan catatan evaluasi Rule-Based ke evaluasi_kelas
            if (Schema::hasTable('evaluasi_kelas')) {
                DB::table('evaluasi_kelas')->insert([
                    'kelas_id' => $newClass->id,
                    'aturan_id' => AturanPembukaanKelas::where('kode_aturan', 'MIN_CALON_SISWA')->value('id'),
                    'tgl_evaluasi' => now(),
                    'jumlah_calon_siswa' => $eval['jumlah_dp_terverifikasi'],
                    'hasil' => 'Layak',
                    'status' => 'Dibuka',
                    'catatan' => $eval['alasan'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Hubungkan seluruh siswa DP terverifikasi pra-pembukaan ke kelas baru (tetap status Menunggu untuk SAW Admin!)
            $linkedCount = $this->linkWaitingStudentsToNewClass($newClass);

            return [
                'already_opened' => false,
                'kelas' => $newClass->fresh(['level', 'jadwal']),
                'notified_count' => $linkedCount,
                'peminat_names' => [],
                'evaluation' => $eval,
            ];
        });
    }

    /**
     * Admin mengirim ulang notifikasi bayar DP bagi peminat yang statusnya kedaluwarsa
     * (mengembalikan status kedaluwarsa -> menunggu_dp dengan batas waktu DP baru).
     */
    public function resendExpiredDpNotificationByAdmin(Pendaftaran $pendaftaran): Pendaftaran
    {
        return DB::transaction(function () use ($pendaftaran) {
            $pendaftaran = Pendaftaran::with(['siswa', 'kelas.level', 'kelas.jadwal'])
                ->lockForUpdate()
                ->findOrFail($pendaftaran->id);

            if (!Schema::hasColumn('pendaftarans', 'status_alur') || $pendaftaran->status_alur !== Pendaftaran::STATUS_ALUR_KEDALUWARSA) {
                throw new InvalidArgumentException('Kirim ulang notifikasi DP hanya berlaku untuk siswa berstatus kedaluwarsa.');
            }

            if (!$pendaftaran->sumber_dp_pembukaan_kelas || !$pendaftaran->kelas_id) {
                throw new InvalidArgumentException('Pendaftaran ini bukan peminat pembukaan kelas yang kedaluwarsa bayar DP.');
            }

            $kelas = Kelas::with(['level', 'jadwal'])->find($pendaftaran->kelas_id);
            if (!$kelas || $this->waitingListService->resolveAdmissionStatus($kelas) === 'Ditutup' || $this->waitingListService->resolveClassStatus($kelas) === 'Selesai') {
                throw new InvalidArgumentException('Kelompok kelas terkait sudah ditutup sehingga notifikasi bayar DP tidak dapat dikirim ulang.');
            }

            $rules = $this->getRules();
            $batasDpAt = now()->addHours($rules['batas_waktu_dp_jam']);

            $pendaftaran->update([
                'status' => 'Menunggu Pembayaran DP',
                'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                'batas_waktu_dp_at' => $batasDpAt,
            ]);

            WaitingList::where('pendaftaran_id', $pendaftaran->id)
                ->update(['status' => 'Menunggu Pembayaran']);

            $namaKelas = $kelas->level ? trim($kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level) : 'Kelas IEC';
            $namaJadwal = $kelas->jadwal ? $kelas->jadwal->deskripsi : '-';

            Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');
            Notifikasi::create([
                'siswa_id' => $pendaftaran->siswa_id,
                'jenis_notifikasi' => 'Penempatan',
                'judul' => 'Pengingat Pembayaran DP — Kelas Sudah Dibuka',
                'pesan' => "Admin IEC mengirim ulang kesempatan pembayaran DP untuk kelas {$namaKelas} ({$namaJadwal}). Silakan bayar DP sebelum " . $batasDpAt->format('d M Y, H.i') . ' WITA.',
                'tanggal_kirim' => now(),
                'status_baca' => false,
            ]);

            try {
                app(WhatsAppService::class)->queueClassOpenedNotification(
                    $pendaftaran->fresh(),
                    $kelas,
                    'resend:' . now()->timestamp
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Admin resend DP WhatsApp failed', [
                    'pendaftaran_id' => $pendaftaran->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return $pendaftaran->fresh();
        });
    }
}
