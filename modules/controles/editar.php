
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

$pageTitle = 'Editar control';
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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$consulta = $conexion->prepare(
    "SELECT * FROM controles WHERE id = ?"
);
$consulta->execute([$id]);
$control = $consulta->fetch();

if (!$control) {
    header('Location: index.php');
    exit;
}

$riesgos = $conexion->query(
    "SELECT id, nombre, nivel, estado
     FROM riesgos
     ORDER BY nombre"
)->fetchAll();

$consultaRelacion = $conexion->prepare(
    "SELECT riesgo_id FROM riesgo_control WHERE control_id = ?"
);
$consultaRelacion->execute([$id]);

$riesgosSeleccionados = array_map(
    'strval',
    $consultaRelacion->fetchAll(PDO::FETCH_COLUMN)
);

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errores[] = 'La solicitud no es válida.';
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
        $errores[] = 'Nombre obligatorio, máximo 150 caracteres.';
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
            fn($riesgoId) =>
                filter_var($riesgoId, FILTER_VALIDATE_INT) &&
                (int)$riesgoId > 0
        )
    ));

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

            $actualizar = $conexion->prepare("
                UPDATE controles
                SET codigo_nist = :codigo,
                    nombre = :nombre,
                    descripcion = :descripcion,
                    estado = :estado
                WHERE id = :id
            ");

            $actualizar->execute([
                ':codigo' => $codigoNist !== '' ? $codigoNist : null,
                ':nombre' => $nombre,
                ':descripcion' => $descripcion !== '' ? $descripcion : null,
                ':estado' => $estado,
                ':id' => $id
            ]);

            // Actualizar relaciones
            $eliminarRelaciones = $conexion->prepare(
                "DELETE FROM riesgo_control WHERE control_id = ?"
            );
            $eliminarRelaciones->execute([$id]);

            if ($riesgosSeleccionados) {

                $insertarRelacion = $conexion->prepare("
                    INSERT INTO riesgo_control
                    (riesgo_id, control_id)
                    VALUES (?, ?)
                ");

                foreach ($riesgosSeleccionados as $riesgoId) {
                    $insertarRelacion->execute([
                        (int)$riesgoId,
                        $id
                    ]);
                }
            }

            $conexion->commit();

            registrarAuditoria($conexion, 'UPDATE', 'controles', 'Control actualizado: ' . $nombre . ' (ID ' . (int)$id . ').');
            header('Location: index.php?mensaje=' .
                urlencode('Control actualizado correctamente.'));
            exit;

        } catch (Throwable $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            error_log('Error al actualizar control: ' . $e->getMessage());

            $errores[] = 'No fue posible actualizar el control.';
        }
    }

    $control = array_merge($control, [
        'codigo_nist' => $codigoNist,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'estado' => $estado
    ]);

    $riesgosSeleccionados = array_map(
        'strval',
        $riesgosSeleccionados
    );
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="control-intro">
        <div>
            <span class="eyebrow">SEGURIDAD DE LA INFORMACIÓN</span>
            <h2>Editar control #<?= (int)$id ?></h2>
            <p>Actualiza la información y el seguimiento del control.</p>
        </div>

        <a href="index.php" class="control-btn-clear">
            Volver al listado
        </a>
    </section>

    <section class="control-form-panel">

        <div class="control-panel-heading">
            <div>
                <h3>Información del control</h3>
                <p>Modifica los campos que correspondan.</p>
            </div>
        </div>

        <?php if ($errores): ?>
            <div class="control-alert-error">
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
                        value="<?= h($control['codigo_nist']) ?>"
                    >
                </div>

                <div class="control-form-group">
                    <label for="nombre">Nombre del control *</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="150"
                        value="<?= h($control['nombre']) ?>"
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
                    ><?= h($control['descripcion']) ?></textarea>
                </div>

                <div class="control-form-group">
                    <label for="estado">Estado *</label>
                    <select id="estado" name="estado" required>
                        <?php foreach ($estadosValidos as $valor): ?>
                            <option
                                value="<?= h($valor) ?>"
                                <?= $control['estado'] === $valor ? 'selected' : '' ?>
                            >
                                <?= ucfirst($valor) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="control-form-group full-width">
                    <label>Riesgos relacionados</label>

                    <div class="control-risks-select">

                        <?php foreach ($riesgos as $riesgo): ?>
                            <label class="control-checkbox">
                                <input
                                    type="checkbox"
                                    name="riesgos[]"
                                    value="<?= (int)$riesgo['id'] ?>"
                                    <?= in_array((string)$riesgo['id'], $riesgosSeleccionados, true) ? 'checked' : '' ?>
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

                        <?php if (!$riesgos): ?>
                            <p>No hay riesgos registrados.</p>
                        <?php endif; ?>

                    </div>
                </div>

            </div>

            <div class="control-form-actions">
                <a href="index.php" class="control-btn-clear">Cancelar</a>

                <button type="submit" class="control-btn-primary">
                    Guardar cambios
                </button>
            </div>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
