<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('historial_consultas', 'sql_ejecutado')) {
            Schema::table('historial_consultas', function (Blueprint $table) {
                $table->text('sql_ejecutado')->nullable()->after('sql_generado');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('historial_consultas', 'sql_ejecutado')) {
            Schema::table('historial_consultas', function (Blueprint $table) {
                $table->dropColumn('sql_ejecutado');
            });
        }
    }
};
