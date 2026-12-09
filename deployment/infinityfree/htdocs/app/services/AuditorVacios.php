<?php
declare(strict_types=1);

final class AuditorVacios
{
    public const CLOSURE_MESSAGE =
        'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

    private const GAPS = [
        'Sin evidencia',
        'Solo sugerida',
        'Evidencia parcial',
    ];

    private const SUGGESTED_STATES = [
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
    ];

    private const CUSTOMER_STATES = [
        'Confirmado por el cliente',
        'Corroborado por fuentes independientes',
    ];

    public static function audit(PDO $pdo, int $expedienteId): array
    {
        $expeditionQuery = $pdo->prepare(
            'SELECT
                expediente.expediente_id,
                expediente.organizacion_id,
                organizacion.es_simulada
             FROM expedientes AS expediente
             INNER JOIN organizaciones AS organizacion
                ON organizacion.organizacion_id = expediente.organizacion_id
             WHERE expediente.expediente_id = :expediente_id'
        );
        $expeditionQuery->execute([':expediente_id' => $expedienteId]);
        $expedition = $expeditionQuery->fetch();

        if ($expedition === false) {
            throw new RuntimeException('El expediente seleccionado no existe.');
        }

        $organizationId = (int) $expedition['organizacion_id'];
        $organizationIsSimulated = (int) $expedition['es_simulada'];
        if (!in_array($organizationIsSimulated, [0, 1], true)) {
            throw new RuntimeException('La naturaleza de la organización del expediente no es válida.');
        }

        $cellsQuery = $pdo->prepare(
            'SELECT
                celda_matriz_id,
                familia,
                nivel,
                aplicable,
                prioridad,
                estado_investigacion
             FROM celdas_matriz
             WHERE expediente_id = :expediente_id
             ORDER BY celda_matriz_id'
        );
        $cellsQuery->execute([':expediente_id' => $expedienteId]);
        $cells = $cellsQuery->fetchAll();
        $cellById = self::validateMatrix($cells);

        $assertionsQuery = $pdo->prepare(
            'SELECT
                afirmacion.afirmacion_id,
                afirmacion.celda_matriz_id,
                afirmacion.cargo_id,
                afirmacion.sujeto,
                afirmacion.atributo,
                afirmacion.valor,
                afirmacion.estado_evidencia,
                afirmacion.estado_vigencia,
                afirmacion.es_historico,
                afirmacion.fuente_id,
                fuente.es_simulada AS fuente_es_simulada,
                extraccion.cargo_id AS extraccion_cargo_id,
                extraccion.fuente_id AS extraccion_fuente_id,
                extraccion.es_simulada AS extraccion_es_simulada,
                cargo.cargo_id AS cargo_encontrado_id,
                cargo.identificador_visible AS cargo_identificador,
                cargo.es_simulado AS cargo_es_simulado,
                cargo.titulo_original,
                cargo.familia_funcional,
                cargo.nivel,
                cargo_fuente.es_simulada AS cargo_fuente_es_simulada
             FROM afirmaciones AS afirmacion
             INNER JOIN fuentes AS fuente
                ON fuente.fuente_id = afirmacion.fuente_id
             LEFT JOIN afirmacion_extraccion AS extraccion
                ON extraccion.afirmacion_id = afirmacion.afirmacion_id
             LEFT JOIN cargos AS cargo
                ON cargo.cargo_id = COALESCE(afirmacion.cargo_id, extraccion.cargo_id)
             LEFT JOIN fuentes AS cargo_fuente
                ON cargo_fuente.fuente_id = cargo.fuente_id
             WHERE afirmacion.expediente_id = :expediente_id
               AND afirmacion.organizacion_id = :organizacion_id
               AND afirmacion.celda_matriz_id IS NOT NULL
             ORDER BY afirmacion.afirmacion_id'
        );
        $assertionsQuery->execute([
            ':expediente_id' => $expedienteId,
            ':organizacion_id' => $organizationId,
        ]);
        $assertions = $assertionsQuery->fetchAll();

        $cellAssertions = [];
        $inconsistentAssertions = 0;
        foreach ($assertions as $assertion) {
            if (
                (int) $assertion['es_historico'] === 1
                || $assertion['estado_vigencia'] === 'Histórico'
            ) {
                continue;
            }

            $cellId = (int) $assertion['celda_matriz_id'];
            if (!isset($cellById[$cellId])) {
                $inconsistentAssertions++;
                continue;
            }

            $extractionCargoId = $assertion['extraccion_cargo_id'] === null
                ? null
                : (int) $assertion['extraccion_cargo_id'];
            $assertionCargoId = $assertion['cargo_id'] === null
                ? null
                : (int) $assertion['cargo_id'];
            if (
                $assertionCargoId !== null
                && $extractionCargoId !== null
                && $assertionCargoId !== $extractionCargoId
            ) {
                $inconsistentAssertions++;
                continue;
            }
            if (
                $assertion['extraccion_fuente_id'] !== null
                && (int) $assertion['extraccion_fuente_id'] !== (int) $assertion['fuente_id']
            ) {
                $inconsistentAssertions++;
                continue;
            }

            $cargoId = $assertionCargoId ?? $extractionCargoId;
            if ($cargoId === null) {
                continue;
            }

            $cell = $cellById[$cellId];
            if (
                $assertion['cargo_encontrado_id'] === null
                || $assertion['familia_funcional'] !== $cell['familia']
                || $assertion['nivel'] !== $cell['nivel']
            ) {
                $inconsistentAssertions++;
                continue;
            }

            if (!self::matchesNature($assertion, $organizationIsSimulated)) {
                $inconsistentAssertions++;
                continue;
            }

            $cellAssertions[$cellId][] = $assertion;
        }

        $voids = [];
        foreach ($cells as &$cell) {
            $cellId = (int) $cell['celda_matriz_id'];
            $cell['celda_matriz_id'] = $cellId;
            $cell['aplicable'] = (int) $cell['aplicable'] === 1;
            $cell['afirmaciones'] = $cellAssertions[$cellId] ?? [];
            $cell['estado_cobertura'] = self::classify(
                $cell['aplicable'],
                $cell['afirmaciones']
            );
            $cell['cargos'] = self::groupCargos($cell['afirmaciones']);
            $cell['cantidad_cargos'] = count($cell['cargos']);
            $cell['cantidad_afirmaciones'] = count($cell['afirmaciones']);

            if (in_array($cell['estado_cobertura'], self::GAPS, true)) {
                $void = [
                    'celda_matriz_id' => $cellId,
                    'motivo' => self::gapReason($cell['estado_cobertura'], $cell['afirmaciones']),
                    'tarea_correctiva' => self::correctiveTask(
                        (string) $cell['familia'],
                        (string) $cell['nivel']
                    ),
                ];
                $cell['motivo_vacio'] = $void['motivo'];
                $cell['tarea_correctiva'] = $void['tarea_correctiva'];
                $voids[] = $void;
            } else {
                $cell['motivo_vacio'] = null;
                $cell['tarea_correctiva'] = null;
            }
        }
        unset($cell);

        if ($inconsistentAssertions > 0) {
            throw new RuntimeException(
                'No se puede calcular el mapa: se detectaron '
                . $inconsistentAssertions
                . ' afirmación(es) activa(s) con asociaciones de celda, cargo u organización incompatibles.'
            );
        }

        return [
            'expediente_id' => $expedienteId,
            'organizacion_id' => $organizationId,
            'organizacion_simulada' => $organizationIsSimulated === 1,
            'celdas' => $cells,
            'vacios' => $voids,
            'resultado_parcial' => false,
            'resultado_completo' => true,
            'causa_parcial' => null,
            'mensaje_cierre' => $voids === [] ? self::CLOSURE_MESSAGE : null,
        ];
    }

