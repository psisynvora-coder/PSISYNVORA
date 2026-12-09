<?php

namespace App\Services;

use App\Mail\EmailVerificationMail;
use App\Mail\PasswordResetMail;
use App\Mail\UsernameRecoveryMail;
use App\Models\AccountRecoveryLog;
use App\Models\AccountRecoveryToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class AccountRecoveryService
{
    public const PASSWORD_RESET_TTL_MINUTES = 30;
    public const EMAIL_VERIFY_TTL_MINUTES = 60;

    public function normalizeEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    public function resolveRoleLabel(User $user): string
    {
        if ($user->hasRole('Owner')) {
            return 'Owner';
        }
        if ($user->hasRole('Admin')) {
            return 'Admin';
        }

        return 'Siswa';
    }

    public function sendEmailVerification(User $user, string $targetEmail, ?Request $request = null, int $expiresMinutes = self::EMAIL_VERIFY_TTL_MINUTES): bool
    {
        $normalized = $this->normalizeEmail($targetEmail);

        // Invalidate previous unused email verification tokens for this user
        AccountRecoveryToken::where('user_id', $user->id)
            ->where('type', AccountRecoveryToken::TYPE_EMAIL_VERIFICATION)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $rawToken = Str::random(64);
        AccountRecoveryToken::create([
            'user_id' => $user->id,
            'type' => AccountRecoveryToken::TYPE_EMAIL_VERIFICATION,
            'email' => $normalized,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => now()->addMinutes($expiresMinutes),
            'ip_address' => $request?->ip(),
        ]);

        $verifyUrl = $this->buildEmailActionUrl('account.email.verify', ['token' => $rawToken]);

        try {
            Mail::to($normalized)->send(new EmailVerificationMail(
                $user,
                $normalized,
                $verifyUrl,
                $expiresMinutes
            ));

            $this->recordLog($user->id, $normalized, 'email_verify_sent', 'success', $request, 'Tautan verifikasi email dikirim.');

            return true;
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email verifikasi IEC', [
                'user_id' => $user->id,
                'email' => $normalized,
                'error' => $e->getMessage(),
            ]);

            $this->recordLog($user->id, $normalized, 'email_verify_sent', 'failed', $request, 'Pengiriman email verifikasi gagal.');

            return false;
        }
    }

    public function verifyEmailByToken(string $rawToken, ?Request $request = null): array
    {
        $hash = hash('sha256', $rawToken);
        $token = AccountRecoveryToken::with('user')
            ->where('type', AccountRecoveryToken::TYPE_EMAIL_VERIFICATION)
            ->where('token_hash', $hash)
            ->first();

        if (!$token || !$token->user) {
            $this->recordLog(null, null, 'email_verified', 'failed', $request, 'Token verifikasi tidak ditemukan.');
            return ['ok' => false, 'message' => 'Tautan verifikasi email tidak valid.'];
        }

        if ($token->used_at !== null) {
            $this->recordLog($token->user_id, $token->email, 'email_verified', 'blocked', $request, 'Token verifikasi sudah digunakan.');
            return ['ok' => false, 'message' => 'Tautan verifikasi email ini sudah pernah digunakan.'];
        }

        if ($token->expires_at->isPast()) {
            $this->recordLog($token->user_id, $token->email, 'email_verified', 'blocked', $request, 'Token verifikasi kedaluwarsa.');
            return ['ok' => false, 'message' => 'Tautan verifikasi email telah kedaluwarsa. Silakan kirim ulang email verifikasi dari Pengaturan Akun.'];
        }

        $conflict = User::whereRaw('LOWER(email) = ?', [$token->email])
            ->where('id', '!=', $token->user_id)
            ->exists();

        if ($conflict) {
            $this->recordLog($token->user_id, $token->email, 'email_verified', 'blocked', $request, 'Konflik email duplikat saat verifikasi.');
            return ['ok' => false, 'message' => 'Alamat email ini sudah digunakan oleh akun lain.'];
        }

        DB::transaction(function () use ($token) {
            $token->used_at = now();
            $token->save();

            $user = $token->user;
            $user->email = $token->email;
            $user->email_verified_at = now();
            if (Schema::hasColumn('users', 'pending_email')) {
                $user->pending_email = null;
            }
            $user->save();
        });

        $this->recordLog($token->user_id, $token->email, 'email_verified', 'success', $request, 'Email berhasil diverifikasi.');

        return [
            'ok' => true,
            'message' => 'Alamat email ' . $token->email . ' berhasil diverifikasi dan kini aktif untuk pemulihan akun IEC.',
            'user' => $token->user->fresh(),
        ];
    }

    public function requestUsernameRecovery(string $email, Request $request): array
    {
        $normalized = $this->normalizeEmail($email);
        $genericMessage = 'Jika alamat email tersebut terdaftar dan telah terverifikasi pada sistem IEC, informasi username akun Anda telah dikirimkan ke kotak masuk email Anda.';

        $user = User::whereRaw('LOWER(email) = ?', [$normalized])
            ->where('status', 'aktif')
            ->whereNotNull('email_verified_at')
            ->first();

        if (!$user) {
            $this->recordLog(null, $normalized, 'forgot_username', 'ignored', $request, 'Email tidak ditemukan atau belum terverifikasi.');
            return ['ok' => true, 'mail_failed' => false, 'message' => $genericMessage];
        }

        try {
            Mail::to($user->email)->send(new UsernameRecoveryMail(
                $user,
                $this->resolveRoleLabel($user),
                route('iec.login')
            ));

            $this->recordLog($user->id, $user->email, 'forgot_username', 'success', $request, 'Username dikirim ke email terverifikasi.');

            return ['ok' => true, 'mail_failed' => false, 'message' => $genericMessage];
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email pemulihan username IEC', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            $this->recordLog($user->id, $user->email, 'forgot_username', 'failed', $request, 'Pengiriman email gagal.');

            return [
                'ok' => false,
                'mail_failed' => true,
                'message' => 'Layanan pengiriman email sedang mengalami gangguan. Silakan coba beberapa saat lagi atau hubungi pengelola IEC.',
            ];
        }
    }

    public function requestPasswordReset(string $email, Request $request, int $expiresMinutes = self::PASSWORD_RESET_TTL_MINUTES): array
    {
        $normalized = $this->normalizeEmail($email);

        $user = User::whereRaw('LOWER(email) = ?', [$normalized])
            ->where('status', 'aktif')
            ->first();

        if (!$user) {
            $this->recordLog(null, $normalized, 'forgot_password', 'ignored', $request, 'Email tidak ditemukan atau akun tidak aktif.');
            return [
                'ok' => false,
                'mail_failed' => false,
                'not_found' => true,
                'message' => 'Alamat email tidak ditemukan atau akun tidak aktif pada sistem IEC. Periksa kembali alamat email Anda.',
            ];
        }

        // Nonaktifkan token lama yang sudah melewati jendela 10 menit (tetap biarkan token baru
        // yang belum dipakai agar jika pengguna menekan Kirim dua kali berturut-turut, tautan
        // yang diklik di email tidak langsung gagal; seluruh token tetap otomatis hangus begitu
        // kata sandi berhasil diperbarui).
        AccountRecoveryToken::where('user_id', $user->id)
            ->where('type', AccountRecoveryToken::TYPE_PASSWORD_RESET)
            ->whereNull('used_at')
            ->where('created_at', '<', now()->subMinutes(10))
            ->update(['used_at' => now()]);

        $rawToken = Str::random(64);
        AccountRecoveryToken::create([
            'user_id' => $user->id,
            'type' => AccountRecoveryToken::TYPE_PASSWORD_RESET,
            'email' => $normalized,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => now()->addMinutes($expiresMinutes),
            'ip_address' => $request->ip(),
        ]);

        $resetUrl = $this->buildEmailActionUrl('account.recovery.reset.form', ['token' => $rawToken]);

        try {
            Mail::to($user->email)->send(new PasswordResetMail(
                $user,
                $resetUrl,
                $expiresMinutes
            ));

            $this->recordLog($user->id, $user->email, 'forgot_password', 'success', $request, 'Tautan reset password dikirim ke email terdaftar.');

            return [
                'ok' => true,
                'mail_failed' => false,
                'message' => 'Tautan reset kata sandi telah dikirim ke email ' . $user->email . '. Tautan berlaku selama ' . $expiresMinutes . ' menit.',
            ];
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email reset password IEC', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            $this->recordLog($user->id, $user->email, 'forgot_password', 'failed', $request, 'Pengiriman email reset gagal: ' . $e->getMessage());

            return [
                'ok' => false,
                'mail_failed' => true,
                'message' => 'Pengiriman email pemulihan kata sandi gagal. Silakan periksa konfigurasi email atau coba beberapa saat lagi.',
            ];
        }
    }

    public function findValidPasswordResetToken(string $rawToken): ?AccountRecoveryToken
    {
        $hash = hash('sha256', $rawToken);
        $token = AccountRecoveryToken::with('user')
            ->where('type', AccountRecoveryToken::TYPE_PASSWORD_RESET)
            ->where('token_hash', $hash)
            ->first();

        if (!$token || !$token->isValid() || !$token->user) {
            return null;
        }

        if ($token->user->status !== 'aktif' || empty($token->user->email)) {
            return null;
        }

        if ($this->normalizeEmail($token->user->email) !== $this->normalizeEmail($token->email)) {
            return null;
        }

        return $token;
    }

    public function resetPasswordWithToken(string $rawToken, string $newPassword, Request $request): array
    {
        $token = $this->findValidPasswordResetToken($rawToken);

        if (!$token) {
            $this->recordLog(null, null, 'password_reset', 'blocked', $request, 'Token reset password tidak valid, sudah dipakai, atau kedaluwarsa.');
            return [
                'ok' => false,
                'message' => 'Tautan reset kata sandi tidak valid, sudah digunakan, atau telah kedaluwarsa. Silakan ajukan permintaan reset baru.',
            ];
        }

        $user = $token->user;

        DB::transaction(function () use ($token, $user, $newPassword) {
            $user->password = Hash::make($newPassword);
            $user->remember_token = Str::random(60);
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $user->password_changed_at = now();
            }
            $user->save();

            $token->used_at = now();
            $token->save();

            // Invalidate any other unused reset tokens for this user
            AccountRecoveryToken::where('user_id', $user->id)
                ->where('type', AccountRecoveryToken::TYPE_PASSWORD_RESET)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            // Invalidate database sessions if session driver uses database table
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        $this->recordLog($user->id, $user->email, 'password_reset', 'success', $request, 'Kata sandi berhasil diperbarui melalui token reset.');

        return [
            'ok' => true,
            'message' => 'Kata sandi Anda berhasil diperbarui. Silakan masuk kembali menggunakan kata sandi baru.',
        ];
    }

    private function buildEmailActionUrl(string $routeName, array $params = []): string
    {
        $relativePath = route($routeName, $params, false);

        // 1. Jika permintaan saat ini datang melalui domain publik HTTPS (tunnel / hosting),
        //    langsung gunakan origin HTTPS tersebut agar tautan selalu bisa diklik dari semua HP.
        $req = request();
        if ($req) {
            $reqHost = mb_strtolower((string) $req->getHost());
            $isPublicHost = $reqHost !== ''
                && !in_array($reqHost, ['localhost', '127.0.0.1', '::1'], true)
                && !filter_var($reqHost, FILTER_VALIDATE_IP);

            if ($isPublicHost) {
                $scheme = ($req->isSecure() || strtolower((string) $req->header('X-Forwarded-Proto', '')) === 'https')
                    ? 'https'
                    : $req->getScheme();
                return $scheme . '://' . $req->getHttpHost() . '/' . ltrim($relativePath, '/');
            }
        }

        // 2. Jika APP_URL di .env sudah diisi domain publik atau alamat non-localhost, gunakan APP_URL.
        $configuredAppUrl = trim((string) config('app.url', ''));
        if ($configuredAppUrl !== '') {
            $host = mb_strtolower((string) parse_url($configuredAppUrl, PHP_URL_HOST));
            if ($host !== '' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return rtrim($configuredAppUrl, '/') . '/' . ltrim($relativePath, '/');
            }
        }

        return route($routeName, $params);
    }

    public function recordLog(?int $userId, ?string $email, string $action, string $status, ?Request $request = null, ?string $notes = null): void
    {
        if (!Schema::hasTable('account_recovery_logs')) {
            return;
        }

        AccountRecoveryLog::create([
            'user_id' => $userId,
            'email' => $email,
            'action' => $action,
            'status' => $status,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'notes' => $notes,
        ]);
    }
}
