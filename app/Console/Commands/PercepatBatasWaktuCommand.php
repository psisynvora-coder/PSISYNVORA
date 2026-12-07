<?php

namespace App\Console\Commands;

use App\Models\Pendaftaran;
use Illuminate\Console\Command;

class PercepatBatasWaktuCommand extends Command
{
    protected $signature = 'iec:percepat-batas-waktu
        {pendaftaran_id : ID pendaftaran yang ingin dipercepat batas waktunya}
        {--menit=-5 : Geser batas waktu ke X menit dari sekarang (negatif = sudah lewat, positif <= 720 = memicu pengingat)}';

    protected $description = 'Helper uji lokal (Laragon) untuk mempercepat batas_waktu_pilihan_at atau batas_waktu_dp_at tanpa menunggu 48 jam.';

    public function handle(): int
    {
        $id = (int) $this->argument('pendaftaran_id');
        $menit = (int) $this->option('menit');

        $pendaftaran = Pendaftaran::find($id);
        if (!$pendaftaran) {
            $this->error("Pendaftaran #{$id} tidak ditemukan.");

            return self::FAILURE;
        }

        $targetTime = now()->addMinutes($menit);

        if ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM) {
            $pendaftaran->update([
                'batas_waktu_pilihan_at' => $targetTime,
                'pengingat_pilihan_sent_at' => null,
            ]);
            $this->info("batas_waktu_pilihan_at Pendaftaran #{$id} diatur ke {$targetTime->format('Y-m-d H:i:s')}.");
        } elseif ($pendaftaran->status_alur === Pendaftaran::STATUS_ALUR_MENUNGGU_DP) {
            $pendaftaran->update([
                'batas_waktu_dp_at' => $targetTime,
            ]);
            $this->info("batas_waktu_dp_at Pendaftaran #{$id} diatur ke {$targetTime->format('Y-m-d H:i:s')}.");
        } else {
            $this->warn("Status alur Pendaftaran #{$id} adalah '{$pendaftaran->status_alur}' (bukan penawaran_dikirim atau menunggu_dp).");

            return self::INVALID;
        }

        $this->line('Jalankan `php artisan iec:proses-kedaluwarsa` untuk langsung mengeksekusi pengecekan.');

        return self::SUCCESS;
    }
}
