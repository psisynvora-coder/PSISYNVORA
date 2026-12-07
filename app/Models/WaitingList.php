<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitingList extends Model
{
    public const TYPE_PEMBUKAAN_KELAS = 'pembukaan_kelas';
    public const TYPE_PENEMPATAN = 'penempatan';

    protected $fillable = [
        'pendaftaran_id', 'waiting_list_type', 'kelas_id', 'level_id', 'jadwal_id', 'tgl_masuk', 'lama_menunggu',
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

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }
}
