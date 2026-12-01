<?php

namespace Database\Seeders;

use App\Models\Equipo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos de prueba de volumen para medir el rendimiento (ERS: < 3 s con 2,000 equipos).
 *
 *   php artisan db:seed --class=EquiposPruebaSeeder
 *
 * Genera 2,000 equipos (serie PRB-000001...), 300 empleados (PRB-E0001...) en
 * 8 departamentos, asignaciones activas para los equipos asignados e historial
 * de asignaciones ya devueltas. Aproximadamente: 60 % asignados, 30 % en
 * almacén y 10 % de baja.
 *
 * IMPORTANTE: los equipos no se borran (baja lógica), así que conviene
 * correrlo en una base de pruebas, no en la base de producción.
 * Si ya existen equipos PRB-, no hace nada.
 */
class EquiposPruebaSeeder extends Seeder
{
    public const EQUIPOS = 2000;

    public const EMPLEADOS = 300;

    private const DEPARTAMENTOS = [
        'Sistemas', 'Contabilidad', 'Recursos Humanos', 'Ventas',
        'Compras', 'Almacén', 'Dirección', 'Mercadotecnia',
    ];

    private const MODELOS = [
        'laptop' => ['Dell' => ['Latitude 5440', 'Latitude 7440'], 'HP' => ['ProBook 450 G10', 'EliteBook 840'], 'Lenovo' => ['ThinkPad T14', 'ThinkPad E14']],
        'escritorio' => ['Dell' => ['OptiPlex 7010', 'OptiPlex 3000'], 'HP' => ['EliteDesk 800 G9', 'ProDesk 400'], 'Lenovo' => ['ThinkCentre M70q']],
        'monitor' => ['Dell' => ['P2422H', 'E2423H'], 'LG' => ['24MK430H', '27UL500'], 'Samsung' => ['S24R350']],
        'impresora' => ['HP' => ['LaserJet Pro M404', 'OfficeJet Pro 9010'], 'Brother' => ['HL-L2350DW'], 'Epson' => ['EcoTank L3250']],
        'otro' => ['APC' => ['Back-UPS 600'], 'Cisco' => ['Catalyst 1000'], 'Logitech' => ['MeetUp']],
    ];

