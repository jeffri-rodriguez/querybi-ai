<?php

use App\Services\GeminiSqlService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// Ejecutar desde la raíz del proyecto. Las respuestas HTTP se simulan únicamente aquí.
require getcwd() . '/vendor/autoload.php';
$app = require getcwd() . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function verificar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$servicio = $app->make(GeminiSqlService::class);
config(['services.gemini.key' => '']);
verificar(!$servicio->disponible(), 'Una credencial ausente no debe habilitar Gemini.');
config(['services.gemini.key' => 'clave-exclusiva-de-prueba', 'services.gemini.model' => 'gemini-modelo-prueba']);
verificar($servicio->disponible(), 'No se detectó la configuración de prueba.');

$pregunta = '¿Cuántas ventas hubo?';
$contexto = ['motor' => 'MariaDB', 'tablas' => [['nombre' => 'ventas', 'columnas' => [['nombre' => 'id', 'tipo' => 'INT']]]], 'relaciones' => []];
$candidato = fn (string $texto, string $fin = 'STOP') => [
    'modelVersion' => 'gemini-modelo-prueba-123',
    'candidates' => [['finishReason' => $fin, 'content' => ['parts' => [['thought' => true, 'text' => 'interno'], ['text' => $texto]]]]],
];
$respuestas = [
    Http::response($candidato('{"estado":"generada","sql":"SELECT COUNT(*) AS total FROM ventas","motivo":""}')),
    Http::response($candidato('{"estado":"no_disponible","sql":"","motivo":"Faltan campos autorizados."}')),
    Http::response($candidato('no es JSON')),
    Http::response($candidato('{"estado":"generada","sql":"SELECT 1","motivo":""}', 'MAX_TOKENS')),
    Http::response(['error' => ['message' => 'clave-exclusiva-de-prueba']], 429),
    Http::response(['error' => ['message' => 'clave-exclusiva-de-prueba']], 403),
];
Http::preventStrayRequests();
Http::fake(function (Request $solicitud) use (&$respuestas, $pregunta, $contexto) {
    verificar($solicitud->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-modelo-prueba:generateContent', 'Endpoint Gemini incorrecto.');
    verificar($solicitud->hasHeader('x-goog-api-key', 'clave-exclusiva-de-prueba'), 'No se envió la credencial mediante la cabecera.');
    verificar(!str_contains($solicitud->body(), 'clave-exclusiva-de-prueba'), 'La credencial se incluyó en los datos del modelo.');
    $datos = $solicitud->data();
    verificar(json_decode($datos['contents'][0]['parts'][0]['text'], true) === ['pregunta' => $pregunta, 'esquema' => $contexto], 'La pregunta o el contexto no se transmitieron correctamente.');
    verificar($datos['generationConfig']['responseMimeType'] === 'application/json', 'No se solicitó JSON estructurado.');
    return array_shift($respuestas);
});

$generada = $servicio->generar($pregunta, $contexto);
verificar($generada === ['sql' => 'SELECT COUNT(*) AS total FROM ventas', 'motivo' => null, 'modelo' => 'gemini-modelo-prueba-123'], 'No se recuperó el SQL y la versión de la respuesta.');
$rechazada = $servicio->generar($pregunta, $contexto);
verificar($rechazada['sql'] === null && $rechazada['motivo'] === 'Faltan campos autorizados.', 'No se distinguió una pregunta imposible.');

foreach (['formato no válido', 'respuesta completa', 'límite de solicitudes', 'credenciales'] as $mensaje) {
    try {
        $servicio->generar($pregunta, $contexto);
        throw new RuntimeException('Una respuesta errónea se aceptó como SQL.');
    } catch (DomainException $error) {
        verificar(str_contains($error->getMessage(), $mensaje) && !str_contains($error->getMessage(), 'clave-exclusiva-de-prueba'), 'El mensaje de error no es seguro o no corresponde al fallo.');
    }
}
verificar(!$respuestas, 'No se consumieron todos los casos HTTP esperados.');
$zero = $servicio->preparar($pregunta, $contexto, 'zero_shot');
$few = $servicio->preparar($pregunta, $contexto, 'few_shot');
$esquema = $servicio->preparar($pregunta, $contexto);
$entrada = fn (array $solicitud) => json_decode($solicitud['payload']['contents'][0]['parts'][0]['text'], true);
verificar($entrada($zero) === ['pregunta' => $pregunta, 'motor' => 'MariaDB'], 'Zero-shot recibió información del esquema o ejemplos.');
verificar(count($entrada($few)['ejemplos']) === 3 && !isset($entrada($few)['esquema']), 'Few-shot no contiene ejemplos independientes del esquema.');
verificar($entrada($esquema)['esquema'] === $contexto && !isset($entrada($esquema)['ejemplos']), 'El contexto de esquema no es independiente de los ejemplos.');
verificar($zero['payload']['generationConfig'] === $few['payload']['generationConfig'] && $few['payload']['generationConfig'] === $esquema['payload']['generationConfig'], 'Las estrategias no usan la misma configuración.');
echo "IA-01 | Aprobado | Petición Gemini, SQL, versión, respuestas imposibles y errores HTTP comprobados con transporte simulado.\n";
