<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Equipos\EquipoResource;
use App\Models\Equipo;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Tarjetas del dashboard: total de equipos por estado. Cada tarjeta abre la
 * lista de equipos filtrada por ese estado.
 */
class EquiposPorEstado extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Equipos por estado';

    protected function getStats(): array
    {
        // Una sola consulta agrupada.
        $totales = Equipo::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $tarjeta = fn (string $estado, string $descripcion, $icono, string $color) => Stat::make(
            Equipo::ESTADOS[$estado],
            number_format((int) ($totales[$estado] ?? 0)),
        )
            ->description($descripcion)
            ->descriptionIcon($icono)
            ->color($color)
            ->url(EquipoResource::getUrl('index', ['filters' => ['estado' => ['value' => $estado]]]));

        return [
            $tarjeta('almacen', 'Disponibles para asignar', Heroicon::OutlinedArchiveBox, 'gray'),
            $tarjeta('asignado', 'En uso por empleados', Heroicon::OutlinedUser, 'success'),
            $tarjeta('baja', 'Fuera de servicio', Heroicon::OutlinedNoSymbol, 'danger'),
        ];
    }
}
