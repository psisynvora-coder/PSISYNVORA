<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenawaranJadwal extends Model
{
    public const MAX_OFFERS = 3;

    public const STATUS_MENUNGGU_RESPONS = 'Menunggu Respons Siswa';
    public const STATUS_DITERIMA = 'Diterima Siswa';
    public const STATUS_TIDAK_SESUAI = 'Tidak Sesuai Jadwal';
    public const STATUS_DIBATALKAN = 'Dibatalkan Owner';
    public const STATUS_DITUTUP = 'Ditutup - Batas Penawaran Tercapai';

    public const PENGAJUAN_MENUNGGU_OWNER = 'Menunggu Tindak Lanjut Owner';
    public const PENGAJUAN_SELESAI = 'Sudah Ditindaklanjuti';
    public const PENGAJUAN_DITUTUP = 'Ditutup - Batas Penawaran Tercapai';

    protected $fillable = [
        'pendaftaran_id',
        'kelas_id',
        'owner_id',
        'urutan_penawaran',
        'status_penawaran',
        'status_pengajuan',
        'alasan_penolakan',
        'alternatif_hari',
        'alternatif_waktu',
        'offered_at',
        'responded_at',
        'closed_at',
    ];

    protected $casts = [
        'urutan_penawaran' => 'integer',
        'offered_at' => 'datetime',
        'responded_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
