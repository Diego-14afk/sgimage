<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('migraciones_equipo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados');
            $table->foreignId('equipo_anterior_id')->constrained('equipos');
            $table->foreignId('equipo_nuevo_id')->constrained('equipos');
            $table->foreignId('respaldo_id')->constrained('respaldos'); // RN-05: sin respaldo no hay migración
            $table->date('fecha');
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('migraciones_equipo');
    }
};
