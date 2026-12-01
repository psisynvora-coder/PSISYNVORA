<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PendaftaranController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'no_whatsapp' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'jenjang_pendidikan' => ['required', 'in:SD,SMP,SMA,SMK,Umum'],
            'riwayat_kursus' => ['required', 'in:Belum pernah,Pernah'],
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

        $normalizedEmail = !empty($validated['email']) ? mb_strtolower(trim((string) $validated['email'])) : null;
        if ($normalizedEmail && !Auth::check()) {
            $emailExists = \App\Models\User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists();
            if ($emailExists) {
                return back()->withInput()->withErrors(['email' => 'Alamat email ini sudah digunakan oleh akun lain.']);
            }
        }

        // Map student's day & time preference to matching jadwal record (preference only, NOT final placement)
        $hariCompact = str_replace(' ', '', $validated['pilihan_hari']);
        $waktuStart = substr(str_replace('.', ':', $validated['pilihan_waktu']), 0, 5) . ':00';

        $jadwal = Jadwal::where('hari', $hariCompact)
            ->where('jam_mulai', $waktuStart)
            ->first()
            ?? Jadwal::first();

        if (!$jadwal) {
            $jadwal = Jadwal::create([
                'hari' => $hariCompact,
                'jam_mulai' => '15:00:00',
                'jam_selesai' => '16:30:00',
                'deskripsi' => $validated['pilihan_hari'] . ' ' . $validated['pilihan_waktu'],
            ]);
        }

        $hasConsent = $request->boolean('whatsapp_consent');
        $loggedInSiswaUser = (Auth::check() && Auth::user()->hasRole('Siswa')) ? Auth::user() : null;

        $siswaData = [
            'user_id' => $loggedInSiswaUser ? $loggedInSiswaUser->id : null,
            'nama' => $validated['nama_lengkap'],
            'no_whatsapp' => $validated['no_whatsapp'],
            'jenjang_pendidikan' => $validated['jenjang_pendidikan'],
            'riwayat_kursus' => $validated['riwayat_kursus'],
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

            if (empty($loggedInSiswaUser->no_whatsapp)) {
                $loggedInSiswaUser->update(['no_whatsapp' => $validated['no_whatsapp']]);
            }
        } else {
            $siswa = Siswa::create($siswaData);
        }

        $pendaftaranData = [
            'siswa_id' => $siswa->id,
            'jenjang_pendidikan' => $validated['jenjang_pendidikan'],
            'riwayat_kursus' => $validated['riwayat_kursus'],
            'level_id' => null,
            'jadwal_id' => $jadwal->id,
            'tgl_daftar' => now(),
            'status' => 'Menunggu Penempatan Owner',
        ];

        if (Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
            $pendaftaranData['kelas_id'] = null;
            $pendaftaranData['penempatan_oleh_owner'] = false;
            $pendaftaranData['status_pembayaran'] = 'Belum Bayar';
        }

        Pendaftaran::create($pendaftaranData);

        if ($loggedInSiswaUser) {
            return redirect()->route('siswa.dashboard')
                ->with('success', 'Pendaftaran berhasil dicatat! Data Anda kini menunggu evaluasi dan penawaran jadwal dari Owner IEC.');
        }

        session([
            'registered_siswa_id' => $siswa->id,
            'registered_siswa_email' => $normalizedEmail,
        ]);

        return redirect()->route('buat-akun')
            ->with('success', 'Pendaftaran berhasil dicatat! Silakan buat akun siswa untuk memantau status pendaftaran dan penempatan kelas.');
    }
}
