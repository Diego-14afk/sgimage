<?php

namespace App\Filament\Resources\MigracionesEquipo\Pages;

use App\Exceptions\ReglaNegocioException;
use App\Filament\Resources\MigracionesEquipo\MigracionEquipoResource;
use App\Services\MigracionEquipoService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMigracionEquipo extends CreateRecord
{
    protected static string $resource = MigracionEquipoResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Nuevo cambio de equipo';
    }

    // Todo el cambio lo hace el servicio, en una sola transacción.
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(MigracionEquipoService::class)->migrar(
                empleadoId: (int) $data['empleado_id'],
                equipoAnteriorId: (int) $data['equipo_anterior_id'],
                equipoNuevoId: (int) $data['equipo_nuevo_id'],
                respaldoId: filled($data['respaldo_id'] ?? null) ? (int) $data['respaldo_id'] : null,
                fecha: $data['fecha'],
                destinoAnterior: $data['destino_equipo_anterior'],
                motivoBaja: $data['motivo_baja'] ?? null,
                observaciones: $data['observaciones'] ?? null,
            );
        } catch (ReglaNegocioException $e) {
            Notification::make()
                ->title('No se pudo registrar el cambio de equipo')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            $this->halt(shouldRollbackDatabaseTransaction: true);
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Cambio de equipo registrado';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
