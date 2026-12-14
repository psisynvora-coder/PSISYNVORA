<?php

namespace App\Providers;

use App\Models\Notifikasi;
use App\Models\PembayaranTransaksi;
use App\Models\PenawaranJadwal;
use App\Models\Pendaftaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if (!$this->app->runningUnitTests()) {
            $appUrl = (string) config('app.url', '');
            $forwardedProto = strtolower((string) request()->header('X-Forwarded-Proto', ''));
            if (str_starts_with($appUrl, 'https://') || $forwardedProto === 'https') {
                URL::forceScheme('https');
            }
        }

        View::composer('layouts.dashboard', function ($view) {
            $siswaPlacementToast = null;
            $siswaHeaderNotifications = collect();
            $adminPlacementToastCount = 0;
            $sidebarBadges = [
                'admin_verifikasi' => 0,
                'admin_menunggu_owner' => 0,
                'owner_pending' => 0,
                'siswa_notifikasi' => 0,
                'siswa_penawaran' => 0,
            ];

            $user = Auth::user();
            if (!$user) {
                $view->with(compact('siswaPlacementToast', 'siswaHeaderNotifications', 'adminPlacementToastCount', 'sidebarBadges'));
                return;
            }

            if ($user->hasRole('Siswa')) {
                $siswa = $user->siswa()->first();
                if ($siswa && Schema::hasTable('notifikasis')) {
                    $siswaPlacementToast = Notifikasi::where('siswa_id', $siswa->id)
                        ->where('jenis_notifikasi', 'Penempatan')
                        ->where('status_baca', false)
                        ->orderByDesc('tanggal_kirim')
                        ->orderByDesc('id')
                        ->first();

                    $siswaHeaderNotifications = Notifikasi::where('siswa_id', $siswa->id)
                        ->orderBy('status_baca', 'asc')
                        ->orderByDesc('tanggal_kirim')
                        ->orderByDesc('id')
                        ->limit(10)
                        ->get();

                    $sidebarBadges['siswa_notifikasi'] = Notifikasi::where('siswa_id', $siswa->id)
                        ->where('status_baca', false)
                        ->count();
                }

                if ($siswa && Schema::hasTable('penawaran_jadwals')) {
                    $latestPendaftaran = $siswa->pendaftarans()->latest('id')->first();
                    if ($latestPendaftaran) {
                        $sidebarBadges['siswa_penawaran'] = PenawaranJadwal::where('pendaftaran_id', $latestPendaftaran->id)
                            ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                            ->count();
                    }
                }
            } elseif ($user->hasRole('Admin')) {
                if (Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                    $hasPenempatanAt = Schema::hasColumn('pendaftarans', 'penempatan_at');
                    $since = now()->subDays(3);

                    $adminPlacementToastCount = Pendaftaran::where('penempatan_oleh_owner', true)
                        ->where(function ($q) {
                            $q->whereNull('status_pembayaran')
                                ->orWhere('status_pembayaran', '!=', 'Terverifikasi');
                        })
                        ->when($hasPenempatanAt, function ($q) use ($since) {
                            $q->where('penempatan_at', '>=', $since);
                        }, function ($q) use ($since) {
                            $q->where('updated_at', '>=', $since);
                        })
                        ->count();

                    $cancelledStatuses = ['Dibatalkan', 'Dibatalkan oleh Siswa', 'Dibatalkan Siswa'];
                    $pendingPayStatuses = [
                        'Menunggu Pemeriksaan Admin',
                        'Menunggu Verifikasi',
                        'Menunggu Konfirmasi Owner',
                    ];
                    $hasTxTable = Schema::hasTable('pembayaran_transaksis');

                    $sidebarBadges['admin_verifikasi'] = Pendaftaran::whereNotIn('status', $cancelledStatuses)
                        ->where(function ($q) use ($pendingPayStatuses, $hasTxTable) {
                            $q->where(function ($sub) use ($pendingPayStatuses) {
                                $sub->whereIn('status_pembayaran', $pendingPayStatuses)
                                    ->whereNotNull('bukti_pembayaran');
                            });
                            if ($hasTxTable) {
                                $q->orWhereHas('pembayaranTransaksis', function ($txq) use ($pendingPayStatuses) {
                                    $txq->whereIn('status', $pendingPayStatuses);
                                });
                            }
                        })
                        ->count();

                    // Siswa menunggu keputusan Owner bukan tugas Admin
                    $sidebarBadges['admin_menunggu_owner'] = 0;
                }
            } elseif ($user->hasRole('Owner')) {
                $ownerPendingPlacement = 0;
                if (Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                    $hasAlurCol = Schema::hasColumn('pendaftarans', 'status_alur');
                    $ownerPendingPlacement = Pendaftaran::whereNotIn('status', [
                        'Ditempatkan',
                        'Dibatalkan',
                        'Dibatalkan oleh Siswa',
                        'Dibatalkan Siswa',
                    ])
                        ->when($hasAlurCol, function ($q) {
                            $q->where(function ($sub) {
                                $sub->whereNull('status_alur')
                                    ->orWhereNotIn('status_alur', [
                                        Pendaftaran::STATUS_ALUR_DIBATALKAN_SISWA,
                                        Pendaftaran::STATUS_ALUR_KEDALUWARSA,
                                    ]);
                            });
                        })
                        ->where(function ($q) {
                            $q->where('penempatan_oleh_owner', false)
                                ->orWhereNull('kelas_id')
                                ->orWhereNull('level_id');
                        })
                        ->count();
                }

                $sidebarBadges['owner_pending'] = $ownerPendingPlacement;
            }

            $view->with(compact('siswaPlacementToast', 'siswaHeaderNotifications', 'adminPlacementToastCount', 'sidebarBadges'));
        });
    }
}
