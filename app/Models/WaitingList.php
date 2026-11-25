<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitingList extends Model
{
    protected $fillable = [
        'pendaftaran_id', 'kelas_id', 'tgl_masuk', 'lama_menunggu',
        'kesediaan_kelas_berjalan', 'skor_saw', 'ranking', 'waktu_hitung_saw', 'status'
    ];

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}
