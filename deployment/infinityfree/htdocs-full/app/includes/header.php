<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/Auth.php';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#142d3b">
    <title><?= e($pageTitle) ?> | PREVERIX</title>
    <link rel="stylesheet" href="assets/css/app.css?v=<?= e((string) filemtime(__DIR__ . '/../assets/css/app.css')) ?>">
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
            <div class="nav-section-label nav-section-day5">DÍA 5</div>
            <a class="nav-item <?= $activePage === 'auditoria' ? 'is-active' : '' ?>"
               href="index.php?page=auditoria" <?= $activePage === 'auditoria' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">06</span>
                <span>Auditor y mapa</span>
            </a>
            <a class="nav-item <?= $activePage === 'simulacion-a2' ? 'is-active' : '' ?>"
               href="index.php?page=simulacion-a2" <?= $activePage === 'simulacion-a2' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">07</span>
                <span>Simulación A2</span>
            </a>
            <a class="nav-item <?= $activePage === 'estratega' ? 'is-active' : '' ?>"
               href="index.php?page=estratega" <?= $activePage === 'estratega' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">08</span>
                <span>Importar plan R01</span>
            </a>
            <a class="nav-item <?= $activePage === 'reporte-r01' ? 'is-active' : '' ?>"
               href="index.php?page=reporte-r01" <?= $activePage === 'reporte-r01' ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">09</span>
                <span>Reporte R01</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <span class="sidebar-caption">PMV PREVERIX</span>
            <span class="sidebar-version"><?=
                match ($activePage) {
                    'directorio' => 'Directorio P2 · acceso local',
                    'evidencias' => 'Detalle P3 · acceso local',
                    'afirmaciones' => 'Afirmaciones P4 · acceso local',
                    'extractor' => 'Extractor Día 4 · edición protegida',
                    'auditoria' => 'Auditor Día 5 · cobertura de matriz',
                    'simulacion-a2' => 'A2 · escenario sintético',
                    'estratega' => 'Estratega R01 · edición protegida',
                    'reporte-r01' => 'Reporte R01 · PDF generado',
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
                <span class="local-badge"><span aria-hidden="true"></span> Demo pública</span>
                <?php if (Auth::isAuthenticated()): ?>
                    <form method="post" action="index.php?page=logout">
                        <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                        <button class="button button-secondary button-small" type="submit">Cerrar sesión</button>
                    </form>
                <?php else: ?>
                    <a class="button button-secondary button-small" href="index.php?page=login">Ingresar para editar</a>
                <?php endif; ?>
                <span class="user-mark" aria-label="Usuario">AC</span>
            </div>
        </header>

        <main class="page-content">
            <div class="demo-banner" role="note">
                <strong>Versión pública DEMO</strong>
                <span>Datos exclusivamente simulados · consulta pública · escritura protegida por autenticación.</span>
            </div>
