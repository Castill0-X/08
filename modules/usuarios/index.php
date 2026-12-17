
<?php
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pageTitle = 'Gestión de Usuarios';
$currentPage = 'usuarios';
$extraCss = ['usuarios.css'];

$sql = "SELECT
            u.id,
            u.nombre,
            u.correo,
            u.estado,
            u.fecha_creacion,
            u.rol_id,
            r.nombre AS rol_nombre
        FROM usuarios u
        INNER JOIN roles r ON u.rol_id = r.id
        ORDER BY u.id DESC";

$usuarios = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$roles = $conexion->query(
    "SELECT id, nombre FROM roles ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$total = count($usuarios);
$activos = 0;
$inactivos = 0;

foreach ($usuarios as $usuario) {
    if ($usuario['estado'] === 'activo') {
        $activos++;
    } else {
        $inactivos++;
    }
}

$mensajes = [
    'creado' => 'Usuario registrado correctamente.',
    'actualizado' => 'Usuario actualizado correctamente.',
    'estado' => 'Estado del usuario actualizado correctamente.'
];

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>


<main class="main-content">

    <div class="usuarios-header">
        <div>
            <h1>Gestión de Usuarios</h1>
            <p>Administra las cuentas y los roles de acceso al sistema.</p>
        </div>

        <a href="crear.php" class="btn-usuario-primary">
            + Registrar usuario
        </a>
    </div>

    <?php if (isset($_GET['mensaje'], $mensajes[$_GET['mensaje']])): ?>
        <div class="usuario-alert success">
            <?= htmlspecialchars($mensajes[$_GET['mensaje']]) ?>
        </div>
    <?php endif; ?>

    <section class="sgair-stats">

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Total de usuarios</span>
                <div class="sgair-stat-icon azul">
                    <span class="sgair-icon-usuarios"></span>
                </div>
            </div>
            <strong><?= $total ?></strong>
            <p>Cuentas registradas</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Usuarios activos</span>
                <div class="sgair-stat-icon verde">
                    <span class="sgair-icon-activos"></span>
                </div>
            </div>
            <strong><?= $activos ?></strong>
            <p>Cuentas habilitadas</p>
        </article>

        <article class="sgair-stat-card">
            <div class="sgair-stat-header">
                <span>Usuarios inactivos</span>
                <div class="sgair-stat-icon rojo">
                    <span class="sgair-icon-inactivos"></span>
                </div>
            </div>
            <strong><?= $inactivos ?></strong>
            <p>Cuentas deshabilitadas</p>
        </article>

    </section>

    <section class="usuarios-panel">

        <div class="usuarios-panel-heading">
            <h2>Listado de usuarios</h2>
            <p>Consulta y administra las cuentas registradas.</p>
        </div>

        <div class="usuarios-filtros">

            <div class="usuario-search">
                <span>⌕</span>
                <input
                    type="text"
                    id="buscarUsuario"
                    placeholder="Buscar por nombre o correo..."
                    autocomplete="off"
                >
            </div>

            <select id="filtroRol">
                <option value="">Todos los roles</option>

                <?php foreach ($roles as $rol): ?>
                    <option value="<?= (int)$rol['id'] ?>">
                        <?= htmlspecialchars($rol['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select id="filtroEstado">
                <option value="">Todos los estados</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
            </select>

        </div>

        <div class="usuarios-table-container">

            <table class="usuarios-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo electrónico</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Fecha de creación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="tablaUsuarios">

                    <?php foreach ($usuarios as $usuario): ?>

                        <tr
                            data-busqueda="<?= htmlspecialchars(mb_strtolower(
                                $usuario['nombre'] . ' ' . $usuario['correo']
                            )) ?>"
                            data-rol="<?= (int)$usuario['rol_id'] ?>"
                            data-estado="<?= htmlspecialchars($usuario['estado']) ?>"
                        >

                            <td>#<?= (int)$usuario['id'] ?></td>

                            <td>
                                <strong><?= htmlspecialchars($usuario['nombre']) ?></strong>
                            </td>

                            <td><?= htmlspecialchars($usuario['correo']) ?></td>

                            <td>
                                <span class="usuario-rol">
                                    <?= htmlspecialchars($usuario['rol_nombre']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="usuario-estado <?= $usuario['estado'] === 'activo' ? 'activo' : 'inactivo' ?>">
                                    <?= $usuario['estado'] === 'activo' ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>

                            <td>
                                <?= $usuario['fecha_creacion']
                                    ? date('d/m/Y', strtotime($usuario['fecha_creacion']))
                                    : 'Sin fecha' ?>
                            </td>

                            <td>
                                <div class="sgair-actions">

                                    <a
                                        href="editar.php?id=<?= (int)$usuario['id'] ?>"
                                        class="sgair-action-button sgair-action-edit"
                                        title="Editar usuario"
                                        aria-label="Editar usuario"
                                    ><i class="bi bi-pencil-fill" aria-hidden="true"></i></a>

                                    <form
                                        method="POST"
                                        action="cambiar_estado.php"
                                        onsubmit="return confirm('¿Deseas cambiar el estado de este usuario?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$usuario['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="sgair-action-button <?= $usuario['estado'] === 'activo' ? 'sgair-action-disable' : 'sgair-action-enable' ?>"
                                            title="<?= $usuario['estado'] === 'activo' ? 'Desactivar usuario' : 'Activar usuario' ?>"
                                            aria-label="<?= $usuario['estado'] === 'activo' ? 'Desactivar usuario' : 'Activar usuario' ?>"
                                        >
                                            <i class="bi <?= $usuario['estado'] === 'activo' ? 'bi-slash-circle' : 'bi-check-circle' ?>" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

            <div id="usuariosSinResultados" class="usuarios-empty" style="display:none;">
                No se encontraron usuarios que coincidan con la búsqueda.
            </div>

            <?php if ($total === 0): ?>
                <div class="usuarios-empty">
                    <h3>No hay usuarios registrados</h3>
                    <p>Registra el primer usuario para comenzar.</p>
                    <a href="crear.php" class="btn-usuario-primary">
                        Registrar usuario
                    </a>
                </div>
            <?php endif; ?>

        </div>

        <div class="usuarios-footer">
            <span id="contadorUsuarios">Mostrando <?= $total ?> usuarios</span>
        </div>

    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('buscarUsuario');
    const filtroRol = document.getElementById('filtroRol');
    const filtroEstado = document.getElementById('filtroEstado');
    const filas = document.querySelectorAll('#tablaUsuarios tr');
    const mensaje = document.getElementById('usuariosSinResultados');
    const contador = document.getElementById('contadorUsuarios');

    function filtrarUsuarios() {

        const texto = buscador.value.toLowerCase().trim();
        const rol = filtroRol.value;
        const estado = filtroEstado.value;

        let visibles = 0;

        filas.forEach(function (fila) {

            const coincideTexto = fila.dataset.busqueda.includes(texto);
            const coincideRol = !rol || fila.dataset.rol === rol;
            const coincideEstado = !estado || fila.dataset.estado === estado;

            const mostrar = coincideTexto && coincideRol && coincideEstado;

            fila.style.display = mostrar ? '' : 'none';

            if (mostrar) visibles++;
        });

        mensaje.style.display =
            filas.length > 0 && visibles === 0 ? 'block' : 'none';

        contador.textContent =
            'Mostrando ' + visibles + ' de ' + filas.length + ' usuarios';
    }

    buscador.addEventListener('input', filtrarUsuarios);
    filtroRol.addEventListener('change', filtrarUsuarios);
    filtroEstado.addEventListener('change', filtrarUsuarios);

});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
