<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UsernameRecoveryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $roleLabel,
        public string $loginUrl
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Pemulihan Username Akun — International English Course (IEC)')
            ->view('emails.username-recovery');
    }
}