    public static function classify(bool $applicable, array $assertions): string
    {
        if (!$applicable) {
            return 'No aplica';
        }
        if ($assertions === []) {
            return 'Sin evidencia';
        }

        foreach ($assertions as $assertion) {
            if (
                in_array($assertion['estado_evidencia'], self::CUSTOMER_STATES, true)
                && $assertion['estado_vigencia'] === 'Vigente con evidencia'
            ) {
                return 'Con evidencia del cliente';
            }
        }

        foreach ($assertions as $assertion) {
            if (in_array($assertion['estado_evidencia'], [
                'Declarado por el profesional',
                'Reportado por tercero',
            ], true)) {
                return 'Evidencia parcial';
            }
        }

        foreach ($assertions as $assertion) {
            if (!in_array($assertion['estado_evidencia'], self::SUGGESTED_STATES, true)) {
                return 'Evidencia parcial';
            }
        }

        return 'Solo sugerida';
    }

    public static function correctiveTask(string $family, string $level): string
    {
        $queries = [
            'Cadena de suministro|Gerencia' => [
                '"Minera Las Bambas" gerencia cadena de suministro',
                '"Las Bambas" supply chain manager',
            ],
            'Compras de bienes|Jefatura / superint.' => [
                '"Minera Las Bambas" jefe compras de bienes',
                '"Las Bambas" procurement head goods',
            ],
            'Compras de bienes|Profesional' => [
                '"Minera Las Bambas" comprador de materiales industriales',
                '"Las Bambas" industrial materials buyer',
            ],
        ];
        $key = $family . '|' . $level;

        if (isset($queries[$key])) {
            return 'Consultar fuentes oficiales públicas del cliente con las consultas previstas en el D0: '
                . 'ES «' . $queries[$key][0] . '»; EN «' . $queries[$key][1] . '». '
                . 'Registrar un cargo solo si la fuente respalda el título y su asociación con la celda; '
                . 'no usar perfiles personales.';
        }

        return 'Revisar fuentes oficiales públicas del cliente para la familia «' . $family
            . '» y el nivel «' . $level
            . '». El D0 no define consultas específicas para esta celda; no inventar términos de búsqueda '
            . 'ni cargos y no usar perfiles personales.';
    }

