
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

$pageTitle = 'Registrar activo';
$currentPage = 'activos';
$extraCss = ['activos.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$categorias = $conexion->query(
    "SELECT id, nombre FROM categorias_activos ORDER BY nombre"
)->fetchAll();

$errores = [];

$nombre = '';
$descripcion = '';
$responsable = '';
$categoriaId = '';
$clasificacion = 'interna';
$criticidad = 'media';
$estado = 'activo';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errores[] = 'La solicitud no es válida. Actualiza la página.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $responsable = trim($_POST['responsable'] ?? '');
    $categoriaId = $_POST['categoria_id'] ?? '';
    $clasificacion = $_POST['clasificacion'] ?? '';
    $criticidad = $_POST['criticidad'] ?? '';
    $estado = $_POST['estado'] ?? '';

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'El nombre es obligatorio y no debe superar 150 caracteres.';
    }

    if ($responsable === '' || mb_strlen($responsable) > 120) {
        $errores[] = 'El responsable es obligatorio y no debe superar 120 caracteres.';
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

    $clasificaciones = [
        'publica', 'interna', 'confidencial', 'restringida'
    ];

    $criticidades = ['baja', 'media', 'alta', 'critica'];
    $estados = ['activo', 'inactivo'];

    if (!in_array($clasificacion, $clasificaciones, true)) {
        $errores[] = 'Clasificación no válida.';
    }

    if (!in_array($criticidad, $criticidades, true)) {
        $errores[] = 'Criticidad no válida.';
    }

    if (!in_array($estado, $estados, true)) {
        $errores[] = 'Estado no válido.';
    }

    if (mb_strlen($descripcion) > 10000) {
        $errores[] = 'La descripción es demasiado extensa.';
    }

    if (empty($errores)) {

        $sql = "
            INSERT INTO activos
            (categoria_id, nombre, descripcion, responsable,
             clasificacion, criticidad, estado)
            VALUES
            (:categoria, :nombre, :descripcion, :responsable,
             :clasificacion, :criticidad, :estado)
        ";

        $consulta = $conexion->prepare($sql);

        $consulta->execute([
            ':categoria' => (int)$categoriaId,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion !== '' ? $descripcion : null,
            ':responsable' => $responsable,
            ':clasificacion' => $clasificacion,
            ':criticidad' => $criticidad,
            ':estado' => $estado
        ]);

        registrarAuditoria($conexion, 'CREATE', 'activos', 'Activo creado: ' . $nombre . ' (ID ' . (int)$conexion->lastInsertId() . ').');
        header('Location: index.php?mensaje=' . urlencode('Activo registrado correctamente.'));
        exit;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="module-intro">
        <div>
            <span class="eyebrow">INVENTARIO DE INFORMACIÓN</span>
            <h2>Registrar activo</h2>
            <p>Completa los datos del nuevo activo de información.</p>
        </div>

        <a href="index.php" class="btn-clear">
            Volver al inventario
        </a>
    </section>

    <section class="asset-form-panel">

        <div class="asset-panel-heading">
            <div>
                <h3>Información del activo</h3>
                <p>Los campos marcados con * son obligatorios.</p>
            </div>
        </div>

        <?php if (!empty($errores)): ?>
            <div class="alert-error">
                <strong>No se pudo registrar el activo:</strong>

                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (empty($categorias)): ?>
            <div class="alert-error">
                No existen categorías registradas. Debes crear una categoría antes de registrar activos.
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
                        value="<?= h($nombre) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="categoria_id">Categoría *</label>

                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccionar categoría</option>

                        <?php foreach ($categorias as $categoria): ?>
                            <option
                                value="<?= (int)$categoria['id'] ?>"
                                <?= (string)$categoriaId === (string)$categoria['id'] ? 'selected' : '' ?>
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
                        placeholder="Describe el activo de información..."
                    ><?= h($descripcion) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="responsable">Responsable *</label>
                    <input
                        type="text"
                        id="responsable"
                        name="responsable"
                        maxlength="120"
                        value="<?= h($responsable) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="clasificacion">Clasificación *</label>

                    <select id="clasificacion" name="clasificacion" required>
                        <option value="publica" <?= $clasificacion === 'publica' ? 'selected' : '' ?>>Pública</option>
                        <option value="interna" <?= $clasificacion === 'interna' ? 'selected' : '' ?>>Interna</option>
                        <option value="confidencial" <?= $clasificacion === 'confidencial' ? 'selected' : '' ?>>Confidencial</option>
                        <option value="restringida" <?= $clasificacion === 'restringida' ? 'selected' : '' ?>>Restringida</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="criticidad">Criticidad *</label>

                    <select id="criticidad" name="criticidad" required>
                        <option value="baja" <?= $criticidad === 'baja' ? 'selected' : '' ?>>Baja</option>
                        <option value="media" <?= $criticidad === 'media' ? 'selected' : '' ?>>Media</option>
                        <option value="alta" <?= $criticidad === 'alta' ? 'selected' : '' ?>>Alta</option>
                        <option value="critica" <?= $criticidad === 'critica' ? 'selected' : '' ?>>Crítica</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="estado">Estado *</label>

                    <select id="estado" name="estado" required>
                        <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>

            </div>

            <div class="form-actions">
                <a href="index.php" class="btn-clear">Cancelar</a>

                <button
                    type="submit"
                    class="btn-primary"
                    <?= empty($categorias) ? 'disabled' : '' ?>
                >
                    Guardar activo
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
