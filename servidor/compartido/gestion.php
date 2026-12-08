<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

function qbi_gestion_registros(string $tipo, ?int $id, string $buscar, string $estado): array
{
    $parametros = [];
    $condiciones = [];
    if ($tipo === 'empresas') {
        $sql = 'SELECT id, nombre_empresa AS nombre, correo_contacto AS correo, ruc,
                       estado = \'Activo\' AS activo FROM empresas';
        $nombre = 'nombre_empresa';
        $correo = 'correo_contacto';
        $activo = "(estado = 'Activo')";
        $columnaId = 'id';
    } else {
        $sql = 'SELECT u.id, u.nombre, u.email AS correo, u.activo, u.empresa_id,
                       e.nombre_empresa AS empresa, e.estado AS estado_empresa
                FROM usuarios u JOIN empresas e ON e.id = u.empresa_id';
        $nombre = 'u.nombre';
        $correo = 'u.email';
        $activo = 'u.activo';
        $columnaId = 'u.id';
        $condiciones[] = 'u.rol = :rol';
        $parametros['rol'] = $tipo === 'usuarios' ? 'usuario' : 'administrador';
        if ($tipo === 'usuarios') {
            $condiciones[] = 'u.empresa_id = :empresa';
            $parametros['empresa'] = qbi_usuario()['empresa_id'];
        }
    }

    if ($id !== null) {
        $condiciones[] = "$columnaId = :id";
        $parametros['id'] = $id;
    }
    if ($buscar !== '') {
        $texto = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
        $filtro = "$nombre LIKE :b1 ESCAPE '!' OR $correo LIKE :b2 ESCAPE '!'";
        $parametros += ['b1' => $texto, 'b2' => $texto];
        if ($tipo === 'empresas') {
            $filtro .= " OR ruc LIKE :b3 ESCAPE '!'";
            $parametros['b3'] = $texto;
        }
        $condiciones[] = '(' . $filtro . ')';
    }
    if ($estado !== 'todos') {
        $condiciones[] = "$activo = :activo";
        $parametros['activo'] = $estado === 'activos' ? 1 : 0;
    }
    if ($condiciones) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }

    $consulta = qbi_bd()->prepare($sql . " ORDER BY $nombre, $columnaId");
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function qbi_gestion_texto(array $origen, string $campo): string
{
    return is_string($origen[$campo] ?? null) ? trim($origen[$campo]) : '';
}

function qbi_gestion_id(string $valor): ?int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => [
        'min_range' => 1,
        'max_range' => 4294967295
    ]]);
    return $id === false ? null : $id;
}

function qbi_gestion_datos(string $tipo, ?array $actual): array
{
    return [
        'nombre' => qbi_gestion_texto($_POST, 'nombre'),
        'correo' => strtolower(qbi_gestion_texto($_POST, 'correo')),
        'ruc' => qbi_gestion_texto($_POST, 'ruc'),
        'activo' => ($_POST['activo'] ?? null) === '1',
        'empresa_id' => match ($tipo) {
            'usuarios' => qbi_usuario()['empresa_id'],
            'administradores' => (string) ($actual['empresa_id'] ?? qbi_gestion_texto($_POST, 'empresa_id')),
            default => ''
        }
    ];
}

function qbi_gestion_validar(string $tipo, array $datos, ?array $actual, string $clave): string
{
    $largo = preg_match_all('/./us', $datos['nombre']);
    if ($largo < 2 || $largo > 80) {
        return 'El nombre debe tener entre 2 y 80 caracteres.';
    }
    if (strlen($datos['correo']) > 120 || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        return 'Escribe un correo válido de hasta 120 caracteres.';
    }
    if (isset($_POST['activo']) && $_POST['activo'] !== '1') {
        return 'Selecciona un estado válido.';
    }
    if ($tipo === 'empresas') {
        return preg_match('/\A[0-9]{11}\z/', $datos['ruc'])
            ? '' : 'El RUC debe contener exactamente 11 dígitos.';
    }
    if (qbi_gestion_id((string) $datos['empresa_id']) === null) {
        return 'Selecciona una empresa válida.';
    }
    if ($actual === null
        && (preg_match_all('/./us', $clave) < 8 || strlen($clave) > 72
            || trim($clave) === '' || str_contains($clave, "\0"))) {
        return 'La contraseña debe tener al menos 8 caracteres y un máximo de 72 bytes.';
    }
    return '';
}

