<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $fillable = [
        'user_id',
        'nama',
        'no_whatsapp',
        'whatsapp_consent',
        'whatsapp_consent_at',
        'whatsapp_consent_revoked_at',
        'jenjang_pendidikan',
        'riwayat_kursus',
        'tgl_daftar',
        'status',
    ];

    protected $casts = [
        'whatsapp_consent' => 'boolean',
        'whatsapp_consent_at' => 'datetime',
        'whatsapp_consent_revoked_at' => 'datetime',
    ];

    public function hasActiveWhatsappConsent(): bool
    {
        return (bool) $this->whatsapp_consent && $this->whatsapp_consent_revoked_at === null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pendaftarans()
    {
        return $this->hasMany(Pendaftaran::class);
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function whatsappNotifications()
    {
        return $this->hasMany(WhatsappNotification::class);
    }

    public function chatPesans()
    {
        return $this->hasMany(ChatPesan::class);
    }
}
