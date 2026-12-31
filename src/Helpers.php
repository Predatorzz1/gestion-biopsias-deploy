<?php
declare(strict_types=1);

/**
 * Escapa texto para salida HTML segura contra XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Genera o devuelve el token CSRF de la sesión actual.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

/**
 * Renderiza el campo oculto con el token CSRF para formularios POST.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Valida el token CSRF recibido por POST.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals((string) $_SESSION['csrf_token'], $token);
}

/**
 * Guarda un mensaje flash en sesión para patrón Post-Redirect-Get (PRG).
 */
function setFlash(string $msg, string $type = 'info'): void
{
    $_SESSION['flash'] = [
        'msg'  => $msg,
        'type' => $type,
    ];
}

/**
 * Obtiene y consume el mensaje flash de sesión.
 *
 * @return array{msg: string, type: string}|null
 */
function consumeFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return [
        'msg'  => (string) ($flash['msg'] ?? ''),
        'type' => (string) ($flash['type'] ?? 'info'),
    ];
}

/**
 * Comprueba si el usuario autenticado tiene rol JEFE.
 */
function isJefe(): bool
{
    return strtoupper((string) ($_SESSION['rol'] ?? '')) === 'JEFE';
}

/**
 * Formatea una fecha YYYY-MM-DD a DD/MM/YYYY de forma segura.
 */
function formatDateDMY(?string $date, string $fallback = '-'): string
{
    if ($date === null || trim($date) === '') {
        return $fallback;
    }

    $ts = strtotime($date);
    return $ts === false ? $fallback : date('d/m/Y', $ts);
}

/**
 * Formatea fecha y hora a DD/MM/YYYY HH:MM:SS.
 */
function formatDateTimeDMY(?string $dateTime, string $fallback = '-'): string
{
    if ($dateTime === null || trim($dateTime) === '') {
        return $fallback;
    }

    $ts = strtotime($dateTime);
    return $ts === false ? $fallback : date('d/m/Y H:i:s', $ts);
}

/**
 * Catálogo oficial de órganos soportados en biopsias.
 *
 * @return string[]
 */
function listaOrganos(): array
{
    return [
        'Hígado',
        'Riñón',
        'Pulmón',
        'Estómago',
        'Piel',
        'Colon',
        'Tiroides',
        'Próstata',
    ];
}

/**
 * Catálogo de previsiones de salud en Chile.
 *
 * @return string[]
 */
function listaPrevisiones(): array
{
    return [
        'FONASA',
        'ISAPRE',
        'DIPRECA',
        'CAPREDENA',
        'PARTICULAR',
    ];
}
