<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Avance 07: CRUD de usuarios (lista, nuevo, editar, activar/desactivar, eliminar).
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Admin', 'last_name' => 'Principal']);
        $this->actingAs($this->admin);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'María Elena',
            'last_name' => 'Quispe Torres',
            'dni' => '45879632',
            'birth_date' => '1990-04-12',
            'email' => 'MQuispe@RSU.pe',
            'phone' => '987654321',
            'user_type_id' => UserType::where('name', 'Supervisor')->value('id')
                ?? UserType::create(['name' => 'Supervisor'])->id,
            'address' => 'Av. Balta 120, Chiclayo',
            'password' => 'secreto123',
            'status' => '1',
        ], $overrides);
    }

    private function sendAjax(string $uri, array $data)
    {
        return $this->withHeaders(['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->post($uri, $data);
    }

    public function test_list_page_and_json_data(): void
    {
        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Lista de Usuarios')
            ->assertSee('Nuevo Usuario');

        $this->getJson(route('admin.users.index'))
            ->assertOk()
            ->assertJsonPath('data.0.email', $this->admin->email)
            ->assertJsonPath('data.0.full_access', true)
            ->assertJsonStructure(['data' => [[
                'id', 'name', 'last_name', 'dni', 'email', 'phone', 'user_type_name',
                'status', 'photo_url', 'permissions_url', 'updated_at', 'updated_at_time',
            ]]]);
    }

    public function test_can_create_user_with_photo(): void
    {
        Storage::fake('public');

        $response = $this->sendAjax(route('admin.users.store'), $this->payload([
            'photo' => UploadedFile::fake()->image('foto.png', 200, 200),
        ]));

        $response->assertOk()->assertJsonPath('success', true);

        $user = User::where('email', 'mquispe@rsu.pe')->firstOrFail();
        $this->assertSame('45879632', $user->dni);
        $this->assertSame('1990-04-12', $user->birth_date->format('Y-m-d'));
        $this->assertTrue(Hash::check('secreto123', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_create_validates_required_fields_and_formats(): void
    {
        $this->sendAjax(route('admin.users.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'name', 'last_name', 'dni', 'birth_date', 'email', 'user_type_id', 'address', 'password',
            ]);

        $this->sendAjax(route('admin.users.store'), $this->payload([
            'dni' => '1234',
            'phone' => '12345',
            'birth_date' => now()->subYears(10)->format('Y-m-d'),
            'password' => 'corta',
        ]))->assertStatus(422)->assertJsonValidationErrors(['dni', 'phone', 'birth_date', 'password']);
    }

    public function test_dni_and_email_must_be_unique(): void
    {
        User::factory()->create(['dni' => '45879632', 'email' => 'mquispe@rsu.pe']);

        $this->sendAjax(route('admin.users.store'), $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dni', 'email']);
    }

    public function test_update_keeps_password_when_empty_and_replaces_photo(): void
    {
        Storage::fake('public');
        $this->sendAjax(route('admin.users.store'), $this->payload([
            'photo' => UploadedFile::fake()->image('a.png'),
        ]))->assertOk();
        $user = User::where('email', 'mquispe@rsu.pe')->firstOrFail();
        $oldPhoto = $user->profile_photo_path;
        $oldHash = $user->password;

        $this->sendAjax(route('admin.users.update', $user), $this->payload([
            '_method' => 'PUT',
            'name' => 'María',
            'password' => '',
            'photo' => UploadedFile::fake()->image('b.png'),
        ]))->assertOk();

        $user->refresh();
        $this->assertSame('María', $user->name);
        $this->assertSame($oldHash, $user->password);
        $this->assertNotSame($oldPhoto, $user->profile_photo_path);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_toggle_status_and_delete(): void
    {
        $user = User::factory()->withoutFullAccess()->create();

        $this->withHeaders(['Accept' => 'application/json'])
            ->patch(route('admin.users.toggle-status', $user))
            ->assertOk();
        $this->assertSame(User::STATUS_INACTIVE, $user->fresh()->status);

        $this->withHeaders(['Accept' => 'application/json'])
            ->delete(route('admin.users.destroy', $user))
            ->assertOk();
        $this->assertModelMissing($user);
    }

    public function test_cannot_delete_or_deactivate_yourself(): void
    {
        $this->withHeaders(['Accept' => 'application/json'])
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertStatus(422);

        $this->withHeaders(['Accept' => 'application/json'])
            ->patch(route('admin.users.toggle-status', $this->admin))
            ->assertStatus(422);

        $this->assertModelExists($this->admin);
        $this->assertSame(User::STATUS_ACTIVE, $this->admin->fresh()->status);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        auth()->logout();
        $user = User::factory()->inactive()->create(['password' => Hash::make('password')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_new_user_gets_the_permissions_of_its_type_and_changing_type_reloads_them(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\UserTypeSeeder::class);
        $vehicular = UserType::where('name', 'Gestión Vehicular')->firstOrFail();
        $personal = UserType::where('name', 'Control de Personal')->firstOrFail();

        $this->sendAjax(route('admin.users.store'), $this->payload(['user_type_id' => $vehicular->id]))->assertOk();
        $user = User::where('email', 'mquispe@rsu.pe')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            $vehicular->permissions()->pluck('name')->all(),
            $user->permissions()->pluck('name')->all(),
        );
        $this->assertTrue($user->hasPermission('vehicles.create'));
        $this->assertFalse($user->hasPermission('employees.view'));

        // Personalizado (además de vehículos, ver programación) y luego cambio de tipo: carga el nuevo perfil.
        $user->permissions()->attach(\App\Models\Permission::where('name', 'scheduling.view')->value('id'));

        $this->sendAjax(route('admin.users.update', $user), $this->payload([
            '_method' => 'PUT', 'user_type_id' => $personal->id, 'password' => '',
        ]))->assertOk()->assertJsonPath('message', 'Usuario actualizado. Se cargaron los permisos del tipo Control de Personal.');

        $names = $user->fresh()->permissions()->pluck('name')->all();
        $this->assertContains('employees.view', $names);
        $this->assertNotContains('vehicles.create', $names);
        $this->assertNotContains('scheduling.view', $names);

        // Editar sin cambiar el tipo conserva los permisos personalizados.
        $user->permissions()->attach(\App\Models\Permission::where('name', 'scheduling.view')->value('id'));
        $this->sendAjax(route('admin.users.update', $user), $this->payload([
            '_method' => 'PUT', 'user_type_id' => $personal->id, 'password' => '', 'name' => 'María E.',
        ]))->assertOk();
        $this->assertContains('scheduling.view', $user->fresh()->permissions()->pluck('name')->all());
    }

    public function test_form_has_no_license_field(): void
    {
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee('name="license"', false);
    }
}
