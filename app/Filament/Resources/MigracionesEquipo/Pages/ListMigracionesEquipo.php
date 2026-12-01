<?php

namespace App\Filament\Resources\MigracionesEquipo\Pages;

use App\Filament\Resources\MigracionesEquipo\MigracionEquipoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMigracionesEquipo extends ListRecords
{
    protected static string $resource = MigracionEquipoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuevo cambio de equipo'),
        ];
    }
}
