<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guarda a dónde se envió el equipo anterior en el cambio de equipo,
     * para que el historial no dependa del estado actual del equipo.
     */
    public function up(): void
    {
        Schema::table('migraciones_equipo', function (Blueprint $table) {
            $table->string('destino_equipo_anterior')->default('almacen')->after('equipo_nuevo_id'); // almacen | baja
        });
    }

    public function down(): void
    {
        Schema::table('migraciones_equipo', function (Blueprint $table) {
            $table->dropColumn('destino_equipo_anterior');
        });
    }
};
