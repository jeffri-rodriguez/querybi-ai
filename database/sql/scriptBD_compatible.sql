-- QUERYBI AI: instalacion mediante phpMyAdmin.
-- Sintaxis compatible con MySQL 5.7/8.x y MariaDB 10.2.1 o posterior.
-- Importar el archivo completo desde Inicio > Importar > formato SQL > UTF-8.
-- La importacion usa una sola sesion; desactivar la opcion de interrupcion parcial.
-- Las sentencias indican la base de cada tabla, sin depender de la seleccion de phpMyAdmin.
-- Crea rkhklybi_QueryBI y rkhklybi_QueryBI_TiendaDemo con permisos de creacion y actualizacion.
-- Version final de QueryBI AI: instala bases nuevas y actualiza las del avance anterior.
-- Conserva los registros existentes y carga ejemplos solo en los esquemas vacios.
-- Detener la importacion ante cualquier error. Para actualizar, ver README.
-- CHECK sin nombre admite MySQL 5.7, que analiza estas reglas pero las ignora.
-- MySQL aplica CHECK desde 8.0.16; MariaDB los aplica desde 10.2.1.
-- Las validaciones del servidor PHP siguen siendo necesarias.

SET @QUERYBI_SQL_MODE_ANTERIOR = @@SESSION.sql_mode;
SET @QUERYBI_FK_ANTERIOR = @@SESSION.foreign_key_checks;

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET SESSION foreign_key_checks = 1;
-- Estas sentencias para MariaDB se ignoran en MySQL.
/*M!100201 SET @QUERYBI_CHECK_ANTERIOR = @@SESSION.check_constraint_checks */;
/*M!100201 SET SESSION check_constraint_checks = 1 */;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,ONLY_FULL_GROUP_BY,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE DATABASE IF NOT EXISTS rkhklybi_QueryBI CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. PLATAFORMA

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.empresas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_empresa VARCHAR(80) NOT NULL,
    correo_contacto VARCHAR(120) NOT NULL,
    ruc CHAR(11) NOT NULL,
    estado ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
    creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_empresas_nombre (nombre_empresa),
    UNIQUE KEY uq_empresas_ruc (ruc),
    CHECK (CHAR_LENGTH(TRIM(nombre_empresa)) BETWEEN 2 AND 80),
    -- Solo valida formato, no existencia ni validez fiscal del RUC.
    CHECK (ruc REGEXP '^[0-9]{11}$')
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NULL,
    nombre VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password VARCHAR(255) NOT NULL COMMENT 'Hash producido por password_hash; nunca password legible',
    rol ENUM('superadministrador','administrador','usuario') NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email),
    UNIQUE KEY uq_usuarios_empresa_id (empresa_id,id),
    KEY ix_usuarios_empresa_rol (empresa_id,rol,activo),
    CONSTRAINT fk_usuarios_empresa FOREIGN KEY (empresa_id) REFERENCES rkhklybi_QueryBI.empresas(id),
    CHECK (
        (rol = 'superadministrador' AND empresa_id IS NULL) OR
        (rol IN ('administrador','usuario') AND empresa_id IS NOT NULL)
    ),
    CHECK (activo IN (0,1)),
    CHECK (CHAR_LENGTH(TRIM(nombre)) BETWEEN 2 AND 80)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.tokens_api (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    huella CHAR(64) NOT NULL COMMENT 'SHA-256 del token de acceso; el token nunca se almacena en texto plano',
    creado_en DATETIME NOT NULL,
    expira_en DATETIME NOT NULL,
    UNIQUE KEY uq_tokens_api_huella (huella),
    KEY ix_tokens_api_usuario_expira (usuario_id,expira_en),
    CONSTRAINT fk_tokens_api_usuario FOREIGN KEY (usuario_id) REFERENCES rkhklybi_QueryBI.usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.tokens_recuperacion (
    usuario_id INT UNSIGNED PRIMARY KEY,
    huella CHAR(64) NOT NULL COMMENT 'SHA-256 del enlace de recuperacion',
    correo VARCHAR(120) NOT NULL,
    creado_en DATETIME NOT NULL,
    expira_en DATETIME NOT NULL,
    UNIQUE KEY uq_tokens_recuperacion_huella (huella),
    CONSTRAINT fk_tokens_recuperacion_usuario FOREIGN KEY (usuario_id) REFERENCES rkhklybi_QueryBI.usuarios(id) ON DELETE CASCADE,
    CHECK (expira_en > creado_en)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.fuentes_datos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    nombre_conexion VARCHAR(80) NOT NULL,
    motor ENUM('MySQL','MariaDB') NOT NULL DEFAULT 'MariaDB',
    host VARCHAR(255) NOT NULL DEFAULT 'localhost',
    puerto SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
    nombre_bd VARCHAR(64) NOT NULL,
    usuario_db VARCHAR(128) NOT NULL,
    referencia_credencial VARCHAR(100) NULL COMMENT 'Referencia a configuracion protegida del servidor; no es el password',
    credencial_cifrada TEXT NULL COMMENT 'Contrasena cifrada por Laravel',
    descripcion TEXT NULL,
    habilitada BOOLEAN NOT NULL DEFAULT TRUE,
    creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fuentes_empresa_nombre (empresa_id,nombre_conexion),
    UNIQUE KEY uq_fuentes_empresa_id (empresa_id,id),
    CONSTRAINT fk_fuentes_empresa FOREIGN KEY (empresa_id) REFERENCES rkhklybi_QueryBI.empresas(id),
    CHECK (puerto BETWEEN 1 AND 65535),
    CHECK (CHAR_LENGTH(TRIM(nombre_conexion)) BETWEEN 2 AND 80),
    CHECK (habilitada IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.esquema_tablas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fuente_id INT UNSIGNED NOT NULL,
    nombre_tabla VARCHAR(64) NOT NULL,
    descripcion_tabla TEXT NULL,
    habilitada BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE KEY uq_tablas_fuente_nombre (fuente_id,nombre_tabla),
    UNIQUE KEY uq_tablas_fuente_id (fuente_id,id),
    CONSTRAINT fk_esquema_tablas_fuente FOREIGN KEY (fuente_id) REFERENCES rkhklybi_QueryBI.fuentes_datos(id),
    CHECK (habilitada IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.esquema_columnas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fuente_id INT UNSIGNED NOT NULL,
    tabla_id INT UNSIGNED NOT NULL,
    nombre_columna VARCHAR(64) NOT NULL,
    tipo_dato VARCHAR(100) NOT NULL,
    permite_nulos BOOLEAN NOT NULL DEFAULT FALSE,
    es_clave_primaria BOOLEAN NOT NULL DEFAULT FALSE,
    es_clave_foranea BOOLEAN NOT NULL DEFAULT FALSE,
    descripcion TEXT NULL,
    habilitada BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE KEY uq_columnas_tabla_nombre (tabla_id,nombre_columna),
    UNIQUE KEY uq_columnas_fuente_id (fuente_id,id),
    CONSTRAINT fk_columnas_fuente_tabla FOREIGN KEY (fuente_id,tabla_id)
        REFERENCES rkhklybi_QueryBI.esquema_tablas(fuente_id,id),
    CHECK (
        permite_nulos IN (0,1) AND es_clave_primaria IN (0,1)
        AND es_clave_foranea IN (0,1) AND habilitada IN (0,1)
    )
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Referenciado -> foraneo: clientes.id -> ventas.cliente_id.
-- Agrupar por nombre_restriccion y ordenar por posicion para una FK compuesta.
CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.esquema_relaciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fuente_id INT UNSIGNED NOT NULL,
    nombre_restriccion VARCHAR(64) NOT NULL,
    posicion SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    columna_referenciada_id INT UNSIGNED NOT NULL,
    columna_foranea_id INT UNSIGNED NOT NULL,
    cardinalidad ENUM('1:1','1:N') NOT NULL DEFAULT '1:N',
    habilitada BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE KEY uq_relaciones_fuente_nombre_posicion (fuente_id,nombre_restriccion,posicion),
    CONSTRAINT fk_relaciones_referenciada FOREIGN KEY (fuente_id,columna_referenciada_id)
        REFERENCES rkhklybi_QueryBI.esquema_columnas(fuente_id,id),
    CONSTRAINT fk_relaciones_foranea FOREIGN KEY (fuente_id,columna_foranea_id)
        REFERENCES rkhklybi_QueryBI.esquema_columnas(fuente_id,id),
    CHECK (posicion >= 1),
    CHECK (habilitada IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.historial_consultas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    fuente_id INT UNSIGNED NOT NULL,
    pregunta_usuario VARCHAR(1000) NOT NULL,
    tipo ENUM('pregunta','ejemplo') NOT NULL DEFAULT 'pregunta',
    ejemplo_clave VARCHAR(32) NULL,
    sql_generado TEXT NULL,
    sql_ejecutado TEXT NULL,
    modelo_ia VARCHAR(128) NULL,
    metodo_ia VARCHAR(32) NULL,
    duracion_generacion_ms INT UNSIGNED NULL,
    estado ENUM('Pendiente','Completada','Sin resultados','Rechazada','Error') NOT NULL DEFAULT 'Pendiente',
    estado_validacion ENUM('Pendiente','Valida','Rechazada','No aplica') NOT NULL DEFAULT 'Pendiente',
    mensaje_error TEXT NULL,
    duracion_ms INT UNSIGNED NULL COMMENT 'Medir al procesar; NULL si no se midio',
    fecha_consulta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_finalizacion DATETIME NULL,
    KEY ix_historial_usuario_fecha (empresa_id,usuario_id,fecha_consulta,id),
    KEY ix_historial_fuente_estado (fuente_id,estado),
    CONSTRAINT fk_historial_empresa_usuario FOREIGN KEY (empresa_id,usuario_id)
        REFERENCES rkhklybi_QueryBI.usuarios(empresa_id,id),
    CONSTRAINT fk_historial_empresa_fuente FOREIGN KEY (empresa_id,fuente_id)
        REFERENCES rkhklybi_QueryBI.fuentes_datos(empresa_id,id),
    CHECK (CHAR_LENGTH(TRIM(pregunta_usuario)) BETWEEN 5 AND 1000),
    CHECK (
        estado_validacion <> 'Valida' OR
        (sql_generado IS NOT NULL AND CHAR_LENGTH(TRIM(sql_generado)) > 0)
    ),
    CHECK (fecha_finalizacion IS NULL OR fecha_finalizacion >= fecha_consulta)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.resultados_consulta (
    consulta_id INT UNSIGNED PRIMARY KEY,
    columnas LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    filas LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    filas_guardadas INT UNSIGNED NOT NULL,
    truncado BOOLEAN NOT NULL DEFAULT FALSE,
    creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_resultados_consulta FOREIGN KEY (consulta_id) REFERENCES rkhklybi_QueryBI.historial_consultas(id),
    CHECK (JSON_VALID(columnas)),
    CHECK (JSON_VALID(filas)),
    CHECK (JSON_TYPE(columnas) = 'ARRAY' AND JSON_TYPE(filas) = 'ARRAY'),
    CHECK (filas_guardadas = JSON_LENGTH(filas)),
    CHECK (truncado IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.evaluaciones_ia (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consulta_id INT UNSIGNED NOT NULL UNIQUE,
    caso_clave VARCHAR(40) NOT NULL,
    version_casos VARCHAR(64) NOT NULL,
    metodo VARCHAR(32) NOT NULL,
    modelo VARCHAR(128) NOT NULL,
    version_prompt VARCHAR(16) NOT NULL,
    sql_valido BOOLEAN NULL,
    exactitud BOOLEAN NULL,
    generacion_ms INT UNSIGNED NULL,
    ejecucion_ms INT UNSIGNED NULL,
    traza LONGTEXT NOT NULL,
    creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_evaluaciones_caso_metodo (caso_clave, metodo),
    CONSTRAINT fk_evaluaciones_consulta FOREIGN KEY (consulta_id) REFERENCES rkhklybi_QueryBI.historial_consultas(id),
    CHECK (sql_valido IN (0,1)),
    CHECK (exactitud IN (0,1)),
    CHECK (JSON_VALID(traza))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- La empresa y el propietario se obtienen mediante la consulta.
-- La FK hacia resultados impide guardar reportes sin resultado disponible.
CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI.reportes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consulta_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reportes_consulta (consulta_id),
    CONSTRAINT fk_reportes_resultado FOREIGN KEY (consulta_id) REFERENCES rkhklybi_QueryBI.resultados_consulta(consulta_id),
    CHECK (CHAR_LENGTH(TRIM(titulo)) BETWEEN 2 AND 150)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Todas las FK de plataforma omiten acciones: InnoDB restringe los borrados
-- y cambios de identificadores referenciados. Usar activacion/desactivacion.
-- PHP debe validar roles, pertenencia, estados activos y campos habilitados.
-- Desactivar una empresa con administradores activos requiere una transaccion
-- en el servidor; no es una regla que estas FK comprueben automaticamente.
-- La tabla de metadatos no restringe por si sola la ejecucion de SQL.

-- 2. ACTUALIZACION DEL ESQUEMA DE PLATAFORMA
-- Solo la empresa ficticia precargada recibe un RUC sintetico.
SET @qbi_demo_sin_ruc = (
    SELECT id FROM rkhklybi_QueryBI.empresas
    WHERE id = 1 AND BINARY nombre_empresa = 'Tienda Demo'
      AND BINARY correo_contacto = 'contacto@tienda.test' AND ruc IS NULL
);

-- El modo estricto rechaza el NULL si hay un RUC pendiente en otro registro.
-- Esta comprobacion tambien se aplica cuando el motor ignora las reglas CHECK.
DROP TEMPORARY TABLE IF EXISTS rkhklybi_QueryBI.qbi_validacion_ruc;
CREATE TEMPORARY TABLE rkhklybi_QueryBI.qbi_validacion_ruc (ruc_debe_tener_11_digitos TINYINT NOT NULL) ENGINE=InnoDB;
INSERT INTO rkhklybi_QueryBI.qbi_validacion_ruc (ruc_debe_tener_11_digitos)
SELECT IF(COUNT(*) = 0, 1, NULL) FROM rkhklybi_QueryBI.empresas
WHERE (ruc IS NULL OR ruc NOT REGEXP '^[0-9]{11}$')
  AND (COALESCE(@qbi_demo_sin_ruc, 0) <> id);
DROP TEMPORARY TABLE rkhklybi_QueryBI.qbi_validacion_ruc;

UPDATE rkhklybi_QueryBI.empresas SET ruc = '00000000001'
WHERE id = @qbi_demo_sin_ruc AND ruc IS NULL;

-- MySQL con CHECK activo exige quitar las restricciones que usan las columnas
-- afectadas en la misma sentencia ALTER que las restablece. Los dos nombres
-- posibles corresponden a las versiones del instalador del primer avance.
SET @qbi_checks_ruc = CONCAT(''
    /*!80016 , COALESCE((
        SELECT GROUP_CONCAT(CONCAT('DROP CHECK `', CONSTRAINT_NAME, '`, ') SEPARATOR '')
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'empresas' AND CONSTRAINT_TYPE = 'CHECK'
          AND CONSTRAINT_NAME IN ('empresas_chk_2', 'ck_empresas_ruc')
    ), '') */
);

SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'empresas' AND COLUMN_NAME = 'ruc' AND IS_NULLABLE = 'YES'
), CONCAT('ALTER TABLE rkhklybi_QueryBI.empresas ', @qbi_checks_ruc, 'MODIFY COLUMN ruc CHAR(11) NOT NULL'
    /*!80016 , ', ADD CONSTRAINT ck_empresas_ruc_hito2 CHECK (ruc REGEXP ''^[0-9]{11}$'')' */
), 'DO 0');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'esquema_columnas' AND COLUMN_NAME = 'tipoDato'
), 'ALTER TABLE rkhklybi_QueryBI.esquema_columnas CHANGE COLUMN tipoDato tipo_dato VARCHAR(100) NOT NULL', 'DO 0');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

SET @qbi_checks_historial = CONCAT(''
    /*!80016 , COALESCE((
        SELECT GROUP_CONCAT(CONCAT('DROP CHECK `', CONSTRAINT_NAME, '`, ') SEPARATOR '')
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND CONSTRAINT_TYPE = 'CHECK'
          AND CONSTRAINT_NAME IN ('historial_consultas_chk_1', 'historial_consultas_chk_2', 'historial_consultas_chk_3',
              'ck_historial_pregunta', 'ck_historial_validacion_sql', 'ck_historial_fechas')
    ), '') */
);

SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND COLUMN_NAME = 'preguntaUsuario'
), CONCAT('ALTER TABLE rkhklybi_QueryBI.historial_consultas ', @qbi_checks_historial,
    'CHANGE COLUMN preguntaUsuario pregunta_usuario VARCHAR(1000) NOT NULL, ',
    'CHANGE COLUMN sqlGenerado sql_generado TEXT NULL, ',
    'CHANGE COLUMN fechaConsulta fecha_consulta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP'
    /*!80016 , ', ADD CONSTRAINT ck_historial_pregunta_hito2 CHECK (CHAR_LENGTH(TRIM(pregunta_usuario)) BETWEEN 5 AND 1000)',
    ', ADD CONSTRAINT ck_historial_validacion_hito2 CHECK (estado_validacion <> ''Valida'' OR ',
    '(sql_generado IS NOT NULL AND CHAR_LENGTH(TRIM(sql_generado)) > 0))',
    ', ADD CONSTRAINT ck_historial_fechas_hito2 CHECK (fecha_finalizacion IS NULL OR fecha_finalizacion >= fecha_consulta)' */
), 'DO 0');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

-- Identifica el ejemplo preparado que se puede reabrir desde el historial.
SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND COLUMN_NAME = 'ejemplo_clave'
), 'DO 0', 'ALTER TABLE rkhklybi_QueryBI.historial_consultas ADD COLUMN ejemplo_clave VARCHAR(32) NULL AFTER tipo');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

