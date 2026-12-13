<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    public const STATUS_ALUR_TERDAFTAR = 'terdaftar';
    public const STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER = 'menunggu_penentuan_owner';
    public const STATUS_ALUR_PENAWARAN_DIKIRIM = 'penawaran_dikirim';
    public const STATUS_ALUR_MENUNGGU_DP = 'menunggu_dp';
    public const STATUS_ALUR_MENUNGGU_VERIFIKASI_DP = 'menunggu_verifikasi_dp';
    public const STATUS_ALUR_WAITING_LIST = 'waiting_list';
    public const STATUS_ALUR_DITEMPATKAN = 'ditempatkan';
    public const STATUS_ALUR_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS = 'menunggu_pembukaan_kelas';
    public const STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN = 'menunggu_konfirmasi_pembukaan';
    public const STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN = 'tidak_berminat_pembukaan';
    public const STATUS_ALUR_DIBATALKAN_SISWA = 'dibatalkan_siswa';
    public const STATUS_ALUR_KEDALUWARSA = 'kedaluwarsa';

    public const ALL_STATUS_ALUR = [
        self::STATUS_ALUR_TERDAFTAR,
        self::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER,
        self::STATUS_ALUR_PENAWARAN_DIKIRIM,
        self::STATUS_ALUR_MENUNGGU_DP,
        self::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP,
        self::STATUS_ALUR_WAITING_LIST,
        self::STATUS_ALUR_DITEMPATKAN,
        self::STATUS_ALUR_DIKONFIRMASI,
        self::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS,
        self::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN,
        self::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN,
        self::STATUS_ALUR_DIBATALKAN_SISWA,
        self::STATUS_ALUR_KEDALUWARSA,
    ];

    protected $fillable = [
        'siswa_id',
        'jenjang_pendidikan',
        'riwayat_kursus',
        'level_id',
        'jadwal_id',
        'kelas_id',
        'penempatan_oleh_owner',
        'penempatan_at',
        'status_pembayaran',
        'metode_pembayaran',
        'nominal_dp',
        'bukti_pembayaran',
        'catatan_pembayaran',
        'verified_at',
        'verified_by',
        'tgl_daftar',
        'status',
        'status_alur',
        'batas_waktu_pilihan_at',
        'pengingat_pilihan_sent_at',
        'batas_waktu_dp_at',
        'alasan_pembatalan',
        'sumber_dp_pembukaan_kelas',
        'periode_pembukaan_id',
        'konfirmasi_pembukaan_status',
        'konfirmasi_pembukaan_at',
        'alasan_tidak_berminat',
    ];

    protected $casts = [
        'penempatan_oleh_owner' => 'boolean',
        'penempatan_at' => 'datetime',
        'nominal_dp' => 'integer',
        'verified_at' => 'datetime',
        'verified_by' => 'integer',
        'batas_waktu_pilihan_at' => 'datetime',
        'pengingat_pilihan_sent_at' => 'datetime',
        'batas_waktu_dp_at' => 'datetime',
        'sumber_dp_pembukaan_kelas' => 'boolean',
        'periode_pembukaan_id' => 'integer',
        'konfirmasi_pembukaan_at' => 'datetime',
    ];

    /**
     * Memetakan status_alur (Single Source of Truth) ke label status lama
     * agar kolom status & status_alur tidak pernah bertentangan.
     */
    public static function legacyStatusForAlur(string $statusAlur): string
    {
        return match ($statusAlur) {
            self::STATUS_ALUR_TERDAFTAR,
            self::STATUS_ALUR_MENUNGGU_PENENTUAN_OWNER => 'Menunggu Penempatan Owner',
            self::STATUS_ALUR_PENAWARAN_DIKIRIM => 'Menunggu Keputusan Siswa',
            self::STATUS_ALUR_MENUNGGU_DP => 'Menunggu Pembayaran DP',
            self::STATUS_ALUR_MENUNGGU_VERIFIKASI_DP => 'Menunggu Verifikasi DP',
            self::STATUS_ALUR_WAITING_LIST => 'Menunggu dalam Waiting List',
            self::STATUS_ALUR_DITEMPATKAN => 'Ditempatkan',
            self::STATUS_ALUR_DIKONFIRMASI => 'Sudah Dikonfirmasi',
            self::STATUS_ALUR_MENUNGGU_PEMBUKAAN_KELAS => 'Menunggu Pembukaan Kelas',
            self::STATUS_ALUR_MENUNGGU_KONFIRMASI_PEMBUKAAN => 'Menunggu Konfirmasi Keikutsertaan',
            self::STATUS_ALUR_TIDAK_BERMINAT_PEMBUKAAN => 'Tidak Melanjutkan Tawaran Kelas',
            self::STATUS_ALUR_DIBATALKAN_SISWA => 'Dibatalkan Siswa',
            self::STATUS_ALUR_KEDALUWARSA => 'Kedaluwarsa',
            default => 'Menunggu Penempatan Owner',
        };
    }

    public function setStatusAlur(string $statusAlur, ?string $legacyStatus = null): self
    {
        $this->status_alur = $statusAlur;
        $this->status = $legacyStatus ?? self::legacyStatusForAlur($statusAlur);

        return $this;
    }

    /**
     * Mengembalikan kelompok jenjang pendidikan untuk pencocokan kelas (SMA & SMK -> SMA/SMK)
     * tanpa mengubah nilai asli kolom jenjang_pendidikan pada tabel pendaftarans.
     */
    public function resolveJenjangGroup(): ?string
    {
        return Kelas::normalizeJenjangGroup($this->jenjang_pendidikan);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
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

    public function periodePembukaan()
    {
        return $this->belongsTo(PeriodePembukaanKelas::class, 'periode_pembukaan_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function waitingList()
    {
        return $this->hasOne(WaitingList::class);
    }

    public function tesPenempatan()
    {
        return $this->hasOne(TesPenempatan::class);
    }

    public function penawaranJadwals()
    {
        return $this->hasMany(PenawaranJadwal::class)->orderBy('urutan_penawaran')->orderBy('id');
    }

    public function latestPenawaranJadwal()
    {
        return $this->hasOne(PenawaranJadwal::class)->latestOfMany('id');
    }

    public function pembayaranTransaksis()
    {
        return $this->hasMany(PembayaranTransaksi::class)->orderBy('id');
    }
}
