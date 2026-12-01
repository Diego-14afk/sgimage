<?php

namespace App\Filament\Resources\MigracionesEquipo;

use App\Filament\Resources\MigracionesEquipo\Pages\CreateMigracionEquipo;
use App\Filament\Resources\MigracionesEquipo\Pages\ListMigracionesEquipo;
use App\Filament\Resources\MigracionesEquipo\Pages\ViewMigracionEquipo;
use App\Filament\Resources\MigracionesEquipo\Schemas\MigracionEquipoForm;
use App\Filament\Resources\MigracionesEquipo\Schemas\MigracionEquipoInfolist;
use App\Filament\Resources\MigracionesEquipo\Tables\MigracionesEquipoTable;
use App\Models\MigracionEquipo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Cambio de equipo de un empleado. Es un evento histórico: se crea y se
 * consulta, pero no se edita ni se borra (ya movió asignaciones y estados).
 */
class MigracionEquipoResource extends Resource
{
    protected static ?string $model = MigracionEquipo::class;

    protected static ?string $slug = 'migraciones-equipo';

    protected static ?string $modelLabel = 'cambio de equipo';

    protected static ?string $pluralModelLabel = 'migraciones de equipo';

    protected static ?string $navigationLabel = 'Migraciones de equipo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function form(Schema $schema): Schema
    {
        return MigracionEquipoForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MigracionEquipoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MigracionesEquipoTable::configure($table);
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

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
            'index' => ListMigracionesEquipo::route('/'),
            'create' => CreateMigracionEquipo::route('/create'),
            'view' => ViewMigracionEquipo::route('/{record}'),
        ];
    }
}
