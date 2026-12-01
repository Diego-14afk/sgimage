<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asignacion extends Model
{
    protected $table = 'asignaciones';

    // equipo_activo_id es una columna virtual calculada por MySQL: no se llena.
    protected $fillable = [
        'equipo_id', 'empleado_id', 'fecha_asignacion', 'fecha_devolucion',
        'observaciones', 'user_id', 'devuelto_por',
    ];

    protected $casts = [
        'fecha_asignacion' => 'date',
        'fecha_devolucion' => 'date',
    ];

    public function equipo()
    {
        return $this->belongsTo(Equipo::class);
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Usuario que registró la devolución. */
    public function devueltoPor()
    {
        return $this->belongsTo(User::class, 'devuelto_por');
    }
}
