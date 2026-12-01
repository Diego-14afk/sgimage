<?php

namespace Tests\Feature;

use App\Filament\Resources\Equipos\Pages\ListEquipos;
use App\Models\Asignacion;
use App\Models\Equipo;
use Database\Seeders\EquiposPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * ERS: respuestas en menos de 3 s con 2,000 equipos.
 */
class RendimientoTest extends TestCase
{
    use RefreshDatabase;

    private const LIMITE_MS = 3000;

    public function test_el_seeder_genera_2000_equipos_consistentes(): void
    {
        $this->actuarComoAdministrador();
        $this->seed(EquiposPruebaSeeder::class);

        $this->assertSame(2000, Equipo::where('numero_serie', 'like', 'PRB-%')->count());

        // Cada equipo asignado tiene exactamente una asignación activa; los demás, ninguna.
        $this->assertSame(Equipo::where('estado', 'asignado')->count(), Asignacion::whereNull('fecha_devolucion')->count());
        $this->assertSame(0, Asignacion::whereNull('fecha_devolucion')
            ->whereHas('equipo', fn ($q) => $q->where('estado', '!=', 'asignado'))->count());
        $this->assertSame(0, Equipo::where('estado', 'baja')->where(fn ($q) => $q->whereNull('fecha_baja')->orWhereNull('motivo_baja'))->count());

        // Correrlo otra vez no duplica nada.
        $this->seed(EquiposPruebaSeeder::class);
        $this->assertSame(2000, Equipo::where('numero_serie', 'like', 'PRB-%')->count());
    }

    public function test_la_lista_de_equipos_con_busqueda_carga_en_menos_de_3_segundos(): void
    {
        $this->actuarComoAdministrador();
        $this->seed(EquiposPruebaSeeder::class);

        $medir = function (string $nombre, callable $accion): void {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $inicio = hrtime(true);
            $accion();
            $ms = (hrtime(true) - $inicio) / 1e6;

            $this->assertLessThan(self::LIMITE_MS, $ms, "{$nombre} tardó {$ms} ms.");
            $this->assertLessThanOrEqual(12, count(DB::getQueryLog()), "{$nombre}: demasiadas consultas (¿N+1?).");
        };

        $medir('Página de equipos', fn () => $this->get('/admin/equipos')->assertOk());
        $medir('Página con búsqueda', fn () => $this->get('/admin/equipos?search=dell')->assertOk()->assertSee('PRB-'));

        $lista = Livewire::test(ListEquipos::class)->set('tableRecordsPerPage', 50);
        $medir('Búsqueda por modelo', fn () => $lista->set('tableSearch', 'thinkpad')->assertCanSeeTableRecords(
            Equipo::where('modelo', 'like', '%thinkpad%')->orderBy('numero_serie')->limit(5)->get()
        ));
        $medir('Búsqueda por activo', fn () => $lista->set('tableSearch', 'ACT-000777')->assertCountTableRecords(1));
        $medir('Búsqueda + filtro', fn () => $lista->set('tableSearch', 'hp')->set('tableFilters.estado.value', 'asignado'));
    }
}
