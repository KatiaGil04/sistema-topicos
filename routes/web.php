<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\BrandController;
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
