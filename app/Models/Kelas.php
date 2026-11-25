<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';
    protected $fillable = [
        'level_id', 'jadwal_id', 'kuota', 'jumlah_siswa',
        'periode_mulai', 'periode_selesai', 'status_periode', 'status_ujian', 'status'
    ];

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }
}
