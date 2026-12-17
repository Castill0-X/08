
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

    $consulta = $conexion->prepare(
        "DELETE FROM activos WHERE id = ?"
    );

    $consulta->execute([$id]);

    if ($consulta->rowCount() > 0) {
        $mensaje = 'Activo eliminado correctamente.';
    } else {
        $mensaje = 'No se encontró el activo solicitado.';
    }

} catch (PDOException $e) {

    error_log('Error al eliminar activo: ' . $e->getMessage());

    $mensaje = 'No se pudo eliminar el activo. Puede estar relacionado con otros registros.';
}

if (isset($consulta) && $consulta->rowCount() > 0) {
    registrarAuditoria($conexion, 'DELETE', 'activos', 'Activo eliminado (ID ' . (int)$id . ').');
}
header('Location: index.php?mensaje=' . urlencode($mensaje));
exit;
