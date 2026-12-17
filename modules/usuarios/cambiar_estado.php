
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

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: index.php');
    exit;
}

try {

    $stmt = $conexion->prepare(
        "SELECT u.estado, r.nombre AS rol_nombre
         FROM usuarios u
         INNER JOIN roles r ON u.rol_id = r.id
         WHERE u.id = ?"
    );

    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        header('Location: index.php');
        exit;
    }

    if (
        $usuario['estado'] === 'activo' &&
        $usuario['rol_nombre'] === 'Administrador'
    ) {

        $stmt = $conexion->prepare(
            "SELECT COUNT(*)
             FROM usuarios u
             INNER JOIN roles r ON u.rol_id = r.id
             WHERE r.nombre = 'Administrador'
             AND u.estado = 'activo'"
        );

        $stmt->execute();
        $administradoresActivos = (int)$stmt->fetchColumn();

        if ($administradoresActivos <= 1) {
            exit('No puedes desactivar al único administrador activo.');
        }
    }

    $nuevoEstado = $usuario['estado'] === 'activo'
        ? 'inactivo'
        : 'activo';

    $stmt = $conexion->prepare(
        "UPDATE usuarios SET estado = ? WHERE id = ?"
    );

    $stmt->execute([$nuevoEstado, $id]);

    registrarAuditoria($conexion, 'STATUS', 'usuarios', 'Estado de usuario cambiado a ' . $nuevoEstado . ' (ID ' . (int)$id . ').');
    header('Location: index.php?mensaje=estado');
    exit;

} catch (PDOException $e) {

    http_response_code(500);
    exit('No fue posible actualizar el estado del usuario.');
}
