<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tokens_api')) {
            Schema::create('tokens_api', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('usuario_id');
                $table->char('huella', 64)->unique();
                $table->dateTime('creado_en');
                $table->dateTime('expira_en');
                $table->index(['usuario_id', 'expira_en']);
                $table->foreign('usuario_id')->references('id')->on('usuarios')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tokens_api');
    }
};
