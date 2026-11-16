<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use App\Models\UserType;
use App\Support\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Avance 07: permisos por usuario (tabla propia + Gates) aplicados a rutas, menú y botones.
 */
class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private array $ajax = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

    public function test_every_admin_route_maps_to_a_catalogue_permission(): void
    {
        $missing = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->getName())
            ->filter(fn (?string $name) => $name && str_starts_with($name, 'admin.'))
            ->filter(fn (string $name) => ! PermissionRegistry::exists((string) PermissionRegistry::abilityForRoute($name)))
            ->values()
            ->all();

        $this->assertSame([], $missing, 'Rutas admin sin permiso en PermissionRegistry: ' . implode(', ', $missing));
    }

    public function test_permission_seeder_syncs_the_catalogue(): void
    {
        Permission::create(['name' => 'old.thing', 'label' => 'Viejo', 'module' => 'X', 'group' => 'X']);

        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $this->assertSame(count(PermissionRegistry::names()), Permission::count());
        $this->assertDatabaseMissing('permissions', ['name' => 'old.thing']);
        $this->assertDatabaseHas('permissions', ['name' => 'colors.view', 'label' => 'Ver Colores']);
    }

    public function test_full_access_user_can_open_any_module(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.vehicle-colors.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_user_without_permission_gets_403(): void
    {
        $this->actingAs(User::factory()->withPermissions(['colors.view'])->create());

        $this->get(route('admin.vehicle-colors.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.brands.index'))->assertForbidden();

        // Ver no implica crear: el POST se bloquea con JSON 403.
        $this->withHeaders($this->ajax)
            ->post(route('admin.vehicle-colors.store'), ['name' => 'Rojo'])
            ->assertForbidden()
            ->assertJsonPath('message', 'No tienes permiso para realizar esta acción.');
    }

    public function test_user_without_type_has_no_access(): void
    {
        $this->actingAs(User::factory()->create(['user_type_id' => null]));

        $this->get(route('admin.vehicle-colors.index'))->assertForbidden();
    }

    public function test_menu_and_create_button_follow_permissions(): void
    {
        $this->actingAs(User::factory()->withPermissions(['colors.view'])->create());

        $html = $this->get(route('admin.vehicle-colors.index'))->assertOk()->getContent();

        $this->assertStringContainsString(route('admin.vehicle-colors.index'), $html);
        $this->assertStringNotContainsString(route('admin.brands.index'), $html);
        $this->assertStringNotContainsString('Lista de Usuarios', $html);
        $this->assertStringContainsString('"create":false', $html); // window.AdminCrudCan
        $this->assertStringNotContainsString('crud-header__button', $html);
    }

    public function test_inactive_user_is_logged_out_on_admin_routes(): void
    {
        $this->actingAs(User::factory()->inactive()->create());

        $this->get(route('admin.vehicle-colors.index'))->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_permissions_page_shows_and_saves(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->actingAs(User::factory()->create());
        $target = User::factory()->withoutFullAccess()->create();

        $this->get(route('admin.users.permissions.edit', $target))
            ->assertOk()
            ->assertSee('Configurar Permisos de Acceso')
            ->assertSee('Seleccionar Todos')
            ->assertSee('colors.view')
            ->assertSee('Gestión de Vehículos');

        $this->withHeaders($this->ajax)
            ->put(route('admin.users.permissions.update', $target), [
                'permissions' => ['colors.view', 'vehicles.view', 'vehicles.edit'],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEqualsCanonicalizing(
            ['colors.view', 'vehicles.view', 'vehicles.edit'],
            $target->fresh()->permissions()->pluck('name')->all(),
        );

        $this->actingAs($target->fresh());
        $this->get(route('admin.vehicles.index'))->assertOk();
        $this->get(route('admin.brands.index'))->assertForbidden();

        // Desmarcar todo deja al usuario sin permisos.
        $this->actingAs(User::factory()->create());
        $this->withHeaders($this->ajax)
            ->put(route('admin.users.permissions.update', $target), [])
            ->assertOk();
        $this->assertSame(0, $target->fresh()->permissions()->count());
    }

    public function test_unknown_permission_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $target = User::factory()->withoutFullAccess()->create();

        $this->withHeaders($this->ajax)
            ->put(route('admin.users.permissions.update', $target), ['permissions' => ['hack.all']])
            ->assertStatus(422);
    }

    public function test_managing_permissions_requires_users_manage(): void
    {
        $this->actingAs(User::factory()->withPermissions(['users.view', 'users.edit'])->create());
        $target = User::factory()->withoutFullAccess()->create();

        $this->get(route('admin.users.index'))->assertOk()->assertSee('const canManagePermissions = false;', false);
        $this->get(route('admin.users.permissions.edit', $target))->assertForbidden();
    }

    public function test_last_full_access_user_cannot_lose_it(): void
    {
        $admin = User::factory()->create([
            'dni' => '12345678', 'birth_date' => '1990-01-01', 'address' => 'Av. Uno', 'last_name' => 'Uno',
        ]);
        $this->actingAs($admin);
        $operator = UserType::where('name', 'Operador')->first()
            ?? UserType::create(['name' => 'Operador', 'full_access' => false]);

        $this->withHeaders($this->ajax)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name, 'last_name' => 'Uno', 'dni' => '12345678', 'birth_date' => '1990-01-01',
                'email' => $admin->email, 'user_type_id' => $operator->id, 'address' => 'Av. Uno', 'status' => 1,
            ])
            ->assertStatus(422);

        $this->assertTrue($admin->fresh()->hasFullAccess());
    }

    public function test_admin_permissions_are_locked(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->actingAs(User::factory()->create());
        $otherAdmin = User::factory()->create();

        $this->get(route('admin.users.permissions.edit', $otherAdmin))
            ->assertOk()
            ->assertSee('acceso completo', false)
            ->assertDontSee('Guardar permisos');

        $this->withHeaders($this->ajax)
            ->put(route('admin.users.permissions.update', $otherAdmin), ['permissions' => ['colors.view']])
            ->assertStatus(422);
        $this->assertSame(0, $otherAdmin->permissions()->count());
    }

    public function test_type_profiles_are_seeded_with_default_permissions(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\UserTypeSeeder::class);

        $vehicular = UserType::where('name', 'Gestión Vehicular')->firstOrFail()->permissions()->pluck('name');
        $this->assertContains('vehicles.manage-images', $vehicular);
        $this->assertContains('colors.delete', $vehicular);
        $this->assertNotContains('employees.view', $vehicular);

        $personal = UserType::where('name', 'Control de Personal')->firstOrFail()->permissions()->pluck('name');
        $this->assertContains('contracts.create', $personal);
        $this->assertContains('vacations.view', $personal);

        $this->assertSame(0, UserType::administrator()->permissions()->count());
    }

    public function test_first_registered_user_is_administrator_and_the_next_is_not(): void
    {
        if (! \Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::registration())) {
            $this->markTestSkipped('Registro deshabilitado.');
        }

        $action = app(\App\Actions\Fortify\CreateNewUser::class);
        $first = $action->create([
            'name' => 'Primero', 'email' => 'primero@rsu.pe', 'password' => 'password',
            'password_confirmation' => 'password', 'terms' => 'on',
        ]);
        $second = $action->create([
            'name' => 'Segundo', 'email' => 'segundo@rsu.pe', 'password' => 'password',
            'password_confirmation' => 'password', 'terms' => 'on',
        ]);

        $this->assertTrue($first->fresh()->hasFullAccess());
        $this->assertNull($second->fresh()->user_type_id);
        $this->assertFalse($second->fresh()->hasFullAccess());
    }
}
