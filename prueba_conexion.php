
<?php
define('QBI_SERVIDOR', true);

require_once __DIR__ . '/acceso-datos/base-datos.php';

try {
    qbi_bd();

    echo 'CONEXIÓN CORRECTA: QueryBI AI se conecta a MariaDB.';
} catch (Throwable $e) {
    http_response_code(500);
    echo 'ERROR DE CONEXIÓN. Revisa la configuración local de MariaDB.';
}
