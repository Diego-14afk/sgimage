<?php

namespace App\Filament\Resources\Equipos\Schemas;

use Filament\Schemas\Schema;

class EquipoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('numero_serie')
                ->label('Número de serie')
                ->required()
                ->unique(ignoreRecord: true)      // RN-01
                ->maxLength(255),
            TextInput::make('numero_activo')
                ->label('Número de activo')
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            Select::make('tipo')
                ->label('Tipo')
                ->options([
                    'laptop' => 'Laptop',
                    'escritorio' => 'Computadora de escritorio',
                    'monitor' => 'Monitor',
                    'impresora' => 'Impresora',
                    'otro' => 'Otro',
                ])
                ->required(),
            TextInput::make('marca')->label('Marca')->required(),
            TextInput::make('modelo')->label('Modelo')->required(),
            Select::make('estado')
                ->label('Estado')
                ->options([
                    'almacen' => 'En almacén',
                    'asignado' => 'Asignado',
                    'baja' => 'Baja',
                ])
                ->default('almacen')
                ->disabled()        // el estado cambia solo con las acciones de asignar y dar de baja
                ->dehydrated(),
            TextInput::make('ubicacion_almacen')->label('Ubicación en almacén'),
            DatePicker::make('fecha_adquisicion')->label('Fecha de adquisición'),
            Textarea::make('observaciones')->label('Observaciones')->columnSpanFull(),
        ]);
    }
}
