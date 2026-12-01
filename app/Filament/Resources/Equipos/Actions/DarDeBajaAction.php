<?php

namespace App\Filament\Resources\Equipos\Actions;

use App\Exceptions\ReglaNegocioException;
use App\Filament\Resources\Equipos\EquipoResource;
use App\Models\Equipo;
use App\Services\BajaService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class DarDeBajaAction
{
    public static function make(): Action
    {
        return Action::make('darDeBaja')
            ->label('Dar de baja')
            ->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->color('danger')
            // Un equipo asignado primero debe devolverse.
            ->visible(fn (Equipo $record) => $record->estado === 'almacen')
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalHeading(fn (Equipo $record) => "Dar de baja el equipo {$record->numero_serie}")
            ->modalDescription('El equipo ya no podrá asignarse ni editarse (solo sus observaciones). Esta acción no se puede deshacer desde el sistema.')
            ->modalSubmitActionLabel('Dar de baja')
            ->schema([
                DatePicker::make('fecha_baja')
                    ->label('Fecha de baja')
                    ->default(now())
                    ->maxDate(now())
                    ->required(),
                Textarea::make('motivo_baja')
                    ->label('Motivo de la baja')
                    ->placeholder('Ej. daño irreparable, obsolescencia, robo...')
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (Equipo $record, array $data, Action $action, $livewire) {
                try {
                    app(BajaService::class)->darDeBaja($record, $data['fecha_baja'], $data['motivo_baja']);
                } catch (ReglaNegocioException $e) {
                    Notification::make()
                        ->title('No se pudo dar de baja el equipo')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title('Equipo dado de baja')
                    ->body("{$record->numero_serie} quedó dado de baja.")
                    ->success()
                    ->send();

                // En la página de edición se recarga para mostrar el formulario bloqueado.
                if ($livewire instanceof EditRecord) {
                    $livewire->redirect(EquipoResource::getUrl('edit', ['record' => $record]));
                }
            });
    }
}
