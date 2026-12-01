<?php

namespace Tests\Feature;

use App\Exceptions\ReglaNegocioException;
use App\Filament\Resources\Equipos\Pages\ListEquipos;
use App\Models\Asignacion;
use App\Services\AsignacionService;
use App\Services\BajaService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * RN: no se puede asignar un equipo en baja.
 * RN: solo una asignación activa por equipo.
 */
class AsignacionReglasTest extends TestCase
{
    use RefreshDatabase;

    private AsignacionService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actuarComoEncargado();
        $this->servicio = app(AsignacionService::class);
    }

    // ---- Equipo en baja ----

    public function test_no_se_puede_asignar_un_equipo_dado_de_baja(): void
    {
        $equipo = $this->crearEquipo();
        app(BajaService::class)->darDeBaja($equipo, today(), 'Daño irreparable');

        try {
            $this->servicio->asignar($equipo->fresh(), $this->crearEmpleado()->id, today());
            $this->fail('Se esperaba que la asignación fuera rechazada.');
        } catch (ReglaNegocioException $e) {
            $this->assertStringContainsString('dado de baja', $e->getMessage());
        }

        $this->assertSame('baja', $equipo->fresh()->estado);
        $this->assertSame(0, Asignacion::count());
    }

    public function test_la_accion_asignar_no_aparece_en_equipos_en_baja(): void
    {
        $equipo = $this->crearEquipo();
        app(BajaService::class)->darDeBaja($equipo, today(), 'Obsoleto');

        Livewire::test(ListEquipos::class)
            ->assertActionHidden(TestAction::make('asignar')->table($equipo->fresh()));
    }

    public function test_la_accion_asignar_si_aparece_en_equipos_en_almacen(): void
    {
        $equipo = $this->crearEquipo();

        Livewire::test(ListEquipos::class)
            ->assertActionVisible(TestAction::make('asignar')->table($equipo));
    }

    public function test_un_equipo_asignado_no_se_puede_dar_de_baja(): void
    {
        $equipo = $this->crearEquipo();
        $this->servicio->asignar($equipo, $this->crearEmpleado()->id, today());

        $this->expectException(ReglaNegocioException::class);

        app(BajaService::class)->darDeBaja($equipo->fresh(), today(), 'Roto');
    }

    // ---- Una sola asignación activa ----

    public function test_asignar_crea_la_asignacion_y_cambia_el_estado(): void
    {
        $usuario = auth()->user();
        $equipo = $this->crearEquipo();
        $empleado = $this->crearEmpleado();

        $asignacion = $this->servicio->asignar($equipo, $empleado->id, today());

        $this->assertSame('asignado', $equipo->fresh()->estado);
        $this->assertNull($asignacion->fecha_devolucion);
        $this->assertSame($usuario->id, $asignacion->user_id);
        $this->assertSame($empleado->id, $asignacion->empleado_id);
    }

    public function test_no_se_puede_asignar_un_equipo_que_ya_tiene_asignacion_activa(): void
    {
        $equipo = $this->crearEquipo();
        $this->servicio->asignar($equipo, $this->crearEmpleado()->id, today());

        try {
            $this->servicio->asignar($equipo->fresh(), $this->crearEmpleado()->id, today());
            $this->fail('Se esperaba que la segunda asignación fuera rechazada.');
        } catch (ReglaNegocioException $e) {
            $this->assertStringContainsString('asignación activa', $e->getMessage());
        }

        $this->assertSame(1, Asignacion::where('equipo_id', $equipo->id)->whereNull('fecha_devolucion')->count());
    }

    public function test_se_rechaza_aunque_el_estado_diga_almacen_si_hay_asignacion_activa(): void
    {
        $equipo = $this->crearEquipo();
        $this->servicio->asignar($equipo, $this->crearEmpleado()->id, today());
        // Dato inconsistente simulado: el estado dice almacén pero hay asignación activa.
        $equipo->newQuery()->whereKey($equipo->id)->update(['estado' => 'almacen']);

        $this->expectException(ReglaNegocioException::class);

        $this->servicio->asignar($equipo->fresh(), $this->crearEmpleado()->id, today());
    }

    public function test_la_base_de_datos_impide_dos_asignaciones_activas(): void
    {
        $equipo = $this->crearEquipo();
        $datos = ['equipo_id' => $equipo->id, 'fecha_asignacion' => today()];

        Asignacion::create($datos + ['empleado_id' => $this->crearEmpleado()->id]);

        $this->expectException(UniqueConstraintViolationException::class);

        Asignacion::create($datos + ['empleado_id' => $this->crearEmpleado()->id]);
    }

    public function test_despues_de_devolver_se_puede_asignar_de_nuevo(): void
    {
        $equipo = $this->crearEquipo();
        $this->servicio->asignar($equipo, $this->crearEmpleado()->id, today()->subDays(3));
        $this->servicio->devolver($equipo->fresh(), today());

        $this->assertSame('almacen', $equipo->fresh()->estado);

        $this->servicio->asignar($equipo->fresh(), $this->crearEmpleado()->id, today());

        $this->assertSame('asignado', $equipo->fresh()->estado);
        $this->assertSame(2, Asignacion::where('equipo_id', $equipo->id)->count());
        $this->assertSame(1, Asignacion::where('equipo_id', $equipo->id)->whereNull('fecha_devolucion')->count());
    }

    public function test_la_accion_asignar_desde_la_tabla_aplica_la_regla(): void
    {
        $equipo = $this->crearEquipo();
        $empleado = $this->crearEmpleado();

        Livewire::test(ListEquipos::class)
            ->callAction(TestAction::make('asignar')->table($equipo), [
                'empleado_id' => $empleado->id,
                'fecha_asignacion' => today()->toDateString(),
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Equipo asignado');

        $this->assertSame('asignado', $equipo->fresh()->estado);

        // Ya asignado: la acción desaparece.
        Livewire::test(ListEquipos::class)
            ->assertActionHidden(TestAction::make('asignar')->table($equipo->fresh()));
    }
}
