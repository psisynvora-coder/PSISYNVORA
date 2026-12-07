<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
        public int $expiresMinutes
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Tautan Reset Password — International English Course (IEC)')
            ->view('emails.password-reset');
    }
}
