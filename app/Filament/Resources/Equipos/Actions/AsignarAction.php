<?php

namespace App\Filament\Resources\Equipos\Actions;

use App\Exceptions\ReglaNegocioException;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Services\AsignacionService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class AsignarAction
{
    public static function make(): Action
    {
        return Action::make('asignar')
            ->label('Asignar')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('success')
            ->visible(fn (Equipo $record) => $record->estado === 'almacen')
            ->modalHeading(fn (Equipo $record) => "Asignar equipo {$record->numero_serie}")
            ->modalSubmitActionLabel('Asignar')
            ->schema([
                Select::make('empleado_id')
                    ->label('Empleado')
                    ->options(fn () => Empleado::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id'))
                    ->searchable()
                    ->required(),
                DatePicker::make('fecha_asignacion')
                    ->label('Fecha de asignación')
                    ->default(now())
                    ->maxDate(now())
                    ->required(),
                Textarea::make('observaciones')
                    ->label('Observaciones'),
            ])
            ->action(function (Equipo $record, array $data, Action $action, $livewire) {
                try {
                    $asignacion = app(AsignacionService::class)->asignar(
                        $record,
                        (int) $data['empleado_id'],
                        $data['fecha_asignacion'],
                        $data['observaciones'] ?? null,
                    );
                } catch (ReglaNegocioException $e) {
                    Notification::make()
                        ->title('No se pudo asignar el equipo')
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
                    ->title('Equipo asignado')
                    ->body("{$record->numero_serie} quedó asignado a {$asignacion->empleado->nombre}.")
                    ->success()
                    ->send();
            });
    }
}
