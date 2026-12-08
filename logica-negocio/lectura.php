<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/consultas.php';
require_once __DIR__ . '/esquema.php';

require_once dirname(__DIR__) . '/acceso-datos/lectura.php';

function qbi_lectura_preguntas_disponibles(): array
{
    return array_intersect_key(qbi_ejemplos_datos(), qbi_lectura_planes());
}

function qbi_lectura_disponible(?array $fuente): bool
{
    return qbi_lectura_configuracion($fuente) !== null;
}

function qbi_lectura_normalizar_pregunta(string $texto): string
{
    $texto = strtr($texto, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'ñ'
    ]);
    $texto = preg_replace('/[\p{Z}\s]+/u', ' ', $texto) ?? $texto;
    $texto = preg_replace('/\A[¿¡?! ]+|[?!\. ]+\z/u', '', $texto) ?? $texto;
    return strtolower($texto);
}

function qbi_lectura_reconocer(string $pregunta, array $ejemplos): ?array
{
    $buscada = qbi_lectura_normalizar_pregunta($pregunta);
    foreach ($ejemplos as $ejemplo) {
        foreach ([$ejemplo['pregunta'], ...($ejemplo['variantes'] ?? [])] as $opcion) {
            if ($buscada === qbi_lectura_normalizar_pregunta($opcion)) {
                return $ejemplo;
            }
        }
    }
    return null;
}

function qbi_lectura_validar(array $plan, int $fuenteId): bool
{
    $esquema = qbi_esquema_leer($fuenteId);
    $permitido = qbi_esquema_autorizado($esquema, true);
    $columnas = [];
    foreach ($esquema['tablas'] as $tabla) {
        foreach ($tabla['columnas'] as $id => $columna) {
            if (isset($permitido['columnas'][$id])) {
                $columnas[$tabla['nombre']][$columna['nombre']] = true;
            }
        }
    }
    foreach ($plan['columnas'] as $tabla => $requeridas) {
        foreach ($requeridas as $columna) {
            if (!isset($columnas[$tabla][$columna])) {
                return false;
            }
        }
    }
    $relaciones = [];
    foreach ($esquema['relaciones'] as $id => $relacion) {
        if (isset($permitido['relaciones'][$id]) && count($relacion['partes']) === 1) {
            $parte = reset($relacion['partes']);
            $relaciones[$parte['referencia'] . '>' . $parte['foranea']] = true;
        }
    }
    foreach ($plan['relaciones'] as $relacion) {
        if (!isset($relaciones[$relacion])) {
            return false;
        }
    }
    return true;
}

function qbi_lectura_ejecutar(array $ejemplo, ?string $pregunta = null): ?int
{
    $plan = qbi_lectura_planes()[$ejemplo['id']] ?? null;
    if (!$plan) {
        throw new DomainException('Selecciona una consulta de lectura disponible.');
    }
    return qbi_datos_transaccion(static function () use ($plan, $ejemplo, $pregunta): ?int {
        $fuente = qbi_fuentes_buscar(QBI_FUENTE_EJEMPLOS, true);
        $config = qbi_lectura_configuracion($fuente);
        $preguntaPropia = $pregunta !== null;
        if ($config === null && !$preguntaPropia) {
            throw new DomainException('La conexión de lectura de Tienda Demo no está habilitada.');
        }
        $inicio = hrtime(true);
        $filas = null;
        $sql = $plan['sql'];
        if ($config === null) {
            $ejecucion = ['mensaje' => 'Habilita la conexión de lectura de Tienda Demo antes de volver a enviar esta pregunta.'];
        } elseif (!qbi_lectura_validar($plan, QBI_FUENTE_EJEMPLOS)) {
            $ejecucion = [
                'estado' => 'Rechazada', 'validacion' => 'Rechazada',
                'mensaje' => 'El esquema no autoriza todos los campos o relaciones requeridos por esta consulta.'
            ];
        } else {
            $ejecucion = ['sql' => $sql, 'validacion' => 'Valida'];
            try {
                $filas = qbi_lectura_filas($config, $sql);
                $ejecucion['estado'] = $filas ? 'Completada' : 'Sin resultados';
            } catch (PDOException $error) {
                qbi_registrar_error_bd($error);
                $ejecucion['estado'] = 'Error';
                $ejecucion['mensaje'] = 'No se pudo completar la lectura de Tienda Demo.';
            }
        }
        if ($config !== null) {
            $ejecucion['duracion'] = (int) round((hrtime(true) - $inicio) / 1000000);
        }
        $id = qbi_consultas_guardar(QBI_FUENTE_EJEMPLOS, $pregunta ?? $ejemplo['pregunta'], $ejemplo, $ejecucion, $preguntaPropia);
        if ($id === null) {
            if ($preguntaPropia) {
                return null;
            }
            throw new DomainException('La consulta ya no está disponible para tu cuenta.');
        }
        if ($filas !== null) {
            $truncado = count($filas) > QBI_MAX_FILAS_LECTURA;
            qbi_datos_resultados_guardar(
                $id, $ejemplo['columnas'], array_slice($filas, 0, QBI_MAX_FILAS_LECTURA), $truncado
            );
        }
        return $id;
    });
}

function qbi_lectura_resultado(array $registro, array $ejemplo): ?array
{
    if (!in_array($registro['estado'], ['Completada', 'Sin resultados'], true)) {
        return null;
    }
    $resultado = qbi_resultados_buscar((int) $registro['id']);
    if (!$resultado) {
        return null;
    }
    return array_replace($ejemplo, [
        'columnas' => $resultado['columnas'],
        'filas' => $resultado['filas'],
        'sql' => $registro['sql_generado'], 'ejecutado' => true,
        'truncado' => (bool) $resultado['truncado']
    ]);
}
