
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'Gestión de riesgos';
$currentPage = 'riesgos';
$extraCss = ['riesgos.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// Filtros
$buscar = trim($_GET['buscar'] ?? '');
$nivel = $_GET['nivel'] ?? '';
$estado = $_GET['estado'] ?? '';

$nivelesValidos = ['bajo', 'medio', 'alto', 'critico'];
$estadosValidos = [
    'identificado',
    'en_tratamiento',
    'mitigado',
    'aceptado'
];

$sql = "
    SELECT
        r.*,
        GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ')
            AS activos_relacionados
    FROM riesgos r
    LEFT JOIN activo_riesgo ar ON r.id = ar.riesgo_id
    LEFT JOIN activos a ON ar.activo_id = a.id
    WHERE 1 = 1
";

$parametros = [];

if ($buscar !== '') {
    $sql .= " AND (
        r.nombre LIKE :buscar
        OR r.descripcion LIKE :buscar
        OR r.tratamiento LIKE :buscar
    )";
    $parametros[':buscar'] = "%{$buscar}%";
}

if (in_array($nivel, $nivelesValidos, true)) {
    $sql .= " AND r.nivel = :nivel";
    $parametros[':nivel'] = $nivel;
}

if (in_array($estado, $estadosValidos, true)) {
    $sql .= " AND r.estado = :estado";
    $parametros[':estado'] = $estado;
}

$sql .= "
    GROUP BY r.id
    ORDER BY r.id DESC
";

$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);
$riesgos = $consulta->fetchAll();

// Indicadores
$totalRiesgos = (int)$conexion->query(
    "SELECT COUNT(*) FROM riesgos"
)->fetchColumn();

$totalCriticos = (int)$conexion->query(
    "SELECT COUNT(*) FROM riesgos WHERE nivel = 'critico'"
)->fetchColumn();

$totalEnTratamiento = (int)$conexion->query(
    "SELECT COUNT(*) FROM riesgos WHERE estado = 'en_tratamiento'"
)->fetchColumn();

$totalMitigados = (int)$conexion->query(
    "SELECT COUNT(*) FROM riesgos WHERE estado = 'mitigado'"
)->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="risk-intro">
        <div>
            <span class="eyebrow">SEGURIDAD DE LA INFORMACIÓN</span>
            <h2>Gestión de riesgos</h2>
            <p>
                Identifica, evalúa y administra los riesgos
                asociados a los activos de información.
            </p>
        </div>

        <a href="crear.php" class="risk-btn-primary">
            + Registrar riesgo
        </a>
    </section>

    <section class="sgair-stats">

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Total de riesgos</span>
                <div class="sgair-stat-icon azul">
                    <span class="sgair-icon-riesgos"></span>
                </div>
            </div>
            <strong><?= $totalRiesgos ?></strong>
            <p>Riesgos identificados</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Riesgos críticos</span>
                <div class="sgair-stat-icon rojo">
                    <span class="sgair-icon-criticos"></span>
                </div>
            </div>
            <strong><?= $totalCriticos ?></strong>
            <p>Requieren atención prioritaria</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>En tratamiento</span>
                <div class="sgair-stat-icon naranja">
                    <span class="sgair-icon-tratamiento"></span>
                </div>
            </div>
            <strong><?= $totalEnTratamiento ?></strong>
            <p>Riesgos en proceso de mitigación</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Riesgos mitigados</span>
                <div class="sgair-stat-icon verde">
                    <span class="sgair-icon-mitigados"></span>
                </div>
            </div>
            <strong><?= $totalMitigados ?></strong>
            <p>Riesgos con tratamiento aplicado</p>
        </article>

    </section>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="risk-alert-success">
            <?= h($_GET['mensaje']) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="risk-alert-error">
            <?= h($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <section class="risk-panel">

        <div class="risk-panel-heading">
            <div>
                <h3>Registro de riesgos</h3>
                <p>Información almacenada en la base de datos.</p>
            </div>

            <span class="risk-count">
                <?= count($riesgos) ?> resultados
            </span>
        </div>

        <form method="GET" class="risk-filters">

            <input
                type="text"
                name="buscar"
                placeholder="Buscar riesgo..."
                value="<?= h($buscar) ?>"
            >

            <select name="nivel">
                <option value="">Todos los niveles</option>
                <?php foreach ($nivelesValidos as $valor): ?>
                    <option value="<?= h($valor) ?>"
                        <?= $nivel === $valor ? 'selected' : '' ?>>
                        <?= ucfirst($valor) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="estado">
                <option value="">Todos los estados</option>
                <?php foreach ($estadosValidos as $valor): ?>
                    <option value="<?= h($valor) ?>"
                        <?= $estado === $valor ? 'selected' : '' ?>>
                        <?= ucfirst(str_replace('_', ' ', $valor)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="risk-btn-filter">
                Buscar
            </button>

            <a href="index.php" class="risk-btn-clear">
                Limpiar
            </a>

        </form>

        <div class="risk-table-container">

            <table class="risk-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Riesgo</th>
                        <th>Activos relacionados</th>
                        <th>Probabilidad</th>
                        <th>Impacto</th>
                        <th>Puntaje</th>
                        <th>Nivel</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($riesgos): ?>

                    <?php foreach ($riesgos as $riesgo): ?>

                        <tr>
                            <td>#<?= (int)$riesgo['id'] ?></td>

                            <td>
                                <strong><?= h($riesgo['nombre']) ?></strong>
                            </td>

                            <td class="risk-assets">
                                <?= h($riesgo['activos_relacionados'] ?: 'Sin activos asociados') ?>
                            </td>

                            <td><?= (int)$riesgo['probabilidad'] ?>/5</td>

                            <td><?= (int)$riesgo['impacto'] ?>/5</td>

                            <td>
                                <strong>
                                    <?= (int)$riesgo['probabilidad'] * (int)$riesgo['impacto'] ?>/25
                                </strong>
                            </td>

                            <td>
                                <span class="risk-level <?= h($riesgo['nivel']) ?>">
                                    <?= ucfirst(h($riesgo['nivel'])) ?>
                                </span>
                            </td>

                            <td>
                                <span class="risk-status <?= h($riesgo['estado'] ?? 'identificado') ?>">
                                    <?= ucfirst(str_replace('_', ' ', h($riesgo['estado'] ?? 'identificado'))) ?>
                                </span>
                            </td>

                            <td>
                                <div class="sgair-actions">

                                    <a
                                        href="editar.php?id=<?= (int)$riesgo['id'] ?>"
                                        class="sgair-action-button sgair-action-edit"
                                        title="Editar riesgo"
                                        aria-label="Editar riesgo"
                                    >
                                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                    </a>

                                    <form
                                        action="eliminar.php"
                                        method="POST"
                                        onsubmit="return confirm('¿Deseas eliminar este riesgo?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$riesgo['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['csrf_token'] ?? '') ?>"
                                        >

                                        <button type="submit"
                                                class="sgair-action-button sgair-action-delete"
                                                title="Eliminar riesgo"
                                                aria-label="Eliminar riesgo">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="risk-empty">
                            No se encontraron riesgos registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
