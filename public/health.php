<?php
declare(strict_types=1);

/**
 * Endpoint de Healthcheck para Railway / Render / Docker.
 * Verifica que PHP responde y que la conexión a MySQL está operativa.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    $conn = getDBConnection();
    $conn->query('SELECT 1');

    http_response_code(200);
    echo json_encode([
        'status'    => 'ok',
        'database'  => 'connected',
        'timestamp' => date('c'),
    ]);
} catch (Throwable) {
    http_response_code(503);
    echo json_encode([
        'status'    => 'error',
        'database'  => 'disconnected',
        'timestamp' => date('c'),
    ]);
}
