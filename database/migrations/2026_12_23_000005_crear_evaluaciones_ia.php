<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('evaluaciones_ia')) {
            Schema::create('evaluaciones_ia', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('consulta_id')->unique();
                $table->string('caso_clave', 40);
                $table->string('version_casos', 64);
                $table->string('metodo', 32);
                $table->string('modelo', 128);
                $table->string('version_prompt', 16);
                $table->boolean('sql_valido')->nullable();
                $table->boolean('exactitud')->nullable();
                $table->unsignedInteger('generacion_ms')->nullable();
                $table->unsignedInteger('ejecucion_ms')->nullable();
                $table->longText('traza');
                $table->dateTime('creacion')->useCurrent();
                $table->foreign('consulta_id')->references('id')->on('historial_consultas');
                $table->index(['caso_clave', 'metodo']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones_ia');
    }
};
