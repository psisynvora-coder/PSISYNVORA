<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $fillable = ['hari', 'jam_mulai', 'jam_selesai', 'deskripsi'];

    public function kelas()
    {
        return $this->hasMany(Kelas::class);
    }
}
