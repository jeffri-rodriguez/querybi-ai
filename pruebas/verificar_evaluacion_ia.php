<?php

use App\Models\Usuario;
use App\Services\EvaluacionIaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!app()->environment('testing')) {
    throw new RuntimeException('La prueba de evaluación requiere la base temporal.');
}
config(['services.gemini.key' => 'clave-exclusiva-de-prueba', 'services.gemini.model' => 'gemini-evaluacion-prueba']);

function verificar(bool $condicion, string $mensaje): void
{
    if (!$condicion) throw new RuntimeException($mensaje);
}

$service = $app->make(EvaluacionIaService::class);
$admin = Usuario::query()->where('email', 'admin@tienda.test')->firstOrFail();
$usuario = Usuario::query()->where('email', 'usuario@tienda.test')->firstOrFail();
$otro = Usuario::query()->where('email', 'admin@empresa.test')->firstOrFail();
$casos = $service->casos();
$pruebas = [];
foreach ($casos as $clave => $caso) {
    $pruebas[] = [$clave, 'contexto_esquema', $caso['sql'], true, true];
}
$pruebas[] = ['cantidad_trimestre', 'zero_shot', 'DROP TABLE ventas', false, false];
$pruebas[] = ['cantidad_trimestre', 'few_shot', 'SELECT COUNT(*) FROM ventas WHERE MONTH(fecha_venta) = 1', true, false];
$pruebas[] = ['cantidad_trimestre', 'zero_shot', null, false, false];
$pruebas[] = ['cantidad_trimestre', 'few_shot', 'ERROR HTTP', null, null];
$pruebas[] = ['mensual', 'few_shot', str_replace('ORDER BY mes', 'ORDER BY mes DESC', $casos['mensual']['sql']), true, true];
$pruebas[] = ['productos', 'zero_shot', str_replace('ORDER BY unidades DESC', 'ORDER BY unidades ASC', $casos['productos']['sql']), true, false];
$indice = 0;
Http::preventStrayRequests();
Http::fake(function (Request $solicitud) use (&$indice, $pruebas, $casos) {
    [$clave, $metodo, $sql] = $pruebas[$indice++];
    $entrada = json_decode($solicitud->data()['contents'][0]['parts'][0]['text'], true, 32, JSON_THROW_ON_ERROR);
    verificar($entrada['pregunta'] === $casos[$clave]['pregunta'], 'Pregunta experimental incorrecta.');
    verificar(isset($entrada['esquema']) === ($metodo === 'contexto_esquema') && isset($entrada['ejemplos']) === ($metodo === 'few_shot'), 'Las estrategias mezclaron sus entradas.');
    verificar(!str_contains($solicitud->body(), 'clave-exclusiva-de-prueba'), 'La solicitud expuso una credencial.');
    if ($sql === 'ERROR HTTP') return Http::response([], 429);
    $salida = $sql === null ? ['estado' => 'no_disponible', 'sql' => '', 'motivo' => 'No hay información suficiente.']
        : ['estado' => 'generada', 'sql' => $sql, 'motivo' => ''];
    return Http::response(['modelVersion' => 'gemini-evaluacion-prueba-1', 'candidates' => [['finishReason' => 'STOP',
        'content' => ['parts' => [['text' => json_encode($salida, JSON_THROW_ON_ERROR)]]]]]]);
});

foreach ([$usuario, $otro] as $cuenta) {
    verificar(!$service->disponible($cuenta), 'Una cuenta sin acceso a Tienda Demo pudo evaluar.');
    try {
        $service->ejecutar($cuenta, 'cantidad_trimestre', 'zero_shot');
        throw new RuntimeException('Se ejecutó una evaluación fuera del alcance autorizado.');
    } catch (DomainException) {}
}
verificar($indice === 0, 'Se llamó a Gemini para una cuenta no autorizada.');

$ids = [];
foreach ($pruebas as [$clave, $metodo, $sql, $validez, $exactitud]) {
    $id = $service->ejecutar($admin, $clave, $metodo);
    $fila = $service->buscar($admin, $id);
    verificar($fila->sql_valido === $validez && $fila->exactitud === $exactitud, 'Métricas incorrectas para ' . $clave . '/' . $metodo);
    verificar($fila->traza['caso'] === $casos[$clave] && $fila->generacion_ms !== null, 'No se guardó la referencia o duración.');
    verificar(!str_contains(json_encode($fila->traza), 'clave-exclusiva-de-prueba'), 'La traza contiene una credencial.');
    verificar($service->buscar($otro, $id) === null, 'Una empresa ajena pudo abrir la traza.');
    $ids[] = $id;
}
verificar($indice === count($pruebas), 'No se ejecutaron las pruebas previstas.');
$cantidad = $service->buscar($admin, $ids[0])->traza['referencia']['resultado']['filas'][0][0];
$importe = $service->buscar($admin, $ids[1])->traza['referencia']['resultado']['filas'][0][0];
verificar((int) $cantidad === 12 && (float) $importe === 2405.0, 'Los casos no usaron la referencia real de Tienda Demo.');
$resumen = $service->resumen($admin, 'cantidad_trimestre');
verificar(array_sum(array_column($resumen, 'intentos')) === 5 && array_sum(array_column($resumen, 'evaluables_sql')) === 4
    && array_sum(array_column($resumen, 'validos')) === 2 && array_sum(array_column($resumen, 'aciertos')) === 1, 'Resumen incorrecto de intentos evaluables y aciertos.');
echo json_encode($ids, JSON_THROW_ON_ERROR);
