<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $fillable = ['siswa_id', 'jenis_notifikasi', 'judul', 'pesan', 'tanggal_kirim', 'status_baca'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
