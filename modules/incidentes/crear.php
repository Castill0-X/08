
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

$titulo = '';
$descripcion = '';
$activo_id = '';
$usuario_id = '';
$severidad = 'media';
$estado = 'abierto';

$severidades = ['baja', 'media', 'alta', 'critica'];
$estados = ['abierto', 'en_revision', 'resuelto', 'cerrado'];

$activos = $conexion->query(
    "SELECT id, nombre FROM activos
     WHERE estado = 'activo'
     ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$usuarios = $conexion->query(
    "SELECT id, nombre, correo FROM usuarios
     WHERE estado = 'activo'
     ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errores[] = 'La sesión del formulario ha expirado. Recarga la página.';
    }

    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $activo_id = (int)($_POST['activo_id'] ?? 0);
    $usuario_id = (int)($_POST['usuario_id'] ?? 0);
    $severidad = $_POST['severidad'] ?? '';
    $estado = $_POST['estado'] ?? '';

    if ($titulo === '' || mb_strlen($titulo) > 150) {
        $errores[] = 'El título es obligatorio y no puede superar 150 caracteres.';
    }

    if ($descripcion === '') {
        $errores[] = 'La descripción es obligatoria.';
    }

    if (!in_array($severidad, $severidades, true)) {
        $errores[] = 'La severidad seleccionada no es válida.';
    }

    if (!in_array($estado, $estados, true)) {
        $errores[] = 'El estado seleccionado no es válido.';
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM activos WHERE id = ? AND estado = 'activo'"
    );
    $stmt->execute([$activo_id]);

    if (!$stmt->fetchColumn()) {
        $errores[] = 'Debes seleccionar un activo activo válido.';
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM usuarios WHERE id = ? AND estado = 'activo'"
    );
    $stmt->execute([$usuario_id]);

    if (!$stmt->fetchColumn()) {
        $errores[] = 'Debes seleccionar un usuario activo válido.';
    }

    if (empty($errores)) {

        $sql = "INSERT INTO incidentes
                (activo_id, usuario_id, titulo, descripcion, severidad, estado)
                VALUES
                (:activo_id, :usuario_id, :titulo, :descripcion, :severidad, :estado)";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            'activo_id' => $activo_id,
            'usuario_id' => $usuario_id,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'severidad' => $severidad,
            'estado' => $estado
        ]);

        registrarAuditoria($conexion, 'CREATE', 'incidentes', 'Incidente creado: ' . $titulo . ' (ID ' . (int)$conexion->lastInsertId() . ').');
        header('Location: index.php?mensaje=creado');
        exit;
    }
}

$pageTitle = 'Registrar Incidente';
$currentPage = 'incidentes';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<link rel="stylesheet" href="../../assets/css/incidentes.css">

<main class="main-content">

    <div class="incidentes-header">
        <div>
            <h1>Registrar incidente</h1>
            <p>Completa los datos para registrar un nuevo incidente de seguridad.</p>
        </div>

        <a href="index.php" class="btn-incidente-secondary">← Volver</a>
    </div>

    <?php if ($errores): ?>
        <div class="incidente-alert incidente-alert-error">
            <strong>Revisa los siguientes errores:</strong>
            <ul>
                <?php foreach ($errores as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="incidentes-form-panel">

        <div class="form-panel-heading">
            <h2>Información del incidente</h2>
            <p>Los campos marcados con * son obligatorios.</p>
        </div>

        <form method="POST" class="incidentes-form">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="titulo">Título del incidente *</label>
                    <input
                        type="text"
                        id="titulo"
                        name="titulo"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($titulo) ?>"
                        placeholder="Ej. Acceso no autorizado a un sistema"
                    >
                </div>

                <div class="form-group">
                    <label for="activo_id">Activo relacionado *</label>
                    <select id="activo_id" name="activo_id" required>
                        <option value="">Seleccionar activo</option>

                        <?php foreach ($activos as $activo): ?>
                            <option
                                value="<?= (int)$activo['id'] ?>"
                                <?= (string)$activo_id === (string)$activo['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($activo['nombre']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="usuario_id">Usuario reportante *</label>
                    <select id="usuario_id" name="usuario_id" required>
                        <option value="">Seleccionar usuario</option>

                        <?php foreach ($usuarios as $usuario): ?>
                            <option
                                value="<?= (int)$usuario['id'] ?>"
                                <?= (string)$usuario_id === (string)$usuario['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($usuario['nombre']) ?>
                                (<?= htmlspecialchars($usuario['correo']) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="severidad">Severidad *</label>
                    <select id="severidad" name="severidad" required>
                        <option value="baja" <?= $severidad === 'baja' ? 'selected' : '' ?>>Baja</option>
                        <option value="media" <?= $severidad === 'media' ? 'selected' : '' ?>>Media</option>
                        <option value="alta" <?= $severidad === 'alta' ? 'selected' : '' ?>>Alta</option>
                        <option value="critica" <?= $severidad === 'critica' ? 'selected' : '' ?>>Crítica</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="estado">Estado *</label>
                    <select id="estado" name="estado" required>
                        <option value="abierto" <?= $estado === 'abierto' ? 'selected' : '' ?>>Abierto</option>
                        <option value="en_revision" <?= $estado === 'en_revision' ? 'selected' : '' ?>>En revisión</option>
                        <option value="resuelto" <?= $estado === 'resuelto' ? 'selected' : '' ?>>Resuelto</option>
                        <option value="cerrado" <?= $estado === 'cerrado' ? 'selected' : '' ?>>Cerrado</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="descripcion">Descripción del incidente *</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="6"
                        required
                        placeholder="Describe qué ocurrió, cuándo se detectó y qué consecuencias podría tener..."
                    ><?= htmlspecialchars($descripcion) ?></textarea>
                </div>

            </div>

            <?php if (empty($activos)): ?>
                <p class="form-warning">No existen activos activos disponibles para asociar.</p>
            <?php endif; ?>

            <?php if (empty($usuarios)): ?>
                <p class="form-warning">No existen usuarios activos disponibles para asociar.</p>
            <?php endif; ?>

            <div class="form-actions">
                <a href="index.php" class="btn-incidente-secondary">Cancelar</a>

                <button
                    type="submit"
                    class="btn-incidente-primary"
                    <?= empty($activos) || empty($usuarios) ? 'disabled' : '' ?>
                >
                    Registrar incidente
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
