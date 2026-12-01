<?php

namespace App\Services\Importacion;

use App\Exceptions\ReglaNegocioException;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Equipo;
use App\Services\AsignacionService;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

/**
 * Importa empleados y equipos desde un Excel (.xlsx) de forma síncrona,
 * sin colas. Cada fila se guarda en su propia transacción: una fila con
 * error se rechaza con su motivo y no detiene a las demás.
 */
class ImportacionService
{
    public const COLUMNAS_EMPLEADOS = ['numero_empleado', 'nombre', 'correo', 'departamento'];

    public const COLUMNAS_EQUIPOS = [
        'numero_serie', 'numero_activo', 'tipo', 'marca', 'modelo',
        'fecha_adquisicion', 'ubicacion_almacen', 'empleado', 'observaciones',
    ];

    public function __construct(private AsignacionService $asignaciones)
    {
    }

    /**
     * Hojas del libro con el tipo detectado por sus encabezados.
     *
     * @return array<string, array{tipo: ?string, filas: int}>
     */
    public function detectarHojas(string $ruta): array
    {
        $hojas = [];
        $this->recorrerHojas($ruta, function (string $nombre, iterable $filas) use (&$hojas) {
            $tipo = null;
            $total = 0;
            foreach ($filas as $i => $fila) {
                if ($i === 0) {
                    $tipo = $this->tipoPorEncabezados($fila);
                } elseif (! $this->filaVacia($fila)) {
                    $total++;
                }
            }
            $hojas[$nombre] = ['tipo' => $tipo, 'filas' => $total];
        });

        return $hojas;
    }

    /**
     * Importa las hojas indicadas. Los empleados se procesan siempre antes que
     * los equipos, para que las asignaciones encuentren a sus empleados.
     *
     * @param  array<string>|null  $soloHojas  null = todas las reconocidas
     * @return array<int, ResultadoHoja>
     */
    public function importar(string $ruta, ?array $soloHojas = null): array
    {
        $resultados = [];

        foreach (['empleados', 'equipos'] as $fase) {
            $this->recorrerHojas($ruta, function (string $nombre, iterable $filas) use ($fase, $soloHojas, &$resultados) {
                if ($soloHojas !== null && ! in_array($nombre, $soloHojas, true)) {
                    return;
                }

                $encabezados = null;
                $resultado = null;
                foreach ($filas as $i => $fila) {
                    if ($i === 0) {
                        if ($this->tipoPorEncabezados($fila) !== $fase) {
                            return; // la hoja no es de esta fase
                        }
                        $encabezados = array_map(fn ($c) => $this->normalizarEncabezado($c), $fila);
                        $resultado = new ResultadoHoja($nombre, $fase);
                        continue;
                    }

                    if ($this->filaVacia($fila)) {
                        continue;
                    }

                    $datos = $this->combinar($encabezados, $fila);
                    $numeroFila = $i + 1; // número de fila como se ve en Excel

                    $fase === 'empleados'
                        ? $this->importarEmpleado($datos, $numeroFila, $resultado)
                        : $this->importarEquipo($datos, $numeroFila, $resultado);
                }

                if ($resultado) {
                    $resultados[] = $resultado;
                }
            });
        }

        return $resultados;
    }

    // ------------------------------------------------------------------
    // Empleados
    // ------------------------------------------------------------------

    private function importarEmpleado(array $d, int $fila, ResultadoHoja $r): void
    {
        $numero = $this->texto($d['numero_empleado'] ?? null);
        $nombre = $this->texto($d['nombre'] ?? null);
        $correo = $this->texto($d['correo'] ?? null);
        $departamento = $this->texto($d['departamento'] ?? null);
        $clave = $numero ?? $nombre ?? '—';

        $errores = [];
        if ($numero === null) {
            $errores[] = 'falta el número de empleado';
        }
        if ($nombre === null) {
            $errores[] = 'falta el nombre';
        }
        if ($departamento === null) {
            $errores[] = 'falta el departamento';
        }
        if ($correo !== null && ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = "el correo '{$correo}' no es válido";
        }
        if ($errores) {
            $r->rechazar($fila, $clave, ucfirst(implode('; ', $errores)).'.');

            return;
        }

        // No se duplican empleados: si ya existe, se deja como está.
        if (Empleado::where('numero_empleado', $numero)->exists()) {
            $r->omitir($fila, $clave, 'El empleado ya existía; no se modificó.');

            return;
        }

        $this->guardarFila($fila, $clave, $r, function () use ($numero, $nombre, $correo, $departamento) {
            $depto = Departamento::firstOrCreate(['nombre' => $departamento]);

            Empleado::create([
                'numero_empleado' => $numero,
                'nombre' => $nombre,
                'correo' => $correo,
                'departamento_id' => $depto->id,
                'activo' => true,
            ]);
        });
    }

    // ------------------------------------------------------------------
    // Equipos
    // ------------------------------------------------------------------

