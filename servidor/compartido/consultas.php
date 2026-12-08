<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

const QBI_FUENTE_EJEMPLOS = 1;

function qbi_consultas_id($valor): ?int
{
    $id = is_string($valor) ? filter_var($valor, FILTER_VALIDATE_INT, ['options' => [
        'min_range' => 1, 'max_range' => 4294967295
    ]]) : false;
    return $id === false ? null : $id;
}

function qbi_consultas_permitir(array $metodos, string $ruta): void
{
    $metodo = $_SERVER['REQUEST_METHOD'];
    if (!in_array($metodo, $metodos, true)) {
        header('Allow: ' . implode(', ', $metodos));
        qbi_pagina_error(405, 'Método no permitido', 'Usa las opciones de consultas.', $ruta);
    }
    if ($metodo === 'POST' && !qbi_token_valido($_POST['token'] ?? null)) {
        qbi_pagina_error(403, 'Solicitud no válida', 'Vuelve a abrir el formulario.', $ruta);
    }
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
    $finalizacion = $estado === 'Pendiente' ? 'NULL' : 'CURRENT_TIMESTAMP';
    $bd = qbi_bd();
    $sql = "INSERT INTO historial_consultas
        (empresa_id, usuario_id, fuente_id, pregunta_usuario, tipo, ejemplo_clave, estado,
         estado_validacion, sql_generado, mensaje_error, duracion_ms, fecha_finalizacion)
        SELECT f.empresa_id, u.id, f.id, :pregunta, :tipo, :ejemplo, :estado,
               :validacion, :sql, :mensaje, :duracion, $finalizacion
        FROM fuentes_datos f
        JOIN empresas e ON e.id = f.empresa_id AND e.estado = 'Activo'
        JOIN usuarios u ON u.empresa_id = f.empresa_id AND u.id = :usuario
                       AND u.activo = 1 AND u.rol IN ('administrador', 'usuario')
        WHERE f.id = :fuente AND f.empresa_id = :empresa AND f.habilitada = 1";
    $consulta = $bd->prepare($sql);
    $consulta->execute([
        'pregunta' => $pregunta, 'tipo' => $esEjemplo ? 'ejemplo' : 'pregunta',
        'ejemplo' => $ejemplo['id'] ?? null,
        'estado' => $estado,
        'validacion' => $ejecucion['validacion'] ?? ($esEjemplo ? 'No aplica' : 'Pendiente'),
        'sql' => $ejecucion['sql'] ?? null, 'mensaje' => $ejecucion['mensaje'] ?? null,
        'duracion' => $ejecucion['duracion'] ?? null,
        'usuario' => $usuario['id'], 'fuente' => $ejemplo !== null ? QBI_FUENTE_EJEMPLOS : $fuente,
        'empresa' => $usuario['empresa_id']
    ]);
    return $consulta->rowCount() === 1 ? (int) $bd->lastInsertId() : null;
}

function qbi_consultas_alcance(): array
{
    $usuario = qbi_usuario();
    return [
        'FROM historial_consultas h
         JOIN fuentes_datos f ON f.id = h.fuente_id AND f.empresa_id = h.empresa_id
         WHERE h.empresa_id = :empresa AND h.usuario_id = :usuario',
        ['empresa' => $usuario['empresa_id'], 'usuario' => $usuario['id']]
    ];
}

function qbi_consultas_listar(string $alcance, array $parametros, int $limite, int $offset = 0): array
{
    $consulta = qbi_bd()->prepare(
        "SELECT h.id, h.pregunta_usuario, h.tipo, h.estado, h.estado_validacion, h.fecha_consulta, f.nombre_conexion AS fuente
         $alcance ORDER BY h.fecha_consulta DESC, h.id DESC LIMIT $limite OFFSET $offset"
    );
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function qbi_consultas_abrir($valor, string $volver = 'servidor/aplicacion/historial.php'): array
{
    $id = qbi_consultas_id($valor);
    if ($id === null) {
        qbi_pagina_error(400, 'Identificador no válido', 'Abre una consulta desde tu historial.', $volver);
    }
    [$alcance, $parametros] = qbi_consultas_alcance();
    $consulta = qbi_bd()->prepare(
        'SELECT h.id, h.pregunta_usuario, h.tipo, h.ejemplo_clave, h.estado, h.estado_validacion,
                h.sql_generado, h.mensaje_error, h.duracion_ms,
                h.fecha_consulta, f.nombre_conexion AS fuente ' . $alcance . ' AND h.id = :id'
    );
    $consulta->execute($parametros + ['id' => $id]);
    $fila = $consulta->fetch();
    if (!$fila) {
        qbi_pagina_error(404, 'Consulta no disponible', 'La consulta solicitada no está disponible en tu historial.', $volver);
    }
    return $fila;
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

function qbi_ejemplos_datos(): array
{
    $ruta = dirname(__DIR__, 2) . '/cliente/assets/datos/ejemplos.json';
    if (!is_file($ruta)) {
        throw new RuntimeException('Faltan los datos de los ejemplos.');
    }
    return json_decode(file_get_contents($ruta), true, 32, JSON_THROW_ON_ERROR);
}

function qbi_resultados_guardar(PDO $bd, int $id, array $columnas, array $filas, bool $truncado = false): void
{
    $consulta = $bd->prepare(
        'INSERT INTO resultados_consulta (consulta_id, columnas, filas, filas_guardadas, truncado)
         VALUES (:id, :columnas, :filas, :total, :truncado)'
    );
    $consulta->execute([
        'id' => $id, 'columnas' => json_encode($columnas, JSON_THROW_ON_ERROR),
        'filas' => json_encode($filas, JSON_THROW_ON_ERROR), 'total' => count($filas),
        'truncado' => (int) $truncado
    ]);
}

function qbi_resultados_buscar(int $id): ?array
{
    $consulta = qbi_bd()->prepare(
        'SELECT r.columnas, r.filas, r.filas_guardadas, r.truncado
         FROM resultados_consulta r JOIN historial_consultas h ON h.id = r.consulta_id
         WHERE r.consulta_id = :id AND h.empresa_id = :empresa AND h.usuario_id = :usuario'
    );
    $cuenta = qbi_usuario();
    $consulta->execute(['id' => $id, 'empresa' => $cuenta['empresa_id'], 'usuario' => $cuenta['id']]);
    $resultado = $consulta->fetch();
    return $resultado ? qbi_resultados_decodificar($resultado) : null;
}

function qbi_resultados_decodificar(array $fila): array
{
    $fila['columnas'] = json_decode($fila['columnas'], true, 32, JSON_THROW_ON_ERROR);
    $fila['filas'] = json_decode($fila['filas'], true, 32, JSON_THROW_ON_ERROR);
    return $fila;
}
