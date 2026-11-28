<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use App\Services\AccountRecoveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class IecAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('public.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Nama pengguna wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $credentials = [
            'username' => $request->input('username'),
            'password' => $request->input('password'),
        ];

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('username', 'role'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        $user = Auth::user();

        if ($user->status !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('username', 'role'))
                ->withErrors(['username' => 'Akun Anda sedang tidak aktif. Hubungi Owner IEC.']);
        }

        // Jika dropdown peran dipilih, pastikan sesuai dengan role akun (RBAC)
        $selectedRole = $request->input('role');
        if ($selectedRole) {
            $roleMap = [
                'siswa' => 'Siswa',
                'admin' => 'Admin',
                'owner' => 'Owner',
            ];
            $expectedRole = $roleMap[strtolower($selectedRole)] ?? null;
            if ($expectedRole && !$user->hasRole($expectedRole)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withInput($request->only('username', 'role'))
                    ->withErrors(['role' => 'Peran yang dipilih tidak sesuai dengan hak akses akun Anda.']);
            }
        }

        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('iec.login')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }

    public function registerSiswa(Request $request, AccountRecoveryService $recoveryService)
    {
        $request->validate([
            'username' => ['required', 'string', 'min:4', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);

        $normalizedEmail = $recoveryService->normalizeEmail($request->input('email'));
        $emailTaken = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->when(Schema::hasColumn('users', 'pending_email'), function ($q) use ($normalizedEmail) {
                $q->orWhereRaw('LOWER(pending_email) = ?', [$normalizedEmail]);
            })
            ->exists();

        if ($emailTaken) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Alamat email ini sudah digunakan oleh akun lain.']);
        }

        $siswaId = session('registered_siswa_id');
        $siswa = $siswaId ? Siswa::find($siswaId) : null;

        $user = User::create([
            'name' => $siswa ? $siswa->nama : $request->input('username'),
            'username' => $request->input('username'),
            'email' => $normalizedEmail,
            'email_verified_at' => null,
            'no_whatsapp' => $siswa ? $siswa->no_whatsapp : null,
            'status' => 'aktif',
            'password' => Hash::make($request->input('password')),
        ]);

        $user->assignRole('Siswa');

        if ($siswa) {
            $siswa->update(['user_id' => $user->id]);
            session()->forget('registered_siswa_id');
        }

        $sent = $recoveryService->sendEmailVerification($user, $normalizedEmail, $request);

        Auth::login($user);
        $request->session()->regenerate();

        $flashMsg = $sent
            ? 'Akun siswa berhasil dibuat! Tautan verifikasi email telah dikirim ke ' . $normalizedEmail . ' agar dapat digunakan untuk pemulihan akun.'
            : 'Akun siswa berhasil dibuat! Silakan verifikasi email Anda melalui menu Pengaturan Akun.';

        return redirect()->route('siswa.dashboard')->with('success', $flashMsg);
    }

    private function redirectByRole(User $user)
    {
        if ($user->hasRole('Owner')) {
            return redirect()->route('owner.dashboard');
        }
        if ($user->hasRole('Admin')) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('siswa.dashboard');
    }
}
