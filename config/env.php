<?php
declare(strict_types=1);

/**
 * Cargador liviano de variables de entorno (.env) sin dependencias externas.
 * Respeta las variables ya definidas por el entorno del servidor (Railway, Render, Docker).
 */
function loadEnvFile(string $filePath): void
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $separatorPos = strpos($trimmed, '=');
        if ($separatorPos === false) {
            continue;
        }

        $name = trim(substr($trimmed, 0, $separatorPos));
        $value = trim(substr($trimmed, $separatorPos + 1));

        if ($name === '') {
            continue;
        }

        // Quitar comillas envolventes simples o dobles
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        // No sobrescribir variables inyectadas por el servidor de producción
        if (getenv($name) === false && !array_key_exists($name, $_ENV)) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

/**
 * Lee una variable de entorno con valor por defecto.
 */
function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return $value;
}

/**
 * Lee una variable de entorno como booleano.
 */
function envBool(string $key, bool $default = false): bool
{
    $value = env($key);
    if ($value === null) {
        return $default;
    }

    return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
}

/**
 * Resuelve la configuración de MySQL priorizando URLs gestionadas (Railway/Render/Aiven)
 * y luego variables individuales.
 *
 * @return array{host: string, port: int, user: string, pass: string, name: string, ssl: bool}
 */
function resolveDatabaseConfig(): array
{
    $url = env('MYSQL_URL') ?? env('DATABASE_URL') ?? env('JAWSDB_URL');

    if (is_string($url) && $url !== '') {
        $parts = parse_url($url);
        if (is_array($parts)) {
            return [
                'host' => $parts['host'] ?? 'localhost',
                'port' => isset($parts['port']) ? (int) $parts['port'] : 3306,
                'user' => isset($parts['user']) ? urldecode($parts['user']) : 'root',
                'pass' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
                'name' => isset($parts['path']) ? ltrim($parts['path'], '/') : 'hospitaltalca',
                'ssl'  => envBool('DB_SSL', false),
            ];
        }
    }

    return [
        'host' => (string) (env('DB_HOST') ?? env('MYSQLHOST') ?? 'localhost'),
        'port' => (int) (env('DB_PORT') ?? env('MYSQLPORT') ?? 3306),
        'user' => (string) (env('DB_USER') ?? env('MYSQLUSER') ?? 'root'),
        'pass' => (string) (env('DB_PASS') ?? env('MYSQLPASSWORD') ?? ''),
        'name' => (string) (env('DB_NAME') ?? env('MYSQLDATABASE') ?? 'hospitaltalca'),
        'ssl'  => envBool('DB_SSL', false),
    ];
}
