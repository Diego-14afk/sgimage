<?php

namespace Tests\Feature;

use App\Filament\Resources\Equipos\Pages\CreateEquipo;
use App\Filament\Resources\Equipos\Pages\EditEquipo;
use App\Models\Equipo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** RN-01: número de serie único por equipo. */
class NumeroSerieUnicoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actuarComoEncargado();
    }

    public function test_el_formulario_rechaza_un_numero_de_serie_duplicado(): void
    {
        $this->crearEquipo(['numero_serie' => 'ABC-123']);

        Livewire::test(CreateEquipo::class)
            ->fillForm([
                'numero_serie' => 'ABC-123',
                'tipo' => 'laptop',
                'marca' => 'HP',
                'modelo' => 'EliteBook',
            ])
            ->call('create')
            ->assertHasFormErrors(['numero_serie' => 'unique']);

        $this->assertSame(1, Equipo::where('numero_serie', 'ABC-123')->count());
    }

    public function test_el_formulario_acepta_un_numero_de_serie_nuevo(): void
    {
        Livewire::test(CreateEquipo::class)
            ->fillForm([
                'numero_serie' => 'NUEVO-001',
                'tipo' => 'laptop',
                'marca' => 'HP',
                'modelo' => 'EliteBook',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $equipo = Equipo::where('numero_serie', 'NUEVO-001')->first();
        $this->assertNotNull($equipo);
        $this->assertSame('almacen', $equipo->estado);
    }

    public function test_al_editar_no_choca_con_su_propio_numero_de_serie(): void
    {
        $equipo = $this->crearEquipo(['numero_serie' => 'PROPIO-1']);

        Livewire::test(EditEquipo::class, ['record' => $equipo->getRouteKey()])
            ->fillForm(['marca' => 'Lenovo'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Lenovo', $equipo->fresh()->marca);
    }

    public function test_al_editar_no_puede_tomar_la_serie_de_otro_equipo(): void
    {
        $this->crearEquipo(['numero_serie' => 'OCUPADA']);
        $equipo = $this->crearEquipo(['numero_serie' => 'LIBRE']);

        Livewire::test(EditEquipo::class, ['record' => $equipo->getRouteKey()])
            ->fillForm(['numero_serie' => 'OCUPADA'])
            ->call('save')
            ->assertHasFormErrors(['numero_serie' => 'unique']);

        $this->assertSame('LIBRE', $equipo->fresh()->numero_serie);
    }

    public function test_la_base_de_datos_tambien_rechaza_la_serie_duplicada(): void
    {
        $this->crearEquipo(['numero_serie' => 'DUP-1']);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->crearEquipo(['numero_serie' => 'DUP-1']);
    }
}
