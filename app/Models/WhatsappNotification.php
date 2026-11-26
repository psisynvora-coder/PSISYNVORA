<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappNotification extends Model
{
    public const TYPE_PENEMPATAN = 'penempatan_kelas';
    public const TYPE_KONFIRMASI = 'konfirmasi_keikutsertaan';

    public const ALLOWED_TYPES = [
        self::TYPE_PENEMPATAN,
        self::TYPE_KONFIRMASI,
    ];

    public const STATUS_ANTREAN = 'Antrean';
    public const STATUS_DIPROSES = 'Sedang diproses';
    public const STATUS_TERKIRIM = 'Terkirim';
    public const STATUS_DITERIMA = 'Diterima';
    public const STATUS_DIBACA = 'Dibaca';
    public const STATUS_DILEWATI = 'Dilewati';
    public const STATUS_GAGAL = 'Gagal';

    protected $fillable = [
        'siswa_id',
        'pendaftaran_id',
        'idempotency_key',
        'nomor_tujuan',
        'jenis_notifikasi',
        'template_name',
        'isi_pesan',
        'meta_message_id',
        'status_pengiriman',
        'keterangan_kesalahan',
        'attempt_count',
        'sent_at',
        'delivered_at',
        'read_at',
    ];

    protected $casts = [
        'attempt_count' => 'integer',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return $this->jenis_notifikasi === self::TYPE_PENEMPATAN
            ? 'Penempatan Kelas'
            : 'Konfirmasi Keikutsertaan';
    }
}
