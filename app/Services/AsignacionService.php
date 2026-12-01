<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Empleado;
use App\Models\Equipo;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de asignación y devolución de equipos.
 * Toda la operación ocurre en una transacción y con el equipo bloqueado
 * (SELECT ... FOR UPDATE) para que dos usuarios no lo asignen a la vez.
 */
class AsignacionService
{
    public function asignar(
        Equipo $equipo,
        int $empleadoId,
        CarbonInterface|string $fechaAsignacion,
        ?string $observaciones = null,
    ): Asignacion {
        try {
            return DB::transaction(function () use ($equipo, $empleadoId, $fechaAsignacion, $observaciones) {
                $equipo = Equipo::lockForUpdate()->findOrFail($equipo->getKey());

                // RN: no se puede asignar un equipo dado de baja.
                if ($equipo->estado === 'baja') {
                    throw new ReglaNegocioException("El equipo {$equipo->numero_serie} está dado de baja y no se puede asignar.");
                }

                // RN: solo una asignación activa por equipo.
                if ($equipo->asignacionActual()->exists()) {
                    throw new ReglaNegocioException("El equipo {$equipo->numero_serie} ya tiene una asignación activa.");
                }

                if ($equipo->estado !== 'almacen') {
                    throw new ReglaNegocioException("Solo se pueden asignar equipos que están en almacén.");
                }

                $empleado = Empleado::find($empleadoId);
                if (! $empleado || ! $empleado->activo) {
                    throw new ReglaNegocioException('El empleado no existe o está inactivo.');
                }

                $asignacion = $equipo->asignaciones()->create([
                    'empleado_id' => $empleado->id,
                    'fecha_asignacion' => Carbon::parse($fechaAsignacion)->toDateString(),
                    'observaciones' => $observaciones,
                    'user_id' => auth()->id(),
                ]);

                $equipo->estado = 'asignado';
                $equipo->save();

                return $asignacion;
            });
        } catch (UniqueConstraintViolationException) {
            // Respaldo de la base: índice único sobre equipo_activo_id.
            throw new ReglaNegocioException("El equipo {$equipo->numero_serie} ya tiene una asignación activa.");
        }
    }

    public function devolver(
        Equipo $equipo,
        CarbonInterface|string $fechaDevolucion,
        ?string $observaciones = null,
    ): Asignacion {
        return DB::transaction(function () use ($equipo, $fechaDevolucion, $observaciones) {
            $equipo = Equipo::lockForUpdate()->findOrFail($equipo->getKey());

            $asignacion = $equipo->asignacionActual()->lockForUpdate()->first();
            if (! $asignacion) {
                throw new ReglaNegocioException("El equipo {$equipo->numero_serie} no tiene una asignación activa.");
            }

            $fecha = Carbon::parse($fechaDevolucion)->startOfDay();
            if ($fecha->lt($asignacion->fecha_asignacion)) {
                throw new ReglaNegocioException(
                    'La fecha de devolución no puede ser anterior a la de asignación ('
                    .$asignacion->fecha_asignacion->format('d/m/Y').').'
                );
            }

            $asignacion->fecha_devolucion = $fecha->toDateString();
            $asignacion->devuelto_por = auth()->id();
            if (filled($observaciones)) {
                // Se conservan las observaciones de la asignación.
                $asignacion->observaciones = trim(($asignacion->observaciones ? $asignacion->observaciones."\n" : '').'Devolución: '.$observaciones);
            }
            $asignacion->save();

            $equipo->estado = 'almacen';
            $equipo->save();

            return $asignacion;
        });
    }
}
