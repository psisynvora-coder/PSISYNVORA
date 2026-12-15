<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\PenawaranJadwal;
use App\Models\QrisSetting;
use App\Models\User;
use App\Models\WaitingList;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class SiswaDashboardController extends Controller
{
    public function index()
    {
        return view('siswa.dashboard', $this->resolveStudentState(Auth::user()));
    }

    public function informasiKelas()
    {
        $state = $this->resolveStudentState(Auth::user());
        $service = new WaitingListService();

        $studentLevelId = $state['resolvedLevelId'] ?? $state['pendaftaran']?->level_id;
        $placedKelasId = $state['penempatanRecord']?->kelas_id;
        $programOrder = [
            'children' => 1,
            'elementary' => 2,
            'intermediate' => 3,
            'conversation' => 4,
        ];

        $kelasBerjalan = Kelas::with(['level', 'jadwal'])
            ->whereNotNull('jadwal_id')
            ->when(Schema::hasColumn('kelas', 'jenjang_pendidikan'), fn ($q) => $q->whereNotNull('jenjang_pendidikan'))
            ->get()
            ->filter(function (Kelas $kelas) use ($service) {
                if (!$kelas->level || !$kelas->jadwal) {
                    return false;
                }

                return $service->resolveClassStatus($kelas) === 'Berjalan';
            })
            ->map(function (Kelas $kelas) use ($service, $studentLevelId, $placedKelasId) {
                $kapasitas = min((int) ($kelas->kuota ?? 13), 13);
                $jumlahSiswa = (int) ($kelas->jumlah_siswa ?? 0);
                $statusPenerimaan = $service->resolveAdmissionStatus($kelas);
                $sisaTempat = $statusPenerimaan === 'Aktif' ? max(0, $kapasitas - $jumlahSiswa) : 0;

                return [
                    'id' => $kelas->id,
                    'level_id' => $kelas->level_id,
                    'jenjang_pendidikan' => Kelas::normalizeJenjangGroup($kelas->jenjang_pendidikan),
                    'is_kelas_historis' => $kelas->requiresOwnerJenjangAssignment(),
                    'jenis_kelas' => $kelas->level->jenis_kelas,
                    'nama_level' => $kelas->level->nama_level,
                    'nama_kelas' => trim($kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level),
                    'nama_kelompok_lengkap' => $kelas->displayCleanGroupName(),
                    'jadwal' => $kelas->jadwal->deskripsi,
                    'nama_guru' => $kelas->nama_guru ? trim((string) $kelas->nama_guru) : null,
                    'jumlah_siswa' => $jumlahSiswa,
                    'kapasitas' => $kapasitas,
                    'sisa_tempat' => $sisaTempat,
                    'status_penerimaan' => $statusPenerimaan,
                    'is_kelas_siswa' => $placedKelasId !== null && (int) $placedKelasId === (int) $kelas->id,
                    'is_sesuai_level' => $studentLevelId !== null && (int) $studentLevelId === (int) $kelas->level_id,
                ];
            })
            ->sortBy(function (array $item) use ($programOrder) {
                $priority = $item['is_kelas_siswa'] ? 0 : ($item['is_sesuai_level'] ? 1 : 2);
                $availRank = match ($item['status_penerimaan']) {
                    'Aktif' => 0,
                    'Penuh' => 1,
                    default => 2,
                };
                $progRank = $programOrder[mb_strtolower($item['jenis_kelas'])] ?? 9;

                return sprintf('%d-%d-%d-%s-%s', $priority, $availRank, $progRank, $item['nama_level'], $item['jadwal']);
            })
            ->values();

        return view('siswa.informasi-kelas', array_merge($state, [
            'kelasBerjalan' => $kelasBerjalan,
        ]));
    }

    public function statusWaitingList()
    {
        return view('siswa.status-waiting-list', $this->resolveStudentState(Auth::user()));
    }

    public function posisiAntrean()
    {
        return view('siswa.posisi-antrean', $this->resolveStudentState(Auth::user()));
    }

    public function konfirmasi()
    {
        return view('siswa.konfirmasi', $this->resolveStudentState(Auth::user()));
    }

    public function submitKonfirmasi(Request $request)
    {
        $request->validate([
            'status_konfirmasi' => ['required', 'in:Bersedia,Tidak Bersedia'],
        ], [
            'status_konfirmasi.required' => 'Silakan pilih status konfirmasi keikutsertaan.',
            'status_konfirmasi.in' => 'Pilihan konfirmasi tidak valid.',
        ]);

        $state = $this->resolveStudentState(Auth::user());

        if (!$state['isPlaced'] || !$state['penempatanRecord']) {
            return redirect()->route('siswa.konfirmasi')
                ->withErrors(['konfirmasi' => 'Konfirmasi keikutsertaan belum tersedia karena penempatan kelas belum ditetapkan.']);
        }

        if ($state['konfirmasi']) {
            return redirect()->route('siswa.konfirmasi')
                ->with('success', 'Konfirmasi keikutsertaan Anda sudah tercatat sebelumnya.');
        }

        DB::table('konfirmasi_keikutsertaans')->insert([
            'penempatan_kelas_id' => $state['penempatanRecord']->id,
            'status_konfirmasi' => $request->input('status_konfirmasi'),
            'tgl_konfirmasi' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($state['pendaftaran'] && Schema::hasColumn('pendaftarans', 'status_alur')) {
            $newAlur = $request->input('status_konfirmasi') === 'Bersedia'
                ? \App\Models\Pendaftaran::STATUS_ALUR_DIKONFIRMASI
                : \App\Models\Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA;
            $state['pendaftaran']->update([
                'status_alur' => $newAlur,
            ]);
        }

        return redirect()->route('siswa.konfirmasi')
            ->with('success', 'Terima kasih. Konfirmasi keikutsertaan Anda (' . $request->input('status_konfirmasi') . ') berhasil disimpan.');
    }

    public function notifikasi()
    {
        return view('siswa.notifikasi', $this->resolveStudentState(Auth::user()));
    }

    public function markNotifikasiRead(int $id)
    {
        $user = Auth::user();
        $siswa = $user ? $user->siswa()->first() : null;

        if ($siswa) {
            Notifikasi::where('id', $id)
                ->where('siswa_id', $siswa->id)
                ->update(['status_baca' => true]);
        }

        return redirect()->route('siswa.notifikasi');
    }

    public function updateWhatsappConsent(Request $request)
    {
        $request->validate([
            'action' => ['required', 'in:grant,revoke'],
        ]);

        $user = Auth::user();
        $siswa = $user ? $user->siswa()->first() : null;

        if ($siswa && Schema::hasColumn('siswas', 'whatsapp_consent')) {
            if ($request->input('action') === 'revoke') {
                $siswa->update([
                    'whatsapp_consent' => false,
                    'whatsapp_consent_revoked_at' => now(),
                ]);
                $msg = 'Persetujuan notifikasi WhatsApp berhasil dicabut. Anda tidak akan menerima notifikasi WhatsApp otomatis berikutnya.';
            } else {
                $siswa->update([
                    'whatsapp_consent' => true,
                    'whatsapp_consent_at' => now(),
                    'whatsapp_consent_revoked_at' => null,
                ]);
                $msg = 'Persetujuan notifikasi WhatsApp berhasil diaktifkan.';
            }

            return redirect()->route('siswa.notifikasi')->with('success', $msg);
        }

        return redirect()->route('siswa.notifikasi');
    }

    public function pembayaran()
    {
        return view('siswa.pembayaran', $this->resolveStudentState(Auth::user()));
    }

    public function penawaranJadwal(\App\Services\AturanPembukaanService $aturanService, WaitingListService $waitingListService)
    {
        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];
        $resolvedLevel = $pendaftaran ? $aturanService->resolveTargetLevelForStudent($pendaftaran) : null;

        $studentJenjang = $pendaftaran?->jenjang_pendidikan;

        $availableClassesForLevel = collect();
        if ($resolvedLevel) {
            $availableClassesForLevel = Kelas::with(['level', 'jadwal'])
                ->where('level_id', $resolvedLevel->id)
                ->when($studentJenjang && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($studentJenjang) {
                    $q->forJenjangGroup($studentJenjang);
                })
                ->whereNotNull('jadwal_id')
                ->orderBy('jadwal_id')
                ->get()
                ->filter(fn (Kelas $k) => $waitingListService->isClassAcceptingStudents($k, $studentJenjang) && $k->jadwal !== null)
                ->values();
        }

        $tesPenempatan = ($pendaftaran && Schema::hasTable('tes_penempatans'))
            ? \App\Models\TesPenempatan::with(['level', 'jadwalAwal', 'jadwalAkhir', 'kelas'])
                ->where('pendaftaran_id', $pendaftaran->id)
                ->first()
            : null;

        $jadwalAwal = ($tesPenempatan && $tesPenempatan->jadwalAwal)
            ? $tesPenempatan->jadwalAwal
            : ($pendaftaran ? $pendaftaran->jadwal : null);

        // Evaluasi real-time ketersediaan jadwal awal berdasarkan kriteria IEC (termasuk kecocokan jenjang siswa):
        // kategori/level siswa, kelompok jenjang, jadwal awal, status pembukaan Owner, kuota <= 13, penerimaan Aktif, periode < 2 bulan.
        $matchedInitialClass = null;
        $statusJadwalAwal = 'Belum Dibuka';
        if ($resolvedLevel && $jadwalAwal) {
            $candidateInitialClasses = Kelas::with(['level', 'jadwal'])
                ->where('level_id', $resolvedLevel->id)
                ->where('jadwal_id', $jadwalAwal->id)
                ->when($studentJenjang && Schema::hasColumn('kelas', 'jenjang_pendidikan'), function ($q) use ($studentJenjang) {
                    $q->forJenjangGroup($studentJenjang);
                })
                ->orderByDesc('id')
                ->get();

            $matchedInitialClass = $candidateInitialClasses->first(
                fn (Kelas $k) => $waitingListService->isClassAcceptingStudents($k, $studentJenjang) && $k->jadwal !== null
            );

            if ($matchedInitialClass) {
                $statusJadwalAwal = 'Tersedia';
            } elseif ($candidateInitialClasses->isNotEmpty()) {
                $latestMatch = $candidateInitialClasses->first();
                $statusJadwalAwal = $waitingListService->resolveAdmissionStatus($latestMatch);
            } else {
                $statusJadwalAwal = 'Belum Dibuka';
            }
        } elseif ($tesPenempatan && $tesPenempatan->status_jadwal_awal) {
            $statusJadwalAwal = $tesPenempatan->status_jadwal_awal;
        }

        $latestOffer = $state['latestOffer'] ?? null;
        $ownerOfferedClassId = ($latestOffer && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_MENUNGGU_RESPONS && $latestOffer->kelas_id)
            ? (int) $latestOffer->kelas_id
            : null;

        // Jadwal alternatif = kelas aktif di kategori & level sama, selain jadwal awal.
        // Prioritaskan kelas yang ditawarkan langsung oleh Owner agar tampil pertama dan terpilih otomatis di Opsi A.
        $alternativeClassesForLevel = $availableClassesForLevel
            ->filter(fn (Kelas $k) => !$jadwalAwal || (int) $k->jadwal_id !== (int) $jadwalAwal->id)
            ->sortByDesc(fn (Kelas $k) => $ownerOfferedClassId !== null && (int) $k->id === $ownerOfferedClassId ? 1 : 0)
            ->values();

        $keputusanLocked = $tesPenempatan && $tesPenempatan->keputusan_siswa_at !== null;
        $statusAlur = ($pendaftaran && Schema::hasColumn('pendaftarans', 'status_alur'))
            ? $pendaftaran->status_alur
            : null;

        $isCancelledByStudent = $pendaftaran !== null && (
            $statusAlur === \App\Models\Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA
            || in_array(mb_strtolower((string) $pendaftaran->status), ['dibatalkan', 'dibatalkan oleh siswa', 'dibatalkan siswa'], true)
        );
        $isAlreadyAwaitingDpOrFurther = $pendaftaran !== null && (
            in_array($statusAlur, [
                \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP,
                \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
                \App\Models\Pendaftaran::STATUS_ALUR_WAITING_LIST,
                \App\Models\Pendaftaran::STATUS_ALUR_DITEMPATKAN,
                \App\Models\Pendaftaran::STATUS_ALUR_DIKONFIRMASI,
            ], true)
            || !empty($state['hasUploadedProof'])
            || !empty($state['hasVerifiedDp'])
            || !empty($state['isInWaitingList'])
            || !empty($state['isPlaced'])
        );
        $isDeclinedOpeningOffer = $pendaftaran !== null
            && $statusAlur === \App\Models\Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN;
        $isExpiredOfferOrDp = $pendaftaran !== null
            && $statusAlur === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA;
        $isAwaitingOptionBConfirm = !empty($state['awaitingOptionBConfirmation']);

        $isWaitingOfferFromOwner = !empty($state['isWaitingOfferFromOwner']);

        // Siswa HANYA dianggap berada di status Menunggu Pembukaan Kelas (Daftar Minat / Opsi B)
        // apabila benar-benar sudah memilih Opsi B — BUKAN sekadar jadwal awal belum tersedia!
        $hasExplicitOptionB = $statusAlur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS
            && (
                !$tesPenempatan
                || $tesPenempatan->keputusan_siswa === \App\Models\TesPenempatan::KEPUTUSAN_TUNGGU_AWAL
                || $tesPenempatan->keputusan_siswa_at !== null
            );

        $isWaitingOpenClass = $pendaftaran !== null
            && $hasExplicitOptionB
            && !$isAwaitingOptionBConfirm
            && !$isDeclinedOpeningOffer
            && !$isExpiredOfferOrDp
            && !$isCancelledByStudent;

        $canSelfSelectSchedule = $pendaftaran !== null
            && $resolvedLevel !== null
            && !$isWaitingOfferFromOwner
            && !$keputusanLocked
            && !$isAlreadyAwaitingDpOrFurther
            && !$isWaitingOpenClass
            && !$isAwaitingOptionBConfirm
            && !$isDeclinedOpeningOffer
            && !$isExpiredOfferOrDp
            && !$isCancelledByStudent
            && (!$latestOffer || $latestOffer->status_penawaran !== PenawaranJadwal::STATUS_DITERIMA);

        $awaitingTrackOneConfirmation = ($state['awaitingOptionBConfirmation'] ?? false)
            || ($pendaftaran !== null
                && $pendaftaran->status === 'Menunggu Konfirmasi Keikutsertaan'
                && $pendaftaran->kelas_id !== null);

        $trackOneClass = $awaitingTrackOneConfirmation
            ? Kelas::with(['level', 'jadwal'])->find($pendaftaran->kelas_id)
            : null;

        // Kondisi 2: Jadwal awal tersedia & siap dikonfirmasi siswa (tanpa menampilkan Opsi A/B/C)
        // Untuk siswa pernah kursus, penawaran konfirmasi jadwal awal hanya tampil setelah Owner mengirim penawaran!
        $isInitialScheduleAvailable = ($canSelfSelectSchedule && $matchedInitialClass !== null)
            || ($awaitingTrackOneConfirmation && $trackOneClass !== null);

        // Kartu Tindakan Pendaftaran (Bagian 2):
        // Muncul HANYA jika siswa memilih Opsi A (jadwal alternatif), belum mengirim bukti pembayaran, & belum terverifikasi.
        $hasAnyPaymentSubmission = !empty($state['hasUploadedProof'])
            || !empty($state['hasPendingTx'])
            || !empty($state['hasVerifiedDp'])
            || ($state['paymentTransactions'] ?? collect())->isNotEmpty();

        $choseAlternativeOptionA = $pendaftaran !== null
            && $statusAlur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP
            && $pendaftaran->kelas_id !== null
            && $jadwalAwal !== null
            && $pendaftaran->jadwal_id !== null
            && (int) $pendaftaran->jadwal_id !== (int) $jadwalAwal->id;

        $canShowRegistrationActionCard = $pendaftaran !== null
            && $choseAlternativeOptionA
            && $statusAlur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_DP
            && !$isWaitingOpenClass
            && !$isCancelledByStudent
            && !$hasAnyPaymentSubmission
            && empty($state['isPlaced']);

        $state['resolvedLevel'] = $resolvedLevel;
        $state['availableClassesForLevel'] = $availableClassesForLevel;
        $state['alternativeClassesForLevel'] = $alternativeClassesForLevel;
        $state['ownerOfferedClassId'] = $ownerOfferedClassId;
        $state['matchedInitialClass'] = $matchedInitialClass ?? $trackOneClass;
        $state['isInitialScheduleAvailable'] = $isInitialScheduleAvailable;
        $state['canShowRegistrationActionCard'] = $canShowRegistrationActionCard;
        $state['hasAnyPaymentSubmission'] = $hasAnyPaymentSubmission;
        $state['canSelfSelectSchedule'] = $canSelfSelectSchedule;
        $state['isCancelledByStudent'] = $isCancelledByStudent;
        $state['isWaitingOpenClass'] = $isWaitingOpenClass;
        $state['isAlreadyAwaitingDpOrFurther'] = $isAlreadyAwaitingDpOrFurther;
        $state['isPriorCourseStudent'] = $pendaftaran ? $aturanService->isPriorCourseStudent($pendaftaran) : false;
        $state['tesPenempatan'] = $tesPenempatan;
        $state['jadwalAwal'] = $jadwalAwal;
        $state['statusJadwalAwal'] = $statusJadwalAwal ?: 'Belum Dibuka';
        $state['keputusanLocked'] = $keputusanLocked;
        $state['awaitingTrackOneConfirmation'] = $awaitingTrackOneConfirmation;
        $state['isDeclinedOpeningOffer'] = $isDeclinedOpeningOffer;
        $state['isExpiredOfferOrDp'] = $isExpiredOfferOrDp;
        $state['isWaitingOfferFromOwner'] = $isWaitingOfferFromOwner;

        return view('siswa.penawaran-jadwal', $state);
    }

    public function konfirmasiPembukaanKelas(Request $request, \App\Services\AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'konfirmasi' => ['required', 'in:bersedia,tidak_bersedia'],
            'alasan_tidak_berminat' => ['nullable', 'string', 'max:500'],
        ]);

        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];

        if (!$pendaftaran) {
            return redirect()->route('siswa.dashboard')->withErrors(['penawaran' => 'Data pendaftaran tidak ditemukan.']);
        }

        try {
            $result = $aturanService->confirmTrackOneClassOpening(
                $pendaftaran,
                $validated['konfirmasi'] === 'bersedia',
                $validated['alasan_tidak_berminat'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['penawaran' => $e->getMessage()]);
        }

        if ($pendaftaran->siswa) {
            Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');

            try {
                $detail = $validated['konfirmasi'] === 'bersedia'
                    ? 'Siswa mengonfirmasi BERSEDIA mengikuti pembukaan kelas (lanjut ke pembayaran DP).'
                    : ('Siswa memilih TIDAK BERSEDIA pada pembukaan kelas.'
                        . (!empty($validated['alasan_tidak_berminat']) ? ' Alasan: ' . trim($validated['alasan_tidak_berminat']) : ''));
                app(WhatsAppService::class)->notifyOwnersStudentFeedback(
                    $pendaftaran->siswa,
                    'Konfirmasi Pembukaan Kelas',
                    $detail,
                    $pendaftaran->fresh()
                );
            } catch (\Throwable $e) {
                // Notifikasi WA Owner tidak boleh memblokir respons siswa
            }
        }

        return redirect()->route($result['redirect'])->with('success', $result['message']);
    }

    public function pilihJadwalMandiri(Request $request, \App\Services\AturanPembukaanService $aturanService)
    {
        $validated = $request->validate([
            'aksi_jadwal' => ['required', 'in:pilih_kelas,tunggu_kelas,batalkan'],
            'kelas_id' => ['nullable', 'required_if:aksi_jadwal,pilih_kelas', 'exists:kelas,id'],
            'alasan_pembatalan' => ['nullable', 'string', 'max:500'],
        ], [
            'aksi_jadwal.required' => 'Pilih salah satu opsi jadwal terlebih dahulu.',
            'kelas_id.required_if' => 'Pilih salah satu jadwal kelas aktif yang tersedia.',
        ]);

        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];

        if (!$pendaftaran) {
            return redirect()->route('siswa.penawaran-jadwal')
                ->withErrors(['penawaran' => 'Data pendaftaran Anda tidak ditemukan.']);
        }

        try {
            $result = $aturanService->processOneStepStudentScheduleChoice(
                $pendaftaran,
                $validated['aksi_jadwal'],
                !empty($validated['kelas_id']) ? (int) $validated['kelas_id'] : null,
                $validated['alasan_pembatalan'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('siswa.penawaran-jadwal')->withErrors(['penawaran' => $e->getMessage()]);
        }

        if ($pendaftaran->siswa) {
            Notifikasi::supersedeUnread($pendaftaran->siswa_id, 'Penempatan');

            try {
                $freshP = $pendaftaran->fresh(['kelas.level', 'kelas.jadwal', 'level', 'jadwal']);
                if ($validated['aksi_jadwal'] === 'pilih_kelas') {
                    $kategori = 'Pilihan Opsi A (Terima Jadwal)';
                    $detail = 'Siswa memilih Opsi A (menerima jadwal aktif yang tersedia dan lanjut ke pembayaran DP).';
                    try {
                        app(WhatsAppService::class)->queueDpPaymentNotification($freshP);
                    } catch (\Throwable $e) {
                        // Notifikasi WA DP tidak boleh memblokir respons siswa
                    }
                } elseif ($validated['aksi_jadwal'] === 'tunggu_kelas') {
                    $kategori = 'Pilihan Opsi B (Menunggu Pembukaan Kelas)';
                    $detail = 'Siswa memilih Opsi B untuk menunggu kelas dengan jadwal pilihan awal dibuka.';
                } else {
                    $kategori = 'Pilihan Opsi C (Pembatalan Pendaftaran)';
                    $detail = 'Siswa memilih Opsi C (membatalkan pendaftaran).'
                        . (!empty($validated['alasan_pembatalan']) ? ' Alasan: ' . trim($validated['alasan_pembatalan']) : '');
                }
                app(WhatsAppService::class)->notifyOwnersStudentFeedback(
                    $pendaftaran->siswa,
                    $kategori,
                    $detail,
                    $freshP
                );
            } catch (\Throwable $e) {
                // Notifikasi WA Owner tidak boleh memblokir respons siswa
            }
        }

        return redirect()->route($result['redirect'])->with('success', $result['message']);
    }

    public function terimaPenawaranJadwal(PenawaranJadwal $offer, WaitingListService $service)
    {
        $state = $this->resolveStudentState(Auth::user());
        if (!$state['pendaftaran'] || (int) $offer->pendaftaran_id !== (int) $state['pendaftaran']->id) {
            abort(403, 'Anda tidak berhak merespons penawaran jadwal ini.');
        }

        try {
            $service->acceptScheduleOfferByStudent($offer);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('siswa.penawaran-jadwal')->withErrors(['penawaran' => $e->getMessage()]);
        }

        $pendaftaran = $state['pendaftaran']->fresh(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal']);
        if ($pendaftaran && $pendaftaran->siswa) {
            try {
                app(WhatsAppService::class)->notifyOwnersStudentFeedback(
                    $pendaftaran->siswa,
                    'Penawaran Jadwal Diterima',
                    'Siswa telah menerima penawaran jadwal ke-' . (int) $offer->urutan_penawaran . ' dan siap melanjutkan ke pembayaran DP.',
                    $pendaftaran
                );
            } catch (\Throwable $e) {
                // Notifikasi WA Owner tidak boleh memblokir respons siswa
            }
        }

        return redirect()->route('siswa.pembayaran')
            ->with('success', 'Jadwal penawaran telah Anda terima. Silakan selesaikan pembayaran DP menggunakan QRIS atau Tunai.');
    }

    public function tolakPenawaranJadwal(Request $request, PenawaranJadwal $offer, WaitingListService $service)
    {
        $state = $this->resolveStudentState(Auth::user());
        if (!$state['pendaftaran'] || (int) $offer->pendaftaran_id !== (int) $state['pendaftaran']->id) {
            abort(403, 'Anda tidak berhak merespons penawaran jadwal ini.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
            'alternatif_hari' => ['nullable', 'string', 'max:60'],
            'alternatif_waktu' => ['nullable', 'string', 'max:60'],
        ], [
            'alasan_penolakan.required' => 'Alasan ketidaksesuaian jadwal wajib diisi.',
            'alasan_penolakan.min' => 'Tuliskan alasan ketidaksesuaian jadwal minimal 5 karakter.',
        ]);

        try {
            $updatedOffer = $service->rejectScheduleOfferByStudent(
                $offer,
                $validated['alasan_penolakan'],
                $validated['alternatif_hari'] ?? null,
                $validated['alternatif_waktu'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('siswa.penawaran-jadwal')->withErrors(['penawaran' => $e->getMessage()]);
        }

        $msg = $updatedOffer->status_penawaran === PenawaranJadwal::STATUS_DITUTUP
            ? 'Proses penawaran jadwal telah ditutup karena sudah mencapai batas maksimal 3 kali penawaran. Silakan lakukan pendaftaran kembali apabila ingin melanjutkan.'
            : 'Pengajuan ketidaksesuaian jadwal berhasil dikirim. Menunggu tindak lanjut dari Owner IEC.';

        $pendaftaran = $state['pendaftaran']->fresh(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal']);
        if ($pendaftaran && $pendaftaran->siswa) {
            try {
                $altParts = array_filter([
                    !empty($validated['alternatif_hari']) ? trim($validated['alternatif_hari']) : null,
                    !empty($validated['alternatif_waktu']) ? trim($validated['alternatif_waktu']) : null,
                ]);
                $detail = 'Siswa menolak penawaran jadwal ke-' . (int) $updatedOffer->urutan_penawaran . '.'
                    . "\nAlasan: " . trim($validated['alasan_penolakan'])
                    . (!empty($altParts) ? "\nAlternatif yang diminta: " . implode(' ', $altParts) : '')
                    . ($updatedOffer->status_penawaran === PenawaranJadwal::STATUS_DITUTUP ? "\nStatus: Ditutup (mencapai batas 3 kali penawaran)." : '');
                app(WhatsAppService::class)->notifyOwnersStudentFeedback(
                    $pendaftaran->siswa,
                    'Penolakan / Pengajuan Perubahan Jadwal',
                    $detail,
                    $pendaftaran
                );
            } catch (\Throwable $e) {
                // Notifikasi WA Owner tidak boleh memblokir respons siswa
            }
        }

        return redirect()->route('siswa.penawaran-jadwal')->with('success', $msg);
    }

    public function daftarUlang(Request $request, WaitingListService $service)
    {
        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];

        if (!$pendaftaran) {
            return redirect()->route('pendaftaran');
        }

        $validated = $request->validate([
            'jadwal_id' => ['nullable', 'exists:jadwals,id'],
            'pilihan_hari' => ['nullable', 'string', 'max:50'],
            'pilihan_waktu' => ['nullable', 'string', 'max:50'],
        ]);

        $newJadwalId = !empty($validated['jadwal_id']) ? (int) $validated['jadwal_id'] : null;

        if (!$newJadwalId && !empty($validated['pilihan_hari']) && !empty($validated['pilihan_waktu'])) {
            $hariCompact = str_replace(' ', '', $validated['pilihan_hari']);
            $waktuStart = substr(str_replace('.', ':', $validated['pilihan_waktu']), 0, 5) . ':00';

            $jadwal = \App\Models\Jadwal::where('hari', $hariCompact)
                ->where('jam_mulai', $waktuStart)
                ->first();

            if (!$jadwal) {
                // Ambil jam selesai dari teks (mis. "15.00–16.30 WITA"); jika tidak ada, pakai durasi standar 90 menit.
                preg_match_all('/\d{1,2}[.:]\d{2}/', (string) $validated['pilihan_waktu'], $timeMatches);
                $times = $timeMatches[0] ?? [];
                $jamSelesai = count($times) >= 2
                    ? str_pad(str_replace('.', ':', $times[1]), 5, '0', STR_PAD_LEFT) . ':00'
                    : \Carbon\Carbon::createFromFormat('H:i:s', $waktuStart)->addMinutes(90)->format('H:i:s');

                $jadwal = \App\Models\Jadwal::create([
                    'hari' => $hariCompact,
                    'jam_mulai' => $waktuStart,
                    'jam_selesai' => $jamSelesai,
                    'deskripsi' => $validated['pilihan_hari'] . ' ' . $validated['pilihan_waktu'],
                ]);
            }

            $newJadwalId = $jadwal->id;
        }

        try {
            $service->createReRegistrationAfterClosedOffers($pendaftaran, $newJadwalId);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('siswa.penawaran-jadwal')->withErrors(['penawaran' => $e->getMessage()]);
        }

        return redirect()->route('siswa.penawaran-jadwal')
            ->with('success', 'Pendaftaran ulang berhasil dibuat. Riwayat penawaran sebelumnya tetap tersimpan.');
    }

    public function selectMetodePembayaran(Request $request, WaitingListService $service)
    {
        $request->validate([
            'metode_pembayaran' => ['required', 'in:QRIS,Tunai'],
        ], [
            'metode_pembayaran.required' => 'Silakan pilih metode pembayaran.',
            'metode_pembayaran.in' => 'Metode pembayaran yang tersedia hanya QRIS atau Tunai.',
        ]);

        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];

        if (!$pendaftaran || !$state['hasOwnerPlacement']) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => 'Pemilihan metode pembayaran baru dapat dilakukan setelah Owner IEC mengirimkan penawaran kelas dan Anda menyetujuinya.']);
        }

        if (!$state['canUploadPayment']) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => 'Anda wajib menyetujui penawaran kelas yang berlaku dari Owner terlebih dahulu sebelum memilih metode pembayaran DP.']);
        }

        if ($request->input('metode_pembayaran') === 'QRIS' && !$state['qrisAvailable']) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => 'QRIS belum tersedia. Silakan hubungi Admin untuk informasi pembayaran.']);
        }

        try {
            $service->selectPaymentMethod($pendaftaran, $request->input('metode_pembayaran'));
        } catch (InvalidArgumentException $e) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => $e->getMessage()]);
        }

        return redirect()->route('siswa.pembayaran')
            ->with('success', 'Metode pembayaran ' . $request->input('metode_pembayaran') . ' berhasil dipilih. Silakan unggah bukti pembayaran Anda.');
    }

    public function submitPembayaran(Request $request, WaitingListService $service)
    {
        $request->validate([
            'jenis_pembayaran' => ['nullable', 'in:Pendaftaran,Kursus Bulanan,DP,Lunas,Pelunasan'],
            'metode_pembayaran' => ['required', 'in:QRIS,Tunai'],
            'bukti_pembayaran' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'jenis_pembayaran.in' => 'Jenis pembayaran tidak valid. Pilih Pendaftaran atau Kursus Bulanan.',
            'metode_pembayaran.required' => 'Silakan pilih metode pembayaran.',
            'metode_pembayaran.in' => 'Metode pembayaran yang tersedia hanya QRIS atau Tunai.',
            'bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti_pembayaran.mimes' => 'Format bukti pembayaran harus JPG, JPEG, atau PNG.',
            'bukti_pembayaran.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ]);

        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];

        if (!$pendaftaran || (!$state['hasOwnerPlacement'] && !$state['isPlaced'])) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => 'Pembayaran baru dapat dilakukan setelah Owner IEC memberikan penawaran kelas dan Anda menyetujuinya.']);
        }

        $jenisPembayaran = $request->input('jenis_pembayaran')
            ?: ($state['canUploadPelunasan']
                ? \App\Models\PembayaranTransaksi::JENIS_KURSUS_BULANAN
                : \App\Models\PembayaranTransaksi::JENIS_PENDAFTARAN);

        if (!$state['canUploadPayment'] && !$state['canUploadPelunasan']) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => 'Pembayaran belum diizinkan atau sedang menunggu verifikasi Admin.']);
        }

        if ($request->input('metode_pembayaran') === 'QRIS' && !$state['qrisAvailable']) {
            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => 'QRIS belum tersedia. Silakan hubungi Admin untuk informasi pembayaran.']);
        }

        if (!\App\Models\PembayaranTransaksi::isMonthlyType($jenisPembayaran)) {
            try {
                $service->assertEligibleForDpPayment($pendaftaran);
            } catch (InvalidArgumentException $e) {
                return redirect()->route('siswa.pembayaran')
                    ->withErrors(['pembayaran' => $e->getMessage()]);
            }
        }

        $isResubmission = ($state['statusPembayaran'] ?? '') === 'Perlu Perbaikan'
            || (($state['latestPaymentTx'] ?? null) && $state['latestPaymentTx']->status === \App\Models\PembayaranTransaksi::STATUS_PERLU_PERBAIKAN);

        // Bukti pembayaran lama TIDAK dihapus agar riwayat setiap unggahan tetap tersimpan permanen di pembayaran_transaksis
        $storedPath = $request->file('bukti_pembayaran')->store('private/bukti-pembayaran', 'local');

        try {
            $service->submitPaymentProof(
                $pendaftaran,
                $storedPath,
                $request->input('metode_pembayaran'),
                $jenisPembayaran
            );
        } catch (InvalidArgumentException $e) {
            if (Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }

            return redirect()->route('siswa.pembayaran')
                ->withErrors(['pembayaran' => $e->getMessage()]);
        }

        if ($isResubmission) {
            $statusMsg = 'Bukti pembayaran berhasil dikirim ulang. Status pembayaran Anda kini Menunggu Verifikasi.';
        } elseif (\App\Models\PembayaranTransaksi::isMonthlyType($jenisPembayaran)) {
            $statusMsg = 'Bukti pembayaran Kursus Bulanan berhasil dikirim. Status pembayaran Anda kini Menunggu Verifikasi oleh Admin IEC.';
        } else {
            $statusMsg = 'Bukti pembayaran Pendaftaran berhasil dikirim. Status pembayaran Anda kini Menunggu Verifikasi oleh Admin IEC.';
        }

        return redirect()->route('siswa.pembayaran')->with('success', $statusMsg);
    }

    public function lihatBuktiPembayaran()
    {
        $state = $this->resolveStudentState(Auth::user());
        $pendaftaran = $state['pendaftaran'];

        if (!$pendaftaran || !$pendaftaran->bukti_pembayaran || !Storage::disk('local')->exists($pendaftaran->bukti_pembayaran)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($pendaftaran->bukti_pembayaran);
    }

    /**
     * Single source of truth for any logged-in Siswa account across all 6 portal pages.
     * Strictly enforces the two-prerequisite waiting list eligibility rule:
     *   1) Owner placement (jenis kelas, level, jadwal) is determined
     *   2) Admin has verified DP payment as valid
     * Queue position is strictly derived from SAW ranking in the same class group.
     */
    public function resolveStudentState(?User $user): array
    {
        $siswa = $user ? $user->siswa()->first() : null;
        $namaSiswa = ($siswa && trim((string) $siswa->nama) !== '')
            ? $siswa->nama
            : ($user && trim((string) $user->name) !== '' ? $user->name : 'Siswa');

        $hasEligibilityColumns = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')
            && Schema::hasColumn('pendaftarans', 'status_pembayaran');

        $pendaftaran = $siswa
            ? $siswa->pendaftarans()
                ->with(['level', 'jadwal', 'kelas.level', 'kelas.jadwal', 'waitingList.kelas.level', 'waitingList.kelas.jadwal'])
                ->latest('id')
                ->first()
            : null;

        $waitingList = $pendaftaran ? $pendaftaran->waitingList : null;

        // Evaluasi live batas waktu 48 jam periode konfirmasi/pembayaran Opsi B jika pendaftaran terkait periode
        if ($pendaftaran && Schema::hasColumn('pendaftarans', 'periode_pembukaan_id') && $pendaftaran->periode_pembukaan_id) {
            app(\App\Services\AturanPembukaanService::class)->syncExpiredConfirmationPeriods(
                $pendaftaran->level_id,
                $pendaftaran->jadwal_id
            );
            $pendaftaran->refresh();
            $pendaftaran->load(['level', 'jadwal', 'kelas.level', 'kelas.jadwal', 'waitingList.kelas.level', 'waitingList.kelas.jadwal']);
            $waitingList = $pendaftaran->waitingList;
        }

        $wlServiceForOptB = app(WaitingListService::class);
        $isOptionBConfirmed = $pendaftaran !== null && $wlServiceForOptB->isOptionBConfirmedForPreOpeningDp($pendaftaran);
        $awaitingOptionBConfirmation = $pendaftaran !== null
            && Schema::hasColumn('pendaftarans', 'status_alur')
            && $pendaftaran->status_alur === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN;
        $optionBPeriode = ($pendaftaran && Schema::hasTable('periode_pembukaan_kelas') && Schema::hasColumn('pendaftarans', 'periode_pembukaan_id') && $pendaftaran->periode_pembukaan_id)
            ? \App\Models\PeriodePembukaanKelas::with(['level', 'jadwal'])->find($pendaftaran->periode_pembukaan_id)
            : null;

        $penempatanRecord = $waitingList
            ? DB::table('penempatan_kelas')
                ->where('waiting_list_id', $waitingList->id)
                ->latest('id')
                ->first()
            : null;

        $konfirmasi = $penempatanRecord
            ? DB::table('konfirmasi_keikutsertaans')
                ->where('penempatan_kelas_id', $penempatanRecord->id)
                ->latest('id')
                ->first()
            : null;

        $kelasPenempatan = $penempatanRecord
            ? Kelas::with(['level', 'jadwal'])->find($penempatanRecord->kelas_id)
            : null;

        $rawStatus = $pendaftaran ? trim((string) $pendaftaran->status) : '';
        $lowerStatus = mb_strtolower($rawStatus);
        $lowerWlStatus = $waitingList ? mb_strtolower(trim((string) $waitingList->status)) : '';

        // Evaluate the two independent prerequisites
        if ($pendaftaran && $hasEligibilityColumns) {
            $payLower = mb_strtolower(trim((string) ($pendaftaran->status_pembayaran ?? 'Belum Bayar')));

            $hasOwnerPlacement = ((bool) $pendaftaran->penempatan_oleh_owner
                && $pendaftaran->kelas_id !== null
                && $pendaftaran->level_id !== null)
                || $isOptionBConfirmed;

            $isPaymentVerified = $payLower === 'terverifikasi';
            $isPaymentPending = in_array($payLower, [
                'menunggu pemeriksaan admin',
                'menunggu konfirmasi owner',
                'menunggu verifikasi',
            ], true);
            $isPaymentRevision = $payLower === 'perlu perbaikan';
            $isUnpaidDp = in_array($payLower, ['', 'belum bayar', 'menunggu pembayaran', 'menunggu bukti pembayaran'], true);
        } else {
            // Backward-compatible fallback if migration has not yet been applied
            $isUnpaidDp = in_array($lowerStatus, ['menunggu', 'menunggu pembayaran', 'menunggu pembayaran dp', 'belum bayar', 'belum bayar dp', 'belum membayar dp'], true);
            $isPaymentPending = in_array($lowerStatus, ['menunggu verifikasi pembayaran', 'menunggu verifikasi', 'belum diverifikasi'], true);
            $isPaymentRevision = in_array($lowerStatus, ['perlu perbaikan pembayaran', 'pembayaran ditolak', 'perbaikan pembayaran', 'perlu perbaikan'], true);
            $isPaymentVerified = in_array($lowerStatus, ['pembayaran terverifikasi', 'pembayaran diverifikasi', 'terverifikasi', 'menunggu dalam waiting list', 'ditempatkan', 'sudah ditempatkan'], true);
            $hasOwnerPlacement = ($pendaftaran !== null && $pendaftaran->level_id !== null)
                || $penempatanRecord !== null;
        }

        $isPlaced = $penempatanRecord !== null
            || $lowerWlStatus === 'ditempatkan'
            || $lowerStatus === 'ditempatkan'
            || $lowerStatus === 'sudah ditempatkan';

        // Official Waiting List: BOTH Owner placement AND Admin payment verification MUST be satisfied
        $isInWaitingList = $waitingList !== null
            && !$isPlaced
            && $lowerWlStatus === 'menunggu'
            && $hasOwnerPlacement
            && $isPaymentVerified;

        $offerHistory = ($pendaftaran && Schema::hasTable('penawaran_jadwals'))
            ? PenawaranJadwal::with(['kelas.level', 'kelas.jadwal', 'owner'])
                ->where('pendaftaran_id', $pendaftaran->id)
                ->orderByDesc('urutan_penawaran')
                ->orderByDesc('id')
                ->get()
            : collect();
        $latestOffer = $offerHistory->first();
        $offerIsPendingApproval = $latestOffer !== null
            && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_MENUNGGU_RESPONS;
        $offerIsRejected = $latestOffer !== null
            && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_TIDAK_SESUAI;
        $offerIsCancelled = $latestOffer !== null
            && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_DIBATALKAN;
        $offerIsClosed = ($pendaftaran && $pendaftaran->status === PenawaranJadwal::STATUS_DITUTUP)
            || ($latestOffer && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_DITUTUP);
        $offerBlocksPayment = $latestOffer !== null
            && in_array($latestOffer->status_penawaran, [
                PenawaranJadwal::STATUS_MENUNGGU_RESPONS,
                PenawaranJadwal::STATUS_TIDAK_SESUAI,
                PenawaranJadwal::STATUS_DIBATALKAN,
                PenawaranJadwal::STATUS_DITUTUP,
            ], true);

        $riwayatLower = $pendaftaran ? mb_strtolower(trim((string) $pendaftaran->riwayat_kursus)) : '';
        $isPriorCourse = str_contains($riwayatLower, 'pernah') && !str_contains($riwayatLower, 'belum');
        $isAutoLevelBeginner = $pendaftaran !== null && !$isPriorCourse && $pendaftaran->level_id !== null;
        $tesPenempatan = ($pendaftaran && Schema::hasTable('tes_penempatans'))
            ? \App\Models\TesPenempatan::with(['level', 'jadwal'])->where('pendaftaran_id', $pendaftaran->id)->first()
            : null;

        $statusAlurNow = ($pendaftaran && Schema::hasColumn('pendaftarans', 'status_alur'))
            ? $pendaftaran->status_alur
            : null;
        $hasSentOffer = $offerIsPendingApproval
            || $statusAlurNow === \App\Models\Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM
            || ($tesPenempatan !== null && $tesPenempatan->keputusan_siswa === \App\Models\TesPenempatan::KEPUTUSAN_MENUNGGU);
        $hasEvaluatedPendingOffer = $tesPenempatan !== null
            && $tesPenempatan->level_id !== null
            && $tesPenempatan->keputusan_siswa === \App\Models\TesPenempatan::KEPUTUSAN_MENUNGGU_PENAWARAN
            && !$hasSentOffer;

        $isCancelledByStudent = in_array($lowerStatus, ['dibatalkan', 'dibatalkan oleh siswa', 'dibatalkan siswa'], true)
            || $statusAlurNow === \App\Models\Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA;
        $isDeclinedOpening = $statusAlurNow === \App\Models\Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN;
        $isExpiredState = $statusAlurNow === \App\Models\Pendaftaran::STATUS_ALUR_KEDALUWARSA;

        // Status Menunggu Pembukaan Kelas HANYA aktif apabila siswa benar-benar sudah memilih Opsi B
        $isWaitingClassOpening = !$isCancelledByStudent
            && !$isPlaced
            && !$isDeclinedOpening
            && !$isExpiredState
            && !$awaitingOptionBConfirmation
            && !$hasEvaluatedPendingOffer
            && (
                $statusAlurNow === \App\Models\Pendaftaran::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS
                || ($statusAlurNow === null && $lowerStatus === 'menunggu pembukaan kelas')
            );

        $isWaitingOfferFromOwner = $pendaftaran !== null
            && $isPriorCourse
            && $pendaftaran->level_id !== null
            && !$hasSentOffer
            && !$isCancelledByStudent
            && !$isDeclinedOpening
            && !$isExpiredState
            && !$awaitingOptionBConfirmation
            && !$isWaitingClassOpening
            && !$hasOwnerPlacement
            && !$isPlaced
            && !$isInWaitingList
            && (
                $hasEvaluatedPendingOffer
                || $lowerStatus === 'menunggu penawaran jadwal'
            );

        $isWaitingStudentChoice = !$isCancelledByStudent
            && !$isPlaced
            && !$isDeclinedOpening
            && !$isExpiredState
            && !$awaitingOptionBConfirmation
            && !$isWaitingClassOpening
            && !$isWaitingOfferFromOwner
            && (
                ($isPriorCourse && $hasSentOffer)
                || (!$isPriorCourse && !$offerIsPendingApproval && (
                    $lowerStatus === 'menunggu keputusan siswa'
                    || $statusAlurNow === \App\Models\Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM
                ))
            );

        $isAwaitingOwnerConfirmation = $pendaftaran !== null
            && !$hasOwnerPlacement
            && !$isCancelledByStudent
            && !$isDeclinedOpening
            && !$isExpiredState
            && !$awaitingOptionBConfirmation
            && !$isPlaced
            && !$isWaitingStudentChoice
            && !$isWaitingClassOpening
            && !$isWaitingOfferFromOwner
            && ($lowerStatus === 'menunggu konfirmasi owner' || ($isAutoLevelBeginner && $pendaftaran->kelas_id !== null));

        // Canonical state key matching all business conditions from database (strictly per logged-in student)
        if (!$pendaftaran) {
            $stateKey = 'belum_mendaftar';
        } elseif ($isCancelledByStudent) {
            $stateKey = 'dibatalkan_oleh_siswa';
        } elseif ($isDeclinedOpening) {
            $stateKey = 'tidak_berminat_pembukaan';
        } elseif ($isExpiredState) {
            $stateKey = 'kedaluwarsa';
        } elseif ($awaitingOptionBConfirmation) {
            $stateKey = 'menunggu_konfirmasi_pembukaan';
        } elseif ($isPlaced && $konfirmasi) {
            $stateKey = 'sudah_dikonfirmasi';
        } elseif ($isPlaced) {
            $stateKey = 'menunggu_konfirmasi';
        } elseif ($isInWaitingList) {
            $stateKey = 'menunggu_waiting_list';
        } elseif ($isWaitingOfferFromOwner) {
            $stateKey = 'menunggu_penawaran_jadwal';
        } elseif ($isWaitingStudentChoice) {
            $stateKey = 'menunggu_keputusan_siswa';
        } elseif ($isWaitingClassOpening) {
            $stateKey = 'menunggu_pembukaan_kelas';
        } elseif ($isPaymentRevision) {
            $stateKey = 'perlu_perbaikan_pembayaran';
        } elseif ($isPaymentPending) {
            $stateKey = 'menunggu_verifikasi_pembayaran';
        } elseif ($offerIsPendingApproval) {
            $stateKey = 'menunggu_persetujuan_siswa';
        } elseif ($offerIsRejected) {
            $stateKey = 'menunggu_penempatan_owner';
        } elseif ($hasOwnerPlacement && $isUnpaidDp && !$offerBlocksPayment) {
            $stateKey = 'menunggu_pembayaran';
        } elseif ($isAwaitingOwnerConfirmation) {
            $stateKey = 'menunggu_konfirmasi_owner';
        } elseif (!$hasOwnerPlacement && $isPaymentVerified) {
            $stateKey = 'menunggu_penempatan';
        } elseif (!$hasOwnerPlacement && in_array($lowerStatus, ['menunggu penempatan owner', 'menunggu keputusan owner', 'pendaftaran berhasil'], true)) {
            $stateKey = 'menunggu_penempatan_owner';
        } else {
            $stateKey = 'menunggu_penempatan';
        }

        $statusMap = [
            'belum_mendaftar' => [
                'card' => 'Belum Mendaftar',
                'sub' => 'Silakan lengkapi pendaftaran',
                'tone' => 'amber',
                'wl_status' => 'Belum Terdaftar',
                'wl_desc' => 'Data pendaftaran Anda belum tercatat. Silakan lengkapi formulir pendaftaran waiting list terlebih dahulu.',
            ],
            'dibatalkan_oleh_siswa' => [
                'card' => 'Dibatalkan oleh Siswa',
                'sub' => 'Pendaftaran dibatalkan',
                'tone' => 'danger',
                'wl_status' => 'Dibatalkan oleh Siswa',
                'wl_desc' => 'Pendaftaran Anda telah dibatalkan. Data pendaftaran tetap tersimpan sebagai riwayat.',
            ],
            'menunggu_pembukaan_kelas' => [
                'card' => 'Menunggu Pembukaan Kelas',
                'sub' => 'Terdaftar di antrean pembukaan kelompok',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Pembukaan Kelas',
                'wl_desc' => 'Anda masuk antrean pembukaan kelompok kelas sesuai kategori, level, dan jadwal pilihan awal Anda.',
            ],
            'menunggu_penawaran_jadwal' => [
                'card' => 'Menunggu Penawaran Jadwal',
                'sub' => 'Kategori & level sudah ditetapkan — menunggu penawaran Owner',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Penawaran Jadwal',
                'wl_desc' => 'Owner IEC telah menentukan kategori kelas dan level Anda. Owner sedang menyiapkan penawaran jadwal untuk Anda konfirmasi.',
            ],
            'menunggu_keputusan_siswa' => [
                'card' => $isPriorCourse ? 'Menunggu Konfirmasi Siswa' : 'Menunggu Pilihan Jadwal',
                'sub' => 'Tentukan pilihan jadwal di menu Penawaran Jadwal',
                'tone' => 'amber',
                'wl_status' => $isPriorCourse ? 'Menunggu Konfirmasi Siswa' : 'Menunggu Keputusan Siswa',
                'wl_desc' => 'Penawaran jadwal Anda sudah tersedia. Silakan tentukan pilihan atau konfirmasi jadwal Anda pada menu Penawaran Jadwal.',
            ],
            'menunggu_konfirmasi_owner' => [
                'card' => 'Menunggu Konfirmasi Owner',
                'sub' => 'Kelas & Level 1 sudah ditentukan sistem — menunggu konfirmasi Owner',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Konfirmasi Owner',
                'wl_desc' => 'Jenis kelas dan Level 1 Anda sudah ditentukan otomatis oleh sistem dan jadwal pilihan Anda tersedia. Owner IEC akan segera mengonfirmasi kelas agar Anda dapat melanjutkan ke pembayaran DP.',
            ],
            'menunggu_penempatan_owner' => [
                'card' => 'Menunggu Keputusan Owner',
                'sub' => 'Pilihan awal belum pasti — menunggu penawaran Owner',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Keputusan Owner',
                'wl_desc' => 'Data pendaftaran Anda telah diterima. Owner IEC akan menentukan penawaran kelas dan jadwal sesuai ketersediaan dan aturan IEC.',
            ],
            'menunggu_persetujuan_siswa' => [
                'card' => 'Menunggu Persetujuan Siswa',
                'sub' => 'Setujui penawaran sebelum bayar DP',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Persetujuan Siswa',
                'wl_desc' => 'Owner IEC telah mengirimkan penawaran kelas dan jadwal. Anda wajib menyetujui penawaran terlebih dahulu sebelum dapat membayar DP.',
            ],
            'menunggu_penempatan' => [
                'card' => 'Menunggu Keputusan Owner',
                'sub' => 'Menunggu keputusan Owner IEC',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Keputusan Owner',
                'wl_desc' => 'Owner IEC sedang menentukan penawaran jenis kelas, level, dan jadwal pembelajaran Anda.',
            ],
            'menunggu_pembayaran' => [
                'card' => 'Menunggu Pembayaran DP',
                'sub' => 'Penawaran disetujui — silakan bayar DP',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Pembayaran DP',
                'wl_desc' => 'Penawaran kelas telah Anda setujui. Silakan selesaikan pembayaran DP sesuai informasi yang telah diberikan.',
            ],
            'menunggu_verifikasi_pembayaran' => [
                'card' => 'Menunggu Verifikasi DP',
                'sub' => 'Bukti pembayaran DP sedang diperiksa',
                'tone' => 'amber',
                'wl_status' => 'Menunggu Verifikasi DP',
                'wl_desc' => 'Bukti pembayaran DP Anda sedang diperiksa oleh Admin IEC.',
            ],
            'perlu_perbaikan_pembayaran' => [
                'card' => 'Perlu Perbaikan Pembayaran',
                'sub' => 'Periksa keterangan dari Admin',
                'tone' => 'danger',
                'wl_status' => 'Perlu Perbaikan Pembayaran',
                'wl_desc' => 'Bukti pembayaran Anda perlu diperbaiki. Silakan periksa keterangan dari Admin dan unggah kembali bukti pembayaran yang sesuai.',
            ],
            'menunggu_waiting_list' => [
                'card' => 'DP Terverifikasi',
                'sub' => 'Resmi terdaftar di waiting list IEC',
                'tone' => 'green',
                'wl_status' => 'Menunggu dalam Waiting List',
                'wl_desc' => 'Pembayaran DP telah terverifikasi dan Anda resmi masuk waiting list IEC. Silakan lihat posisi antrean melalui menu Posisi Antrean.',
            ],
            'menunggu_konfirmasi' => [
                'card' => 'Sudah Ditempatkan',
                'sub' => 'Menunggu konfirmasi keikutsertaan',
                'tone' => 'green',
                'wl_status' => 'Menunggu Konfirmasi',
                'wl_desc' => 'Anda telah mendapatkan penempatan kelas. Silakan periksa informasi kelas dan lakukan konfirmasi keikutsertaan.',
            ],
            'menunggu_konfirmasi_pembukaan' => [
                'card' => 'Konfirmasi 48 Jam Dibuka',
                'sub' => 'Konfirmasikan minat kelas dalam 48 jam',
                'tone' => 'green',
                'wl_status' => 'Menunggu Konfirmasi Keikutsertaan',
                'wl_desc' => 'Owner IEC telah membuka periode konfirmasi & pembayaran DP selama 48 jam untuk kelas pilihan awal Anda. Silakan konfirmasikan minat Anda di Dashboard Siswa.',
            ],
            'tidak_berminat_pembukaan' => [
                'card' => 'Tidak Melanjutkan Tawaran',
                'sub' => 'Keputusan tidak berminat tercatat',
                'tone' => 'muted',
                'wl_status' => 'Tidak Melanjutkan Tawaran Kelas',
                'wl_desc' => 'Anda memilih untuk tidak melanjutkan tawaran pembukaan kelas ini. Riwayat pendaftaran dan Daftar Minat tetap tersimpan dan Anda tidak masuk Waiting List SAW.',
            ],
            'kedaluwarsa' => [
                'card' => 'Kedaluwarsa',
                'sub' => 'Periode konfirmasi / pembayaran berakhir',
                'tone' => 'danger',
                'wl_status' => 'Kedaluwarsa',
                'wl_desc' => 'Periode konfirmasi atau pembayaran 48 jam telah berakhir. Riwayat minat tetap tersimpan; hubungi Admin atau tunggu perpanjangan periode dari Owner IEC.',
            ],
            'sudah_dikonfirmasi' => [
                'card' => 'Dikonfirmasi',
                'sub' => 'Konfirmasi keikutsertaan tercatat',
                'tone' => 'green',
                'wl_status' => 'Sudah Dikonfirmasi',
                'wl_desc' => 'Penempatan kelas dan konfirmasi keikutsertaan Anda telah tercatat di IEC.',
            ],
        ];

        $meta = $statusMap[$stateKey] ?? $statusMap['pendaftaran_berhasil'];
        $statusPendaftaran = $meta['card'];
        $statusPendaftaranSub = $meta['sub'];
        $statusPendaftaranTone = $meta['tone'];
        $statusSaatIni = $meta['wl_status'];
        $statusDeskripsi = $meta['wl_desc'];

        // Queue Position & SAW Priority (STRICTLY separated from Daftar Minat / Opsi B)
        $posisiAntrean = 'Belum tersedia';
        $posisiAntreanSub = 'Muncul setelah penempatan Owner dan konfirmasi akhir pembayaran';
        $posisiAntreanTone = 'muted';
        $posisiKeterangan = 'Posisi antrean belum tersedia. Posisi akan muncul setelah jadwal dikonfirmasi dan pembayaran dikonfirmasi final oleh Owner IEC.';
        $queuePosition = null;
        $queueTotal = 0;
        $queueAhead = null;
        $queueBehind = null;
        $queueProgressPct = 0;
        $waitingListQueueNumber = null;
        $sawRank = null;
        $hasSawCalculated = false;
        $waitingListJoinedAt = null;

        $waitingListTrackService = new WaitingListService();
        $jalurWaitingList = $waitingListTrackService->resolveStudentTrack($pendaftaran);
        $jalurWaitingListLabel = $waitingListTrackService->getTrackLabel($jalurWaitingList);

        if ($isPlaced) {
            $posisiAntrean = 'Sudah ditempatkan';
            $posisiAntreanSub = 'Anda telah mendapatkan penempatan kelas';
            $posisiAntreanTone = 'green';
            $posisiKeterangan = 'Anda telah mendapatkan penempatan kelompok kelas.';
            $queueProgressPct = 100;
        } elseif ($isInWaitingList && $waitingList) {
            $groupKelasId = $waitingList->kelas_id ?: ($pendaftaran ? $pendaftaran->kelas_id : null);
            $waitingListJoinedAt = $waitingList->tgl_masuk ?? $waitingList->created_at;

            $queueQuery = WaitingList::where('status', 'Menunggu')
                ->when(Schema::hasColumn('waiting_lists', 'waiting_list_type'), function ($q) {
                    $q->where('waiting_list_type', WaitingList::TYPE_PENEMPATAN);
                })
                ->whereHas('pendaftaran', function ($q) use ($waitingListTrackService, $jalurWaitingList) {
                    $waitingListTrackService->applyTrackFilterToPendaftaranQuery($q, $jalurWaitingList);
                });
            if ($groupKelasId) {
                $queueQuery->where('kelas_id', $groupKelasId);
            }

            // 1) Nomor Antrean Waiting List (urutan resmi masuk Waiting List pada jalur & kelompok kelas yang sama)
            $chronologicalRows = (clone $queueQuery)
                ->orderBy('tgl_masuk', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id']);

            $chronoIdx = $chronologicalRows->search(fn ($row) => (int) $row->id === (int) $waitingList->id);
            $total = $chronologicalRows->count();

            // 2) Peringkat Prioritas SAW (HANYA dari database jika sudah dihitung, tidak pernah dibuat-buat)
            $hasSawCalculated = $waitingList->ranking !== null;
            $sawRank = $hasSawCalculated ? (int) $waitingList->ranking : null;

            if ($chronoIdx !== false && $total > 0) {
                $waitingListQueueNumber = $chronoIdx + 1;
                $queuePosition = $hasSawCalculated ? $sawRank : $waitingListQueueNumber;
                $queueTotal = $total;
                $queueAhead = max(0, $queuePosition - 1);
                $queueBehind = max(0, $queueTotal - $queuePosition);
                $queueProgressPct = round(($queuePosition / $queueTotal) * 100, 1);

                $posisiAntrean = $queuePosition . ' dari ' . $queueTotal;
                $posisiAntreanSub = $hasSawCalculated
                    ? 'Peringkat prioritas SAW pada jalur ' . $jalurWaitingListLabel
                    : 'Nomor antrean resmi pada jalur ' . $jalurWaitingListLabel;
                $posisiAntreanTone = 'green';
                $posisiKeterangan = 'Anda terdaftar resmi dalam Waiting List jalur ' . $jalurWaitingListLabel . ' pada kelompok kelas ini.';
            }
        } elseif ($isWaitingClassOpening) {
            // Daftar Minat (Opsi B): BUKAN Waiting List — tidak mendapat nomor antrean & tidak masuk SAW
            $posisiAntrean = 'Daftar Minat';
            $posisiAntreanSub = 'Menunggu pembukaan kelas tanpa pembayaran DP';
            $posisiAntreanTone = 'amber';
            $posisiKeterangan = 'Kamu terdaftar dalam Daftar Minat untuk menunggu pembukaan kelas oleh Owner IEC.';
        }

        // Single Source of Truth untuk Kategori Kelas & Level:
        // 1. Jika sudah ditempatkan resmi di penempatan_kelas -> level kelas penempatan
        // 2. Jika pendaftaran sudah punya level_id (keputusan Owner atau otomatis Level 1 siswa baru) -> level pendaftaran
        // 3. Jika tes_penempatans sudah dinilai Owner -> level hasil tes Owner
        // 4. Fallback ke kelas terhubung hanya bila level_id pendaftaran kosong (tidak pernah default Elementary untuk siswa Pernah)
        $assignedKelas = $kelasPenempatan
            ?: ($pendaftaran && $pendaftaran->kelas ? $pendaftaran->kelas : ($waitingList && $waitingList->kelas ? $waitingList->kelas : null));

        $assignedLevel = ($kelasPenempatan && $kelasPenempatan->level)
            ? $kelasPenempatan->level
            : (($pendaftaran && $pendaftaran->level)
                ? $pendaftaran->level
                : (($tesPenempatan && $tesPenempatan->level)
                    ? $tesPenempatan->level
                    : ($assignedKelas && $assignedKelas->level ? $assignedKelas->level : null)));
        $resolvedLevelId = $assignedLevel ? (int) $assignedLevel->id : null;

        $assignedJadwal = ($assignedKelas && $assignedKelas->jadwal)
            ? $assignedKelas->jadwal
            : ($pendaftaran && ($hasOwnerPlacement || $isWaitingClassOpening || $isWaitingStudentChoice || $isAwaitingOwnerConfirmation || $isAutoLevelBeginner || ($tesPenempatan && $tesPenempatan->level_id)) ? $pendaftaran->jadwal : null);

        $kelompokKelas = 'Belum ditentukan';
        $kelompokKelasSub = 'Menunggu penentuan Owner IEC';
        $kelompokKelasTone = 'muted';

        $jenisKelas = 'Belum ditentukan';
        $levelKelas = 'Belum ditentukan';
        $hariPembelajaran = 'Belum ditentukan';
        $jamPembelajaran = 'Belum ditentukan';
        $jadwalPembelajaran = 'Belum ditentukan';
        $penempatanDetail = null;

        if (($hasOwnerPlacement || $isPlaced || $isWaitingClassOpening || $isWaitingStudentChoice || $isAwaitingOwnerConfirmation || $isAutoLevelBeginner || ($tesPenempatan && $tesPenempatan->level_id)) && $assignedLevel) {
            $jenisKelas = $assignedLevel->jenis_kelas;
            $levelKelas = $assignedLevel->nama_level;
            $kelompokKelas = trim($jenisKelas . ' ' . $levelKelas);
            $kelompokKelasSub = $isPlaced
                ? 'Kelompok kelas penempatan Anda'
                : ($isWaitingClassOpening
                    ? 'Menunggu pembukaan kelompok kelas'
                    : ($isAutoLevelBeginner && !$hasOwnerPlacement ? 'Ditentukan otomatis oleh sistem (Level 1)' : 'Kelompok tujuan hasil penempatan'));
            $kelompokKelasTone = 'green';

            if ($assignedJadwal) {
                $hariPembelajaran = $assignedJadwal->hari;
                $jamPembelajaran = substr((string) $assignedJadwal->jam_mulai, 0, 5)
                    . ' – '
                    . substr((string) $assignedJadwal->jam_selesai, 0, 5)
                    . ' WITA';
                $jadwalPembelajaran = $hariPembelajaran . ' • ' . $jamPembelajaran;
            }

            $penempatanDetail = [
                'jenis_kelas' => $jenisKelas,
                'level_kelas' => $levelKelas,
                'hari' => $hariPembelajaran,
                'jam' => $jamPembelajaran,
                'kelompok' => $kelompokKelas,
                'kuota' => $assignedKelas ? ($assignedKelas->kuota ?? 13) : 13,
            ];
        }

        // Konfirmasi Keikutsertaan
        $statusKonfirmasi = 'Belum tersedia';
        $statusKonfirmasiSub = 'Tersedia setelah mendapatkan penempatan';
        $statusKonfirmasiTone = 'muted';

        if ($isPlaced) {
            if ($konfirmasi) {
                $statusKonfirmasi = 'Sudah dikonfirmasi';
                $statusKonfirmasiSub = 'Pilihan: ' . $konfirmasi->status_konfirmasi;
                $statusKonfirmasiTone = 'green';
            } else {
                $statusKonfirmasi = 'Menunggu konfirmasi';
                $statusKonfirmasiSub = 'Silakan lakukan konfirmasi keikutsertaan';
                $statusKonfirmasiTone = 'amber';
            }
        }

        // Dynamic messages for Dashboard & Informasi Kelas
        $informasiSiswa = $this->buildStudentMessages($stateKey, $konfirmasi);
        $statusNotice = $this->buildInformasiKelasNotice($stateKey);

        // 4 Tahapan Pendaftaran
        $stepStates = $this->buildStepStates($stateKey, $hasOwnerPlacement);
        $tahapan = [
            [
                'judul' => 'Pendaftaran',
                'deskripsi' => 'Data pendaftaran diterima.',
                'state' => $stepStates[0],
            ],
            [
                'judul' => 'Menunggu Penempatan',
                'deskripsi' => 'Owner menentukan jenis kelas, level, dan jadwal pembelajaran.',
                'state' => $stepStates[1],
            ],
            [
                'judul' => 'Menunggu Antrean',
                'deskripsi' => 'Setelah pembayaran diverifikasi oleh Admin dan kelompok kelas ditentukan.',
                'state' => $stepStates[2],
            ],
            [
                'judul' => 'Konfirmasi Keikutsertaan',
                'deskripsi' => 'Siswa memberikan konfirmasi setelah mendapatkan penempatan.',
                'state' => $stepStates[3],
            ],
        ];

        // Student-scoped notifications from DB (never includes waiting list message if not officially enrolled)
        $notifikasiQuery = $siswa
            ? Notifikasi::where('siswa_id', $siswa->id)
                ->orderByDesc('tanggal_kirim')
                ->orderByDesc('id')
                ->get()
            : collect();

        $hasActiveOfferForNotif = ($latestOffer !== null)
            && $latestOffer->status_penawaran === PenawaranJadwal::STATUS_MENUNGGU_RESPONS;

        $notifikasiList = Notifikasi::filterSyncedForStudent($notifikasiQuery, [
            'has_pendaftaran' => $pendaftaran !== null,
            'has_active_offer' => $hasActiveOfferForNotif,
            'is_in_waiting_list' => $isInWaitingList,
            'is_placed' => $isPlaced,
        ]);

        $waitingListService = new WaitingListService();
        $nominalDp = null;
        if ($hasOwnerPlacement || $isPlaced) {
            $nominalDp = ($pendaftaran && Schema::hasColumn('pendaftarans', 'nominal_dp') && $pendaftaran->nominal_dp)
                ? (int) $pendaftaran->nominal_dp
                : $waitingListService->resolveNominalDp($jenisKelas !== 'Belum ditentukan' ? $jenisKelas : null);
        }
        $nominalDpFormatted = $nominalDp !== null
            ? 'Rp ' . number_format($nominalDp, 0, ',', '.')
            : 'Belum ditentukan';

        $statusPembayaran = 'Menunggu Pembayaran';
        $metodePembayaran = null;
        $catatanPembayaran = null;
        if ($pendaftaran && $hasEligibilityColumns) {
            $metodePembayaran = Schema::hasColumn('pendaftarans', 'metode_pembayaran') ? $pendaftaran->metode_pembayaran : null;
            $catatanPembayaran = $pendaftaran->catatan_pembayaran;
            $rawPay = trim((string) ($pendaftaran->status_pembayaran ?? ''));
            if ($rawPay === '' || mb_strtolower($rawPay) === 'belum bayar') {
                $statusPembayaran = $metodePembayaran ? 'Menunggu Bukti Pembayaran' : 'Menunggu Pembayaran';
            } else {
                $statusPembayaran = $rawPay;
            }
        } elseif ($isPaymentVerified) {
            $statusPembayaran = 'Terverifikasi';
        } elseif ($isPaymentPending) {
            $statusPembayaran = 'Menunggu Verifikasi';
        } elseif ($isPaymentRevision) {
            $statusPembayaran = 'Perlu Perbaikan';
        }

        $preferensiJadwalAwal = ($pendaftaran && $pendaftaran->jadwal)
            ? $pendaftaran->jadwal->deskripsi
            : null;

        $previousRegistrationsOffers = ($siswa && $pendaftaran && Schema::hasTable('penawaran_jadwals'))
            ? PenawaranJadwal::with(['kelas.level', 'kelas.jadwal', 'pendaftaran'])
                ->whereHas('pendaftaran', fn ($q) => $q->where('siswa_id', $siswa->id)->where('id', '!=', $pendaftaran->id))
                ->orderByDesc('pendaftaran_id')
                ->orderBy('urutan_penawaran')
                ->get()
            : collect();

        $paymentSummary = $pendaftaran
            ? $waitingListService->getPaymentSummary($pendaftaran)
            : [
                'biaya_pendaftaran' => 0,
                'biaya_kursus_bulanan' => 0,
                'total_biaya' => 0,
                'nominal_dp' => 0,
                'total_terverifikasi' => 0,
                'pendaftaran_terverifikasi' => 0,
                'monthly_verified_count' => 0,
                'monthly_verified_total' => 0,
                'sisa_tagihan' => 0,
                'has_verified_dp' => false,
                'has_verified_pendaftaran' => false,
                'is_lunas' => false,
                'has_pending_tx' => false,
                'pending_tx' => null,
                'latest_tx' => null,
                'status_tagihan' => 'Menunggu Pembayaran',
                'transactions' => collect(),
            ];

        $biayaPendaftaran = ($hasOwnerPlacement || $isPlaced) ? (int) ($paymentSummary['biaya_pendaftaran'] ?? $paymentSummary['nominal_dp']) : null;
        $biayaPendaftaranFormatted = $biayaPendaftaran ? 'Rp ' . number_format($biayaPendaftaran, 0, ',', '.') : 'Belum ditentukan';
        $biayaKursusBulanan = ($hasOwnerPlacement || $isPlaced) ? (int) ($paymentSummary['biaya_kursus_bulanan'] ?? 0) : null;
        $biayaKursusBulananFormatted = $biayaKursusBulanan ? 'Rp ' . number_format($biayaKursusBulanan, 0, ',', '.') : 'Belum ditentukan';
        $monthlyVerifiedCount = (int) ($paymentSummary['monthly_verified_count'] ?? 0);
        $monthlyVerifiedTotal = (int) ($paymentSummary['monthly_verified_total'] ?? 0);

        $totalBiaya = $biayaPendaftaran;
        $totalBiayaFormatted = $biayaPendaftaranFormatted;
        $totalTerverifikasi = (int) $paymentSummary['total_terverifikasi'];
        $totalTerverifikasiFormatted = 'Rp ' . number_format($totalTerverifikasi, 0, ',', '.');
        $sisaTagihan = ($hasOwnerPlacement || $isPlaced) ? (int) $paymentSummary['sisa_tagihan'] : null;
        $sisaTagihanFormatted = $sisaTagihan !== null ? 'Rp ' . number_format($sisaTagihan, 0, ',', '.') : 'Belum ditentukan';
        $hasVerifiedDp = (bool) $paymentSummary['has_verified_dp'];
        $isLunas = (bool) $paymentSummary['is_lunas'];
        $statusTagihan = $paymentSummary['status_tagihan'];
        $paymentTransactions = $paymentSummary['transactions'];
        $hasPendingTx = (bool) $paymentSummary['has_pending_tx'];
        $latestPaymentTx = $paymentSummary['latest_tx'] ?? $paymentTransactions->first();
        $pendingPaymentTx = $paymentSummary['pending_tx'] ?? null;

        // Penentuan 5 kondisi tampilan halaman Pembayaran secara eksklusif dari database
        $latestTxStatus = $latestPaymentTx ? (string) $latestPaymentTx->status : '';
        $pendingTxStatus = $pendingPaymentTx ? (string) $pendingPaymentTx->status : '';

        if (
            $pendingTxStatus === \App\Models\PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER
            || $latestTxStatus === \App\Models\PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER
            || $statusPembayaran === \App\Models\PembayaranTransaksi::STATUS_MENUNGGU_KONFIRMASI_OWNER
        ) {
            $paymentCondition = 'menunggu_konfirmasi_owner';
        } elseif ($hasPendingTx) {
            $paymentCondition = 'menunggu_verifikasi';
        } elseif (
            $latestTxStatus === \App\Models\PembayaranTransaksi::STATUS_PERLU_PERBAIKAN
            || $statusPembayaran === 'Perlu Perbaikan'
        ) {
            $paymentCondition = 'perlu_perbaikan';
        } elseif ($isLunas || $hasVerifiedDp || $statusPembayaran === 'Terverifikasi') {
            $paymentCondition = 'terverifikasi';
        } else {
            $paymentCondition = 'belum_bayar';
        }

        $canUploadPayment = $pendaftaran !== null
            && $hasOwnerPlacement
            && !$isPlaced
            && !$offerBlocksPayment
            && !$hasPendingTx
            && !$hasVerifiedDp
            && in_array(mb_strtolower(trim((string) $statusPembayaran)), ['belum bayar', 'menunggu pembayaran', 'menunggu bukti pembayaran', 'perlu perbaikan', ''], true);

        $canUploadPelunasan = $pendaftaran !== null
            && ($hasOwnerPlacement || $isPlaced)
            && !$offerBlocksPayment
            && $hasVerifiedDp
            && !$hasPendingTx
            && ($biayaKursusBulanan ?? 0) > 0;

        $hasUploadedProof = $pendaftaran !== null
            && !empty($pendaftaran->bukti_pembayaran)
            && Storage::disk('local')->exists($pendaftaran->bukti_pembayaran);

        $studentPaymentHistories = ($pendaftaran && Schema::hasTable('pembayaran_status_histories'))
            ? \App\Models\PembayaranStatusHistory::where('pendaftaran_id', $pendaftaran->id)
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        $bankSettings = \App\Models\RekeningResmi::activeBankSettings();
        $bankConfigured = !empty($bankSettings['name'])
            && !empty($bankSettings['account_holder'])
            && !empty($bankSettings['account_number']);
        $officeSettings = config('iec_payment.office', []);

        $qrisSetting = QrisSetting::current();
        $qrisAvailable = $qrisSetting !== null && $qrisSetting->isAvailableForStudents();

        // Kondisi Halaman Posisi Antrean (5 Kondisi Dinamis sesuai Aturan Bisnis IEC)
        if ($isPlaced) {
            $queueCondition = 'sudah_ditempatkan';
        } elseif ($isWaitingClassOpening) {
            $queueCondition = 'menunggu_pembukaan_kelas';
        } elseif ($isInWaitingList && $waitingList && $hasSawCalculated) {
            $queueCondition = 'menunggu_keputusan_owner';
        } elseif ($isInWaitingList && $waitingList) {
            $queueCondition = 'masuk_waiting_list';
        } else {
            $queueCondition = 'belum_masuk_waiting_list';
        }

        // Progress Perjalanan Pendaftaran Vertikal (disesuaikan dengan jalur aktual siswa)
        if ($queueCondition === 'menunggu_pembukaan_kelas') {
            // Jalur Opsi B (Daftar Minat): JANGAN tampilkan tahap Pembayaran atau Waiting List
            $queueJourneySteps = [
                [
                    'title' => 'Pendaftaran Diterima',
                    'desc' => 'Data pendaftaranmu sudah tercatat di sistem IEC.',
                    'status' => 'done',
                    'badge' => 'Selesai',
                ],
                [
                    'title' => 'Penentuan Kategori & Level',
                    'desc' => $jenisKelas !== 'Belum ditentukan'
                        ? trim($jenisKelas . ' ' . ($levelKelas !== 'Belum ditentukan' ? $levelKelas : ''))
                        : 'Penyesuaian kategori dan level kelas.',
                    'status' => 'done',
                    'badge' => 'Selesai',
                ],
                [
                    'title' => 'Terdaftar di Daftar Minat (Opsi B)',
                    'desc' => 'Menunggu kelas pada jadwal pilihan awal dibuka tanpa kewajiban pembayaran DP.',
                    'status' => 'current',
                    'badge' => 'Sedang Berlangsung',
                ],
                [
                    'title' => 'Pembukaan Kelas oleh Owner',
                    'desc' => 'Kamu akan menerima kabar lewat WhatsApp dan Notifikasi begitu kelas resmi dibuka.',
                    'status' => 'pending',
                    'badge' => 'Menunggu',
                ],
            ];
        } else {
            $isCancelledState = $stateKey === 'dibatalkan_oleh_siswa';
            $isRevPay = $paymentCondition === 'perlu_perbaikan';
            $isPayDone = $isLunas || $hasVerifiedDp || $isInWaitingList || $isPlaced;
            $isPayActive = !$isPayDone && !$isCancelledState && ($hasOwnerPlacement || in_array($paymentCondition, ['menunggu_verifikasi', 'menunggu_konfirmasi_owner', 'perlu_perbaikan'], true));

            $stepDaftar = $pendaftaran ? 'done' : 'current';
            $stepPenempatanAwal = !$pendaftaran
                ? 'pending'
                : ($isCancelledState ? 'error' : (($hasOwnerPlacement || $isPlaced) ? 'done' : 'current'));
            $stepPembayaran = $isPayDone
                ? 'done'
                : ($isRevPay ? 'error' : ($isPayActive ? 'current' : 'pending'));
            $stepWaitingList = $isPlaced
                ? 'done'
                : ($isInWaitingList ? 'current' : 'pending');
            $stepKeputusanOwner = $isPlaced
                ? 'done'
                : (($isInWaitingList && $hasSawCalculated) ? 'current' : 'pending');
            $stepKonfirmasi = ($isPlaced && $konfirmasi)
                ? 'done'
                : ($isPlaced ? 'current' : 'pending');

            $badgeFor = static fn (string $st): string => match ($st) {
                'done' => 'Selesai',
                'current' => 'Sedang Berlangsung',
                'error' => 'Perlu Tindakan',
                default => 'Belum Dimulai',
            };

            $payStepDesc = match ($paymentCondition) {
                'terverifikasi' => 'Pembayaran telah dikonfirmasi final oleh Owner IEC.',
                'menunggu_konfirmasi_owner' => 'Pemeriksaan awal Admin selesai, menunggu konfirmasi akhir Owner IEC.',
                'menunggu_verifikasi' => 'Bukti pembayaran sedang diperiksa oleh Admin IEC.',
                'perlu_perbaikan' => 'Bukti pembayaran perlu diperbaiki dan diunggah ulang.',
                default => 'Selesaikan pembayaran setelah jadwal kelas dikonfirmasi.',
            };

            $wlStepDesc = $isPlaced
                ? 'Tahap antrean Waiting List selesai.'
                : ($isInWaitingList
                    ? ($hasSawCalculated
                        ? 'Terdaftar di Waiting List dengan hasil prioritas SAW tercatat.'
                        : 'Terdaftar di Waiting List; menunggu proses perhitungan prioritas SAW.')
                    : 'Aktif setelah pembayaran dikonfirmasi final oleh Owner IEC.');

            $queueJourneySteps = [
                [
                    'title' => 'Pendaftaran Akun & Formulir',
                    'desc' => $pendaftaran ? 'Data pendaftaran telah tersimpan di IEC.' : 'Lengkapi formulir pendaftaran terlebih dahulu.',
                    'status' => $stepDaftar,
                    'badge' => $badgeFor($stepDaftar),
                ],
                [
                    'title' => 'Penentuan Kelas & Jadwal',
                    'desc' => $isCancelledState
                        ? 'Pendaftaran dibatalkan oleh siswa.'
                        : (($hasOwnerPlacement || $isPlaced)
                            ? trim($jenisKelas . ' ' . ($levelKelas !== 'Belum ditentukan' ? $levelKelas : ''))
                            : 'Menunggu penawaran atau penentuan kelas dari IEC.'),
                    'status' => $stepPenempatanAwal,
                    'badge' => $badgeFor($stepPenempatanAwal),
                ],
                [
                    'title' => 'Pembayaran & Konfirmasi Owner',
                    'desc' => $payStepDesc,
                    'status' => $stepPembayaran,
                    'badge' => $badgeFor($stepPembayaran),
                ],
                [
                    'title' => 'Masuk Waiting List',
                    'desc' => $wlStepDesc,
                    'status' => $stepWaitingList,
                    'badge' => $badgeFor($stepWaitingList),
                ],
                [
                    'title' => 'Penempatan Kelas oleh Owner',
                    'desc' => $isPlaced
                        ? 'Owner IEC telah menetapkan penempatan kelasmu.'
                        : 'Owner menentukan penempatan berdasarkan prioritas dan ketersediaan kelas.',
                    'status' => $stepKeputusanOwner,
                    'badge' => $badgeFor($stepKeputusanOwner),
                ],
                [
                    'title' => 'Konfirmasi Keikutsertaan',
                    'desc' => ($isPlaced && $konfirmasi)
                        ? 'Konfirmasi keikutsertaan sudah tercatat.'
                        : 'Konfirmasikan kesediaanmu mengikuti kelas setelah ditempatkan.',
                    'status' => $stepKonfirmasi,
                    'badge' => $badgeFor($stepKonfirmasi),
                ],
            ];
        }

        return compact(
            'stateKey',
            'isWaitingOfferFromOwner',
            'namaSiswa',
            'siswa',
            'pendaftaran',
            'waitingList',
            'penempatanRecord',
            'konfirmasi',
            'hasOwnerPlacement',
            'isPaymentVerified',
            'isPlaced',
            'isInWaitingList',
            'statusPendaftaran',
            'statusPendaftaranSub',
            'statusPendaftaranTone',
            'statusSaatIni',
            'statusDeskripsi',
            'posisiAntrean',
            'posisiAntreanSub',
            'posisiAntreanTone',
            'posisiKeterangan',
            'queuePosition',
            'queueTotal',
            'queueAhead',
            'queueBehind',
            'queueProgressPct',
            'waitingListQueueNumber',
            'sawRank',
            'hasSawCalculated',
            'waitingListJoinedAt',
            'jalurWaitingList',
            'jalurWaitingListLabel',
            'queueCondition',
            'queueJourneySteps',
            'kelompokKelas',
            'kelompokKelasSub',
            'kelompokKelasTone',
            'jenisKelas',
            'levelKelas',
            'hariPembelajaran',
            'jamPembelajaran',
            'jadwalPembelajaran',
            'penempatanDetail',
            'statusKonfirmasi',
            'statusKonfirmasiSub',
            'statusKonfirmasiTone',
            'informasiSiswa',
            'statusNotice',
            'tahapan',
            'notifikasiList',
            'nominalDp',
            'nominalDpFormatted',
            'statusPembayaran',
            'metodePembayaran',
            'catatanPembayaran',
            'canUploadPayment',
            'canUploadPelunasan',
            'biayaPendaftaran',
            'biayaPendaftaranFormatted',
            'biayaKursusBulanan',
            'biayaKursusBulananFormatted',
            'monthlyVerifiedCount',
            'monthlyVerifiedTotal',
            'totalBiaya',
            'totalBiayaFormatted',
            'totalTerverifikasi',
            'totalTerverifikasiFormatted',
            'sisaTagihan',
            'sisaTagihanFormatted',
            'hasVerifiedDp',
            'isLunas',
            'statusTagihan',
            'paymentTransactions',
            'hasPendingTx',
            'latestPaymentTx',
            'pendingPaymentTx',
            'paymentCondition',
            'hasUploadedProof',
            'bankSettings',
            'bankConfigured',
            'officeSettings',
            'latestOffer',
            'offerHistory',
            'offerIsClosed',
            'offerIsCancelled',
            'offerBlocksPayment',
            'preferensiJadwalAwal',
            'previousRegistrationsOffers',
            'qrisAvailable',
            'isPriorCourse',
            'isAutoLevelBeginner',
            'tesPenempatan',
            'resolvedLevelId',
            'studentPaymentHistories',
            'awaitingOptionBConfirmation',
            'optionBPeriode',
            'isOptionBConfirmed'
        );
    }

    private function buildStudentMessages(string $stateKey, $konfirmasi): array
    {
        switch ($stateKey) {
            case 'belum_mendaftar':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Belum terdaftar pada waiting list',
                    'pesan' => 'Akun Anda sudah aktif, namun data pendaftaran belum ditemukan. Silakan lengkapi formulir pendaftaran terlebih dahulu.',
                ]];
            case 'menunggu_konfirmasi_owner':
                return [[
                    'tone' => 'green',
                    'judul' => 'Menunggu Konfirmasi Owner',
                    'pesan' => 'Jenis kelas dan Level 1 Anda sudah ditentukan otomatis oleh sistem dan jadwal pilihan Anda tersedia. Menunggu konfirmasi Owner IEC.',
                ]];
            case 'menunggu_penempatan_owner':
            case 'pendaftaran_berhasil':
                return [[
                    'tone' => 'green',
                    'judul' => 'Menunggu Penempatan Owner',
                    'pesan' => 'Data pendaftaran Anda telah diterima. Silakan menunggu proses penentuan kelompok kelas oleh Owner IEC.',
                ]];
            case 'menunggu_konfirmasi_pembukaan':
                return [[
                    'tone' => 'green',
                    'judul' => 'Periode Konfirmasi & Pembayaran 48 Jam Dibuka',
                    'pesan' => 'Owner IEC membuka periode konfirmasi selama 48 jam untuk kelas sesuai preferensi awal Anda. Silakan konfirmasi minat di Dashboard Siswa sebelum melanjutkan pembayaran DP.',
                ]];
            case 'tidak_berminat_pembukaan':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Keputusan Tidak Berminat Tercatat',
                    'pesan' => 'Anda memilih tidak melanjutkan tawaran pembukaan kelas ini. Riwayat pendaftaran dan Daftar Minat tetap tersimpan aman.',
                ]];
            case 'kedaluwarsa':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Periode Konfirmasi / Pembayaran Berakhir',
                    'pesan' => 'Batas waktu 48 jam telah berakhir. Sistem tidak menganggap kelas disetujui atau DP dibayar. Hubungi Admin atau tunggu perpanjangan periode Owner.',
                ]];
            case 'menunggu_penempatan':
                return [
                    [
                        'tone' => 'green',
                        'judul' => 'Pendaftaran diterima',
                        'pesan' => 'Data pendaftaran Anda telah diterima.',
                    ],
                    [
                        'tone' => 'amber',
                        'judul' => 'Menunggu Penempatan',
                        'pesan' => 'Owner IEC sedang menentukan jenis kelas, level, dan jadwal pembelajaran Anda.',
                    ],
                ];
            case 'menunggu_keputusan_siswa':
            case 'menunggu_persetujuan_siswa':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Menunggu Pilihan Jadwal',
                    'pesan' => 'Hasil penempatan Anda sudah tersedia. Silakan tentukan pilihan jadwal melalui menu Penawaran Jadwal.',
                ]];
            case 'menunggu_pembukaan_kelas':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Menunggu Pembukaan Kelas',
                    'pesan' => 'Anda terdaftar pada antrean pembukaan kelompok kelas sesuai kategori, level, dan jadwal pilihan awal Anda.',
                ]];
            case 'dibatalkan_oleh_siswa':
                return [[
                    'tone' => 'danger',
                    'judul' => 'Pendaftaran Dibatalkan',
                    'pesan' => 'Pendaftaran ini telah dibatalkan oleh siswa dan disimpan sebagai riwayat.',
                ]];
            case 'menunggu_pembayaran':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Menunggu Pembayaran',
                    'pesan' => 'Silakan lakukan pembayaran DP sesuai informasi yang telah diberikan.',
                ]];
            case 'menunggu_verifikasi_pembayaran':
                return [[
                    'tone' => 'amber',
                    'judul' => 'Menunggu Verifikasi Pembayaran',
                    'pesan' => 'Bukti pembayaran Anda sedang diperiksa oleh Admin IEC.',
                ]];
            case 'perlu_perbaikan_pembayaran':
                return [[
                    'tone' => 'danger',
                    'judul' => 'Perlu Perbaikan Pembayaran',
                    'pesan' => 'Bukti pembayaran Anda perlu diperbaiki. Silakan periksa keterangan dari Admin dan unggah kembali bukti pembayaran yang sesuai.',
                ]];
            case 'menunggu_waiting_list':
                return [[
                    'tone' => 'green',
                    'judul' => 'Menunggu dalam Waiting List',
                    'pesan' => 'Anda telah resmi masuk waiting list IEC. Silakan lihat posisi antrean melalui menu Posisi Antrean.',
                ]];
            case 'menunggu_konfirmasi':
                return [
                    [
                        'tone' => 'green',
                        'judul' => 'Penempatan kelas tersedia',
                        'pesan' => 'Anda telah mendapatkan penempatan kelas. Silakan periksa informasi kelas dan lakukan konfirmasi keikutsertaan.',
                    ],
                    [
                        'tone' => 'amber',
                        'judul' => 'Konfirmasi diperlukan',
                        'pesan' => 'Silakan lakukan konfirmasi keikutsertaan sesuai penempatan yang telah diberikan.',
                    ],
                ];
            case 'sudah_dikonfirmasi':
                return [[
                    'tone' => 'green',
                    'judul' => 'Konfirmasi tercatat',
                    'pesan' => 'Konfirmasi keikutsertaan Anda (' . ($konfirmasi->status_konfirmasi ?? 'Tercatat') . ') telah disimpan.',
                ]];
            default:
                return [];
        }
    }

    private function buildInformasiKelasNotice(string $stateKey): array
    {
        switch ($stateKey) {
            case 'menunggu_waiting_list':
                return [
                    'lead' => 'Anda masih dalam waiting list.',
                    'body' => 'Silakan pantau informasi penempatan kelas melalui akun Anda secara berkala.',
                    'tone' => 'green',
                ];
            case 'menunggu_keputusan_siswa':
            case 'menunggu_persetujuan_siswa':
                return [
                    'lead' => 'Menunggu pilihan jadwal Anda.',
                    'body' => 'Silakan buka menu Penawaran Jadwal untuk memilih jadwal alternatif, menunggu pembukaan kelas, atau membatalkan pendaftaran.',
                    'tone' => 'amber',
                ];
            case 'menunggu_pembukaan_kelas':
                return [
                    'lead' => 'Anda sedang menunggu pembukaan kelas.',
                    'body' => 'Anda masuk antrean pembukaan kelompok kelas sesuai kategori, level, dan jadwal pilihan awal Anda.',
                    'tone' => 'amber',
                ];
            case 'dibatalkan_oleh_siswa':
                return [
                    'lead' => 'Pendaftaran dibatalkan.',
                    'body' => 'Pendaftaran Anda berstatus Dibatalkan oleh Siswa.',
                    'tone' => 'amber',
                ];
            case 'menunggu_konfirmasi':
                return [
                    'lead' => 'Penempatan kelas Anda sudah tersedia.',
                    'body' => 'Silakan periksa detail kelas di atas dan lakukan konfirmasi keikutsertaan.',
                    'tone' => 'green',
                ];
            case 'sudah_dikonfirmasi':
                return [
                    'lead' => 'Konfirmasi keikutsertaan telah tercatat.',
                    'body' => 'Anda dapat meninjau kembali detail kelompok kelas Anda pada bagian di atas.',
                    'tone' => 'green',
                ];
            case 'menunggu_pembayaran':
                return [
                    'lead' => 'Menunggu pembayaran DP.',
                    'body' => 'Silakan lakukan pembayaran DP sesuai informasi yang telah diberikan agar dapat diverifikasi Admin IEC.',
                    'tone' => 'amber',
                ];
            case 'menunggu_verifikasi_pembayaran':
                return [
                    'lead' => 'Menunggu verifikasi pembayaran.',
                    'body' => 'Bukti pembayaran Anda sedang diperiksa oleh Admin IEC.',
                    'tone' => 'amber',
                ];
            case 'perlu_perbaikan_pembayaran':
                return [
                    'lead' => 'Perlu perbaikan pembayaran.',
                    'body' => 'Bukti pembayaran Anda perlu diperbaiki. Silakan periksa keterangan dari Admin dan unggah kembali bukti pembayaran yang sesuai.',
                    'tone' => 'amber',
                ];
            case 'belum_mendaftar':
                return [
                    'lead' => 'Anda belum memiliki data pendaftaran.',
                    'body' => 'Silakan lengkapi formulir pendaftaran waiting list untuk memulai proses pendaftaran di IEC.',
                    'tone' => 'amber',
                ];
            default:
                return [
                    'lead' => 'Menunggu penempatan Owner IEC.',
                    'body' => 'Owner IEC sedang menentukan jenis kelas, level, dan jadwal pembelajaran Anda.',
                    'tone' => 'green',
                ];
        }
    }

    private function buildStepStates(string $stateKey, bool $hasOwnerPlacement): array
    {
        switch ($stateKey) {
            case 'belum_mendaftar':
                return ['current', 'pending', 'pending', 'pending'];
            case 'dibatalkan_oleh_siswa':
            case 'tidak_berminat_pembukaan':
            case 'kedaluwarsa':
                return ['done', 'pending', 'pending', 'pending'];
            case 'menunggu_konfirmasi_owner':
            case 'menunggu_penempatan_owner':
            case 'pendaftaran_berhasil':
            case 'menunggu_penempatan':
            case 'menunggu_keputusan_siswa':
            case 'menunggu_persetujuan_siswa':
                return ['done', 'current', 'pending', 'pending'];
            case 'menunggu_konfirmasi_pembukaan':
                return ['done', 'done', 'current', 'pending'];
            case 'menunggu_pembayaran':
            case 'menunggu_verifikasi_pembayaran':
            case 'perlu_perbaikan_pembayaran':
                return $hasOwnerPlacement
                    ? ['done', 'done', 'current', 'pending']
                    : ['done', 'current', 'pending', 'pending'];
            case 'menunggu_pembukaan_kelas':
            case 'menunggu_waiting_list':
                return ['done', 'done', 'current', 'pending'];
            case 'menunggu_konfirmasi':
                return ['done', 'done', 'done', 'current'];
            case 'sudah_dikonfirmasi':
                return ['done', 'done', 'done', 'done'];
            default:
                return ['pending', 'pending', 'pending', 'pending'];
        }
    }

    public function chatOwner()
    {
        $siswa = \App\Models\Siswa::where('user_id', Auth::id())->first();
        $messages = collect();

        if ($siswa && Schema::hasTable('chat_pesans')) {
            \App\Models\ChatPesan::where('siswa_id', $siswa->id)
                ->where('pengirim_role', \App\Models\ChatPesan::ROLE_OWNER)
                ->whereNull('dibaca_at')
                ->update(['dibaca_at' => now()]);

            $messages = \App\Models\ChatPesan::with('pengirim:id,name')
                ->where('siswa_id', $siswa->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();
        }

        return view('siswa.chat', compact('siswa', 'messages'));
    }

    public function kirimChatOwner(Request $request)
    {
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
            'topik' => ['nullable', 'string', 'in:' . implode(',', \App\Models\ChatPesan::TOPIK_OPTIONS)],
        ], [
            'pesan.required' => 'Tulis pesan terlebih dahulu sebelum mengirim.',
        ]);

        $siswa = \App\Models\Siswa::where('user_id', Auth::id())->first();
        if (!$siswa) {
            return redirect()->route('siswa.dashboard')
                ->withErrors(['chat' => 'Profil siswa tidak ditemukan. Silakan lengkapi pendaftaran terlebih dahulu.']);
        }

        $latestPendaftaran = $siswa->pendaftarans()->latest('id')->first();

        \App\Models\ChatPesan::create([
            'siswa_id' => $siswa->id,
            'pendaftaran_id' => $latestPendaftaran ? $latestPendaftaran->id : null,
            'pengirim_user_id' => Auth::id(),
            'pengirim_role' => \App\Models\ChatPesan::ROLE_SISWA,
            'topik' => $validated['topik'] ?? 'Pendaftaran',
            'pesan' => trim($validated['pesan']),
            'kirim_whatsapp' => false,
            'wa_status' => \App\Models\ChatPesan::WA_TIDAK_DIKIRIM,
        ]);

        try {
            $topikChat = $validated['topik'] ?? 'Pendaftaran';
            app(WhatsAppService::class)->notifyOwnersStudentFeedback(
                $siswa,
                'Pesan Chat Siswa (' . $topikChat . ')',
                trim($validated['pesan']),
                $latestPendaftaran
            );
        } catch (\Throwable $e) {
            // Notifikasi WA Owner tidak boleh memblokir pengiriman chat internal
        }

        return redirect()->route('siswa.chat.index')
            ->with('success', 'Pesan Anda berhasil dikirim ke Owner IEC.');
    }
}
