<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tokens_recuperacion')) {
            Schema::create('tokens_recuperacion', function (Blueprint $table) {
                $table->unsignedInteger('usuario_id')->primary();
                $table->char('huella', 64)->unique();
                $table->string('correo', 120);
                $table->dateTime('creado_en');
                $table->dateTime('expira_en');
                $table->foreign('usuario_id')->references('id')->on('usuarios')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tokens_recuperacion');
    }
};
