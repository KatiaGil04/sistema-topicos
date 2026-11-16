<?php

use App\Http\Controllers\Api\Citizen\AuthController as CitizenAuthController;
use App\Http\Controllers\Api\Citizen\OperationController as CitizenOperationController;
use App\Http\Controllers\Api\Citizen\ZoneController as CitizenZoneController;
use App\Http\Controllers\Api\Mobile\AuthController as MobileAuthController;
use App\Http\Controllers\Api\Mobile\RouteController as MobileRouteController;
use App\Http\Controllers\Api\Mobile\ScheduleController as MobileScheduleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
 * API de la app móvil del conductor (Avance 08) → /api/mobile/...
 * Login con el correo y contraseña del módulo de Personal; token de Sanctum.
 * Contrato: mobile_conductor/API_CONTRACT.md
 */
Route::prefix('mobile')->name('mobile.')->group(function () {
    Route::post('login', [MobileAuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware(['auth:sanctum', 'mobile.actor:personnel'])->group(function () {
        Route::post('logout', [MobileAuthController::class, 'logout'])->name('logout');
        Route::get('me', [MobileAuthController::class, 'me'])->name('me');

        Route::get('schedules', [MobileScheduleController::class, 'index'])->name('schedules.index');
        Route::get('schedules/today', [MobileScheduleController::class, 'today'])->name('schedules.today');
        Route::get('schedules/{operation}/today', [MobileScheduleController::class, 'show'])->name('schedules.show');

        Route::get('routes', [MobileRouteController::class, 'index'])->name('routes.index');
        Route::post('routes', [MobileRouteController::class, 'store'])->name('routes.store');
        Route::get('routes/{operation}', [MobileRouteController::class, 'show'])->name('routes.show');
        Route::post('routes/{operation}/points', [MobileRouteController::class, 'storePoints'])->name('routes.points');
        Route::post('routes/{operation}/finish', [MobileRouteController::class, 'finish'])->name('routes.finish');
    });
});

/*
 * API de la app móvil del ciudadano (Avance 09) → /api/citizen/...
 * Cuentas propias (tabla citizens) con token de Sanctum.
 * Contrato: mobile_ciudadano/API_CONTRACT.md
 */
Route::prefix('citizen')->name('citizen.')->group(function () {
    Route::post('register', [CitizenAuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('login', [CitizenAuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::get('zones', [CitizenZoneController::class, 'index'])->name('zones.index');
    Route::get('zones/locate', [CitizenZoneController::class, 'locate'])->name('zones.locate');

    Route::middleware(['auth:sanctum', 'mobile.actor:citizen'])->group(function () {
        Route::post('logout', [CitizenAuthController::class, 'logout'])->name('logout');
        Route::get('me', [CitizenAuthController::class, 'me'])->name('me');
        Route::put('me/zone', [CitizenAuthController::class, 'updateZone'])->name('me.zone');

        Route::get('schedules', [CitizenOperationController::class, 'index'])->name('schedules.index');
        Route::get('schedules/{operation}', [CitizenOperationController::class, 'show'])->name('schedules.show');
        Route::get('schedules/{operation}/tracking', [CitizenOperationController::class, 'tracking'])->name('schedules.tracking');
        Route::post('schedules/{operation}/rating', [CitizenOperationController::class, 'rate'])->name('schedules.rate');
        Route::get('history', [CitizenOperationController::class, 'history'])->name('history');
    });
});
