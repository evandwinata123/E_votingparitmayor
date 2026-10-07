<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KandidatController;
use App\Http\Controllers\LoginController;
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

    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard')
        ->middleware('role:admin');

    Route::get('/warga/dashboard', [DashboardController::class, 'warga'])
        ->name('warga.dashboard')
        ->middleware('role:warga');

    // Admin & Super Admin shared endpoints -----------------------------------
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::get('/admin/dashboard/stats', [DashboardController::class, 'stats'])
            ->name('admin.dashboard.stats');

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

        // Manajemen Pasangan Calon (Kandidat)
        Route::get('/admin/kelola-calon', [KandidatController::class, 'index'])
            ->name('admin.kelola-calon');
        Route::post('/admin/kelola-calon', [KandidatController::class, 'store'])
            ->name('admin.kelola-calon.store');
        Route::put('/admin/kelola-calon/{kandidat}', [KandidatController::class, 'update'])
            ->name('admin.kelola-calon.update');
        Route::delete('/admin/kelola-calon/{kandidat}', [KandidatController::class, 'destroy'])
            ->name('admin.kelola-calon.destroy');
    });
});
