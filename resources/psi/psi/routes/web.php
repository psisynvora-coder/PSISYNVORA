<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - IEC (International English Course)
|--------------------------------------------------------------------------
*/

// --- 1. Halaman Publik ---
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/informasi-kelas', [PublicController::class, 'courses'])->name('courses');
Route::get('/tentang-kami', [PublicController::class, 'about'])->name('about');

// --- 2. Pendaftaran Calon Siswa (Waiting List) ---
Route::get('/daftar', [RegistrationController::class, 'showRegistrationForm'])->name('register');
Route::post('/daftar', [RegistrationController::class, 'storeRegistration'])->name('register.store');

// --- 3. Autentikasi & Sesi ---
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --- 4. Portal Siswa (Role: Siswa) ---
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/dashboard', [SiswaController::class, 'dashboard'])->name('dashboard');
    Route::get('/status-pendaftaran', [SiswaController::class, 'registrationStatus'])->name('registration-status');
    Route::post('/status-pendaftaran/konfirmasi', [SiswaController::class, 'confirmRegistrationStatus'])->name('registration-status.confirm');
    Route::get('/informasi-kelas', [SiswaController::class, 'courses'])->name('courses');
    Route::get('/status-waiting-list', [SiswaController::class, 'waitingList'])->name('waiting-list');
    Route::get('/posisi-antrean', [SiswaController::class, 'queuePosition'])->name('queue-position');
    Route::get('/konfirmasi', [SiswaController::class, 'confirmation'])->name('confirmation');
    Route::post('/konfirmasi', [SiswaController::class, 'saveConfirmation'])->name('confirmation.store');
    Route::get('/notifikasi', [SiswaController::class, 'notifications'])->name('notifications');
    Route::post('/notifikasi/{id}/baca', [SiswaController::class, 'markNotificationRead'])->name('notifications.read');
});

// --- 5. Portal Admin (Role: Admin) ---
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/calon-siswa', [AdminController::class, 'candidateStudents'])->name('candidate-students.index');
    Route::post('/calon-siswa/{id}/reset-password', [AdminController::class, 'resetStudentPassword'])->name('candidate-students.reset-password');
    Route::get('/akun-siswa', [AdminController::class, 'studentAccounts'])->name('student-accounts.index');
    Route::post('/akun-siswa/{id}/reset-password', [AdminController::class, 'resetStudentPassword'])->name('student-accounts.reset-password');
    Route::get('/waiting-list', [AdminController::class, 'waitingLists'])->name('waiting-lists.index');
    Route::get('/waiting-list/export', [AdminController::class, 'exportWaitingList'])->name('waiting-lists.export');
    Route::get('/data-kelas', [AdminController::class, 'classGroups'])->name('class-groups.index');
    Route::get('/proses-saw', [AdminController::class, 'saw'])->name('saw.index');
    Route::post('/proses-saw/hitung', [AdminController::class, 'calculateSaw'])->name('saw.calculate');
    Route::get('/penempatan-siswa', [AdminController::class, 'placements'])->name('placements.index');
    Route::post('/penempatan-siswa/simpan', [AdminController::class, 'storePlacement'])->name('placements.store');
    Route::post('/data-kelas/{classGroup}/start-date', [AdminController::class, 'updateClassGroupStartDate'])->name('class-groups.update-start-date');
});

// --- 6. Portal Owner (Role: Owner) ---
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('/tes-penempatan', [OwnerController::class, 'placementTests'])->name('placement-tests.index');
    Route::post('/tes-penempatan/{candidateStudent}/jadwalkan', [OwnerController::class, 'schedulePlacementTest'])->name('placement-tests.schedule');
    Route::post('/tes-penempatan/{candidateStudent}/nilai', [OwnerController::class, 'assessPlacementTest'])->name('placement-tests.assess');
    Route::get('/monitoring', [OwnerController::class, 'monitoring'])->name('monitoring');
    Route::get('/aturan-pembukaan-kelas', [OwnerController::class, 'rules'])->name('rules');
    Route::post('/aturan-pembukaan-kelas', [OwnerController::class, 'updateRules'])->name('rules.update');
    Route::get('/evaluasi-pembukaan-kelas', [OwnerController::class, 'evaluations'])->name('evaluations');
    Route::post('/evaluasi-pembukaan-kelas/proses', [OwnerController::class, 'evaluateOpening'])->name('evaluations.process');
    Route::get('/laporan', [OwnerController::class, 'reports'])->name('reports');
});
