<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatPesan extends Model
{
    public const ROLE_OWNER = 'Owner';
    public const ROLE_SISWA = 'Siswa';

    public const WA_TIDAK_DIKIRIM = 'Tidak Dikirim';
    public const WA_TERKIRIM = 'Terkirim';
    public const WA_GAGAL = 'Gagal';
    public const WA_DILEWATI = 'Dilewati';

    public const TOPIK_OPTIONS = [
        'Pendaftaran',
        'Ketersediaan Jadwal',
        'Jadwal Alternatif',
        'Konfirmasi Keikutsertaan',
    ];

    protected $fillable = [
        'siswa_id',
        'pendaftaran_id',
        'pengirim_user_id',
        'pengirim_role',
        'topik',
        'pesan',
        'kirim_whatsapp',
        'wa_nomor_tujuan',
        'wa_status',
        'wa_message_id',
        'wa_error',
        'wa_sent_at',
        'dibaca_at',
    ];

    protected $casts = [
        'kirim_whatsapp' => 'boolean',
        'wa_sent_at' => 'datetime',
        'dibaca_at' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_user_id');
    }
}
