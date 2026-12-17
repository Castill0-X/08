
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auditoria.php';

$pageTitle = 'Editar riesgo';
$currentPage = 'riesgos';
$extraCss = ['riesgos.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function calcularNivel(int $probabilidad, int $impacto): string
{
    $puntaje = $probabilidad * $impacto;

    if ($puntaje <= 4) return 'bajo';
    if ($puntaje <= 9) return 'medio';
    if ($puntaje <= 16) return 'alto';

    return 'critico';
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$consulta = $conexion->prepare("SELECT * FROM riesgos WHERE id = ?");
$consulta->execute([$id]);
$riesgo = $consulta->fetch();

if (!$riesgo) {
    header('Location: index.php');
    exit;
}

$activos = $conexion->query(
    "SELECT id, nombre FROM activos
     WHERE estado = 'activo'
     ORDER BY nombre"
)->fetchAll();

$consultaRelacion = $conexion->prepare(
    "SELECT activo_id FROM activo_riesgo WHERE riesgo_id = ?"
);
$consultaRelacion->execute([$id]);

$activosSeleccionados = array_map(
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

    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $probabilidad = $_POST['probabilidad'] ?? '';
    $impacto = $_POST['impacto'] ?? '';
    $tratamiento = trim($_POST['tratamiento'] ?? '');
    $estado = $_POST['estado'] ?? '';
    $activosSeleccionados = $_POST['activos'] ?? [];

    if ($nombre === '' || mb_strlen($nombre) > 150) {
        $errores[] = 'Nombre obligatorio, máximo 150 caracteres.';
    }

    if (mb_strlen($descripcion) > 10000) {
        $errores[] = 'La descripción es demasiado extensa.';
    }

    if (mb_strlen($tratamiento) > 255) {
        $errores[] = 'El tratamiento no debe superar 255 caracteres.';
    }

    if (!filter_var($probabilidad, FILTER_VALIDATE_INT) ||
        (int)$probabilidad < 1 || (int)$probabilidad > 5) {
        $errores[] = 'Probabilidad no válida.';
    }

    if (!filter_var($impacto, FILTER_VALIDATE_INT) ||
        (int)$impacto < 1 || (int)$impacto > 5) {
        $errores[] = 'Impacto no válido.';
    }

    $estadosValidos = [
        'identificado',
        'en_tratamiento',
        'mitigado',
        'aceptado'
    ];

    if (!in_array($estado, $estadosValidos, true)) {
        $errores[] = 'Estado no válido.';
    }

    if (!is_array($activosSeleccionados)) {
        $errores[] = 'La selección de activos no es válida.';
        $activosSeleccionados = [];
    }

    $activosSeleccionados = array_values(array_unique(
        array_filter(
            $activosSeleccionados,
            fn($activoId) =>
                filter_var($activoId, FILTER_VALIDATE_INT) &&
                (int)$activoId > 0
        )
    ));

    if (!$errores && $activosSeleccionados) {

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

        $nivel = calcularNivel((int)$probabilidad, (int)$impacto);

        try {

            $conexion->beginTransaction();

            $actualizar = $conexion->prepare("
                UPDATE riesgos
                SET nombre = :nombre,
                    descripcion = :descripcion,
                    probabilidad = :probabilidad,
                    impacto = :impacto,
                    nivel = :nivel,
                    tratamiento = :tratamiento,
                    estado = :estado
                WHERE id = :id
            ");

            $actualizar->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion !== '' ? $descripcion : null,
                ':probabilidad' => (int)$probabilidad,
                ':impacto' => (int)$impacto,
                ':nivel' => $nivel,
                ':tratamiento' => $tratamiento !== '' ? $tratamiento : null,
                ':estado' => $estado,
                ':id' => $id
            ]);

            $eliminarRelaciones = $conexion->prepare(
                "DELETE FROM activo_riesgo WHERE riesgo_id = ?"
            );
            $eliminarRelaciones->execute([$id]);

            if ($activosSeleccionados) {

                $insertarRelacion = $conexion->prepare(
                    "INSERT INTO activo_riesgo (activo_id, riesgo_id)
                     VALUES (?, ?)"
                );

                foreach ($activosSeleccionados as $activoId) {
                    $insertarRelacion->execute([
                        (int)$activoId,
                        $id
                    ]);
                }
            }

            $conexion->commit();

            registrarAuditoria($conexion, 'UPDATE', 'riesgos', 'Riesgo actualizado: ' . $nombre . ' (ID ' . (int)$id . ').');
            header('Location: index.php?mensaje=' .
                urlencode('Riesgo actualizado correctamente.'));
            exit;

        } catch (Throwable $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            error_log('Error al actualizar riesgo: ' . $e->getMessage());

            $errores[] = 'No fue posible actualizar el riesgo.';
        }
    }

    $riesgo = array_merge($riesgo, [
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'probabilidad' => $probabilidad,
        'impacto' => $impacto,
        'tratamiento' => $tratamiento,
        'estado' => $estado
    ]);

    $activosSeleccionados = array_map(
        'strval',
        $activosSeleccionados
    );
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="risk-intro">
        <div>
            <span class="eyebrow">SEGURIDAD DE LA INFORMACIÓN</span>
            <h2>Editar riesgo #<?= (int)$id ?></h2>
            <p>Actualiza la evaluación y los datos del riesgo.</p>
        </div>

        <a href="index.php" class="risk-btn-clear">Volver al listado</a>
    </section>

    <section class="risk-form-panel">

        <div class="risk-panel-heading">
            <div>
                <h3>Información del riesgo</h3>
                <p>Modifica los campos necesarios.</p>
            </div>
        </div>

        <?php if ($errores): ?>
            <div class="risk-alert-error">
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
                    <input type="text" id="nombre" name="nombre"
                           maxlength="150"
                           value="<?= h($riesgo['nombre']) ?>" required>
                </div>

                <div class="risk-form-group full-width">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion"
                              rows="4" maxlength="10000"><?= h($riesgo['descripcion']) ?></textarea>
                </div>

                <div class="risk-form-group">
                    <label for="probabilidad">Probabilidad *</label>
                    <select id="probabilidad" name="probabilidad" required>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>"
                                <?= (int)$riesgo['probabilidad'] === $i ? 'selected' : '' ?>>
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
                                <?= (int)$riesgo['impacto'] === $i ? 'selected' : '' ?>>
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
                        <?php foreach ($activos as $activo): ?>
                            <label class="risk-checkbox">
                                <input type="checkbox"
                                       name="activos[]"
                                       value="<?= (int)$activo['id'] ?>"
                                    <?= in_array((string)$activo['id'], $activosSeleccionados, true) ? 'checked' : '' ?>>
                                <span><?= h($activo['nombre']) ?></span>
                            </label>
                        <?php endforeach; ?>

                        <?php if (!$activos): ?>
                            <p>No hay activos activos disponibles.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="risk-form-group full-width">
                    <label for="tratamiento">Tratamiento</label>
                    <textarea id="tratamiento" name="tratamiento"
                              rows="3" maxlength="255"><?= h($riesgo['tratamiento']) ?></textarea>
                </div>

                <div class="risk-form-group">
                    <label for="estado">Estado *</label>
                    <select id="estado" name="estado" required>
                        <?php foreach ([
                            'identificado' => 'Identificado',
                            'en_tratamiento' => 'En tratamiento',
                            'mitigado' => 'Mitigado',
                            'aceptado' => 'Aceptado'
                        ] as $valor => $etiqueta): ?>
                            <option value="<?= h($valor) ?>"
                                <?= $riesgo['estado'] === $valor ? 'selected' : '' ?>>
                                <?= h($etiqueta) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="risk-form-group">
                    <label>Nivel calculado</label>
                    <div class="risk-calculation" id="nivel-preview"></div>
                </div>

            </div>

            <div class="risk-form-actions">
                <a href="index.php" class="risk-btn-clear">Cancelar</a>
                <button type="submit" class="risk-btn-primary">
                    Guardar cambios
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
