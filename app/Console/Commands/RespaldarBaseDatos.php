<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Respaldo de la base de datos MySQL con mysqldump.
 *
 *   php artisan bd:respaldar
 *   php artisan bd:respaldar --carpeta=D:\Respaldos --conservar=12
 *
 * Genera <carpeta>/<base>_AAAA-MM-DD_HHMMSS.sql y borra los respaldos más
 * antiguos para conservar solo los N más recientes (0 = conservar todos).
 * Devuelve código 0 si todo salió bien y 1 si falló (útil para el
 * Programador de tareas de Windows).
 */
class RespaldarBaseDatos extends Command
{
    protected $signature = 'bd:respaldar
        {--carpeta= : Carpeta destino (por defecto config respaldos.carpeta)}
        {--conservar= : Cuántos respaldos conservar; 0 = todos (por defecto config respaldos.conservar)}';

    protected $description = 'Respalda la base de datos MySQL con mysqldump en la carpeta de respaldos';

    public function handle(): int
    {
        $conexion = config('database.default');
        $bd = config("database.connections.{$conexion}");

        if (($bd['driver'] ?? null) !== 'mysql') {
            $this->error("La conexión '{$conexion}' no es MySQL; no se puede usar mysqldump.");

            return self::FAILURE;
        }

        $carpeta = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->option('carpeta') ?: config('respaldos.carpeta')), DIRECTORY_SEPARATOR);
        $conservar = (int) ($this->option('conservar') ?? config('respaldos.conservar'));

        File::ensureDirectoryExists($carpeta);

        $archivo = $carpeta.DIRECTORY_SEPARATOR.$bd['database'].'_'.now()->format('Y-m-d_His').'.sql';
        $temporal = $archivo.'.parcial';

        $comando = [
            config('respaldos.mysqldump'),
            '--host='.$bd['host'],
            '--port='.$bd['port'],
            '--user='.$bd['username'],
            '--single-transaction',      // copia consistente sin bloquear tablas InnoDB
            '--routines',
            '--triggers',
            '--events',
            '--hex-blob',
            '--default-character-set=utf8mb4',
            '--result-file='.$temporal,
            $bd['database'],
        ];

        $this->info("Respaldando la base '{$bd['database']}'...");
        $inicio = microtime(true);

        // La contraseña va por variable de entorno, no en la línea de comandos.
        $proceso = new Process($comando, null, ['MYSQL_PWD' => (string) $bd['password']], null, config('respaldos.tiempo_limite'));

        try {
            $proceso->run();
        } catch (Throwable $e) {
            File::delete($temporal);
            $this->error('No se pudo ejecutar mysqldump: '.$e->getMessage());
            $this->line('Revise MYSQLDUMP_PATH en el archivo .env.');

            return self::FAILURE;
        }

        if (! $proceso->isSuccessful() || ! File::exists($temporal) || ! $this->dumpCompleto($temporal)) {
            File::delete($temporal);
            $this->error('El respaldo falló.');
            $this->line(trim($proceso->getErrorOutput()) ?: 'mysqldump no generó un archivo completo.');
            if ($proceso->getExitCode() === 1 && str_contains($proceso->getErrorOutput(), 'not recognized')) {
                $this->line('Revise MYSQLDUMP_PATH en el archivo .env.');
            }

            return self::FAILURE;
        }

        // Solo se da por bueno (se renombra a .sql) cuando mysqldump terminó completo.
        File::move($temporal, $archivo);

        $this->info(sprintf(
            'Respaldo creado: %s (%s, %.1f s)',
            $archivo,
            $this->tamano(File::size($archivo)),
            microtime(true) - $inicio,
        ));

        $this->limpiarAntiguos($carpeta, $bd['database'], $conservar);

        return self::SUCCESS;
    }

    /** mysqldump escribe "-- Dump completed" al final cuando termina sin errores. */
    private function dumpCompleto(string $ruta): bool
    {
        $f = fopen($ruta, 'rb');
        fseek($f, max(0, File::size($ruta) - 200));
        $final = stream_get_contents($f);
        fclose($f);

        return str_contains($final, '-- Dump completed');
    }

    private function limpiarAntiguos(string $carpeta, string $base, int $conservar): void
    {
        if ($conservar <= 0) {
            return;
        }

        // El nombre lleva la fecha en formato ordenable: orden alfabético = cronológico.
        $archivos = collect(File::glob($carpeta.DIRECTORY_SEPARATOR.$base.'_*.sql'))
            ->filter(fn ($ruta) => preg_match('/_\d{4}-\d{2}-\d{2}_\d{6}\.sql$/', $ruta))
            ->sort()
            ->values();

        foreach ($archivos->slice(0, max(0, $archivos->count() - $conservar)) as $viejo) {
            File::delete($viejo);
            $this->line('Respaldo antiguo eliminado: '.basename($viejo));
        }
    }

    private function tamano(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : round($bytes / 1024, 1).' KB';
    }
}
