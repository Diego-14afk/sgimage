<?php

namespace App\Filament\Resources\MigracionesEquipo\Tables;

use App\Models\MigracionEquipo;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class MigracionesEquipoTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['empleado', 'equipoAnterior', 'equipoNuevo', 'respaldo', 'usuario']))
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('empleado.nombre')
                    ->label('Empleado')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('equipoAnterior.numero_serie')
                    ->label('Equipo anterior')
                    ->description(fn ($record) => "{$record->equipoAnterior?->marca} {$record->equipoAnterior?->modelo}")
                    ->searchable(),
                TextColumn::make('destino_equipo_anterior')
                    ->label('Destino')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state === 'baja' ? 'Baja' : 'Almacén')
                    ->color(fn (?string $state) => $state === 'baja' ? 'danger' : 'info'),
                TextColumn::make('equipoNuevo.numero_serie')
                    ->label('Equipo nuevo')
                    ->description(fn ($record) => "{$record->equipoNuevo?->marca} {$record->equipoNuevo?->modelo}")
                    ->searchable(),
                TextColumn::make('respaldo.fecha')
                    ->label('Respaldo')
                    ->date('d/m/Y')
                    ->tooltip(fn ($record) => $record->respaldo?->ubicacion),
                TextColumn::make('usuario.name')
                    ->label('Registró')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->defaultSort('fecha', 'desc')
            ->filters([
                SelectFilter::make('destino_equipo_anterior')
                    ->label('Destino del equipo anterior')
                    ->options(MigracionEquipo::DESTINOS),
                Filter::make('fecha')
                    ->label('Fecha')
                    ->schema([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn (Builder $q, $fecha) => $q->whereDate('fecha', '>=', $fecha))
                        ->when($data['hasta'] ?? null, fn (Builder $q, $fecha) => $q->whereDate('fecha', '<=', $fecha)))
                    ->indicateUsing(function (array $data): array {
                        $indicadores = [];
                        if ($data['desde'] ?? null) {
                            $indicadores[] = Indicator::make('Desde '.Carbon::parse($data['desde'])->format('d/m/Y'))->removeField('desde');
                        }
                        if ($data['hasta'] ?? null) {
                            $indicadores[] = Indicator::make('Hasta '.Carbon::parse($data['hasta'])->format('d/m/Y'))->removeField('hasta');
                        }

                        return $indicadores;
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
