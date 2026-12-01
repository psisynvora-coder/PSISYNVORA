<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotifikasiAdmin extends Model
{
    protected $table = 'notifikasi_admins';

    protected $fillable = [
        'user_id',
        'kelas_id',
        'idempotency_key',
        'jenis_notifikasi',
        'judul',
        'pesan',
        'jumlah_peminat',
        'daftar_siswa_json',
        'status_baca',
        'tanggal_kirim',
        'wa_nomor_tujuan',
        'wa_status_pengiriman',
        'wa_keterangan_kesalahan',
        'wa_sent_at',
    ];

    protected $casts = [
        'jumlah_peminat' => 'integer',
        'status_baca' => 'boolean',
        'tanggal_kirim' => 'datetime',
        'wa_sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function getDaftarSiswaAttribute(): array
    {
        $decoded = json_decode((string) $this->daftar_siswa_json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
