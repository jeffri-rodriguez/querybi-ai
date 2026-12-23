<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('fuentes_datos', 'credencial_cifrada')) {
            Schema::table('fuentes_datos', function (Blueprint $table) {
                $table->text('credencial_cifrada')->nullable()->after('referencia_credencial');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('fuentes_datos', 'credencial_cifrada')) {
            Schema::table('fuentes_datos', function (Blueprint $table) {
                $table->dropColumn('credencial_cifrada');
            });
        }
    }
};
