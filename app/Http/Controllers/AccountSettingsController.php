<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use App\Models\WhatsappNotification;
use App\Services\AccountRecoveryService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class AccountSettingsController extends Controller
{
    public function show(AccountRecoveryService $service)
    {
        $user = Auth::user();
        $roleLabel = $service->resolveRoleLabel($user);
        $siswa = $user->hasRole('Siswa') ? Siswa::where('user_id', $user->id)->first() : null;
        $currentWhatsapp = ($siswa && !empty($siswa->no_whatsapp)) ? $siswa->no_whatsapp : $user->no_whatsapp;

        return view('account.settings', compact('user', 'roleLabel', 'siswa', 'currentWhatsapp'));
    }

    public function updateWhatsapp(Request $request, WhatsAppService $waService)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'no_whatsapp' => ['required', 'string', 'max:25'],
        ], [
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $normalized62 = $waService->normalizeIndonesianPhone($validated['no_whatsapp']);
        if (!$normalized62) {
            return back()
                ->withInput()
                ->withErrors(['no_whatsapp' => 'Format nomor WhatsApp tidak valid. Gunakan nomor Indonesia aktif (contoh: 081234567890 atau 6281234567890).']);
        }

        // Format standar tampilan lokal 08xxxx, sedangkan WhatsAppService menormalisasi ke 628xxxx saat kirim
        $localFormat = '0' . substr($normalized62, 2);

        DB::transaction(function () use ($user, $localFormat, $normalized62) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            if (Schema::hasColumn('users', 'no_whatsapp')) {
                $lockedUser->no_whatsapp = $localFormat;
                $lockedUser->save();
            }

            if ($lockedUser->hasRole('Siswa')) {
                $siswa = Siswa::where('user_id', $lockedUser->id)->lockForUpdate()->first();
                if ($siswa) {
                    $siswa->no_whatsapp = $localFormat;
                    $siswa->save();

                    // Perbarui nomor tujuan pada antrean/gagal milik siswa ini saja agar pengiriman ulang memakai nomor terbaru
                    if (Schema::hasTable('whatsapp_notifications')) {
                        WhatsappNotification::where('siswa_id', $siswa->id)
                            ->whereIn('status_pengiriman', [
                                WhatsappNotification::STATUS_ANTREAN,
                                WhatsappNotification::STATUS_GAGAL,
                            ])
                            ->update(['nomor_tujuan' => $normalized62]);
                    }
                }
            }
        });

        return back()->with('success', 'Nomor WhatsApp berhasil diperbarui menjadi ' . $localFormat . '. Seluruh notifikasi berikutnya akan menggunakan nomor terbaru ini.');
    }

    public function updateEmail(Request $request, AccountRecoveryService $service)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $normalized = $service->normalizeEmail($validated['email']);

        // Reject duplicate email used by another account
        $emailTaken = User::where('id', '!=', $user->id)
            ->where(function ($q) use ($normalized) {
                $q->whereRaw('LOWER(email) = ?', [$normalized]);
                if (Schema::hasColumn('users', 'pending_email')) {
                    $q->orWhereRaw('LOWER(pending_email) = ?', [$normalized]);
                }
            })
            ->exists();

        if ($emailTaken) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Alamat email ini sudah digunakan oleh akun lain.']);
        }

        if ($user->hasVerifiedRecoveryEmail() && $service->normalizeEmail($user->email) === $normalized) {
            return back()->with('success', 'Alamat email Anda sudah terdaftar dan terverifikasi.');
        }

        // If user already has a verified email, store the new one in pending_email so access & recovery stay intact until verified
        if ($user->hasVerifiedRecoveryEmail()) {
            if (Schema::hasColumn('users', 'pending_email')) {
                $user->pending_email = $normalized;
                $user->save();
            }
        } else {
            // Legacy account completing email or unverified email being updated
            $user->email = $normalized;
            $user->email_verified_at = null;
            if (Schema::hasColumn('users', 'pending_email')) {
                $user->pending_email = null;
            }
            $user->save();
        }

        $sent = $service->sendEmailVerification($user, $normalized, $request);

        if (!$sent) {
            return back()->withErrors([
                'email' => 'Email tersimpan menunggu verifikasi, tetapi pengiriman email verifikasi gagal. Periksa konfigurasi SMTP atau coba kirim ulang nanti.',
            ]);
        }

        return back()->with(
            'success',
            'Tautan verifikasi telah dikirim ke ' . $normalized . '. Silakan buka email Anda untuk menyelesaikan verifikasi.'
        );
    }

    public function resendVerification(Request $request, AccountRecoveryService $service)
    {
        $user = Auth::user();
        $targetEmail = !empty($user->pending_email)
            ? $user->pending_email
            : (!$user->hasVerifiedRecoveryEmail() ? $user->email : null);

        if (empty($targetEmail)) {
            return back()->with('success', 'Alamat email Anda sudah terverifikasi.');
        }

        $sent = $service->sendEmailVerification($user, $targetEmail, $request);

        if (!$sent) {
            return back()->withErrors([
                'email' => 'Gagal mengirim ulang email verifikasi. Silakan coba beberapa saat lagi.',
            ]);
        }

        return back()->with('success', 'Email verifikasi telah dikirim ulang ke ' . $targetEmail . '.');
    }

    /**
     * Owner-only: list and manage Admin accounts (with mandatory unique email).
     */
    public function ownerAdminAccounts()
    {
        $admins = User::role('Admin')
            ->orderBy('id')
            ->get();

        $legacyAccountsWithoutEmail = User::where(function ($q) {
            $q->whereNull('email')->orWhere('email', '');
        })->orderBy('id')->get();

        return view('owner.admins', compact('admins', 'legacyAccountsWithoutEmail'));
    }

    /**
     * Owner-only: create a new Admin account with mandatory unique email & send verification link.
     */
    public function storeAdmin(Request $request, AccountRecoveryService $service)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'no_whatsapp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap Admin wajib diisi.',
            'username.required' => 'Username Admin wajib diisi.',
            'username.unique' => 'Username tersebut sudah digunakan.',
            'email.required' => 'Alamat email Admin wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
        ]);

        $normalizedEmail = $service->normalizeEmail($validated['email']);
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

        $roleAdmin = Role::firstOrCreate(['name' => 'Admin']);

        $admin = User::create([
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => $normalizedEmail,
            'no_whatsapp' => !empty($validated['no_whatsapp']) ? trim($validated['no_whatsapp']) : null,
            'status' => 'aktif',
            'email_verified_at' => null,
            'password' => Hash::make($validated['password']),
        ]);
        $admin->assignRole($roleAdmin);

        $service->recordLog(Auth::id(), $normalizedEmail, 'admin_created', 'success', $request, 'Owner membuat akun Admin: ' . $admin->username);
        $sent = $service->sendEmailVerification($admin, $normalizedEmail, $request);

        $msg = $sent
            ? 'Akun Admin ' . $admin->username . ' berhasil dibuat. Tautan verifikasi email telah dikirim ke ' . $normalizedEmail . '.'
            : 'Akun Admin ' . $admin->username . ' berhasil dibuat, tetapi pengiriman email verifikasi gagal. Admin dapat mengirim ulang dari Pengaturan Akun.';

        return redirect()->route('owner.admins.index')->with('success', $msg);
    }

    /**
     * Owner-only: update an Admin's email (requires email verification before activating).
     */
    public function updateAdminEmail(Request $request, User $admin, AccountRecoveryService $service)
    {
        if (!$admin->hasRole('Admin')) {
            abort(403, 'Hanya akun dengan peran Admin yang dapat diperbarui melalui menu ini.');
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Alamat email baru wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $normalizedEmail = $service->normalizeEmail($validated['email']);
        $emailTaken = User::where('id', '!=', $admin->id)
            ->where(function ($q) use ($normalizedEmail) {
                $q->whereRaw('LOWER(email) = ?', [$normalizedEmail]);
                if (Schema::hasColumn('users', 'pending_email')) {
                    $q->orWhereRaw('LOWER(pending_email) = ?', [$normalizedEmail]);
                }
            })
            ->exists();

        if ($emailTaken) {
            return back()->withErrors(['email' => 'Alamat email ini sudah digunakan oleh akun lain.']);
        }

        if ($admin->hasVerifiedRecoveryEmail()) {
            if (Schema::hasColumn('users', 'pending_email')) {
                $admin->pending_email = $normalizedEmail;
                $admin->save();
            }
        } else {
            $admin->email = $normalizedEmail;
            $admin->email_verified_at = null;
            if (Schema::hasColumn('users', 'pending_email')) {
                $admin->pending_email = null;
            }
            $admin->save();
        }

        $service->recordLog(Auth::id(), $normalizedEmail, 'admin_email_updated', 'success', $request, 'Owner mengajukan pembaruan email Admin: ' . $admin->username);
        $sent = $service->sendEmailVerification($admin, $normalizedEmail, $request);

        $msg = $sent
            ? 'Pembaruan email Admin ' . $admin->username . ' dicatat. Tautan verifikasi telah dikirim ke ' . $normalizedEmail . '.'
            : 'Pembaruan email Admin ' . $admin->username . ' dicatat, tetapi pengiriman email verifikasi gagal.';

        return redirect()->route('owner.admins.index')->with('success', $msg);
    }

    /**
     * Owner-only: activate or deactivate an Admin account without deleting audit history.
     */
    public function toggleAdminStatus(Request $request, User $admin, AccountRecoveryService $service)
    {
        if (!$admin->hasRole('Admin') || (int) $admin->id === (int) Auth::id()) {
            abort(403, 'Hanya akun dengan peran Admin yang dapat diubah statusnya melalui menu ini.');
        }

        $isCurrentlyActive = $admin->status === 'aktif';
        $admin->status = $isCurrentlyActive ? 'nonaktif' : 'aktif';
        $admin->save();

        $service->recordLog(
            Auth::id(),
            $admin->email,
            'admin_status_toggled',
            'success',
            $request,
            'Owner mengubah status Admin ' . $admin->username . ' menjadi ' . $admin->status
        );

        $msg = $admin->status === 'aktif'
            ? "Akun Admin {$admin->name} ({$admin->username}) berhasil diaktifkan kembali dan dapat login."
            : "Akun Admin {$admin->name} ({$admin->username}) berhasil dinonaktifkan. Akun tersebut tidak dapat login sampai diaktifkan kembali oleh Owner.";

        return redirect()->route('owner.admins.index')->with('success', $msg);
    }

    /**
     * Owner-only: permanently delete an Admin account so former staff can no longer log in.
     * Verified payment history & audit logs are preserved via nullable foreign keys.
     */
    public function destroyAdmin(Request $request, User $admin, AccountRecoveryService $service)
    {
        if (!$admin->hasRole('Admin') || $admin->hasRole('Owner') || (int) $admin->id === (int) Auth::id()) {
            abort(403, 'Hanya akun dengan peran Admin yang dapat dihapus melalui menu ini.');
        }

        $deletedName = $admin->name;
        $deletedUsername = $admin->username;
        $deletedEmail = $admin->email;
        $adminId = $admin->id;

        DB::transaction(function () use ($admin, $adminId) {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $adminId)->delete();
            }

            $admin->syncRoles([]);
            $admin->delete();
        });

        $service->recordLog(
            Auth::id(),
            $deletedEmail,
            'admin_deleted',
            'success',
            $request,
            "Owner menghapus akun Admin permanen: {$deletedName} ({$deletedUsername})"
        );

        return redirect()->route('owner.admins.index')->with(
            'success',
            "Akun Admin {$deletedName} ({$deletedUsername}) berhasil dihapus permanen dan tidak dapat lagi masuk ke sistem. Riwayat verifikasi pembayaran tetap tersimpan aman."
        );
    }
}
