<?php
declare(strict_types=1);

$restricted = $restrictedModules[$activePage];
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">DEMO PÚBLICA · SOLO CONSULTA</span>
        <h1><?= e($restricted['title']) ?></h1>
        <p>Este módulo está disponible en la versión completa de PREVERIX.</p>
    </div>
</section>

<section class="restricted-card" role="status">
    <span class="restricted-icon" aria-hidden="true">i</span>
    <div>
        <strong>Funcionalidad limitada por el hosting</strong>
        <p><?= e($restricted['description']) ?></p>
        <p><?= e($restricted['complete']) ?></p>
    </div>
</section>

<div class="notice notice-warning">
    <span class="notice-icon" aria-hidden="true">!</span>
    <div>
        <strong>Datos DEMO y modo consulta.</strong>
        Esta publicación no admite registros, correcciones, extracción con IA ni aceptación de planes. Las páginas disponibles muestran exclusivamente información simulada.
    </div>
</div>

<a class="button button-secondary" href="index.php?page=auditoria">Volver al auditor DEMO</a>
