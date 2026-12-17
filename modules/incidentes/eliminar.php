
<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    exit('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $conexion->prepare(
        "DELETE FROM incidentes WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    registrarAuditoria($conexion, 'DELETE', 'incidentes', 'Incidente eliminado (ID ' . (int)$id . ').');
    header('Location: index.php?mensaje=eliminado');
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    exit('No fue posible eliminar el incidente. Comprueba las relaciones de la base de datos.');
}
