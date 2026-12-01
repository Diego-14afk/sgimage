<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empleado extends Model
{
    protected $fillable = ['numero_empleado', 'nombre', 'correo', 'departamento_id', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function departamento()
    {
        return $this->belongsTo(Departamento::class);
    }

    public function asignaciones()
    {
        return $this->hasMany(Asignacion::class);
    }
}