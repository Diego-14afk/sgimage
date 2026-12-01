<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    protected $fillable = [
        'numero_serie', 'numero_activo', 'tipo', 'marca', 'modelo', 'estado',
        'ubicacion_almacen', 'fecha_adquisicion', 'fecha_baja', 'motivo_baja', 'observaciones',
    ];

    protected $casts = ['fecha_adquisicion' => 'date', 'fecha_baja' => 'date'];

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
            $equipo->updated_by = auth()->id();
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
}