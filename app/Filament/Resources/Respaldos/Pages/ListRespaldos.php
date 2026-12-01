<?php

namespace App\Filament\Resources\Respaldos\Pages;

use App\Filament\Resources\Respaldos\RespaldoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRespaldos extends ListRecords
{
    protected static string $resource = RespaldoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
