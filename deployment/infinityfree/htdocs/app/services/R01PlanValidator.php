<?php
declare(strict_types=1);

require_once __DIR__ . '/AuditorVacios.php';

final class R01PlanValidationException extends RuntimeException
{
    /**
     * @param list<string> $validationErrors
     */
    public function __construct(private array $validationErrors)
    {
        parent::__construct('El plan R01 no superó la validación determinista.');
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->validationErrors;
    }
}

final class R01PlanValidator
{
    private const WARNING =
        'El plan no garantiza una solicitud de cotización.';

    private const EVIDENCE_STATES = [
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario',
    ];

    private const CUSTOMER_EVIDENCE_STATES = [
        'Confirmado por el cliente',
        'Corroborado por fuentes independientes',
    ];

    private const MILESTONES = [
        'registro de proveedor' => '/\b(registro|registrar|alta|inscripci[oó]n).{0,30}proveedor\b/iu',
        'categoría del proveedor' => '/\b(categor[ií]a|rubro|clasificaci[oó]n)\b/iu',
        'interlocutor o canal' => '/\b(interlocutor|cargo|canal oficial|canal|[aá]rea de compras)\b/iu',
        'presentación de la oferta' => '/\b(presentaci[oó]n|presentar|productos|oferta|frp|prfv)\b/iu',
        'requisitos de evaluación' => '/\b(requisit|evaluaci[oó]n|homologaci[oó]n)\b/iu',
        'seguimiento para una eventual solicitud de cotización' => '/\b(seguimiento|rfq|solicitud de cotizaci[oó]n|cotizaci[oó]n)\b/iu',
    ];

    private const CHANNEL_ATTRIBUTES = [
        'canal',
        'portal',
        'proveedor',
        'homologacion',
        'registro',
    ];

