<?php

use App\Http\Controllers\BusinessLetterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LabDataController;
use App\Http\Controllers\LabDataScheduleController;
use App\Http\Controllers\MaintenanceLogController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SensorDataController;
use App\Http\Controllers\Teknisi\AreaController;
use App\Http\Controllers\Teknisi\BakController;
use App\Http\Controllers\Teknisi\BusinessController;
use App\Http\Controllers\Teknisi\DeviceInventoryController;
use App\Http\Controllers\Teknisi\MasterDataController;
use App\Http\Controllers\Teknisi\RepairScheduleController;
use App\Http\Controllers\Teknisi\SensorHistoryController;
use App\Http\Controllers\Usaha\ComplianceReportController;
use App\Http\Controllers\Usaha\PanduanController;
use App\Http\Controllers\Usaha\RepairApprovalController;
use App\Http\Controllers\WarningLetterController;
use App\Http\Controllers\WaterQualityController;
use App\Models\Tank;
use App\Support\RoutePath;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {

    // Arahkan ke dashboard sesuai role
    Route::get(RoutePath::DASHBOARD, function () {
        return redirect()->route(auth()->user()->role->homeRoute());
    })->name('dashboard');

    // Pelaku usaha kuliner
    Route::middleware('role:pelaku_usaha')->prefix('usaha')->group(function () {
        Route::get(RoutePath::DASHBOARD, [DashboardController::class, 'usahaDashboard'])->name('usaha.dashboard');
        Route::get(RoutePath::JADWAL_PEMBERSIHAN, [MaintenanceScheduleController::class, 'businessIndex'])->name('usaha.jadwal-pembersihan.index');
        Route::get(RoutePath::JADWAL_DATA_LAB, [LabDataScheduleController::class, 'businessIndex'])->name('usaha.jadwal-data-lab.index');
        Route::get('/kinerja', [ComplianceReportController::class, 'index'])->name('usaha.kinerja.index');

        // Surat peringatan/rekomendasi dari pengawas kawasan (WAT-28)
        Route::get('/surat', [BusinessLetterController::class, 'index'])->name('usaha.surat.index');
        Route::get('/surat/{letter}', [BusinessLetterController::class, 'show'])->name('usaha.surat.show');

        // Persetujuan jadwal perbaikan perangkat (WAT-22)
        Route::get('/perbaikan', [RepairApprovalController::class, 'index'])->name('usaha.perbaikan.index');
        Route::get('/perbaikan/{maintenance}', [RepairApprovalController::class, 'show'])->name('usaha.perbaikan.show');
        Route::post('/perbaikan/{maintenance}/setujui', [RepairApprovalController::class, 'approve'])->name('usaha.perbaikan.approve');
        Route::post('/perbaikan/{maintenance}/usul-jadwal', [RepairApprovalController::class, 'proposeReschedule'])->name('usaha.perbaikan.propose');
        Route::post('/perbaikan/{maintenance}/tolak', [RepairApprovalController::class, 'reject'])->name('usaha.perbaikan.reject');
    });

    // Dashboard dan fitur operasional teknisi
    Route::middleware('role:teknisi_operasional')->prefix('teknisi')->group(function () {
        Route::get(RoutePath::DASHBOARD, [MonitoringController::class, 'dashboard'])->name('teknisi.dashboard');
    });

    Route::middleware('role:teknisi_operasional')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::get(RoutePath::JADWAL_PEMBERSIHAN, [MaintenanceScheduleController::class, 'index'])->name('jadwal-pembersihan.index');
        Route::post(RoutePath::JADWAL_PEMBERSIHAN, [MaintenanceScheduleController::class, 'store'])->name('jadwal-pembersihan.store');
        Route::get(RoutePath::JADWAL_DATA_LAB, [LabDataScheduleController::class, 'index'])->name('lab-data-schedules.index');
        Route::post(RoutePath::JADWAL_DATA_LAB, [LabDataScheduleController::class, 'store'])->name('lab-data-schedules.store');

        Route::get('/sensor-data/create', [SensorDataController::class, 'create'])->name('sensor-data.create');
        Route::get('/pembacaan-sensor', [SensorDataController::class, 'create'])->name('pembacaan-sensor');
        Route::post('/sensor-data', [SensorDataController::class, 'store'])->name('sensor-data.store');

        Route::get('/monitoring-ec', [MonitoringController::class, 'monitor'])->name('ec.monitor');
        Route::get('/monitoring-ec/latest', [MonitoringController::class, 'latest'])->name('ec.latest');

        // Status mutu air per reaktor (WAT-13)
        Route::get('/reaktor', [WaterQualityController::class, 'index'])->name('reaktor.index');
        Route::get('/reaktor/latest', [WaterQualityController::class, 'latest'])->name('reaktor.latest');

        // Registrasi perangkat sensor (WAT-4)
        Route::get('/perangkat', [DeviceController::class, 'index'])->name('perangkat.index');
        Route::get('/perangkat/daftar', [DeviceController::class, 'create'])->name('perangkat.create');
        Route::get('/perangkat/status', [DeviceController::class, 'status'])->name('perangkat.status');
        Route::post('/perangkat', [DeviceController::class, 'store'])->name('perangkat.store');
        Route::post('/perangkat/{device}/token', [DeviceController::class, 'regenerateToken'])->name('perangkat.token');

        // Inventaris perangkat IoT (WAT-19)
        Route::get('/inventaris', [DeviceInventoryController::class, 'index'])->name('inventaris.index');

        // Pengajuan jadwal perbaikan perangkat (WAT-32 & konfirmasi usulan WAT-22)
        Route::get('/perbaikan', [RepairScheduleController::class, 'index'])->name('perbaikan.index');
        Route::get('/perbaikan/ajukan/{device}', [RepairScheduleController::class, 'create'])->name('perbaikan.create');
        Route::post('/perbaikan/ajukan/{device}', [RepairScheduleController::class, 'store'])->name('perbaikan.store');
        Route::get('/perbaikan/{maintenance}', [RepairScheduleController::class, 'show'])->name('perbaikan.show');
        Route::post('/perbaikan/{maintenance}/setujui-usulan', [RepairScheduleController::class, 'approveReschedule'])->name('perbaikan.approve-reschedule');
        Route::post('/perbaikan/{maintenance}/tolak-usulan', [RepairScheduleController::class, 'rejectReschedule'])->name('perbaikan.reject-reschedule');
        Route::post('/perbaikan/{maintenance}/selesai', [RepairScheduleController::class, 'complete'])->name('perbaikan.complete');

        // Riwayat perawatan perangkat (WAT-23)
        Route::get('/riwayat-perawatan', [MaintenanceLogController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat-perawatan/catat', [MaintenanceLogController::class, 'create'])->name('riwayat.create');
        Route::post('/riwayat-perawatan', [MaintenanceLogController::class, 'store'])->name('riwayat.store');

        // Workbench insiden anomali (WAT-6)
        Route::get('/insiden', [IncidentController::class, 'index'])->name('insiden.index');
        Route::get('/insiden/{incident}', [IncidentController::class, 'show'])->name('insiden.show');
        Route::post('/insiden/{incident}/acknowledge', [IncidentController::class, 'acknowledge'])->name('insiden.acknowledge');
        Route::post('/insiden/{incident}/start-progress', [IncidentController::class, 'startProgress'])->name('insiden.start-progress');
        Route::post('/insiden/{incident}/resolve', [IncidentController::class, 'resolve'])->name('insiden.resolve');
        Route::post('/insiden/{incident}/photos', [IncidentController::class, 'storePhoto'])->name('insiden.store-photo');
    });

    // Pengawas kawasan
    Route::middleware('role:pengawas_kawasan')->prefix('pengawas')->group(function () {
        Route::view(RoutePath::DASHBOARD, 'pengawas.dashboard')->name('pengawas.dashboard');
        Route::get('/histori-data', [MonitoringController::class, 'history'])->name('pengawas.histori-data');

        // Surat peringatan/rekomendasi digital ke UMKM (WAT-28)
        Route::get('/pelanggaran', [WarningLetterController::class, 'violations'])->name('pengawas.pelanggaran.index');
        Route::get('/pelanggaran/{business}/{period}/surat/buat', [WarningLetterController::class, 'create'])
            ->where('period', '\d{4}-\d{2}')->name('pengawas.surat.create');
        Route::post('/pelanggaran/{business}/{period}/surat', [WarningLetterController::class, 'store'])
            ->where('period', '\d{4}-\d{2}')->name('pengawas.surat.store');
        Route::get('/surat', [WarningLetterController::class, 'index'])->name('pengawas.surat.index');
        Route::get('/surat/{letter}', [WarningLetterController::class, 'show'])->name('pengawas.surat.show');
    });

    Route::middleware('role:teknisi_operasional')->group(function () {
        Route::get('/lab-data', [LabDataController::class, 'index'])->name('lab-data.index');
        Route::get('/lab-data/create', [LabDataController::class, 'create'])->name('lab-data.create');
        Route::post('/lab-data', [LabDataController::class, 'store'])->name('lab-data.store');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });

    Route::get(RoutePath::PROFILE, [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch(RoutePath::PROFILE, [ProfileController::class, 'update'])->name('profile.update');
    Route::delete(RoutePath::PROFILE, [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// WAT-25: Histori sensor (Teknisi Operasional)
Route::middleware(['auth', 'role:teknisi_operasional'])
    ->prefix('teknisi/histori')->name('teknisi.histori.')
    ->group(function () {
        Route::get('/', [SensorHistoryController::class, 'index'])->name('index');
    });

// WAT-29: Panduan umum (Pelaku Usaha Kuliner)
Route::middleware(['auth', 'role:pelaku_usaha'])
    ->prefix('usaha/panduan')->name('usaha.panduan.')
    ->group(function () {
        Route::get('/', [PanduanController::class, 'index'])->name('index');
    });

// Pengelolaan master bak (Teknisi Operasional)
Route::middleware(['auth', 'role:teknisi_operasional'])
    ->prefix('teknisi/bak')->name('teknisi.bak.')
    ->group(function () {
        Route::model('bak', Tank::class);

        Route::get('/', [BakController::class, 'index'])->name('index');
        Route::get('/tambah', [BakController::class, 'create'])->name('create');
        Route::post('/', [BakController::class, 'store'])->name('store');
        Route::get('/{bak}/edit', [BakController::class, 'edit'])->name('edit');
        Route::put('/{bak}', [BakController::class, 'update'])->name('update');
        Route::patch('/{bak}/status', [BakController::class, 'updateStatus'])->name('status');
        Route::delete('/{bak}', [BakController::class, 'destroy'])->name('destroy');
    });

// Pengelolaan master kawasan dan usaha (Teknisi Operasional)
Route::middleware(['auth', 'role:teknisi_operasional'])
    ->prefix('teknisi/master')->name('teknisi.master.')
    ->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');

        Route::get('/kawasan', [AreaController::class, 'index'])->name('areas.index');
        Route::get('/kawasan/tambah', [AreaController::class, 'create'])->name('areas.create');
        Route::post('/kawasan', [AreaController::class, 'store'])->name('areas.store');
        Route::get('/kawasan/{area}/ubah', [AreaController::class, 'edit'])->name('areas.edit');
        Route::put('/kawasan/{area}', [AreaController::class, 'update'])->name('areas.update');

        Route::get('/usaha', [BusinessController::class, 'index'])->name('businesses.index');
        Route::get('/usaha/tambah', [BusinessController::class, 'create'])->name('businesses.create');
        Route::post('/usaha', [BusinessController::class, 'store'])->name('businesses.store');
        Route::get('/usaha/{business}/ubah', [BusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/usaha/{business}', [BusinessController::class, 'update'])->name('businesses.update');
    });
