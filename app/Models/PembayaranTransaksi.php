<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranTransaksi extends Model
{
    public const JENIS_DP = 'DP';
    public const JENIS_LUNAS = 'Lunas';
    public const JENIS_PELUNASAN = 'Pelunasan';

    public const STATUS_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';
    public const STATUS_TERVERIFIKASI = 'Terverifikasi';
    public const STATUS_PERLU_PERBAIKAN = 'Perlu Perbaikan';

    protected $fillable = [
        'pendaftaran_id',
        'jenis_pembayaran',
        'metode_pembayaran',
        'nominal',
        'bukti_pembayaran',
        'status',
        'catatan',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'nominal' => 'integer',
        'verified_by' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
