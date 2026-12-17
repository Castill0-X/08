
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

    // Eliminar asociaciones entre activos y riesgos
    $relaciones = $conexion->prepare(
        "DELETE FROM activo_riesgo WHERE riesgo_id = ?"
    );
    $relaciones->execute([$id]);

    // Eliminar el riesgo
    $consulta = $conexion->prepare(
        "DELETE FROM riesgos WHERE id = ?"
    );
    $consulta->execute([$id]);

    if ($consulta->rowCount() === 0) {
        throw new RuntimeException('El riesgo no existe.');
    }

    registrarAuditoria($conexion, 'DELETE', 'riesgos', 'Riesgo eliminado (ID ' . (int)$id . ').');

    $conexion->commit();

    header('Location: index.php?mensaje=' .
        urlencode('Riesgo eliminado correctamente.'));
    exit;

} catch (Throwable $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    error_log('Error al eliminar riesgo: ' . $e->getMessage());

    header('Location: index.php?error=' .
        urlencode('No se pudo eliminar. Comprueba si tiene controles relacionados.'));
    exit;
}
