<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Level extends Model
{
    protected $fillable = ['jenis_kelas', 'nama_level', 'deskripsi'];

    public function kelas()
    {
        return $this->hasMany(Kelas::class);
    }
}
