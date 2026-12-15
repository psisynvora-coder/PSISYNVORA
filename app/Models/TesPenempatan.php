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
        'jadwal_tes_at',
        'jadwal_tes_dikirim_at',
        'catatan_jadwal_tes',
    ];

    protected $casts = [
        'komponen_nilai' => 'array',
        'alternatif_kelas_ids' => 'array',
        'total_nilai' => 'decimal:2',
        'dinilai_at' => 'datetime',
        'jadwal_tes_at' => 'datetime',
        'jadwal_tes_dikirim_at' => 'datetime',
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

    /**
     * Format lengkap jadwal tes offline dalam zona waktu WITA, mis:
     * "Rabu, 17 Des 2026 • 16.00 WITA".
     */
    public function formattedJadwalTes(): ?string
    {
        if (!$this->jadwal_tes_at) {
            return null;
        }

        $wita = $this->jadwal_tes_at->copy()->timezone('Asia/Makassar');
        $hariMap = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        $bulanMap = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $hari = $hariMap[(int) $wita->dayOfWeek] ?? $wita->format('l');
        $bulan = $bulanMap[(int) $wita->month] ?? $wita->format('M');

        return "{$hari}, {$wita->format('d')} {$bulan} {$wita->format('Y')} • {$wita->format('H.i')} WITA";
    }

    /**
     * Format ringkas untuk badge tabel, mis: "Rab, 17 Des • 16.00".
     */
    public function shortJadwalTes(): ?string
    {
        if (!$this->jadwal_tes_at) {
            return null;
        }

        $wita = $this->jadwal_tes_at->copy()->timezone('Asia/Makassar');
        $hariShort = [
            0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab',
            4 => 'Kam', 5 => 'Jum', 6 => 'Sab',
        ];
        $bulanMap = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return ($hariShort[(int) $wita->dayOfWeek] ?? $wita->format('D'))
            . ', ' . $wita->format('d') . ' ' . ($bulanMap[(int) $wita->month] ?? $wita->format('M'))
            . ' • ' . $wita->format('H.i');
    }
}
