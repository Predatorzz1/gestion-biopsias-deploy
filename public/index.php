<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

use App\AuditoriaService;
use App\BiopsiaService;
use App\PacienteService;
use App\UsuarioService;

startSecureSession();

// Cerrar sesión de forma segura
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
    header('Location: index.php');
    exit;
}

$error = '';
$dbError = '';
$conn = null;

try {
    $conn = getDBConnection();
} catch (Throwable $e) {
    $dbError = envBool('APP_DEBUG', false)
        ? 'Error de conexión a la base de datos: ' . $e->getMessage()
        : 'El sistema no puede conectarse a la base de datos en este momento. Intente nuevamente en unos segundos.';
}

// Procesar inicio de sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesión expirada. Por favor recargue la página e intente nuevamente.';
    } elseif ($conn === null) {
        $error = 'Usuario, contraseña incorrectos o error de conexión.';
    } else {
        $u = trim((string) ($_POST['username'] ?? ''));
        $p = trim((string) ($_POST['password'] ?? ''));

        $usuario = verificarLogin($conn, $u, $p);

        if ($usuario !== false) {
            session_regenerate_id(true);
            $_SESSION['user'] = $usuario['username'];
            $_SESSION['rol']  = $usuario['rol'];
            $_SESSION['id']   = $usuario['id_usuario'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php?view=dashboard');
            exit;
        }

        $error = 'Usuario, contraseña incorrectos o error de conexión.';
    }
}

$isAuthenticated = isset($_SESSION['user']);
$pageTitle = 'Hospital Talca | Biopsias';

// Pantalla de login si no está autenticado
if (!$isAuthenticated) {
    require BASE_PATH . '/views/layout/header.php';
    require BASE_PATH . '/views/auth/login.php';
    require BASE_PATH . '/views/layout/footer.php';
    exit;
}

// Si la base de datos no responde estando autenticado, mostrar pantalla controlada
if ($conn === null) {
    http_response_code(503);
    require BASE_PATH . '/views/layout/header.php';
    echo '<div class="container mt-5"><div class="alert alert-danger"><h4><i class="fas fa-database"></i> Servicio temporalmente no disponible</h4><p class="mb-0">' . e($dbError) . '</p></div></div>';
    require BASE_PATH . '/views/layout/footer.php';
    exit;
}

// Sincronizar usuario actual con MySQL para los triggers de auditoría
syncAuditSessionUser($conn);

// Whitelist de vistas y control de acceso por rol
$vistasPermitidas = [
    'dashboard' => 'Dashboard',
    'gestion'   => 'Gestión',
    'pacientes' => 'Pacientes',
    'usuarios'  => 'Usuarios',
    'auditoria' => 'Auditoría',
];

$requestedView = (string) ($_GET['view'] ?? 'dashboard');
$view = array_key_exists($requestedView, $vistasPermitidas) ? $requestedView : 'dashboard';

if (in_array($view, ['usuarios', 'auditoria'], true) && !isJefe()) {
    setFlash('Acceso denegado: esta sección es exclusiva para el rol JEFE.', 'danger');
    header('Location: index.php?view=dashboard');
    exit;
}

// Procesar acciones POST con CSRF + patrón Post-Redirect-Get (PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('Error de seguridad (token inválido). Intente nuevamente.', 'danger');
    } else {
        $resultadoAccion = procesarAcciones($conn);
        if ($resultadoAccion !== null) {
            setFlash($resultadoAccion['msg'], $resultadoAccion['type']);
        }
    }

    header('Location: index.php?view=' . urlencode($view));
    exit;
}

// Mensajes flash
$flash = consumeFlash();
$msg = $flash['msg'] ?? '';
$msgType = $flash['type'] ?? '';

if ($msg === '' && ($_GET['mensaje'] ?? '') === 'alerta_enviada') {
    $msg = 'Alerta enviada correctamente.';
    $msgType = 'success';
}

// Cargar datos solo para la vista activa
$busqueda = trim((string) ($_GET['q'] ?? ''));
$pacientesSelect = [];

switch ($view) {
    case 'dashboard':
        $totalPac  = PacienteService::contarTotal($conn);
        $stats     = BiopsiaService::obtenerEstadisticasDashboard($conn);
        $prioridad = BiopsiaService::listarPrioridadDashboard($conn);
        break;

    case 'gestion':
        $biopsiasPendientes = BiopsiaService::listarPorEstado($conn, false, $busqueda);
        $biopsiasConcluidas = BiopsiaService::listarPorEstado($conn, true, $busqueda);
        $pacientesSelect    = PacienteService::listarParaSelect($conn);
        break;

    case 'pacientes':
        $pacientes = PacienteService::listar($conn, $busqueda);
        break;

    case 'usuarios':
        $usuarios = UsuarioService::listar($conn);
        break;

    case 'auditoria':
        $auditoriaBiopsias  = AuditoriaService::obtener($conn, 'biopsias', $busqueda);
        $auditoriaPacientes = AuditoriaService::obtener($conn, 'pacientes', $busqueda);
        $auditoriaUsuarios  = AuditoriaService::obtener($conn, 'usuarios', $busqueda);
        break;
}

$viewHeading = $vistasPermitidas[$view];

require BASE_PATH . '/views/layout/header.php';
?>
<div class="wrapper">
    <?php require BASE_PATH . '/views/layout/navbar.php'; ?>
    <?php require BASE_PATH . '/views/layout/sidebar.php'; ?>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="m-0"><?= e($viewHeading) ?></h1>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <?php if ($msg !== ''): ?>
                    <div class="alert alert-<?= e($msgType) ?> alert-dismissible fade show" role="alert">
                        <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
                        <?= e($msg) ?>
                    </div>
                <?php endif; ?>

                <?php require BASE_PATH . '/views/' . $view . '.php'; ?>
            </div>
        </section>
    </div>

    <?php
    if (in_array($view, ['gestion', 'pacientes'], true)) {
        require BASE_PATH . '/views/modals/paciente.php';
    }
    if ($view === 'gestion') {
        require BASE_PATH . '/views/modals/biopsia.php';
    }
    if ($view === 'usuarios' && isJefe()) {
        require BASE_PATH . '/views/modals/usuario.php';
    }
    if ($view === 'auditoria' && isJefe()) {
        require BASE_PATH . '/views/modals/auditoria.php';
    }
    ?>
</div>
<?php
require BASE_PATH . '/views/layout/footer.php';
