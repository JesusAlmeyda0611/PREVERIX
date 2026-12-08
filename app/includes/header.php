<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#142d3b">
    <title><?= e($pageTitle) ?> | PREVERIX</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" aria-label="Navegación principal">
        <a class="brand" href="index.php" aria-label="PREVERIX, ficha del expediente">
            <span class="brand-mark" aria-hidden="true">P</span>
            <span class="brand-name">PREVERIX</span>
        </a>

        <div class="workspace-label">ESPACIO DE TRABAJO</div>
        <div class="workspace-card">
            <span class="workspace-indicator" aria-hidden="true"></span>
            <span>
                <strong>Inteligencia comercial</strong>
                <small>Expediente individual</small>
            </span>
        </div>

        <nav class="side-nav">
            <div class="nav-section-label">DÍA 3</div>
            <a class="nav-item <?= $activePage === 'expediente' ? 'is-active' : '' ?>"
               href="index.php" <?= $activePage === 'expediente' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">01</span>
                <span>Ficha del expediente</span>
            </a>
            <a class="nav-item <?= $activePage === 'directorio' ? 'is-active' : '' ?>"
               href="index.php?page=directorio" <?= $activePage === 'directorio' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">02</span>
                <span>Directorio</span>
            </a>
            <?php if ($activePage === 'evidencias'): ?>
                <a class="nav-item is-active" href="index.php?page=evidencias" aria-current="page">
                    <span class="nav-icon" aria-hidden="true">03</span>
                    <span>Detalle con evidencia</span>
                </a>
            <?php else: ?>
                <span class="nav-item is-disabled" aria-disabled="true">
                    <span class="nav-icon" aria-hidden="true">03</span>
                    <span>Evidencias</span>
                    <small>Posterior</small>
                </span>
            <?php endif; ?>
            <a class="nav-item <?= $activePage === 'afirmaciones' ? 'is-active' : '' ?>"
               href="index.php?page=afirmaciones" <?= $activePage === 'afirmaciones' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">04</span>
                <span>Afirmaciones</span>
            </a>
            <div class="nav-section-label nav-section-day4">DÍA 4</div>
            <a class="nav-item <?= $activePage === 'extractor' ? 'is-active' : '' ?>"
               href="index.php?page=extractor" <?= $activePage === 'extractor' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">05</span>
                <span>Extraer afirmaciones</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <span class="sidebar-caption">PMV PREVERIX</span>
            <span class="sidebar-version"><?=
                match ($activePage) {
                    'directorio' => 'Directorio P2 · acceso local',
                    'evidencias' => 'Detalle P3 · acceso local',
                    'afirmaciones' => 'Afirmaciones P4 · acceso local',
                    'extractor' => 'Extractor Día 4 · previsualización',
                    default => 'Ficha P1 · acceso local',
                }
            ?></span>
        </div>
    </aside>

    <div class="main-shell">
        <header class="topbar">
            <div class="breadcrumb">
                <span>PREVERIX</span>
                <span class="breadcrumb-divider" aria-hidden="true">/</span>
                <strong><?= e($pageTitle) ?></strong>
            </div>
            <div class="topbar-right">
                <span class="local-badge"><span aria-hidden="true"></span> Entorno local</span>
                <span class="user-mark" aria-label="Usuario">AC</span>
            </div>
        </header>

        <main class="page-content">