-- Agregar la credencial cifrada cuando se actualiza una instalacion anterior.
SET @qbi_migrar_credencial = NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'fuentes_datos' AND COLUMN_NAME = 'credencial_cifrada'
);
SET @qbi_ddl = IF(@qbi_migrar_credencial,
    'ALTER TABLE rkhklybi_QueryBI.fuentes_datos ADD COLUMN credencial_cifrada TEXT NULL AFTER referencia_credencial', 'DO 0');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

-- Registrar el modelo, el metodo y la duracion de la generacion SQL con IA.
SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND COLUMN_NAME = 'modelo_ia'
), 'DO 0', 'ALTER TABLE rkhklybi_QueryBI.historial_consultas ADD COLUMN modelo_ia VARCHAR(128) NULL AFTER sql_generado');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND COLUMN_NAME = 'metodo_ia'
), 'DO 0', 'ALTER TABLE rkhklybi_QueryBI.historial_consultas ADD COLUMN metodo_ia VARCHAR(32) NULL AFTER modelo_ia');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND COLUMN_NAME = 'duracion_generacion_ms'
), 'DO 0', 'ALTER TABLE rkhklybi_QueryBI.historial_consultas ADD COLUMN duracion_generacion_ms INT UNSIGNED NULL AFTER metodo_ia');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

