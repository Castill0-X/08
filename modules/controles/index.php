
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

$pageTitle = 'Gestión de controles';
$currentPage = 'controles';
$extraCss = ['controles.css'];

// =====================================================
// FUNCIONES
// =====================================================

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// =====================================================
// TOKEN CSRF
// =====================================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =====================================================
// ESTADOS PERMITIDOS
// =====================================================

$estadosValidos = [
    'pendiente',
    'implementado',
    'verificado',
    'parcial'
];

// =====================================================
// FILTROS INICIALES
// =====================================================

$buscar = trim($_GET['buscar'] ?? '');
$estado = $_GET['estado'] ?? '';

// =====================================================
// CONSULTA PRINCIPAL
// =====================================================

$sql = "
    SELECT
        c.*,
        COUNT(DISTINCT rc.riesgo_id) AS total_riesgos,
        GROUP_CONCAT(
            DISTINCT r.nombre
            ORDER BY r.nombre
            SEPARATOR ', '
        ) AS riesgos_relacionados
    FROM controles c
    LEFT JOIN riesgo_control rc
        ON c.id = rc.control_id
    LEFT JOIN riesgos r
        ON rc.riesgo_id = r.id
    WHERE 1 = 1
";

$parametros = [];

// BÚSQUEDA POR CÓDIGO, NOMBRE O DESCRIPCIÓN

if ($buscar !== '') {

    $sql .= "
        AND (
            c.codigo_nist LIKE :buscar_codigo
            OR c.nombre LIKE :buscar_nombre
            OR c.descripcion LIKE :buscar_descripcion
        )
    ";

    $termino = "%{$buscar}%";

    $parametros[':buscar_codigo'] = $termino;
    $parametros[':buscar_nombre'] = $termino;
    $parametros[':buscar_descripcion'] = $termino;
}

// FILTRO POR ESTADO

if (in_array($estado, $estadosValidos, true)) {

    $sql .= " AND c.estado = :estado";

    $parametros[':estado'] = $estado;
}

// ORDENAMIENTO

$sql .= "
    GROUP BY c.id
    ORDER BY c.id DESC
";

// EJECUTAR CONSULTA

$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);

$controles = $consulta->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// INDICADORES GENERALES
// =====================================================

$totalControles = (int)$conexion->query(
    "SELECT COUNT(*) FROM controles"
)->fetchColumn();

$totalImplementados = (int)$conexion->query(
    "SELECT COUNT(*) FROM controles
     WHERE estado = 'implementado'"
)->fetchColumn();

$totalVerificados = (int)$conexion->query(
    "SELECT COUNT(*) FROM controles
     WHERE estado = 'verificado'"
)->fetchColumn();

$totalPendientes = (int)$conexion->query(
    "SELECT COUNT(*) FROM controles
     WHERE estado = 'pendiente'"
)->fetchColumn();

// =====================================================
// COMPONENTES COMPARTIDOS
// =====================================================

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';

?>

