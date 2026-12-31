<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

/**
 * Conexión de pruebas para tests/Feature (usa .env o variables de entorno).
 */
function conexionPrueba(): mysqli
{
    return getDBConnection();
}
