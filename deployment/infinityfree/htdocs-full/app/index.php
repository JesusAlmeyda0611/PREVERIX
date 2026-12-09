<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = $_GET['page'] ?? 'expediente';
if (!is_string($page)) {
    http_response_code(400);
    exit('Solicitud inválida.');
}
$modules = [
    'expediente' => __DIR__ . '/modules/expediente.php',
    'directorio' => __DIR__ . '/modules/directorio.php',
    'evidencias' => __DIR__ . '/modules/evidencias.php',
    'auditoria' => __DIR__ . '/modules/auditoria.php',
    'simulacion-a2' => __DIR__ . '/modules/simulacion_a2.php',
    'afirmaciones' => __DIR__ . '/modules/afirmaciones.php',
    'extractor' => __DIR__ . '/modules/extractor.php',
    'estratega' => __DIR__ . '/modules/estratega.php',
    'reporte-r01' => __DIR__ . '/modules/reporte_r01.php',
    'login' => __DIR__ . '/modules/login.php',
];

$writeModules = ['expediente', 'afirmaciones', 'extractor', 'estratega'];
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($page === 'logout') {
    if ($requestMethod !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Método no permitido.');
    }
    require_once __DIR__ . '/services/Auth.php';
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('Solicitud inválida.');
    }
    Auth::logout();
    header('Location: index.php', true, 303);
    exit;
}

if ($requestMethod !== 'GET'
    && $requestMethod !== 'HEAD'
    && !($requestMethod === 'POST' && in_array($page, ['login', ...$writeModules], true))
) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit('Método no permitido.');
}

if (in_array($page, $writeModules, true)) {
    require_once __DIR__ . '/services/Auth.php';
    Auth::requireAuthenticated();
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
