<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanPembukaanKelas extends Model
{
    protected $table = 'aturan_pembukaan_kelas';
    protected $fillable = ['kode_aturan', 'nama_aturan', 'deskripsi', 'nilai_kondisi'];
}
