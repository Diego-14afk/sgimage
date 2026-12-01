<?php

namespace App\Services;

use App\Models\Asignacion;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Models\MigracionEquipo;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Historial de un equipo: registro, asignaciones, devoluciones, cambios de
 * equipo (migraciones) y baja, en orden cronológico, con el usuario responsable.
 */
class HistorialEquipoService
{
    public const EVENTOS = [
        'registro' => 'Registro',
        'asignacion' => 'Asignación',
        'devolucion' => 'Devolución',
        'migracion' => 'Cambio de equipo',
        'baja' => 'Baja',
    ];

    public const COLORES = [
        'registro' => 'gray',
        'asignacion' => 'success',
        'devolucion' => 'warning',
        'migracion' => 'info',
        'baja' => 'danger',
    ];

    // Desempate cuando dos eventos tienen la misma fecha y se registraron en el
    // mismo instante (p. ej. un cambio de equipo, que ocurre en una transacción).
    private const ORDEN = ['registro' => 0, 'devolucion' => 1, 'migracion' => 2, 'asignacion' => 3, 'baja' => 4];

    /**
     * @return array<string, array{__key: string, evento: string, fecha: string, detalle: string, observaciones: ?string, responsable: string}>
     */
    public function eventos(Equipo $equipo): array
    {
        $equipo->loadMissing([
            'creadoPor', 'bajaPor',
            'asignaciones.empleado', 'asignaciones.usuario', 'asignaciones.devueltoPor',
            'migracionesComoAnterior.empleado', 'migracionesComoAnterior.equipoNuevo',
            'migracionesComoAnterior.respaldo', 'migracionesComoAnterior.usuario',
            'migracionesComoNuevo.empleado', 'migracionesComoNuevo.equipoAnterior', 'migracionesComoNuevo.usuario',
        ]);

        $eventos = collect();

        // Alta en el inventario: siempre el primer evento.
        $eventos->push($this->evento(
            "registro-{$equipo->id}", 'registro', $equipo->created_at, $equipo->creadoPor,
            'Alta del equipo en el inventario.', null, primero: true,
        ));

        foreach ($equipo->asignaciones as $asignacion) {
            [$obsAsignacion, $obsDevolucion] = $this->separarObservaciones($asignacion);
            $empleado = $this->empleado($asignacion);

            $eventos->push($this->evento(
                "asignacion-{$asignacion->id}", 'asignacion', $asignacion->fecha_asignacion, $asignacion->usuario,
                "Asignado a {$empleado}.", $obsAsignacion, $asignacion->created_at,
            ));

            if ($asignacion->fecha_devolucion) {
                $eventos->push($this->evento(
                    "devolucion-{$asignacion->id}", 'devolucion', $asignacion->fecha_devolucion, $asignacion->devueltoPor,
                    "Devuelto por {$empleado}; regresa al almacén.", $obsDevolucion, $asignacion->updated_at,
                ));
            }
        }

        foreach ($equipo->migracionesComoAnterior as $m) {
            $destino = $m->destino_equipo_anterior === 'baja' ? 'se da de baja' : 'regresa al almacén';
            $eventos->push($this->evento(
                "migracion-anterior-{$m->id}", 'migracion', $m->fecha, $m->usuario,
                "Sustituido por el equipo {$m->equipoNuevo?->numero_serie} en el cambio de equipo de "
                    ."{$this->nombre($m)}; {$destino}. Respaldo: ".($m->respaldo?->ubicacion ?? '—').'.',
                $m->observaciones, $m->created_at,
            ));
        }

        foreach ($equipo->migracionesComoNuevo as $m) {
            $eventos->push($this->evento(
                "migracion-nuevo-{$m->id}", 'migracion', $m->fecha, $m->usuario,
                "Entregado a {$this->nombre($m)} en sustitución del equipo {$m->equipoAnterior?->numero_serie}.",
                $m->observaciones, $m->created_at,
            ));
        }

        // La baja es definitiva: siempre es el último evento.
        if ($equipo->estado === 'baja') {
            $eventos->push($this->evento(
                "baja-{$equipo->id}", 'baja', $equipo->fecha_baja, $equipo->bajaPor,
                'Motivo: '.($equipo->motivo_baja ?? '—'), null, ultimo: true,
            ));
        }

        return $eventos
            ->sortBy('_orden')
            ->map(fn (array $e) => Arr::except($e, '_orden'))
            ->keyBy('__key')
            ->all();
    }

    private function evento(
        string $clave,
        string $tipo,
        ?CarbonInterface $fecha,
        ?User $usuario,
        string $detalle,
        ?string $observaciones,
        ?CarbonInterface $registrado = null,
        bool $primero = false,
        bool $ultimo = false,
    ): array {
        $orden = implode('|', [
            $primero ? '0' : ($ultimo ? '2' : '1'),
            $fecha?->format('Y-m-d') ?? '0000-00-00',
            str_pad((string) ($registrado?->getTimestamp() ?? 0), 12, '0', STR_PAD_LEFT),
            self::ORDEN[$tipo],
            $clave,
        ]);

        return [
            '__key' => $clave,
            '_orden' => $orden,
            'evento' => $tipo,
            'fecha' => $fecha?->format('Y-m-d'),
            'detalle' => $detalle,
            'observaciones' => filled($observaciones) ? $observaciones : null,
            'responsable' => $usuario?->name ?? 'No registrado',
        ];
    }

    /**
     * Las observaciones de la devolución se guardan en la misma asignación con el
     * prefijo "Devolución: "; aquí se separan para mostrarlas en su evento.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function separarObservaciones(Asignacion $asignacion): array
    {
        $asignacionObs = [];
        $devolucionObs = [];
        foreach (preg_split('/\R/', (string) $asignacion->observaciones) as $linea) {
            if (Str::startsWith($linea, 'Devolución: ')) {
                $devolucionObs[] = Str::after($linea, 'Devolución: ');
            } elseif (trim($linea) !== '') {
                $asignacionObs[] = $linea;
            }
        }

        return [implode("\n", $asignacionObs) ?: null, implode("\n", $devolucionObs) ?: null];
    }

    private function empleado(Asignacion $asignacion): string
    {
        return $this->describirEmpleado($asignacion->empleado);
    }

    private function nombre(MigracionEquipo $m): string
    {
        return $this->describirEmpleado($m->empleado);
    }

    private function describirEmpleado(?Empleado $empleado): string
    {
        if (! $empleado) {
            return 'empleado eliminado';
        }

        return $empleado->numero_empleado ? "{$empleado->nombre} ({$empleado->numero_empleado})" : $empleado->nombre;
    }
}
