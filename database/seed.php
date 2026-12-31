<?php
declare(strict_types=1);

/**
 * Script CLI idempotente para inicializar la base de datos (database/basededatos.sql)
 * automáticamente en entornos como Railway, Render o Docker.
 *
 * - Si la tabla `usuarios` ya existe, NO sobrescribe ni borra datos existentes.
 * - Soporta bloques DELIMITER $$ para crear los triggers de GES y auditoría.
 * - Crea usuarios iniciales mediante variables de entorno o secretos aleatorios
 *   sin almacenar hashes ni contraseñas en el código fuente.
 * - Reintenta la conexión por si MySQL aún está iniciando.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo ejecutable por CLI.');
}

require_once dirname(__DIR__) . '/config/env.php';
loadEnvFile(dirname(__DIR__) . '/.env');
date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Santiago'));
require_once dirname(__DIR__) . '/config/database.php';

/**
 * Crea las cuentas iniciales si la tabla `usuarios` está vacía.
 */
function seedInitialUsers(mysqli $conn): void
{
    $countRes = $conn->query('SELECT COUNT(*) AS n FROM usuarios');
    $countRow = $countRes ? $countRes->fetch_assoc() : null;
    if ((int) ($countRow['n'] ?? 0) > 0) {
        return;
    }

    $accounts = [
        [
            'username' => (string) env('SEED_ADMIN_USER', 'admin'),
            'secret'   => env('SEED_ADMIN_PASS'),
            'rol'      => 'JEFE',
        ],
        [
            'username' => (string) env('SEED_MEDICO_USER', 'medico'),
            'secret'   => env('SEED_MEDICO_PASS'),
            'rol'      => 'TEC',
        ],
    ];

    $stmt = $conn->prepare('INSERT INTO usuarios (username, password, rol) VALUES (?, ?, ?)');
    foreach ($accounts as $acc) {
        $secret = is_string($acc['secret']) && $acc['secret'] !== ''
            ? $acc['secret']
            : bin2hex(random_bytes(8));

        $generated = !is_string($acc['secret']) || $acc['secret'] === '';
        $hash = password_hash($secret, PASSWORD_BCRYPT);
        $usr = $acc['username'];
        $rol = $acc['rol'];

        $stmt->bind_param('sss', $usr, $hash, $rol);
        $stmt->execute();

        if ($generated) {
            fwrite(STDOUT, "[seed] Usuario inicial '{$usr}' ({$rol}) creado con clave temporal: {$secret}\n");
        } else {
            fwrite(STDOUT, "[seed] Usuario inicial '{$usr}' ({$rol}) creado desde variable de entorno.\n");
        }
    }
    $stmt->close();
}

$maxAttempts = 10;
$conn = null;

for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    try {
        $conn = getDBConnection();
        break;
    } catch (Throwable $e) {
        fwrite(STDOUT, "[seed] Esperando a MySQL (intento {$attempt}/{$maxAttempts})...\n");
        if ($attempt === $maxAttempts) {
            fwrite(STDERR, "[seed] No se pudo conectar a MySQL: " . $e->getMessage() . "\n");
            exit(1);
        }
        sleep(2);
    }
}

// Verificar si la tabla usuarios ya existe (evita sobreescribir datos en reinicios)
$force = in_array('--force', $argv, true);
if (!$force) {
    $check = $conn->query("SHOW TABLES LIKE 'usuarios'");
    if ($check && $check->num_rows > 0) {
        seedInitialUsers($conn);
        fwrite(STDOUT, "[seed] La base de datos ya está inicializada (tabla 'usuarios' encontrada). Nada que hacer.\n");
        exit(0);
    }
}

$sqlFile = __DIR__ . '/basededatos.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "[seed] No se encontró {$sqlFile}\n");
    exit(1);
}

$lines = file($sqlFile, FILE_IGNORE_NEW_LINES);
if ($lines === false) {
    fwrite(STDERR, "[seed] No se pudo leer {$sqlFile}\n");
    exit(1);
}

$delimiter = ';';
$buffer = '';
$executed = 0;

foreach ($lines as $line) {
    $trimmed = trim($line);

    // Ignorar comentarios y líneas vacías fuera de un bloque
    if ($trimmed === '' || str_starts_with($trimmed, '--')) {
        continue;
    }

    // Manejar directiva DELIMITER del cliente mysql
    if (preg_match('/^DELIMITER\s+(\S+)$/i', $trimmed, $m)) {
        $delimiter = $m[1];
        continue;
    }

    $buffer .= $line . "\n";

    if (str_ends_with(rtrim($buffer), $delimiter)) {
        $stmt = substr(rtrim($buffer), 0, -strlen($delimiter));
        $stmt = trim($stmt);
        $buffer = '';

        if ($stmt !== '') {
            try {
                $conn->query($stmt);
                $executed++;
            } catch (Throwable $e) {
                fwrite(STDERR, "[seed] Error ejecutando sentencia #{$executed}: " . $e->getMessage() . "\n");
                exit(1);
            }
        }
    }
}

seedInitialUsers($conn);

fwrite(STDOUT, "[seed] Base de datos inicializada correctamente ({$executed} sentencias ejecutadas).\n");
exit(0);
