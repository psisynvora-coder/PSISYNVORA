<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TesPenempatan extends Model
{
    public const STATUS_BELUM_DINILAI = 'Belum Dinilai';
    public const STATUS_SUDAH_DINILAI = 'Sudah Dinilai';
    public const STATUS_SELESAI_PENEMPATAN = 'Selesai Penempatan';

    public const KEPUTUSAN_MENUNGGU_PENAWARAN = 'Menunggu Penawaran Jadwal';
    public const KEPUTUSAN_MENUNGGU = 'Menunggu Keputusan Siswa';
    public const KEPUTUSAN_OTOMATIS_TERSEDIA = 'Jadwal Pilihan Awal Tersedia';
    public const KEPUTUSAN_PILIH_ALTERNATIF = 'Pilih Jadwal Alternatif';
    public const KEPUTUSAN_TUNGGU_AWAL = 'Tetap Menunggu Jadwal Awal';
    public const KEPUTUSAN_DIBATALKAN = 'Dibatalkan oleh Siswa';

    protected $table = 'tes_penempatans';

    protected $fillable = [
        'pendaftaran_id',
        'siswa_id',
        'owner_id',
        'komponen_nilai',
        'total_nilai',
        'level_id',
        'jadwal_id',
        'jadwal_awal_id',
        'status_jadwal_awal',
        'alternatif_kelas_ids',
        'kelas_id',
        'keputusan_penempatan',
        'keputusan_siswa',
        'keputusan_siswa_at',
        'jadwal_akhir_id',
        'dibatalkan_at',
        'catatan_owner',
        'status_hasil',
        'dinilai_at',
    ];

    protected $casts = [
        'komponen_nilai' => 'array',
        'alternatif_kelas_ids' => 'array',
        'total_nilai' => 'decimal:2',
        'dinilai_at' => 'datetime',
        'keputusan_siswa_at' => 'datetime',
        'dibatalkan_at' => 'datetime',
    ];

    public function jadwalAwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_awal_id');
    }

    public function jadwalAkhir()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_akhir_id');
    }

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}
