<?php

namespace App\Filament\Resources\Respaldos\Schemas;

use App\Models\Empleado;
use App\Models\Equipo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class RespaldoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('empleado_id')
                ->label('Empleado')
                ->relationship('empleado', 'nombre')
                ->searchable()
                ->preload()
                ->required()
                ->live()
                // Propone el equipo que el empleado tiene asignado actualmente.
                ->afterStateUpdated(function (?string $state, Set $set) {
                    $equipoId = $state
                        ? Empleado::find($state)?->asignaciones()->whereNull('fecha_devolucion')->latest('fecha_asignacion')->value('equipo_id')
                        : null;
                    $set('equipo_id', $equipoId);
                }),
            Select::make('equipo_id')
                ->label('Equipo respaldado')
                ->relationship('equipo', 'numero_serie')
                ->getOptionLabelFromRecordUsing(fn (Equipo $record) => "{$record->numero_serie} — {$record->marca} {$record->modelo}")
                ->searchable(['numero_serie', 'marca', 'modelo'])
                ->helperText('Se propone el equipo asignado actualmente al empleado.')
                ->required(),
            DatePicker::make('fecha')
                ->label('Fecha del respaldo')
                ->default(now())
                ->maxDate(now())
                ->required(),
            TextInput::make('ubicacion')
                ->label('Ubicación del respaldo')
                ->placeholder('Ej. NAS \\\\servidor\\respaldos\\jperez, disco externo #3')
                ->required()
                ->maxLength(255),
            Textarea::make('observaciones')
                ->label('Observaciones')
                ->columnSpanFull(),
        ]);
    }
}
