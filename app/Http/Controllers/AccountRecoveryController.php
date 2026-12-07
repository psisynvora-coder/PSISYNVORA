<?php

namespace App\Http\Controllers;

use App\Services\AccountRecoveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountRecoveryController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = in_array($request->query('tab'), ['username', 'password'], true)
            ? $request->query('tab')
            : 'password';

        return view('public.account-recovery', compact('activeTab'));
    }

    public function sendUsername(Request $request, AccountRecoveryService $service)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $result = $service->requestUsernameRecovery($validated['email'], $request);

        if (!$result['ok']) {
            return redirect()->route('account.recovery', ['tab' => 'username'])
                ->withInput()
                ->withErrors(['email' => $result['message']]);
        }

        return redirect()->route('account.recovery', ['tab' => 'username'])
            ->with('success', $result['message']);
    }

    public function sendPasswordReset(Request $request, AccountRecoveryService $service)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $result = $service->requestPasswordReset($validated['email'], $request);

        if (!$result['ok']) {
            return redirect()->route('account.recovery', ['tab' => 'password'])
                ->withInput()
                ->withErrors(['email' => $result['message']]);
        }

        return redirect()->route('account.recovery', ['tab' => 'password'])
            ->with('success', $result['message']);
    }

    public function showResetForm(string $token, AccountRecoveryService $service)
    {
        $validToken = $service->findValidPasswordResetToken($token);

        if (!$validToken) {
            return redirect()->route('account.recovery', ['tab' => 'password'])
                ->withErrors(['token' => 'Tautan reset kata sandi tidak valid, sudah digunakan, atau telah kedaluwarsa. Silakan ajukan permintaan baru.']);
        }

        return view('public.reset-password', [
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request, string $token, AccountRecoveryService $service)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sesuai.',
        ]);

        $result = $service->resetPasswordWithToken($token, $validated['password'], $request);

        if (!$result['ok']) {
            return redirect()->route('account.recovery', ['tab' => 'password'])
                ->withErrors(['token' => $result['message']]);
        }

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('iec.login')
            ->with('success', $result['message']);
    }

    public function verifyEmail(Request $request, string $token, AccountRecoveryService $service)
    {
        $result = $service->verifyEmailByToken($token, $request);

        if (!$result['ok']) {
            $redirectRoute = Auth::check() ? route('account.settings') : route('iec.login');
            return redirect($redirectRoute)->withErrors(['email' => $result['message']]);
        }

        if (Auth::check()) {
            return redirect()->route('account.settings')->with('success', $result['message']);
        }

        return redirect()->route('iec.login')->with('success', $result['message']);
    }
}
