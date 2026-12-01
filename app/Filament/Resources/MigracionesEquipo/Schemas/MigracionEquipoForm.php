<?php

namespace App\Filament\Resources\MigracionesEquipo\Schemas;

use App\Filament\Resources\Respaldos\RespaldoResource;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Models\MigracionEquipo;
use App\Models\Respaldo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Formulario del flujo de cambio de equipo. Las reglas definitivas se
 * validan en App\Services\MigracionEquipoService al guardar.
 */
class MigracionEquipoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('1. Empleado y equipo actual')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('empleado_id')
                        ->label('Empleado')
                        ->helperText('Solo aparecen empleados activos con un equipo asignado.')
                        ->options(fn () => Empleado::where('activo', true)
                            ->whereHas('asignaciones', fn ($q) => $q->whereNull('fecha_devolucion'))
                            ->orderBy('nombre')->pluck('nombre', 'id'))
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set) {
                            // Propone su equipo actual (si solo tiene uno) y limpia el respaldo.
                            $equipos = self::equiposAsignados($state);
                            $set('equipo_anterior_id', $equipos->count() === 1 ? (string) $equipos->keys()->first() : null);
                            $set('respaldo_id', null);
                        }),
                    Select::make('equipo_anterior_id')
                        ->label('Equipo anterior (asignado)')
                        ->options(fn (Get $get) => self::equiposAsignados($get('empleado_id')))
                        ->disabled(fn (Get $get) => blank($get('empleado_id')))
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('respaldo_id', null)),
                ]),
            Section::make('2. Respaldo previo')
                ->description('Obligatorio: sin respaldo registrado no se permite el cambio de equipo.')
                ->columnSpanFull()
                ->schema([
                    Select::make('respaldo_id')
                        ->label('Respaldo')
                        ->options(fn (Get $get) => self::respaldosDisponibles($get('empleado_id'), $get('equipo_anterior_id')))
                        ->disabled(fn (Get $get) => blank($get('equipo_anterior_id')))
                        ->required()
                        ->validationMessages(['required' => 'Elija un respaldo. Si no existe, regístrelo primero en Respaldos.'])
                        ->helperText(fn (Get $get) => filled($get('equipo_anterior_id'))
                            && self::respaldosDisponibles($get('empleado_id'), $get('equipo_anterior_id'))->isEmpty()
                                ? new HtmlString('Este empleado no tiene respaldos disponibles de ese equipo. <a href="'
                                    .e(RespaldoResource::getUrl('create')).'" target="_blank" class="underline font-semibold">Registrar respaldo</a>')
                                : null),
                ]),
            Section::make('3. Equipo nuevo y destino del anterior')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('equipo_nuevo_id')
                        ->label('Equipo nuevo (en almacén)')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search) => Equipo::where('estado', 'almacen')
                            ->where(fn ($q) => $q->where('numero_serie', 'like', "%{$search}%")
                                ->orWhere('marca', 'like', "%{$search}%")
                                ->orWhere('modelo', 'like', "%{$search}%"))
                            ->orderBy('numero_serie')->limit(50)->get()
                            ->mapWithKeys(fn (Equipo $e) => [$e->id => self::etiquetaEquipo($e)]))
                        ->getOptionLabelUsing(fn ($value) => ($e = Equipo::find($value)) ? self::etiquetaEquipo($e) : null)
                        ->different('equipo_anterior_id')
                        ->required(),
                    DatePicker::make('fecha')
                        ->label('Fecha del cambio')
                        ->default(now())
                        ->maxDate(now())
                        ->required(),
                    Radio::make('destino_equipo_anterior')
                        ->label('¿Qué pasa con el equipo anterior?')
                        ->options(MigracionEquipo::DESTINOS)
                        ->default('almacen')
                        ->required()
                        ->live(),
                    Textarea::make('motivo_baja')
                        ->label('Motivo de la baja del equipo anterior')
                        ->visible(fn (Get $get) => $get('destino_equipo_anterior') === 'baja')
                        ->required(fn (Get $get) => $get('destino_equipo_anterior') === 'baja')
                        ->maxLength(1000),
                    Textarea::make('observaciones')
                        ->label('Observaciones')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function etiquetaEquipo(Equipo $equipo): string
    {
        return "{$equipo->numero_serie} — {$equipo->marca} {$equipo->modelo}";
    }

    /** Equipos asignados actualmente al empleado. */
    private static function equiposAsignados(?string $empleadoId)
    {
        if (blank($empleadoId)) {
            return collect();
        }

        return Equipo::whereHas('asignacionActual', fn ($q) => $q->where('empleado_id', $empleadoId))
            ->orderBy('numero_serie')->get()
            ->mapWithKeys(fn (Equipo $e) => [$e->id => self::etiquetaEquipo($e)]);
    }

    /** Respaldos del empleado sobre ese equipo que aún no se usaron en otra migración. */
    private static function respaldosDisponibles(?string $empleadoId, ?string $equipoId)
    {
        if (blank($empleadoId) || blank($equipoId)) {
            return collect();
        }

        return Respaldo::where('empleado_id', $empleadoId)
            ->where('equipo_id', $equipoId)
            ->whereDoesntHave('migracion')
            ->orderByDesc('fecha')->get()
            ->mapWithKeys(fn (Respaldo $r) => [$r->id => $r->fecha->format('d/m/Y').' — '.$r->ubicacion]);
    }
}
