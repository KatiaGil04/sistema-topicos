<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ColorController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\VehicleImageController;
use App\Http\Controllers\Admin\VehicleModelController;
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
        Route::resource('colors', ColorController::class)
            ->only(['index', 'store', 'update']);
        Route::patch('colors/{color}/status', [ColorController::class, 'toggleStatus'])
            ->name('colors.toggle-status');

        Route::resource('brands', BrandController::class)
            ->only(['index', 'store', 'update']);
        Route::patch('brands/{brand}/status', [BrandController::class, 'toggleStatus'])
            ->name('brands.toggle-status');

        Route::resource('vehicle-models', VehicleModelController::class)
            ->only(['index', 'store', 'update']);
        Route::patch('vehicle-models/{vehicle_model}/status', [VehicleModelController::class, 'toggleStatus'])
            ->name('vehicle-models.toggle-status');

        Route::resource('vehicle-types', VehicleTypeController::class)
            ->only(['index', 'store', 'update']);
        Route::patch('vehicle-types/{vehicle_type}/status', [VehicleTypeController::class, 'toggleStatus'])
            ->name('vehicle-types.toggle-status');

        Route::resource('vehicles', VehicleController::class)
            ->only(['index', 'store', 'update']);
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
