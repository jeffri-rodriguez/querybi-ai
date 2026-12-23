<?php

use App\Http\Controllers\ConsultasController;
use App\Models\Usuario;
use App\Services\GeneracionConsultaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\Client\Request as SolicitudHttp;
use Illuminate\Support\Facades\Http;

// Este archivo se ejecuta desde la copia temporal de la aplicación usada por verificar.py.
require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!app()->environment('testing')) {
    throw new RuntimeException('La prueba de persistencia requiere la base de pruebas temporal.');
}
config(['services.gemini.key' => 'clave-exclusiva-de-prueba', 'services.gemini.model' => 'gemini-modelo-prueba']);

function verificar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$usuario = Usuario::query()->where('email', 'usuario@tienda.test')->firstOrFail();
$otro = Usuario::query()->where('email', 'admin@empresa.test')->firstOrFail();
$fuenteAjena = (int) $argv[1];
$sinEsquema = (int) $argv[2];
$generacion = $app->make(GeneracionConsultaService::class);
$controlador = $app->make(ConsultasController::class);
$preguntas = [
    '¿Cuánto se vendió en el primer trimestre de 2025?' => ['estado' => 'generada', 'sql' => 'SELECT SUM(total_importe) AS total FROM ventas', 'motivo' => ''],
    '¿Cuál fue la ganancia neta?' => ['estado' => 'no_disponible', 'sql' => '', 'motivo' => 'Faltan los costos autorizados.'],
    '¿Qué ventas hay disponibles?' => ['estado' => 'generada', 'sql' => 'DROP TABLE ventas', 'motivo' => ''],
    '¿Cuántas ventas hubo en enero?' => null,
    'Ventas mensuales del primer trimestre de 2025' => ['estado' => 'generada', 'sql' => 'SELECT COUNT(*) FROM ventas', 'motivo' => ''],
    '¿Cuánto vendimos por ciudad?' => ['estado' => 'generada', 'sql' => 'SELECT c.ciudad, SUM(v.total_importe) AS total FROM clientes c JOIN ventas v ON c.id = v.cliente_id GROUP BY c.ciudad ORDER BY total DESC', 'motivo' => ''],
    '¿Cuál es el campo obsoleto?' => ['estado' => 'generada', 'sql' => 'SELECT campo_inexistente FROM ventas', 'motivo' => ''],
    '¿En qué ciudades tenemos sucursales?' => ['estado' => 'generada', 'sql' => 'SELECT ciudad FROM sucursales', 'motivo' => ''],
    '¿Hubo ventas antes de 2000?' => ['estado' => 'generada', 'sql' => "SELECT id FROM ventas WHERE fecha_venta < '2000-01-01'", 'motivo' => ''],
    'Mostrar todas las filas de prueba' => ['estado' => 'generada', 'sql' => 'SELECT id, etiqueta FROM prueba_filas_ia ORDER BY id', 'motivo' => ''],
    'Mostrar cinco filas después de las primeras diez' => ['estado' => 'generada', 'sql' => 'SELECT id FROM prueba_filas_ia ORDER BY id LIMIT 5 OFFSET 10', 'motivo' => ''],
    'Mostrar 200 filas a partir de la tercera' => ['estado' => 'generada', 'sql' => 'SELECT id FROM prueba_filas_ia ORDER BY id LIMIT 200 OFFSET 2', 'motivo' => ''],
];
$llamadas = 0;
Http::preventStrayRequests();
Http::fake(function (SolicitudHttp $solicitud) use ($preguntas, &$llamadas) {
    $llamadas++;
    $entrada = json_decode($solicitud->data()['contents'][0]['parts'][0]['text'], true, 16, JSON_THROW_ON_ERROR);
    verificar(setContexto($entrada['esquema']), 'La petición no contiene un esquema autorizado de Tienda Demo.');
    verificar(array_key_exists($entrada['pregunta'], $preguntas), 'Se envió al modelo una pregunta fuera de las pruebas.');
    $respuesta = $preguntas[$entrada['pregunta']];
    if ($respuesta === null) {
        return Http::response(['error' => ['message' => 'clave-exclusiva-de-prueba']], 429);
    }
    return Http::response(['modelVersion' => 'gemini-modelo-prueba-123',
        'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($respuesta, JSON_THROW_ON_ERROR)]]]]]]);
});

function setContexto(array $contexto): bool
{
    return array_keys($contexto) === ['motor', 'tablas', 'relaciones'] && in_array('ventas', array_column($contexto['tablas'], 'nombre'), true);
}

$ids = [];
$sesion = $app->make('session')->driver();
$sesion->start();
foreach (array_keys($preguntas) as $pregunta) {
    $solicitud = Request::create('/presentacion/aplicacion/consultas.php', 'POST', ['fuente' => '1', 'pregunta' => $pregunta]);
    $solicitud->setUserResolver(fn () => $usuario);
    $solicitud->setLaravelSession($sesion);
    $respuesta = $controlador->index($solicitud);
    verificar($respuesta->getStatusCode() === 303, 'El formulario de consultas no redirigió al registro de IA.');
    parse_str(parse_url($respuesta->getTargetUrl(), PHP_URL_QUERY), $parametros);
    verificar(isset($parametros['consulta']), 'La consulta de IA no quedó registrada.');
    $ids[] = (int) $parametros['consulta'];
}
verificar($generacion->registrar($usuario, $fuenteAjena, '¿Cuántas ventas hubo?') === null, 'Se permitió generar para una fuente ajena.');
$ids[] = $generacion->registrar($otro, $sinEsquema, '¿Cuántas ventas hubo?');
verificar($llamadas === count($preguntas), 'Se llamó a Gemini para una fuente no autorizada o sin esquema.');
echo json_encode($ids, JSON_THROW_ON_ERROR);
