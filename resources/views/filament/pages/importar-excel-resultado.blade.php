{{-- Resumen de la importación: por hoja, filas importadas, omitidas y rechazadas con su motivo. --}}
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    @foreach ($resultado ?? [] as $hoja)
        <x-filament::section>
            <x-slot name="heading">
                Hoja «{{ $hoja['hoja'] }}» ({{ $hoja['tipo'] === 'empleados' ? 'Empleados' : 'Equipos' }})
            </x-slot>

            <div style="display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem;">
                <x-filament::badge color="success">Importadas: {{ $hoja['importadas'] }}</x-filament::badge>
                @if (count($hoja['omitidas']))
                    <x-filament::badge color="gray">Omitidas (ya existían): {{ count($hoja['omitidas']) }}</x-filament::badge>
                @endif
                <x-filament::badge :color="count($hoja['rechazadas']) ? 'danger' : 'gray'">
                    Rechazadas: {{ count($hoja['rechazadas']) }}
                </x-filament::badge>
            </div>

            @foreach (['rechazadas' => 'Filas rechazadas', 'omitidas' => 'Filas omitidas'] as $clave => $titulo)
                @if (count($hoja[$clave]))
                    <p style="font-weight: 600; margin: .75rem 0 .5rem;">{{ $titulo }}</p>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: .875rem;">
                            <thead>
                                <tr style="text-align: left; border-bottom: 1px solid rgba(127,127,127,.3);">
                                    <th style="padding: .4rem .6rem; width: 5rem;">Fila</th>
                                    <th style="padding: .4rem .6rem; width: 12rem;">{{ $hoja['tipo'] === 'empleados' ? 'Empleado' : 'Serie' }}</th>
                                    <th style="padding: .4rem .6rem;">Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($hoja[$clave] as $fila)
                                    <tr style="border-bottom: 1px solid rgba(127,127,127,.15);">
                                        <td style="padding: .4rem .6rem;">{{ $fila['fila'] }}</td>
                                        <td style="padding: .4rem .6rem; font-family: monospace;">{{ $fila['clave'] }}</td>
                                        <td style="padding: .4rem .6rem;">{{ $fila['motivo'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endforeach
        </x-filament::section>
    @endforeach
</div>
