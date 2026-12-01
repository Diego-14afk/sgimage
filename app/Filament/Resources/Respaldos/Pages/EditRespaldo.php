<?php

namespace App\Filament\Resources\Respaldos\Pages;

use App\Filament\Resources\Respaldos\RespaldoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRespaldo extends EditRecord
{
    protected static string $resource = RespaldoResource::class;

    protected function getHeaderActions(): array
    {
        // Se oculta si el respaldo ya se usó en una migración (ver canDelete).
        return [
            DeleteAction::make(),
        ];
    }
}
