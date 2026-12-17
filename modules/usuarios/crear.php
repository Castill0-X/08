
<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errores = [];

$nombre = '';
$correo = '';
$rol_id = '';
$estado = 'activo';

$roles = $conexion->query(
    "SELECT id, nombre FROM roles ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errores[] = 'Token de seguridad inválido. Recarga la página.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol_id = (int)($_POST['rol_id'] ?? 0);
    $estado = $_POST['estado'] ?? 'activo';

    if ($nombre === '' || mb_strlen($nombre) > 120) {
        $errores[] = 'El nombre es obligatorio y admite hasta 120 caracteres.';
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }

    if ($password === '') {
        $errores[] = 'La contraseña es obligatoria.';
    }

    if (!in_array($estado, ['activo', 'inactivo'], true)) {
        $errores[] = 'El estado seleccionado no es válido.';
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM roles WHERE id = ?"
    );
    $stmt->execute([$rol_id]);

    if (!$stmt->fetchColumn()) {
        $errores[] = 'Selecciona un rol válido.';
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM usuarios WHERE correo = ?"
    );
    $stmt->execute([$correo]);

    if ($stmt->fetchColumn()) {
        $errores[] = 'Ya existe un usuario registrado con ese correo.';
    }

    if (empty($errores)) {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conexion->prepare(
            "INSERT INTO usuarios
            (rol_id, nombre, correo, password_hash, estado)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $rol_id,
            $nombre,
            $correo,
            $hash,
            $estado
        ]);

        registrarAuditoria($conexion, 'CREATE', 'usuarios', 'Usuario creado: ' . $nombre . ' (' . $correo . ', ID ' . (int)$conexion->lastInsertId() . ').');
        header('Location: index.php?mensaje=creado');
        exit;
    }
}

$pageTitle = 'Registrar Usuario';
$currentPage = 'usuarios';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<link rel="stylesheet" href="../../assets/css/usuarios.css">

<main class="main-content">

    <div class="usuarios-header">
        <div>
            <h1>Registrar usuario</h1>
            <p>Crea una nueva cuenta para acceder al sistema.</p>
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
            <h2>Información de la cuenta</h2>
            <p>Completa los datos del nuevo usuario.</p>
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
                    <label for="password">Contraseña *</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                    >
                </div>

                <div class="usuario-form-group">
                    <label for="rol_id">Rol del usuario *</label>
                    <select id="rol_id" name="rol_id" required>
                        <option value="">Seleccionar rol</option>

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
                    Crear usuario
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
