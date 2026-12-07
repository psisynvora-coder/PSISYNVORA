<?php

use App\Http\Controllers\AccountRecoveryController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\IecAuthController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\SiswaDashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik
|--------------------------------------------------------------------------
*/
Route::view('/', 'public.beranda')->name('beranda');
Route::view('/informasi-kelas', 'public.informasi-kelas')->name('informasi-kelas');
Route::view('/tentang-kami', 'public.tentang-kami')->name('tentang-kami');
Route::get('/pendaftaran', [PendaftaranController::class, 'create'])->name('pendaftaran');
Route::post('/pendaftaran', [PendaftaranController::class, 'store'])->name('pendaftaran.submit');

Route::view('/buat-akun', 'public.buat-akun')->name('buat-akun');
Route::post('/buat-akun', [IecAuthController::class, 'registerSiswa'])->name('buat-akun.submit');

/*
|--------------------------------------------------------------------------
| Autentikasi (Login & Logout)
|--------------------------------------------------------------------------
*/
Route::get('/login', [IecAuthController::class, 'showLogin'])->name('iec.login');
Route::post('/login', [IecAuthController::class, 'login'])->name('iec.login.submit');
Route::post('/logout', [IecAuthController::class, 'logout'])->middleware('auth')->name('iec.logout');
Route::get('/qris/gambar', [OwnerDashboardController::class, 'tampilkanGambarQris'])->middleware('auth')->name('qris.gambar');

/*
|--------------------------------------------------------------------------
| Pemulihan Akun & Verifikasi Email (Siswa, Admin, Owner)
|--------------------------------------------------------------------------
*/
Route::get('/pemulihan-akun', [AccountRecoveryController::class, 'index'])->name('account.recovery');
Route::post('/pemulihan-akun/lupa-username', [AccountRecoveryController::class, 'sendUsername'])
    ->middleware('throttle:5,1')
    ->name('account.recovery.username');
Route::post('/pemulihan-akun/lupa-password', [AccountRecoveryController::class, 'sendPasswordReset'])
    ->middleware('throttle:5,1')
    ->name('account.recovery.password');
Route::get('/pemulihan-akun/reset-password/{token}', [AccountRecoveryController::class, 'showResetForm'])
    ->name('account.recovery.reset.form');
Route::post('/pemulihan-akun/reset-password/{token}', [AccountRecoveryController::class, 'resetPassword'])
    ->middleware('throttle:5,1')
    ->name('account.recovery.reset.submit');
Route::get('/verifikasi-email/{token}', [AccountRecoveryController::class, 'verifyEmail'])
    ->name('account.email.verify');

