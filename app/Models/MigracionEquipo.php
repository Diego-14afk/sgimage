<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MigracionEquipo extends Model
{
    protected $table = 'migraciones_equipo';

    public const DESTINOS = [
        'almacen' => 'Regresa a almacén',
        'baja' => 'Se da de baja',
    ];

    protected $fillable = [
        'empleado_id', 'equipo_anterior_id', 'equipo_nuevo_id', 'destino_equipo_anterior',
        'respaldo_id', 'fecha', 'observaciones', 'user_id',
    ];

    protected $casts = ['fecha' => 'date'];

    protected static function booted(): void
    {
        // Quién registró el cambio de equipo: siempre el usuario actual.
        static::creating(function (MigracionEquipo $migracion) {
            $migracion->user_id ??= auth()->id();
        });
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function equipoAnterior()
    {
        return $this->belongsTo(Equipo::class, 'equipo_anterior_id');
    }

    public function equipoNuevo()
    {
        return $this->belongsTo(Equipo::class, 'equipo_nuevo_id');
    }

    public function respaldo()
    {
        return $this->belongsTo(Respaldo::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
