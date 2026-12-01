<?php

namespace App\Filament\Resources\Empleados\RelationManagers;

use App\Filament\Resources\Equipos\EquipoResource;
use App\Models\Asignacion;
use App\Models\Equipo;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pestaña "Equipos" del empleado: los que tiene actualmente y los que ha tenido
 * (a partir de sus asignaciones). Solo lectura: se asigna y devuelve desde Equipos.
 */
class EquiposRelationManager extends RelationManager
{
    protected static string $relationship = 'asignaciones';

    protected static ?string $title = 'Equipos';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $modelLabel = 'equipo';

    protected static ?string $pluralModelLabel = 'equipos';

    public function isReadOnly(): bool
    {
        return true;
    }

    // Número de equipos que tiene actualmente.
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $actuales = $ownerRecord->asignaciones()->whereNull('fecha_devolucion')->count();

        return $actuales > 0 ? (string) $actuales : null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Equipos del empleado')
            ->description('Equipos que tiene asignados actualmente y los que ha tenido.')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['equipo', 'usuario', 'devueltoPor'])
                // Primero los actuales; luego los anteriores, del más reciente al más antiguo.
                ->orderByRaw('fecha_devolucion IS NOT NULL')
                ->orderByDesc('fecha_asignacion')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('situacion')
                    ->label('Situación')
                    ->badge()
                    ->state(fn (Asignacion $record) => $record->fecha_devolucion ? 'Anterior' : 'Actual')
                    ->color(fn (string $state) => $state === 'Actual' ? 'success' : 'gray'),
                TextColumn::make('equipo.numero_serie')
                    ->label('Número de serie')
                    ->searchable()
                    ->url(fn (Asignacion $record) => $record->equipo ? EquipoResource::getUrl('edit', ['record' => $record->equipo]) : null),
                TextColumn::make('equipo.tipo')
                    ->label('Tipo')
                    ->formatStateUsing(fn (?string $state) => Equipo::TIPOS[$state] ?? $state),
                TextColumn::make('marca_modelo')
                    ->label('Marca / modelo')
                    ->state(fn (Asignacion $record) => trim("{$record->equipo?->marca} {$record->equipo?->modelo}")),
                TextColumn::make('fecha_asignacion')
                    ->label('Asignado el')
                    ->date('d/m/Y'),
                TextColumn::make('fecha_devolucion')
                    ->label('Devuelto el')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('usuario.name')
                    ->label('Asignó')
                    ->placeholder('No registrado'),
                TextColumn::make('devueltoPor.name')
                    ->label('Recibió la devolución')
                    ->placeholder(fn (Asignacion $record) => $record->fecha_devolucion ? 'No registrado' : '—'),
                TextColumn::make('observaciones')
                    ->label('Observaciones')
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('actual')
                    ->label('Situación')
                    ->placeholder('Todos')
                    ->trueLabel('Solo actuales')
                    ->falseLabel('Solo anteriores')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNull('fecha_devolucion'),
                        false: fn (Builder $q) => $q->whereNotNull('fecha_devolucion'),
                    ),
            ])
            ->emptyStateHeading('Este empleado no ha tenido equipos asignados');
    }
}
