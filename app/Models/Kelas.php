<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    public const JENJANG_SD = 'SD';
    public const JENJANG_SMP = 'SMP';
    public const JENJANG_SMA_SMK = 'SMA/SMK';
    public const JENJANG_UMUM = 'Umum';

    public const KELOMPOK_JENJANG = [
        self::JENJANG_SD,
        self::JENJANG_SMP,
        self::JENJANG_SMA_SMK,
        self::JENJANG_UMUM,
    ];

    protected $table = 'kelas';
    protected $fillable = [
        'level_id', 'jadwal_id', 'jenjang_pendidikan', 'nama_kelompok', 'nama_guru', 'kuota', 'jumlah_siswa',
        'periode_mulai', 'periode_selesai', 'status_periode', 'status_ujian',
        'tgl_ujian', 'jumlah_lulus', 'jumlah_tidak_lulus', 'catatan_monitoring',
        'total_pertemuan', 'pertemuan_terlaksana', 'batas_peringatan_materi', 'batas_penutupan_materi',
        'status', 'owner_approved_reopen', 'opened_notified_at',
    ];

    protected $casts = [
        'owner_approved_reopen' => 'boolean',
        'opened_notified_at' => 'datetime',
        'total_pertemuan' => 'integer',
        'pertemuan_terlaksana' => 'integer',
        'batas_peringatan_materi' => 'integer',
        'batas_penutupan_materi' => 'integer',
    ];

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }

    /**
     * Memetakan jenjang pendidikan asli siswa/kelas ke kelompok jenjang resmi IEC:
     * SD -> SD, SMP -> SMP, SMA/SMK -> SMA/SMK, Umum -> Umum.
     */
    public static function normalizeJenjangGroup(?string $raw): ?string
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }

        $lower = mb_strtolower($clean);
        if ($lower === 'sd') {
            return self::JENJANG_SD;
        }
        if ($lower === 'smp') {
            return self::JENJANG_SMP;
        }
        if (in_array($lower, ['sma', 'smk', 'sma/smk', 'sma / smk', 'sma-smk'], true)) {
            return self::JENJANG_SMA_SMK;
        }
        if ($lower === 'umum') {
            return self::JENJANG_UMUM;
        }

        return $clean;
    }

    /**
     * Mengembalikan daftar nilai mentah jenjang pendaftar yang masuk dalam satu kelompok jenjang.
     *
     * @return array<int, string>
     */
    public static function rawValuesForJenjangGroup(?string $group): array
    {
        return match (self::normalizeJenjangGroup($group)) {
            self::JENJANG_SD => ['SD'],
            self::JENJANG_SMP => ['SMP'],
            self::JENJANG_SMA_SMK => ['SMA', 'SMK', 'SMA/SMK'],
            self::JENJANG_UMUM => ['Umum'],
            default => [],
        };
    }

    /**
     * Kelas lama yang belum memiliki identitas jenjang wajib diperiksa/ditetapkan Owner
     * sebelum digunakan untuk menerima siswa pada kelompok baru.
     */
    public function requiresOwnerJenjangAssignment(): bool
    {
        return trim((string) ($this->jenjang_pendidikan ?? '')) === '';
    }

    /**
     * Kelas tanpa identitas jenjang (null/kosong) TIDAK otomatis cocok untuk semua jenjang.
     */
    public function matchesStudentJenjang(?string $studentJenjang): bool
    {
        if ($this->requiresOwnerJenjangAssignment()) {
            return false;
        }

        $studentGroup = self::normalizeJenjangGroup($studentJenjang);
        if ($studentGroup === null) {
            return false;
        }

        return self::normalizeJenjangGroup($this->jenjang_pendidikan) === $studentGroup;
    }

    public static function buildCanonicalGroupName(?Level $level, ?string $jenjangPendidikan, ?int $fallbackId = null): string
    {
        $levelName = $level
            ? trim($level->jenis_kelas . ' ' . $level->nama_level)
            : ($fallbackId ? 'Kelompok #' . $fallbackId : 'Kelas IEC');

        $jenjangGroup = self::normalizeJenjangGroup($jenjangPendidikan);

        return $jenjangGroup !== null
            ? $levelName . ' – ' . $jenjangGroup
            : $levelName;
    }

    public function displayGroupName(): string
    {
        if (!empty($this->nama_kelompok)) {
            return (string) $this->nama_kelompok;
        }

        $levelName = $this->level
            ? trim($this->level->jenis_kelas . ' ' . $this->level->nama_level)
            : 'Kelompok #' . $this->id;

        $jenjangGroup = self::normalizeJenjangGroup($this->jenjang_pendidikan);

        return $jenjangGroup !== null
            ? $levelName . ' — ' . $jenjangGroup
            : $levelName . ' (Belum ditetapkan jenjang)';
    }

    /**
     * Nama kelompok bersih untuk tampilan UI (tanpa sufiks teknis "Belum ditetapkan jenjang").
     */
    public function displayCleanGroupName(): string
    {
        if (!empty($this->nama_kelompok)) {
            return (string) $this->nama_kelompok;
        }

        return self::buildCanonicalGroupName($this->level, $this->jenjang_pendidikan, $this->id);
    }

    public function scopeForJenjangGroup($query, ?string $studentJenjang)
    {
        $group = self::normalizeJenjangGroup($studentJenjang);
        if ($group === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('jenjang_pendidikan', $group);
    }
}
