<?php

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
 * Contrato: mobile-app/API_CONTRACT.md
 */
Route::prefix('mobile')->name('mobile.')->group(function () {
    Route::post('login', [MobileAuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware('auth:sanctum')->group(function () {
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
