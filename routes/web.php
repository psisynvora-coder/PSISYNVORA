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
Route::get('/qris/gambar', [AdminDashboardController::class, 'tampilkanGambarQris'])->middleware('auth')->name('qris.gambar');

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
Route::middleware(['auth'])->prefix('akun')->name('account.')->group(function () {
    Route::get('/pengaturan', [AccountSettingsController::class, 'show'])->name('settings');
    Route::post('/pengaturan/email', [AccountSettingsController::class, 'updateEmail'])->name('settings.email.update');
    Route::post('/pengaturan/email/kirim-ulang', [AccountSettingsController::class, 'resendVerification'])
        ->middleware('throttle:5,1')
        ->name('settings.email.resend');
    Route::post('/pengaturan/whatsapp', [AccountSettingsController::class, 'updateWhatsapp'])->name('settings.whatsapp.update');
});

/*
|--------------------------------------------------------------------------
| Halaman Siswa (RBAC: role Siswa)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');
    Route::get('/informasi-kelas', [SiswaDashboardController::class, 'informasiKelas'])->name('informasi-kelas');
    Route::get('/penawaran-jadwal', [SiswaDashboardController::class, 'penawaranJadwal'])->name('penawaran-jadwal');
    Route::post('/penawaran-jadwal/pilih-jadwal', [SiswaDashboardController::class, 'pilihJadwalMandiri'])->name('penawaran-jadwal.pilih');
    Route::post('/penawaran-jadwal/konfirmasi-pembukaan', [SiswaDashboardController::class, 'konfirmasiPembukaanKelas'])->name('penawaran-jadwal.konfirmasi-pembukaan');
    Route::post('/penawaran-jadwal/{offer}/terima', [SiswaDashboardController::class, 'terimaPenawaranJadwal'])->name('penawaran-jadwal.terima');
    Route::post('/penawaran-jadwal/{offer}/tolak', [SiswaDashboardController::class, 'tolakPenawaranJadwal'])->name('penawaran-jadwal.tolak');
    Route::post('/penawaran-jadwal/daftar-ulang', [SiswaDashboardController::class, 'daftarUlang'])->name('penawaran-jadwal.daftar-ulang');
    Route::post('/daftar-ulang', [SiswaDashboardController::class, 'daftarUlang'])->name('daftar-ulang');
    Route::get('/pembayaran', [SiswaDashboardController::class, 'pembayaran'])->name('pembayaran');
    Route::post('/pembayaran/metode', [SiswaDashboardController::class, 'selectMetodePembayaran'])->name('pembayaran.metode');
    Route::post('/pembayaran', [SiswaDashboardController::class, 'submitPembayaran'])->name('pembayaran.submit');
    Route::get('/pembayaran/bukti', [SiswaDashboardController::class, 'lihatBuktiPembayaran'])->name('pembayaran.bukti');
    Route::get('/status-waiting-list', [SiswaDashboardController::class, 'statusWaitingList'])->name('status-waiting-list');
    Route::get('/posisi-antrean', [SiswaDashboardController::class, 'posisiAntrean'])->name('posisi-antrean');
    Route::get('/konfirmasi', [SiswaDashboardController::class, 'konfirmasi'])->name('konfirmasi');
    Route::post('/konfirmasi', [SiswaDashboardController::class, 'submitKonfirmasi'])->name('konfirmasi.submit');
    Route::get('/notifikasi', [SiswaDashboardController::class, 'notifikasi'])->name('notifikasi');
    Route::post('/notifikasi/{id}/baca', [SiswaDashboardController::class, 'markNotifikasiRead'])->name('notifikasi.baca');
    Route::post('/notifikasi/whatsapp-consent', [SiswaDashboardController::class, 'updateWhatsappConsent'])->name('notifikasi.whatsapp-consent');
    Route::get('/chat-owner', [SiswaDashboardController::class, 'chatOwner'])->name('chat.index');
    Route::post('/chat-owner', [SiswaDashboardController::class, 'kirimChatOwner'])->name('chat.send');
});

/*
|--------------------------------------------------------------------------
| Halaman Admin (RBAC: role Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/calon-siswa', [AdminDashboardController::class, 'calonSiswa'])->name('calon-siswa');
    Route::get('/verifikasi-pembayaran', [AdminDashboardController::class, 'verifikasiPembayaran'])->name('verifikasi-pembayaran');
    Route::get('/verifikasi-pembayaran/{pendaftaran}/bukti', [AdminDashboardController::class, 'lihatBuktiPembayaran'])->name('verifikasi-pembayaran.bukti');
    Route::get('/verifikasi-pembayaran/transaksi/{transaksi}/bukti', [AdminDashboardController::class, 'lihatBuktiTransaksi'])->name('verifikasi-pembayaran.transaksi.bukti');
    Route::post('/verifikasi-pembayaran/{pendaftaran}', [AdminDashboardController::class, 'prosesVerifikasiPembayaran'])->name('verifikasi-pembayaran.proses');
    Route::post('/verifikasi-pembayaran/{pendaftaran}/tunai', [AdminDashboardController::class, 'catatPembayaranTunai'])->name('verifikasi-pembayaran.tunai');
    Route::get('/pengaturan-qris', [AdminDashboardController::class, 'pengaturanQris'])->middleware('owner.qris')->name('pengaturan-qris');
    Route::post('/pengaturan-qris', [AdminDashboardController::class, 'uploadQris'])->name('pengaturan-qris.upload');
    Route::post('/pengaturan-qris/toggle', [AdminDashboardController::class, 'toggleQris'])->name('pengaturan-qris.toggle');
    Route::get('/waiting-list', [AdminDashboardController::class, 'waitingList'])->name('waiting-list');
    Route::post('/waiting-list/{pendaftaran}/kirim-ulang-dp', [AdminDashboardController::class, 'kirimUlangNotifikasiDp'])->name('waiting-list.kirim-ulang-dp');
    Route::get('/data-kelas', [AdminDashboardController::class, 'dataKelas'])->name('data-kelas');
    Route::post('/data-kelas', [AdminDashboardController::class, 'storeKelas'])->name('data-kelas.store');
    Route::get('/proses-saw', [AdminDashboardController::class, 'prosesSaw'])->name('proses-saw');
    Route::post('/proses-saw/hitung', [AdminDashboardController::class, 'hitungSaw'])->name('proses-saw.hitung');
    Route::get('/penempatan-siswa', [AdminDashboardController::class, 'penempatanSiswa'])->name('penempatan-siswa');
    Route::post('/penempatan-siswa/{waitingList}', [AdminDashboardController::class, 'prosesPenempatan'])->name('penempatan-siswa.proses');
    Route::get('/riwayat-whatsapp', [AdminDashboardController::class, 'riwayatWhatsapp'])->name('riwayat-whatsapp');
    Route::post('/riwayat-whatsapp/{notification}/retry', [AdminDashboardController::class, 'retryWhatsapp'])->name('riwayat-whatsapp.retry');
});

/*
|--------------------------------------------------------------------------
| Halaman Owner (RBAC: role Owner)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:Owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tes-penempatan', [OwnerDashboardController::class, 'tesPenempatan'])->name('tes-penempatan');
    Route::post('/tes-penempatan/{pendaftaran}/jadwal-tes', [OwnerDashboardController::class, 'simpanJadwalTesPenempatan'])->name('tes-penempatan.jadwal-tes');
    Route::post('/tes-penempatan/{pendaftaran}', [OwnerDashboardController::class, 'simpanEvaluasiTesPenempatan'])->name('tes-penempatan.simpan');
    Route::post('/tes-penempatan/{pendaftaran}/kirim-penawaran', [OwnerDashboardController::class, 'kirimPenawaranDariTes'])->name('tes-penempatan.kirim-penawaran');
    Route::post('/penempatan/{pendaftaran}', [OwnerDashboardController::class, 'tetapkanPenempatan'])->name('penempatan.tetapkan');
    Route::post('/penawaran/{pendaftaran}', [OwnerDashboardController::class, 'kirimPenawaranPertama'])->name('penawaran.kirim');
    Route::post('/penawaran/{pendaftaran}/preview-wa', [OwnerDashboardController::class, 'previewPenawaranWa'])->name('penawaran.preview-wa');
    Route::post('/penawaran/{offer}/batalkan', [OwnerDashboardController::class, 'batalkanPenawaran'])->name('penawaran.batalkan');
    Route::get('/chat/{siswa}', [OwnerDashboardController::class, 'getChatSiswa'])->name('chat.show');
    Route::post('/chat/{siswa}', [OwnerDashboardController::class, 'kirimChatSiswa'])->name('chat.send');
    Route::post('/kelas/buka-baru', [OwnerDashboardController::class, 'storeKelasBaru'])->name('kelas.store');
    Route::post('/kelas/buka-kelompok', [OwnerDashboardController::class, 'bukaKelompokKelas'])->name('kelas.buka-kelompok');
    Route::post('/kelas/buka-periode-konfirmasi', [OwnerDashboardController::class, 'bukaPeriodeKonfirmasi'])->name('kelas.buka-periode-konfirmasi');
    Route::post('/kelas/periode/{periode}/perpanjang', [OwnerDashboardController::class, 'perpanjangPeriodeKonfirmasi'])->name('kelas.perpanjang-periode');
    Route::post('/kelas/{kelas}/buka-penerimaan', [OwnerDashboardController::class, 'bukaPenerimaanKelas'])->name('kelas.reopen');
    Route::post('/kelas/{kelas}/tetapkan-jenjang', [OwnerDashboardController::class, 'tetapkanJenjangKelasLama'])->name('kelas.tetapkan-jenjang');
    Route::get('/pengajuan-jadwal/{offer}', [OwnerDashboardController::class, 'detailPengajuanJadwal'])->name('pengajuan-jadwal.detail');
    Route::post('/pengajuan-jadwal/{offer}/tawarkan-ulang', [OwnerDashboardController::class, 'kirimPenawaranJadwalBaru'])->name('pengajuan-jadwal.kirim-baru');
    Route::post('/whatsapp/{notification}/retry', [OwnerDashboardController::class, 'retryWhatsapp'])->name('whatsapp.retry');
    Route::get('/kelola-admin', [AccountSettingsController::class, 'ownerAdminAccounts'])->name('admins.index');
    Route::post('/kelola-admin', [AccountSettingsController::class, 'storeAdmin'])->name('admins.store');
    Route::post('/kelola-admin/{admin}/email', [AccountSettingsController::class, 'updateAdminEmail'])->name('admins.email.update');
    Route::post('/kelola-admin/{admin}/status', [AccountSettingsController::class, 'toggleAdminStatus'])->name('admins.status.toggle');
    Route::delete('/kelola-admin/{admin}', [AccountSettingsController::class, 'destroyAdmin'])->name('admins.destroy');
    Route::get('/monitoring', [OwnerDashboardController::class, 'monitoring'])->name('monitoring');
    Route::post('/monitoring/{kelas}', [OwnerDashboardController::class, 'perbaruiMonitoring'])->name('monitoring.update');
    Route::get('/aturan', [OwnerDashboardController::class, 'aturan'])->name('aturan');
    Route::post('/aturan', [OwnerDashboardController::class, 'simpanAturan'])->name('aturan.save');
    Route::post('/aturan/tes-penempatan', [OwnerDashboardController::class, 'simpanTesPenempatanLangsung'])->name('aturan.tes.store');
    Route::post('/aturan/tes-penempatan/{pendaftaran}', [OwnerDashboardController::class, 'simpanTesPenempatan'])->name('aturan.tes.save');
    Route::get('/evaluasi', [OwnerDashboardController::class, 'evaluasi'])->name('evaluasi');
    Route::post('/evaluasi/hitung', [OwnerDashboardController::class, 'jalankanEvaluasi'])->name('evaluasi.run');
    Route::get('/laporan', [OwnerDashboardController::class, 'laporan'])->name('laporan');

    // Wewenang Keuangan & Verifikasi Pembayaran (Eksklusif Owner)
    Route::get('/verifikasi-pembayaran', [OwnerDashboardController::class, 'verifikasiPembayaran'])->name('verifikasi-pembayaran');
    Route::post('/verifikasi-pembayaran/{pendaftaran}', [OwnerDashboardController::class, 'prosesVerifikasiPembayaran'])->name('verifikasi-pembayaran.proses');
    Route::get('/verifikasi-pembayaran/{pendaftaran}/bukti', [OwnerDashboardController::class, 'lihatBuktiPembayaran'])->name('verifikasi-pembayaran.bukti');
    Route::get('/verifikasi-pembayaran/transaksi/{transaksi}/bukti', [OwnerDashboardController::class, 'lihatBuktiTransaksi'])->name('verifikasi-pembayaran.transaksi.bukti');
    Route::get('/keuangan/rekening', [OwnerDashboardController::class, 'kelolaRekening'])->name('keuangan.rekening');
    Route::post('/keuangan/rekening', [OwnerDashboardController::class, 'simpanRekening'])->name('keuangan.rekening.simpan');
    Route::get('/keuangan/riwayat', [OwnerDashboardController::class, 'riwayatKeuangan'])->name('keuangan.riwayat');
    Route::post('/pengaturan-qris', [OwnerDashboardController::class, 'uploadQris'])->name('pengaturan-qris.upload');
    Route::post('/pengaturan-qris/toggle', [OwnerDashboardController::class, 'toggleQris'])->name('pengaturan-qris.toggle');
});

// Pengaturan QRIS (RBAC khusus Owner; Admin yang mengakses URL langsung diarahkan kembali ke Dashboard Admin)
Route::middleware(['auth', 'owner.qris'])
    ->get('/owner/pengaturan-qris', [OwnerDashboardController::class, 'pengaturanQris'])
    ->name('owner.pengaturan-qris');
