<?php

namespace App\Filament\Resources\Equipos\Schemas;

use App\Models\Equipo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
                ->options(Equipo::TIPOS)
                ->required(),
            TextInput::make('marca')
                ->label('Marca')
                ->required()
                ->maxLength(255),
            TextInput::make('modelo')
                ->label('Modelo')
                ->required()
                ->maxLength(255),
            // El estado solo se muestra: cambia únicamente con las acciones
            // de asignar, devolver y dar de baja. No se envía al guardar.
            Select::make('estado')
                ->label('Estado')
                ->options(Equipo::ESTADOS)
                ->default('almacen')
                ->disabled()
                ->dehydrated(false),
            TextInput::make('ubicacion_almacen')
                ->label('Ubicación en almacén')
                ->maxLength(255),
            DatePicker::make('fecha_adquisicion')
                ->label('Fecha de adquisición'),
            DatePicker::make('fecha_baja')
                ->label('Fecha de baja')
                ->disabled()
                ->dehydrated(false)
                ->visible(fn (?Equipo $record) => $record?->estado === 'baja'),
            Textarea::make('motivo_baja')
                ->label('Motivo de baja')
                ->disabled()
                ->dehydrated(false)
                ->columnSpanFull()
                ->visible(fn (?Equipo $record) => $record?->estado === 'baja'),
            Textarea::make('observaciones')
                ->label('Observaciones')
                ->columnSpanFull(),
        ]);
    }
}
