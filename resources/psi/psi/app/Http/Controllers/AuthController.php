<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Tampilkan Halaman Login
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    /**
     * Proses Login Multi-Role
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'role' => ['required', 'in:owner,admin,siswa'],
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'role.required' => 'Pilih peran pengguna terlebih dahulu.',
            'role.in' => 'Peran pengguna tidak valid.',
            'username.required' => 'Nama pengguna (username) wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        // Cari user berdasarkan username atau email
        $user = User::where(function ($query) use ($credentials) {
            $query->where('username', $credentials['username'])
                  ->orWhere('email', $credentials['username']);
        })->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'Nama pengguna atau kata sandi yang Anda masukkan salah.',
            ]);
        }

        // Validasi kesesuaian peran
        if ($user->role !== $credentials['role']) {
            throw ValidationException::withMessages([
                'role' => 'Peran pengguna yang dipilih tidak sesuai dengan akun Anda.',
            ]);
        }

        // Cek status aktif
        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi admin IEC.',
            ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user->role);
    }

    /**
     * Logout Pengguna
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Helper Redirect sesuai Role
     */
    protected function redirectBasedOnRole(string $role)
    {
        switch ($role) {
            case 'owner':
                return redirect()->intended(route('owner.dashboard'));
            case 'admin':
                return redirect()->intended(route('admin.dashboard'));
            case 'siswa':
                return redirect()->intended(route('siswa.dashboard'));
            default:
                return redirect()->route('home');
        }
    }
}

