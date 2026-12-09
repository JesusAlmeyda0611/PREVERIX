<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/A2Simulation.php';

function a2Expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$syntheticEvidence = A2Simulation::syntheticCustomerEvidence();
$before = AuditorVacios::classify(true, []);
$after = AuditorVacios::classify(true, [$syntheticEvidence]);
a2Expect($before === 'Sin evidencia', 'La celda sintética debe iniciar sin evidencia.');
a2Expect(
    $after === 'Con evidencia del cliente',
    'Los datos sintéticos aislados deben comprobar la clasificación de evidencia confirmada.'
);
a2Expect(
    $syntheticEvidence['fuente_es_simulada'] === 1,
    'La fixture debe estar identificada como simulada.'
);

$families = ['Cadena de suministro', 'Compras de bienes', 'Materiales y almacenes'];
$levels = ['Gerencia', 'Jefatura / superint.', 'Profesional'];
$cells = [];
$cellId = 1;
foreach ($families as $family) {
    foreach ($levels as $level) {
        $cells[] = [
            'celda_matriz_id' => $cellId++,
            'familia' => $family,
            'nivel' => $level,
            'aplicable' => 1,
        ];
    }
}

$fullCoverage = A2Simulation::fullCoverage($cells);
a2Expect(
    $fullCoverage['es_sintetico'] === true && $fullCoverage['persistido'] === false,
    'La matriz completa debe ser sintética y no persistida.'
);
a2Expect(count($fullCoverage['celdas']) === 9, 'La simulación debe cubrir las nueve celdas.');
foreach ($fullCoverage['celdas'] as $cell) {
    a2Expect(
        $cell['estado_cobertura'] === 'Con evidencia del cliente'
            && $cell['datos_sinteticos'] === true,
        'Cada celda debe usar solo datos sintéticos para ilustrar la cobertura.'
    );
}
a2Expect(
    $fullCoverage['mensaje_cierre'] ===
        'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
    'La vista debe emitir el cierre obligatorio exacto en el escenario sintético completo.'
);

$invalidMatrixRejected = false;
try {
    A2Simulation::fullCoverage(array_slice($cells, 0, 8));
} catch (RuntimeException $exception) {
    $invalidMatrixRejected = true;
}
a2Expect($invalidMatrixRejected, 'La simulación debe rechazar matrices incompletas.');

echo "A2: transición sintética aislada, nueve celdas y cierre obligatorio probados sin MariaDB.\n";