/*
|--------------------------------------------------------------------------
| Pengaturan Akun & Email (Semua Aktor Terautentikasi)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'permission:akun.pengaturan.manage'])->prefix('akun')->name('account.')->group(function () {
    Route::get('/pengaturan', [AccountSettingsController::class, 'show'])->name('settings');
    Route::post('/pengaturan/email', [AccountSettingsController::class, 'updateEmail'])->name('settings.email.update');
    Route::post('/pengaturan/email/kirim-ulang', [AccountSettingsController::class, 'resendVerification'])
        ->middleware('throttle:5,1')
        ->name('settings.email.resend');
});

/*
|--------------------------------------------------------------------------
| Halaman Siswa (RBAC: role Siswa + permission granular)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/dashboard', [SiswaDashboardController::class, 'index'])
        ->middleware('permission:siswa.dashboard.view')
        ->name('dashboard');
    Route::get('/informasi-kelas', [SiswaDashboardController::class, 'informasiKelas'])
        ->middleware('permission:siswa.kelas.view')
        ->name('informasi-kelas');
    Route::get('/penawaran-jadwal', [SiswaDashboardController::class, 'penawaranJadwal'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('penawaran-jadwal');
    Route::post('/penawaran-jadwal/pilih-jadwal', [SiswaDashboardController::class, 'pilihJadwalMandiri'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('penawaran-jadwal.pilih');
    Route::post('/penawaran-jadwal/konfirmasi-pembukaan', [SiswaDashboardController::class, 'konfirmasiPembukaanKelas'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('penawaran-jadwal.konfirmasi-pembukaan');
    Route::post('/penawaran-jadwal/{offer}/terima', [SiswaDashboardController::class, 'terimaPenawaranJadwal'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('penawaran-jadwal.terima');
    Route::post('/penawaran-jadwal/{offer}/tolak', [SiswaDashboardController::class, 'tolakPenawaranJadwal'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('penawaran-jadwal.tolak');
    Route::post('/penawaran-jadwal/daftar-ulang', [SiswaDashboardController::class, 'daftarUlang'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('penawaran-jadwal.daftar-ulang');
    Route::post('/daftar-ulang', [SiswaDashboardController::class, 'daftarUlang'])
        ->middleware('permission:siswa.jadwal.manage')
        ->name('daftar-ulang');
    Route::get('/pembayaran', [SiswaDashboardController::class, 'pembayaran'])
        ->middleware('permission:siswa.pembayaran.manage')
        ->name('pembayaran');
    Route::post('/pembayaran/metode', [SiswaDashboardController::class, 'selectMetodePembayaran'])
        ->middleware('permission:siswa.pembayaran.manage')
        ->name('pembayaran.metode');
    Route::post('/pembayaran', [SiswaDashboardController::class, 'submitPembayaran'])
        ->middleware('permission:siswa.pembayaran.manage')
        ->name('pembayaran.submit');
    Route::get('/pembayaran/bukti', [SiswaDashboardController::class, 'lihatBuktiPembayaran'])
        ->middleware('permission:siswa.pembayaran.manage')
        ->name('pembayaran.bukti');
    Route::get('/status-waiting-list', [SiswaDashboardController::class, 'statusWaitingList'])
        ->middleware('permission:siswa.antrean.view')
        ->name('status-waiting-list');
    Route::get('/posisi-antrean', [SiswaDashboardController::class, 'posisiAntrean'])
        ->middleware('permission:siswa.antrean.view')
        ->name('posisi-antrean');
    Route::get('/konfirmasi', [SiswaDashboardController::class, 'konfirmasi'])
        ->middleware('permission:siswa.konfirmasi.manage')
        ->name('konfirmasi');
    Route::post('/konfirmasi', [SiswaDashboardController::class, 'submitKonfirmasi'])
        ->middleware('permission:siswa.konfirmasi.manage')
        ->name('konfirmasi.submit');
    Route::get('/notifikasi', [SiswaDashboardController::class, 'notifikasi'])
        ->middleware('permission:siswa.konfirmasi.manage')
        ->name('notifikasi');
    Route::post('/notifikasi/{id}/baca', [SiswaDashboardController::class, 'markNotifikasiRead'])
        ->middleware('permission:siswa.konfirmasi.manage')
        ->name('notifikasi.baca');
    Route::post('/notifikasi/whatsapp-consent', [SiswaDashboardController::class, 'updateWhatsappConsent'])
        ->middleware('permission:siswa.konfirmasi.manage')
        ->name('notifikasi.whatsapp-consent');
});

/*
|--------------------------------------------------------------------------
| Halaman Admin (RBAC: role Admin + permission granular)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])
        ->middleware('permission:admin.dashboard.view')
        ->name('dashboard');
    Route::get('/calon-siswa', [AdminDashboardController::class, 'calonSiswa'])
        ->middleware('permission:admin.calon-siswa.view')
        ->name('calon-siswa');
    Route::get('/verifikasi-pembayaran', [AdminDashboardController::class, 'verifikasiPembayaran'])
        ->middleware('permission:admin.pembayaran.verify')
        ->name('verifikasi-pembayaran');
    Route::get('/verifikasi-pembayaran/{pendaftaran}/bukti', [AdminDashboardController::class, 'lihatBuktiPembayaran'])
        ->middleware('permission:admin.pembayaran.verify')
        ->name('verifikasi-pembayaran.bukti');
    Route::get('/verifikasi-pembayaran/transaksi/{transaksi}/bukti', [AdminDashboardController::class, 'lihatBuktiTransaksi'])
        ->middleware('permission:admin.pembayaran.verify')
        ->name('verifikasi-pembayaran.transaksi.bukti');
    Route::post('/verifikasi-pembayaran/{pendaftaran}', [AdminDashboardController::class, 'prosesVerifikasiPembayaran'])
        ->middleware('permission:admin.pembayaran.verify')
        ->name('verifikasi-pembayaran.proses');
    Route::post('/verifikasi-pembayaran/{pendaftaran}/tunai', [AdminDashboardController::class, 'terimaTunaiLangsung'])
        ->middleware('permission:admin.pembayaran.verify')
        ->name('verifikasi-pembayaran.tunai');
    Route::get('/waiting-list', [AdminDashboardController::class, 'waitingList'])
        ->middleware('permission:admin.waiting-list.manage')
        ->name('waiting-list');
    Route::post('/waiting-list/{pendaftaran}/kirim-ulang-dp', [AdminDashboardController::class, 'kirimUlangNotifikasiDp'])
        ->middleware('permission:admin.waiting-list.manage')
        ->name('waiting-list.kirim-ulang-dp');
    Route::get('/data-kelas', [AdminDashboardController::class, 'dataKelas'])
        ->middleware('permission:admin.kelas.manage')
        ->name('data-kelas');
    Route::post('/data-kelas', [AdminDashboardController::class, 'storeKelas'])
        ->middleware('permission:admin.kelas.manage')
        ->name('data-kelas.store');
    Route::get('/proses-saw', [AdminDashboardController::class, 'prosesSaw'])
        ->middleware('permission:admin.saw.execute')
        ->name('proses-saw');
    Route::post('/proses-saw/hitung', [AdminDashboardController::class, 'hitungSaw'])
        ->middleware('permission:admin.saw.execute')
        ->name('proses-saw.hitung');
    Route::get('/penempatan-siswa', [AdminDashboardController::class, 'penempatanSiswa'])
        ->middleware('permission:admin.penempatan.execute')
        ->name('penempatan-siswa');
    Route::post('/penempatan-siswa/{waitingList}', [AdminDashboardController::class, 'prosesPenempatan'])
        ->middleware('permission:admin.penempatan.execute')
        ->name('penempatan-siswa.proses');
    Route::get('/riwayat-whatsapp', [AdminDashboardController::class, 'riwayatWhatsapp'])
        ->middleware('permission:admin.penempatan.execute')
        ->name('riwayat-whatsapp');
    Route::post('/riwayat-whatsapp/{notification}/retry', [AdminDashboardController::class, 'retryWhatsapp'])
        ->middleware('permission:admin.penempatan.execute')
        ->name('riwayat-whatsapp.retry');
});

/*
|--------------------------------------------------------------------------
| Halaman Owner (RBAC: role Owner + permission granular)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])
        ->middleware('permission:owner.dashboard.view')
        ->name('dashboard');
    Route::get('/tes-penempatan', [OwnerDashboardController::class, 'tesPenempatan'])
        ->middleware('permission:owner.tes-penempatan.evaluate')
        ->name('tes-penempatan');
    Route::post('/tes-penempatan/{pendaftaran}', [OwnerDashboardController::class, 'simpanEvaluasiTesPenempatan'])
        ->middleware('permission:owner.tes-penempatan.evaluate')
        ->name('tes-penempatan.simpan');
    Route::post('/penempatan/{pendaftaran}', [OwnerDashboardController::class, 'tetapkanPenempatan'])
        ->middleware('permission:owner.penawaran.manage')
        ->name('penempatan.tetapkan');
    Route::post('/penawaran/{pendaftaran}', [OwnerDashboardController::class, 'kirimPenawaranPertama'])
        ->middleware('permission:owner.penawaran.manage')
        ->name('penawaran.kirim');
    Route::post('/penawaran/{offer}/batalkan', [OwnerDashboardController::class, 'batalkanPenawaran'])
        ->middleware('permission:owner.penawaran.manage')
        ->name('penawaran.batalkan');
    Route::post('/kelas/buka-baru', [OwnerDashboardController::class, 'storeKelasBaru'])
        ->middleware('permission:owner.kelas.open')
        ->name('kelas.store');
    Route::post('/kelas/buka-kelompok', [OwnerDashboardController::class, 'bukaKelompokKelas'])
        ->middleware('permission:owner.kelas.open')
        ->name('kelas.buka-kelompok');
    Route::post('/kelas/{kelas}/buka-penerimaan', [OwnerDashboardController::class, 'bukaPenerimaanKelas'])
        ->middleware('permission:owner.kelas.open')
        ->name('kelas.reopen');
    Route::get('/pengajuan-jadwal/{offer}', [OwnerDashboardController::class, 'detailPengajuanJadwal'])
        ->middleware('permission:owner.penawaran.manage')
        ->name('pengajuan-jadwal.detail');
    Route::post('/pengajuan-jadwal/{offer}/tawarkan-ulang', [OwnerDashboardController::class, 'kirimPenawaranJadwalBaru'])
        ->middleware('permission:owner.penawaran.manage')
        ->name('pengajuan-jadwal.kirim-baru');
    Route::get('/kelola-admin', [AccountSettingsController::class, 'ownerAdminAccounts'])
        ->middleware('permission:owner.admin-account.manage')
        ->name('admins.index');
    Route::post('/kelola-admin', [AccountSettingsController::class, 'storeAdmin'])
        ->middleware('permission:owner.admin-account.manage')
        ->name('admins.store');
    Route::post('/kelola-admin/{admin}/email', [AccountSettingsController::class, 'updateAdminEmail'])
        ->middleware('permission:owner.admin-account.manage')
        ->name('admins.email.update');
    Route::post('/kelola-admin/{admin}/status', [AccountSettingsController::class, 'toggleAdminStatus'])
        ->middleware('permission:owner.admin-account.manage')
        ->name('admins.status.toggle');
    Route::delete('/kelola-admin/{admin}', [AccountSettingsController::class, 'destroyAdmin'])
        ->middleware('permission:owner.admin-account.manage')
        ->name('admins.destroy');
    Route::get('/monitoring', [OwnerDashboardController::class, 'monitoring'])
        ->middleware('permission:owner.monitoring.view')
        ->name('monitoring');
    Route::get('/aturan', [OwnerDashboardController::class, 'aturan'])
        ->middleware('permission:owner.aturan.manage')
        ->name('aturan');
    Route::post('/aturan', [OwnerDashboardController::class, 'simpanAturan'])
        ->middleware('permission:owner.aturan.manage')
        ->name('aturan.save');
    Route::post('/aturan/tes-penempatan', [OwnerDashboardController::class, 'simpanTesPenempatanLangsung'])
        ->middleware('permission:owner.tes-penempatan.evaluate')
        ->name('aturan.tes.store');
    Route::post('/aturan/tes-penempatan/{pendaftaran}', [OwnerDashboardController::class, 'simpanTesPenempatan'])
        ->middleware('permission:owner.tes-penempatan.evaluate')
        ->name('aturan.tes.save');
    Route::get('/evaluasi', [OwnerDashboardController::class, 'evaluasi'])
        ->middleware('permission:owner.aturan.manage')
        ->name('evaluasi');
    Route::post('/evaluasi/hitung', [OwnerDashboardController::class, 'jalankanEvaluasi'])
        ->middleware('permission:owner.aturan.manage')
        ->name('evaluasi.run');
    Route::get('/pengaturan-qris', [OwnerDashboardController::class, 'pengaturanQris'])
        ->middleware('permission:owner.qris.manage')
        ->name('pengaturan-qris');
    Route::post('/pengaturan-qris', [OwnerDashboardController::class, 'uploadQris'])
        ->middleware('permission:owner.qris.manage')
        ->name('pengaturan-qris.upload');
    Route::post('/pengaturan-qris/toggle', [OwnerDashboardController::class, 'toggleQris'])
        ->middleware('permission:owner.qris.manage')
        ->name('pengaturan-qris.toggle');
    Route::get('/laporan', [OwnerDashboardController::class, 'laporan'])
        ->middleware('permission:owner.laporan.view')
        ->name('laporan');
});
