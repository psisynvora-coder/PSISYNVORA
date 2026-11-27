<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';
    protected $fillable = [
        'level_id', 'jadwal_id', 'nama_guru', 'kuota', 'jumlah_siswa',
        'periode_mulai', 'periode_selesai', 'status_periode', 'status_ujian', 'status', 'owner_approved_reopen',
    ];

    protected $casts = [
        'owner_approved_reopen' => 'boolean',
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
