
<?php
require_once __DIR__ . '/../../config/database.php';

// Configuración de la página y CSS
$pageTitle = 'Auditoría del sistema';
$currentPage = 'auditoria';
$extraCss = ['auditoria.css'];

// Escapar contenido HTML
function e($valor): string {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

// Filtros
$buscar = trim($_GET['buscar'] ?? '');
$filtroModulo = trim($_GET['modulo'] ?? '');
$filtroAccion = trim($_GET['accion'] ?? '');

$errorConsulta = false;

try {
    // Estadísticas generales
    $totalRegistros = (int)$conexion->query(
        "SELECT COUNT(*) FROM auditoria"
    )->fetchColumn();

    $totalHoy = (int)$conexion->query(
        "SELECT COUNT(*) FROM auditoria
         WHERE DATE(fecha) = CURDATE()"
    )->fetchColumn();

    $totalUsuarios = (int)$conexion->query(
        "SELECT COUNT(DISTINCT usuario_id)
         FROM auditoria
         WHERE usuario_id IS NOT NULL"
    )->fetchColumn();

    $totalModulos = (int)$conexion->query(
        "SELECT COUNT(DISTINCT modulo) FROM auditoria"
    )->fetchColumn();

    // Obtener módulos disponibles
    $modulos = $conexion->query(
        "SELECT DISTINCT modulo
         FROM auditoria
         ORDER BY modulo ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    // Obtener acciones disponibles
    $acciones = $conexion->query(
        "SELECT DISTINCT accion
         FROM auditoria
         ORDER BY accion ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    // Consulta principal
    $sql = "
        SELECT
            a.id,
            a.usuario_id,
            a.accion,
            a.modulo,
            a.descripcion,
            a.fecha,
            u.nombre AS usuario_nombre,
            u.correo AS usuario_correo
        FROM auditoria a
        LEFT JOIN usuarios u ON u.id = a.usuario_id
        WHERE 1 = 1
    ";

    $parametros = [];

    // Búsqueda general
    if ($buscar !== '') {
        $sql .= "
            AND (
                a.accion LIKE :buscar_accion
                OR a.modulo LIKE :buscar_modulo
                OR a.descripcion LIKE :buscar_descripcion
                OR u.nombre LIKE :buscar_usuario
                OR u.correo LIKE :buscar_correo
            )
        ";

        $termino = "%{$buscar}%";

        $parametros[':buscar_accion'] = $termino;
        $parametros[':buscar_modulo'] = $termino;
        $parametros[':buscar_descripcion'] = $termino;
        $parametros[':buscar_usuario'] = $termino;
        $parametros[':buscar_correo'] = $termino;
    }

    // Filtro por módulo
    if ($filtroModulo !== '') {
        $sql .= " AND a.modulo = :modulo";
        $parametros[':modulo'] = $filtroModulo;
    }

    // Filtro por acción
    if ($filtroAccion !== '') {
        $sql .= " AND a.accion = :accion";
        $parametros[':accion'] = $filtroAccion;
    }

    $sql .= " ORDER BY a.fecha DESC, a.id DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->execute($parametros);

    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $ex) {

    error_log('Error en auditoría: ' . $ex->getMessage());

    $totalRegistros = 0;
    $totalHoy = 0;
    $totalUsuarios = 0;
    $totalModulos = 0;
    $modulos = [];
    $acciones = [];
    $registros = [];

    $errorConsulta = true;
}

// Cargar estructura visual
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="main-content">

    <div class="auditoria-container">

        <!-- Encabezado -->
        <div class="auditoria-header">
            <div>
                <h1>Auditoría del sistema</h1>
                <p>
                    Registro de actividades y trazabilidad de las operaciones
                    realizadas en SGAIR-08.
                </p>
            </div>

            <div class="auditoria-icon">
                <i class="bi bi-shield-check"></i>
            </div>
        </div>

        <?php if ($errorConsulta): ?>
            <div class="auditoria-alerta">
                No fue posible cargar los registros de auditoría.
                Comprueba la conexión y la estructura de la base de datos.
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        
<section class="auditoria-stats">

    <!-- Total de registros -->
    <div class="auditoria-stat">
        <div class="auditoria-stat-header">
            <span>Total de registros</span>
            <div class="stat-icon azul">
                <span class="icono-registros"></span>
            </div>
        </div>

        <h2><?= $totalRegistros ?></h2>
        <p>Actividades registradas</p>
    </div>

    <!-- Actividad de hoy -->
    <div class="auditoria-stat">
        <div class="auditoria-stat-header">
            <span>Actividad de hoy</span>
            <div class="stat-icon verde">
                <span class="icono-calendario"></span>
            </div>
        </div>

        <h2><?= $totalHoy ?></h2>
        <p>Operaciones realizadas hoy</p>
    </div>

    <!-- Usuarios -->
    <div class="auditoria-stat">
        <div class="auditoria-stat-header">
            <span>Usuarios registrados</span>
            <div class="stat-icon morado">
                <span class="icono-usuarios"></span>
            </div>
        </div>

        <h2><?= $totalUsuarios ?></h2>
        <p>Usuarios con actividad registrada</p>
    </div>

    <!-- Módulos -->
    <div class="auditoria-stat">
        <div class="auditoria-stat-header">
            <span>Módulos con actividad</span>
            <div class="stat-icon naranja">
                <span class="icono-modulos"></span>
            </div>
        </div>

        <h2><?= $totalModulos ?></h2>
        <p>Módulos que registran operaciones</p>
    </div>

</section>


        <!-- Historial -->
        <section class="auditoria-panel">

            <div class="auditoria-panel-header">
                <div>
                    <h2>Historial de actividades</h2>
                    <p>
                        Consulta las operaciones registradas en el sistema.
                    </p>
                </div>

                <span class="auditoria-total">
                    <?= count($registros) ?> resultados
                </span>
            </div>

            <!-- Buscador y filtros -->
            <form method="GET" class="auditoria-filtros">

                <div class="filtro-busqueda">
                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="buscar"
                        placeholder="Buscar por usuario, acción o descripción..."
                        value="<?= e($buscar) ?>"
                    >
                </div>

                <select name="modulo">
                    <option value="">Todos los módulos</option>

                    <?php foreach ($modulos as $modulo): ?>
                        <option
                            value="<?= e($modulo) ?>"
                            <?= $filtroModulo === $modulo ? 'selected' : '' ?>
                        >
                            <?= e(ucfirst($modulo)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="accion">
                    <option value="">Todas las acciones</option>

                    <?php foreach ($acciones as $accion): ?>
                        <option
                            value="<?= e($accion) ?>"
                            <?= $filtroAccion === $accion ? 'selected' : '' ?>
                        >
                            <?= e(ucfirst($accion)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn-buscar">
                    <i class="bi bi-funnel"></i>
                    Buscar
                </button>

                <a href="index.php" class="btn-limpiar">
                    Limpiar
                </a>

            </form>

            <!-- Tabla de registros -->
            <div class="tabla-responsive">

                <table class="tabla-auditoria">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Acción</th>
                            <th>Módulo</th>
                            <th>Descripción</th>
                            <th>Fecha y hora</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($registros) > 0): ?>

                            <?php foreach ($registros as $registro): ?>

                                <tr>

                                    <td>
                                        <span class="registro-id">
                                            #<?= (int)$registro['id'] ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="usuario-auditoria">

                                            <div class="usuario-avatar">
                                                <i class="bi bi-person"></i>
                                            </div>

                                            <div>
                                                <strong>
                                                    <?= $registro['usuario_id'] === null
                                                        ? 'Sistema / No identificado'
                                                        : e($registro['usuario_nombre'] ?? 'Usuario no disponible') ?>
                                                </strong>

                                                <?php if (!empty($registro['usuario_correo'])): ?>
                                                    <small>
                                                        <?= e($registro['usuario_correo']) ?>
                                                    </small>
                                                <?php endif; ?>

                                            </div>

                                        </div>
                                    </td>

                                    <td>
                                        <span class="accion-badge">
                                            <?= e($registro['accion']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="modulo-badge">
                                            <?= e($registro['modulo']) ?>
                                        </span>
                                    </td>

                                    <td class="descripcion-celda">
                                        <?= !empty($registro['descripcion'])
                                            ? e($registro['descripcion'])
                                            : 'Sin descripción' ?>
                                    </td>

                                    <td>
                                        <div class="fecha-auditoria">

                                            <strong>
                                                <?= $registro['fecha']
                                                    ? e(date('d/m/Y', strtotime($registro['fecha'])))
                                                    : 'Sin fecha' ?>
                                            </strong>

                                            <small>
                                                <?= $registro['fecha']
                                                    ? e(date('H:i:s', strtotime($registro['fecha'])))
                                                    : '' ?>
                                            </small>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="sin-registros">

                                    <i class="bi bi-inbox"></i>

                                    <strong>No se encontraron registros</strong>

                                    <span>
                                        No hay actividades que coincidan con la búsqueda.
                                    </span>

                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Nota informativa -->
            <div class="auditoria-nota">
                <i class="bi bi-info-circle"></i>

                Los registros de auditoría son de consulta.
                No se permite modificarlos ni eliminarlos desde este módulo.
            </div>

        </section>

    </div>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
