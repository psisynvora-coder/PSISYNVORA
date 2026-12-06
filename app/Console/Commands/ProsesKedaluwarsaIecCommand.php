<?php

namespace App\Console\Commands;

use App\Models\Notifikasi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use App\Models\WaitingList;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ProsesKedaluwarsaIecCommand extends Command
{
    protected $signature = 'iec:proses-kedaluwarsa {--reminder-hours=12 : Kirim pengingat saat sisa waktu pilihan <= X jam}';

    protected $description = 'Memproses pengingat batas waktu pilihan A/B/C (<= 12 jam) serta kedaluwarsa pilihan jadwal dan pembayaran DP IEC.';

    public function handle(WhatsAppService $whatsAppService): int
    {
        if (!Schema::hasTable('pendaftarans') || !Schema::hasColumn('pendaftarans', 'status_alur')) {
            $this->warn('Kolom status_alur belum tersedia. Jalankan php artisan migrate terlebih dahulu.');

            return self::SUCCESS;
        }

        $now = now();
        $reminderHours = max(1, (int) $this->option('reminder-hours'));
        $reminderThreshold = $now->copy()->addHours($reminderHours);

        $reminderSent = 0;
        $choiceExpired = 0;
        $dpExpired = 0;

        // 1. Pengingat sebelum batas waktu memilih A/B/C habis (sisa waktu <= 12 jam)
        $needsReminder = Pendaftaran::with(['siswa', 'level', 'jadwal'])
            ->where('status_alur', Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM)
            ->whereNotNull('batas_waktu_pilihan_at')
            ->whereNull('pengingat_pilihan_sent_at')
            ->where('batas_waktu_pilihan_at', '>', $now)
            ->where('batas_waktu_pilihan_at', '<=', $reminderThreshold)
            ->get();

        foreach ($needsReminder as $p) {
            $p->update(['pengingat_pilihan_sent_at' => $now]);

            if ($p->siswa_id) {
                Notifikasi::create([
                    'siswa_id' => $p->siswa_id,
                    'jenis_notifikasi' => 'Penempatan',
                    'judul' => 'Pengingat: Batas Waktu Pilihan Jadwal Hampir Habis',
                    'pesan' => 'Segera tentukan pilihan jadwal Anda sebelum ' . $p->batas_waktu_pilihan_at->format('d M Y, H.i') . ' WITA agar pendaftaran tidak kedaluwarsa.',
                    'tanggal_kirim' => $now,
                    'status_baca' => false,
                ]);
            }

            if (method_exists($whatsAppService, 'queueChoiceDeadlineReminderNotification')) {
                $whatsAppService->queueChoiceDeadlineReminderNotification($p->fresh());
            }

            $reminderSent++;
        }

        // 2. Kedaluwarsa pilihan A/B/C (melewati batas_waktu_pilihan_at)
        $expiredChoices = Pendaftaran::with('siswa')
            ->where('status_alur', Pendaftaran::STATUS_ALUR_PENAWARAN_DIKIRIM)
            ->whereNotNull('batas_waktu_pilihan_at')
            ->where('batas_waktu_pilihan_at', '<=', $now)
            ->get();

        foreach ($expiredChoices as $p) {
            $p->update([
                'status_alur' => Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                'status' => 'Kedaluwarsa',
            ]);

            if (Schema::hasTable('penawaran_jadwals')) {
                PenawaranJadwal::where('pendaftaran_id', $p->id)
                    ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                    ->update([
                        'status_penawaran' => PenawaranJadwal::STATUS_DIBATALKAN,
                        'closed_at' => Schema::hasColumn('penawaran_jadwals', 'closed_at') ? $now : null,
                    ]);
            }

            WaitingList::where('pendaftaran_id', $p->id)
                ->where('status', '!=', 'Ditempatkan')
                ->update(['status' => 'Kedaluwarsa']);

            if ($p->siswa) {
                $p->siswa->update(['status' => 'Kedaluwarsa']);
            }

            $choiceExpired++;
        }

        // 3. Kedaluwarsa pembayaran DP setelah kelas dibuka (melewati batas_waktu_dp_at)
        // Sesuai kesepakatan: status tetap 'kedaluwarsa', TIDAK dihitung ke syarat minimal 5
        // sampai Admin mengirim ulang notifikasi (yang mengembalikannya ke 'menunggu_dp').
        $expiredDp = Pendaftaran::with('siswa')
            ->where('status_alur', Pendaftaran::STATUS_ALUR_MENUNGGU_DP)
            ->whereNotNull('batas_waktu_dp_at')
            ->where('batas_waktu_dp_at', '<=', $now)
            ->get();

        $affectedKelasIds = [];
        foreach ($expiredDp as $p) {
            if ($p->kelas_id) {
                $affectedKelasIds[] = (int) $p->kelas_id;
            }
            $p->update([
                'status_alur' => Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                'status' => 'Kedaluwarsa',
            ]);

            WaitingList::where('pendaftaran_id', $p->id)
                ->where('status', '!=', 'Ditempatkan')
                ->update(['status' => 'Kedaluwarsa']);

            if ($p->siswa) {
                $p->siswa->update(['status' => 'Kedaluwarsa']);
            }

            $dpExpired++;
        }

        // Gantikan slot kosong akibat DP kedaluwarsa dengan kandidat berperingkat SAW tertinggi berikutnya
        $promotedCount = 0;
        if (!empty($affectedKelasIds)) {
            $aturanService = app(\App\Services\AturanPembukaanService::class);
            foreach (array_unique($affectedKelasIds) as $kelasId) {
                $kelas = \App\Models\Kelas::with(['level', 'jadwal'])->find($kelasId);
                if ($kelas) {
                    $promotedCount += $aturanService->linkWaitingStudentsToNewClass($kelas);
                }
            }
        }

        $this->info("Selesai: pengingat={$reminderSent}, pilihan_kedaluwarsa={$choiceExpired}, dp_kedaluwarsa={$dpExpired}, pengganti_saw={$promotedCount}.");

        return self::SUCCESS;
    }
}
