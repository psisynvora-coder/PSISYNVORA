<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranStatusHistory extends Model
{
    protected $table = 'pembayaran_status_histories';

    protected $fillable = [
        'pendaftaran_id',
        'pembayaran_transaksi_id',
        'status_sebelumnya',
        'status_baru',
        'catatan',
        'changed_by',
        'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
        'changed_by' => 'integer',
    ];

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function transaksi()
    {
        return $this->belongsTo(PembayaranTransaksi::class, 'pembayaran_transaksi_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
