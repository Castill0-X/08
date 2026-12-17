
<?php
$pageTitle = $pageTitle ?? 'Panel de control';
$currentPage = $currentPage ?? 'dashboard';
$extraCss = $extraCss ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | SGAIR-08</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/SGAIR-08/assets/css/style.css">

    <?php foreach ($extraCss as $css): ?>
        <link rel="stylesheet"
              href="/SGAIR-08/assets/css/<?= htmlspecialchars($css, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
</head>

<body>

<div class="layout">

<header class="topbar">

    <div>
        <span class="breadcrumb">
            SGAIR-08 / <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        </span>

        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
    </div>

    <div class="topbar-user">
        <div class="user-avatar">A</div>

        <div>
            <strong>Administrador</strong>
            <span>Entorno local</span>
        </div>
    </div>

</header>
