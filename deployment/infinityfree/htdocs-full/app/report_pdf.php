<?php
declare(strict_types=1);

require_once __DIR__ . '/services/SimplePdf.php';

$planId = filter_var(
    $_GET['plan_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if (!is_int($planId)) {
    http_response_code(400);
    exit('Selecciona un plan válido.');
}

try {
    $pdo = require __DIR__ . '/config/database.php';
    $statement = $pdo->prepare(
        'SELECT plan_json, contexto_json, fecha_aceptacion
           FROM planes_r01
          WHERE plan_r01_id = :plan_id
          LIMIT 1'
    );
    $statement->execute([':plan_id' => $planId]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    $statement->closeCursor();
    if (!is_array($row)) {
        http_response_code(404);
        exit('Plan no disponible.');
    }

    $plan = json_decode((string) $row['plan_json'], true, 64, JSON_THROW_ON_ERROR);
    $context = json_decode((string) $row['contexto_json'], true, 64, JSON_THROW_ON_ERROR);
    $case = $context['expediente'];
    $lines = [
        'PREVERIX - Plan estrategico R01',
        'Plan #' . $planId . ' - aceptado ' . (string) $row['fecha_aceptacion'],
        'Cliente: ' . (string) $case['cliente'],
        'Expediente: #' . (int) $case['expediente_id'] . ' - ' . (string) $case['ruta'],
        'Oferta: ' . (string) $case['oferta'],
        'Objetivo: ' . (string) $case['objetivo'],
        '',
        'Plan aceptado:',
    ];
    foreach ($plan['plan_r01'] as $step) {
        $lines[] = (int) $step['paso'] . '. ' . (string) $step['accion'];
        $lines[] = '   ' . (string) $step['cargo_o_canal']
            . ' - ' . (string) $step['confianza']
            . ' - ' . implode(', ', $step['afirmaciones_citadas']);
    }
    $lines[] = '';
    $lines[] = 'Advertencia: ' . (string) $plan['advertencia'];
    $pdf = SimplePdf::create($lines, 'PREVERIX - Reporte R01');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="preverix-r01-' . $planId . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
} catch (Throwable $exception) {
    error_log('[PREVERIX] Error al generar PDF R01: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo generar el reporte.');
}
