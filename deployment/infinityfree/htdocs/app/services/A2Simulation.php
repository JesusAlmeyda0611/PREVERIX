<?php
declare(strict_types=1);

require_once __DIR__ . '/AuditorVacios.php';

final class A2Simulation
{
    public const LABEL = 'SIMULACIÓN SINTÉTICA A2';

    public static function syntheticCustomerEvidence(): array
    {
        return [
            'estado_evidencia' => 'Confirmado por el cliente',
            'estado_vigencia' => 'Vigente con evidencia',
            'fuente_es_simulada' => 1,
        ];
    }

    public static function fullCoverage(array $matrixCells): array
    {
        if (count($matrixCells) !== 9) {
            throw new RuntimeException('La simulación A2 requiere exactamente nueve celdas.');
        }

        $families = [];
        $levels = [];
        $combinations = [];
        $cellIds = [];
        foreach ($matrixCells as &$cell) {
            $cellId = (int) ($cell['celda_matriz_id'] ?? 0);
            $family = trim((string) ($cell['familia'] ?? ''));
            $level = trim((string) ($cell['nivel'] ?? ''));
            $applicable = (int) ($cell['aplicable'] ?? 0);
            $combination = $family . "\0" . $level;

            if (
                $cellId < 1
                || $family === ''
                || $level === ''
                || $applicable !== 1
                || isset($cellIds[$cellId])
                || isset($combinations[$combination])
            ) {
                throw new RuntimeException('La matriz sintética debe contener nueve celdas aplicables y únicas.');
            }

            $cellIds[$cellId] = true;
            $combinations[$combination] = true;
            $families[$family] = true;
            $levels[$level] = true;

            $cell['estado_cobertura'] = AuditorVacios::classify(
                true,
                [self::syntheticCustomerEvidence()]
            );
            $cell['cantidad_cargos'] = 1;
            $cell['cantidad_afirmaciones'] = 1;
            $cell['datos_sinteticos'] = true;
        }
        unset($cell);

        if (count($families) !== 3 || count($levels) !== 3 || count($combinations) !== 9) {
            throw new RuntimeException('La simulación A2 requiere una matriz de tres familias por tres niveles.');
        }

        $allCovered = count(array_filter(
            $matrixCells,
            static fn (array $cell): bool => $cell['estado_cobertura'] === 'Con evidencia del cliente'
        )) === 9;

        return [
            'etiqueta' => self::LABEL,
            'celdas' => $matrixCells,
            'mensaje_cierre' => $allCovered ? AuditorVacios::CLOSURE_MESSAGE : null,
            'es_sintetico' => true,
            'persistido' => false,
        ];
    }
}
