<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Empleados\EmpleadoResource;
use App\Filament\Resources\Equipos\EquipoResource;
use App\Models\Asignacion;
use App\Models\Equipo;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Tabla del dashboard: las 10 asignaciones más recientes.
 */
class UltimasAsignaciones extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Últimas 10 asignaciones')
            ->query(fn () => Asignacion::query()
                ->with(['equipo', 'empleado.departamento', 'usuario'])
                ->latest('fecha_asignacion')
                ->latest('id')
                ->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('fecha_asignacion')
                    ->label('Fecha')
                    ->date('d/m/Y'),
                TextColumn::make('equipo.numero_serie')
                    ->label('Equipo')
                    ->description(fn (Asignacion $record) => trim(
                        (Equipo::TIPOS[$record->equipo?->tipo] ?? '')." · {$record->equipo?->marca} {$record->equipo?->modelo}", ' ·'
                    ))
                    ->url(fn (Asignacion $record) => $record->equipo ? EquipoResource::getUrl('edit', ['record' => $record->equipo]) : null),
                TextColumn::make('empleado.nombre')
                    ->label('Empleado')
                    ->description(fn (Asignacion $record) => $record->empleado?->departamento?->nombre)
                    ->url(fn (Asignacion $record) => $record->empleado ? EmpleadoResource::getUrl('edit', ['record' => $record->empleado]) : null),
                TextColumn::make('situacion')
                    ->label('Situación')
                    ->badge()
                    ->state(fn (Asignacion $record) => $record->fecha_devolucion
                        ? 'Devuelto el '.$record->fecha_devolucion->format('d/m/Y')
                        : 'Activa')
                    ->color(fn (Asignacion $record) => $record->fecha_devolucion ? 'gray' : 'success'),
                TextColumn::make('usuario.name')
                    ->label('Registró')
                    ->placeholder('No registrado'),
            ])
            ->emptyStateHeading('Todavía no hay asignaciones');
    }
}
