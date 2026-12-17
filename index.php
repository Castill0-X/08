
<?php

// =====================================================
// SGAIR-08
// PANEL PRINCIPAL
// =====================================================

// Conexión con la base de datos
require_once __DIR__ . '/config/database.php';

// =====================================================
// FUNCIÓN PARA CONTAR REGISTROS
// =====================================================

function contarRegistros(PDO $conexion, string $tabla): int
{
    $tablasPermitidas = [
        'activos',
        'riesgos',
        'controles',
        'incidentes',
        'usuarios'
    ];

    if (!in_array($tabla, $tablasPermitidas, true)) {
        return 0;
    }

    $consulta = $conexion->query(
        "SELECT COUNT(*) FROM `$tabla`"
    );

    return (int)$consulta->fetchColumn();
}

// =====================================================
// OBTENER INDICADORES DE LA BASE DE DATOS
// =====================================================

$totalActivos = contarRegistros($conexion, 'activos');
$totalRiesgos = contarRegistros($conexion, 'riesgos');
$totalControles = contarRegistros($conexion, 'controles');
$totalIncidentes = contarRegistros($conexion, 'incidentes');
$totalUsuarios = contarRegistros($conexion, 'usuarios');

// =====================================================
// CONFIGURACIÓN DE LA PÁGINA
// =====================================================

$pageTitle = 'Panel de control';
$currentPage = 'dashboard';
$extraCss = [];

// =====================================================
// COMPONENTES COMPARTIDOS
// =====================================================

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

?>

<!-- =================================================
     CONTENIDO PRINCIPAL
================================================== -->

<main class="main-content">

    <!-- BIENVENIDA -->

    <section class="welcome">

        <div>

            <span class="eyebrow">
                SISTEMA DE GESTIÓN
            </span>

            <h2>
                Bienvenido a SGAIR-08
            </h2>

            <p>
                Administración de activos de información,
                riesgos y controles de seguridad.
            </p>

        </div>

        <div class="welcome-decoration">
            SG
        </div>

    </section>


    <!-- RESUMEN GENERAL -->

    <section class="section-heading">

        <div>

            <h2>Resumen general</h2>

            <p>
                Indicadores registrados en la base de datos.
            </p>

        </div>

        <span class="live-status">

            <span class="status-dot"></span>

            Datos de MySQL

        </span>

    </section>


    <!-- TARJETAS DE INDICADORES -->

    <section class="stats-grid">

        <!-- ACTIVOS -->

        <article class="stat-card">

            <div class="stat-top">

                <span>
                    Activos registrados
                </span>

                <div class="stat-icon blue">
                    ▣
                </div>

            </div>

            <strong>
                <?= $totalActivos ?>
            </strong>

            <small>
                Activos de información
            </small>

        </article>


        <!-- RIESGOS -->

        <article class="stat-card">

            <div class="stat-top">

                <span>
                    Riesgos identificados
                </span>

                <div class="stat-icon orange">
                    ◈
                </div>

            </div>

            <strong>
                <?= $totalRiesgos ?>
            </strong>

            <small>
                Riesgos registrados
            </small>

        </article>


        <!-- CONTROLES -->

        <article class="stat-card">

            <div class="stat-top">

                <span>
                    Controles disponibles
                </span>

                <div class="stat-icon green">
                    ◉
                </div>

            </div>

            <strong>
                <?= $totalControles ?>
            </strong>

            <small>
                Controles de seguridad
            </small>

        </article>


        <!-- INCIDENTES -->

        <article class="stat-card">

            <div class="stat-top">

                <span>
                    Incidentes registrados
                </span>

                <div class="stat-icon red">
                    ⚑
                </div>

            </div>

            <strong>
                <?= $totalIncidentes ?>
            </strong>

            <small>
                Incidentes de seguridad
            </small>

        </article>

    </section>


    <!-- INFORMACIÓN INFERIOR -->

    <section class="bottom-grid">


        <!-- ESTADO DEL SISTEMA -->

        <article class="panel">

            <div class="panel-heading">

                <div>

                    <h3>Estado del sistema</h3>

                    <p>
                        Información del entorno de desarrollo.
                    </p>

                </div>

                <span class="status-badge">
                    Activo
                </span>

            </div>


            <div class="system-info">

                <div>

                    <span>Base de datos</span>

                    <strong>ti3062-08</strong>

                </div>


                <div>

                    <span>Motor</span>

                    <strong>MySQL / PDO</strong>

                </div>


                <div>

                    <span>Usuarios registrados</span>

                    <strong>
                        <?= $totalUsuarios ?>
                    </strong>

                </div>

            </div>

        </article>


        <!-- MÓDULOS DEL PROYECTO -->

        <article class="panel">

            <div class="panel-heading">

                <div>

                    <h3>Módulos del proyecto</h3>

                    <p>
                        Componentes principales de SGAIR-08.
                    </p>

                </div>

            </div>


            <ul class="module-list">

                <li>

                    <span class="module-point blue-point"></span>

                    Gestión de activos

                </li>


                <li>

                    <span class="module-point orange-point"></span>

                    Gestión de riesgos

                </li>


                <li>

                    <span class="module-point green-point"></span>

                    Gestión de controles

                </li>


                <li>

                    <span class="module-point red-point"></span>

                    Gestión de incidentes

                </li>

            </ul>

        </article>

    </section>

</main>


<!-- FOOTER -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
