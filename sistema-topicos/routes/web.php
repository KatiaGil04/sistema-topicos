<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\BrandModelController;
use App\Http\Controllers\Admin\ChangeReasonController;
use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\ContractTypeController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\IncidentTypeController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\MaintenanceDayController;
use App\Http\Controllers\Admin\MaintenanceScheduleController;
use App\Http\Controllers\Admin\OperationController;
use App\Http\Controllers\Admin\PersonnelController;
use App\Http\Controllers\Admin\PersonnelGroupController;
use App\Http\Controllers\Admin\PersonnelTypeController;
use App\Http\Controllers\Admin\ScheduleChangeController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ScheduleDashboardController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPermissionController;
use App\Http\Controllers\Admin\UserTypeController;
use App\Http\Controllers\Admin\UserTypePermissionController;
use App\Http\Controllers\Admin\VacationController;
use App\Http\Controllers\Admin\VehicleColorController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\VehicleImageController;
use App\Http\Controllers\Admin\VehicleTypeController;
use App\Http\Controllers\Admin\ZoneController;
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
    // permission.route exige el permiso de cada ruta (App\Support\PermissionRegistry).
    Route::prefix('admin')->name('admin.')->middleware('permission.route')->group(function () {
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

        // Opciones del modal de vehículos, pedidas bajo demanda (antes que el resource por claridad).
        Route::get('vehicles/options/brands', [VehicleController::class, 'brandOptions'])
            ->name('vehicles.options.brands');
        Route::get('vehicles/options/brands/{brand}/models', [VehicleController::class, 'modelOptions'])
            ->name('vehicles.options.models');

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

        Route::resource('maintenances', MaintenanceController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::scopeBindings()->group(function () {
            Route::resource('maintenances.schedules', MaintenanceScheduleController::class)
                ->only(['index', 'store', 'update', 'destroy']);
            Route::get('maintenances/{maintenance}/schedules/{schedule}/days', [MaintenanceDayController::class, 'index'])
                ->name('maintenances.schedules.days.index');
            Route::put('maintenances/{maintenance}/schedules/{schedule}/days/{day}', [MaintenanceDayController::class, 'update'])
                ->name('maintenances.schedules.days.update');
        });

        // Tipo personal
        Route::resource('personnel-types', PersonnelTypeController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Ruta para el botón de activar/desactivar de crud.js
        Route::patch('personnel-types/{personnel_type}/status', [PersonnelTypeController::class, 'toggleStatus'])
            ->name('personnel-types.toggle-status');

        // Personal
        Route::resource('personnel', PersonnelController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Ruta para el botón de activar/desactivar de crud.js
        Route::patch('personnel/{personnel}/status', [PersonnelController::class, 'toggleStatus'])
            ->name('personnel.toggle-status');

        // Tipo de contrato
        Route::resource('contract-types', ContractTypeController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::patch('contract-types/{contract_type}/status', [ContractTypeController::class, 'toggleStatus'])
            ->name('contract-types.toggle-status');

        // Contratos del personal
        Route::resource('contracts', ContractController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::patch('contracts/{contract}/status', [ContractController::class, 'toggleStatus'])
            ->name('contracts.toggle-status');

        // Asistencias del personal
        Route::resource('attendances', AttendanceController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Vacaciones del personal
        Route::resource('vacations', VacationController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::patch('vacations/{vacation}/approve', [VacationController::class, 'approve'])
            ->name('vacations.approve');
        Route::patch('vacations/{vacation}/reject', [VacationController::class, 'reject'])
            ->name('vacations.reject');
        // Turnos
        Route::resource('shifts', ShiftController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::patch('shifts/{shift}/status', [ShiftController::class, 'toggleStatus'])
            ->name('shifts.toggle-status');

        // Zonas: crear, editar y ver son páginas (no modal) porque necesitan el mapa a pantalla completa.
        // Zonas: crear, editar y ver son páginas porque necesitan el mapa a pantalla completa.
        Route::get('zones/map', [ZoneController::class, 'map'])->name('zones.map');
        Route::get('zones/map-data', [ZoneController::class, 'mapData'])->name('zones.map-data');
        Route::resource('zones', ZoneController::class);
        Route::patch('zones/{zone}/status', [ZoneController::class, 'toggleStatus'])
            ->name('zones.toggle-status');

        // Incidencias (restauradas de la rama hugo, commit a94fbde: se habían perdido en un merge).
        Route::patch('incident-types/{incident_type}/toggle-status', [IncidentTypeController::class, 'toggleStatus'])
            ->name('incident-types.toggle-status');
        Route::resource('incident-types', IncidentTypeController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // export va antes del resource para que no la capture incidents/{incident}.
        Route::get('incidents/export', [IncidentController::class, 'export'])
            ->name('incidents.export');
        Route::patch('incidents/{incident}/status', [IncidentController::class, 'updateStatus'])
            ->name('incidents.update-status');
        Route::resource('incidents', IncidentController::class)
            ->only(['index', 'create', 'store', 'show']);

        // Feriados (Avance 04)
        Route::post('holidays/load-peru', [HolidayController::class, 'loadPeru'])
            ->name('holidays.load-peru');
        Route::patch('holidays/{holiday}/toggle-status', [HolidayController::class, 'toggleStatus'])
            ->name('holidays.toggle-status');
        Route::resource('holidays', HolidayController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Grupos de personal (Avance 04)
        Route::patch('personnel-groups/{personnel_group}/toggle-status', [PersonnelGroupController::class, 'toggleStatus'])
            ->name('personnel-groups.toggle-status');
        Route::resource('personnel-groups', PersonnelGroupController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Programaciones (versión de Katia): listado, programación masiva y modificación,
        // y Dashboard de programaciones (Avance 06, Hugo). Las rutas fijas van antes de {operation}.
        Route::prefix('schedules')->name('schedules.')->group(function () {
            Route::get('/', [ScheduleController::class, 'index'])->name('index');
            Route::get('/dashboard', [ScheduleDashboardController::class, 'index'])->name('dashboard');
            Route::get('/create', [ScheduleController::class, 'create'])->name('create');
            Route::post('/validate', [ScheduleController::class, 'validateIndividual'])->name('validate-individual');
            Route::post('/', [ScheduleController::class, 'store'])->name('store');
            Route::get('/massive', [ScheduleController::class, 'massive'])->name('massive');
            Route::post('/massive/validate', [ScheduleController::class, 'validateMassive'])->name('validate-massive');
            Route::post('/massive', [ScheduleController::class, 'storeMassive'])->name('store-massive');
            Route::get('/{operation}/dashboard-editor', [ScheduleDashboardController::class, 'editorData'])->name('dashboard-editor');
            Route::post('/{operation}/dashboard-update', [ScheduleDashboardController::class, 'updateFromDashboard'])->name('dashboard-update');
            Route::get('/{operation}/group-details', [ScheduleController::class, 'groupDetails'])->name('group-details');
            Route::get('/{operation}/modify-data', [ScheduleController::class, 'modifyData'])->name('modify-data');
            Route::post('/{operation}/modify', [ScheduleController::class, 'modifySchedule'])->name('modify');
            Route::delete('/{operation}', [ScheduleController::class, 'destroy'])->name('destroy');
        });

        // Operación del día y recorridos (rama hugo). Las rutas fijas van antes de {operation}.
        Route::prefix('operations')->name('operations.')->group(function () {
            Route::get('/', [OperationController::class, 'index'])->name('index');
            Route::get('/monitoring', [OperationController::class, 'monitoring'])->name('monitoring');
            Route::get('/history', [OperationController::class, 'history'])->name('history');
            Route::get('/gps-polling', [OperationController::class, 'gpsPolling'])->name('gps-polling');
            Route::post('/{operation}/start', [OperationController::class, 'start'])->name('start');
            Route::get('/{operation}/tracking', [OperationController::class, 'tracking'])->name('tracking');
            Route::post('/{operation}/compacted', [OperationController::class, 'updateCompacted'])->name('compacted');
            Route::post('/{operation}/gps', [OperationController::class, 'sendGps'])->name('gps');
            Route::post('/{operation}/finish', [OperationController::class, 'finish'])->name('finish');
            Route::post('/{operation}/substitute', [OperationController::class, 'substitute'])->name('substitute');
            Route::get('/{operation}', [OperationController::class, 'show'])->name('show');
        });

        // Gestión de cambios (Avance 06: Motivos, Cambios Masivos y Detalle de Cambios)
        Route::resource('change-reasons', ChangeReasonController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::post('schedule-changes/massive', [ScheduleChangeController::class, 'storeMassive'])
            ->name('schedule-changes.store-massive');
        Route::resource('schedule-changes', ScheduleChangeController::class)
            ->only(['index', 'show', 'destroy']);

        // Gestión de usuarios y permisos (Avance 07)
        Route::get('users/{user}/permissions', [UserPermissionController::class, 'edit'])
            ->name('users.permissions.edit');
        Route::put('users/{user}/permissions', [UserPermissionController::class, 'update'])
            ->name('users.permissions.update');
        Route::patch('users/{user}/status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');
        Route::resource('users', UserController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Tipos de usuario y sus permisos por defecto: se copian al usuario al asignarle el tipo.
        Route::get('user-types/{userType}/permissions', [UserTypePermissionController::class, 'edit'])
            ->name('user-types.permissions.edit');
        Route::put('user-types/{userType}/permissions', [UserTypePermissionController::class, 'update'])
            ->name('user-types.permissions.update');
        Route::patch('user-types/{userType}/status', [UserTypeController::class, 'toggleStatus'])
            ->name('user-types.toggle-status');
        Route::resource('user-types', UserTypeController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['user-types' => 'userType']);
    });
});
