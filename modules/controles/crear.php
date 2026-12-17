
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

$pageTitle = 'Registrar control';
$currentPage = 'controles';
$extraCss = ['controles.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$estadosValidos = [
    'pendiente',
    'implementado',
    'verificado',
    'parcial'
];

$riesgos = $conexion->query(
    "SELECT id, nombre, nivel, estado
     FROM riesgos
     ORDER BY nombre"
)->fetchAll();

$errores = [];

$codigoNist = '';
$nombre = '';
$descripcion = '';
$estado = 'pendiente';
$riesgosSeleccionados = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errores[] = 'La solicitud no es válida. Actualiza la página.';
    }

    $codigoNist = trim($_POST['codigo_nist'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $estado = $_POST['estado'] ?? '';

    $riesgosSeleccionados = $_POST['riesgos'] ?? [];

    if ($codigoNist !== '' && mb_strlen($codigoNist) > 30) {
        $errores[] = 'El código NIST no debe superar 30 caracteres.';
    }

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'El nombre es obligatorio y no debe superar 150 caracteres.';
    }

    if (mb_strlen($descripcion) > 10000) {
        $errores[] = 'La descripción es demasiado extensa.';
    }

    if (!in_array($estado, $estadosValidos, true)) {
        $errores[] = 'El estado seleccionado no es válido.';
    }

    if (!is_array($riesgosSeleccionados)) {
        $errores[] = 'La selección de riesgos no es válida.';
        $riesgosSeleccionados = [];
    }

    $riesgosSeleccionados = array_values(array_unique(
        array_filter(
            $riesgosSeleccionados,
            fn($id) => filter_var($id, FILTER_VALIDATE_INT) && (int)$id > 0
        )
    ));

    // Validar que los riesgos seleccionados existan
    if (!$errores && $riesgosSeleccionados) {

        $marcadores = implode(
            ',',
            array_fill(0, count($riesgosSeleccionados), '?')
        );

        $verificar = $conexion->prepare(
            "SELECT COUNT(*) FROM riesgos WHERE id IN ($marcadores)"
        );

        $verificar->execute($riesgosSeleccionados);

        if ((int)$verificar->fetchColumn() !== count($riesgosSeleccionados)) {
            $errores[] = 'Uno o más riesgos seleccionados no existen.';
        }
    }

    if (empty($errores)) {

        try {

            $conexion->beginTransaction();

            $consulta = $conexion->prepare("
                INSERT INTO controles
                (codigo_nist, nombre, descripcion, estado)
                VALUES
                (:codigo, :nombre, :descripcion, :estado)
            ");

            $consulta->execute([
                ':codigo' => $codigoNist !== '' ? $codigoNist : null,
                ':nombre' => $nombre,
                ':descripcion' => $descripcion !== '' ? $descripcion : null,
                ':estado' => $estado
            ]);

            $controlId = (int)$conexion->lastInsertId();

            if ($riesgosSeleccionados) {

                $relacion = $conexion->prepare("
                    INSERT INTO riesgo_control
                    (riesgo_id, control_id)
                    VALUES
                    (:riesgo_id, :control_id)
                ");

                foreach ($riesgosSeleccionados as $riesgoId) {
                    $relacion->execute([
                        ':riesgo_id' => (int)$riesgoId,
                        ':control_id' => $controlId
                    ]);
                }
            }

            $conexion->commit();

            registrarAuditoria($conexion, 'CREATE', 'controles', 'Control creado: ' . $nombre . ' (ID ' . (int)$controlId . ').');
            header('Location: index.php?mensaje=' .
                urlencode('Control registrado correctamente.'));
            exit;

        } catch (Throwable $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            error_log('Error al registrar control: ' . $e->getMessage());

            $errores[] = 'No fue posible registrar el control. Revisa los datos e inténtalo nuevamente.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="control-intro">
        <div>
            <span class="eyebrow">SEGURIDAD DE LA INFORMACIÓN</span>
            <h2>Registrar control</h2>
            <p>Incorpora un control de seguridad al sistema.</p>
        </div>

        <a href="index.php" class="control-btn-clear">
            Volver al listado
        </a>
    </section>

    <section class="control-form-panel">

        <div class="control-panel-heading">
            <div>
                <h3>Información del control</h3>
                <p>Completa los datos del control de seguridad.</p>
            </div>
        </div>

        <?php if ($errores): ?>
            <div class="control-alert-error">
                <strong>Se encontraron errores:</strong>
                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="control-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['csrf_token']) ?>"
            >

            <div class="control-form-grid">

                <div class="control-form-group">
                    <label for="codigo_nist">Código NIST</label>
                    <input
                        type="text"
                        id="codigo_nist"
                        name="codigo_nist"
                        maxlength="30"
                        placeholder="Ejemplo: AC-2"
                        value="<?= h($codigoNist) ?>"
                    >
                </div>

                <div class="control-form-group">
                    <label for="nombre">Nombre del control *</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="150"
                        value="<?= h($nombre) ?>"
                        required
                    >
                </div>

                <div class="control-form-group full-width">
                    <label for="descripcion">Descripción</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="4"
                        maxlength="10000"
                        placeholder="Describe el objetivo y alcance del control..."
                    ><?= h($descripcion) ?></textarea>
                </div>

                <div class="control-form-group">
                    <label for="estado">Estado *</label>
                    <select id="estado" name="estado" required>
                        <option value="pendiente" <?= $estado === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                        <option value="implementado" <?= $estado === 'implementado' ? 'selected' : '' ?>>Implementado</option>
                        <option value="verificado" <?= $estado === 'verificado' ? 'selected' : '' ?>>Verificado</option>
                        <option value="parcial" <?= $estado === 'parcial' ? 'selected' : '' ?>>Parcial</option>
                    </select>
                </div>

                <div class="control-form-group full-width">
                    <label>Riesgos relacionados</label>

                    <div class="control-risks-select">

                        <?php if ($riesgos): ?>

                            <?php foreach ($riesgos as $riesgo): ?>
                                <label class="control-checkbox">
                                    <input
                                        type="checkbox"
                                        name="riesgos[]"
                                        value="<?= (int)$riesgo['id'] ?>"
                                        <?= in_array((string)$riesgo['id'], array_map('strval', $riesgosSeleccionados), true) ? 'checked' : '' ?>
                                    >

                                    <span>
                                        <strong><?= h($riesgo['nombre']) ?></strong>
                                        <small>
                                            Nivel: <?= h($riesgo['nivel']) ?>
                                            · Estado: <?= h($riesgo['estado']) ?>
                                        </small>
                                    </span>
                                </label>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <p>No hay riesgos registrados para asociar.</p>

                        <?php endif; ?>

                    </div>

                    <small>Puedes seleccionar varios riesgos.</small>
                </div>

            </div>

            <div class="control-form-actions">
                <a href="index.php" class="control-btn-clear">Cancelar</a>

                <button type="submit" class="control-btn-primary">
                    Guardar control
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
