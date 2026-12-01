<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la cuenta')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Correo electrónico')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    Select::make('rol')
                        ->label('Rol')
                        ->options(User::ROLES)
                        ->default(User::ROL_ENCARGADO)
                        ->required()
                        // Un administrador no puede quitarse a sí mismo el rol.
                        ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                        ->dehydrated(fn (?User $record) => ! $record?->is(auth()->user())),
                ]),
            Section::make('Contraseña')
                ->description(fn (string $operation) => $operation === 'edit'
                    ? 'Déjala vacía para conservar la contraseña actual.'
                    : null)
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    // El modelo la cifra con el cast "hashed".
                    TextInput::make('password')
                        ->label(fn (string $operation) => $operation === 'edit' ? 'Nueva contraseña' : 'Contraseña')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->minLength(8)
                        ->confirmed()
                        ->dehydrated(fn (?string $state) => filled($state)),
                    TextInput::make('password_confirmation')
                        ->label('Confirmar contraseña')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(false),
                ]),
        ]);
    }
}
