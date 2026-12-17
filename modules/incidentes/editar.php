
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

$stmt = $conexion->prepare("SELECT * FROM incidentes WHERE id = ?");
$stmt->execute([$id]);
$incidente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$incidente) {
    header('Location: index.php');
    exit;
}

$errores = [];

$activos = $conexion->query(
    "SELECT id, nombre FROM activos ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$usuarios = $conexion->query(
    "SELECT id, nombre, correo FROM usuarios ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$titulo = $incidente['titulo'];
$descripcion = $incidente['descripcion'];
$activo_id = $incidente['activo_id'];
$usuario_id = $incidente['usuario_id'];
$severidad = $incidente['severidad'];
$estado = $incidente['estado'] ?? 'abierto';

$severidades = ['baja', 'media', 'alta', 'critica'];
$estados = ['abierto', 'en_revision', 'resuelto', 'cerrado'];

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

    $stmt = $conexion->prepare("SELECT COUNT(*) FROM activos WHERE id = ?");
    $stmt->execute([$activo_id]);

    if (!$stmt->fetchColumn()) {
        $errores[] = 'El activo seleccionado no existe.';
    }

    $stmt = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);

    if (!$stmt->fetchColumn()) {
        $errores[] = 'El usuario seleccionado no existe.';
    }

    if (empty($errores)) {

        $sql = "UPDATE incidentes SET
                    activo_id = :activo_id,
                    usuario_id = :usuario_id,
                    titulo = :titulo,
                    descripcion = :descripcion,
                    severidad = :severidad,
                    estado = :estado
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            'activo_id' => $activo_id,
            'usuario_id' => $usuario_id,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'severidad' => $severidad,
            'estado' => $estado,
            'id' => $id
        ]);

        registrarAuditoria($conexion, 'UPDATE', 'incidentes', 'Incidente actualizado: ' . $titulo . ' (ID ' . (int)$id . ').');
        header('Location: index.php?mensaje=actualizado');
        exit;
    }
}

$pageTitle = 'Editar Incidente';
$currentPage = 'incidentes';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<link rel="stylesheet" href="../../assets/css/incidentes.css">

<main class="main-content">

    <div class="incidentes-header">
        <div>
            <h1>Editar incidente #<?= (int)$id ?></h1>
            <p>Modifica la información y el seguimiento del incidente.</p>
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
            <p>Actualiza los campos que necesites modificar.</p>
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
                    >
                </div>

                <div class="form-group">
                    <label for="activo_id">Activo relacionado *</label>
                    <select id="activo_id" name="activo_id" required>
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
                    ><?= htmlspecialchars($descripcion) ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <a href="index.php" class="btn-incidente-secondary">Cancelar</a>
                <button type="submit" class="btn-incidente-primary">
                    Guardar cambios
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
