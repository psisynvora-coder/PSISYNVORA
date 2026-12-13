<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePembukaanKelas extends Model
{
    protected $table = 'periode_pembukaan_kelas';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_DIPERPANJANG = 'diperpanjang';
    public const STATUS_RESMI_DIBUKA = 'resmi_dibuka';
    public const STATUS_DITUTUP_BELUM_MINIMUM = 'ditutup_belum_minimum';

    protected $fillable = [
        'level_id',
        'jadwal_id',
        'jenjang_pendidikan',
        'kelas_id',
        'status',
        'mulai_at',
        'batas_akhir_at',
        'jumlah_perpanjangan',
        'dibuka_oleh',
        'catatan',
    ];

    protected $casts = [
        'mulai_at' => 'datetime',
        'batas_akhir_at' => 'datetime',
        'jumlah_perpanjangan' => 'integer',
    ];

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

    public function owner()
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    public function pendaftarans()
    {
        return $this->hasMany(Pendaftaran::class, 'periode_pembukaan_id');
    }

    public function isActiveWindow(): bool
    {
        return in_array($this->status, [self::STATUS_AKTIF, self::STATUS_DIPERPANJANG], true)
            && $this->batas_akhir_at !== null
            && now()->lte($this->batas_akhir_at);
    }

    public function isExpiredWindow(): bool
    {
        return in_array($this->status, [self::STATUS_AKTIF, self::STATUS_DIPERPANJANG], true)
            && $this->batas_akhir_at !== null
            && now()->gt($this->batas_akhir_at);
    }

    public function scopeForJenjangGroup($query, ?string $studentJenjang)
    {
        $group = Kelas::normalizeJenjangGroup($studentJenjang);
        if ($group === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('jenjang_pendidikan', $group);
    }

    public function displayGroupName(): string
    {
        $levelName = $this->level
            ? trim($this->level->jenis_kelas . ' ' . $this->level->nama_level)
            : 'Kelas IEC';

        $jenjangGroup = Kelas::normalizeJenjangGroup($this->jenjang_pendidikan);

        return $jenjangGroup !== null ? $levelName . ' — ' . $jenjangGroup : $levelName;
    }
}
