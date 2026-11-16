<?php

namespace Database\Seeders;

use App\Models\ChangeReason;
use Illuminate\Database\Seeder;

class ChangeReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reasons = [
            [
                'name' => 'IMPREVISTOS',
                'description' => 'Situaciones operativas imprevistas en ruta, clima o vías públicas que requieren ajuste inmediato.',
                'status' => 'active',
            ],
            [
                'name' => 'REPROGRAMACIÓN',
                'description' => 'Reasignación planificada de turnos, vehículos o personal por disposición del área de operaciones.',
                'status' => 'active',
            ],
            [
                'name' => 'OTROS MOTIVOS',
                'description' => 'Otros motivos autorizados por el supervisor de operaciones en turno.',
                'status' => 'active',
            ],
            [
                'name' => 'FALTA DE PERSONAL',
                'description' => 'Reemplazo de trabajador programado que no registró asistencia en el turno.',
                'status' => 'active',
            ],
            [
                'name' => 'AVERÍA DEL VEHÍCULO',
                'description' => 'Falla mecánica o hidráulica de la unidad compactadora antes o durante el servicio.',
                'status' => 'active',
            ],
            [
                'name' => 'MANTENIMIENTO PREVENTIVO',
                'description' => 'Unidad vehicular ingresada a taller o maestranza para mantenimiento preventivo o correctivo.',
                'status' => 'active',
            ],
            [
                'name' => 'DESCANSO MÉDICO',
                'description' => 'Reemplazo de personal titular por descanso médico, licencia o inasistencia justificada.',
                'status' => 'active',
            ],
            [
                'name' => 'CIERRE DE VÍAS / OBRAS MUNICIPALES',
                'description' => 'Modificación de horario o recorrido por ejecución de obras públicas y desvíos viales.',
                'status' => 'active',
            ],
            [
                'name' => 'CAMBIO DE TURNO OPERATIVO',
                'description' => 'Rotación de turno para reforzar la cobertura de recolección en zonas de alta demanda.',
                'status' => 'active',
            ],
            [
                'name' => 'APOYO EMERGENCIA SANITARIA',
                'description' => 'Despliegue extraordinario de unidades y cuadrillas para operativos de limpieza urgente.',
                'status' => 'active',
            ],
        ];

        foreach ($reasons as $reason) {
            ChangeReason::updateOrCreate(
                ['name' => $reason['name']],
                $reason
            );
        }
    }
}
