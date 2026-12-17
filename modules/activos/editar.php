
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

$pageTitle = 'Editar activo';
$currentPage = 'activos';
$extraCss = ['activos.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$consulta = $conexion->prepare("SELECT * FROM activos WHERE id = ?");
$consulta->execute([$id]);
$activo = $consulta->fetch();

if (!$activo) {
    header('Location: index.php');
    exit;
}

$categorias = $conexion->query(
    "SELECT id, nombre FROM categorias_activos ORDER BY nombre"
)->fetchAll();

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errores[] = 'La solicitud no es válida.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $responsable = trim($_POST['responsable'] ?? '');
    $categoriaId = $_POST['categoria_id'] ?? '';
    $clasificacion = $_POST['clasificacion'] ?? '';
    $criticidad = $_POST['criticidad'] ?? '';
    $estado = $_POST['estado'] ?? '';

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'Nombre obligatorio, máximo 150 caracteres.';
    }

    if ($responsable === '' || mb_strlen($responsable) > 120) {
        $errores[] = 'Responsable obligatorio, máximo 120 caracteres.';
    }

    if (mb_strlen($descripcion) > 10000) {
        $errores[] = 'La descripción es demasiado extensa.';
    }

    if (
        !filter_var($categoriaId, FILTER_VALIDATE_INT) ||
        (int)$categoriaId < 1
    ) {
        $errores[] = 'Selecciona una categoría válida.';
    } else {
        $verificar = $conexion->prepare(
            "SELECT COUNT(*) FROM categorias_activos WHERE id = ?"
        );
        $verificar->execute([(int)$categoriaId]);

        if (!$verificar->fetchColumn()) {
            $errores[] = 'La categoría seleccionada no existe.';
        }
    }

    if (!in_array($clasificacion, [
        'publica', 'interna', 'confidencial', 'restringida'
    ], true)) {
        $errores[] = 'Clasificación no válida.';
    }

    if (!in_array($criticidad, [
        'baja', 'media', 'alta', 'critica'
    ], true)) {
        $errores[] = 'Criticidad no válida.';
    }

    if (!in_array($estado, ['activo', 'inactivo'], true)) {
        $errores[] = 'Estado no válido.';
    }

    if (empty($errores)) {

        $sql = "
            UPDATE activos
            SET categoria_id = :categoria,
                nombre = :nombre,
                descripcion = :descripcion,
                responsable = :responsable,
                clasificacion = :clasificacion,
                criticidad = :criticidad,
                estado = :estado
            WHERE id = :id
        ";

        $actualizar = $conexion->prepare($sql);

        $actualizar->execute([
            ':categoria' => (int)$categoriaId,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion !== '' ? $descripcion : null,
            ':responsable' => $responsable,
            ':clasificacion' => $clasificacion,
            ':criticidad' => $criticidad,
            ':estado' => $estado,
            ':id' => $id
        ]);

        registrarAuditoria($conexion, 'UPDATE', 'activos', 'Activo actualizado: ' . $nombre . ' (ID ' . (int)$id . ').');
        header('Location: index.php?mensaje=' . urlencode('Activo actualizado correctamente.'));
        exit;
    }

    $activo = array_merge($activo, [
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'responsable' => $responsable,
        'categoria_id' => $categoriaId,
        'clasificacion' => $clasificacion,
        'criticidad' => $criticidad,
        'estado' => $estado
    ]);
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="module-intro">
        <div>
            <span class="eyebrow">INVENTARIO DE INFORMACIÓN</span>
            <h2>Editar activo #<?= (int)$id ?></h2>
            <p>Actualiza la información del activo seleccionado.</p>
        </div>

        <a href="index.php" class="btn-clear">Volver al inventario</a>
    </section>

    <section class="asset-form-panel">

        <div class="asset-panel-heading">
            <div>
                <h3>Información del activo</h3>
                <p>Modifica los campos necesarios.</p>
            </div>
        </div>

        <?php if (!empty($errores)): ?>
            <div class="alert-error">
                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="asset-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="nombre">Nombre del activo *</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="150"
                        value="<?= h($activo['nombre']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="categoria_id">Categoría *</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <?php foreach ($categorias as $categoria): ?>
                            <option
                                value="<?= (int)$categoria['id'] ?>"
                                <?= (string)$activo['categoria_id'] === (string)$categoria['id'] ? 'selected' : '' ?>
                            >
                                <?= h($categoria['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="descripcion">Descripción</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="4"
                        maxlength="10000"
                    ><?= h($activo['descripcion']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="responsable">Responsable *</label>
                    <input
                        type="text"
                        id="responsable"
                        name="responsable"
                        maxlength="120"
                        value="<?= h($activo['responsable']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="clasificacion">Clasificación *</label>
                    <select id="clasificacion" name="clasificacion" required>
                        <?php foreach ([
                            'publica' => 'Pública',
                            'interna' => 'Interna',
                            'confidencial' => 'Confidencial',
                            'restringida' => 'Restringida'
                        ] as $valor => $etiqueta): ?>
                            <option
                                value="<?= h($valor) ?>"
                                <?= $activo['clasificacion'] === $valor ? 'selected' : '' ?>
                            >
                                <?= h($etiqueta) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="criticidad">Criticidad *</label>
                    <select id="criticidad" name="criticidad" required>
                        <?php foreach ([
                            'baja' => 'Baja',
                            'media' => 'Media',
                            'alta' => 'Alta',
                            'critica' => 'Crítica'
                        ] as $valor => $etiqueta): ?>
                            <option
                                value="<?= h($valor) ?>"
                                <?= $activo['criticidad'] === $valor ? 'selected' : '' ?>
                            >
                                <?= h($etiqueta) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="estado">Estado *</label>
                    <select id="estado" name="estado" required>
                        <option value="activo" <?= $activo['estado'] === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $activo['estado'] === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>

            </div>

            <div class="form-actions">
                <a href="index.php" class="btn-clear">Cancelar</a>
                <button type="submit" class="btn-primary">
                    Guardar cambios
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
