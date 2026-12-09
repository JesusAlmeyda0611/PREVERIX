<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = $_GET['page'] ?? 'expediente';
$modules = [
    'expediente' => __DIR__ . '/modules/expediente.php',
    'directorio' => __DIR__ . '/modules/directorio.php',
    'evidencias' => __DIR__ . '/modules/evidencias.php',
    'afirmaciones' => __DIR__ . '/modules/afirmaciones.php',
    'extractor' => __DIR__ . '/modules/extractor.php',
    'auditoria' => __DIR__ . '/modules/auditoria.php',
    'simulacion-a2' => __DIR__ . '/modules/simulacion_a2.php',
    'estratega' => __DIR__ . '/modules/estratega.php',
    'reporte-r01' => __DIR__ . '/modules/reporte_r01.php',
];

if (!is_string($page) || !isset($modules[$page])) {
    http_response_code(404);
    $pageTitle = 'Página no encontrada';
    $activePage = '';
    require __DIR__ . '/includes/header.php';
    echo '<section class="empty-state" role="status"><h1>Página no encontrada</h1><p>La ruta solicitada no está disponible.</p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$activePage = $page;
require $modules[$page];
