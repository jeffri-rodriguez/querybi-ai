<?php


use App\Models\Usuario;
use App\Services\ConexionFuenteService;
use App\Services\ConsultasService;
use App\Services\EvaluacionIaService;
use App\Services\GeminiSqlService;
use App\Services\RecuperacionService;
use App\Services\ValidadorConsultaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('querybi:verificar {--demo : Comprobar lectura autorizada de Tienda Demo}
    {--ia : Exigir configuración de Gemini} {--smtp : Exigir configuración SMTP}', function () {
    $fallos = 0;
    $comprobar = function (string $nombre, bool $correcto, bool $obligatorio = true) use (&$fallos): void {
        if ($correcto) {
            $this->info("OK | {$nombre}");
        } elseif ($obligatorio) {
            $fallos++;
            $this->error("ERROR | {$nombre}");
        } else {
            $this->warn("PENDIENTE | {$nombre}");
        }
    };

    $this->line('QueryBI AI · Entorno: ' . app()->environment());
    $comprobar('PHP 8.2+ y PDO MySQL', PHP_VERSION_ID >= 80200 && extension_loaded('pdo_mysql'));
    $comprobar('APP_URL válida', filter_var(config('app.url'), FILTER_VALIDATE_URL) !== false
        && in_array(parse_url(config('app.url'), PHP_URL_SCHEME), ['http', 'https'], true));
    $comprobar('Depuración desactivada', !config('app.debug'), app()->isProduction());
    try {
        app('encrypter');
        $comprobar('APP_KEY válida', true);
    } catch (Throwable) {
        $comprobar('APP_KEY válida', false);
    }
    foreach ([storage_path('framework/cache/data'), storage_path('framework/sessions'), storage_path('framework/views'),
        storage_path('logs'), base_path('bootstrap/cache')] as $directorio) {
        $comprobar('Escritura en ' . substr($directorio, strlen(base_path()) + 1), is_dir($directorio) && is_writable($directorio));
    }

    $tablas = ['empresas', 'usuarios', 'fuentes_datos', 'esquema_tablas', 'esquema_columnas', 'esquema_relaciones',
        'historial_consultas', 'resultados_consulta', 'reportes', 'tokens_api', 'tokens_recuperacion', 'evaluaciones_ia'];
    $baseDisponible = false;
    try {
        DB::selectOne('SELECT 1 AS disponible');
        $comprobar('Conexión MySQL/MariaDB de la plataforma', true);
        $faltantes = array_filter($tablas, fn (string $tabla) => !Schema::hasTable($tabla));
        $baseDisponible = !$faltantes && Schema::hasColumn('fuentes_datos', 'credencial_cifrada')
            && Schema::hasColumns('historial_consultas', ['sql_ejecutado', 'modelo_ia', 'metodo_ia', 'duracion_generacion_ms']);
        $comprobar('Esquema de plataforma completo', $baseDisponible);
        if ($faltantes) $this->line('Tablas pendientes: ' . implode(', ', $faltantes));
    } catch (Throwable) {
        $comprobar('Conexión y comprobación del esquema de plataforma', false);
    }

    if ($this->option('demo')) {
        $lectura = false;
        if ($baseDisponible) {
            try {
                $admin = Usuario::query()->where('empresa_id', 1)->where('rol', 'administrador')->where('activo', true)->first();
                if ($admin && app(EvaluacionIaService::class)->disponible($admin)) {
                    DB::transaction(function () use ($admin) {
                        $id = ConsultasService::FUENTE_EJEMPLOS;
                        $sql = app(ValidadorConsultaService::class)->sqlParaEjecucion($admin, $id, 'SELECT COUNT(*) AS cantidad FROM ventas');
                        app(ConexionFuenteService::class)->ejecutarConsulta($admin, $id, $sql);
                    });
                    $lectura = true;
                }
            } catch (Throwable) {
                // El resultado de esta comprobación no expone detalles de las conexiones.
            }
        }
        $comprobar('Consulta de solo lectura sobre Tienda Demo', $lectura);
    }
    $comprobar('Configuración Gemini', app(GeminiSqlService::class)->disponible(), (bool) $this->option('ia'));
    $comprobar('Configuración SMTP', app(RecuperacionService::class)->disponible(), (bool) $this->option('smtp'));
    return $fallos > 0 ? Command::FAILURE : Command::SUCCESS;
})->purpose('Comprueba la preparación local del despliegue sin mostrar credenciales');
