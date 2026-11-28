<?php

namespace Tests\Feature\Admin\Attendance;

use App\Models\Contract;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\User; // <-- Asegúrate de importar el modelo User
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NightShiftAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_puede_registrar_asistencia_en_turno_noche_despues_de_medianoche()
    {
        // 1. Creamos un usuario administrador autenticado para saltar el middleware de auth
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // 2. Aseguramos que exista un tipo de personal
        $personnelType = PersonnelType::factory()->create();

        // 3. Creamos el Turno Noche usando el Factory
        $shift = Shift::factory()->noche()->create();

        // 4. Creamos al personal al que se le registrará la asistencia
        $personnel = Personnel::factory()->create([
            'personnel_type_id' => $personnelType->id,
        ]);

        Contract::factory()->create([
            'personnel_id' => $personnel->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-12-31',
        ]);

        // 5. Simulamos que es la madrugada del día siguiente (ej. 02:00 AM)
        Carbon::setTestNow('2026-06-07 02:00:00');

        // 6. Enviamos la petición de asistencia
        $response = $this->postJson(route('admin.attendances.store'), [
            'personnel_id' => $personnel->id,
            'status' => true,
            'notes' => 'Marcación de madrugada en turno noche',
        ]);

        // 7. Validamos la respuesta
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // 8. Verificamos la base de datos
        $this->assertDatabaseHas('attendances', [
            'personnel_id' => $personnel->id,
            'shift_id' => $shift->id,
            'date' => '2026-06-07 00:00:00', // SQLite añade la hora por defecto en tests
            'time' => '02:00:00',
        ]);

        Carbon::setTestNow();
    }
}
