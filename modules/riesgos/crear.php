
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

$pageTitle = 'Registrar riesgo';
$currentPage = 'riesgos';
$extraCss = ['riesgos.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function calcularNivel(int $probabilidad, int $impacto): string
{
    $puntaje = $probabilidad * $impacto;

    if ($puntaje <= 4) {
        return 'bajo';
    }

    if ($puntaje <= 9) {
        return 'medio';
    }

    if ($puntaje <= 16) {
        return 'alto';
    }

    return 'critico';
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$activos = $conexion->query(
    "SELECT id, nombre FROM activos
     WHERE estado = 'activo'
     ORDER BY nombre"
)->fetchAll();

$errores = [];

$nombre = '';
$descripcion = '';
$probabilidad = '1';
$impacto = '1';
$tratamiento = '';
$estado = 'identificado';
$activosSeleccionados = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errores[] = 'La solicitud no es válida. Actualiza la página.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $probabilidad = $_POST['probabilidad'] ?? '';
    $impacto = $_POST['impacto'] ?? '';
    $tratamiento = trim($_POST['tratamiento'] ?? '');
    $estado = $_POST['estado'] ?? '';

    $activosSeleccionados = $_POST['activos'] ?? [];

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'El nombre es obligatorio y no debe superar 150 caracteres.';
    }

    if (mb_strlen($descripcion) > 10000) {
        $errores[] = 'La descripción es demasiado extensa.';
    }

    if (mb_strlen($tratamiento) > 255) {
        $errores[] = 'El tratamiento no debe superar 255 caracteres.';
    }

    if (!filter_var($probabilidad, FILTER_VALIDATE_INT) ||
        (int)$probabilidad < 1 || (int)$probabilidad > 5) {
        $errores[] = 'La probabilidad debe estar entre 1 y 5.';
    }

    if (!filter_var($impacto, FILTER_VALIDATE_INT) ||
        (int)$impacto < 1 || (int)$impacto > 5) {
        $errores[] = 'El impacto debe estar entre 1 y 5.';
    }

    $estadosValidos = [
        'identificado',
        'en_tratamiento',
        'mitigado',
        'aceptado'
    ];

    if (!in_array($estado, $estadosValidos, true)) {
        $errores[] = 'El estado seleccionado no es válido.';
    }

    if (!is_array($activosSeleccionados)) {
        $errores[] = 'La selección de activos no es válida.';
        $activosSeleccionados = [];
    }

    $activosSeleccionados = array_values(array_unique(
        array_filter(
            $activosSeleccionados,
            fn($id) => filter_var($id, FILTER_VALIDATE_INT) && (int)$id > 0
        )
    ));

    // Comprobar que todos los activos existan y estén activos
    if (!$errores && count($activosSeleccionados) > 0) {

        $marcadores = implode(',', array_fill(0, count($activosSeleccionados), '?'));

        $verificar = $conexion->prepare(
            "SELECT COUNT(*) FROM activos
             WHERE estado = 'activo'
             AND id IN ($marcadores)"
        );

        $verificar->execute($activosSeleccionados);

        if ((int)$verificar->fetchColumn() !== count($activosSeleccionados)) {
            $errores[] = 'Uno o más activos seleccionados no existen o están inactivos.';
        }
    }

    if (empty($errores)) {

        $nivel = calcularNivel(
            (int)$probabilidad,
            (int)$impacto
        );

        try {

            $conexion->beginTransaction();

            $sql = "
                INSERT INTO riesgos
                (nombre, descripcion, probabilidad, impacto,
                 nivel, tratamiento, estado)
                VALUES
                (:nombre, :descripcion, :probabilidad, :impacto,
                 :nivel, :tratamiento, :estado)
            ";

            $consulta = $conexion->prepare($sql);

            $consulta->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion !== '' ? $descripcion : null,
                ':probabilidad' => (int)$probabilidad,
                ':impacto' => (int)$impacto,
                ':nivel' => $nivel,
                ':tratamiento' => $tratamiento !== '' ? $tratamiento : null,
                ':estado' => $estado
            ]);

            $riesgoId = (int)$conexion->lastInsertId();

            if ($activosSeleccionados) {

                $relacion = $conexion->prepare(
                    "INSERT INTO activo_riesgo (activo_id, riesgo_id)
                     VALUES (:activo_id, :riesgo_id)"
                );

                foreach ($activosSeleccionados as $activoId) {
                    $relacion->execute([
                        ':activo_id' => (int)$activoId,
                        ':riesgo_id' => $riesgoId
                    ]);
                }
            }

            $conexion->commit();

            registrarAuditoria($conexion, 'CREATE', 'riesgos', 'Riesgo creado: ' . $nombre . ' (ID ' . (int)$riesgoId . ').');
            header('Location: index.php?mensaje=' .
                urlencode('Riesgo registrado correctamente.'));
            exit;

        } catch (Throwable $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            error_log('Error al registrar riesgo: ' . $e->getMessage());

            $errores[] = 'No fue posible registrar el riesgo. Revisa los datos e inténtalo nuevamente.';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="risk-intro">
        <div>
            <span class="eyebrow">SEGURIDAD DE LA INFORMACIÓN</span>
            <h2>Registrar riesgo</h2>
            <p>Identifica y evalúa un nuevo riesgo.</p>
        </div>

        <a href="index.php" class="risk-btn-clear">
            Volver al listado
        </a>
    </section>

    <section class="risk-form-panel">

        <div class="risk-panel-heading">
            <div>
                <h3>Información del riesgo</h3>
                <p>Completa los campos correspondientes.</p>
            </div>
        </div>

        <?php if ($errores): ?>
            <div class="risk-alert-error">
                <strong>Se encontraron errores:</strong>
                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="risk-form">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <div class="risk-form-grid">

                <div class="risk-form-group full-width">
                    <label for="nombre">Nombre del riesgo *</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="150"
                        value="<?= h($nombre) ?>"
                        required
                    >
                </div>

                <div class="risk-form-group full-width">
                    <label for="descripcion">Descripción</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="4"
                        maxlength="10000"
                        placeholder="Describe la amenaza, vulnerabilidad y posible consecuencia..."
                    ><?= h($descripcion) ?></textarea>
                </div>

                <div class="risk-form-group">
                    <label for="probabilidad">Probabilidad *</label>
                    <select id="probabilidad" name="probabilidad" required>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>"
                                <?= (string)$probabilidad === (string)$i ? 'selected' : '' ?>>
                                <?= $i ?> - <?= [
                                    1 => 'Muy baja',
                                    2 => 'Baja',
                                    3 => 'Media',
                                    4 => 'Alta',
                                    5 => 'Muy alta'
                                ][$i] ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="risk-form-group">
                    <label for="impacto">Impacto *</label>
                    <select id="impacto" name="impacto" required>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>"
                                <?= (string)$impacto === (string)$i ? 'selected' : '' ?>>
                                <?= $i ?> - <?= [
                                    1 => 'Insignificante',
                                    2 => 'Menor',
                                    3 => 'Moderado',
                                    4 => 'Mayor',
                                    5 => 'Crítico'
                                ][$i] ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="risk-form-group full-width">
                    <label>Activos relacionados</label>

                    <div class="risk-assets-select">
                        <?php if ($activos): ?>

                            <?php foreach ($activos as $activo): ?>
                                <label class="risk-checkbox">
                                    <input
                                        type="checkbox"
                                        name="activos[]"
                                        value="<?= (int)$activo['id'] ?>"
                                        <?= in_array((string)$activo['id'], array_map('strval', $activosSeleccionados), true) ? 'checked' : '' ?>
                                    >
                                    <span><?= h($activo['nombre']) ?></span>
                                </label>
                            <?php endforeach; ?>

                        <?php else: ?>

                            <p>No hay activos activos registrados. Puedes registrar primero un activo.</p>

                        <?php endif; ?>
                    </div>

                    <small>Puedes seleccionar más de un activo.</small>
                </div>

                <div class="risk-form-group full-width">
                    <label for="tratamiento">Tratamiento del riesgo</label>
                    <textarea
                        id="tratamiento"
                        name="tratamiento"
                        rows="3"
                        maxlength="255"
                        placeholder="Describe cómo se tratará el riesgo..."
                    ><?= h($tratamiento) ?></textarea>
                </div>

                <div class="risk-form-group">
                    <label for="estado">Estado *</label>
                    <select id="estado" name="estado" required>
                        <option value="identificado" <?= $estado === 'identificado' ? 'selected' : '' ?>>Identificado</option>
                        <option value="en_tratamiento" <?= $estado === 'en_tratamiento' ? 'selected' : '' ?>>En tratamiento</option>
                        <option value="mitigado" <?= $estado === 'mitigado' ? 'selected' : '' ?>>Mitigado</option>
                        <option value="aceptado" <?= $estado === 'aceptado' ? 'selected' : '' ?>>Aceptado</option>
                    </select>
                </div>

                <div class="risk-form-group">
                    <label>Nivel calculado</label>
                    <div class="risk-calculation" id="nivel-preview">
                        Se calculará al guardar
                    </div>
                </div>

            </div>

            <div class="risk-form-actions">
                <a href="index.php" class="risk-btn-clear">Cancelar</a>
                <button type="submit" class="risk-btn-primary">
                    Guardar riesgo
                </button>
            </div>

        </form>

    </section>

</main>

<script>
const probabilidad = document.getElementById('probabilidad');
const impacto = document.getElementById('impacto');
const preview = document.getElementById('nivel-preview');

function actualizarNivel() {
    const puntaje = Number(probabilidad.value) * Number(impacto.value);

    let nivel;

    if (puntaje <= 4) nivel = 'Bajo';
    else if (puntaje <= 9) nivel = 'Medio';
    else if (puntaje <= 16) nivel = 'Alto';
    else nivel = 'Crítico';

    preview.textContent = `${puntaje} / 25 - ${nivel}`;
}

probabilidad.addEventListener('change', actualizarNivel);
impacto.addEventListener('change', actualizarNivel);

actualizarNivel();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
