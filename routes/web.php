<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\BrandModelController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\IncidentTypeController;
use App\Http\Controllers\Admin\OperationController;
use App\Http\Controllers\Admin\VehicleColorController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\VehicleImageController;
use App\Http\Controllers\Admin\VehicleTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Panel administrativo: URL /admin/..., nombres admin.* y solo con sesión iniciada.
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('vehicle-colors', VehicleColorController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('vehicle-colors/{vehicle_color}/status', [VehicleColorController::class, 'toggleStatus'])
            ->name('vehicle-colors.toggle-status');

        Route::resource('brands', BrandController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('brands/{brand}/status', [BrandController::class, 'toggleStatus'])
            ->name('brands.toggle-status');

        Route::resource('brand-models', BrandModelController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('brand-models/{brand_model}/status', [BrandModelController::class, 'toggleStatus'])
            ->name('brand-models.toggle-status');

        Route::resource('vehicle-types', VehicleTypeController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('vehicle-types/{vehicle_type}/status', [VehicleTypeController::class, 'toggleStatus'])
            ->name('vehicle-types.toggle-status');

        Route::resource('vehicles', VehicleController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('vehicles/{vehicle}/status', [VehicleController::class, 'toggleStatus'])
            ->name('vehicles.toggle-status');

        Route::post('vehicles/{vehicle}/images', [VehicleImageController::class, 'store'])
            ->name('vehicles.images.store');
        Route::patch('vehicles/{vehicle}/images/{image}/primary', [VehicleImageController::class, 'markPrimary'])
            ->name('vehicles.images.primary');
        Route::delete('vehicles/{vehicle}/images/{image}', [VehicleImageController::class, 'destroy'])
            ->name('vehicles.images.destroy');
    });
});

// Rutas de Incidencias (Hugo)
Route::patch('incident-types/{incident_type}/toggle-status', [IncidentTypeController::class, 'toggleStatus'])
    ->name('admin.incident-types.toggle-status');

Route::resource('incident-types', IncidentTypeController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->names('admin.incident-types');

Route::get('incidents/export', [IncidentController::class, 'export'])
    ->name('admin.incidents.export');

Route::patch('incidents/{incident}/status', [IncidentController::class, 'updateStatus'])
    ->name('admin.incidents.update-status');

Route::resource('incidents', IncidentController::class)
    ->only(['index', 'create', 'store', 'show'])
    ->names('admin.incidents');

// Rutas de Operaciones y Recorridos (Hugo)
Route::prefix('operations')->name('admin.operations.')->group(function () {
    Route::get('/', [OperationController::class, 'index'])->name('index');
    Route::get('/monitoring', [OperationController::class, 'monitoring'])->name('monitoring');
    Route::get('/gps-polling', [OperationController::class, 'gpsPolling'])->name('gps-polling');
    Route::post('/{operation}/start', [OperationController::class, 'start'])->name('start');
    Route::get('/{operation}/tracking', [OperationController::class, 'tracking'])->name('tracking');
    Route::post('/{operation}/compacted', [OperationController::class, 'updateCompacted'])->name('compacted');
    Route::post('/{operation}/gps', [OperationController::class, 'sendGps'])->name('gps');
    Route::post('/{operation}/finish', [OperationController::class, 'finish'])->name('finish');
    Route::post('/{operation}/substitute', [OperationController::class, 'substitute'])->name('substitute');
    Route::get('/{operation}', [OperationController::class, 'show'])->name('show');
});