    private function importarEquipo(array $d, int $fila, ResultadoHoja $r): void
    {
        $serie = $this->texto($d['numero_serie'] ?? null);
        $activo = $this->texto($d['numero_activo'] ?? null);
        $tipo = ($t = $this->texto($d['tipo'] ?? null)) !== null ? Str::lower($t) : null;
        $marca = $this->texto($d['marca'] ?? null);
        $modelo = $this->texto($d['modelo'] ?? null);
        $numeroEmpleado = $this->texto($d['empleado'] ?? null);
        $clave = $serie ?? ($activo ? "activo {$activo}" : '—');

        $errores = [];

        if ($serie === null) {
            $errores[] = 'falta el número de serie';
        } elseif (Equipo::where('numero_serie', $serie)->exists()) {
            $errores[] = "el número de serie {$serie} ya existe";
        }

        if ($activo !== null && Equipo::where('numero_activo', $activo)->exists()) {
            $errores[] = "el número de activo {$activo} ya existe";
        }

        if ($tipo === null) {
            $errores[] = 'falta el tipo';
        } elseif (! array_key_exists($tipo, Equipo::TIPOS)) {
            $errores[] = "tipo '{$tipo}' no válido (use: ".implode(', ', array_keys(Equipo::TIPOS)).')';
        }

        if ($marca === null) {
            $errores[] = 'falta la marca';
        }
        if ($modelo === null) {
            $errores[] = 'falta el modelo';
        }

        $fechaAdquisicion = null;
        if (filled($d['fecha_adquisicion'] ?? null)) {
            $fechaAdquisicion = $this->fecha($d['fecha_adquisicion']);
            if (! $fechaAdquisicion) {
                $errores[] = "la fecha de adquisición '{$this->texto($d['fecha_adquisicion'])}' no es válida";
            }
        }

        $empleado = null;
        if ($numeroEmpleado !== null) {
            $empleado = Empleado::where('numero_empleado', $numeroEmpleado)->first();
            if (! $empleado) {
                $errores[] = "el empleado {$numeroEmpleado} no existe";
            } elseif (! $empleado->activo) {
                $errores[] = "el empleado {$numeroEmpleado} está inactivo";
            }
        }

        if ($errores) {
            $r->rechazar($fila, $clave, ucfirst(implode('; ', $errores)).'.');

            return;
        }

        $this->guardarFila($fila, $clave, $r, function () use ($d, $serie, $activo, $tipo, $marca, $modelo, $fechaAdquisicion, $empleado) {
            $equipo = Equipo::create([
                'numero_serie' => $serie,
                'numero_activo' => $activo,
                'tipo' => $tipo,
                'marca' => $marca,
                'modelo' => $modelo,
                'fecha_adquisicion' => $fechaAdquisicion?->toDateString(),
                'ubicacion_almacen' => $this->texto($d['ubicacion_almacen'] ?? null),
                'observaciones' => $this->texto($d['observaciones'] ?? null),
            ]);

            // Con empleado: se asigna con la fecha de la importación (mismas reglas que el panel).
            if ($empleado) {
                $this->asignaciones->asignar($equipo, $empleado->id, today(), 'Asignación registrada por importación desde Excel.');
            }
        });
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    /** Guarda una fila en su propia transacción; si falla, se rechaza solo esa fila. */
    private function guardarFila(int $fila, string $clave, ResultadoHoja $r, callable $guardar): void
    {
        try {
            DB::transaction($guardar);
            $r->importadas++;
        } catch (ReglaNegocioException $e) {
            $r->rechazar($fila, $clave, $e->getMessage());
        } catch (UniqueConstraintViolationException) {
            $r->rechazar($fila, $clave, 'Dato duplicado: ya existe un registro con ese valor único.');
        } catch (Throwable $e) {
            Log::error('Importación Excel: error en fila', ['hoja' => $r->hoja, 'fila' => $fila, 'error' => $e->getMessage()]);
            $r->rechazar($fila, $clave, 'Error inesperado al guardar la fila (ver registro del sistema).');
        }
    }

    /** @param callable(string $nombre, iterable<int, array> $filas): void $porHoja */
    private function recorrerHojas(string $ruta, callable $porHoja): void
    {
        $reader = new Reader();
        $reader->open($ruta);

        try {
            foreach ($reader->getSheetIterator() as $hoja) {
                $porHoja($hoja->getName(), (function () use ($hoja) {
                    $i = 0;
                    foreach ($hoja->getRowIterator() as $fila) {
                        yield $i++ => $fila->toArray();
                    }
                })());
            }
        } finally {
            $reader->close();
        }
    }

    private function tipoPorEncabezados(array $fila): ?string
    {
        $encabezados = array_map(fn ($c) => $this->normalizarEncabezado($c), $fila);

        if (in_array('numero_serie', $encabezados, true)) {
            return 'equipos';
        }
        if (in_array('numero_empleado', $encabezados, true) && in_array('departamento', $encabezados, true)) {
            return 'empleados';
        }

        return null;
    }

    /** "Número de serie " -> "numero_de_serie"; "numero_serie" se queda igual. */
    private function normalizarEncabezado(mixed $valor): string
    {
        return Str::of((string) $valor)->ascii()->lower()->trim()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();
    }

    private function combinar(array $encabezados, array $fila): array
    {
        $datos = [];
        foreach ($encabezados as $i => $columna) {
            if ($columna !== '') {
                $datos[$columna] = $fila[$i] ?? null;
            }
        }

        return $datos;
    }

    private function filaVacia(array $fila): bool
    {
        foreach ($fila as $celda) {
            if ($this->texto($celda) !== null) {
                return false;
            }
        }

        return true;
    }

    /** Valor de celda como texto limpio, o null si está vacía. */
    private function texto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        if ($valor instanceof DateTimeInterface) {
            return $valor->format('Y-m-d');
        }
        if (is_float($valor) && floor($valor) === $valor) {
            $valor = (int) $valor; // 1001.0 -> "1001"
        }
        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }

    /** Acepta fecha de Excel, "2024-03-10" o "10/03/2024". */
    private function fecha(mixed $valor): ?Carbon
    {
        if ($valor instanceof DateTimeInterface) {
            return Carbon::instance($valor)->startOfDay();
        }

        $texto = $this->texto($valor);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $formato) {
            try {
                $fecha = Carbon::createFromFormat('!'.$formato, $texto);
                if ($fecha && $fecha->format($formato) === $texto) {
                    return $fecha;
                }
            } catch (Throwable) {
                // probar el siguiente formato
            }
        }

        return null;
    }
}