<main class="main-content">

    <!-- INTRODUCCIÓN -->

    <section class="control-intro">

        <div>

            <span class="eyebrow">
                SEGURIDAD DE LA INFORMACIÓN
            </span>

            <h2>Gestión de controles</h2>

            <p>
                Administra los controles de seguridad y su relación
                con los riesgos identificados.
            </p>

        </div>

        <a href="crear.php" class="control-btn-primary">
            + Registrar control
        </a>

    </section>


    <!-- INDICADORES -->

    <section class="sgair-stats">

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Total de controles</span>
                <div class="sgair-stat-icon azul">
                    <span class="sgair-icon-controles"></span>
                </div>
            </div>
            <strong><?= $totalControles ?></strong>
            <p>Controles de seguridad</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Implementados</span>
                <div class="sgair-stat-icon verde">
                    <span class="sgair-icon-implementados"></span>
                </div>
            </div>
            <strong><?= $totalImplementados ?></strong>
            <p>Controles implementados</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Verificados</span>
                <div class="sgair-stat-icon morado">
                    <span class="sgair-icon-verificados"></span>
                </div>
            </div>
            <strong><?= $totalVerificados ?></strong>
            <p>Controles comprobados</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Pendientes</span>
                <div class="sgair-stat-icon naranja">
                    <span class="sgair-icon-pendientes"></span>
                </div>
            </div>
            <strong><?= $totalPendientes ?></strong>
            <p>Controles por implementar</p>
        </article>

    </section>


    <!-- MENSAJES -->

    <?php if (isset($_GET['mensaje'])): ?>

        <div class="control-alert-success">
            <?= h($_GET['mensaje']) ?>
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['error'])): ?>

        <div class="control-alert-error">
            <?= h($_GET['error']) ?>
        </div>

    <?php endif; ?>


    <!-- PANEL PRINCIPAL -->

    <section class="control-panel">

        <div class="control-panel-heading">

            <div>

                <h3>Controles de seguridad</h3>

                <p>
                    Controles almacenados en la base de datos.
                </p>

            </div>

            <span class="control-count" id="contadorControles">

                <?= count($controles) ?>
                <?= count($controles) === 1 ? 'resultado' : 'resultados' ?>

            </span>

        </div>


        <!-- FILTROS DINÁMICOS -->

        <form
            method="GET"
            class="control-filters"
            id="formBuscarControles"
            onsubmit="return false;"
        >

            <input
                type="search"
                name="buscar"
                id="buscarControl"
                placeholder="Buscar por código NIST o nombre..."
                value="<?= h($buscar) ?>"
                autocomplete="off"
            >

            <select name="estado" id="filtrarEstado">

                <option value="">
                    Todos los estados
                </option>

                <?php foreach ($estadosValidos as $valor): ?>

                    <option
                        value="<?= h($valor) ?>"
                        <?= $estado === $valor ? 'selected' : '' ?>
                    >
                        <?= ucfirst($valor) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button
                type="button"
                class="control-btn-filter"
                id="botonBuscar"
            >
                Buscar
            </button>

            <button
                type="button"
                class="control-btn-clear"
                id="limpiarBusqueda"
            >
                Limpiar
            </button>

        </form>


        <!-- TABLA DE CONTROLES -->

        <div class="control-table-container">

            <table class="control-table" id="tablaControles">

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Código NIST</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Riesgos relacionados</th>
                        <th>Estado</th>
                        <th>Acciones</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if ($controles): ?>

                        <?php foreach ($controles as $control): ?>

                            <tr
                                class="control-row"
                                data-codigo="<?= h($control['codigo_nist']) ?>"
                                data-nombre="<?= h($control['nombre']) ?>"
                                data-descripcion="<?= h($control['descripcion']) ?>"
                                data-estado="<?= h($control['estado']) ?>"
                            >

                                <td>
                                    #<?= (int)$control['id'] ?>
                                </td>


                                <td>

                                    <span class="nist-code">

                                        <?= h(
                                            $control['codigo_nist'] ?: 'Sin código'
                                        ) ?>

                                    </span>

                                </td>


                                <td>

                                    <strong>
                                        <?= h($control['nombre']) ?>
                                    </strong>

                                </td>


                                <td class="control-description">

                                    <?= h(
                                        $control['descripcion'] ?: 'Sin descripción'
                                    ) ?>

                                </td>


                                <td>

                                    <?= (int)$control['total_riesgos'] ?>
                                    riesgos

                                    <?php if ($control['riesgos_relacionados']): ?>

                                        <span
                                            class="related-detail"
                                            title="<?= h($control['riesgos_relacionados']) ?>"
                                        >
                                            Ver relacionados
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <span class="control-status <?= h($control['estado'] ?? 'pendiente') ?>">

                                        <?= ucfirst(
                                            h($control['estado'] ?? 'pendiente')
                                        ) ?>

                                    </span>

                                </td>


                                <td>

                                    <div class="sgair-actions">

                                        <a
                                            href="editar.php?id=<?= (int)$control['id'] ?>"
                                            class="sgair-action-button sgair-action-edit"
                                            aria-label="Editar control"
                                            title="Editar control"
                                        >
                                            <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                        </a>


                                        <form
                                            action="eliminar.php"
                                            method="POST"
                                            onsubmit="return confirm('¿Estás seguro de eliminar este control y sus asociaciones con riesgos?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$control['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= h($_SESSION['csrf_token']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="sgair-action-button sgair-action-delete"
                                                aria-label="Eliminar control"
                                                title="Eliminar control"
                                            >
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>


                    <!-- MENSAJE SIN RESULTADOS -->

                    <tr
                        id="sinResultados"
                        style="<?= empty($controles) ? '' : 'display:none;' ?>"
                    >

                        <td colspan="7" class="control-empty">

                            No se encontraron controles que coincidan
                            con la búsqueda.

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </section>

</main>


<!-- =====================================================
     BÚSQUEDA DINÁMICA
     ===================================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('buscarControl');

    const filtroEstado = document.getElementById('filtrarEstado');

    const tabla = document.getElementById('tablaControles');

    const sinResultados = document.getElementById('sinResultados');

    const contador = document.getElementById('contadorControles');

    const botonBuscar = document.getElementById('botonBuscar');

    const botonLimpiar = document.getElementById('limpiarBusqueda');

    if (!buscador || !filtroEstado || !tabla) {
        return;
    }

    const filas = tabla.querySelectorAll('.control-row');


    // FUNCIÓN DE FILTRADO

    function filtrarControles() {

        const texto = buscador.value
            .toLowerCase()
            .trim();

        const estadoSeleccionado = filtroEstado.value;

        let visibles = 0;


        filas.forEach(function (fila) {

            const codigo = (fila.dataset.codigo || '').toLowerCase();

            const nombre = (fila.dataset.nombre || '').toLowerCase();

            const descripcion = (fila.dataset.descripcion || '').toLowerCase();

            const estado = fila.dataset.estado || '';


            // COINCIDENCIA DE TEXTO

            const coincideTexto =
                codigo.includes(texto) ||
                nombre.includes(texto) ||
                descripcion.includes(texto);


            // COINCIDENCIA DE ESTADO

            const coincideEstado =
                estadoSeleccionado === '' ||
                estado === estadoSeleccionado;


            // MOSTRAR U OCULTAR FILA

            if (coincideTexto && coincideEstado) {

                fila.style.display = '';

                visibles++;

            } else {

                fila.style.display = 'none';

            }

        });


        // MENSAJE SIN RESULTADOS

        if (sinResultados) {

            sinResultados.style.display =
                visibles === 0 ? '' : 'none';

        }


        // ACTUALIZAR CONTADOR

        if (contador) {

            contador.textContent =
                visibles +
                (visibles === 1 ? ' resultado' : ' resultados');

        }

    }


    // BUSCAR MIENTRAS SE ESCRIBE

    buscador.addEventListener('input', filtrarControles);


    // FILTRAR POR ESTADO

    filtroEstado.addEventListener('change', filtrarControles);


    // BOTÓN BUSCAR

    botonBuscar.addEventListener('click', filtrarControles);


    // LIMPIAR FILTROS

    botonLimpiar.addEventListener('click', function () {

        buscador.value = '';

        filtroEstado.value = '';

        filtrarControles();

    });


    // APLICAR FILTROS AL CARGAR

    filtrarControles();

});

</script>


<!-- PIE DE PÁGINA -->

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
