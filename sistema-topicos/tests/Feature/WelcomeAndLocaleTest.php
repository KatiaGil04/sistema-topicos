<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Avance 01: pantalla de bienvenida con información general y accesos rápidos según permisos.
 * Corrección de pruebas: los mensajes de validación salen en español.
 */
class WelcomeAndLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_shows_summary_and_links_to_every_module_for_full_access(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Resumen del día')
            ->assertSee('Accesos rápidos')
            ->assertSee(route('admin.vehicles.index'))
            ->assertSee(route('admin.personnel.index'))
            ->assertSee(route('admin.schedules.index'))
            ->assertSee(route('admin.users.index'));
    }

    public function test_welcome_links_follow_user_permissions(): void
    {
        $this->actingAs(User::factory()->withPermissions(['colors.view', 'employees.view'])->create());

        $html = $this->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString(route('admin.vehicle-colors.index'), $html);
        $this->assertStringContainsString(route('admin.personnel.index'), $html);
        $this->assertStringNotContainsString('href="'.route('admin.users.index').'"', $html);
        $this->assertStringNotContainsString('href="'.route('admin.schedules.index').'"', $html);
    }

    public function test_validation_messages_are_in_spanish(): void
    {
        $this->assertSame('es', app()->getLocale());

        $errors = Validator::make(['dni' => '123'], ['dni' => ['size:8'], 'first_name' => ['required']])->errors();

        $this->assertSame('El campo DNI debe tener 8 caracteres.', $errors->first('dni'));
        $this->assertSame('El campo nombres es obligatorio.', $errors->first('first_name'));
    }
}
