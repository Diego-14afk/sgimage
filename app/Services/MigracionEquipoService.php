<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Equipo;
use App\Models\MigracionEquipo;
use App\Models\Respaldo;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Cambio de equipo de un empleado (RN-05: exige respaldo previo).
 * Todo o nada: devuelve el equipo anterior (a almacén o a baja),
 * asigna el nuevo y registra la migración en una sola transacción.
 */
class MigracionEquipoService
{
    public function __construct(
        private AsignacionService $asignaciones,
        private BajaService $bajas,
    ) {
    }

    public function migrar(
        int $empleadoId,
        int $equipoAnteriorId,
        int $equipoNuevoId,
        ?int $respaldoId,
        CarbonInterface|string $fecha,
        string $destinoAnterior = 'almacen',
        ?string $motivoBaja = null,
        ?string $observaciones = null,
    ): MigracionEquipo {
        if (! array_key_exists($destinoAnterior, MigracionEquipo::DESTINOS)) {
            throw new ReglaNegocioException('Destino del equipo anterior no válido.');
        }
        if ($destinoAnterior === 'baja' && blank($motivoBaja)) {
            throw new ReglaNegocioException('Indique el motivo de la baja del equipo anterior.');
        }
        if ($equipoAnteriorId === $equipoNuevoId) {
            throw new ReglaNegocioException('El equipo nuevo debe ser distinto del anterior.');
        }

        $fecha = Carbon::parse($fecha)->startOfDay();
        if ($fecha->isFuture()) {
            throw new ReglaNegocioException('La fecha del cambio no puede ser futura.');
        }

        return DB::transaction(function () use (
            $empleadoId, $equipoAnteriorId, $equipoNuevoId, $respaldoId,
            $fecha, $destinoAnterior, $motivoBaja, $observaciones,
        ) {
            // Se bloquean ambos equipos en orden fijo para evitar interbloqueos.
            $equipos = Equipo::whereKey([$equipoAnteriorId, $equipoNuevoId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $anterior = $equipos->get($equipoAnteriorId);
            $nuevo = $equipos->get($equipoNuevoId);
            if (! $anterior || ! $nuevo) {
                throw new ReglaNegocioException('Alguno de los equipos no existe.');
            }

            // El equipo anterior debe estar asignado actualmente a ese empleado.
            $asignacion = $anterior->asignacionActual;
            if (! $asignacion || $asignacion->empleado_id !== $empleadoId) {
                throw new ReglaNegocioException("El equipo {$anterior->numero_serie} no está asignado actualmente a este empleado.");
            }

            if ($nuevo->estado !== 'almacen') {
                throw new ReglaNegocioException("El equipo nuevo {$nuevo->numero_serie} no está disponible en almacén.");
            }

            // RN-05: sin respaldo previo no hay migración.
            $respaldo = $respaldoId ? Respaldo::lockForUpdate()->find($respaldoId) : null;
            if (! $respaldo) {
                throw new ReglaNegocioException('Es obligatorio elegir un respaldo registrado antes del cambio de equipo.');
            }
            if ($respaldo->empleado_id !== $empleadoId || $respaldo->equipo_id !== $anterior->id) {
                throw new ReglaNegocioException('El respaldo elegido no corresponde a este empleado y su equipo anterior.');
            }
            if ($respaldo->fecha->gt($fecha)) {
                throw new ReglaNegocioException('El respaldo debe ser previo o del mismo día que el cambio de equipo.');
            }
            if ($respaldo->migracion()->exists()) {
                throw new ReglaNegocioException('Ese respaldo ya se usó en otro cambio de equipo.');
            }

            // 1) Devolver el equipo anterior (y darlo de baja si se pidió).
            $this->asignaciones->devolver($anterior, $fecha, "Cambio de equipo por {$nuevo->numero_serie}.");
            if ($destinoAnterior === 'baja') {
                $this->bajas->darDeBaja($anterior->fresh(), $fecha, $motivoBaja);
            }

            // 2) Asignar el nuevo.
            $this->asignaciones->asignar($nuevo, $empleadoId, $fecha, "Cambio de equipo, reemplaza a {$anterior->numero_serie}.");

            // 3) Registrar la migración.
            return MigracionEquipo::create([
                'empleado_id' => $empleadoId,
                'equipo_anterior_id' => $anterior->id,
                'equipo_nuevo_id' => $nuevo->id,
                'destino_equipo_anterior' => $destinoAnterior,
                'respaldo_id' => $respaldo->id,
                'fecha' => $fecha->toDateString(),
                'observaciones' => $observaciones,
                'user_id' => auth()->id(),
            ]);
        });
    }
}
