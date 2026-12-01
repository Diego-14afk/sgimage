<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Respaldo extends Model
{
    protected $table = 'respaldos';

    protected $fillable = [
        'empleado_id', 'equipo_id', 'fecha', 'ubicacion', 'observaciones', 'user_id',
    ];

    protected $casts = ['fecha' => 'date'];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function equipo()
    {
        return $this->belongsTo(Equipo::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function migracion()
    {
        return $this->hasOne(MigracionEquipo::class);
    }
}
