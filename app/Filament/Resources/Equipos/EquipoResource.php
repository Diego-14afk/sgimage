<?php

namespace App\Filament\Resources\Equipos;

use App\Filament\Resources\Equipos\Pages\CreateEquipo;
use App\Filament\Resources\Equipos\Pages\EditEquipo;
use App\Filament\Resources\Equipos\Pages\ListEquipos;
use App\Filament\Resources\Equipos\RelationManagers\ComponentesRelationManager;
use App\Filament\Resources\Equipos\RelationManagers\HistorialRelationManager;
use App\Filament\Resources\Equipos\Schemas\EquipoForm;
use App\Filament\Resources\Equipos\Tables\EquiposTable;
use App\Models\Equipo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EquipoResource extends Resource
{
    protected static ?string $model = Equipo::class;

    protected static ?string $modelLabel = 'equipo';

    protected static ?string $pluralModelLabel = 'equipos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $recordTitleAttribute = 'numero_serie';

    // Búsqueda global (barra superior del panel).
    protected static int $globalSearchResultsLimit = 10;

    public static function getGloballySearchableAttributes(): array
    {
        return ['numero_serie', 'marca', 'modelo', 'numero_activo'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return "{$record->numero_serie} · {$record->marca} {$record->modelo}";
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Equipo $record */
        return array_filter([
            'Activo' => $record->numero_activo,
            'Tipo' => Equipo::TIPOS[$record->tipo] ?? $record->tipo,
            'Estado' => Equipo::ESTADOS[$record->estado] ?? $record->estado,
            'Asignado a' => $record->asignacionActual?->empleado?->nombre,
        ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('asignacionActual.empleado');
    }

    public static function form(Schema $schema): Schema
    {
        return EquipoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EquiposTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ComponentesRelationManager::class,
            HistorialRelationManager::class,
        ];
    }

    // Los equipos nunca se borran físicamente (baja lógica).
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipos::route('/'),
            'create' => CreateEquipo::route('/create'),
            'edit' => EditEquipo::route('/{record}/edit'),
        ];
    }
}
