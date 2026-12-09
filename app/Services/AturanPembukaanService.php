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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class AturanPembukaanService
{
    public const MIN_SISWA_PEMBUKAAN = 5;
    public const MAX_SISWA_PEMBUKAAN = 13;
    public const STATUS_TIDAK_DAPAT_DIBUKA = 'Tidak Dapat Dibuka';
    public const PESAN_BELUM_MINIMUM = 'Kelas tidak dapat dibuka karena jumlah siswa belum memenuhi batas minimum 5 orang.';

    public function __construct(private WaitingListService $waitingListService) {}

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
    public function evaluateScheduleAvailability(Level $level, int $jadwalId): array
    {
        $matchingClasses = Kelas::with(['level', 'jadwal'])
            ->where('level_id', $level->id)
            ->where('jadwal_id', $jadwalId)
            ->orderByDesc('id')
            ->get();

        $acceptingClass = $matchingClasses->first(
            fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k)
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

            // Default: 'pilih_kelas' -> Re-check quota with row lock before confirming
            $kelas = Kelas::with(['level', 'jadwal'])->lockForUpdate()->find($kelasId);
            if (!$kelas || (int) $kelas->level_id !== (int) $targetLevel->id) {
                throw new InvalidArgumentException('Kelompok kelas yang dipilih tidak sesuai dengan kategori kelas dan level hasil penempatan Anda.');
            }
            if (!$this->waitingListService->isClassAcceptingStudents($kelas)) {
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
                        'keputusan_penempatan' => 'Jadwal Alternatif Disetujui Siswa',
                        'keputusan_siswa' => TesPenempatan::KEPUTUSAN_PILIH_ALTERNATIF,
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

        $jadwalAwalId = (int) ($pendaftaran->jadwal_id ?: $jadwalId);

        // Check existing matching class group for (level_id, jadwal_id)
        $matchingClasses = Kelas::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->orderByDesc('id')
            ->get();

        $acceptingClass = $matchingClasses->first(fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k));
        $fullOrClosedClass = $acceptingClass ? null : $matchingClasses->first();

        $statusJadwalAwal = 'Belum Dibuka';
        if ($acceptingClass) {
            $statusJadwalAwal = 'Tersedia';
        } elseif ($fullOrClosedClass) {
            $statusJadwalAwal = $this->waitingListService->resolveAdmissionStatus($fullOrClosedClass);
        }

        // Snapshot all active alternative class IDs for the EXACT same level_id
        $alternatifKelasIds = $acceptingClass
            ? []
            : Kelas::where('level_id', $levelId)
                ->whereNotNull('jadwal_id')
                ->get()
                ->filter(fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k))
                ->pluck('id')
                ->values()
                ->all();

        $tes = DB::transaction(function () use (
            $pendaftaran,
            $ownerId,
            $komponenNilai,
            $totalNilai,
            $levelId,
            $jadwalId,
            $jadwalAwalId,
            $statusJadwalAwal,
            $alternatifKelasIds,
            $catatanOwner,
            $acceptingClass,
            $fullOrClosedClass
        ) {
            $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');
            $hasWlGroupCols = Schema::hasColumn('waiting_lists', 'level_id')
                && Schema::hasColumn('waiting_lists', 'jadwal_id');
            $hasDecisionCols = Schema::hasColumn('tes_penempatans', 'keputusan_siswa');

            if ($acceptingClass) {
                // Condition 1: Preferred schedule IS available -> directly assign, no repeated offer needed
                $keputusan = 'Kelompok Tersedia (Siap Penempatan)';
                $keputusanSiswa = TesPenempatan::KEPUTUSAN_OTOMATIS_TERSEDIA;
                $statusHasil = TesPenempatan::STATUS_SELESAI_PENEMPATAN;
                $kelasId = $acceptingClass->id;
                $wlStatus = 'Menunggu';
                $pendaftaranStatus = ($hasEligibilityCols && $pendaftaran->status_pembayaran === 'Terverifikasi')
                    ? 'Menunggu dalam Waiting List'
                    : 'Menunggu Pembayaran DP';
            } else {
                // Condition 2: Preferred schedule NOT available (Belum Dibuka / Penuh / Ditutup >= 2 bulan)
                // PENTING: JANGAN langsung menetapkan "Menunggu Pembukaan Kelas" atau memasukkan ke Daftar Minat!
                // Siswa WAJIB menentukan pilihannya sendiri (Opsi A / Opsi B / Opsi C).
                $keputusan = $fullOrClosedClass
                    ? 'Menunggu Keputusan Siswa (' . $statusJadwalAwal . ')'
                    : 'Menunggu Keputusan Siswa (Belum Dibuka)';
                $keputusanSiswa = TesPenempatan::KEPUTUSAN_MENUNGGU;
                $statusHasil = TesPenempatan::STATUS_SUDAH_DINILAI;
                $kelasId = null;
                $wlStatus = 'Menunggu Keputusan Siswa';
                $pendaftaranStatus = 'Menunggu Keputusan Siswa';
            }

            $tesPayload = [
                'siswa_id' => $pendaftaran->siswa_id,
                'owner_id' => $ownerId,
                'komponen_nilai' => !empty($komponenNilai) ? $komponenNilai : null,
                'total_nilai' => $totalNilai,
                'level_id' => $levelId,
                'jadwal_id' => $jadwalId,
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
                $tesPayload['keputusan_siswa_at'] = $acceptingClass ? now() : null;
                $tesPayload['jadwal_akhir_id'] = $acceptingClass ? $jadwalId : null;
            }

            $tes = TesPenempatan::updateOrCreate(
                ['pendaftaran_id' => $pendaftaran->id],
                $tesPayload
            );

            $pUpdate = [
                'level_id' => $levelId,
                'jadwal_id' => $acceptingClass ? $jadwalId : $jadwalAwalId,
                'status' => $pendaftaranStatus,
            ];
            if ($hasEligibilityCols) {
                $pUpdate['kelas_id'] = $kelasId;
                $pUpdate['penempatan_oleh_owner'] = $acceptingClass !== null;
            }
            if (Schema::hasColumn('pendaftarans', 'status_alur')) {
                $rules = $this->getRules();
                if ($acceptingClass) {
                    $pUpdate['status_alur'] = ($hasEligibilityCols && $pendaftaran->status_pembayaran === 'Terverifikasi')
                        ? Pendaftaran::STATUS_ALUR_WAITING_LIST
                        : Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                    $pUpdate['batas_waktu_pilihan_at'] = null;
                    $pUpdate['pengingat_pilihan_sent_at'] = null;
                } else {
                    $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM;
                    $pUpdate['batas_waktu_pilihan_at'] = now()->addHours($rules['batas_waktu_pilihan_jam']);
                    $pUpdate['pengingat_pilihan_sent_at'] = null;
                }
            }
            $pendaftaran->update($pUpdate);

            // Sinkronkan waiting_list yang masih aktif (belum ditempatkan) agar level_id/kelas_id lama (misal Elementary) tidak tertinggal
            $existingWl = WaitingList::where('pendaftaran_id', $pendaftaran->id)
                ->where('status', '!=', 'Ditempatkan')
                ->first();
            if ($existingWl) {
                $wlSync = [
                    'kelas_id' => $kelasId,
                    'status' => $wlStatus,
                ];
                if ($hasWlGroupCols) {
                    $wlSync['level_id'] = $levelId;
                    $wlSync['jadwal_id'] = $jadwalId;
                }
                $existingWl->update($wlSync);
            }

            // Condition 1: auto-create accepted schedule offer so student can proceed directly to DP/Lunas payment
            if ($acceptingClass && Schema::hasTable('penawaran_jadwals')) {
                $nextOrder = ((int) PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->max('urutan_penawaran')) + 1;
                PenawaranJadwal::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'kelas_id' => $acceptingClass->id,
                    'urutan_penawaran' => $nextOrder,
                    'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                    'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                    'offered_at' => now(),
                    'responded_at' => now(),
                ]);
            }

            // CATATAN BISNIS IEC:
            // Ketika !$acceptingClass, JANGAN membuat baris WaitingList / Daftar Minat di sini.
            // Siswa baru masuk Daftar Minat (status_alur = menunggu_pembukaan_kelas, waiting_list_type = pembukaan_kelas)
            // SETELAH siswa secara sadar memilih Opsi B pada halaman Penawaran Jadwal.

            if ($pendaftaran->siswa) {
                $pendaftaran->siswa->update([
                    'status' => $acceptingClass ? 'Menunggu' : $pendaftaranStatus,
                ]);

                $levelName = $tes->level ? trim($tes->level->jenis_kelas . ' ' . $tes->level->nama_level) : 'Kelompok tujuan';
                $jadwalName = $tes->jadwal ? $tes->jadwal->deskripsi : '-';

                Notifikasi::create([
                    'siswa_id' => $pendaftaran->siswa_id,
                    'jenis_notifikasi' => 'Penempatan',
                    'judul' => $acceptingClass ? 'Hasil Tes & Penempatan Ditetapkan Owner' : 'Penawaran Jadwal Alternatif Tersedia',
                    'pesan' => $acceptingClass
                        ? "Owner IEC telah menilai tes penempatan Anda dan menetapkan kelompok {$levelName} ({$jadwalName}). Silakan lanjutkan pembayaran biaya kursus."
                        : "Owner IEC telah menetapkan hasil tes Anda pada {$levelName}. Jadwal pilihan awal ({$jadwalName}) saat ini {$statusJadwalAwal}. Silakan buka menu Penawaran Jadwal untuk menentukan pilihan Anda.",
                    'tanggal_kirim' => now(),
                    'status_baca' => false,
                ]);
            }

            return $tes->fresh(['pendaftaran', 'siswa', 'level', 'jadwal', 'jadwalAwal', 'jadwalAkhir', 'kelas']);
        });

        // Section 7: Send WhatsApp notification when Owner confirms test and preferred schedule is unavailable
        if (!$acceptingClass) {
            app(WhatsAppService::class)->queueAlternativeScheduleOfferNotification($pendaftaran->fresh(), $tes);
        }

        return $tes;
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
        ?string $catatan = null
    ): array {
        return DB::transaction(function () use ($levelId, $jadwalId, $ownerId, $catatan) {
            $this->syncExpiredConfirmationPeriods($levelId, $jadwalId);

            $alreadyOpen = Kelas::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->orderByDesc('id')
                ->get()
                ->first(fn (Kelas $k) => $this->waitingListService->isClassAcceptingStudents($k));

            if ($alreadyOpen) {
                throw new InvalidArgumentException('Kelompok kelas pada level dan jadwal ini sudah dibuka dan sedang aktif.');
            }

            if (Schema::hasTable('periode_pembukaan_kelas')) {
                $activePeriod = PeriodePembukaanKelas::where('level_id', $levelId)
                    ->where('jadwal_id', $jadwalId)
                    ->whereIn('status', [PeriodePembukaanKelas::STATUS_AKTIF, PeriodePembukaanKelas::STATUS_DIPERPANJANG])
                    ->where('batas_akhir_at', '>', now())
                    ->lockForUpdate()
                    ->first();

                if ($activePeriod) {
                    throw new InvalidArgumentException('Periode konfirmasi & pembayaran 48 jam untuk kelompok kelas ini masih aktif hingga ' . $activePeriod->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA. Gunakan tombol Perpanjang jika perlu menambah waktu.');
                }
            }

            $peminatList = Pendaftaran::with(['siswa', 'level', 'jadwal'])
                ->where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS)
                ->lockForUpdate()
                ->get();

            if ($peminatList->isEmpty()) {
                throw new InvalidArgumentException('Belum ada siswa pada Daftar Minat (Opsi B) untuk kategori, level, dan jadwal ini.');
            }

            $now = now();
            $rules = $this->getRules();
            $durasiJam = max(48, (int) ($rules['batas_waktu_dp_jam'] ?? 48));
            $batasAkhir = $now->copy()->addHours($durasiJam);

            $periode = PeriodePembukaanKelas::create([
                'level_id' => $levelId,
                'jadwal_id' => $jadwalId,
                'kelas_id' => null,
                'status' => PeriodePembukaanKelas::STATUS_AKTIF,
                'mulai_at' => $now,
                'batas_akhir_at' => $batasAkhir,
                'jumlah_perpanjangan' => 0,
                'dibuka_oleh' => $ownerId,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            ]);

            $level = Level::find($levelId);
            $jadwal = \App\Models\Jadwal::find($jadwalId);
            $namaKelas = $level ? trim($level->jenis_kelas . ' ' . $level->nama_level) : 'Kelas IEC';
            $namaJadwal = $jadwal ? $jadwal->deskripsi : '-';

            foreach ($peminatList as $p) {
                $pUpdate = [
                    'status' => 'Menunggu Konfirmasi Keikutsertaan',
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
                    'status' => 'Menunggu Konfirmasi Keikutsertaan',
                    'skor_saw' => null,
                    'ranking' => null,
                ]);

                if ($p->siswa_id) {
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
            ];
        });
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
        return DB::transaction(function () use ($periode, $catatan, $reopenExpired) {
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
                        'status' => 'Menunggu Konfirmasi Keikutsertaan',
                        'konfirmasi_pembukaan_status' => 'menunggu',
                        'batas_waktu_dp_at' => $newDeadline,
                    ]);
                    WaitingList::where('pendaftaran_id', $p->id)->update(['status' => 'Menunggu Konfirmasi Keikutsertaan']);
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
                }
            }

            // Undang juga siswa Daftar Minat baru yang belum masuk periode ini pada (level_id, jadwal_id) sama
            $newInterest = Pendaftaran::where('level_id', $periode->level_id)
                ->where('jadwal_id', $periode->jadwal_id)
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS)
                ->get();
            foreach ($newInterest as $p) {
                $p->update([
                    'status_alur' => Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
                    'status' => 'Menunggu Konfirmasi Keikutsertaan',
                    'periode_pembukaan_id' => $periode->id,
                    'konfirmasi_pembukaan_status' => 'menunggu',
                    'batas_waktu_dp_at' => $newDeadline,
                    'sumber_dp_pembukaan_kelas' => true,
                ]);
                WaitingList::where('pendaftaran_id', $p->id)->update([
                    'status' => 'Menunggu Konfirmasi Keikutsertaan',
                    'skor_saw' => null,
                    'ranking' => null,
                ]);
            }

            return $periode->fresh(['level', 'jadwal']);
        });
    }

    /**
     * Mengevaluasi batas waktu 48 jam periode konfirmasi & pembayaran DP secara aman:
     * - Belum konfirmasi lewat 48 jam -> status_alur = kedaluwarsa, konfirmasi_pembukaan_status = kedaluwarsa_konfirmasi.
     * - Sudah konfirmasi tapi belum unggah bukti DP lewat 48 jam -> status_alur = kedaluwarsa, konfirmasi_pembukaan_status = kedaluwarsa_dp.
     * - Bukti pembayaran yang SUDAH diunggah sebelum batas waktu TIDAK PERNAH dijadikan kedaluwarsa agar Admin tetap bisa memverifikasinya.
     * - Riwayat minat dan pendaftaran tetap utuh; TIDAK masuk Waiting List SAW.
     */
    public function syncExpiredConfirmationPeriods(?int $levelId = null, ?int $jadwalId = null): array
    {
        if (!Schema::hasTable('periode_pembukaan_kelas') || !Schema::hasColumn('pendaftarans', 'periode_pembukaan_id')) {
            return ['expired_konfirmasi' => 0, 'expired_dp' => 0];
        }

        $now = now();
        $expiredPeriods = PeriodePembukaanKelas::whereIn('status', [
            PeriodePembukaanKelas::STATUS_AKTIF,
            PeriodePembukaanKelas::STATUS_DIPERPANJANG,
        ])
            ->where('batas_akhir_at', '<=', $now)
            ->when($levelId, fn ($q) => $q->where('level_id', $levelId))
            ->when($jadwalId, fn ($q) => $q->where('jadwal_id', $jadwalId))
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

        $verifiedPreOpeningWls = WaitingList::with('pendaftaran')
            ->whereNull('kelas_id')
            ->where('level_id', $newClass->level_id)
            ->where('jadwal_id', $newClass->jadwal_id)
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
            })
            ->where('status', 'Menunggu')
            ->whereHas('pendaftaran', function ($q) {
                $q->where('status_pembayaran', 'Terverifikasi');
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
        $this->syncExpiredConfirmationPeriods($pendaftaran->level_id, $pendaftaran->jadwal_id);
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
            && $pendaftaran->status !== 'Menunggu Konfirmasi Keikutsertaan'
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
        $kelasIds = $allKelas->pluck('id')->all();

        $examCounts = (Schema::hasTable('hasil_ujians') && !empty($kelasIds))
            ? DB::table('hasil_ujians')
                ->whereIn('kelas_id', $kelasIds)
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id')
            : collect();

        $periodeSelesaiTotal = 0;
        $ujianTerlaksanaTotal = 0;
        foreach ($allKelas as $k) {
            if (mb_strtolower(trim((string) $k->status_periode)) === 'selesai') {
                $periodeSelesaiTotal++;
            }
            $rawUjian = mb_strtolower(trim((string) $k->status_ujian));
            if (in_array($rawUjian, ['terlaksana', 'sudah', 'selesai'], true) || ((int) $examCounts->get($k->id, 0) > 0)) {
                $ujianTerlaksanaTotal++;
            }
        }

        $totalKelas = $allKelas->count();

        // Count Track 1 (Waiting List Pembukaan Kelas) strictly grouped by (level_id, jadwal_id)
        $queueByGroup = collect();
        if (Schema::hasColumn('waiting_lists', 'level_id') && Schema::hasColumn('waiting_lists', 'jadwal_id')) {
            $queueByGroup = WaitingList::with(['level', 'jadwal'])
                ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                    $q->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS);
                })
                ->where('status', 'Menunggu Pembukaan Kelas')
                ->whereNotNull('level_id')
                ->whereNotNull('jadwal_id')
                ->get()
                ->groupBy(fn (WaitingList $wl) => $wl->level_id . ':' . $wl->jadwal_id)
                ->map(function ($items) use ($rules) {
                    $first = $items->first();
                    $count = $items->count();
                    $minSiswa = max(self::MIN_SISWA_PEMBUKAAN, (int) ($rules['min_siswa'] ?? self::MIN_SISWA_PEMBUKAAN));
                    $maxSiswa = min(self::MAX_SISWA_PEMBUKAAN, max($minSiswa, (int) ($rules['max_siswa'] ?? self::MAX_SISWA_PEMBUKAAN)));
                    $kekurangan = max(0, $minSiswa - $count);
                    $memenuhiMinimal = $count >= $minSiswa && $count <= $maxSiswa;

                    return [
                        'level_id' => $first->level_id,
                        'jadwal_id' => $first->jadwal_id,
                        'kelompok' => $first->level ? trim($first->level->jenis_kelas . ' ' . $first->level->nama_level) : '-',
                        'jadwal' => $first->jadwal ? $first->jadwal->deskripsi : '-',
                        'jumlah_antrean' => $count,
                        'min_siswa' => $minSiswa,
                        'max_siswa' => $maxSiswa,
                        'kekurangan_siswa' => $kekurangan,
                        'memenuhi_minimal' => $memenuhiMinimal,
                        'status_pembukaan' => $count < $minSiswa
                            ? self::STATUS_TIDAK_DAPAT_DIBUKA
                            : ($count > $maxSiswa ? 'Melebihi Kuota Maksimal' : 'Memenuhi Batas Minimum'),
                    ];
                })
                ->values();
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
    public function evaluateGroupEligibility(int $levelId, int $jadwalId, ?array $rules = null): array
    {
        $this->syncExpiredConfirmationPeriods($levelId, $jadwalId);

        $rules = $rules ?? $this->getRules();
        $hasAlur = Schema::hasColumn('pendaftarans', 'status_alur');

        // 1. Peminat Daftar Minat Opsi B (belum membayar DP — TIDAK dihitung sebagai DP terverifikasi!)
        $peminatMenungguPeriodeCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($hasAlur, function ($q) {
                $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->count();

        $peminatMenungguKonfirmasiCount = $hasAlur
            ? Pendaftaran::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN)
                ->count()
            : 0;

        $peminatCount = $peminatMenungguPeriodeCount + $peminatMenungguKonfirmasiCount;

        $konfirmasiBerminatCount = ($hasAlur && Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_status'))
            ? Pendaftaran::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->where('konfirmasi_pembukaan_status', 'berminat')
                ->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                ])
                ->count()
            : 0;

        // 2. Siswa DP Terverifikasi Admin (syarat mutlak minimal 5 untuk pengesahan pembukaan kelas!)
        $verifiedDpCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->where('status_pembayaran', 'Terverifikasi')
            ->where('status', '!=', 'Ditempatkan')
            ->whereHas('waitingList', function ($wq) {
                $wq->where('status', 'Menunggu');
                if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                    $wq->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                }
            })
            ->count();

        $jumlahCalon = $verifiedDpCount;

        // 3. Cek periode konfirmasi 48 jam terbaru untuk kelompok ini
        $activePeriode = Schema::hasTable('periode_pembukaan_kelas')
            ? PeriodePembukaanKelas::where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->whereIn('status', [PeriodePembukaanKelas::STATUS_AKTIF, PeriodePembukaanKelas::STATUS_DIPERPANJANG])
                ->latest('id')
                ->first()
            : null;

        // 4. Cek kelas sebelumnya pada level & jadwal ini
        $existingClasses = Kelas::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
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
                || $this->waitingListService->isClassRunningTwoMonths($latestKelas);

            $rawUjian = mb_strtolower(trim((string) $latestKelas->status_ujian));
            $hasExamRows = Schema::hasTable('hasil_ujians')
                && DB::table('hasil_ujians')->where('kelas_id', $latestKelas->id)->exists();
            $ujianTerlaksana = in_array($rawUjian, ['terlaksana', 'sudah', 'selesai'], true) || $hasExamRows;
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

        return [
            'level_id' => $levelId,
            'jadwal_id' => $jadwalId,
            'jumlah_peminat' => $peminatCount,
            'jumlah_peminat_menunggu_periode' => $peminatMenungguPeriodeCount,
            'jumlah_peminat_menunggu_konfirmasi' => $peminatMenungguKonfirmasiCount,
            'jumlah_konfirmasi_berminat' => $konfirmasiBerminatCount,
            'jumlah_dp_terverifikasi' => $verifiedDpCount,
            'jumlah_waiting_list' => $verifiedDpCount,
            'jumlah_calon_siswa' => $jumlahCalon,
            'min_siswa' => $minSiswa,
            'max_siswa' => $maxSiswa,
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

            // Pengaman klik ganda (atomic lock pada kelas aktif di level+jadwal ini)
            $existingOpened = Kelas::with(['level', 'jadwal'])
                ->where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->whereNotNull('opened_notified_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existingOpened && $this->waitingListService->isClassAcceptingStudents($existingOpened)) {
                return [
                    'already_opened' => true,
                    'kelas' => $existingOpened,
                    'notified_count' => 0,
                    'peminat_names' => [],
                    'evaluation' => $this->evaluateGroupEligibility($levelId, $jadwalId, $rules),
                ];
            }

            $eval = $this->evaluateGroupEligibility($levelId, $jadwalId, $rules);
            if (!$eval['is_layak']) {
                throw new InvalidArgumentException($eval['alasan']);
            }

            $newClass = $this->waitingListService->openNewClassGroupByOwner([
                'level_id' => $levelId,
                'jadwal_id' => $jadwalId,
                'nama_guru' => !empty($data['nama_guru']) ? trim((string) $data['nama_guru']) : 'Pengajar IEC',
                'periode_mulai' => $data['periode_mulai'] ?? now()->toDateString(),
                'kuota' => min(
                    max(self::MIN_SISWA_PEMBUKAAN, (int) ($data['kuota'] ?? $rules['max_siswa'])),
                    self::MAX_SISWA_PEMBUKAAN
                ),
            ]);

            if (Schema::hasColumn('kelas', 'opened_notified_at')) {
                $newClass->opened_notified_at = now();
                $newClass->save();
            }

            // Tandai periode konfirmasi 48 jam terkait sebagai resmi dibuka
            if (Schema::hasTable('periode_pembukaan_kelas')) {
                PeriodePembukaanKelas::where('level_id', $levelId)
                    ->where('jadwal_id', $jadwalId)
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
