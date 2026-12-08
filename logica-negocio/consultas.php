<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/acceso-datos/consultas.php';

const QBI_FUENTE_EJEMPLOS = 1;

function qbi_consultas_id($valor): ?int
{
    $id = is_string($valor) ? filter_var($valor, FILTER_VALIDATE_INT, ['options' => [
        'min_range' => 1, 'max_range' => 4294967295
    ]]) : false;
    return $id === false ? null : $id;
}

function qbi_consultas_guardar(
    int $fuente,
    string $pregunta,
    ?array $ejemplo = null,
    ?array $ejecucion = null,
    bool $preguntaPropia = false
): ?int
{
    $usuario = qbi_usuario();
    $esEjemplo = $ejemplo !== null && !$preguntaPropia;
    $estado = $ejecucion['estado'] ?? ($esEjemplo ? ($ejemplo['filas'] ? 'Completada' : 'Sin resultados') : 'Pendiente');
    return qbi_datos_consultas_guardar([
        'pregunta' => $pregunta, 'tipo' => $esEjemplo ? 'ejemplo' : 'pregunta',
        'ejemplo' => $ejemplo['id'] ?? null,
        'estado' => $estado,
        'validacion' => $ejecucion['validacion'] ?? ($esEjemplo ? 'No aplica' : 'Pendiente'),
        'sql' => $ejecucion['sql'] ?? null, 'mensaje' => $ejecucion['mensaje'] ?? null,
        'duracion' => $ejecucion['duracion'] ?? null,
        'usuario' => $usuario['id'], 'fuente' => $ejemplo !== null ? QBI_FUENTE_EJEMPLOS : $fuente,
        'empresa' => $usuario['empresa_id']
    ]);
}

function qbi_consultas_propietario(): array
{
    $usuario = qbi_usuario();
    return ['empresa' => $usuario['empresa_id'], 'usuario' => $usuario['id']];
}

function qbi_consultas_buscar(int $id): ?array
{
    return qbi_datos_consultas_buscar($id, qbi_consultas_propietario());
}

function qbi_consultas_historial(string $buscar, string $estado, int $pagina): array
{
    $propietario = qbi_consultas_propietario();
    $total = qbi_datos_consultas_total($propietario, $buscar, $estado);
    $limite = 25;
    $paginas = max(1, (int) ceil($total / $limite));
    $pagina = min($pagina, $paginas);
    $registros = qbi_datos_consultas_listar($propietario, $limite, ($pagina - 1) * $limite, $buscar, $estado);
    return [$registros, $total, $pagina, $paginas];
}

function qbi_consultas_panel(): array
{
    $propietario = qbi_consultas_propietario();
    return [qbi_datos_consultas_indicadores($propietario), qbi_datos_consultas_listar($propietario, 5)];
}

function qbi_ejemplos_datos(): array
{
    return qbi_datos_ejemplos();
}

function qbi_resultados_buscar(int $id): ?array
{
    return qbi_datos_resultados_buscar($id, qbi_consultas_propietario());
}

function qbi_consultas_etiqueta_estado(array $fila): string
{
    if ($fila['tipo'] === 'ejemplo' && $fila['estado_validacion'] === 'No aplica') {
        return match ($fila['estado']) {
            'Completada' => 'Ejemplo listo',
            'Sin resultados' => 'Ejemplo sin resultados',
            default => $fila['estado']
        };
    }
    return $fila['estado'];
}

function qbi_consultas_fecha(string $fecha): string
{
    return (new DateTimeImmutable($fecha))->format('d/m/Y H:i');
}
