<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Level;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Services\AturanPembukaanService;
use App\Services\WaitingListService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PendaftaranController extends Controller
{
    public function create(WaitingListService $waitingListService)
    {
        $scheduleAvailability = [
            'Children' => [],
            'Elementary' => [],
        ];

        $openedSlotOptions = [
            'belum_pernah' => [
                'SD' => [],
                'SMP' => [],
                'SMA/SMK' => [],
                'Umum' => [],
            ],
            'pernah' => [
                'SD' => [],
                'SMP' => [],
                'SMA/SMK' => [],
                'Umum' => [],
            ],
        ];

        if (Schema::hasTable('levels') && Schema::hasTable('kelas') && Schema::hasTable('jadwals')) {
            $entryLevels = Level::whereIn('jenis_kelas', ['Children', 'Elementary'])
                ->where('nama_level', 'Level 1')
                ->get()
                ->keyBy('jenis_kelas');

            foreach (['Children', 'Elementary'] as $jenis) {
                $lvl = $entryLevels->get($jenis);
                if (!$lvl) {
                    continue;
                }

                $classes = Kelas::with('jadwal')
                    ->where('level_id', $lvl->id)
                    ->whereNotNull('jadwal_id')
                    ->get();

                foreach ($classes as $k) {
                    if (!$k->jadwal) {
                        continue;
                    }
                    // Kelas historis tanpa jenjang tidak dianggap tersedia untuk siswa baru mana pun.
                    $group = Kelas::normalizeJenjangGroup($k->jenjang_pendidikan);
                    if ($group === null) {
                        continue;
                    }
                    $slotKey = $this->buildSlotKey((string) $k->jadwal->hari, (string) $k->jadwal->jam_mulai);
                    $accepting = $waitingListService->isClassAcceptingStudents($k, $group);
                    $statusLabel = $accepting ? 'Tersedia' : $waitingListService->resolveAdmissionStatus($k);

                    if (!isset($scheduleAvailability[$jenis][$group][$slotKey]) || $accepting) {
                        $scheduleAvailability[$jenis][$group][$slotKey] = [
                            'accepting' => $accepting,
                            'status' => $statusLabel,
                            'sisa_slot' => $accepting ? max(0, min((int) ($k->kuota ?? 13), 13) - (int) $k->jumlah_siswa) : 0,
                        ];
                    }

                    if ($accepting && isset($openedSlotOptions['belum_pernah'][$group])) {
                        $expectedJenis = $group === Kelas::JENJANG_SD ? 'Children' : 'Elementary';
                        if ($jenis === $expectedJenis) {
                            $hariNorm = mb_strtolower(str_replace(' ', '', trim((string) $k->jadwal->hari)));
                            $jamNorm = substr(str_replace('.', ':', trim((string) $k->jadwal->jam_mulai)), 0, 5);
                            $openedSlotOptions['belum_pernah'][$group][$slotKey] = [
                                'slot_key' => $slotKey,
                                'hari_key' => $hariNorm,
                                'waktu_key' => $jamNorm,
                            ];
                        }
                    }
                }
            }

            // Untuk jalur pernah kursus, jadwal terbuka mencakup kelas aktif di level mana pun sesuai kelompok jenjang.
            $allOpenedClasses = Kelas::with(['level', 'jadwal'])
                ->whereNotNull('jadwal_id')
                ->whereNotNull('level_id')
                ->get();

            foreach ($allOpenedClasses as $k) {
                if (!$k->jadwal || !$k->level) {
                    continue;
                }
                $group = Kelas::normalizeJenjangGroup($k->jenjang_pendidikan);
                if ($group === null || !isset($openedSlotOptions['pernah'][$group])) {
                    continue;
                }
                if (!$waitingListService->isClassAcceptingStudents($k, $group)) {
                    continue;
                }
                $slotKey = $this->buildSlotKey((string) $k->jadwal->hari, (string) $k->jadwal->jam_mulai);
                $hariNorm = mb_strtolower(str_replace(' ', '', trim((string) $k->jadwal->hari)));
                $jamNorm = substr(str_replace('.', ':', trim((string) $k->jadwal->jam_mulai)), 0, 5);
                $openedSlotOptions['pernah'][$group][$slotKey] = [
                    'slot_key' => $slotKey,
                    'hari_key' => $hariNorm,
                    'waktu_key' => $jamNorm,
                ];
            }

            foreach (['belum_pernah', 'pernah'] as $track) {
                foreach ($openedSlotOptions[$track] as $grp => $map) {
                    $openedSlotOptions[$track][$grp] = array_values($map);
                }
            }
        }

        $openedScheduleSlots = [];
        if (Schema::hasTable('kelas') && Schema::hasTable('jadwals')) {
            $allOpened = Kelas::with('jadwal')->whereNotNull('jadwal_id')->get();
            foreach ($allOpened as $ok) {
                if (!$ok->jadwal) {
                    continue;
                }
                $slotKey = $this->buildSlotKey((string) $ok->jadwal->hari, (string) $ok->jadwal->jam_mulai);
                $openedScheduleSlots[$slotKey] = true;
            }
        }

        $loggedInSiswa = (Auth::check() && Auth::user()->hasRole('Siswa'))
            ? Siswa::where('user_id', Auth::id())->first()
            : null;

        return view('public.pendaftaran', compact('scheduleAvailability', 'loggedInSiswa'));
    }

    public function store(
        Request $request,
        AturanPembukaanService $aturanService,
        WaitingListService $waitingListService
    ) {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'no_whatsapp' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'jenjang_pendidikan' => ['required', 'in:SD,SMP,SMA,SMK,Umum'],
            'riwayat_kursus' => ['required', 'in:Belum pernah,Belum Pernah,Pernah'],
            'tempat_kursus_sebelumnya' => ['nullable', 'required_if:riwayat_kursus,Pernah', 'string', 'max:255'],
            'pilihan_hari' => ['required', 'string', 'max:50'],
            'pilihan_waktu' => ['required', 'string', 'max:50'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'no_whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10–15 digit angka.',
            'email.email' => 'Format alamat email tidak valid.',
            'jenjang_pendidikan.required' => 'Jenjang pendidikan wajib dipilih.',
            'riwayat_kursus.required' => 'Riwayat kursus bahasa Inggris wajib dipilih.',
            'tempat_kursus_sebelumnya.required_if' => 'Nama tempat kursus sebelumnya wajib diisi jika pernah kursus.',
        ]);

        $riwayatNormalized = mb_strtolower(trim((string) $validated['riwayat_kursus'])) === 'pernah'
            ? 'Pernah'
            : 'Belum pernah';
        $isPriorCourse = $riwayatNormalized === 'Pernah';

        // Strict validation: prevent students from manually submitting a level that violates business rules
        $beginnerLevel = !$isPriorCourse
            ? $aturanService->resolveEntryLevelForBeginner($validated['jenjang_pendidikan'])
            : null;

        if ($request->filled('level_id') || $request->filled('level')) {
            $submittedLevelId = $request->input('level_id');
            if ($isPriorCourse) {
                return back()->withInput()->withErrors([
                    'level_id' => 'Siswa yang pernah kursus tidak dapat menentukan level sendiri. Penentuan kelas dan level dilakukan oleh Owner IEC setelah tes penempatan offline.',
                ]);
            }
            if ($beginnerLevel && (int) $submittedLevelId !== (int) $beginnerLevel->id) {
                return back()->withInput()->withErrors([
                    'level_id' => 'Siswa yang belum pernah kursus otomatis ditempatkan pada ' . $beginnerLevel->jenis_kelas . ' ' . $beginnerLevel->nama_level . ' sesuai jenjang pendidikan dan tidak dapat memilih level lain.',
                ]);
            }
        }

        $normalizedEmail = !empty($validated['email']) ? mb_strtolower(trim((string) $validated['email'])) : null;
        if ($normalizedEmail && !Auth::check()) {
            $emailExists = \App\Models\User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists();
            if ($emailExists) {
                return back()->withInput()->withErrors(['email' => 'Alamat email ini sudah digunakan oleh akun lain.']);
            }
        }

        // Map student's day & time preference strictly to matching jadwal record
        $hariCompact = str_replace(' ', '', $validated['pilihan_hari']);
        $waktuStart = substr(str_replace('.', ':', $validated['pilihan_waktu']), 0, 5) . ':00';

        $jadwal = Jadwal::where(function ($q) use ($hariCompact, $validated) {
                $q->where('hari', $hariCompact)
                    ->orWhere('hari', $validated['pilihan_hari']);
            })
            ->where(function ($q) use ($waktuStart) {
                $q->where('jam_mulai', $waktuStart)
                    ->orWhere('jam_mulai', substr($waktuStart, 0, 5));
            })
            ->first();

        if (!$jadwal) {
            return back()->withInput()->withErrors([
                'pilihan_waktu' => 'Jadwal yang dipilih belum tersedia atau belum dibuka di sistem IEC.',
            ]);
        }

        // Validasi backend wajib: siswa tidak boleh memilih jadwal yang belum dibuka
        $beginnerAvailability = null;
        if (Schema::hasTable('kelas')) {
            if (!$isPriorCourse && $beginnerLevel) {
                $beginnerAvailability = $aturanService->evaluateScheduleAvailability($beginnerLevel, (int) $jadwal->id);
                if (($beginnerAvailability['status_jadwal'] ?? 'Belum Dibuka') === 'Belum Dibuka') {
                    return back()->withInput()->withErrors([
                        'pilihan_waktu' => 'Jadwal ' . $jadwal->deskripsi . ' belum dibuka untuk ' . $beginnerLevel->jenis_kelas . ' ' . $beginnerLevel->nama_level . '. Silakan pilih jadwal yang sudah dibuka.',
                    ]);
                }
            } else {
                $hasAnyOpenedClassOnSchedule = Kelas::where('jadwal_id', $jadwal->id)->exists();
                if (!$hasAnyOpenedClassOnSchedule) {
                    return back()->withInput()->withErrors([
                        'pilihan_waktu' => 'Jadwal ' . $jadwal->deskripsi . ' belum dibuka di IEC. Silakan pilih jadwal yang sudah dibuka.',
                    ]);
                }
            }
        }

        $hasConsent = $request->boolean('whatsapp_consent');
        $loggedInSiswaUser = (Auth::check() && Auth::user()->hasRole('Siswa')) ? Auth::user() : null;

        // Satu siswa tidak boleh memiliki lebih dari satu pendaftaran aktif sekaligus.
        // Pendaftaran baru hanya diizinkan jika pendaftaran sebelumnya sudah dibatalkan/ditutup/selesai.
        if ($this->hasActiveRegistration($loggedInSiswaUser?->id, (string) $validated['no_whatsapp'])) {
            return back()->withInput()->withErrors([
                'no_whatsapp' => 'Anda masih memiliki pendaftaran yang sedang diproses. Silakan pantau statusnya melalui portal siswa. Pendaftaran baru dapat dibuat setelah pendaftaran sebelumnya dibatalkan, ditutup, atau selesai.',
            ]);
        }

        $siswaData = [
            'user_id' => $loggedInSiswaUser ? $loggedInSiswaUser->id : null,
            'nama' => $validated['nama_lengkap'],
            'no_whatsapp' => $validated['no_whatsapp'],
            'jenjang_pendidikan' => $validated['jenjang_pendidikan'],
            'riwayat_kursus' => $riwayatNormalized,
            'tgl_daftar' => now()->toDateString(),
            'status' => 'Menunggu',
        ];

        if (Schema::hasColumn('siswas', 'whatsapp_consent')) {
            $siswaData['whatsapp_consent'] = $hasConsent;
            $siswaData['whatsapp_consent_at'] = $hasConsent ? now() : null;
            $siswaData['whatsapp_consent_revoked_at'] = null;
        }

        if ($loggedInSiswaUser) {
            $existingSiswa = Siswa::where('user_id', $loggedInSiswaUser->id)->first();
            if ($existingSiswa) {
                $existingSiswa->update($siswaData);
                $siswa = $existingSiswa;
            } else {
                $siswa = Siswa::create($siswaData);
            }

            if (Schema::hasColumn('users', 'no_whatsapp')) {
                $loggedInSiswaUser->update(['no_whatsapp' => $validated['no_whatsapp']]);
            }
        } else {
            $siswa = Siswa::create($siswaData);
        }

        $hasEligibilityCols = Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner');
        $hasAlurCols = Schema::hasColumn('pendaftarans', 'status_alur');

        // Default: Pernah kursus -> wajib tes penempatan offline & keputusan Owner (TIDAK otomatis Level 1)
        $pendaftaranData = [
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $validated['jenjang_pendidikan'],
            'riwayat_kursus' => $riwayatNormalized,
            'level_id' => null,
            'jadwal_id' => $jadwal->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ];

        if ($hasEligibilityCols) {
            $pendaftaranData['kelas_id'] = null;
            $pendaftaranData['penempatan_oleh_owner'] = false;
            $pendaftaranData['status_pembayaran'] = 'Belum Bayar';
        }
        if ($hasAlurCols) {
            $pendaftaranData['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER;
        }

        $redirectToPenawaran = false;
        $successMessage = 'Pendaftaran berhasil dicatat! Silakan mengikuti tes penempatan offline agar Owner IEC dapat menentukan kategori kelas dan level Anda.';

        // Belum pernah kursus -> otomatis Level 1 sesuai jenjang pendidikan + pemeriksaan ketersediaan kelas per kelompok jenjang
        if (!$isPriorCourse && $beginnerLevel) {
            $pendaftaranData['level_id'] = $beginnerLevel->id;
            $availability = $aturanService->evaluateScheduleAvailability($beginnerLevel, (int) $jadwal->id);

            if ($availability['can_open'] && $availability['kelas']) {
                // Kelas memenuhi ketentuan -> lanjut ke konfirmasi Owner (tanpa menentukan ulang Level 1)
                if ($hasEligibilityCols) {
                    $pendaftaranData['kelas_id'] = $availability['kelas']->id;
                }
                $pendaftaranData['status'] = 'Menunggu Konfirmasi Owner';
                if ($hasAlurCols) {
                    $pendaftaranData['status_alur'] = Pendaftaran::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER;
                }
                $successMessage = 'Pendaftaran berhasil! Sistem menempatkan Anda otomatis di '
                    . $beginnerLevel->jenis_kelas . ' ' . $beginnerLevel->nama_level
                    . '. Jadwal pilihan Anda tersedia dan kini menunggu konfirmasi Owner IEC.';
            } else {
                // Kelas tidak dapat dibuka (belum dibuka / kuota 13 penuh / berjalan >= 2 bulan / ditutup) -> Opsi A/B/C
                $pendaftaranData['status'] = 'Menunggu Keputusan Siswa';
                if ($hasAlurCols) {
                    $rules = $aturanService->getRules();
                    $pendaftaranData['status_alur'] = Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM;
                    $pendaftaranData['batas_waktu_pilihan_at'] = now()->addHours($rules['batas_waktu_pilihan_jam']);
                }
                $redirectToPenawaran = true;
                $successMessage = 'Pendaftaran berhasil! Sistem menempatkan Anda otomatis di '
                    . $beginnerLevel->jenis_kelas . ' ' . $beginnerLevel->nama_level
                    . '. Jadwal pilihan awal Anda saat ini ' . mb_strtolower($availability['status_jadwal'])
                    . ', silakan pilih Opsi A, B, atau C pada halaman Penawaran Jadwal.';
            }
        }

        // Always create a NEW Pendaftaran row so previous registration history is preserved (Daftar Baru)
        Pendaftaran::create($pendaftaranData);

        if ($loggedInSiswaUser) {
            if ($redirectToPenawaran) {
                return redirect()->route('siswa.penawaran-jadwal')->with('success', $successMessage);
            }

            return redirect()->route('siswa.dashboard')->with('success', $successMessage);
        }

        session([
            'registered_siswa_id' => $siswa->id,
            'registered_siswa_email' => $normalizedEmail,
        ]);

        return redirect()->route('buat-akun')
            ->with('success', 'Pendaftaran berhasil dicatat! Silakan buat akun siswa untuk melihat informasi kelas dan melanjutkan proses pendaftaran.');
    }

    /**
     * Apakah siswa (akun login atau nomor WhatsApp yang sama) masih punya pendaftaran aktif?
     * Pendaftaran dianggap selesai/tidak aktif jika dibatalkan, kedaluwarsa, tidak melanjutkan,
     * ditutup, ditempatkan, atau selesai. Riwayat lama tidak diubah.
     */
    private function hasActiveRegistration(?int $userId, string $noWhatsapp): bool
    {
        $terminalStatus = [
            'dibatalkan', 'dibatalkan oleh siswa', 'dibatalkan siswa', 'kedaluwarsa',
            'tidak melanjutkan tawaran kelas', 'ditutup', 'ditempatkan', 'selesai',
        ];
        $terminalAlur = [
            Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
            Pendaftaran::STATUS_ALUR_KEDALUWARSA,
            Pendaftaran::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN,
            Pendaftaran::STATUS_ALUR_DITEMPATKAN,
            Pendaftaran::STATUS_ALUR_DIKONFIRMASI,
        ];
        $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');

        $siswaIds = Siswa::query()
            ->where(function ($q) use ($userId, $noWhatsapp) {
                $q->where('no_whatsapp', $noWhatsapp);
                if ($userId) {
                    $q->orWhere('user_id', $userId);
                }
            })
            ->pluck('id');

        if ($siswaIds->isEmpty()) {
            return false;
        }

        return Pendaftaran::whereIn('siswa_id', $siswaIds)
            ->get()
            ->contains(function (Pendaftaran $p) use ($terminalStatus, $terminalAlur, $hasAlurCol) {
                $status = mb_strtolower(trim((string) $p->status));
                $alur = $hasAlurCol ? (string) ($p->status_alur ?? '') : '';

                return !in_array($status, $terminalStatus, true)
                    && !in_array($alur, $terminalAlur, true);
            });
    }

    private function buildSlotKey(string $hari, string $jamMulai): string
    {
        $hariCompact = mb_strtolower(str_replace(' ', '', trim($hari)));
        $jamShort = substr(str_replace('.', ':', trim($jamMulai)), 0, 5);

        return $hariCompact . '|' . $jamShort;
    }
}
