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

    protected static function booted(): void
    {
        // Quién registró el respaldo: siempre el usuario actual.
        static::creating(function (Respaldo $respaldo) {
            $respaldo->user_id ??= auth()->id();
        });
    }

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
