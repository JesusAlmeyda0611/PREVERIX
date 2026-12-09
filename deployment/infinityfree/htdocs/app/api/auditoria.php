<?php
declare(strict_types=1);

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_THROW_ON_ERROR
    );
    exit;
};

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    $respond(405, [
        'ok' => false,
        'error' => 'Método no permitido. Utiliza GET.',
    ]);
}

$rawExpeditionId = $_GET['expediente_id'] ?? null;
if (!is_string($rawExpeditionId) || trim($rawExpeditionId) === '') {
    $respond(400, [
        'ok' => false,
        'error' => 'El parámetro expediente_id es obligatorio y debe ser un entero positivo.',
    ]);
}

$expeditionId = filter_var(
    $rawExpeditionId,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($expeditionId === false) {
    $respond(400, [
        'ok' => false,
        'error' => 'El parámetro expediente_id debe ser un entero positivo.',
    ]);
}

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';
    require_once dirname(__DIR__) . '/services/AuditorVacios.php';

    $audit = AuditorVacios::audit($pdo, $expeditionId);
    $requiredAuditKeys = [
        'expediente_id',
        'organizacion_id',
        'organizacion_simulada',
        'celdas',
        'vacios',
        'resultado_parcial',
        'resultado_completo',
        'causa_parcial',
        'mensaje_cierre',
    ];
    foreach ($requiredAuditKeys as $key) {
        if (!array_key_exists($key, $audit)) {
            throw new RuntimeException('La respuesta del auditor no contiene las claves requeridas.');
        }
    }

    $voids = [];
    foreach ($audit['celdas'] as $cell) {
        foreach ([
            'familia',
            'nivel',
            'prioridad',
            'estado_cobertura',
            'motivo_vacio',
            'tarea_correctiva',
        ] as $key) {
            if (!array_key_exists($key, $cell)) {
                throw new RuntimeException('Una celda del auditor no contiene las claves requeridas.');
            }
        }

        if (
            !is_string($cell['motivo_vacio'])
            || !is_string($cell['tarea_correctiva'])
        ) {
            continue;
        }

        $voids[] = [
            'familia' => (string) $cell['familia'],
            'nivel' => (string) $cell['nivel'],
            'prioridad' => (string) $cell['prioridad'],
            'estado_cobertura' => (string) $cell['estado_cobertura'],
            'motivo' => $cell['motivo_vacio'],
            'tarea_correctiva' => $cell['tarea_correctiva'],
        ];
    }

    $respond(200, [
        'ok' => true,
        'expediente_id' => (int) $audit['expediente_id'],
        'naturaleza' => $audit['organizacion_simulada'] ? 'DEMO' : 'REAL',
        'organizacion_simulada' => (bool) $audit['organizacion_simulada'],
        'total_celdas' => count($audit['celdas']),
        'total_vacios' => count($voids),
        'hay_vacios' => $voids !== [],
        'vacios' => $voids,
        'mensaje_cierre' => $audit['mensaje_cierre'],
        'resultado_parcial' => (bool) $audit['resultado_parcial'],
        'resultado_completo' => (bool) $audit['resultado_completo'],
        'causa_parcial' => $audit['causa_parcial'],
    ]);
} catch (PDOException $exception) {
    error_log(
        '[PREVERIX API auditoria] PDOException: '
        . $exception->getMessage()
    );
    $respond(500, [
        'ok' => false,
        'error' => 'No se pudo completar la auditoría.',
    ]);
} catch (RuntimeException $exception) {
    error_log(
        '[PREVERIX API auditoria] RuntimeException: '
        . $exception->getMessage()
    );
    if ($exception->getMessage() === 'El expediente seleccionado no existe.') {
        $respond(404, [
            'ok' => false,
            'error' => 'El expediente solicitado no existe.',
        ]);
    }

    $respond(500, [
        'ok' => false,
        'error' => 'No se pudo completar la auditoría.',
    ]);
} catch (Throwable $exception) {
    error_log(
        '[PREVERIX API auditoria] Throwable: '
        . $exception->getMessage()
    );
    $respond(500, [
        'ok' => false,
        'error' => 'No se pudo completar la auditoría.',
    ]);
}