<?php

namespace App\Filament\Resources\Equipos\Tables;

use App\Filament\Resources\Equipos\Actions\AsignarAction;
use App\Filament\Resources\Equipos\Actions\DarDeBajaAction;
use App\Filament\Resources\Equipos\Actions\DevolverAction;
use App\Models\Equipo;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EquiposTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('asignacionActual.empleado'))
            ->columns([
                TextColumn::make('numero_serie')
                    ->label('Número de serie')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('numero_activo')
                    ->label('No. activo')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->formatStateUsing(fn (?string $state) => Equipo::TIPOS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('marca')
                    ->label('Marca')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('modelo')
                    ->label('Modelo')
                    ->searchable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Equipo::ESTADOS[$state] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'almacen' => 'info',
                        'asignado' => 'success',
                        'baja' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('asignacionActual.empleado.nombre')
                    ->label('Asignado a')
                    ->placeholder('—'),
                TextColumn::make('ubicacion_almacen')
                    ->label('Ubicación')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('fecha_adquisicion')
                    ->label('Adquisición')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('numero_serie')
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(Equipo::ESTADOS),
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(Equipo::TIPOS),
            ])
            // Sin acciones de borrado: los equipos solo se dan de baja (baja lógica).
            ->recordActions([
                AsignarAction::make(),
                DevolverAction::make(),
                EditAction::make(),
                DarDeBajaAction::make(),
            ]);
    }
}
