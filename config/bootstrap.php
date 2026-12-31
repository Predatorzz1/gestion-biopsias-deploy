<?php
declare(strict_types=1);

/**
 * Bootstrap central de la aplicación.
 * Configura zona horaria, errores según entorno, sesiones seguras y autoloading.
 */

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/config/env.php';
loadEnvFile(BASE_PATH . '/.env');

$timezone = (string) env('APP_TIMEZONE', 'America/Santiago');
date_default_timezone_set($timezone);

$isDebug = envBool('APP_DEBUG', false);
ini_set('display_errors', $isDebug ? '1' : '0');
error_reporting($isDebug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));

// Autoloader de Composer si está instalado
$autoload = BASE_PATH . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

// Cargar módulos propios (funciona incluso sin composer dump-autoload)
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/src/Helpers.php';
require_once BASE_PATH . '/src/AuthService.php';
require_once BASE_PATH . '/src/PacienteService.php';
require_once BASE_PATH . '/src/BiopsiaService.php';
require_once BASE_PATH . '/src/UsuarioService.php';
require_once BASE_PATH . '/src/AuditoriaService.php';
require_once BASE_PATH . '/src/AlertaMailService.php';
require_once BASE_PATH . '/src/logica_biopsias.php';

/**
 * Inicia la sesión PHP con cookies seguras (HttpOnly, SameSite=Lax y Secure).
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
