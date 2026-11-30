<?php

namespace App\Filament\Resources\Equipos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;

class EquiposTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('numero_serie')->label('Serie')->searchable()->sortable(),
                TextColumn::make('tipo')->label('Tipo')->sortable(),
                TextColumn::make('marca')->searchable(),
                TextColumn::make('modelo')->searchable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'almacen' => 'info',
                        'asignado' => 'success',
                        'baja' => 'danger',
                    })
                    ->sortable(),
                TextColumn::make('asignacionActual.empleado.nombre')->label('Asignado a'),
            ])
            ->filters([
                SelectFilter::make('estado')->options([
                    'almacen' => 'En almacén',
                    'asignado' => 'Asignado',
                    'baja' => 'Baja',
                ]),
                SelectFilter::make('tipo')->options([
                    'laptop' => 'Laptop',
                    'escritorio' => 'Computadora de escritorio',
                    'monitor' => 'Monitor',
                    'impresora' => 'Impresora',
                    'otro' => 'Otro',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
