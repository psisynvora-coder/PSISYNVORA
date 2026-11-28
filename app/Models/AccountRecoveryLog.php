<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountRecoveryLog extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'action',
        'status',
        'ip_address',
        'user_agent',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
