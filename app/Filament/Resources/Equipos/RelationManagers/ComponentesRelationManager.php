<?php

namespace App\Filament\Resources\Equipos\RelationManagers;

use App\Filament\Resources\Equipos\EquipoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class ComponentesRelationManager extends RelationManager
{
    protected static string $relationship = 'componentes';

    protected static ?string $relatedResource = EquipoResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
