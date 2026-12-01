<?php

namespace App\Filament\Resources\Respaldos\Tables;

use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class RespaldosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['empleado', 'equipo', 'usuario']))
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('empleado.nombre')
                    ->label('Empleado')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('equipo.numero_serie')
                    ->label('Equipo')
                    ->description(fn ($record) => trim("{$record->equipo?->marca} {$record->equipo?->modelo}"))
                    ->searchable(),
                TextColumn::make('ubicacion')
                    ->label('Ubicación')
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->ubicacion),
                TextColumn::make('usuario.name')
                    ->label('Registró')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('observaciones')
                    ->label('Observaciones')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('fecha', 'desc')
            ->filters([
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
                EditAction::make(),
            ]);
    }
}