-- Conservar por separado el SQL generado y el SQL limitado que se ejecuto.
SET @qbi_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI' AND TABLE_NAME = 'historial_consultas' AND COLUMN_NAME = 'sql_ejecutado'
), 'DO 0', 'ALTER TABLE rkhklybi_QueryBI.historial_consultas ADD COLUMN sql_ejecutado TEXT NULL AFTER sql_generado');
PREPARE qbi_migracion FROM @qbi_ddl;
EXECUTE qbi_migracion;
DEALLOCATE PREPARE qbi_migracion;

-- 3. EMPRESA SINTETICA


CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.sucursales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_sucursal VARCHAR(150) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    ciudad VARCHAR(100) NOT NULL,
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (activa IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.empleados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    cargo VARCHAR(100) NOT NULL DEFAULT 'Vendedor',
    sucursal_id INT UNSIGNED NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE KEY uq_empleados_sucursal_id (sucursal_id,id),
    CONSTRAINT fk_empleados_sucursal FOREIGN KEY (sucursal_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.sucursales(id),
    CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.proveedores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_proveedor VARCHAR(150) NOT NULL,
    telefono VARCHAR(20) NULL,
    correo VARCHAR(120) NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    ciudad VARCHAR(100) NOT NULL COMMENT 'Ciudad del cliente, diferente de ciudad de sucursal',
    correo VARCHAR(120) NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.productos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_producto VARCHAR(150) NOT NULL,
    precio_unitario DECIMAL(12,2) NOT NULL COMMENT 'Precio actual de catalogo en soles',
    proveedor_id INT UNSIGNED NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT fk_productos_proveedor FOREIGN KEY (proveedor_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.proveedores(id),
    CHECK (precio_unitario >= 0),
    CHECK (activo IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.inventario (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id INT UNSIGNED NOT NULL,
    sucursal_id INT UNSIGNED NOT NULL,
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    UNIQUE KEY uq_inventario_producto_sucursal (producto_id,sucursal_id),
    CONSTRAINT fk_inventario_producto FOREIGN KEY (producto_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.productos(id),
    CONSTRAINT fk_inventario_sucursal FOREIGN KEY (sucursal_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.sucursales(id),
    CHECK (stock_actual >= 0 AND stock_minimo >= 0)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.ventas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT UNSIGNED NULL,
    sucursal_id INT UNSIGNED NOT NULL,
    empleado_id INT UNSIGNED NULL,
    fecha_venta DATE NOT NULL,
    total_importe DECIMAL(12,2) NOT NULL COMMENT 'Total en soles; mantener igual a la suma del detalle',
    KEY ix_ventas_fecha (fecha_venta),
    CONSTRAINT fk_ventas_cliente FOREIGN KEY (cliente_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.clientes(id),
    CONSTRAINT fk_ventas_sucursal FOREIGN KEY (sucursal_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.sucursales(id),
    CONSTRAINT fk_ventas_empleado_sucursal FOREIGN KEY (sucursal_id,empleado_id)
        REFERENCES rkhklybi_QueryBI_TiendaDemo.empleados(sucursal_id,id),
    CHECK (total_importe >= 0)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rkhklybi_QueryBI_TiendaDemo.detalle_ventas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id INT UNSIGNED NOT NULL,
    producto_id INT UNSIGNED NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario_venta DECIMAL(12,2) NOT NULL COMMENT 'Precio historico, independiente del precio actual',
    subtotal DECIMAL(12,2) NOT NULL,
    UNIQUE KEY uq_detalle_venta_producto (venta_id,producto_id),
    CONSTRAINT fk_detalle_venta FOREIGN KEY (venta_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.ventas(id),
    CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id) REFERENCES rkhklybi_QueryBI_TiendaDemo.productos(id),
    CHECK (cantidad > 0),
    CHECK (precio_unitario_venta >= 0),
    CHECK (subtotal = ROUND(cantidad * precio_unitario_venta,2))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;


-- 4. DATOS DE PRUEBA: todos son ficticios.
START TRANSACTION;
-- Las demas tablas de plataforma dependen de empresas o usuarios.
SET @qbi_cargar_plataforma =
    NOT EXISTS (SELECT 1 FROM rkhklybi_QueryBI.empresas)
    AND NOT EXISTS (SELECT 1 FROM rkhklybi_QueryBI.usuarios);

-- Las demas tablas comerciales dependen de estos catalogos.
SET @qbi_cargar_tienda =
    NOT EXISTS (SELECT 1 FROM rkhklybi_QueryBI_TiendaDemo.sucursales)
    AND NOT EXISTS (SELECT 1 FROM rkhklybi_QueryBI_TiendaDemo.proveedores)
    AND NOT EXISTS (SELECT 1 FROM rkhklybi_QueryBI_TiendaDemo.clientes)
    AND NOT EXISTS (SELECT 1 FROM rkhklybi_QueryBI_TiendaDemo.productos);

INSERT INTO rkhklybi_QueryBI_TiendaDemo.sucursales (id,nombre_sucursal,direccion,ciudad)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, 'Tienda Lima' AS nombre_sucursal, 'Direccion ficticia 101' AS direccion, 'Lima' AS ciudad
    UNION ALL SELECT 2, 'Tienda Arequipa', 'Direccion ficticia 202', 'Arequipa'
    UNION ALL SELECT 3, 'Tienda Trujillo', 'Direccion ficticia 303', 'Trujillo'
) AS datos_demo
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.empleados (id,nombre,apellido,sucursal_id)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, 'Ana' AS nombre, 'Demo' AS apellido, 1 AS sucursal_id
    UNION ALL SELECT 2, 'Luis', 'Demo', 2
    UNION ALL SELECT 3, 'Rosa', 'Demo', 3
) AS datos_demo
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.proveedores (id,nombre_proveedor,correo)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, 'Papeleria de prueba' AS nombre_proveedor, 'proveedor1@ejemplo.test' AS correo
    UNION ALL SELECT 2, 'Utiles de prueba', 'proveedor2@ejemplo.test'
) AS datos_demo
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.clientes (id,nombre,ciudad,correo)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, 'Cliente Lima' AS nombre, 'Lima' AS ciudad, 'cliente1@ejemplo.test' AS correo
    UNION ALL SELECT 2, 'Cliente Arequipa', 'Arequipa', 'cliente2@ejemplo.test'
    UNION ALL SELECT 3, 'Cliente Trujillo', 'Trujillo', 'cliente3@ejemplo.test'
) AS datos_demo
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.productos (id,nombre_producto,precio_unitario,proveedor_id)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, 'Cuaderno' AS nombre_producto, 5.00 AS precio_unitario, 1 AS proveedor_id
    UNION ALL SELECT 2, 'Lapicero', 2.00, 1
    UNION ALL SELECT 3, 'Carpeta', 12.00, 2
    UNION ALL SELECT 4, 'Resaltador', 4.00, 2
    UNION ALL SELECT 5, 'Agenda', 15.00, 2
) AS datos_demo
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.inventario (producto_id,sucursal_id,stock_actual,stock_minimo)
SELECT p.id,s.id,CASE WHEN p.id=5 AND s.id=3 THEN 2 ELSE 50 END,5
FROM rkhklybi_QueryBI_TiendaDemo.productos p CROSS JOIN rkhklybi_QueryBI_TiendaDemo.sucursales s
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.ventas (id,cliente_id,sucursal_id,empleado_id,fecha_venta,total_importe)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, 1 AS cliente_id, 1 AS sucursal_id, 1 AS empleado_id, '2025-01-05' AS fecha_venta, 21.00 AS total_importe
    UNION ALL SELECT 2, 2, 2, 2, '2025-01-15', 60.00
    UNION ALL SELECT 3, 3, 3, 3, '2025-01-25', 128.00
    UNION ALL SELECT 4, 1, 1, 1, '2025-01-31', 138.00
    UNION ALL SELECT 5, 2, 2, 2, '2025-02-03', 260.00
    UNION ALL SELECT 6, 3, 3, 3, '2025-02-14', 106.00
    UNION ALL SELECT 7, 1, 1, 1, '2025-02-20', 150.00
    UNION ALL SELECT 8, 2, 2, 2, '2025-02-28', 328.00
    UNION ALL SELECT 9, 3, 3, 3, '2025-03-02', 273.00
    UNION ALL SELECT 10, 1, 1, 1, '2025-03-12', 510.00
    UNION ALL SELECT 11, 2, 2, 2, '2025-03-20', 191.00
    UNION ALL SELECT 12, 3, 3, 3, '2025-03-28', 240.00
) AS datos_demo
WHERE @qbi_cargar_tienda;
INSERT INTO rkhklybi_QueryBI_TiendaDemo.detalle_ventas (venta_id,producto_id,cantidad,precio_unitario_venta,subtotal)
SELECT datos_demo.*
FROM (
    SELECT 1 AS venta_id, 1 AS producto_id, 3 AS cantidad, 5.00 AS precio_unitario_venta, 15.00 AS subtotal
    UNION ALL SELECT 1, 2, 3, 2.00, 6.00
    UNION ALL SELECT 2, 2, 6, 2.00, 12.00
    UNION ALL SELECT 2, 3, 4, 12.00, 48.00
    UNION ALL SELECT 3, 3, 9, 12.00, 108.00
    UNION ALL SELECT 3, 4, 5, 4.00, 20.00
    UNION ALL SELECT 4, 4, 12, 4.00, 48.00
    UNION ALL SELECT 4, 5, 6, 15.00, 90.00
    UNION ALL SELECT 5, 5, 15, 15.00, 225.00
    UNION ALL SELECT 5, 1, 7, 5.00, 35.00
    UNION ALL SELECT 6, 1, 18, 5.00, 90.00
    UNION ALL SELECT 6, 2, 8, 2.00, 16.00
    UNION ALL SELECT 7, 2, 21, 2.00, 42.00
    UNION ALL SELECT 7, 3, 9, 12.00, 108.00
    UNION ALL SELECT 8, 3, 24, 12.00, 288.00
    UNION ALL SELECT 8, 4, 10, 4.00, 40.00
    UNION ALL SELECT 9, 4, 27, 4.00, 108.00
    UNION ALL SELECT 9, 5, 11, 15.00, 165.00
    UNION ALL SELECT 10, 5, 30, 15.00, 450.00
    UNION ALL SELECT 10, 1, 12, 5.00, 60.00
    UNION ALL SELECT 11, 1, 33, 5.00, 165.00
    UNION ALL SELECT 11, 2, 13, 2.00, 26.00
    UNION ALL SELECT 12, 2, 36, 2.00, 72.00
    UNION ALL SELECT 12, 3, 14, 12.00, 168.00
) AS datos_demo
WHERE @qbi_cargar_tienda;

INSERT INTO rkhklybi_QueryBI.empresas (id,nombre_empresa,correo_contacto,ruc)
SELECT 1, 'Tienda Demo', 'contacto@tienda.test', '00000000001'
WHERE @qbi_cargar_plataforma;
-- Credenciales de acceso WEB:
-- superadmin@querybi.test / SuperDemo2026!
-- admin@tienda.test / AdminDemo2026!
-- usuario@tienda.test / UsuarioDemo2026!
INSERT INTO rkhklybi_QueryBI.usuarios (id,empresa_id,nombre,email,password,rol)
SELECT datos_demo.*
FROM (
    SELECT 1 AS id, NULL AS empresa_id, 'Superadministrador Demo' AS nombre, 'superadmin@querybi.test' AS email, '$2y$10$17uWgpQN41FBKbd/IxRDG.Fm8RKGGgnSsgSSFqcgTcvrgccmYZn5G' AS password, 'superadministrador' AS rol
    UNION ALL SELECT 2, 1, 'Administrador Demo', 'admin@tienda.test', '$2y$10$O3uNo1UaKMU.sbNaus97pe/1u9yYnRUekXIqxoLYWKhfq4cTszw.W', 'administrador'
    UNION ALL SELECT 3, 1, 'Usuario Demo', 'usuario@tienda.test', '$2y$10$3SMLsJx3gBL/b0hMTYIvBOcW5gGSuklIBunhLYuyXgbCmBgtv0Hfy', 'usuario'
) AS datos_demo
WHERE @qbi_cargar_plataforma;

INSERT INTO rkhklybi_QueryBI.fuentes_datos
(id,empresa_id,nombre_conexion,host,nombre_bd,usuario_db,referencia_credencial,descripcion)
SELECT 1, 1, 'Tienda Demo', '127.0.0.1', 'rkhklybi_QueryBI_TiendaDemo', 'querybi_lector_demo',
       'tienda_demo', 'Fuente sintetica para las consultas de lectura predefinidas.'
WHERE @qbi_cargar_plataforma;

-- Enlazar la configuracion de lectura al actualizar una instalacion anterior.
-- En reimportaciones posteriores conservar la decision del administrador.
UPDATE rkhklybi_QueryBI.fuentes_datos
SET referencia_credencial = 'tienda_demo'
WHERE @qbi_migrar_credencial AND id = 1 AND empresa_id = 1 AND referencia_credencial IS NULL AND credencial_cifrada IS NULL
  AND host = '127.0.0.1' AND puerto = 3306
  AND nombre_bd = 'rkhklybi_QueryBI_TiendaDemo' AND usuario_db = 'querybi_lector_demo';

-- Estos metadatos se registran durante la instalacion usando INFORMATION_SCHEMA.
-- No se almacenan filas comerciales en las tablas de metadatos.
INSERT INTO rkhklybi_QueryBI.esquema_tablas (fuente_id,nombre_tabla,descripcion_tabla)
SELECT 1,TABLE_NAME,COALESCE(NULLIF(TABLE_COMMENT,''),CONCAT('Tabla sintetica ',TABLE_NAME))
FROM information_schema.TABLES
WHERE @qbi_cargar_plataforma AND TABLE_SCHEMA='rkhklybi_QueryBI_TiendaDemo' AND TABLE_TYPE='BASE TABLE'
ORDER BY TABLE_NAME;

-- MariaDB 10.4.32 puede cerrarse al consultar KEY_COLUMN_USAGE mediante
-- una subconsulta correlacionada sobre COLUMNS. Registrar primero las FK
-- en una tabla temporal evita el fallo y mantiene la deteccion de columnas FK.
DROP TEMPORARY TABLE IF EXISTS rkhklybi_QueryBI.qbi_columnas_foraneas;
CREATE TEMPORARY TABLE rkhklybi_QueryBI.qbi_columnas_foraneas (
    nombre_tabla VARCHAR(64) NOT NULL,
    nombre_columna VARCHAR(64) NOT NULL,
    PRIMARY KEY (nombre_tabla,nombre_columna)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO rkhklybi_QueryBI.qbi_columnas_foraneas (nombre_tabla,nombre_columna)
SELECT DISTINCT TABLE_NAME,COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE @qbi_cargar_plataforma AND TABLE_SCHEMA='rkhklybi_QueryBI_TiendaDemo'
  AND REFERENCED_TABLE_NAME IS NOT NULL;

INSERT INTO rkhklybi_QueryBI.esquema_columnas
(fuente_id,tabla_id,nombre_columna,tipo_dato,permite_nulos,es_clave_primaria,es_clave_foranea,descripcion)
SELECT t.fuente_id,t.id,c.COLUMN_NAME,c.COLUMN_TYPE,c.IS_NULLABLE='YES',c.COLUMN_KEY='PRI',
       k.nombre_columna IS NOT NULL,
       COALESCE(NULLIF(c.COLUMN_COMMENT,''),CONCAT('Campo ',c.TABLE_NAME,'.',c.COLUMN_NAME))
FROM information_schema.COLUMNS c
JOIN rkhklybi_QueryBI.esquema_tablas t ON t.fuente_id=1 AND t.nombre_tabla=c.TABLE_NAME
LEFT JOIN rkhklybi_QueryBI.qbi_columnas_foraneas k
    ON k.nombre_tabla=c.TABLE_NAME AND k.nombre_columna=c.COLUMN_NAME
WHERE @qbi_cargar_plataforma AND c.TABLE_SCHEMA='rkhklybi_QueryBI_TiendaDemo'
ORDER BY t.id,c.ORDINAL_POSITION;

DROP TEMPORARY TABLE rkhklybi_QueryBI.qbi_columnas_foraneas;

INSERT INTO rkhklybi_QueryBI.esquema_relaciones
(fuente_id,nombre_restriccion,posicion,columna_referenciada_id,columna_foranea_id,cardinalidad)
SELECT 1,k.CONSTRAINT_NAME,k.ORDINAL_POSITION,cr.id,cf.id,'1:N'
FROM information_schema.KEY_COLUMN_USAGE k
JOIN rkhklybi_QueryBI.esquema_tablas tf ON tf.fuente_id=1 AND tf.nombre_tabla=k.TABLE_NAME
JOIN rkhklybi_QueryBI.esquema_columnas cf ON cf.tabla_id=tf.id AND cf.nombre_columna=k.COLUMN_NAME
JOIN rkhklybi_QueryBI.esquema_tablas tr ON tr.fuente_id=1 AND tr.nombre_tabla=k.REFERENCED_TABLE_NAME
JOIN rkhklybi_QueryBI.esquema_columnas cr ON cr.tabla_id=tr.id AND cr.nombre_columna=k.REFERENCED_COLUMN_NAME
WHERE @qbi_cargar_plataforma
  AND k.TABLE_SCHEMA='rkhklybi_QueryBI_TiendaDemo' AND k.REFERENCED_TABLE_SCHEMA='rkhklybi_QueryBI_TiendaDemo'
ORDER BY k.CONSTRAINT_NAME,k.ORDINAL_POSITION;

-- Sin actividad operativa precargada. Las consultas, resultados, reportes,
-- evaluaciones y tokens se crean mediante la aplicacion.
COMMIT;

-- 5. COMPROBACIONES DE INSTALACION Y ACTUALIZACION.
-- Deben aparecer las once columnas y el RUC debe mostrar IS_NULLABLE = NO.
SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'rkhklybi_QueryBI'
  AND (TABLE_NAME, COLUMN_NAME) IN (
      ('empresas', 'ruc'), ('esquema_columnas', 'tipo_dato'),
      ('historial_consultas', 'pregunta_usuario'), ('historial_consultas', 'sql_generado'),
      ('historial_consultas', 'fecha_consulta'), ('historial_consultas', 'ejemplo_clave'),
      ('fuentes_datos', 'credencial_cifrada'), ('historial_consultas', 'modelo_ia'),
      ('historial_consultas', 'metodo_ia'), ('historial_consultas', 'duracion_generacion_ms'),
      ('historial_consultas', 'sql_ejecutado')
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- Deben aparecer 12 tablas de plataforma y 8 tablas empresariales.
-- Puede existir ademas migrations de Laravel si se ejecuto Artisan anteriormente.
SELECT TABLE_SCHEMA,COUNT(*) AS tablas
FROM information_schema.TABLES
WHERE TABLE_SCHEMA IN ('rkhklybi_QueryBI','rkhklybi_QueryBI_TiendaDemo') AND TABLE_TYPE='BASE TABLE'
GROUP BY TABLE_SCHEMA;

SELECT u.id,u.nombre,u.email,u.rol,u.activo,e.nombre_empresa
FROM rkhklybi_QueryBI.usuarios u
LEFT JOIN rkhklybi_QueryBI.empresas e ON e.id=u.empresa_id
ORDER BY u.id;

SELECT t.nombre_tabla,COUNT(c.id) AS columnas_registradas
FROM rkhklybi_QueryBI.esquema_tablas t
LEFT JOIN rkhklybi_QueryBI.esquema_columnas c ON c.tabla_id=t.id
GROUP BY t.id,t.nombre_tabla ORDER BY t.nombre_tabla;

-- Verificar las partes de las relaciones; agrupar las FK compuestas por nombre.
SELECT r.nombre_restriccion,r.posicion,
       CONCAT(tr.nombre_tabla,'.',cr.nombre_columna) AS referenciado,
       CONCAT(tf.nombre_tabla,'.',cf.nombre_columna) AS foraneo
FROM rkhklybi_QueryBI.esquema_relaciones r
JOIN rkhklybi_QueryBI.esquema_columnas cr ON cr.id=r.columna_referenciada_id
JOIN rkhklybi_QueryBI.esquema_columnas cf ON cf.id=r.columna_foranea_id
JOIN rkhklybi_QueryBI.esquema_tablas tr ON tr.id=cr.tabla_id
JOIN rkhklybi_QueryBI.esquema_tablas tf ON tf.id=cf.tabla_id
ORDER BY r.nombre_restriccion,r.posicion;

-- Debe devolver CERO filas: no hay cabeceras de venta inconsistentes.
SELECT v.id,v.total_importe,COALESCE(SUM(d.subtotal),0) AS suma_detalle
FROM rkhklybi_QueryBI_TiendaDemo.ventas v
LEFT JOIN rkhklybi_QueryBI_TiendaDemo.detalle_ventas d ON d.venta_id=v.id
GROUP BY v.id,v.total_importe
HAVING v.total_importe <> COALESCE(SUM(d.subtotal),0);

-- Comprobacion manual del dataset sintetico; no es una consulta ejecutada por la web.
SELECT DATE_FORMAT(fecha_venta,'%Y-%m') AS mes,SUM(total_importe) AS ventas
FROM rkhklybi_QueryBI_TiendaDemo.ventas
WHERE fecha_venta >= '2025-01-01' AND fecha_venta < '2025-04-01'
GROUP BY DATE_FORMAT(fecha_venta,'%Y-%m') ORDER BY mes;

SELECT p.nombre_producto,SUM(d.cantidad) AS unidades
FROM rkhklybi_QueryBI_TiendaDemo.productos p
JOIN rkhklybi_QueryBI_TiendaDemo.detalle_ventas d ON d.producto_id=p.id
JOIN rkhklybi_QueryBI_TiendaDemo.ventas v ON v.id=d.venta_id
WHERE v.fecha_venta >= '2025-01-01' AND v.fecha_venta < '2025-04-01'
GROUP BY p.id,p.nombre_producto ORDER BY unidades DESC,p.nombre_producto LIMIT 5;

-- Estas seis cantidades deben ser 0 al terminar una instalacion nueva.
-- Al actualizar, deben mantenerse los registros preexistentes.
SELECT 'historial_consultas' AS tabla,COUNT(*) AS registros
FROM rkhklybi_QueryBI.historial_consultas
UNION ALL
SELECT 'resultados_consulta',COUNT(*) FROM rkhklybi_QueryBI.resultados_consulta
UNION ALL
SELECT 'reportes',COUNT(*) FROM rkhklybi_QueryBI.reportes
UNION ALL
SELECT 'evaluaciones_ia',COUNT(*) FROM rkhklybi_QueryBI.evaluaciones_ia
UNION ALL
SELECT 'tokens_api',COUNT(*) FROM rkhklybi_QueryBI.tokens_api
UNION ALL
SELECT 'tokens_recuperacion',COUNT(*) FROM rkhklybi_QueryBI.tokens_recuperacion;

-- Restaurar la configuracion general de la sesion usada para importar.
SET SESSION sql_mode = @QUERYBI_SQL_MODE_ANTERIOR;
SET SESSION foreign_key_checks = @QUERYBI_FK_ANTERIOR;
/*M!100201 SET SESSION check_constraint_checks = @QUERYBI_CHECK_ANTERIOR */;

-- Cuenta de lectura opcional para Tienda Demo.
-- Ejecutar estas sentencias como administrador de la BD despues de la importacion.
-- Elegir una clave propia y guardarla en TIENDA_DEMO_PASSWORD de .env, fuera de Git.
-- Si PHP se conecta desde otro equipo, autorizar ese origen en lugar de localhost.
-- CREATE USER 'querybi_lector_demo'@'localhost' IDENTIFIED BY 'REEMPLAZAR_CLAVE';
-- GRANT SELECT (id, fecha_venta, total_importe, cliente_id) ON rkhklybi_QueryBI_TiendaDemo.ventas TO 'querybi_lector_demo'@'localhost';
-- GRANT SELECT (id, ciudad) ON rkhklybi_QueryBI_TiendaDemo.clientes TO 'querybi_lector_demo'@'localhost';
-- GRANT SELECT (id, nombre_producto) ON rkhklybi_QueryBI_TiendaDemo.productos TO 'querybi_lector_demo'@'localhost';
-- GRANT SELECT (venta_id, producto_id, cantidad) ON rkhklybi_QueryBI_TiendaDemo.detalle_ventas TO 'querybi_lector_demo'@'localhost';
-- Si la conexion usa otros datos, verificar y autorizar la fuente 1 antes de enlazarla:
-- UPDATE rkhklybi_QueryBI.fuentes_datos SET referencia_credencial = 'tienda_demo' WHERE id = 1 AND empresa_id = 1;
