<?php
declare(strict_types=1);

use App\AuditoriaService;
use App\AuthService;
use App\BiopsiaService;
use App\PacienteService;
use App\UsuarioService;

/**
 * Fachada de compatibilidad para mantener la interfaz de funciones del proyecto
 * (`verificarLogin`, `procesarAcciones`, `obtenerAuditoria`) delegando en los servicios modulares.
 */

function verificarLogin(mysqli $conn, string $username, string $password): array|false
{
    return AuthService::verificarLogin($conn, $username, $password);
}

/**
 * Procesa las acciones POST autenticadas (pacientes, biopsias y usuarios).
 *
 * @return array{msg: string, type: string}|null
 */
function procesarAcciones(mysqli $conn): ?array
{
    if (!isset($_SESSION['user'])) {
        return null;
    }

    $rol = (string) ($_SESSION['rol'] ?? '');
    $idActual = (int) ($_SESSION['id'] ?? 0);

    // 1. Guardar o Editar Paciente
    if (isset($_POST['save_paciente'])) {
        return PacienteService::guardar($conn, $_POST);
    }

    // 2. Guardar o Editar Biopsia
    if (isset($_POST['save_biopsia'])) {
        return BiopsiaService::guardar($conn, $_POST);
    }

    // 3. Concluir Biopsia (acción rápida)
    if (isset($_POST['conclude_biopsia'])) {
        return BiopsiaService::concluir($conn, (int) ($_POST['id_biopsia'] ?? 0));
    }

    // 4. Eliminar Biopsia (solo JEFE)
    if (isset($_POST['delete_biopsia'])) {
        return BiopsiaService::eliminar($conn, (int) ($_POST['id_biopsia'] ?? 0), $rol);
    }

    // 5. Guardar Usuario (solo JEFE)
    if (isset($_POST['save_usuario'])) {
        return UsuarioService::guardar($conn, $_POST, $rol);
    }

    // 6. Eliminar Usuario (solo JEFE)
    if (isset($_POST['delete_usuario'])) {
        return UsuarioService::eliminar($conn, (int) ($_POST['id_usuario'] ?? 0), $idActual, $rol);
    }

    return null;
}

/**
 * Obtiene registros de auditoría (exclusivo para JEFE).
 *
 * @return array<int, array<string, mixed>>
 */
function obtenerAuditoria(mysqli $conn, string $tipo, string $busqueda = ''): array
{
    return AuditoriaService::obtener($conn, $tipo, $busqueda);
}
