<?php

namespace App\Services;

use App\Models\AturanPembukaanKelas;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Notifikasi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\TesPenempatan;
use App\Models\WaitingList;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class AturanPembukaanService
{
    public function __construct(private WaitingListService $waitingListService) {}

    public function getRules(): array
    {
        $rows = Schema::hasTable('aturan_pembukaan_kelas')
            ? AturanPembukaanKelas::all()->keyBy('kode_aturan')
            : collect();

        $minSiswa = max(1, min(13, (int) ($rows->get('MIN_CALON_SISWA')->nilai_kondisi ?? 5)));
        $maxSiswa = max($minSiswa, min(13, (int) ($rows->get('MAX_CALON_SISWA')->nilai_kondisi ?? 13)));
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
        $minSiswa = max(1, min(13, (int) ($data['min_siswa'] ?? 5)));
        $maxSiswa = max($minSiswa, min(13, (int) ($data['max_siswa'] ?? 13)));

        if ($maxSiswa > 13) {
            throw new InvalidArgumentException('Kapasitas maksimal kelompok kelas IEC adalah 13 siswa.');
        }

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

            // Record an immediately accepted schedule offer so existing DP/Lunas payment flow works seamlessly
            if (Schema::hasTable('penawaran_jadwals')) {
                PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
                    ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                    ->update(['status_penawaran' => PenawaranJadwal::STATUS_DIBATALKAN]);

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
                // Condition 2: Preferred schedule NOT available (Belum Dibuka / Penuh / Ditutup)
                $keputusan = $fullOrClosedClass
                    ? 'Menunggu Keputusan Siswa (' . $statusJadwalAwal . ')'
                    : 'Menunggu Keputusan Siswa (Belum Dibuka)';
                $keputusanSiswa = TesPenempatan::KEPUTUSAN_MENUNGGU;
                $statusHasil = TesPenempatan::STATUS_SUDAH_DINILAI;
                $kelasId = null;
                $wlStatus = !empty($alternatifKelasIds) ? 'Menunggu Keputusan Siswa' : 'Menunggu Pembukaan Kelas';
                $pendaftaranStatus = !empty($alternatifKelasIds) ? 'Menunggu Keputusan Siswa' : 'Menunggu Pembukaan Kelas';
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
                'jadwal_id' => $jadwalId,
                'status' => $pendaftaranStatus,
            ];
            if ($hasEligibilityCols) {
                $pUpdate['kelas_id'] = $kelasId;
                $pUpdate['penempatan_oleh_owner'] = true;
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

            if (!$acceptingClass) {
                $wlPayload = [
                    'kelas_id' => null,
                    'tgl_masuk' => now(),
                    'lama_menunggu' => max(0, (int) now()->diffInDays($pendaftaran->tgl_daftar ?? now())),
                    'status' => $wlStatus,
                ];
                if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                    $wlPayload['waiting_list_type'] = WaitingList::TYPE_PEMBUKAAN_KELAS;
                }
                if ($hasWlGroupCols) {
                    $wlPayload['level_id'] = $levelId;
                    $wlPayload['jadwal_id'] = $jadwalId;
                }

                WaitingList::updateOrCreate(
                    ['pendaftaran_id' => $pendaftaran->id],
                    $wlPayload
                );
            }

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
     * Track 1 -> Class Opened:
     * Links students in "pembukaan_kelas" waiting list matching (level_id, jadwal_id) to the newly opened class,
     * sets status to "Menunggu Konfirmasi Keikutsertaan" (NOT paid yet, NOT in SAW yet),
     * and sends an idempotent WhatsApp notification.
     */
    public function linkWaitingStudentsToNewClass(Kelas $newClass): int
    {
        if (!Schema::hasColumn('waiting_lists', 'level_id') || !Schema::hasColumn('waiting_lists', 'jadwal_id')) {
            return 0;
        }

        $rules = $this->getRules();
        $batasDpAt = now()->addHours($rules['batas_waktu_dp_jam']);
        $hasAlurCols = Schema::hasColumn('pendaftarans', 'status_alur');

        $newClass->loadMissing(['level', 'jadwal']);
        if (!$this->waitingListService->isClassAcceptingStudents($newClass)) {
            return 0;
        }

        // Hitung sisa slot efektif (maksimal 13) dikurangi siswa aktif & siswa yang sedang diproses DP/waiting list di kelas ini
        $maxKuota = min((int) ($newClass->kuota ?? 13), 13);
        $reservedCount = $hasAlurCols
            ? Pendaftaran::where('kelas_id', $newClass->id)
                ->whereIn('status_alur', [
                    Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                    Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                    Pendaftaran::STATUS_ALUR_WAITING_LIST,
                ])
                ->count()
            : 0;
        $sisaSlot = max(0, $maxKuota - (int) ($newClass->jumlah_siswa ?? 0) - $reservedCount);

        if ($sisaSlot <= 0) {
            return 0;
        }

        $waitingRows = WaitingList::with(['pendaftaran.siswa', 'pendaftaran.jadwal'])
            ->whereNull('kelas_id')
            ->where('level_id', $newClass->level_id)
            ->where('jadwal_id', $newClass->jadwal_id)
            ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                $q->where('waiting_list_type', WaitingList::TYPE_PEMBUKAAN_KELAS);
            })
            ->where('status', 'Menunggu Pembukaan Kelas')
            ->whereHas('pendaftaran', function ($q) use ($hasAlurCols) {
                if ($hasAlurCols) {
                    $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
                }
            })
            ->orderBy('id')
            ->get();

        if ($waitingRows->isEmpty()) {
            return 0;
        }

        // Hitung peringkat SAW (C1 Lama Menunggu dari tgl_daftar 40% + C2 Kecocokan Jadwal 35% + C3 Ketersediaan Guru 25%)
        // agar hanya kandidat dengan nilai SAW tertinggi sejumlah $sisaSlot yang dipanggil bayar DP & dikirimi WA.
        $sawInputs = [];
        $wlById = [];
        foreach ($waitingRows as $wl) {
            $wlById[$wl->id] = $wl;
            $tglBasis = ($wl->pendaftaran && $wl->pendaftaran->tgl_daftar)
                ? \Carbon\Carbon::parse($wl->pendaftaran->tgl_daftar)
                : ($wl->tgl_masuk ? \Carbon\Carbon::parse($wl->tgl_masuk) : now());
            $c1 = max(1, (int) $tglBasis->diffInDays(now()) + 1);
            $c2 = ($wl->pendaftaran && (int) $wl->pendaftaran->jadwal_id === (int) $newClass->jadwal_id) ? 3.0 : 2.0;
            $c3 = $this->waitingListService->resolveTeacherAvailabilityScore($wl, $newClass);

            $sawInputs[] = [
                'wl_id' => $wl->id,
                'c1' => $c1,
                'c2' => $c2,
                'c3' => $c3,
            ];
        }

        $kriteriaWeights = \Illuminate\Support\Facades\DB::table('kriteria_saws')->pluck('bobot', 'kode');
        $weights = [
            'C1' => isset($kriteriaWeights['C1']) ? (float) $kriteriaWeights['C1'] : 0.40,
            'C2' => isset($kriteriaWeights['C2']) ? (float) $kriteriaWeights['C2'] : 0.35,
            'C3' => isset($kriteriaWeights['C3']) ? (float) $kriteriaWeights['C3'] : 0.25,
        ];

        $breakdown = $this->waitingListService->buildSawBreakdown($sawInputs, $weights);
        $orderedWaitingRows = collect();
        foreach ($breakdown['rows'] as $row) {
            $wl = $wlById[$row['wl_id']] ?? null;
            if (!$wl) {
                continue;
            }
            $wl->update([
                'skor_saw' => $row['vi'],
                'ranking' => $row['ranking'],
            ]);
            $orderedWaitingRows->push($wl);
        }

        // Ambil HANYA sejumlah $sisaSlot dengan peringkat SAW tertinggi (sisanya tetap Menunggu Pembukaan Kelas)
        $selectedRows = $orderedWaitingRows->take($sisaSlot);

        $linked = 0;
        $namaKelas = $newClass->level ? trim($newClass->level->jenis_kelas . ' ' . $newClass->level->nama_level) : 'Kelas IEC';
        $namaJadwal = $newClass->jadwal ? $newClass->jadwal->deskripsi : '-';

        foreach ($selectedRows as $wl) {
            $wl->update([
                'kelas_id' => $newClass->id,
                'status' => 'Menunggu Pembayaran',
            ]);

            if ($wl->pendaftaran) {
                $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');
                $pUpdate = ['status' => 'Menunggu Pembayaran DP'];
                if ($hasEligibilityCols) {
                    $pUpdate['kelas_id'] = $newClass->id;
                    $pUpdate['penempatan_oleh_owner'] = true;
                }
                if ($hasAlurCols) {
                    $pUpdate['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_DP;
                    $pUpdate['batas_waktu_dp_at'] = $batasDpAt;
                    $pUpdate['sumber_dp_pembukaan_kelas'] = true;
                }
                $wl->pendaftaran->update($pUpdate);

                if (Schema::hasTable('penawaran_jadwals')) {
                    $hasAcceptedForClass = PenawaranJadwal::where('pendaftaran_id', $wl->pendaftaran_id)
                        ->where('kelas_id', $newClass->id)
                        ->where('status_penawaran', PenawaranJadwal::STATUS_DITERIMA)
                        ->exists();

                    if (!$hasAcceptedForClass) {
                        $nextOrder = ((int) PenawaranJadwal::where('pendaftaran_id', $wl->pendaftaran_id)->max('urutan_penawaran')) + 1;
                        PenawaranJadwal::create([
                            'pendaftaran_id' => $wl->pendaftaran_id,
                            'kelas_id' => $newClass->id,
                            'urutan_penawaran' => $nextOrder,
                            'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                            'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                            'offered_at' => now(),
                            'responded_at' => now(),
                        ]);
                    }
                }

                if (Schema::hasTable('tes_penempatans')) {
                    TesPenempatan::where('pendaftaran_id', $wl->pendaftaran_id)->update([
                        'kelas_id' => $newClass->id,
                        'keputusan_penempatan' => 'Kelompok Dibuka (Menunggu Pembayaran DP)',
                        'status_hasil' => TesPenempatan::STATUS_SELESAI_PENEMPATAN,
                    ]);
                }

                // Notifikasi in-app untuk siswa (idempotent per kelas & pendaftaran)
                $notifTitle = 'Kelas Pilihanmu Sudah Dibuka';
                $alreadyNotified = Notifikasi::where('siswa_id', $wl->pendaftaran->siswa_id)
                    ->where('judul', $notifTitle)
                    ->where('pesan', 'like', "%{$namaKelas}%{$namaJadwal}%")
                    ->exists();
                if (!$alreadyNotified) {
                    Notifikasi::create([
                        'siswa_id' => $wl->pendaftaran->siswa_id,
                        'jenis_notifikasi' => 'Penempatan',
                        'judul' => $notifTitle,
                        'pesan' => "Kelas {$namaKelas} ({$namaJadwal}) sudah dibuka oleh Owner IEC. Silakan bayar DP dalam {$rules['batas_waktu_dp_jam']} jam (sebelum " . $batasDpAt->format('d M Y, H.i') . ' WITA).',
                        'tanggal_kirim' => now(),
                        'status_baca' => false,
                    ]);
                }

                // Send idempotent WhatsApp notification (1x per student per class); gagal WA tidak membatalkan perubahan status
                try {
                    app(WhatsAppService::class)->queueClassOpenedNotification($wl->pendaftaran->fresh(), $newClass);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Student class-opened WhatsApp failed', [
                        'pendaftaran_id' => $wl->pendaftaran_id,
                        'kelas_id' => $newClass->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            $linked++;
        }

        return $linked;
    }

    /**
     * Track 1 Student confirms willingness after their awaited class group is officially opened.
     * - If Bersedia: creates accepted offer & transitions to "Menunggu Pembayaran" (ready to upload DP/Lunas).
     *   ONLY after Admin verifies payment does it promote to Track 2 (waiting_list_type = 'penempatan') for SAW!
     * - If Tidak Bersedia: cancels registration cleanly.
     */
    public function confirmTrackOneClassOpening(Pendaftaran $pendaftaran, bool $bersedia): array
    {
        if (!$pendaftaran->kelas_id) {
            throw new InvalidArgumentException('Kelompok kelas belum dibuka untuk pendaftaran ini.');
        }

        return DB::transaction(function () use ($pendaftaran, $bersedia) {
            $wl = WaitingList::where('pendaftaran_id', $pendaftaran->id)->first();

            if (!$bersedia) {
                $pendaftaran->update(['status' => 'Dibatalkan oleh Siswa', 'kelas_id' => null]);
                if ($wl) {
                    $wl->update(['status' => 'Dibatalkan', 'kelas_id' => null]);
                }
                if ($pendaftaran->siswa) {
                    $pendaftaran->siswa->update(['status' => 'Dibatalkan oleh Siswa']);
                }

                return [
                    'redirect' => 'siswa.penawaran-jadwal',
                    'message' => 'Konfirmasi penolakan dicatat. Pendaftaran Anda dibatalkan dan Anda dikeluarkan dari antrean.',
                ];
            }

            $pendaftaran->update(['status' => 'Menunggu Pembayaran']);
            if ($wl) {
                $wl->update(['status' => 'Menunggu Pembayaran']);
            }
            if ($pendaftaran->siswa) {
                $pendaftaran->siswa->update(['status' => 'Menunggu Pembayaran']);
            }

            if (Schema::hasTable('penawaran_jadwals')) {
                $nextOrder = ((int) PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)->max('urutan_penawaran')) + 1;
                PenawaranJadwal::create([
                    'pendaftaran_id' => $pendaftaran->id,
                    'kelas_id' => $pendaftaran->kelas_id,
                    'urutan_penawaran' => $nextOrder,
                    'status_penawaran' => PenawaranJadwal::STATUS_DITERIMA,
                    'status_pengajuan' => PenawaranJadwal::PENGAJUAN_SELESAI,
                    'offered_at' => now(),
                    'responded_at' => now(),
                ]);
            }

            return [
                'redirect' => 'siswa.pembayaran',
                'message' => 'Konfirmasi kesediaan Anda tercatat. Silakan lanjutkan pembayaran DP atau Lunas untuk masuk ke antrean penempatan kelas.',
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
                    return [
                        'level_id' => $first->level_id,
                        'jadwal_id' => $first->jadwal_id,
                        'kelompok' => $first->level ? trim($first->level->jenis_kelas . ' ' . $first->level->nama_level) : '-',
                        'jadwal' => $first->jadwal ? $first->jadwal->deskripsi : '-',
                        'jumlah_antrean' => $count,
                        'memenuhi_minimal' => $count >= $rules['min_siswa'],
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
     * Evaluasi kelayakan pembukaan kelompok kelas (Rule-Based IF-THEN).
     * Jumlah calon siswa = peminat (status_alur = menunggu_pembukaan_kelas, TIDAK termasuk kedaluwarsa)
     * + siswa di waiting_list kelompok itu.
     */
    public function evaluateGroupEligibility(int $levelId, int $jadwalId, ?array $rules = null): array
    {
        $rules = $rules ?? $this->getRules();
        $hasAlur = Schema::hasColumn('pendaftarans', 'status_alur');

        // 1. Peminat aktif (menunggu_pembukaan_kelas — kedaluwarsa TIDAK dihitung)
        $peminatCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($hasAlur, function ($q) {
                $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
            }, function ($q) {
                $q->where('status', 'Menunggu Pembukaan Kelas');
            })
            ->count();

        // 2. Siswa di waiting_list kelompok itu (DP sudah terverifikasi)
        $waitingListCount = Pendaftaran::where('level_id', $levelId)
            ->where('jadwal_id', $jadwalId)
            ->when($hasAlur, function ($q) {
                $q->where('status_alur', Pendaftaran::STATUS_ALUR_WAITING_LIST);
            }, function ($q) {
                $q->where('status_pembayaran', 'Terverifikasi')
                    ->whereHas('waitingList', fn ($wq) => $wq->where('status', 'Menunggu'));
            })
            ->count();

        $jumlahCalon = $peminatCount + $waitingListCount;

        // 3. Cek kelas sebelumnya pada level & jadwal ini (atau level ini)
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
        $ujianOk = !$rules['prasyarat_ujian_terlaksana'] || $ujianTerlaksana;
        $minSiswa = $rules['min_siswa'];
        $maxSiswa = $rules['max_siswa'];
        $pendaftaranDitutup = $jumlahCalon >= $maxSiswa;

        $alasanParts = [];
        if ($jumlahCalon < $minSiswa) {
            $alasanParts[] = "Jumlah calon siswa baru {$jumlahCalon} orang (minimal {$minSiswa} siswa untuk membuka kelompok kelas).";
        }
        if ($jumlahCalon > $maxSiswa) {
            $alasanParts[] = "Jumlah calon siswa melebihi batas maksimal {$maxSiswa} siswa per kelompok.";
        }
        if (!$periodeOk) {
            $alasanParts[] = 'Periode kelas sebelumnya belum selesai.';
        }
        if (!$ujianOk) {
            $alasanParts[] = 'Ujian periode sebelumnya belum dilaksanakan.';
        }
        if (!$kelasTersedia) {
            $alasanParts[] = 'Kelompok kelas pada level dan jadwal ini sudah dibuka dan sedang aktif.';
        }

        $isLayak = $jumlahCalon >= $minSiswa
            && $jumlahCalon <= $maxSiswa
            && $periodeOk
            && $ujianOk
            && $kelasTersedia;

        $alasan = $isLayak
            ? "Layak dibuka: {$jumlahCalon} calon siswa ({$peminatCount} peminat + {$waitingListCount} waiting list), periode & ujian siap, dan kelas tersedia."
            : implode(' ', $alasanParts);

        return [
            'level_id' => $levelId,
            'jadwal_id' => $jadwalId,
            'jumlah_peminat' => $peminatCount,
            'jumlah_waiting_list' => $waitingListCount,
            'jumlah_calon_siswa' => $jumlahCalon,
            'pendaftaran_ditutup' => $pendaftaranDitutup,
            'periode_terpenuhi' => $periodeOk,
            'ujian_terpenuhi' => $ujianOk,
            'kelas_tersedia' => $kelasTersedia,
            'is_layak' => $isLayak,
            'alasan' => $alasan,
            'already_open_kelas' => $alreadyOpenClass,
        ];
    }

    /**
     * Pembukaan kelompok kelas oleh Owner (hanya Owner, aman klik ganda, validasi Rule-Based).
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

            // Ambil daftar peminat sebelum status berubah (untuk ringkasan notifikasi Admin)
            $peminatList = Pendaftaran::with('siswa')
                ->where('level_id', $levelId)
                ->where('jadwal_id', $jadwalId)
                ->when(Schema::hasColumn('pendaftarans', 'status_alur'), function ($q) {
                    $q->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS);
                })
                ->lockForUpdate()
                ->get();

            $peminatNames = $peminatList
                ->map(fn (Pendaftaran $p) => $p->siswa ? $p->siswa->nama : 'Siswa #' . $p->siswa_id)
                ->values()
                ->all();

            $newClass = $this->waitingListService->openNewClassGroupByOwner([
                'level_id' => $levelId,
                'jadwal_id' => $jadwalId,
                'nama_guru' => !empty($data['nama_guru']) ? trim((string) $data['nama_guru']) : 'Pengajar IEC',
                'periode_mulai' => $data['periode_mulai'] ?? now()->toDateString(),
                'kuota' => min((int) ($data['kuota'] ?? $rules['max_siswa']), 13),
            ]);

            if (Schema::hasColumn('kelas', 'opened_notified_at')) {
                $newClass->opened_notified_at = now();
                $newClass->save();
            }

            // Simpan catatan evaluasi Rule-Based ke evaluasi_kelas
            if (Schema::hasTable('evaluasi_kelas')) {
                DB::table('evaluasi_kelas')->insert([
                    'kelas_id' => $newClass->id,
                    'aturan_id' => AturanPembukaanKelas::where('kode_aturan', 'MIN_CALON_SISWA')->value('id'),
                    'tgl_evaluasi' => now(),
                    'jumlah_calon_siswa' => $eval['jumlah_calon_siswa'],
                    'hasil' => 'Layak',
                    'status' => 'Dibuka',
                    'catatan' => $eval['alasan'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Transisikan seluruh peminat menunggu_pembukaan_kelas -> menunggu_dp + batas 48 jam
            $notifiedCount = $this->linkWaitingStudentsToNewClass($newClass);

            // Notifikasi Admin (in-app + WhatsApp via queue, idempotent; kegagalan WA tidak membatalkan pembukaan kelas)
            try {
                app(WhatsAppService::class)->notifyAdminsClassOpened($newClass, $peminatNames);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Admin class-opened notification failed', [
                    'kelas_id' => $newClass->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return [
                'already_opened' => false,
                'kelas' => $newClass->fresh(['level', 'jadwal']),
                'notified_count' => $notifiedCount,
                'peminat_names' => $peminatNames,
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
