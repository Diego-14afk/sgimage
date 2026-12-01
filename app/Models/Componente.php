<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Componente extends Model
{
    protected $fillable = ['equipo_id', 'tipo', 'descripcion', 'numero_serie'];

    public function equipo()
    {
        return $this->belongsTo(Equipo::class);
    }
}