    /**
     * @return array{
     *   plan: array<string, mixed>,
     *   context: array<string, mixed>,
     *   references: array<string, array<string, mixed>>
     * }
     */
    public static function validate(PDO $pdo, int $expedienteId, string $json): array
    {
        if ($expedienteId < 1) {
            throw new R01PlanValidationException(['Selecciona un expediente válido.']);
        }
        if ($json === '' || strlen($json) > 50000 || preg_match('//u', $json) !== 1) {
            throw new R01PlanValidationException([
                'El JSON está vacío, supera 50 000 bytes o no tiene codificación UTF-8 válida.',
            ]);
        }

        try {
            $plan = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new R01PlanValidationException(['El contenido no es JSON válido.']);
        }

        $errors = [];
        if (!is_array($plan) || array_is_list($plan)) {
            throw new R01PlanValidationException(['La raíz JSON debe ser un objeto.']);
        }

        self::requireExactKeys(
            $plan,
            ['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'],
            'El objeto raíz',
            $errors
        );
        if (
            !isset($plan['plan_r01'])
            || !is_array($plan['plan_r01'])
            || !array_is_list($plan['plan_r01'])
            || count($plan['plan_r01']) < 5
            || count($plan['plan_r01']) > 8
        ) {
            $errors[] = 'plan_r01 debe ser una lista de cinco a ocho pasos.';
        }
        if (
            !isset($plan['vacios_que_limitan_el_plan'])
            || !is_array($plan['vacios_que_limitan_el_plan'])
            || !array_is_list($plan['vacios_que_limitan_el_plan'])
            || count($plan['vacios_que_limitan_el_plan']) > 9
        ) {
            $errors[] = 'vacios_que_limitan_el_plan debe ser una lista de cero a nueve textos.';
        } elseif (self::hasInvalidTextList($plan['vacios_que_limitan_el_plan'], 700)) {
            $errors[] = 'Cada vacío limitante debe ser un texto UTF-8 no vacío de hasta 700 caracteres.';
        }
        if (($plan['advertencia'] ?? null) !== self::WARNING) {
            $errors[] = 'advertencia debe conservar literalmente: ' . self::WARNING;
        }
        if ($errors !== []) {
            throw new R01PlanValidationException(array_values(array_unique($errors)));
        }

        $normalizedSteps = [];
        $citationIds = [];
        $combinedActions = '';
        foreach ($plan['plan_r01'] as $index => $step) {
            $stepNumber = $index + 1;
            if (!is_array($step) || array_is_list($step)) {
                $errors[] = "El paso {$stepNumber} debe ser un objeto.";
                continue;
            }
            self::requireExactKeys(
                $step,
                [
                    'paso',
                    'accion',
                    'cargo_o_canal',
                    'pertinencia',
                    'confianza',
                    'afirmaciones_citadas',
                    'es_verificacion',
                    'simulado',
                ],
                "El paso {$stepNumber}",
                $errors
            );
            if (!is_int($step['paso'] ?? null) || $step['paso'] !== $stepNumber) {
                $errors[] = "El campo paso debe ser el entero consecutivo {$stepNumber}.";
            }
            if (!self::isText($step['accion'] ?? null, 20, 320)) {
                $errors[] = "El paso {$stepNumber} requiere una acción UTF-8 de 20 a 320 bytes.";
            } else {
                $combinedActions .= "\n" . $step['accion'];
                if (preg_match('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/iu', $step['accion']) === 1) {
                    $errors[] = "El paso {$stepNumber} contiene una dirección de correo; no se aceptan contactos inventados.";
                }
            }
            if (!is_string($step['cargo_o_canal'] ?? null)) {
                $errors[] = "El paso {$stepNumber} debe citar un cargo o canal registrado.";
            } elseif (preg_match('/^(CARGO|CANAL):([1-9][0-9]*)$/D', $step['cargo_o_canal'], $referenceMatch) !== 1) {
                $errors[] = "El paso {$stepNumber} debe usar CARGO:<id> o CANAL:<fuente_id> obtenido de las herramientas MCP.";
            }
            if (!in_array($step['pertinencia'] ?? null, ['alta', 'media', 'baja'], true)) {
                $errors[] = "La pertinencia del paso {$stepNumber} debe ser alta, media o baja.";
            }
            if (
                !is_string($step['confianza'] ?? null)
                || !in_array($step['confianza'], self::EVIDENCE_STATES, true)
            ) {
                $errors[] = "La confianza del paso {$stepNumber} debe ser un estado de evidencia; alta, media y baja solo corresponden a pertinencia.";
            }
            if (
                !is_array($step['afirmaciones_citadas'] ?? null)
                || !array_is_list($step['afirmaciones_citadas'])
                || count($step['afirmaciones_citadas']) < 1
                || count($step['afirmaciones_citadas']) > 3
            ) {
                $errors[] = "El paso {$stepNumber} debe citar de una a tres afirmaciones.";
            } else {
                $stepCitationIds = [];
                foreach ($step['afirmaciones_citadas'] as $citation) {
                    if (
                        !is_string($citation)
                        || preg_match('/^AF:([1-9][0-9]*)$/D', $citation, $citationMatch) !== 1
                    ) {
                        $errors[] = "Las citas del paso {$stepNumber} deben usar AF:<afirmacion_id> devuelto por MCP.";
                        continue;
                    }
                    $citationId = (int) $citationMatch[1];
                    if (in_array($citationId, $stepCitationIds, true)) {
                        $errors[] = "El paso {$stepNumber} repite la cita {$citation}.";
                        continue;
                    }
                    $stepCitationIds[] = $citationId;
                    $citationIds[$citationId] = $citationId;
                }
            }
            if (!is_bool($step['es_verificacion'] ?? null)) {
                $errors[] = "es_verificacion del paso {$stepNumber} debe ser booleano.";
            }
            if (!is_bool($step['simulado'] ?? null)) {
                $errors[] = "simulado del paso {$stepNumber} debe ser booleano.";
            }
            $normalizedSteps[] = $step;
        }

        foreach (self::MILESTONES as $milestone => $pattern) {
            if (preg_match($pattern, $combinedActions) !== 1) {
                $errors[] = "El plan no cubre el hito R01: {$milestone}.";
            }
        }
        if ($errors !== []) {
            throw new R01PlanValidationException(array_values(array_unique($errors)));
        }

        $expeditionQuery = $pdo->prepare(
            'SELECT
                expediente.expediente_id,
                expediente.organizacion_id,
                expediente.cliente,
                expediente.oferta,
                expediente.ruta,
                expediente.objetivo,
                organizacion.es_simulada
             FROM expedientes AS expediente
             INNER JOIN organizaciones AS organizacion
                ON organizacion.organizacion_id = expediente.organizacion_id
             WHERE expediente.expediente_id = :expediente_id
             LIMIT 1'
        );
        $expeditionQuery->execute([':expediente_id' => $expedienteId]);
        $expedition = $expeditionQuery->fetch();
        if ($expedition === false) {
            throw new R01PlanValidationException(['El expediente seleccionado no existe.']);
        }

        try {
            $audit = AuditorVacios::audit($pdo, $expedienteId);
        } catch (RuntimeException $exception) {
            throw new R01PlanValidationException([
                'No se puede validar el plan porque el auditor no pudo completar el expediente: '
                    . $exception->getMessage(),
            ]);
        }

        $expectedVoids = [];
        $cellsById = [];
        foreach ($audit['celdas'] as $cell) {
            $cellsById[(int) $cell['celda_matriz_id']] = $cell;
            if ($cell['motivo_vacio'] !== null) {
                $expectedVoids[] = (string) $cell['familia']
                    . ' × '
                    . (string) $cell['nivel']
                    . ': '
                    . (string) $cell['motivo_vacio'];
            }
        }
        $providedVoids = $plan['vacios_que_limitan_el_plan'];
        if (
            count(array_unique($providedVoids)) !== count($providedVoids)
            || !self::sameStringSet($expectedVoids, $providedVoids)
        ) {
            $errors[] = 'vacios_que_limitan_el_plan debe coincidir exactamente con las celdas y motivos del auditor del expediente.';
        }

        $referenceRows = self::fetchCitationRows($pdo, array_values($citationIds));
        if (count($referenceRows) !== count($citationIds)) {
            $errors[] = 'Una o más afirmaciones citadas no existen en la base.';
        }
        $referencesById = [];
        foreach ($referenceRows as $row) {
            $referencesById[(int) $row['afirmacion_id']] = $row;
        }

        $isSimulatedExpedition = (int) $expedition['es_simulada'] === 1;
        foreach ($normalizedSteps as $index => $step) {
            $stepNumber = $index + 1;
            if (($step['simulado'] ?? null) !== $isSimulatedExpedition) {
                $errors[] = "El paso {$stepNumber} no conserva la naturaleza REAL/DEMO del expediente.";
            }

            $target = is_string($step['cargo_o_canal'] ?? null)
                ? $step['cargo_o_canal']
                : '';
            $targetType = str_starts_with($target, 'CARGO:') ? 'CARGO' : 'CANAL';
            $targetId = (int) substr($target, strlen($targetType) + 1);
            $stepClaims = [];
            $stepEvidenceStates = [];
            foreach ($step['afirmaciones_citadas'] as $citation) {
                if (!is_string($citation) || preg_match('/^AF:([1-9][0-9]*)$/D', $citation, $match) !== 1) {
                    continue;
                }
                $claimId = (int) $match[1];
                $claim = $referencesById[$claimId] ?? null;
                if ($claim === null) {
                    continue;
                }
                $stepClaims[] = $claim;
                $stepEvidenceStates[] = (string) $claim['estado_evidencia'];

                if (
                    (int) $claim['organizacion_id'] !== (int) $expedition['organizacion_id']
                    || (int) $claim['expediente_id'] !== $expedienteId
                ) {
                    $errors[] = "La cita AF:{$claimId} no pertenece al expediente seleccionado.";
                }
                if (
                    (int) $claim['es_historico'] === 1
                    || $claim['estado_vigencia'] === 'Histórico'
                ) {
                    $errors[] = "La cita AF:{$claimId} es histórica y no puede respaldar el plan.";
                }
                if (!self::matchesNature($claim, $isSimulatedExpedition)) {
                    $errors[] = "La cita AF:{$claimId} mezcla datos REAL y DEMO.";
                }
                if (!in_array($claim['estado_evidencia'], self::EVIDENCE_STATES, true)) {
                    $errors[] = "AF:{$claimId} tiene un estado de evidencia no permitido.";
                }
                if (!in_array($claim['estado_vigencia'], [
                    'Vigente con evidencia',
                    'Vigencia pendiente',
                    'Histórico',
                ], true)) {
                    $errors[] = "AF:{$claimId} tiene un estado de vigencia no permitido.";
                }
                if ((string) $claim['estado_evidencia'] !== (string) $step['confianza']) {
                    $errors[] = "La confianza del paso {$stepNumber} no coincide con el estado de evidencia de AF:{$claimId}.";
                }
                if ($targetType === 'CARGO') {
                    $effectiveCargoId = $claim['cargo_id'] !== null
                        ? (int) $claim['cargo_id']
                        : ($claim['extraccion_cargo_id'] === null
                            ? null
                            : (int) $claim['extraccion_cargo_id']);
                    if (
                        $effectiveCargoId !== $targetId
                        || $claim['cargo_encontrado_id'] === null
                        || $claim['celda_matriz_id'] === null
                    ) {
                        $errors[] = "AF:{$claimId} no respalda el cargo {$target}.";
                    } else {
                        $cell = $cellsById[(int) $claim['celda_matriz_id']] ?? null;
                        if (
                            $cell === null
                            || !$cell['aplicable']
                            || $cell['familia'] !== $claim['familia_funcional']
                            || $cell['nivel'] !== $claim['nivel']
                        ) {
                            $errors[] = "El cargo {$target} no pertenece a una celda aplicable de la matriz del expediente.";
                        }
                        if (
                            (int) $claim['cargo_es_vacante'] === 1
                            && $step['es_verificacion'] !== true
                        ) {
                            $errors[] = "El cargo {$target} está marcado como vacante y solo puede originar una verificación.";
                        }
                    }
                } elseif (
                    (int) $claim['fuente_id'] !== $targetId
                    || !self::isChannelAssertion($claim)
                ) {
                    $errors[] = "AF:{$claimId} no respalda el canal {$target} como canal oficial registrado.";
                }
            }

            if ($stepClaims !== []) {
                $distinctStates = array_unique($stepEvidenceStates);
                if (count($distinctStates) !== 1) {
                    $errors[] = "El paso {$stepNumber} cita estados de evidencia distintos; no puede resumirlos con una sola confianza.";
                }
                $hasCurrentCustomerEvidence = count(array_filter(
                    $stepClaims,
                    static fn (array $claim): bool => in_array(
                        $claim['estado_evidencia'],
                        self::CUSTOMER_EVIDENCE_STATES,
                        true
                    ) && $claim['estado_vigencia'] === 'Vigente con evidencia'
                )) === count($stepClaims);
                if (!$hasCurrentCustomerEvidence && $step['es_verificacion'] !== true) {
                    $errors[] = "El paso {$stepNumber} debe ser una tarea de verificación porque su evidencia no está confirmada y vigente.";
                }
                if (
                    !$hasCurrentCustomerEvidence
                    && preg_match(
                        '/\b(contactar|contacto directo|llamar|escribir a|enviar (?:un )?correo|enviar email|agendar|reunirse|mensaje a)\b/iu',
                        (string) $step['accion']
                    ) === 1
                ) {
                    $errors[] = "El paso {$stepNumber} propone contacto directo con evidencia no confirmada; conviértelo en una verificación.";
                }
            }
        }

        if ($errors !== []) {
            throw new R01PlanValidationException(array_values(array_unique($errors)));
        }

        $normalizedPlan = [
            'plan_r01' => $normalizedSteps,
            'vacios_que_limitan_el_plan' => array_values($providedVoids),
            'advertencia' => self::WARNING,
        ];
        $referenceSnapshot = [];
        foreach ($referencesById as $claimId => $row) {
            $referenceSnapshot['AF:' . $claimId] = [
                'afirmacion_id' => $claimId,
                'atributo' => (string) $row['atributo'],
                'valor' => (string) $row['valor'],
                'estado_evidencia' => (string) $row['estado_evidencia'],
                'estado_vigencia' => (string) $row['estado_vigencia'],
                'fuente_id' => (int) $row['fuente_id'],
                'fuente' => $row['fuente_identificador'] === null
                    ? 'Fuente #' . (int) $row['fuente_id']
                    : (string) $row['fuente_identificador'],
                'tipo_fuente' => (string) $row['tipo_fuente'],
                'simulado' => (int) $row['fuente_es_simulada'] === 1,
                'cargo_id' => $row['cargo_encontrado_id'] === null
                    ? null
                    : (int) $row['cargo_encontrado_id'],
                'cargo_vacante' => $row['cargo_es_vacante'] === null
                    ? null
                    : (int) $row['cargo_es_vacante'] === 1,
                'cargo' => $row['cargo_titulo'] === null
                    ? null
                    : (string) $row['cargo_titulo'],
                'familia' => $row['familia_funcional'] === null
                    ? null
                    : (string) $row['familia_funcional'],
                'nivel' => $row['nivel'] === null ? null : (string) $row['nivel'],
            ];
        }

        $auditSnapshot = array_map(
            static fn (array $cell): array => [
                'celda_matriz_id' => (int) $cell['celda_matriz_id'],
                'familia' => (string) $cell['familia'],
                'nivel' => (string) $cell['nivel'],
                'aplicable' => (bool) $cell['aplicable'],
                'prioridad' => (string) $cell['prioridad'],
                'estado_cobertura' => (string) $cell['estado_cobertura'],
                'cantidad_cargos' => (int) $cell['cantidad_cargos'],
                'cantidad_afirmaciones' => (int) $cell['cantidad_afirmaciones'],
                'motivo_vacio' => $cell['motivo_vacio'],
                'tarea_correctiva' => $cell['tarea_correctiva'],
            ],
            $audit['celdas']
        );

        return [
            'plan' => $normalizedPlan,
            'context' => [
                'expediente' => [
                    'expediente_id' => (int) $expedition['expediente_id'],
                    'organizacion_id' => (int) $expedition['organizacion_id'],
                    'cliente' => (string) $expedition['cliente'],
                    'oferta' => (string) $expedition['oferta'],
                    'ruta' => (string) $expedition['ruta'],
                    'objetivo' => (string) $expedition['objetivo'],
                    'simulado' => $isSimulatedExpedition,
                ],
                'celdas' => $auditSnapshot,
                'referencias' => $referenceSnapshot,
            ],
            'references' => $referenceSnapshot,
        ];
    }

