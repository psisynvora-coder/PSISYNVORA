<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountRecoveryToken extends Model
{
    public const TYPE_PASSWORD_RESET = 'password_reset';
    public const TYPE_EMAIL_VERIFICATION = 'email_verification';

    protected $fillable = [
        'user_id',
        'type',
        'email',
        'token_hash',
        'expires_at',
        'used_at',
        'ip_address',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at !== null && $this->expires_at->isFuture();
    }
}
