<?php

namespace Tests\Feature;

use App\Filament\Pages\ImportarExcel;
use App\Models\Asignacion;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Services\Importacion\ImportacionService;
use App\Services\Importacion\ResultadoHoja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Importación desde Excel con el archivo de datos de prueba del proyecto
 * (tests/Fixtures/Datos_Prueba_Inventario.xlsx).
 */
class ImportacionExcelTest extends TestCase
{
    use RefreshDatabase;

    private const ARCHIVO = __DIR__.'/../Fixtures/Datos_Prueba_Inventario.xlsx';

    private function importar(?array $hojas = null): array
    {
        $resultados = app(ImportacionService::class)->importar(self::ARCHIVO, $hojas);

        return collect($resultados)->keyBy(fn (ResultadoHoja $r) => $r->hoja)->all();
    }

    public function test_detecta_las_hojas_y_su_tipo(): void
    {
        $hojas = app(ImportacionService::class)->detectarHojas(self::ARCHIVO);

        $this->assertNull($hojas['Instrucciones']['tipo']);
        $this->assertSame(['tipo' => 'empleados', 'filas' => 18], $hojas['Empleados']);
        $this->assertSame(['tipo' => 'equipos', 'filas' => 40], $hojas['Equipos']);
        $this->assertSame(['tipo' => 'equipos', 'filas' => 4], $hojas['Pruebas_errores']);
    }

    public function test_importa_empleados_y_crea_los_departamentos(): void
    {
        $this->actuarComoAdministrador();

        $r = $this->importar(['Empleados'])['Empleados'];

        $this->assertSame(18, $r->importadas);
        $this->assertSame([], $r->rechazadas);
        $this->assertSame(18, Empleado::count());
        $this->assertSame(6, Departamento::count());
        $this->assertSame('Sistemas', Empleado::where('numero_empleado', 'E1001')->first()->departamento->nombre);
    }

    public function test_no_duplica_empleados_existentes_ni_los_modifica(): void
    {
        $this->actuarComoAdministrador();
        $existente = $this->crearEmpleado(['numero_empleado' => 'E1001', 'nombre' => 'Nombre original']);

        $r = $this->importar(['Empleados'])['Empleados'];

        $this->assertSame(17, $r->importadas);
        $this->assertCount(1, $r->omitidas);
        $this->assertSame('E1001', $r->omitidas[0]['clave']);
        $this->assertSame(1, Empleado::where('numero_empleado', 'E1001')->count());
        $this->assertSame('Nombre original', $existente->fresh()->nombre);

        // Una segunda importación completa no duplica nada.
        $r2 = $this->importar(['Empleados'])['Empleados'];
        $this->assertSame(0, $r2->importadas);
        $this->assertCount(18, $r2->omitidas);
        $this->assertSame(18, Empleado::count());
    }

    public function test_importa_equipos_con_asignacion_o_en_almacen(): void
    {
        $admin = $this->actuarComoAdministrador();

        $r = $this->importar(['Empleados', 'Equipos'])['Equipos'];

        $this->assertSame(40, $r->importadas);
        $this->assertSame([], $r->rechazadas);
        $this->assertSame(40, Equipo::count());

        // Fila 2 del Excel: 2MBYLYPHTP asignado a E1016.
        $asignado = Equipo::where('numero_serie', '2MBYLYPHTP')->first();
        $this->assertSame('asignado', $asignado->estado);
        $this->assertSame('E1016', $asignado->asignacionActual->empleado->numero_empleado);
        $this->assertTrue($asignado->asignacionActual->fecha_asignacion->isToday(), 'Se usa la fecha de la importación.');
        $this->assertSame($admin->id, $asignado->asignacionActual->user_id);
        $this->assertSame($admin->id, $asignado->created_by);
        $this->assertSame('2025-05-19', $asignado->fecha_adquisicion->toDateString());

        // Sin empleado: en almacén y sin asignación.
        $enAlmacen = Equipo::where('estado', 'almacen')->get();
        $this->assertGreaterThan(0, $enAlmacen->count());
        $this->assertSame(0, Asignacion::whereIn('equipo_id', $enAlmacen->pluck('id'))->count());

        $this->assertSame(Equipo::where('estado', 'asignado')->count(), Asignacion::whereNull('fecha_devolucion')->count());
    }

    public function test_las_filas_con_error_se_rechazan_con_su_motivo_sin_detener_las_demas(): void
    {
        $this->actuarComoAdministrador();
        $this->importar(['Empleados', 'Equipos']);
        $antes = Equipo::count();

        $r = $this->importar(['Pruebas_errores'])['Pruebas_errores'];

        $this->assertSame(0, $r->importadas);
        $this->assertCount(4, $r->rechazadas);
        $this->assertSame($antes, Equipo::count());

        $motivos = collect($r->rechazadas)->keyBy('fila')->map(fn ($f) => $f['motivo']);
        $this->assertStringContainsString('2MBYLYPHTP ya existe', $motivos[2]);
        $this->assertStringContainsString("Tipo 'tablet' no válido", $motivos[3]);
        $this->assertStringContainsString('empleado E9999 no existe', $motivos[4]);
        $this->assertStringContainsString('Falta el número de serie', $motivos[5]);
    }

    public function test_una_fila_mala_no_impide_importar_las_buenas_de_la_misma_hoja(): void
    {
        $this->actuarComoAdministrador();
        // Sin importar empleados: las filas de Equipos con empleado se rechazan, las demás entran.
        $r = $this->importar(['Equipos'])['Equipos'];

        $this->assertGreaterThan(0, $r->importadas);
        $this->assertGreaterThan(0, count($r->rechazadas));
        $this->assertSame(40, $r->importadas + count($r->rechazadas));
        $this->assertSame($r->importadas, Equipo::count());
        $this->assertSame(0, Asignacion::count());
    }

    public function test_los_empleados_se_procesan_antes_que_los_equipos(): void
    {
        $this->actuarComoAdministrador();

        // Se pide primero Equipos, pero igual se importan antes los empleados.
        $resultados = $this->importar(['Equipos', 'Empleados']);

        $this->assertSame(['Empleados', 'Equipos'], array_keys($resultados));
        $this->assertSame(40, $resultados['Equipos']->importadas);
    }

    // ---- Página y permisos ----

    public function test_el_administrador_puede_abrir_la_pagina(): void
    {
        $this->actuarComoAdministrador();

        $this->get('/admin/importar-excel')->assertOk();
        $this->get('/admin')->assertSee('/admin/importar-excel', escape: false);
    }

    public function test_el_encargado_no_puede_importar(): void
    {
        $this->actuarComoEncargado();

        $this->get('/admin/importar-excel')->assertForbidden();
        $this->get('/admin')->assertDontSee('/admin/importar-excel', escape: false);
    }

    public function test_importacion_desde_la_pagina_muestra_el_resumen(): void
    {
        $this->actuarComoAdministrador();
        $archivo = UploadedFile::fake()->createWithContent('Datos_Prueba_Inventario.xlsx', file_get_contents(self::ARCHIVO));

        Livewire::test(ImportarExcel::class)
            ->set('data.archivo', $archivo)
            ->assertSet('data.hojas', ['Empleados', 'Equipos', 'Pruebas_errores'])
            ->call('importar')
            ->assertHasNoFormErrors()
            ->assertNotified('Importación terminada')
            ->assertSee('Filas rechazadas')
            ->assertSee("Tipo 'tablet' no válido")
            ->assertSee('El empleado E9999 no existe');

        $this->assertSame(18, Empleado::count());
        $this->assertSame(40, Equipo::count());
    }
}
