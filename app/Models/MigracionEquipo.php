<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MigracionEquipo extends Model
{
    protected $table = 'migraciones_equipo';

    protected $fillable = [
        'empleado_id', 'equipo_anterior_id', 'equipo_nuevo_id', 'respaldo_id',
        'fecha', 'observaciones', 'user_id',
    ];

    protected $casts = ['fecha' => 'date'];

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
