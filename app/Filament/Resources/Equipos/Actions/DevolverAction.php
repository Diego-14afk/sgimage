<?php

namespace App\Filament\Resources\Equipos\Actions;

use App\Exceptions\ReglaNegocioException;
use App\Models\Equipo;
use App\Services\AsignacionService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class DevolverAction
{
    public static function make(): Action
    {
        return Action::make('devolver')
            ->label('Devolver')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(fn (Equipo $record) => $record->estado === 'asignado')
            ->modalHeading(fn (Equipo $record) => "Devolver equipo {$record->numero_serie}")
            ->modalDescription(fn (Equipo $record) => $record->asignacionActual
                ? "Asignado a {$record->asignacionActual->empleado->nombre} desde el "
                    .$record->asignacionActual->fecha_asignacion->format('d/m/Y').'.'
                : null)
            ->modalSubmitActionLabel('Devolver')
            ->schema([
                DatePicker::make('fecha_devolucion')
                    ->label('Fecha de devolución')
                    ->default(now())
                    ->maxDate(now())
                    ->required(),
                Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->placeholder('Estado en que se recibe el equipo, accesorios faltantes, etc.'),
            ])
            ->action(function (Equipo $record, array $data, Action $action, $livewire) {
                try {
                    app(AsignacionService::class)->devolver(
                        $record,
                        $data['fecha_devolucion'],
                        $data['observaciones'] ?? null,
                    );
                } catch (ReglaNegocioException $e) {
                    Notification::make()
                        ->title('No se pudo devolver el equipo')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                    $action->halt();

                    return;
                }

                $record->refresh();
                if ($livewire instanceof EditRecord) {
                    $livewire->refreshFormData(['estado']);
                    $livewire->dispatch('equipo-actualizado'); // recarga la pestaña Historial
                }

                Notification::make()
                    ->title('Equipo devuelto')
                    ->body("{$record->numero_serie} regresó al almacén.")
                    ->success()
                    ->send();
            });
    }
}
