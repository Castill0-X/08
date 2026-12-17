
<?php

session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (
    !isset($_SESSION['csrf_token'], $_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Solicitud no autorizada.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

try {

    $conexion->beginTransaction();

    // Eliminar relaciones entre controles y riesgos
    $relaciones = $conexion->prepare(
        "DELETE FROM riesgo_control WHERE control_id = ?"
    );
    $relaciones->execute([$id]);

    // Eliminar el control
    $consulta = $conexion->prepare(
        "DELETE FROM controles WHERE id = ?"
    );
    $consulta->execute([$id]);

    if ($consulta->rowCount() === 0) {
        throw new RuntimeException('El control no existe.');
    }

    registrarAuditoria($conexion, 'DELETE', 'controles', 'Control eliminado (ID ' . (int)$id . ').');

    $conexion->commit();

    header('Location: index.php?mensaje=' .
        urlencode('Control eliminado correctamente.'));
    exit;

} catch (Throwable $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    error_log('Error al eliminar control: ' . $e->getMessage());

    header('Location: index.php?error=' .
        urlencode('No se pudo eliminar el control. Revisa sus relaciones.'));
    exit;
}
