<?php

namespace App\Filament\Resources\MigracionesEquipo\Schemas;

use App\Models\MigracionEquipo;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MigracionEquipoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cambio de equipo')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('fecha')->label('Fecha')->date('d/m/Y'),
                    TextEntry::make('empleado.nombre')->label('Empleado'),
                    TextEntry::make('usuario.name')->label('Registró')->placeholder('—'),
                    TextEntry::make('equipoAnterior')
                        ->label('Equipo anterior')
                        ->formatStateUsing(fn ($state) => MigracionEquipoForm::etiquetaEquipo($state)),
                    TextEntry::make('destino_equipo_anterior')
                        ->label('Destino del equipo anterior')
                        ->badge()
                        ->formatStateUsing(fn (?string $state) => MigracionEquipo::DESTINOS[$state] ?? $state)
                        ->color(fn (?string $state) => $state === 'baja' ? 'danger' : 'info'),
                    TextEntry::make('equipoNuevo')
                        ->label('Equipo nuevo')
                        ->formatStateUsing(fn ($state) => MigracionEquipoForm::etiquetaEquipo($state)),
                    TextEntry::make('equipoAnterior.motivo_baja')
                        ->label('Motivo de la baja')
                        ->visible(fn (MigracionEquipo $record) => $record->destino_equipo_anterior === 'baja')
                        ->columnSpanFull(),
                    TextEntry::make('observaciones')->label('Observaciones')->placeholder('—')->columnSpanFull(),
                ]),
            Section::make('Respaldo previo')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('respaldo.fecha')->label('Fecha')->date('d/m/Y'),
                    TextEntry::make('respaldo.ubicacion')->label('Ubicación')->columnSpan(2),
                ]),
        ]);
    }
}
