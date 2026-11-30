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
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_serie')->unique();          // RN-01
            $table->string('numero_activo')->nullable()->unique(); // opcional
            $table->string('tipo');                            // laptop, escritorio, monitor...
            $table->string('marca');
            $table->string('modelo');
            $table->string('estado')->default('almacen');      // almacen | asignado | baja
            $table->string('ubicacion_almacen')->nullable();
            $table->date('fecha_adquisicion')->nullable();
            $table->date('fecha_baja')->nullable();
            $table->text('motivo_baja')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');  // RN-08
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
