<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Roles: Administrador gestiona usuarios; Encargado opera el inventario. */
class PermisosPorRolTest extends TestCase
{
    use RefreshDatabase;

    public static function paginasDelInventario(): array
    {
        return [
            'equipos' => ['/admin/equipos'],
            'nuevo equipo' => ['/admin/equipos/create'],
            'empleados' => ['/admin/empleados'],
            'departamentos' => ['/admin/departamentos'],
            'respaldos' => ['/admin/respaldos'],
            'migraciones' => ['/admin/migraciones-equipo'],
            'nueva migración' => ['/admin/migraciones-equipo/create'],
        ];
    }

    public static function paginasDeUsuarios(): array
    {
        return [
            'listado' => ['/admin/users'],
            'crear' => ['/admin/users/create'],
        ];
    }

    // ---- Acceso al panel ----

    public function test_un_visitante_sin_sesion_es_enviado_al_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_ambos_roles_entran_al_panel(): void
    {
        $this->actingAs(User::factory()->administrador()->create())->get('/admin')->assertOk();
        $this->actingAs(User::factory()->encargado()->create())->get('/admin')->assertOk();
    }

    public function test_un_usuario_con_rol_invalido_no_entra_al_panel(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'invitado']))->get('/admin')->assertForbidden();
    }

    // ---- Encargado ----

    #[DataProvider('paginasDelInventario')]
    public function test_el_encargado_maneja_el_inventario(string $url): void
    {
        $this->actuarComoEncargado();

        $this->get($url)->assertOk();
    }

    #[DataProvider('paginasDeUsuarios')]
    public function test_el_encargado_no_puede_gestionar_usuarios(string $url): void
    {
        $this->actuarComoEncargado();

        $this->get($url)->assertForbidden();
    }

    public function test_el_encargado_no_puede_editar_un_usuario(): void
    {
        $otro = User::factory()->create();
        $this->actuarComoEncargado();

        $this->get("/admin/users/{$otro->id}/edit")->assertForbidden();
    }

    public function test_el_encargado_no_ve_usuarios_en_el_menu(): void
    {
        $this->actuarComoEncargado();

        $this->get('/admin')->assertOk()->assertDontSee('/admin/users', escape: false);
    }

    // ---- Administrador ----

    #[DataProvider('paginasDeUsuarios')]
    public function test_el_administrador_gestiona_usuarios(string $url): void
    {
        $this->actuarComoAdministrador();

        $this->get($url)->assertOk();
    }

    #[DataProvider('paginasDelInventario')]
    public function test_el_administrador_tambien_ve_el_inventario(string $url): void
    {
        $this->actuarComoAdministrador();

        $this->get($url)->assertOk();
    }

    public function test_el_administrador_crea_una_cuenta_con_contrasena_cifrada(): void
    {
        $this->actuarComoAdministrador();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Nuevo Encargado',
                'email' => 'nuevo@empresa.com',
                'rol' => 'encargado',
                'password' => 'secreto123',
                'password_confirmation' => 'secreto123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $usuario = User::where('email', 'nuevo@empresa.com')->first();
        $this->assertSame('encargado', $usuario->rol);
        $this->assertTrue(Hash::check('secreto123', $usuario->password));
    }

    // ---- Policy ----

    public function test_la_policy_de_usuarios(): void
    {
        $admin = User::factory()->administrador()->create();
        $encargado = User::factory()->encargado()->create();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('delete', $encargado));
        $this->assertFalse($admin->can('delete', $admin), 'Nadie puede borrar su propia cuenta.');

        $this->assertFalse($encargado->can('viewAny', User::class));
        $this->assertFalse($encargado->can('create', User::class));
        $this->assertFalse($encargado->can('update', $admin));
    }
}
