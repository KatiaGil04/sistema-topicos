<?php

namespace Database\Seeders;

use App\Models\IncidentType;
use Illuminate\Database\Seeder;

class IncidentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Falla Mecánica del Compactador',
                'description' => 'Avería o desperfecto en el sistema hidráulico, compactador o motor de la unidad.',
                'suggested_urgency' => 'alta',
                'status' => 'active',
            ],
            [
                'name' => 'Vía Bloqueada o Inaccesible',
                'description' => 'Calles clausuradas por obras, accidentes o comercio informal que impiden el paso.',
                'suggested_urgency' => 'media',
                'status' => 'active',
            ],
            [
                'name' => 'Punto Crítico o Contenedor Saturado',
                'description' => 'Acumulación desbordada de residuos sólidos fuera del volumen planificado.',
                'suggested_urgency' => 'media',
                'status' => 'active',
            ],
            [
                'name' => 'Accidente o Emergencia en Ruta',
                'description' => 'Colisión vial, agresión o incidente que compromete la seguridad física de la cuadrilla.',
                'suggested_urgency' => 'critica',
                'status' => 'active',
            ],
            [
                'name' => 'Derrame de Lixiviados o Residuos',
                'description' => 'Fuga de líquidos o dispersión de basura durante la carga y transporte.',
                'suggested_urgency' => 'alta',
                'status' => 'active',
            ],
        ];

        foreach ($types as $type) {
            IncidentType::firstOrCreate(
                ['name' => $type['name']],
                $type
            );
        }
    }
}
