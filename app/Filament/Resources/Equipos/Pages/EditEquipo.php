<?php

namespace App\Filament\Resources\Equipos\Pages;

use App\Filament\Resources\Equipos\Actions\AsignarAction;
use App\Filament\Resources\Equipos\Actions\DarDeBajaAction;
use App\Filament\Resources\Equipos\Actions\DevolverAction;
use App\Filament\Resources\Equipos\EquipoResource;
use Filament\Resources\Pages\EditRecord;

class EditEquipo extends EditRecord
{
    protected static string $resource = EquipoResource::class;

    protected function getHeaderActions(): array
    {
        // Sin botón de eliminar: los equipos no se borran, se dan de baja.
        return [
            AsignarAction::make(),
            DevolverAction::make(),
            DarDeBajaAction::make(),
        ];
    }
}
