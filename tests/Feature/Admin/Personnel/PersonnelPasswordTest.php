<?php

namespace Tests\Feature\Admin\Personnel;

use App\Models\Personnel;
use App\Models\PersonnelType;
use Database\Seeders\PersonnelTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PersonnelPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_contrasena_se_hashea_automaticamente_y_permite_login()
    {
        // 1. Ejecutamos el factory de tipos para asegurar que exista al menos un catálogo de tipo de personal
        $personnelType = PersonnelType::factory()->create();

        // 2. Creamos un personal pasando la contraseña en texto plano
        $personnel = Personnel::create([
            'dni' => '12345678',
            'personnel_type_id' => $personnelType->id,
            'first_name' => 'Carlos',
            'last_name' => 'Prueba',
            'email' => 'carlos.prueba@example.com',
            'password' => 'mi_contraseña_secreta',
            'status' => Personnel::STATUS_ACTIVE,
        ]);

        // 3. Verificamos que el cast hizo su trabajo (no está en texto plano)
        $this->assertNotEquals('mi_contraseña_secreta', $personnel->getRawOriginal('password'));

        // 4. Comprobamos que el login / Hash::check valida la contraseña correctamente
        $this->assertTrue(Hash::check('mi_contraseña_secreta', $personnel->password));
        $this->assertFalse(Hash::check('contraseña_incorrecta', $personnel->password));
    }
}