    public function run(): void
    {
        if (Equipo::where('numero_serie', 'like', 'PRB-%')->exists()) {
            $this->command?->warn('Ya existen equipos de prueba (PRB-); no se generan de nuevo.');

            return;
        }

        mt_srand(2026); // datos reproducibles
        $usuario = User::query()->orderBy('id')->value('id');
        $ahora = now();

        DB::transaction(function () use ($usuario, $ahora) {
            // Departamentos y empleados.
            $deptos = collect(self::DEPARTAMENTOS)
                ->map(fn ($nombre) => DB::table('departamentos')->where('nombre', $nombre)->value('id')
                    ?? DB::table('departamentos')->insertGetId(['nombre' => $nombre, 'created_at' => $ahora, 'updated_at' => $ahora]))
                ->all();

            $nombres = ['Ana', 'Luis', 'María', 'José', 'Carmen', 'Jorge', 'Laura', 'Miguel', 'Sofía', 'Pedro', 'Elena', 'Raúl'];
            $apellidos = ['García', 'López', 'Martínez', 'Hernández', 'Pérez', 'Sánchez', 'Ramírez', 'Torres', 'Flores', 'Rivera', 'Gómez', 'Díaz'];

            $empleados = [];
            for ($i = 1; $i <= self::EMPLEADOS; $i++) {
                $nombre = $nombres[mt_rand(0, 11)].' '.$apellidos[mt_rand(0, 11)].' '.$apellidos[mt_rand(0, 11)];
                $empleados[] = [
                    'numero_empleado' => sprintf('PRB-E%04d', $i),
                    'nombre' => $nombre,
                    'correo' => Str::slug($nombre, '.').".{$i}@empresa.test",
                    'departamento_id' => $deptos[mt_rand(0, count($deptos) - 1)],
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
            DB::table('empleados')->insert($empleados);
            $empleadoIds = DB::table('empleados')->where('numero_empleado', 'like', 'PRB-E%')->pluck('id')->all();

            // Equipos.
            $equipos = [];
            for ($i = 1; $i <= self::EQUIPOS; $i++) {
                $tipo = array_rand(self::MODELOS);
                $marca = array_rand(self::MODELOS[$tipo]);
                $modelos = self::MODELOS[$tipo][$marca];
                $azar = mt_rand(1, 100);
                $estado = $azar <= 60 ? 'asignado' : ($azar <= 90 ? 'almacen' : 'baja');
                $adquisicion = $ahora->copy()->subDays(mt_rand(1100, 2000)); // antes de cualquier asignación

                $equipos[] = [
                    'numero_serie' => sprintf('PRB-%06d', $i),
                    'numero_activo' => sprintf('ACT-%06d', $i),
                    'tipo' => $tipo,
                    'marca' => $marca,
                    'modelo' => $modelos[mt_rand(0, count($modelos) - 1)],
                    'estado' => $estado,
                    'ubicacion_almacen' => 'Almacén '.chr(65 + mt_rand(0, 3)).'-'.mt_rand(1, 20),
                    'fecha_adquisicion' => $adquisicion->toDateString(),
                    'fecha_baja' => $estado === 'baja' ? $ahora->copy()->subDays(mt_rand(1, 150))->toDateString() : null,
                    'motivo_baja' => $estado === 'baja' ? 'Equipo obsoleto (dato de prueba)' : null,
                    'baja_por' => $estado === 'baja' ? $usuario : null,
                    'created_by' => $usuario,
                    'updated_by' => $usuario,
                    'created_at' => $adquisicion,
                    'updated_at' => $ahora,
                ];
            }
            foreach (array_chunk($equipos, 500) as $lote) {
                DB::table('equipos')->insert($lote);
            }

            // Asignaciones: historial devuelto para algunos equipos y activa para los asignados.
            $asignaciones = [];
            $registros = DB::table('equipos')->where('numero_serie', 'like', 'PRB-%')->get(['id', 'estado']);
            foreach ($registros as $equipo) {
                $previas = mt_rand(0, 2);
                $dia = 1000;
                for ($k = 0; $k < $previas; $k++) {
                    $inicio = $ahora->copy()->subDays($dia);
                    $fin = $inicio->copy()->addDays(mt_rand(30, 250));
                    $dia -= 300;
                    $asignaciones[] = $this->asignacion($equipo->id, $empleadoIds, $inicio, $fin, $usuario);
                }
                if ($equipo->estado === 'asignado') {
                    $asignaciones[] = $this->asignacion($equipo->id, $empleadoIds, $ahora->copy()->subDays(mt_rand(1, 90)), null, $usuario);
                }
            }
            foreach (array_chunk($asignaciones, 500) as $lote) {
                DB::table('asignaciones')->insert($lote);
            }
        });

        $this->command?->info(sprintf(
            'Generados %d equipos, %d empleados y %d asignaciones de prueba.',
            self::EQUIPOS, self::EMPLEADOS,
            DB::table('asignaciones')->whereIn('equipo_id', DB::table('equipos')->where('numero_serie', 'like', 'PRB-%')->select('id'))->count(),
        ));
    }

    private function asignacion(int $equipoId, array $empleadoIds, $inicio, $fin, ?int $usuario): array
    {
        return [
            'equipo_id' => $equipoId,
            'empleado_id' => $empleadoIds[array_rand($empleadoIds)],
            'fecha_asignacion' => $inicio->toDateString(),
            'fecha_devolucion' => $fin?->toDateString(),
            'observaciones' => null,
            'user_id' => $usuario,
            'devuelto_por' => $fin ? $usuario : null,
            'created_at' => $inicio,
            'updated_at' => $fin ?? $inicio,
        ];
    }
}
