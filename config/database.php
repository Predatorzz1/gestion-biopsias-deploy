<?php
declare(strict_types=1);

/**
 * Crea o reutiliza una conexión mysqli segura y compatible con Linux/Docker/Nube.
 */
function getDBConnection(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    $cfg = resolveDatabaseConfig();

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $mysqli = mysqli_init();
    if ($mysqli === false) {
        throw new RuntimeException('No se pudo inicializar el cliente MySQL.');
    }

    $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);

    $flags = 0;
    if ($cfg['ssl']) {
        $mysqli->ssl_set(null, null, null, null, null);
        $flags = MYSQLI_CLIENT_SSL;
    }

    $mysqli->real_connect(
        $cfg['host'],
        $cfg['user'],
        $cfg['pass'],
        $cfg['name'],
        $cfg['port'],
        null,
        $flags
    );

    $mysqli->set_charset('utf8mb4');

    $tzOffset = date('P');
    if (preg_match('/^[+-]\d{2}:\d{2}$/', $tzOffset) === 1) {
        $mysqli->query("SET time_zone = '{$tzOffset}'");
    }

    $conn = $mysqli;
    return $conn;
}

/**
 * Sincroniza el usuario autenticado con variables de sesión de MySQL
 * para que los triggers de auditoría registren al operador real.
 */
function syncAuditSessionUser(mysqli $conn): void
{
    if (!isset($_SESSION['user'], $_SESSION['id'])) {
        return;
    }

    $stmt = $conn->prepare('SET @usuario_app = ?, @id_usuario_app = ?');
    $user = (string) $_SESSION['user'];
    $id = (int) $_SESSION['id'];
    $stmt->bind_param('si', $user, $id);
    $stmt->execute();
    $stmt->close();
}
