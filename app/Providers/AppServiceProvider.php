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
                $latestPendaftaran = $siswa ? $siswa->pendaftarans()->latest('id')->first() : null;
                $hasActiveOffer = false;
                $isInWaitingList = false;
                $isPlaced = false;

                if ($latestPendaftaran) {
                    if (Schema::hasTable('penawaran_jadwals')) {
                        $activeOfferCount = PenawaranJadwal::where('pendaftaran_id', $latestPendaftaran->id)
                            ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
                            ->count();
                        $sidebarBadges['siswa_penawaran'] = $activeOfferCount;
                        $hasActiveOffer = $activeOfferCount > 0;
                    }

                    if (Schema::hasTable('penempatans')) {
                        $isPlaced = \App\Models\Penempatan::where('pendaftaran_id', $latestPendaftaran->id)->exists();
                    }

                    if (Schema::hasTable('waiting_lists')) {
                        $wl = \App\Models\WaitingList::where('pendaftaran_id', $latestPendaftaran->id)->first();
                        $isInWaitingList = $wl !== null
                            && mb_strtolower(trim((string) $wl->status)) === 'menunggu'
                            && (!Schema::hasColumn('waiting_lists', 'waiting_list_type')
                                || $wl->waiting_list_type === \App\Models\WaitingList::TYPE_PENEMPATAN);
                    }
                }

                if ($siswa && Schema::hasTable('notifikasis')) {
                    $rawNotifications = Notifikasi::where('siswa_id', $siswa->id)
                        ->orderBy('status_baca', 'asc')
                        ->orderByDesc('tanggal_kirim')
                        ->orderByDesc('id')
                        ->get();

                    $syncedNotifications = Notifikasi::filterSyncedForStudent($rawNotifications, [
                        'has_pendaftaran' => $latestPendaftaran !== null,
                        'has_active_offer' => $hasActiveOffer,
                        'is_in_waiting_list' => $isInWaitingList,
                        'is_placed' => $isPlaced,
                    ]);

                    $siswaPlacementToast = $syncedNotifications
                        ->first(fn ($n) => $n->jenis_notifikasi === 'Penempatan' && !$n->status_baca);

                    $siswaHeaderNotifications = $syncedNotifications->take(10)->values();

                    $sidebarBadges['siswa_notifikasi'] = $syncedNotifications
                        ->where('status_baca', false)
                        ->count();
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
