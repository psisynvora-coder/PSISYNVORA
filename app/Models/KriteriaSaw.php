<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KriteriaSaw extends Model
{
    protected $fillable = ['kode', 'nama_kriteria', 'jenis', 'bobot'];
}
