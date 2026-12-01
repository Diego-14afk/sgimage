<?php

namespace App\Filament\Resources\Equipos\RelationManagers;

use App\Models\Equipo;
use App\Services\HistorialEquipoService;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

/**
 * Pestaña "Historial" del equipo: registro, asignaciones, devoluciones, cambios
 * de equipo y baja en orden cronológico. Solo lectura.
 */
class HistorialRelationManager extends RelationManager
{
    // Relación base (requerida por Filament); los registros los arma HistorialEquipoService.
    protected static string $relationship = 'asignaciones';

    protected static ?string $title = 'Historial';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedClock;

    public function isReadOnly(): bool
    {
        return true;
    }

    // Las acciones Asignar/Devolver de la página avisan para recargar la pestaña.
    #[On('equipo-actualizado')]
    public function refrescarHistorial(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Historial del equipo')
            ->description('Movimientos en orden cronológico, con el usuario que los registró.')
            ->records(function (): array {
                /** @var Equipo $equipo */
                $equipo = $this->getOwnerRecord()->fresh();

                return app(HistorialEquipoService::class)->eventos($equipo);
            })
            ->paginated(false)
            // Los eventos no son modelos: sin clic ni enlace por fila.
            ->recordAction(null)
            ->recordUrl(null)
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('evento')
                    ->label('Movimiento')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => HistorialEquipoService::EVENTOS[$state] ?? $state)
                    ->color(fn (string $state) => HistorialEquipoService::COLORES[$state] ?? 'gray'),
                TextColumn::make('detalle')
                    ->label('Detalle')
                    ->wrap(),
                TextColumn::make('observaciones')
                    ->label('Observaciones')
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('responsable')
                    ->label('Usuario responsable'),
            ])
            ->emptyStateHeading('Sin movimientos');
    }
}
