<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Para el historial: quién registró cada devolución y quién dio de baja el equipo
 * (la asignación ya guarda en user_id quién la registró).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asignaciones', function (Blueprint $table) {
            $table->foreignId('devuelto_por')->nullable()->after('user_id')->constrained('users');
        });

        Schema::table('equipos', function (Blueprint $table) {
            $table->foreignId('baja_por')->nullable()->after('motivo_baja')->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('asignaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('devuelto_por');
        });

        Schema::table('equipos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('baja_por');
        });
    }
};