function qbi_gestion_estado_empresa(PDO $bd, int $id): string|false
{
    $consulta = $bd->prepare('SELECT estado FROM empresas WHERE id = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    return $consulta->fetchColumn();
}

function qbi_gestion_guardar_empresa(PDO $bd, array $datos, ?array $actual): int
{
    $parametros = [
        'nombre' => $datos['nombre'], 'correo' => $datos['correo'], 'ruc' => $datos['ruc'],
        'estado' => $datos['activo'] ? 'Activo' : 'Inactivo'
    ];
    if ($actual === null) {
        $consulta = $bd->prepare('INSERT INTO empresas (nombre_empresa, correo_contacto, ruc, estado)
                                  VALUES (:nombre, :correo, :ruc, :estado)');
        $consulta->execute($parametros);
        return (int) $bd->lastInsertId();
    }

    $id = (int) $actual['id'];
    $estado = qbi_gestion_estado_empresa($bd, $id);
    if ($estado === false) {
        throw new DomainException('La empresa ya no está disponible.');
    }
    if ($estado === 'Activo' && !$datos['activo']) {
        $consulta = $bd->prepare("SELECT id FROM usuarios
            WHERE empresa_id = :empresa AND rol = 'administrador' AND activo = 1 LIMIT 1 FOR UPDATE");
        $consulta->execute(['empresa' => $id]);
        if ($consulta->fetchColumn() !== false) {
            throw new DomainException('Desactiva primero las cuentas de administrador de esta empresa.');
        }
    }

    $consulta = $bd->prepare('UPDATE empresas SET nombre_empresa = :nombre, correo_contacto = :correo,
                             ruc = :ruc, estado = :estado WHERE id = :id');
    $consulta->execute($parametros + ['id' => $id]);
    return $id;
}

function qbi_gestion_guardar_cuenta(
    PDO $bd, string $tipo, array $datos, ?array $actual, ?string $hash
): int {
    $empresa = (int) $datos['empresa_id'];
    // Serializa los cambios de cuentas con la desactivación de la empresa.
    $estado = qbi_gestion_estado_empresa($bd, $empresa);
    if ($estado === false) {
        throw new DomainException('La empresa seleccionada no está disponible.');
    }
    if ($tipo === 'usuarios') {
        $consulta = $bd->prepare("SELECT id FROM usuarios WHERE id = :actor AND empresa_id = :empresa
                                  AND rol = 'administrador' AND activo = 1 FOR UPDATE");
        $consulta->execute(['actor' => qbi_usuario()['id'], 'empresa' => $empresa]);
        if ($estado !== 'Activo' || $consulta->fetchColumn() === false) {
            throw new DomainException('Tu cuenta ya no está habilitada para gestionar usuarios.');
        }
    }
    if ($datos['activo'] && $estado !== 'Activo') {
        throw new DomainException('Activa la empresa antes de habilitar esta cuenta.');
    }

    $parametros = [
        'nombre' => $datos['nombre'], 'correo' => $datos['correo'],
        'activo' => $datos['activo'] ? 1 : 0, 'empresa' => $empresa,
        'rol' => $tipo === 'usuarios' ? 'usuario' : 'administrador'
    ];
    if ($actual === null) {
        $consulta = $bd->prepare('INSERT INTO usuarios (nombre, email, activo, empresa_id, rol, password)
                                  VALUES (:nombre, :correo, :activo, :empresa, :rol, :hash)');
        $consulta->execute($parametros + ['hash' => $hash]);
        return (int) $bd->lastInsertId();
    }

    $id = (int) $actual['id'];
    $consulta = $bd->prepare('SELECT id FROM usuarios
        WHERE id = :id AND empresa_id = :empresa AND rol = :rol FOR UPDATE');
    $consulta->execute(['id' => $id, 'empresa' => $empresa, 'rol' => $parametros['rol']]);
    if ($consulta->fetchColumn() === false) {
        throw new DomainException('La cuenta ya no está disponible.');
    }
    $consulta = $bd->prepare('UPDATE usuarios SET nombre = :nombre, email = :correo, activo = :activo
                              WHERE id = :id AND empresa_id = :empresa AND rol = :rol');
    $consulta->execute($parametros + ['id' => $id]);
    return $id;
}

function qbi_gestion_guardar(string $tipo, array $datos, ?array $actual, string $clave): int
{
    $hash = $tipo !== 'empresas' && $actual === null ? password_hash($clave, PASSWORD_BCRYPT) : null;
    $bd = qbi_bd();
    $bd->beginTransaction();
    try {
        $id = $tipo === 'empresas'
            ? qbi_gestion_guardar_empresa($bd, $datos, $actual)
            : qbi_gestion_guardar_cuenta($bd, $tipo, $datos, $actual, $hash);
        $bd->commit();
        return $id;
    } catch (Throwable $error) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        throw $error;
    }
}

function qbi_gestion_preparar(string $tipo, string $ruta): array
{
    qbi_requerir([$tipo === 'usuarios' ? 'administrador' : 'superadministrador']);
    $metodo = $_SERVER['REQUEST_METHOD'];
    $accion = array_key_exists('accion', $_GET) ? qbi_gestion_texto($_GET, 'accion') : 'lista';
    if (!in_array($accion, ['lista', 'nuevo', 'editar', 'detalle'], true)) {
        qbi_pagina_error(400, 'Acción no válida', 'Abre el registro desde el listado.', $ruta);
    }

    $formulario = in_array($accion, ['nuevo', 'editar'], true);
    $metodos = $formulario ? ['GET', 'POST'] : ['GET'];
    if (!in_array($metodo, $metodos, true)) {
        header('Allow: ' . implode(', ', $metodos));
        qbi_pagina_error(405, 'Método no permitido', 'Usa las opciones del listado.', $ruta);
    }
    if ($metodo === 'POST' && !qbi_token_valido($_POST['token'] ?? null)) {
        qbi_pagina_error(403, 'Solicitud no válida', 'Abre el formulario e inténtalo de nuevo.', $ruta);
    }

    $idNecesario = in_array($accion, ['editar', 'detalle'], true);
    $id = $idNecesario ? qbi_gestion_id(qbi_gestion_texto($_GET, 'id')) : null;
    if ($idNecesario && $id === null) {
        qbi_pagina_error(400, 'Identificador no válido', 'Abre el registro desde el listado.', $ruta);
    }

    try {
        if ($accion === 'lista') {
            $buscar = qbi_gestion_texto($_GET, 'buscar');
            $estado = array_key_exists('estado', $_GET) ? qbi_gestion_texto($_GET, 'estado') : 'todos';
            $largo = preg_match_all('/./us', $buscar);
            if ($largo === false || $largo > 100 || !in_array($estado, ['todos', 'activos', 'inactivos'], true)) {
                qbi_pagina_error(400, 'Filtros no válidos', 'Revisa los filtros del listado.', $ruta);
            }
            return ['accion' => $accion, 'buscar' => $buscar, 'estado' => $estado,
                'registros' => qbi_gestion_registros($tipo, null, $buscar, $estado)];
        }

        $actual = $id === null ? null : (qbi_gestion_registros($tipo, $id, '', 'todos')[0] ?? null);
        if ($id !== null && $actual === null) {
            qbi_pagina_error(404, 'Registro no disponible', 'El registro solicitado no está disponible.', $ruta);
        }
        if ($accion === 'detalle') {
            $guardado = ($_SESSION['gestion_guardada'] ?? null) === [$tipo, $id];
            if ($guardado) {
                unset($_SESSION['gestion_guardada']);
            }
            return ['accion' => $accion, 'datos' => $actual, 'guardado' => $guardado];
        }

        $datos = $actual ?? ['nombre' => '', 'correo' => '', 'ruc' => '', 'activo' => true, 'empresa_id' => ''];
        $mensaje = '';
        if ($metodo === 'POST') {
            $datos = qbi_gestion_datos($tipo, $actual);
            $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
            $mensaje = qbi_gestion_validar($tipo, $datos, $actual, $clave);
            if ($mensaje === '') {
                try {
                    $guardado = qbi_gestion_guardar($tipo, $datos, $actual, $clave);
                    $_SESSION['gestion_guardada'] = [$tipo, $guardado];
                    qbi_redirigir($ruta . '?accion=detalle&id=' . $guardado);
                } catch (DomainException $error) {
                    $mensaje = $error->getMessage();
                } catch (PDOException $error) {
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                        throw $error;
                    }
                    $mensaje = $tipo === 'empresas'
                        ? 'Ya existe una empresa con ese nombre o RUC.'
                        : 'Ya existe una cuenta con ese correo.';
                }
            }
            http_response_code(422);
        }
        $empresas = $tipo === 'administradores' && $actual === null
            ? qbi_gestion_registros('empresas', null, '', 'todos') : [];
        return ['accion' => $accion, 'id' => $id, 'datos' => $datos, 'actual' => $actual,
            'error' => $mensaje, 'empresas' => $empresas];
    } catch (Throwable $error) {
        qbi_registrar_error_bd($error);
        qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo consultar o guardar el registro.', $ruta);
    }
}
