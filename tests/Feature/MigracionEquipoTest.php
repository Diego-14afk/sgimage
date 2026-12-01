<?php

namespace Tests\Feature;

use App\Exceptions\ReglaNegocioException;
use App\Filament\Resources\MigracionesEquipo\Pages\CreateMigracionEquipo;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Models\MigracionEquipo;
use App\Services\AsignacionService;
use App\Services\MigracionEquipoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** RN-05: una migración (cambio de equipo) exige un respaldo previo registrado. */
class MigracionEquipoTest extends TestCase
{
    use RefreshDatabase;

    private Empleado $empleado;

    private Equipo $anterior;

    private Equipo $nuevo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actuarComoEncargado();

        $this->empleado = $this->crearEmpleado();
        $this->anterior = $this->crearEquipo(['numero_serie' => 'ANTERIOR']);
        $this->nuevo = $this->crearEquipo(['numero_serie' => 'NUEVO']);
        app(AsignacionService::class)->asignar($this->anterior, $this->empleado->id, today()->subMonth());
    }

    private function migrar(?int $respaldoId, string $destino = 'almacen', ?string $motivo = null): MigracionEquipo
    {
        return app(MigracionEquipoService::class)->migrar(
            $this->empleado->id, $this->anterior->id, $this->nuevo->id, $respaldoId, today(), $destino, $motivo,
        );
    }

    private function assertNadaCambio(): void
    {
        $this->assertSame(0, MigracionEquipo::count());
        $this->assertSame('asignado', $this->anterior->fresh()->estado);
        $this->assertSame($this->empleado->id, $this->anterior->fresh()->asignacionActual?->empleado_id);
        $this->assertSame('almacen', $this->nuevo->fresh()->estado);
    }

    public function test_sin_respaldo_la_migracion_se_rechaza(): void
    {
        try {
            $this->migrar(null);
            $this->fail('Se esperaba que la migración sin respaldo fuera rechazada.');
        } catch (ReglaNegocioException $e) {
            $this->assertStringContainsString('respaldo', $e->getMessage());
        }

        $this->assertNadaCambio();
    }

    public function test_el_formulario_no_guarda_sin_respaldo(): void
    {
        Livewire::test(CreateMigracionEquipo::class)
            ->fillForm([
                'empleado_id' => $this->empleado->id,
                'equipo_anterior_id' => $this->anterior->id,
                'equipo_nuevo_id' => $this->nuevo->id,
                'fecha' => today()->toDateString(),
                'destino_equipo_anterior' => 'almacen',
            ])
            ->call('create')
            ->assertHasFormErrors(['respaldo_id' => 'required']);

        $this->assertNadaCambio();
    }

    public function test_se_rechaza_un_respaldo_de_otro_empleado(): void
    {
        $otro = $this->crearEmpleado();
        $respaldoAjeno = $this->crearRespaldo($otro, $this->anterior);

        $this->expectException(ReglaNegocioException::class);

        try {
            $this->migrar($respaldoAjeno->id);
        } finally {
            $this->assertNadaCambio();
        }
    }

    public function test_se_rechaza_un_respaldo_posterior_al_cambio(): void
    {
        $respaldo = $this->crearRespaldo($this->empleado, $this->anterior, ['fecha' => today()]);

        $this->expectException(ReglaNegocioException::class);

        app(MigracionEquipoService::class)->migrar(
            $this->empleado->id, $this->anterior->id, $this->nuevo->id, $respaldo->id, today()->subDay(),
        );
    }

    public function test_con_respaldo_el_cambio_se_completa(): void
    {
        $usuario = auth()->user();
        $respaldo = $this->crearRespaldo($this->empleado, $this->anterior);

        $migracion = $this->migrar($respaldo->id);

        $this->assertSame($respaldo->id, $migracion->respaldo_id);
        $this->assertSame($usuario->id, $migracion->user_id);
        $this->assertSame('almacen', $this->anterior->fresh()->estado);
        $this->assertNull($this->anterior->fresh()->asignacionActual);
        $this->assertSame('asignado', $this->nuevo->fresh()->estado);
        $this->assertSame($this->empleado->id, $this->nuevo->fresh()->asignacionActual->empleado_id);
    }

    public function test_con_destino_baja_el_equipo_anterior_queda_dado_de_baja(): void
    {
        $respaldo = $this->crearRespaldo($this->empleado, $this->anterior);

        $this->migrar($respaldo->id, 'baja', 'Batería inflada');

        $anterior = $this->anterior->fresh();
        $this->assertSame('baja', $anterior->estado);
        $this->assertSame('Batería inflada', $anterior->motivo_baja);
        $this->assertSame('asignado', $this->nuevo->fresh()->estado);
    }

    public function test_si_falla_a_mitad_no_se_guarda_nada(): void
    {
        $respaldo = $this->crearRespaldo($this->empleado, $this->anterior);
        // Fallará al asignar el equipo nuevo, después de haber devuelto el anterior.
        $this->empleado->update(['activo' => false]);

        $this->expectException(ReglaNegocioException::class);

        try {
            $this->migrar($respaldo->id);
        } finally {
            $this->assertNadaCambio();
        }
    }

    public function test_el_formulario_con_respaldo_registra_el_cambio(): void
    {
        $respaldo = $this->crearRespaldo($this->empleado, $this->anterior);

        Livewire::test(CreateMigracionEquipo::class)
            ->fillForm([
                'empleado_id' => $this->empleado->id,
                'equipo_anterior_id' => $this->anterior->id,
                'respaldo_id' => $respaldo->id,
                'equipo_nuevo_id' => $this->nuevo->id,
                'fecha' => today()->toDateString(),
                'destino_equipo_anterior' => 'almacen',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1, MigracionEquipo::count());
        $this->assertSame('asignado', $this->nuevo->fresh()->estado);
    }
}
