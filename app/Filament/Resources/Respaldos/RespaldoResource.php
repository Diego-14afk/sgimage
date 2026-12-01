<?php

namespace App\Filament\Resources\Respaldos;

use App\Filament\Resources\Respaldos\Pages\CreateRespaldo;
use App\Filament\Resources\Respaldos\Pages\EditRespaldo;
use App\Filament\Resources\Respaldos\Pages\ListRespaldos;
use App\Filament\Resources\Respaldos\Schemas\RespaldoForm;
use App\Filament\Resources\Respaldos\Tables\RespaldosTable;
use App\Models\Respaldo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RespaldoResource extends Resource
{
    protected static ?string $model = Respaldo::class;

    protected static ?string $modelLabel = 'respaldo';

    protected static ?string $pluralModelLabel = 'respaldos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    public static function form(Schema $schema): Schema
    {
        return RespaldoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RespaldosTable::configure($table);
    }

    // Un respaldo usado en una migración de equipo es evidencia (RN-05): no se borra.
    public static function canDelete(Model $record): bool
    {
        return ! $record->migracion()->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRespaldos::route('/'),
            'create' => CreateRespaldo::route('/create'),
            'edit' => EditRespaldo::route('/{record}/edit'),
        ];
    }
}
