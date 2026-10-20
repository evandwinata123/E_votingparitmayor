<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilVotingController;
use App\Http\Controllers\KandidatController;
use App\Http\Controllers\KelolaAdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PemilihanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WargaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Authentication -------------------------------------------------------------

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Role-protected dashboards --------------------------------------------------

Route::middleware('auth')->group(function () {
    Route::get('/superadmin/dashboard', [DashboardController::class, 'superAdmin'])
        ->name('superadmin.dashboard')
        ->middleware('role:superadmin');

    Route::middleware('role:superadmin')->group(function () {
        Route::get('/superadmin/profile', [ProfileController::class, 'show'])
            ->name('superadmin.profile');
        Route::put('/superadmin/profile', [ProfileController::class, 'update'])
            ->name('superadmin.profile.update');
        Route::delete('/superadmin/profile/foto', [ProfileController::class, 'destroyFoto'])
            ->name('superadmin.profile.foto.destroy');
        Route::put('/superadmin/profile/password', [ProfileController::class, 'updatePassword'])
            ->name('superadmin.profile.password');

        // Kelola akun Admin (khusus Super Admin)
        Route::get('/superadmin/kelola-admin', [KelolaAdminController::class, 'index'])
            ->name('superadmin.kelola-admin');
        Route::get('/superadmin/kelola-admin/tambah', [KelolaAdminController::class, 'create'])
            ->name('superadmin.kelola-admin.create');
        Route::post('/superadmin/kelola-admin', [KelolaAdminController::class, 'store'])
            ->name('superadmin.kelola-admin.store');
        Route::get('/superadmin/kelola-admin/{admin}/edit', [KelolaAdminController::class, 'edit'])
            ->name('superadmin.kelola-admin.edit');
        Route::put('/superadmin/kelola-admin/{admin}', [KelolaAdminController::class, 'update'])
            ->name('superadmin.kelola-admin.update');
        Route::delete('/superadmin/kelola-admin/{admin}', [KelolaAdminController::class, 'destroy'])
            ->name('superadmin.kelola-admin.destroy');
        Route::post('/superadmin/kelola-admin/{admin}/reset-password', [KelolaAdminController::class, 'resetPassword'])
            ->name('superadmin.kelola-admin.reset-password');

        // Verifikasi DPT (placeholder — halaman menyusul bila dibutuhkan)
        Route::get('/superadmin/verifikasi', fn () => redirect()->route('admin.kelola-warga', ['verifikasi' => 'belum']))
            ->name('superadmin.verifikasi');
    });

    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard')
        ->middleware('role:admin');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/profile', [ProfileController::class, 'show'])
            ->name('admin.profile');
        Route::put('/admin/profile', [ProfileController::class, 'update'])
            ->name('admin.profile.update');
        Route::delete('/admin/profile/foto', [ProfileController::class, 'destroyFoto'])
            ->name('admin.profile.foto.destroy');
        Route::put('/admin/profile/password', [ProfileController::class, 'updatePassword'])
            ->name('admin.profile.password');
    });

    Route::get('/warga/dashboard', [DashboardController::class, 'warga'])
        ->name('warga.dashboard')
        ->middleware('role:warga');

    Route::post('/warga/vote', [DashboardController::class, 'coblosWarga'])
        ->name('warga.vote')
        ->middleware('role:warga');

    Route::get('/warga/voting', fn () => redirect()->route('warga.dashboard', ['tab' => 'voting']))
        ->name('warga.voting')
        ->middleware('role:warga');

    Route::get('/warga/bukti-voting', fn () => redirect()->route('warga.dashboard', ['tab' => 'bukti']))
        ->name('warga.bukti-voting')
        ->middleware('role:warga');

    Route::get('/warga/hasil-voting', fn () => redirect()->route('warga.dashboard', ['tab' => 'hasil']))
        ->name('warga.hasil-voting')
        ->middleware('role:warga');

    Route::get('/warga/hasil-data', [DashboardController::class, 'hasilData'])
        ->name('warga.hasil-data')
        ->middleware('role:warga');

    // Admin & Super Admin shared endpoints -----------------------------------
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::get('/admin/dashboard/stats', [DashboardController::class, 'stats'])
            ->name('admin.dashboard.stats');

        // Log Aktivitas: lihat semua + hapus semua (dari card dashboard)
        Route::get('/admin/log-aktivitas', [ActivityLogController::class, 'index'])
            ->name('admin.activity-logs');
        Route::delete('/admin/log-aktivitas', [ActivityLogController::class, 'destroyAll'])
            ->name('admin.activity-logs.destroy');

        Route::get('/admin/dashboard/cek-nik', [DashboardController::class, 'cekNik'])
            ->name('admin.dashboard.cek-nik');

        Route::post('/admin/dashboard/sesi', [DashboardController::class, 'updateSesi'])
            ->name('admin.dashboard.sesi');

        // Manajemen Data Warga (DPT)
        Route::get('/admin/kelola-warga', [WargaController::class, 'index'])
            ->name('admin.kelola-warga');
        Route::post('/admin/kelola-warga', [WargaController::class, 'store'])
            ->name('admin.kelola-warga.store');
        Route::get('/admin/kelola-warga/export', [WargaController::class, 'export'])
            ->name('admin.kelola-warga.export');
        Route::post('/admin/kelola-warga/bulk', [WargaController::class, 'bulkAction'])
            ->name('admin.kelola-warga.bulk');
        Route::put('/admin/kelola-warga/{user}', [WargaController::class, 'update'])
            ->name('admin.kelola-warga.update');
        Route::delete('/admin/kelola-warga/{user}', [WargaController::class, 'destroy'])
            ->name('admin.kelola-warga.destroy');
        Route::post('/admin/kelola-warga/{user}/toggle-verifikasi', [WargaController::class, 'toggleVerifikasi'])
            ->name('admin.kelola-warga.toggle-verifikasi');
        Route::post('/admin/kelola-warga/{user}/reset-password', [WargaController::class, 'resetPassword'])
            ->name('admin.kelola-warga.reset-password');
        Route::post('/admin/kelola-warga/{user}/reset-vote', [WargaController::class, 'resetVote'])
            ->name('admin.kelola-warga.reset-vote');

        // Manajemen Pasangan Calon (Kandidat)
        Route::get('/admin/kelola-calon', [KandidatController::class, 'index'])
            ->name('admin.kelola-calon');
        Route::post('/admin/kelola-calon', [KandidatController::class, 'store'])
            ->name('admin.kelola-calon.store');
        Route::put('/admin/kelola-calon/{kandidat}', [KandidatController::class, 'update'])
            ->name('admin.kelola-calon.update');
        Route::delete('/admin/kelola-calon/{kandidat}', [KandidatController::class, 'destroy'])
            ->name('admin.kelola-calon.destroy');

        // Hasil Perhitungan Suara & Rekapitulasi (Hasil Voting)
        Route::get('/admin/hasil-voting', [HasilVotingController::class, 'index'])
            ->name('admin.hasil-voting');
        Route::get('/admin/hasil-voting/data', [HasilVotingController::class, 'data'])
            ->name('admin.hasil-voting.data');
        Route::get('/admin/hasil-voting/export', [HasilVotingController::class, 'export'])
            ->name('admin.hasil-voting.export');

        // Pengaturan Sesi & Jadwal Pemilihan (Kelola Pemilihan)
        Route::get('/admin/kelola-pemilihan', [PemilihanController::class, 'index'])
            ->name('admin.kelola-pemilihan');
        Route::post('/admin/kelola-pemilihan/update-jadwal', [PemilihanController::class, 'updateJadwal'])
            ->name('admin.kelola-pemilihan.update-jadwal');
        Route::post('/admin/kelola-pemilihan/force-action', [PemilihanController::class, 'forceAction'])
            ->name('admin.kelola-pemilihan.force-action');
        Route::post('/admin/kelola-pemilihan/extend-time', [PemilihanController::class, 'extendTime'])
            ->name('admin.kelola-pemilihan.extend-time');
        Route::get('/admin/kelola-pemilihan/status', [PemilihanController::class, 'status'])
            ->name('admin.kelola-pemilihan.status');
        Route::get('/admin/kelola-pemilihan/sesi-status', [PemilihanController::class, 'sesiStatuses'])
            ->name('admin.kelola-pemilihan.sesi.statuses');
        Route::post('/admin/kelola-pemilihan/clear-logs', [PemilihanController::class, 'clearLogs'])
            ->name('admin.kelola-pemilihan.clear-logs');

        // Sesi Pemilihan Multi-Wilayah (CRUD)
        Route::post('/admin/kelola-pemilihan/sesi', [PemilihanController::class, 'storeSesi'])
            ->name('admin.kelola-pemilihan.sesi.store');
        Route::put('/admin/kelola-pemilihan/sesi/{sesi}', [PemilihanController::class, 'updateSesi'])
            ->name('admin.kelola-pemilihan.sesi.update');
        Route::delete('/admin/kelola-pemilihan/sesi/{sesi}', [PemilihanController::class, 'destroySesi'])
            ->name('admin.kelola-pemilihan.sesi.destroy');
        Route::post('/admin/kelola-pemilihan/sesi/{sesi}/selesai', [PemilihanController::class, 'finishSesi'])
            ->name('admin.kelola-pemilihan.sesi.finish');
        Route::post('/admin/kelola-pemilihan/sesi/{sesi}/buka', [PemilihanController::class, 'openSesi'])
            ->name('admin.kelola-pemilihan.sesi.open');
        Route::post('/admin/kelola-pemilihan/sesi/{sesi}/kunci', [PemilihanController::class, 'lockSesi'])
            ->name('admin.kelola-pemilihan.sesi.lock');
        Route::post('/admin/kelola-pemilihan/sesi/{sesi}/perpanjang', [PemilihanController::class, 'extendSesi'])
            ->name('admin.kelola-pemilihan.sesi.extend');
    });
});