    private static function validateMatrix(array $cells): array
    {
        if (count($cells) !== 9) {
            throw new RuntimeException('El expediente debe tener exactamente las nueve celdas de la matriz 3 × 3.');
        }

        $families = [];
        $levels = [];
        $cellById = [];
        $combinations = [];
        foreach ($cells as $cell) {
            $cellId = (int) $cell['celda_matriz_id'];
            $family = (string) $cell['familia'];
            $level = (string) $cell['nivel'];
            $combination = $family . "\0" . $level;
            if (isset($cellById[$cellId]) || isset($combinations[$combination])) {
                throw new RuntimeException('La matriz contiene identificadores o combinaciones duplicadas.');
            }
            $cellById[$cellId] = $cell;
            $combinations[$combination] = true;
            $families[$family] = true;
            $levels[$level] = true;
        }

        if (count($families) !== 3 || count($levels) !== 3 || count($combinations) !== 9) {
            throw new RuntimeException('La matriz del expediente no forma una estructura de 3 × 3.');
        }

        return $cellById;
    }

    private static function matchesNature(array $assertion, int $organizationIsSimulated): bool
    {
        $expected = $organizationIsSimulated;
        $natureFields = [
            'fuente_es_simulada',
            'extraccion_es_simulada',
            'cargo_es_simulado',
            'cargo_fuente_es_simulada',
        ];

        foreach ($natureFields as $field) {
            if ($assertion[$field] !== null && (int) $assertion[$field] !== $expected) {
                return false;
            }
        }

        return true;
    }

    private static function groupCargos(array $assertions): array
    {
        $cargos = [];
        foreach ($assertions as $assertion) {
            $cargoId = (int) $assertion['cargo_encontrado_id'];
            if (!isset($cargos[$cargoId])) {
                $cargos[$cargoId] = [
                    'cargo_id' => $cargoId,
                    'identificador_visible' => $assertion['cargo_identificador'],
                    'titulo_original' => $assertion['titulo_original'],
                    'es_simulado' => (int) $assertion['cargo_es_simulado'] === 1,
                    'afirmaciones' => [],
                ];
            }
            $cargos[$cargoId]['afirmaciones'][] = [
                'afirmacion_id' => (int) $assertion['afirmacion_id'],
                'atributo' => (string) $assertion['atributo'],
                'valor' => (string) $assertion['valor'],
                'estado_evidencia' => (string) $assertion['estado_evidencia'],
                'estado_vigencia' => (string) $assertion['estado_vigencia'],
            ];
        }

        return array_values($cargos);
    }

    private static function gapReason(string $coverage, array $assertions): string
    {
        return match ($coverage) {
            'Sin evidencia' => 'No hay afirmaciones no históricas asociadas explícitamente a un cargo de esta familia y nivel en las fuentes del expediente.',
            'Solo sugerida' => 'Las afirmaciones asociadas son solo sugerencias o están pendientes/en conflicto; no acreditan el cargo como evidencia verificada.',
            'Evidencia parcial' => self::partialReason($assertions),
            default => '',
        };
    }

    private static function partialReason(array $assertions): string
    {
        foreach ($assertions as $assertion) {
            if (in_array($assertion['estado_evidencia'], [
                'Declarado por el profesional',
                'Reportado por tercero',
            ], true)) {
                return 'Hay afirmaciones declaradas o reportadas por terceros, pero ninguna está confirmada por el cliente.';
            }
        }

        return 'Hay afirmaciones asociadas, pero sus estados o vigencia no acreditan evidencia confirmada por el cliente.';
    }
}
