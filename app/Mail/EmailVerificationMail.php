<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmailVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $targetEmail,
        public string $verifyUrl,
        public int $expiresMinutes
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Verifikasi Alamat Email Akun — International English Course (IEC)')
            ->view('emails.email-verification');
    }
}
