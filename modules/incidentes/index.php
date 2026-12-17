
<?php
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Gestión de Incidentes';
$currentPage = 'incidentes';
$extraCss = ['incidentes.css'];

$sql = "SELECT
            i.id, i.titulo, i.descripcion, i.severidad,
            i.estado, i.fecha_creacion,
            a.nombre AS activo_nombre,
            u.nombre AS usuario_nombre
        FROM incidentes i
        INNER JOIN activos a ON i.activo_id = a.id
        INNER JOIN usuarios u ON i.usuario_id = u.id
        ORDER BY i.fecha_creacion DESC, i.id DESC";

$stmt = $conexion->query($sql);
$incidentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$estados = [
    'abierto' => 'Abierto',
    'en_revision' => 'En revisión',
    'resuelto' => 'Resuelto',
    'cerrado' => 'Cerrado'
];

$severidades = [
    'baja' => 'Baja',
    'media' => 'Media',
    'alta' => 'Alta',
    'critica' => 'Crítica'
];

$total = count($incidentes);
$abiertos = 0;
$revision = 0;
$resueltos = 0;

foreach ($incidentes as $i) {
    $estado = $i['estado'] ?? 'abierto';

    if ($estado === 'abierto') $abiertos++;
    if ($estado === 'en_revision') $revision++;
    if ($estado === 'resuelto') $resueltos++;
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>


<main class="main-content">

    <div class="incidentes-header">
        <div>
            <h1>Gestión de Incidentes</h1>
            <p>Administra y realiza seguimiento de los incidentes de seguridad.</p>
        </div>

        <a href="crear.php" class="btn-incidente-primary">
            + Registrar incidente
        </a>
    </div>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="incidente-alert incidente-alert-success">
            <?php
            $mensajes = [
                'creado' => 'Incidente registrado correctamente.',
                'actualizado' => 'Incidente actualizado correctamente.',
                'eliminado' => 'Incidente eliminado correctamente.'
            ];

            echo htmlspecialchars(
                $mensajes[$_GET['mensaje']] ?? 'Operación realizada.'
            );
            ?>
        </div>
    <?php endif; ?>

    <section class="sgair-stats">

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Total de incidentes</span>
                <div class="sgair-stat-icon azul">
                    <span class="sgair-icon-incidentes"></span>
                </div>
            </div>
            <strong><?= $total ?></strong>
            <p>Incidentes registrados</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Abiertos</span>
                <div class="sgair-stat-icon rojo">
                    <span class="sgair-icon-abiertos"></span>
                </div>
            </div>
            <strong><?= $abiertos ?></strong>
            <p>Requieren atención</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>En revisión</span>
                <div class="sgair-stat-icon naranja">
                    <span class="sgair-icon-revision"></span>
                </div>
            </div>
            <strong><?= $revision ?></strong>
            <p>Incidentes bajo análisis</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Resueltos</span>
                <div class="sgair-stat-icon verde">
                    <span class="sgair-icon-resueltos"></span>
                </div>
            </div>
            <strong><?= $resueltos ?></strong>
            <p>Incidentes solucionados</p>
        </article>

    </section>

    <section class="incidentes-panel">

        <div class="incidentes-panel-header">
            <div>
                <h2>Listado de incidentes</h2>
                <p>Consulta y administra los incidentes registrados.</p>
            </div>
        </div>

        <div class="incidentes-filtros">

            <div class="incidente-search">
                <span>⌕</span>
                <input
                    type="text"
                    id="buscarIncidente"
                    placeholder="Buscar por título, activo, usuario o descripción..."
                    autocomplete="off"
                >
            </div>

            <select id="filtroSeveridad">
                <option value="">Todas las severidades</option>
                <option value="baja">Baja</option>
                <option value="media">Media</option>
                <option value="alta">Alta</option>
                <option value="critica">Crítica</option>
            </select>

            <select id="filtroEstado">
                <option value="">Todos los estados</option>
                <option value="abierto">Abierto</option>
                <option value="en_revision">En revisión</option>
                <option value="resuelto">Resuelto</option>
                <option value="cerrado">Cerrado</option>
            </select>

        </div>

        <div class="incidentes-table-container">

            <table class="incidentes-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Incidente</th>
                        <th>Activo relacionado</th>
                        <th>Reportado por</th>
                        <th>Severidad</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="tablaIncidentes">

                <?php foreach ($incidentes as $incidente): ?>

                    <?php
                    $estado = $incidente['estado'] ?? 'abierto';
                    $severidad = $incidente['severidad'];
                    ?>

                    <tr
                        data-busqueda="<?= htmlspecialchars(mb_strtolower(
                            $incidente['titulo'] . ' ' .
                            $incidente['descripcion'] . ' ' .
                            $incidente['activo_nombre'] . ' ' .
                            $incidente['usuario_nombre']
                        )) ?>"
                        data-severidad="<?= htmlspecialchars($severidad) ?>"
                        data-estado="<?= htmlspecialchars($estado) ?>"
                    >

                        <td>#<?= (int)$incidente['id'] ?></td>

                        <td>
                            <strong><?= htmlspecialchars($incidente['titulo']) ?></strong>
                            <small class="incidente-description">
                                <?= htmlspecialchars(mb_strimwidth(
                                    $incidente['descripcion'], 0, 65, '...'
                                )) ?>
                            </small>
                        </td>

                        <td><?= htmlspecialchars($incidente['activo_nombre']) ?></td>

                        <td><?= htmlspecialchars($incidente['usuario_nombre']) ?></td>

                        <td>
                            <span class="incidente-badge severidad-<?= htmlspecialchars($severidad) ?>">
                                <?= $severidades[$severidad] ?? htmlspecialchars($severidad) ?>
                            </span>
                        </td>

                        <td>
                            <span class="incidente-badge estado-<?= htmlspecialchars($estado) ?>">
                                <?= $estados[$estado] ?? htmlspecialchars($estado) ?>
                            </span>
                        </td>

                        <td>
                            <?= $incidente['fecha_creacion']
                                ? date('d/m/Y H:i', strtotime($incidente['fecha_creacion']))
                                : 'Sin fecha' ?>
                        </td>

                        <td>
                            <div class="sgair-actions">

                                <a
                                    href="editar.php?id=<?= (int)$incidente['id'] ?>"
                                    class="sgair-action-button sgair-action-edit"
                                    title="Editar incidente"
                                    aria-label="Editar incidente"
                                ><i class="bi bi-pencil-fill" aria-hidden="true"></i></a>

                                <form
                                    action="eliminar.php"
                                    method="POST"
                                    onsubmit="return confirm('¿Deseas eliminar este incidente?');"
                                >
                                    <input type="hidden" name="id" value="<?= (int)$incidente['id'] ?>">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <button type="submit"
                                            class="sgair-action-button sgair-action-delete"
                                            title="Eliminar incidente"
                                            aria-label="Eliminar incidente">
                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                    </button>
                                </form>

                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>

            <div id="sinResultados" class="incidentes-empty" style="display:none;">
                No se encontraron incidentes que coincidan con la búsqueda.
            </div>

            <?php if ($total === 0): ?>
                <div class="incidentes-empty">
                    <span class="incidentes-empty-icon" aria-hidden="true"></span>
                    <h3>No hay incidentes registrados</h3>
                    <p>Cuando registres un incidente, aparecerá en este listado.</p>
                    <a href="crear.php" class="btn-incidente-primary">
                        Registrar primer incidente
                    </a>
                </div>
            <?php endif; ?>

        </div>

        <div class="incidentes-table-footer">
            <span id="contadorIncidentes">
                Mostrando <?= $total ?> incidentes
            </span>
        </div>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('buscarIncidente');
    const filtroSeveridad = document.getElementById('filtroSeveridad');
    const filtroEstado = document.getElementById('filtroEstado');
    const filas = document.querySelectorAll('#tablaIncidentes tr');
    const mensaje = document.getElementById('sinResultados');
    const contador = document.getElementById('contadorIncidentes');

    function filtrar() {
        const texto = buscador.value.toLowerCase().trim();
        const severidad = filtroSeveridad.value;
        const estado = filtroEstado.value;

        let visibles = 0;

        filas.forEach(fila => {
            const coincideTexto = (fila.dataset.busqueda || '').includes(texto);
            const coincideSeveridad = !severidad || fila.dataset.severidad === severidad;
            const coincideEstado = !estado || fila.dataset.estado === estado;

            const mostrar = coincideTexto && coincideSeveridad && coincideEstado;

            fila.style.display = mostrar ? '' : 'none';

            if (mostrar) visibles++;
        });

        mensaje.style.display = filas.length > 0 && visibles === 0 ? 'block' : 'none';

        contador.textContent =
            'Mostrando ' + visibles + ' de ' + filas.length + ' incidentes';
    }

    buscador.addEventListener('input', filtrar);
    filtroSeveridad.addEventListener('change', filtrar);
    filtroEstado.addEventListener('change', filtrar);

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
