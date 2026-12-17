
<?php
$currentPage = $currentPage ?? 'dashboard';
?>

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">S</div>

        <div>
            <h2>SGAIR-08</h2>
            <span>Gestión de seguridad</span>
        </div>
    </div>

    <div class="menu-label">MENÚ PRINCIPAL</div>

    <nav class="menu">

        <a href="/SGAIR-08/index.php"
           class="menu-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <span>▦</span> Dashboard
        </a>

        <a href="/SGAIR-08/modules/activos/"
           class="menu-item <?= $currentPage === 'activos' ? 'active' : '' ?>">
            <span>▣</span> Activos
        </a>

        <a href="/SGAIR-08/modules/riesgos/"
           class="menu-item <?= $currentPage === 'riesgos' ? 'active' : '' ?>">
            <span>◈</span> Riesgos
        </a>

        <a href="/SGAIR-08/modules/controles/"
           class="menu-item <?= $currentPage === 'controles' ? 'active' : '' ?>">
            <span>◉</span> Controles
        </a>

        <a href="/SGAIR-08/modules/incidentes/"
           class="menu-item <?= $currentPage === 'incidentes' ? 'active' : '' ?>">
            <span>⚑</span> Incidentes
        </a>

    </nav>

    <div class="menu-label">ADMINISTRACIÓN</div>

    <nav class="menu">

        <a href="/SGAIR-08/modules/usuarios/"
           class="menu-item <?= $currentPage === 'usuarios' ? 'active' : '' ?>">
            <span>♙</span> Usuarios
        </a>

        <a href="/SGAIR-08/modules/auditoria/"
           class="menu-item <?= $currentPage === 'auditoria' ? 'active' : '' ?>">
            <span>▤</span> Auditoría
        </a>

        <a href="/SGAIR-08/modules/informes/"
           class="menu-item <?= $currentPage === 'informes' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-pdf"></i> Informes PDF
        </a>

    </nav>

    <div class="sidebar-footer">
        <span class="status-dot"></span>
        Sistema en desarrollo
    </div>

</aside>