    /**
     * @param array<string, mixed> $actual
     * @param list<string> $expected
     * @param list<string> $errors
     */
    private static function requireExactKeys(
        array $actual,
        array $expected,
        string $label,
        array &$errors
    ): void {
        $actualKeys = array_keys($actual);
        sort($actualKeys);
        sort($expected);
        if ($actualKeys !== $expected) {
            $errors[] = "{$label} no coincide con el contrato JSON de la sección 4.4.";
        }
    }

    private static function isText(mixed $value, int $minimumBytes, int $maximumBytes): bool
    {
        return is_string($value)
            && trim($value) !== ''
            && strlen($value) >= $minimumBytes
            && strlen($value) <= $maximumBytes
            && preg_match('//u', $value) === 1;
    }

    private static function hasInvalidTextList(array $values, int $maximumBytes): bool
    {
        foreach ($values as $value) {
            if (!self::isText($value, 1, $maximumBytes)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $expected
     * @param list<string> $actual
     */
    private static function sameStringSet(array $expected, array $actual): bool
    {
        sort($expected);
        sort($actual);
        return $expected === $actual;
    }

    /**
     * @param list<int> $citationIds
     * @return list<array<string, mixed>>
     */
    private static function fetchCitationRows(PDO $pdo, array $citationIds): array
    {
        if ($citationIds === []) {
            return [];
        }
        $placeholders = [];
        $parameters = [];
        foreach (array_values($citationIds) as $index => $citationId) {
            $placeholder = ':citation_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = $citationId;
        }

        $query = $pdo->prepare(
            'SELECT
                afirmacion.afirmacion_id,
                afirmacion.organizacion_id,
                afirmacion.expediente_id,
                afirmacion.fuente_id,
                afirmacion.cargo_id,
                afirmacion.celda_matriz_id,
                afirmacion.atributo,
                afirmacion.valor,
                afirmacion.estado_evidencia,
                afirmacion.estado_vigencia,
                afirmacion.es_historico,
                fuente.identificador_visible AS fuente_identificador,
                fuente.tipo_fuente,
                fuente.es_simulada AS fuente_es_simulada,
                extraccion.cargo_id AS extraccion_cargo_id,
                extraccion.fuente_id AS extraccion_fuente_id,
                extraccion.es_simulada AS extraccion_es_simulada,
                cargo.cargo_id AS cargo_encontrado_id,
                cargo.titulo_original AS cargo_titulo,
                cargo.es_simulado AS cargo_es_simulado,
                cargo.es_vacante AS cargo_es_vacante,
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
             WHERE afirmacion.afirmacion_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY afirmacion.afirmacion_id'
        );
        $query->execute($parameters);
        return $query->fetchAll();
    }

    private static function matchesNature(array $claim, bool $isSimulated): bool
    {
        $expected = $isSimulated ? 1 : 0;
        foreach ([
            'fuente_es_simulada',
            'extraccion_es_simulada',
            'cargo_es_simulado',
            'cargo_fuente_es_simulada',
        ] as $field) {
            if ($claim[$field] !== null && (int) $claim[$field] !== $expected) {
                return false;
            }
        }

        return true;
    }

    private static function isChannelAssertion(array $claim): bool
    {
        if (
            (int) $claim['fuente_es_simulada'] === 0
            && $claim['tipo_fuente'] !== 'Oficial de la organización'
        ) {
            return false;
        }
        if (
            (int) $claim['fuente_es_simulada'] === 1
            && $claim['tipo_fuente'] !== 'Simulada'
        ) {
            return false;
        }

        $attribute = strtolower((string) $claim['atributo']);
        foreach (self::CHANNEL_ATTRIBUTES as $term) {
            if (str_contains($attribute, $term)) {
                return true;
            }
        }

        return false;
    }
}
