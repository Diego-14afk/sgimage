<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Equipo;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Baja lógica de equipos: nunca se borran, se marcan con estado "baja",
 * fecha_baja y motivo_baja.
 */
class BajaService
{
    public function darDeBaja(Equipo $equipo, CarbonInterface|string $fechaBaja, string $motivo): Equipo
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new ReglaNegocioException('El motivo de la baja es obligatorio.');
        }

        return DB::transaction(function () use ($equipo, $fechaBaja, $motivo) {
            $equipo = Equipo::lockForUpdate()->findOrFail($equipo->getKey());

            if ($equipo->estado === 'baja') {
                throw new ReglaNegocioException("El equipo {$equipo->numero_serie} ya está dado de baja.");
            }

            if ($equipo->estado === 'asignado' || $equipo->asignacionActual()->exists()) {
                throw new ReglaNegocioException("El equipo {$equipo->numero_serie} está asignado. Primero debe devolverse.");
            }

            $fecha = Carbon::parse($fechaBaja)->startOfDay();

            if ($fecha->isFuture()) {
                throw new ReglaNegocioException('La fecha de baja no puede ser futura.');
            }

            if ($equipo->fecha_adquisicion && $fecha->lt($equipo->fecha_adquisicion)) {
                throw new ReglaNegocioException(
                    'La fecha de baja no puede ser anterior a la de adquisición ('
                    .$equipo->fecha_adquisicion->format('d/m/Y').').'
                );
            }

            $ultimaDevolucion = $equipo->asignaciones()->max('fecha_devolucion');
            if ($ultimaDevolucion && $fecha->lt(Carbon::parse($ultimaDevolucion))) {
                throw new ReglaNegocioException(
                    'La fecha de baja no puede ser anterior a la última devolución ('
                    .Carbon::parse($ultimaDevolucion)->format('d/m/Y').').'
                );
            }

            $equipo->estado = 'baja';
            $equipo->fecha_baja = $fecha->toDateString();
            $equipo->motivo_baja = $motivo;
            $equipo->baja_por = auth()->id();
            $equipo->save();

            return $equipo;
        });
    }
}
