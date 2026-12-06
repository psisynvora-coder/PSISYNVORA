<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOwnerQrisAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('Owner')) {
            return $next($request);
        }

        if ($user->hasRole('Admin')) {
            if ($request->isMethod('GET') && !$request->expectsJson()) {
                return redirect()->route('admin.dashboard')
                    ->withErrors(['akses' => 'Akses ke Pengaturan QRIS tidak tersedia untuk akun Admin.']);
            }

            abort(403, 'Pengelolaan Pengaturan QRIS merupakan kewenangan eksklusif Owner IEC.');
        }

        abort(403, 'Anda tidak memiliki akses ke halaman Pengaturan QRIS.');
    }
}
