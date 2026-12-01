<?php

namespace App\Models;

use App\Exceptions\ReglaNegocioException;
use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    protected $fillable = [
        'numero_serie', 'numero_activo', 'tipo', 'marca', 'modelo', 'estado',
        'ubicacion_almacen', 'fecha_adquisicion', 'fecha_baja', 'motivo_baja', 'observaciones',
    ];

    protected $casts = ['fecha_adquisicion' => 'date', 'fecha_baja' => 'date'];

    public const EDITABLES_EN_BAJA = ['observaciones', 'updated_at', 'updated_by'];

    // Todo equipo nuevo entra al almacén.
    protected $attributes = ['estado' => 'almacen'];

    public const ESTADOS = [
        'almacen' => 'En almacén',
        'asignado' => 'Asignado',
        'baja' => 'Baja',
    ];

    public const TIPOS = [
        'laptop' => 'Laptop',
        'escritorio' => 'Computadora de escritorio',
        'monitor' => 'Monitor',
        'impresora' => 'Impresora',
        'otro' => 'Otro',
    ];

    protected static function booted(): void
    {
        static::creating(function ($equipo) {
            $equipo->created_by = auth()->id();
            $equipo->updated_by = auth()->id();
        });
        static::updating(function ($equipo) {
            // Un equipo dado de baja solo admite cambios en sus observaciones.
            if ($equipo->getOriginal('estado') === 'baja') {
                $cambios = array_diff(array_keys($equipo->getDirty()), self::EDITABLES_EN_BAJA);
                if ($cambios !== []) {
                    throw new ReglaNegocioException(
                        "El equipo {$equipo->numero_serie} está dado de baja; solo se pueden modificar sus observaciones."
                    );
                }
            }

            $equipo->updated_by = auth()->id();
        });

        // Los equipos nunca se borran físicamente (baja lógica).
        static::deleting(function ($equipo) {
            throw new ReglaNegocioException('Los equipos no se pueden eliminar; utilice la acción "Dar de baja".');
        });
    }

    public function componentes()
    {
        return $this->hasMany(Componente::class);
    }

    public function asignaciones()
    {
        return $this->hasMany(Asignacion::class);
    }

    public function asignacionActual()
    {
        return $this->hasOne(Asignacion::class)->whereNull('fecha_devolucion');
    }

    /** Usuario que dio de baja el equipo. */
    public function bajaPor()
    {
        return $this->belongsTo(User::class, 'baja_por');
    }

    public function creadoPor()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Cambios de equipo en los que este equipo fue sustituido. */
    public function migracionesComoAnterior()
    {
        return $this->hasMany(MigracionEquipo::class, 'equipo_anterior_id');
    }

    /** Cambios de equipo en los que este equipo se entregó como nuevo. */
    public function migracionesComoNuevo()
    {
        return $this->hasMany(MigracionEquipo::class, 'equipo_nuevo_id');
    }
}
