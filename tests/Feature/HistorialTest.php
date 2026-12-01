<?php

namespace Tests\Feature;

use App\Filament\Resources\Empleados\Pages\EditEmpleado;
use App\Filament\Resources\Empleados\RelationManagers\EquiposRelationManager;
use App\Filament\Resources\Equipos\Pages\EditEquipo;
use App\Filament\Resources\Equipos\RelationManagers\HistorialRelationManager;
use App\Models\User;
use App\Services\AsignacionService;
use App\Services\BajaService;
use App\Services\HistorialEquipoService;
use App\Services\MigracionEquipoService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pestaña Historial del equipo y pestaña Equipos del empleado.
 */
class HistorialTest extends TestCase
{
    use RefreshDatabase;

    private function como(string $nombre): User
    {
        $usuario = User::factory()->encargado()->create(['name' => $nombre]);
        $this->actingAs($usuario);

        return $usuario;
    }

    public function test_el_historial_del_equipo_muestra_todos_los_movimientos_en_orden_con_su_responsable(): void
    {
        $asignaciones = app(AsignacionService::class);

        $this->como('Ana Alta');
        $equipo = $this->crearEquipo(['numero_serie' => 'HIST-1']);
        $nuevo = $this->crearEquipo(['numero_serie' => 'HIST-NUEVO']);
        $juan = $this->crearEmpleado(['nombre' => 'Juan Pérez', 'numero_empleado' => 'E1']);
        $maria = $this->crearEmpleado(['nombre' => 'María López', 'numero_empleado' => 'E2']);

        $this->como('Beto Asigna');
        $asignaciones->asignar($equipo, $juan->id, today()->subDays(10), 'Entrega inicial');

        $this->como('Carla Recibe');
        $asignaciones->devolver($equipo, today()->subDays(8), 'Pantalla rayada');

        $this->como('Beto Asigna');
        $asignaciones->asignar($equipo->fresh(), $maria->id, today()->subDays(5));

        // Cambio de equipo de María: el anterior se da de baja.
        $this->como('Diana Migra');
        $respaldo = $this->crearRespaldo($maria, $equipo, ['ubicacion' => 'NAS-01', 'fecha' => today()->subDays(3)]);
        app(MigracionEquipoService::class)->migrar(
            $maria->id, $equipo->id, $nuevo->id, $respaldo->id, today()->subDays(2), 'baja', 'Batería dañada',
        );

        $eventos = array_values(app(HistorialEquipoService::class)->eventos($equipo->fresh()));

        $this->assertSame(
            ['registro', 'asignacion', 'devolucion', 'asignacion', 'devolucion', 'migracion', 'baja'],
            array_column($eventos, 'evento'),
        );
        $this->assertSame(
            ['Ana Alta', 'Beto Asigna', 'Carla Recibe', 'Beto Asigna', 'Diana Migra', 'Diana Migra', 'Diana Migra'],
            array_column($eventos, 'responsable'),
        );

        $this->assertSame(today()->subDays(10)->toDateString(), $eventos[1]['fecha']);
        $this->assertStringContainsString('Juan Pérez (E1)', $eventos[1]['detalle']);
        $this->assertSame('Entrega inicial', $eventos[1]['observaciones']);
        $this->assertSame('Pantalla rayada', $eventos[2]['observaciones'], 'Las observaciones de la devolución van en su propio evento.');
        $this->assertStringContainsString('HIST-NUEVO', $eventos[5]['detalle']);
        $this->assertStringContainsString('se da de baja', $eventos[5]['detalle']);
        $this->assertStringContainsString('NAS-01', $eventos[5]['detalle']);
        $this->assertSame(today()->subDays(2)->toDateString(), $eventos[6]['fecha']);
        $this->assertSame('Motivo: Batería dañada', $eventos[6]['detalle']);

        // El equipo nuevo: registro, cambio de equipo y asignación a María.
        $eventosNuevo = array_values(app(HistorialEquipoService::class)->eventos($nuevo->fresh()));
        $this->assertSame(['registro', 'migracion', 'asignacion'], array_column($eventosNuevo, 'evento'));
        $this->assertStringContainsString('en sustitución del equipo HIST-1', $eventosNuevo[1]['detalle']);
        $this->assertStringContainsString('María López', $eventosNuevo[2]['detalle']);
    }

