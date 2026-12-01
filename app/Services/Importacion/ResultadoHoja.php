<?php

namespace App\Services\Importacion;

/**
 * Resumen de la importación de una hoja del Excel.
 */
class ResultadoHoja
{
    public int $importadas = 0;

    /** @var array<int, array{fila: int, clave: string, motivo: string}> */
    public array $omitidas = [];

    /** @var array<int, array{fila: int, clave: string, motivo: string}> */
    public array $rechazadas = [];

    public function __construct(
        public string $hoja,
        public string $tipo,   // empleados | equipos
    ) {
    }

    public function omitir(int $fila, string $clave, string $motivo): void
    {
        $this->omitidas[] = compact('fila', 'clave', 'motivo');
    }

    public function rechazar(int $fila, string $clave, string $motivo): void
    {
        $this->rechazadas[] = compact('fila', 'clave', 'motivo');
    }

    public function toArray(): array
    {
        return [
            'hoja' => $this->hoja,
            'tipo' => $this->tipo,
            'importadas' => $this->importadas,
            'omitidas' => $this->omitidas,
            'rechazadas' => $this->rechazadas,
        ];
    }
}
