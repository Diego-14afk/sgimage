<?php

namespace Tests;

use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Models\Respaldo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Candado de seguridad: las pruebas usan RefreshDatabase (borran y recrean
     * tablas). Nunca deben correr contra la base real "inventario".
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $conexion = $app['config']->get('database.default');
        $base = $app['config']->get("database.connections.{$conexion}.database");

        if ($conexion !== 'mysql' || $base !== 'inventario_test') {
            throw new RuntimeException(
                "Las pruebas deben usar MySQL con la base 'inventario_test' (actual: {$conexion}/{$base}). "
                .'Ejecute "php artisan config:clear" y revise phpunit.xml.'
            );
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    // ---- Ayudantes para crear datos de prueba ----

    protected function crearEquipo(array $datos = []): Equipo
    {
        static $n = 0;
        $n++;

        return Equipo::create($datos + [
            'numero_serie' => "SERIE-{$n}",
            'tipo' => 'laptop',
            'marca' => 'Dell',
            'modelo' => 'Latitude',
        ]);
    }

    protected function crearEmpleado(array $datos = []): Empleado
    {
        static $n = 0;
        $n++;

        $departamento = Departamento::firstOrCreate(['nombre' => 'Sistemas']);

        return Empleado::create($datos + [
            'nombre' => "Empleado {$n}",
            'departamento_id' => $departamento->id,
            'activo' => true,
        ]);
    }

    protected function crearRespaldo(Empleado $empleado, Equipo $equipo, array $datos = []): Respaldo
    {
        return Respaldo::create($datos + [
            'empleado_id' => $empleado->id,
            'equipo_id' => $equipo->id,
            'fecha' => today()->subDay(),
            'ubicacion' => 'NAS \\\\servidor\\respaldos',
        ]);
    }

    protected function actuarComoEncargado(): User
    {
        $usuario = User::factory()->encargado()->create();
        $this->actingAs($usuario);

        return $usuario;
    }

    protected function actuarComoAdministrador(): User
    {
        $usuario = User::factory()->administrador()->create();
        $this->actingAs($usuario);

        return $usuario;
    }
}