    public function test_se_registra_quien_devuelve_y_quien_da_de_baja(): void
    {
        $this->como('Uno');
        $equipo = $this->crearEquipo();
        $empleado = $this->crearEmpleado();
        app(AsignacionService::class)->asignar($equipo, $empleado->id, today());

        $recibe = $this->como('Dos');
        $asignacion = app(AsignacionService::class)->devolver($equipo, today());
        $this->assertSame($recibe->id, $asignacion->fresh()->devuelto_por);

        $baja = $this->como('Tres');
        app(BajaService::class)->darDeBaja($equipo->fresh(), today(), 'Obsoleto');
        $this->assertSame($baja->id, $equipo->fresh()->baja_por);
    }

    public function test_la_pestana_historial_se_muestra_en_la_pantalla_del_equipo(): void
    {
        $this->como('Encargado Uno');
        $equipo = $this->crearEquipo(['numero_serie' => 'PANT-1']);
        $empleado = $this->crearEmpleado(['nombre' => 'Rosa Díaz']);
        app(AsignacionService::class)->asignar($equipo, $empleado->id, today()->subDay());

        $this->get("/admin/equipos/{$equipo->id}/edit")->assertOk()->assertSee('Historial');

        Livewire::test(HistorialRelationManager::class, ['ownerRecord' => $equipo, 'pageClass' => EditEquipo::class])
            ->assertOk()
            ->assertSee('Asignación')
            ->assertSee('Asignado a Rosa Díaz.')
            ->assertSee('Encargado Uno')
            ->assertDontSee('Devolución');
    }

    public function test_el_historial_se_actualiza_al_devolver_desde_la_pantalla_del_equipo(): void
    {
        $this->como('Encargado Uno');
        $equipo = $this->crearEquipo();
        $empleado = $this->crearEmpleado();
        app(AsignacionService::class)->asignar($equipo, $empleado->id, today()->subDay());

        Livewire::test(EditEquipo::class, ['record' => $equipo->getRouteKey()])
            ->callAction('devolver', ['fecha_devolucion' => today()->toDateString()])
            ->assertDispatched('equipo-actualizado');

        Livewire::test(HistorialRelationManager::class, ['ownerRecord' => $equipo, 'pageClass' => EditEquipo::class])
            ->assertSee('Devolución')
            ->assertSee('regresa al almacén');
    }

    public function test_la_pestana_equipos_del_empleado_muestra_los_actuales_y_los_anteriores(): void
    {
        $this->como('Encargado Uno');
        $empleado = $this->crearEmpleado();
        $actual = $this->crearEquipo(['numero_serie' => 'ACTUAL-1']);
        $anterior = $this->crearEquipo(['numero_serie' => 'ANTERIOR-1']);
        $ajeno = $this->crearEquipo(['numero_serie' => 'AJENO-1']);

        $servicio = app(AsignacionService::class);
        $servicio->asignar($anterior, $empleado->id, today()->subDays(20));
        $servicio->devolver($anterior, today()->subDays(10));
        $servicio->asignar($actual, $empleado->id, today()->subDays(9));
        $servicio->asignar($ajeno, $this->crearEmpleado()->id, today());

        $this->get("/admin/empleados/{$empleado->id}/edit")->assertOk()->assertSee('Equipos');

        $componente = Livewire::test(EquiposRelationManager::class, ['ownerRecord' => $empleado, 'pageClass' => EditEmpleado::class])
            ->assertOk()
            ->assertSeeInOrder(['ACTUAL-1', 'ANTERIOR-1'])
            ->assertSee('Actual')
            ->assertSee('Anterior')
            ->assertDontSee('AJENO-1');

        $actualAsignacion = $actual->asignacionActual;
        $anteriorAsignacion = $anterior->asignaciones()->first();

        $componente->filterTable('actual', true)
            ->assertCanSeeTableRecords([$actualAsignacion])
            ->assertCanNotSeeTableRecords([$anteriorAsignacion]);

        $componente->filterTable('actual', false)
            ->assertCanSeeTableRecords([$anteriorAsignacion])
            ->assertCanNotSeeTableRecords([$actualAsignacion]);
    }
}
