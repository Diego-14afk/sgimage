<?php

namespace Tests\Feature;

use App\Filament\Resources\Departamentos\DepartamentoResource;
use App\Filament\Resources\Empleados\EmpleadoResource;
use App\Filament\Resources\Equipos\EquipoResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\EquiposPorEstado;
use App\Filament\Widgets\UltimasAsignaciones;
use App\Models\Asignacion;
use App\Services\AsignacionService;
use App\Services\BajaService;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Búsqueda global (equipos y empleados) y widgets del dashboard.
 */
class DashboardYBusquedaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string> títulos de los resultados de la búsqueda global de un recurso */
    private function buscar(string $recurso, string $termino): array
    {
        return $recurso::getGlobalSearchResults($termino)
            ->map(fn (GlobalSearchResult $r) => (string) $r->title)
            ->values()
            ->all();
    }

    // ---- Búsqueda global ----

    public function test_busqueda_global_de_equipos_por_serie_marca_modelo_y_activo(): void
    {
        $this->actuarComoEncargado();
        $this->crearEquipo(['numero_serie' => 'ABC123', 'marca' => 'Lenovo', 'modelo' => 'ThinkPad T14', 'numero_activo' => 'ACT-777']);
        $this->crearEquipo(['numero_serie' => 'XYZ999', 'marca' => 'HP', 'modelo' => 'EliteDesk', 'numero_activo' => 'ACT-888']);

        $this->assertSame(['ABC123 · Lenovo ThinkPad T14'], $this->buscar(EquipoResource::class, 'abc1'));
        $this->assertSame(['ABC123 · Lenovo ThinkPad T14'], $this->buscar(EquipoResource::class, 'lenovo'));
        $this->assertSame(['XYZ999 · HP EliteDesk'], $this->buscar(EquipoResource::class, 'elitedesk'));
        $this->assertSame(['XYZ999 · HP EliteDesk'], $this->buscar(EquipoResource::class, 'ACT-888'));
        $this->assertSame([], $this->buscar(EquipoResource::class, 'no-existe'));
    }

    public function test_el_resultado_de_un_equipo_muestra_estado_y_a_quien_esta_asignado(): void
    {
        $this->actuarComoEncargado();
        $equipo = $this->crearEquipo(['numero_serie' => 'DET-1']);
        $empleado = $this->crearEmpleado(['nombre' => 'Laura Méndez']);
        app(AsignacionService::class)->asignar($equipo, $empleado->id, today());

        $resultado = EquipoResource::getGlobalSearchResults('DET-1')->first();

        $this->assertSame('Asignado', $resultado->details['Estado']);
        $this->assertSame('Laura Méndez', $resultado->details['Asignado a']);
        $this->assertSame(EquipoResource::getUrl('edit', ['record' => $equipo]), $resultado->url);
    }

    public function test_busqueda_global_de_empleados_por_nombre_y_numero(): void
    {
        $this->actuarComoEncargado();
        $this->crearEmpleado(['nombre' => 'Regina Aguilar', 'numero_empleado' => 'E1016']);
        $this->crearEmpleado(['nombre' => 'Sergio Zamora', 'numero_empleado' => 'E1013']);

        $this->assertSame(['Regina Aguilar'], $this->buscar(EmpleadoResource::class, 'regina'));
        $this->assertSame(['Sergio Zamora'], $this->buscar(EmpleadoResource::class, 'E1013'));

        $detalles = EmpleadoResource::getGlobalSearchResults('E1016')->first()->details;
        $this->assertSame('E1016', $detalles['No. empleado']);
        $this->assertSame('Sistemas', $detalles['Departamento']);
    }

    public function test_la_busqueda_global_solo_incluye_equipos_y_empleados(): void
    {
        $this->actuarComoAdministrador();

        $this->assertTrue(EquipoResource::canGloballySearch());
        $this->assertTrue(EmpleadoResource::canGloballySearch());
        $this->assertFalse(DepartamentoResource::canGloballySearch());
        $this->assertFalse(UserResource::canGloballySearch());

        $this->get('/admin')->assertOk()->assertSee('fi-global-search', escape: false);
    }

    // ---- Dashboard ----

    public function test_las_tarjetas_muestran_el_total_de_equipos_por_estado(): void
    {
        $this->actuarComoEncargado();
        $empleado = $this->crearEmpleado();
        $this->crearEquipo();
        $this->crearEquipo();
        app(AsignacionService::class)->asignar($this->crearEquipo(), $empleado->id, today());
        app(BajaService::class)->darDeBaja($this->crearEquipo(), today(), 'Obsoleto');

        $widget = Livewire::test(EquiposPorEstado::class)->assertOk()->instance();
        $stats = (new ReflectionMethod($widget, 'getStats'))->invoke($widget);

        $this->assertSame(
            ['En almacén' => '2', 'Asignado' => '1', 'Baja' => '1'],
            collect($stats)->mapWithKeys(fn (Stat $s) => [(string) $s->getLabel() => (string) $s->getValue()])->all(),
        );
        $this->assertStringContainsString('filters[estado][value]=almacen', urldecode($stats[0]->getUrl()));
    }

    public function test_la_tabla_muestra_solo_las_ultimas_10_asignaciones(): void
    {
        $this->actuarComoEncargado();
        $empleado = $this->crearEmpleado();
        $servicio = app(AsignacionService::class);

        // 12 asignaciones con fechas distintas: de hace 12 días a hace 1 día.
        foreach (range(12, 1) as $dias) {
            $servicio->asignar($this->crearEquipo(['numero_serie' => "ULT-{$dias}"]), $empleado->id, today()->subDays($dias));
        }

        $todas = Asignacion::orderByDesc('fecha_asignacion')->get();

        Livewire::test(UltimasAsignaciones::class)
            ->assertOk()
            ->assertSee('Últimas 10 asignaciones')
            ->assertCanSeeTableRecords($todas->take(10), inOrder: true)
            ->assertCanNotSeeTableRecords($todas->slice(10));
    }

    public function test_el_dashboard_carga_para_ambos_roles(): void
    {
        $this->actuarComoEncargado();
        $this->get('/admin')->assertOk()->assertDontSee('filament-info-widget', escape: false);

        $this->actuarComoAdministrador();
        $this->get('/admin')->assertOk();
    }
}
