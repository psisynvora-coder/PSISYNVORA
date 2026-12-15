<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Notifikasi extends Model
{
    protected $fillable = ['siswa_id', 'jenis_notifikasi', 'judul', 'pesan', 'tanggal_kirim', 'status_baca'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    /**
     * Tandai notifikasi belum dibaca sebelumnya pada jenis yang sama sebagai sudah dibaca
     * agar notifikasi lama tidak menumpuk dan bertentangan dengan status terbaru siswa.
     */
    public static function supersedeUnread(?int $siswaId, string $jenis = 'Penempatan'): void
    {
        if (!$siswaId || !Schema::hasTable('notifikasis')) {
            return;
        }

        static::where('siswa_id', $siswaId)
            ->where('jenis_notifikasi', $jenis)
            ->where('status_baca', false)
            ->update(['status_baca' => true]);
    }

    /**
     * Sinkronisasi daftar notifikasi dengan kondisi aktual pendaftaran siswa saat ini:
     * 1. Saring klaim "resmi masuk waiting list" jika siswa belum di Waiting List / belum ditempatkan.
     * 2. Saring klaim "Penawaran Jadwal Alternatif Tersedia" jika tidak ada penawaran jadwal aktif.
     * 3. Hilangkan duplikat notifikasi dengan jenis, judul, dan pesan identik (pertahankan yang terbaru).
     */
    public static function filterSyncedForStudent(Collection $notifications, array $context = []): Collection
    {
        $hasPendaftaran = (bool) ($context['has_pendaftaran'] ?? false);
        $hasActiveOffer = (bool) ($context['has_active_offer'] ?? false);
        $isInWaitingList = (bool) ($context['is_in_waiting_list'] ?? false);
        $isPlaced = (bool) ($context['is_placed'] ?? false);

        $seen = [];

        return $notifications->filter(function ($notif) use (
            $hasPendaftaran,
            $hasActiveOffer,
            $isInWaitingList,
            $isPlaced,
            &$seen
        ) {
            $lowerJudul = mb_strtolower(trim((string) $notif->judul));
            $lowerPesan = mb_strtolower(trim((string) $notif->pesan));

            if (!$isInWaitingList && !$isPlaced) {
                if (
                    str_contains($lowerPesan, 'resmi masuk waiting list')
                    || str_contains($lowerPesan, 'terdaftar pada waiting list')
                ) {
                    return false;
                }
            }

            if ($hasPendaftaran && !$hasActiveOffer) {
                if (
                    str_contains($lowerJudul, 'penawaran jadwal alternatif tersedia')
                    || str_contains($lowerJudul, 'penawaran jadwal tersedia')
                ) {
                    return false;
                }
            }

            $dedupeKey = mb_strtolower(trim((string) $notif->jenis_notifikasi))
                . '|' . $lowerJudul
                . '|' . $lowerPesan;

            if (isset($seen[$dedupeKey])) {
                return false;
            }
            $seen[$dedupeKey] = true;

            return true;
        })->values();
    }
}
