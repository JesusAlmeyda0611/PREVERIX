<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit('Método no permitido.');
}

$page = $_GET['page'] ?? 'expediente';
$modules = [
    'expediente' => __DIR__ . '/modules/expediente.php',
    'directorio' => __DIR__ . '/modules/directorio.php',
    'evidencias' => __DIR__ . '/modules/evidencias.php',
    'auditoria' => __DIR__ . '/modules/auditoria.php',
    'simulacion-a2' => __DIR__ . '/modules/simulacion_a2.php',
];

$restrictedModules = [
    'afirmaciones' => [
        'title' => 'Afirmaciones P4',
        'description' => 'El registro y la corrección de afirmaciones requieren procedimientos almacenados, triggers y permisos administrativos que InfinityFree no permite en hosting gratuito.',
        'complete' => 'En la versión completa, P4 registra nuevas versiones, conserva el historial y aplica las reglas de evidencia mediante procedimientos autorizados.',
    ],
    'extractor' => [
        'title' => 'Extractor con Gemini',
        'description' => 'La extracción con IA requiere Gemini, procedimientos de persistencia y permisos de escritura que no se habilitan en esta demo pública.',
        'complete' => 'En la versión completa, Gemini propone datos, PHP verifica cada regla y la persistencia ocurre solo después de la confirmación humana.',
    ],
    'estratega' => [
        'title' => 'Importador del plan R01',
        'description' => 'La importación y aceptación de planes R01 requieren escritura en la base, procedimientos autorizados y controles administrativos no disponibles en InfinityFree.',
        'complete' => 'En la versión completa, el agente consulta MCP, propone un plan con citas verificables y una persona acepta el plan después de la validación determinista.',
    ],
    'reporte-r01' => [
        'title' => 'Reporte R01',
        'description' => 'El reporte completo depende de un plan R01 aceptado y de operaciones de escritura que permanecen deshabilitadas en la demo pública.',
        'complete' => 'En la versión completa, el reporte conserva la fotografía de evidencia del plan aceptado y permite imprimirlo localmente.',
    ],
];

if (is_string($page) && isset($restrictedModules[$page])) {
    $pageTitle = $restrictedModules[$page]['title'];
    $activePage = $page;
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/restricted.php';
    require __DIR__ . '/includes/footer.php';
    exit;
}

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
