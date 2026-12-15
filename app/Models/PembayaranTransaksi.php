<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranTransaksi extends Model
{
    public const JENIS_PENDAFTARAN = 'Pendaftaran';
    public const JENIS_KURSUS_BULANAN = 'Kursus Bulanan';

    // Legacy constants retained for backwards compatibility with historical transactions
    public const JENIS_DP = 'DP';
    public const JENIS_LUNAS = 'Lunas';
    public const JENIS_PELUNASAN = 'Pelunasan';

    public const REGISTRATION_TYPES = [
        self::JENIS_PENDAFTARAN,
        self::JENIS_DP,
        self::JENIS_LUNAS,
    ];

    public const MONTHLY_TYPES = [
        self::JENIS_KURSUS_BULANAN,
        self::JENIS_PELUNASAN,
    ];

    public static function isRegistrationType(?string $jenis): bool
    {
        return in_array((string) $jenis, self::REGISTRATION_TYPES, true);
    }

    public static function isMonthlyType(?string $jenis): bool
    {
        return in_array((string) $jenis, self::MONTHLY_TYPES, true);
    }

    public static function displayJenisLabel(?string $jenis): string
    {
        return match ((string) $jenis) {
            self::JENIS_PENDAFTARAN, self::JENIS_DP => 'Pendaftaran',
            self::JENIS_KURSUS_BULANAN, self::JENIS_PELUNASAN => 'Kursus Bulanan',
            self::JENIS_LUNAS => 'Pendaftaran + Kursus (Riwayat Lama)',
            default => $jenis ?: 'Pendaftaran',
        };
    }

    public const STATUS_MENUNGGU_PEMERIKSAAN_ADMIN = 'Menunggu Pemeriksaan Admin';
    public const STATUS_MENUNGGU_KONFIRMASI_OWNER = 'Menunggu Konfirmasi Owner';
    public const STATUS_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';
    public const STATUS_TERVERIFIKASI = 'Terverifikasi';
    public const STATUS_PERLU_PERBAIKAN = 'Perlu Perbaikan';

    public const PENDING_STATUSES = [
        self::STATUS_MENUNGGU_PEMERIKSAAN_ADMIN,
        self::STATUS_MENUNGGU_KONFIRMASI_OWNER,
        self::STATUS_MENUNGGU_VERIFIKASI,
    ];

    protected $fillable = [
        'pendaftaran_id',
        'jenis_pembayaran',
        'metode_pembayaran',
        'nominal',
        'bukti_pembayaran',
        'referensi_transaksi',
        'nomor_kuitansi',
        'penerima_tunai',
        'tanggal_bayar',
        'status',
        'catatan',
        'admin_reviewed_by',
        'admin_reviewed_at',
        'admin_review_note',
        'owner_internal_note',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'nominal' => 'integer',
        'tanggal_bayar' => 'datetime',
        'admin_reviewed_by' => 'integer',
        'admin_reviewed_at' => 'datetime',
        'verified_by' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function adminReviewer()
    {
        return $this->belongsTo(User::class, 'admin_reviewed_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function formattedCode(): string
    {
        return 'TX-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
