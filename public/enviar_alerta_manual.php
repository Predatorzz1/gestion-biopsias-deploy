<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

use App\AlertaMailService;
use App\BiopsiaService;

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?view=dashboard');
    exit;
}

if (!isset($_SESSION['user']) || !isJefe()) {
    setFlash('Acceso denegado: No tienes los permisos requeridos para enviar alertas manuales.', 'danger');
    header('Location: index.php?view=dashboard');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('Error de seguridad (token inválido). Intente nuevamente.', 'danger');
    header('Location: index.php?view=dashboard');
    exit;
}

$idBiopsia = (int) ($_POST['id_biopsia'] ?? 0);
if ($idBiopsia <= 0) {
    setFlash('Error: No se recibió una biopsia válida.', 'danger');
    header('Location: index.php?view=dashboard');
    exit;
}

try {
    $conn = getDBConnection();
    $biopsia = BiopsiaService::buscarPorId($conn, $idBiopsia);

    if ($biopsia === null) {
        setFlash("No se encontró la biopsia con ID: BIO-{$idBiopsia}.", 'warning');
        header('Location: index.php?view=dashboard');
        exit;
    }

    $resultado = AlertaMailService::enviarAlertaBiopsia($biopsia);
    setFlash($resultado['msg'], $resultado['type']);
} catch (Throwable) {
    setFlash('Error al procesar la alerta manual.', 'danger');
}

header('Location: index.php?view=dashboard');
exit;
