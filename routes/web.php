<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LabDataController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {

    // Arahkan ke dashboard sesuai role
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->role->homeRoute());
    })->name('dashboard');

    // Pelaku usaha kuliner
    Route::middleware('role:pelaku_usaha')->prefix('usaha')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'usahaDashboard'])->name('usaha.dashboard');
    });

    // Dashboard bersama Teknisi dan Teknisi Operasional
    Route::middleware('role:teknisi,teknisi_operasional')->prefix('teknisi')->group(function () {
        Route::view('/dashboard', 'teknisi.dashboard')->name('teknisi.dashboard');
    });

    // Fitur khusus Teknisi (WAT-2)
    Route::middleware('role:teknisi')->prefix('teknisi')->group(function () {
        Route::view('/sensor', 'teknisi.halaman', [
            'judul' => 'Pemantauan Kinerja Sensor',
            'deskripsi' => 'Pantau kinerja dan kondisi sensor di lapangan.',
        ])->name('teknisi.sensor');

        Route::view('/pengolahan', 'teknisi.halaman', [
            'judul' => 'Proses Pengolahan Limbah',
            'deskripsi' => 'Kelola proses pengolahan limbah cair.',
        ])->name('teknisi.pengolahan');

        Route::view('/perawatan', 'teknisi.halaman', [
            'judul' => 'Tindakan Perawatan',
            'deskripsi' => 'Catat dan lakukan tindakan perawatan perangkat dan instalasi.',
        ])->name('teknisi.perawatan');
    });

    // Pengawas kawasan
    Route::middleware('role:pengawas_kawasan')->prefix('pengawas')->group(function () {
        Route::view('/dashboard', 'pengawas.dashboard')->name('pengawas.dashboard');
    });

    Route::middleware('role:teknisi')->group(function () {
        Route::get('/lab-data', [LabDataController::class, 'index'])->name('lab-data.index');
        Route::get('/lab-data/create', [LabDataController::class, 'create'])->name('lab-data.create');
        Route::post('/lab-data', [LabDataController::class, 'store'])->name('lab-data.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
