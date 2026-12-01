<?php

namespace App\Filament\Resources\Empleados\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmpleadoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('numero_empleado')
                    ->label('Número de empleado')
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('nombre')
                    ->label('Nombre completo')
                    ->required()
                    ->maxLength(255),
                TextInput::make('correo')
                    ->label('Correo electrónico')
                    ->email()
                    ->maxLength(255),
                Select::make('departamento_id')
                    ->label('Departamento')
                    ->relationship('departamento', 'nombre')
                    ->searchable()
                    ->preload()
                    ->required(),
                Toggle::make('activo')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
