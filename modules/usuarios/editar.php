
<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $conexion->prepare(
    "SELECT * FROM usuarios WHERE id = ?"
);
$stmt->execute([$id]);

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header('Location: index.php');
    exit;
}

$roles = $conexion->query(
    "SELECT id, nombre FROM roles ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$errores = [];

$nombre = $usuario['nombre'];
$correo = $usuario['correo'];
$rol_id = $usuario['rol_id'];
$estado = $usuario['estado'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errores[] = 'Token de seguridad inválido.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol_id = (int)($_POST['rol_id'] ?? 0);
    $estado = $_POST['estado'] ?? '';

    if ($nombre === '' || mb_strlen($nombre) > 120) {
        $errores[] = 'El nombre es obligatorio y admite hasta 120 caracteres.';
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }

    if (!in_array($estado, ['activo', 'inactivo'], true)) {
        $errores[] = 'El estado seleccionado no es válido.';
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM usuarios
         WHERE correo = ? AND id <> ?"
    );
    $stmt->execute([$correo, $id]);

    if ($stmt->fetchColumn()) {
        $errores[] = 'Ese correo ya está registrado por otro usuario.';
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM roles WHERE id = ?"
    );
    $stmt->execute([$rol_id]);

    if (!$stmt->fetchColumn()) {
        $errores[] = 'Selecciona un rol válido.';
    }

    if (empty($errores)) {

        if ($password !== '') {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "UPDATE usuarios SET
                        nombre = ?,
                        correo = ?,
                        rol_id = ?,
                        estado = ?,
                        password_hash = ?
                    WHERE id = ?";

            $stmt = $conexion->prepare($sql);

            $stmt->execute([
                $nombre,
                $correo,
                $rol_id,
                $estado,
                $hash,
                $id
            ]);

        } else {

            $sql = "UPDATE usuarios SET
                        nombre = ?,
                        correo = ?,
                        rol_id = ?,
                        estado = ?
                    WHERE id = ?";

            $stmt = $conexion->prepare($sql);

            $stmt->execute([
                $nombre,
                $correo,
                $rol_id,
                $estado,
                $id
            ]);
        }

        registrarAuditoria($conexion, 'UPDATE', 'usuarios', 'Usuario actualizado: ' . $nombre . ' (' . $correo . ', ID ' . (int)$id . ').');
        header('Location: index.php?mensaje=actualizado');
        exit;
    }
}

$pageTitle = 'Editar Usuario';
$currentPage = 'usuarios';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<link rel="stylesheet" href="../../assets/css/usuarios.css">

<main class="main-content">

    <div class="usuarios-header">
        <div>
            <h1>Editar usuario #<?= (int)$id ?></h1>
            <p>Actualiza los datos de la cuenta.</p>
        </div>

        <a href="index.php" class="btn-usuario-secondary">← Volver</a>
    </div>

    <?php if ($errores): ?>
        <div class="usuario-alert error">
            <strong>Revisa los siguientes errores:</strong>
            <ul>
                <?php foreach ($errores as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="usuarios-form-panel">

        <div class="usuarios-form-heading">
            <h2>Información del usuario</h2>
            <p>Deja la contraseña vacía si no deseas modificarla.</p>
        </div>

        <form method="POST" class="usuarios-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <div class="usuarios-form-grid">

                <div class="usuario-form-group">
                    <label for="nombre">Nombre completo *</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="120"
                        required
                        value="<?= htmlspecialchars($nombre) ?>"
                    >
                </div>

                <div class="usuario-form-group">
                    <label for="correo">Correo electrónico *</label>
                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($correo) ?>"
                    >
                </div>

                <div class="usuario-form-group">
                    <label for="password">Nueva contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Dejar vacío para conservar la actual"
                    >
                </div>

                <div class="usuario-form-group">
                    <label for="rol_id">Rol *</label>
                    <select id="rol_id" name="rol_id" required>
                        <?php foreach ($roles as $rol): ?>
                            <option
                                value="<?= (int)$rol['id'] ?>"
                                <?= (string)$rol_id === (string)$rol['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($rol['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="usuario-form-group">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>

            </div>

            <div class="usuarios-form-actions">
                <a href="index.php" class="btn-usuario-secondary">Cancelar</a>

                <button type="submit" class="btn-usuario-primary">
                    Guardar cambios
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
