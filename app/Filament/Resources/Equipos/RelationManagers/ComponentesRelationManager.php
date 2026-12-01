<?php

namespace App\Filament\Resources\Equipos\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ComponentesRelationManager extends RelationManager
{
    protected static string $relationship = 'componentes';

    protected static ?string $title = 'Componentes';

    protected static ?string $modelLabel = 'componente';

    protected static ?string $pluralModelLabel = 'componentes';

    public const TIPOS = [
        'ram' => 'Memoria RAM',
        'disco' => 'Disco duro / SSD',
        'cargador' => 'Cargador',
        'bateria' => 'Batería',
        'teclado' => 'Teclado',
        'mouse' => 'Mouse',
        'otro' => 'Otro',
    ];

    // Los componentes de un equipo dado de baja ya no se modifican.
    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->estado === 'baja' || parent::isReadOnly();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tipo')
                ->label('Tipo')
                ->options(self::TIPOS)
                ->required(),
            TextInput::make('descripcion')
                ->label('Descripción')
                ->required()
                ->maxLength(255),
            TextInput::make('numero_serie')
                ->label('Número de serie')
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('descripcion')
            ->columns([
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->formatStateUsing(fn (?string $state) => self::TIPOS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->searchable(),
                TextColumn::make('numero_serie')
                    ->label('Número de serie')
                    ->searchable()
                    ->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
