<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\IncidentTypeController;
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
});

Route::resource('brands', BrandController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->names('admin.brands');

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
