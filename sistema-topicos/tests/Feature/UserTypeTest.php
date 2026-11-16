<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use App\Models\UserType;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tipos de usuario configurables: sus permisos son una plantilla que se copia al usuario
 * al asignarle el tipo; cambiarlos después no afecta a quienes ya lo tienen.
 */
class UserTypeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);
    }

    private function ajax(): static
    {
        return $this->withHeaders(['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
    }

    private function typeWith(array $permissions, string $name = 'Supervisor'): UserType
    {
        $type = UserType::create(['name' => $name, 'full_access' => false, 'status' => UserType::STATUS_ACTIVE]);
        $type->permissions()->sync(Permission::whereIn('name', $permissions)->pluck('id'));

        return $type;
    }

    private function userPayload(UserType $type, string $dni, string $email): array
    {
        return [
            'name' => 'Ana', 'last_name' => 'Ruiz', 'dni' => $dni, 'birth_date' => '1990-04-12',
            'email' => $email, 'phone' => '987654321', 'user_type_id' => $type->id,
            'address' => 'Av. Balta 120', 'password' => 'secreto123', 'status' => '1',
        ];
    }

    public function test_list_page_and_json(): void
    {
        $this->typeWith(['colors.view', 'brands.view']);

        $this->get(route('admin.user-types.index'))->assertOk()->assertSee('Tipos de Usuario')->assertSee('Nuevo Tipo');
        $this->getJson(route('admin.user-types.index'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Supervisor', 'permissions_count' => 2, 'users_count' => 0]);
    }

    public function test_create_update_and_unique_name(): void
    {
        $this->ajax()->post(route('admin.user-types.store'), ['name' => 'Jefe de Operaciones', 'description' => 'Supervisa la operación', 'status' => 1])
            ->assertOk()->assertJsonPath('success', true);

        $type = UserType::where('name', 'Jefe de Operaciones')->firstOrFail();
        $this->assertFalse((bool) $type->full_access);

        $this->ajax()->post(route('admin.user-types.store'), ['name' => 'Jefe de Operaciones', 'status' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->ajax()->put(route('admin.user-types.update', $type), ['name' => 'Jefe de Turno', 'description' => null, 'status' => 1])
            ->assertOk();
        $this->assertSame('Jefe de Turno', $type->fresh()->name);
    }

    public function test_administrator_type_is_protected(): void
    {
        $admin = UserType::administrator();

        $this->ajax()->put(route('admin.user-types.update', $admin), ['name' => 'Otro nombre', 'description' => 'Nueva descripción', 'status' => 0])
            ->assertOk();
        $this->assertSame(UserType::ADMINISTRATOR, $admin->fresh()->name);
        $this->assertSame('Nueva descripción', $admin->fresh()->description);
        $this->assertSame(UserType::STATUS_ACTIVE, (int) $admin->fresh()->status);

        $this->ajax()->patch(route('admin.user-types.toggle-status', $admin))->assertStatus(422);
        $this->ajax()->delete(route('admin.user-types.destroy', $admin))->assertStatus(422);
        $this->ajax()->put(route('admin.user-types.permissions.update', $admin), ['permissions' => ['colors.view']])->assertStatus(422);
        $this->get(route('admin.user-types.permissions.edit', $admin))->assertOk()->assertSee('acceso completo', false);
    }

    public function test_type_with_users_cannot_be_deleted(): void
    {
        $type = $this->typeWith(['colors.view']);
        User::factory()->create(['user_type_id' => $type->id]);

        $this->ajax()->delete(route('admin.user-types.destroy', $type))->assertStatus(422);
        $this->assertModelExists($type);

        $empty = $this->typeWith([], 'Vacío');
        $this->ajax()->delete(route('admin.user-types.destroy', $empty))->assertOk();
        $this->assertModelMissing($empty);
    }

    /**
     * El requisito completo: asignar copia; cambiar el tipo no altera a usuarios existentes
     * (ni a los personalizados); un usuario nuevo recibe los permisos actualizados.
     */
    public function test_type_permissions_are_a_template_copied_on_assignment(): void
    {
        $type = $this->typeWith(['colors.view', 'brands.view']);

        // 1. Usuario creado con el tipo: recibe sus permisos.
        $this->ajax()->post(route('admin.users.store'), $this->userPayload($type, '45879632', 'ana@rsu.pe'))->assertOk();
        $first = User::where('email', 'ana@rsu.pe')->firstOrFail();
        $this->assertEqualsCanonicalizing(['colors.view', 'brands.view'], $first->permissions()->pluck('name')->all());

        // 2. Se le personaliza un permiso extra solo a él.
        $this->ajax()->put(route('admin.users.permissions.update', $first), ['permissions' => ['colors.view', 'brands.view', 'vehicles.view']])->assertOk();

        // 3. Se cambian los permisos del TIPO.
        $this->get(route('admin.user-types.permissions.edit', $type))->assertOk()->assertSee('conservan sus permisos actuales', false);
        $this->ajax()->put(route('admin.user-types.permissions.update', $type), ['permissions' => ['zones.view', 'shifts.view']])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertEqualsCanonicalizing(['zones.view', 'shifts.view'], $type->permissions()->pluck('name')->all());

        // El usuario existente conserva sus permisos (incluido el personalizado).
        $this->assertEqualsCanonicalizing(['colors.view', 'brands.view', 'vehicles.view'], $first->fresh()->permissions()->pluck('name')->all());

        // 4. Un usuario nuevo con el tipo recibe los permisos actualizados.
        $this->ajax()->post(route('admin.users.store'), $this->userPayload($type, '41234567', 'luis@rsu.pe'))->assertOk();
        $second = User::where('email', 'luis@rsu.pe')->firstOrFail();
        $this->assertEqualsCanonicalizing(['zones.view', 'shifts.view'], $second->permissions()->pluck('name')->all());

        // 5. Y a un usuario existente al que se le ASIGNA el tipo también le llegan los actuales.
        $other = $this->typeWith(['incidents.view'], 'Operador de prueba');
        $third = User::factory()->create(['user_type_id' => $other->id]);
        $third->applyTypePermissions();
        $this->ajax()->put(route('admin.users.update', $third), [
            'name' => 'Raúl', 'last_name' => 'Díaz', 'dni' => '40000001', 'birth_date' => '1991-01-01',
            'email' => $third->email, 'phone' => '987654320', 'user_type_id' => $type->id,
            'address' => 'Calle 1', 'status' => '1',
        ])->assertOk();
        $this->assertEqualsCanonicalizing(['zones.view', 'shifts.view'], $third->fresh()->permissions()->pluck('name')->all());
    }

    public function test_routes_require_their_permissions(): void
    {
        $viewer = User::factory()->withPermissions(['usertypes.view'])->create();
        $type = $this->typeWith(['colors.view']);

        $this->actingAs($viewer)->get(route('admin.user-types.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.user-types.permissions.edit', $type))->assertForbidden();
        $this->actingAs($viewer)->ajax()->post(route('admin.user-types.store'), ['name' => 'X', 'status' => 1])->assertForbidden();

        $manager = User::factory()->withPermissions(['usertypes.view', 'usertypes.manage'])->create();
        $this->actingAs($manager)->get(route('admin.user-types.permissions.edit', $type))->assertOk();

        $nobody = User::factory()->withPermissions(['colors.view'])->create();
        $this->actingAs($nobody)->get(route('admin.user-types.index'))->assertForbidden();
    }
}
