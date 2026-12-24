<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('historial_consultas', 'modelo_ia')) {
            Schema::table('historial_consultas', function (Blueprint $table) {
                $table->string('modelo_ia', 128)->nullable()->after('sql_generado');
            });
        }
        if (!Schema::hasColumn('historial_consultas', 'metodo_ia')) {
            Schema::table('historial_consultas', function (Blueprint $table) {
                $table->string('metodo_ia', 32)->nullable()->after('modelo_ia');
            });
        }
        if (!Schema::hasColumn('historial_consultas', 'duracion_generacion_ms')) {
            Schema::table('historial_consultas', function (Blueprint $table) {
                $table->unsignedInteger('duracion_generacion_ms')->nullable()->after('metodo_ia');
            });
        }
    }

    public function down(): void
    {
        foreach (['duracion_generacion_ms', 'metodo_ia', 'modelo_ia'] as $columna) {
            if (Schema::hasColumn('historial_consultas', $columna)) {
                Schema::table('historial_consultas', function (Blueprint $table) use ($columna) {
                    $table->dropColumn($columna);
                });
            }
        }
    }
};
