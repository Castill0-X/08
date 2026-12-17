
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'Gestión de activos';
$currentPage = 'activos';
$extraCss = ['activos.css'];

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// Filtros
$busqueda = trim($_GET['buscar'] ?? '');
$clasificacion = $_GET['clasificacion'] ?? '';
$criticidad = $_GET['criticidad'] ?? '';

$sql = "
    SELECT a.*, c.nombre AS categoria_nombre
    FROM activos a
    INNER JOIN categorias_activos c ON a.categoria_id = c.id
    WHERE 1 = 1
";

$parametros = [];

if ($busqueda !== '') {
    $sql .= " AND (
        a.nombre LIKE :busqueda
        OR a.responsable LIKE :busqueda
        OR a.descripcion LIKE :busqueda
    )";
    $parametros[':busqueda'] = "%{$busqueda}%";
}

$clasificacionesValidas = [
    'publica', 'interna', 'confidencial', 'restringida'
];

if (in_array($clasificacion, $clasificacionesValidas, true)) {
    $sql .= " AND a.clasificacion = :clasificacion";
    $parametros[':clasificacion'] = $clasificacion;
}

$criticidadesValidas = ['baja', 'media', 'alta', 'critica'];

if (in_array($criticidad, $criticidadesValidas, true)) {
    $sql .= " AND a.criticidad = :criticidad";
    $parametros[':criticidad'] = $criticidad;
}

$sql .= " ORDER BY a.id DESC";

$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);
$activos = $consulta->fetchAll();

// Indicadores
$totalActivos = (int)$conexion->query(
    "SELECT COUNT(*) FROM activos"
)->fetchColumn();

$totalCriticos = (int)$conexion->query(
    "SELECT COUNT(*) FROM activos WHERE criticidad = 'critica'"
)->fetchColumn();

$totalConfidenciales = (int)$conexion->query(
    "SELECT COUNT(*) FROM activos
     WHERE clasificacion IN ('confidencial', 'restringida')"
)->fetchColumn();

$totalInactivos = (int)$conexion->query(
    "SELECT COUNT(*) FROM activos WHERE estado = 'inactivo'"
)->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <section class="module-intro">
        <div>
            <span class="eyebrow">INVENTARIO DE INFORMACIÓN</span>
            <h2>Gestión de activos</h2>
            <p>
                Administra, clasifica y consulta los activos
                de información de la organización.
            </p>
        </div>

        <a href="crear.php" class="btn-primary">
            + Registrar activo
        </a>
    </section>

    <section class="sgair-stats">

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Total de activos</span>
                <div class="sgair-stat-icon azul">
                    <span class="sgair-icon-activos"></span>
                </div>
            </div>
            <strong><?= $totalActivos ?></strong>
            <p>Activos de información</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Criticidad crítica</span>
                <div class="sgair-stat-icon naranja">
                    <span class="sgair-icon-criticos"></span>
                </div>
            </div>
            <strong><?= $totalCriticos ?></strong>
            <p>Activos de máxima criticidad</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Confidenciales / restringidos</span>
                <div class="sgair-stat-icon morado">
                    <span class="sgair-icon-confidencial"></span>
                </div>
            </div>
            <strong><?= $totalConfidenciales ?></strong>
            <p>Información protegida</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Activos inactivos</span>
                <div class="sgair-stat-icon rojo">
                    <span class="sgair-icon-inactivos"></span>
                </div>
            </div>
            <strong><?= $totalInactivos ?></strong>
            <p>Activos fuera de operación</p>
        </article>

    </section>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="alert-success">
            <?= h($_GET['mensaje']) ?>
        </div>
    <?php endif; ?>

    <section class="asset-panel">

        <div class="asset-panel-heading">
            <div>
                <h3>Inventario de activos</h3>
                <p>Registros almacenados en la base de datos.</p>
            </div>

            <span class="record-count">
                <?= count($activos) ?> resultados
            </span>
        </div>

        <form method="GET" class="asset-filters">

            <input
                type="text"
                name="buscar"
                placeholder="Buscar por nombre o responsable..."
                value="<?= h($busqueda) ?>"
            >

            <select name="clasificacion">
                <option value="">Todas las clasificaciones</option>

                <?php foreach ($clasificacionesValidas as $valor): ?>
                    <option
                        value="<?= h($valor) ?>"
                        <?= $clasificacion === $valor ? 'selected' : '' ?>
                    >
                        <?= ucfirst($valor) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="criticidad">
                <option value="">Todas las criticidades</option>

                <?php foreach ($criticidadesValidas as $valor): ?>
                    <option
                        value="<?= h($valor) ?>"
                        <?= $criticidad === $valor ? 'selected' : '' ?>
                    >
                        <?= ucfirst($valor) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-filter">
                Buscar
            </button>

            <a href="index.php" class="btn-clear">
                Limpiar
            </a>

        </form>

        <div class="table-container">

            <table class="asset-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Activo</th>
                        <th>Categoría</th>
                        <th>Responsable</th>
                        <th>Clasificación</th>
                        <th>Criticidad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($activos) > 0): ?>

                        <?php foreach ($activos as $activo): ?>

                            <tr>
                                <td>#<?= (int)$activo['id'] ?></td>

                                <td>
                                    <strong><?= h($activo['nombre']) ?></strong>
                                </td>

                                <td><?= h($activo['categoria_nombre']) ?></td>

                                <td><?= h($activo['responsable']) ?></td>

                                <td>
                                    <span class="classification <?= h($activo['clasificacion']) ?>">
                                        <?= ucfirst(h($activo['clasificacion'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="criticality <?= h($activo['criticidad']) ?>">
                                        <?= ucfirst(h($activo['criticidad'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="asset-status <?= h($activo['estado'] ?? 'inactivo') ?>">
                                        <?= ucfirst(h($activo['estado'] ?? 'Sin estado')) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="sgair-actions">

                                        <a
                                            href="editar.php?id=<?= (int)$activo['id'] ?>"
                                            class="sgair-action-button sgair-action-edit"
                                            title="Editar activo"
                                            aria-label="Editar activo"
                                        >
                                            <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                        </a>

                                        <form
                                            action="eliminar.php"
                                            method="POST"
                                            onsubmit="return confirm('¿Estás seguro de eliminar este activo?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$activo['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= h($_SESSION['csrf_token'] ?? '') ?>"
                                            >

                                            <button type="submit"
                                                    class="sgair-action-button sgair-action-delete"
                                                    title="Eliminar activo"
                                                    aria-label="Eliminar activo">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-table">
                                No se encontraron activos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
