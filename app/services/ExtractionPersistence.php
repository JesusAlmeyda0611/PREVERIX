<?php
declare(strict_types=1);

final class ExtractionPersistence
{
    public function __construct(private PDO $connection)
    {
    }

    public function assertSchemaReady(): void
    {
        $statement = $this->connection->query(
            "SELECT
                (
                    SELECT COUNT(*)
                      FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'cargos'
                       AND COLUMN_NAME IN ('familia_funcional', 'nivel')
                       AND IS_NULLABLE = 'YES'
                ) AS nullable_columns,
                (
                    SELECT ROUTINE_COMMENT
                      FROM information_schema.ROUTINES
                     WHERE ROUTINE_SCHEMA = DATABASE()
                       AND ROUTINE_NAME = 'registrar_extraccion_verificada'
                       AND ROUTINE_TYPE = 'PROCEDURE'
                     LIMIT 1
                ) AS procedure_comment"
        );
        $schema = $statement->fetch();
        if (!is_array($schema)
            || (int) $schema['nullable_columns'] !== 2
            || $schema['procedure_comment'] !== 'preverix_extraction_nullable_v1'
        ) {
            throw new RuntimeException(
                'La persistencia requiere database/migracion_dia4_ajustes.sql aplicada y verificada; no se guardó ningún registro.'
            );
        }
    }

    public function resolveOrganizationContext(array $source): array
    {
        $sourceIsSimulated = filter_var(
            $source['es_simulada'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!in_array($sourceIsSimulated, [0, 1], true)) {
            throw new RuntimeException('La fuente no tiene una clasificación de naturaleza válida.');
        }

        $organizationId = $sourceIsSimulated === 1 ? 2 : 1;
        $organizationQuery = $this->connection->prepare(
            'SELECT organizacion_id, identificador_visible, es_simulada
             FROM organizaciones
             WHERE organizacion_id = :organizacion_id'
        );
        $organizationQuery->execute([':organizacion_id' => $organizationId]);
        $organization = $organizationQuery->fetch(PDO::FETCH_ASSOC) ?: null;
        $organizationQuery->closeCursor();

        if ($organization === null) {
            if ($sourceIsSimulated === 1) {
                return [
                    'organizacion_id' => $organizationId,
                    'expediente_id' => null,
                ];
            }

            throw new RuntimeException('No existe la organización real ID 1 para la fuente seleccionada.');
        }

        if ((int) $organization['es_simulada'] !== $sourceIsSimulated
            || ($sourceIsSimulated === 1
                && $organization['identificador_visible'] !== 'DEMO-ORG-DIA4')
        ) {
            throw new RuntimeException(
                'La organización de destino no coincide con la naturaleza o el identificador de la fuente.'
            );
        }

        if ($sourceIsSimulated === 1) {
            return [
                'organizacion_id' => $organizationId,
                'expediente_id' => null,
            ];
        }

        $expedientQuery = $this->connection->prepare(
            'SELECT expediente_id, organizacion_id
             FROM expedientes
             WHERE organizacion_id = :organizacion_id
             ORDER BY expediente_id ASC
             LIMIT 1'
        );
        $expedientQuery->execute([':organizacion_id' => $organizationId]);
        $expedient = $expedientQuery->fetch(PDO::FETCH_ASSOC) ?: null;
        $expedientQuery->closeCursor();

        if ($expedient === null
            || (int) $expedient['organizacion_id'] !== $organizationId
        ) {
            throw new RuntimeException('No existe un expediente asociado a la organización real ID 1.');
        }

        return [
            'organizacion_id' => $organizationId,
            'expediente_id' => (int) $expedient['expediente_id'],
        ];
    }

    public static function persistenceOrder(array $accepted): array
    {
        $items = [];
        $position = 0;
        foreach ($accepted as $index => $item) {
            $claim = $item['afirmacion'] ?? null;
            if (!$claim instanceof stdClass) {
                throw new InvalidArgumentException('La propuesta aceptada no tiene una afirmación válida.');
            }
            $items[] = [
                'index' => $index,
                'priority' => $claim->sujeto_tipo === 'cargo' ? 0 : 1,
                'position' => $position++,
            ];
        }

        usort(
            $items,
            static fn (array $left, array $right): int =>
                [$left['priority'], $left['position']]
                <=> [$right['priority'], $right['position']]
        );

        return array_column($items, 'index');
    }

    /** Construye los datos de entidad solo a partir de evidencia aceptada y literal. */
    public static function buildEntityPayloads(
        array $accepted,
        string $sourceText,
        ExtractionVerifier $verifier
    ): array {
        $groups = [];
        foreach ($accepted as $item) {
            $claim = $item['afirmacion'] ?? null;
            if (!$claim instanceof stdClass) {
                throw new InvalidArgumentException('La propuesta aceptada no tiene una afirmación válida.');
            }

            $key = self::normalizeSubject($claim->sujeto);
            if (isset($groups[$key]) && $groups[$key]['tipo'] !== $claim->sujeto_tipo) {
                throw new RuntimeException(
                    'El mismo sujeto normalizado fue clasificado con tipos de entidad distintos.'
                );
            }
            $groups[$key]['sujeto'] = $groups[$key]['sujeto'] ?? $claim->sujeto;
            $groups[$key]['tipo'] = $claim->sujeto_tipo;
            $groups[$key]['afirmaciones'][] = $claim;
        }

        $cargoPayloads = [];
        foreach ($groups as $key => $group) {
            if ($group['tipo'] !== 'cargo') {
                continue;
            }

            $titles = array_values(array_filter(
                $group['afirmaciones'],
                static fn (stdClass $claim): bool => $claim->atributo === 'titulo'
            ));
            $titleValues = array_values(array_unique(array_map(
                static fn (stdClass $claim): string => $claim->valor,
                $titles
            )));
            if (count($titleValues) !== 1 || $titles[0]->es_inferencia
                || !$verifier->vr2ContainsLiteral($sourceText, $titles[0]->valor)
            ) {
                throw new RuntimeException(
                    'No se puede persistir el cargo sin un título original único y explícito en la fuente.'
                );
            }

            $cargoPayloads[$key] = [
                'titulo_original' => $titles[0]->valor,
                'idioma_titulo' => $titles[0]->idioma,
                'traduccion_titulo' => $titles[0]->traduccion_es,
                'es_vacante' => array_reduce(
                    $group['afirmaciones'],
                    static fn (bool $isVacancy, stdClass $claim): bool => $isVacancy || $claim->es_vacante,
                    false
                ),
                'familia_funcional' => self::singleLiteralValue(
                    $group['afirmaciones'],
                    'familia',
                    $sourceText,
                    $verifier
                ),
                'nivel' => self::singleLiteralValue(
                    $group['afirmaciones'],
                    'nivel',
                    $sourceText,
                    $verifier
                ),
            ];
        }

        return $cargoPayloads;
    }

    public function saveAccepted(
        array $item,
        array $source,
        string $sourceText,
        array $instructions,
        int $organizationId,
        ?int $expedientId,
        array $cargoPayloads
    ): array {
        $claim = $item['afirmacion'] ?? null;
        if (!$claim instanceof stdClass) {
            throw new InvalidArgumentException('La propuesta aceptada no tiene una afirmación válida.');
        }

        $subjectKey = self::normalizeSubject($claim->sujeto);
        $newCargo = $claim->sujeto_tipo === 'cargo'
            ? ($cargoPayloads[$subjectKey] ?? null)
            : null;
        if ($claim->sujeto_tipo === 'cargo' && !is_array($newCargo)) {
            throw new RuntimeException('Faltan datos verificables para crear el cargo de la afirmación.');
        }

        $newPerson = $claim->sujeto_tipo === 'persona'
            ? ['nombre' => $claim->sujeto]
            : null;
        $isVacancy = $claim->sujeto_tipo === 'cargo'
            && (bool) $newCargo['es_vacante'];
        $isPersonLink = $claim->atributo === 'vinculo'
            && $claim->sujeto_tipo === 'persona';
        $linkedCargoId = null;
        if ($claim->atributo === 'vinculo' && !$isPersonLink) {
            throw new RuntimeException('Solo una afirmación explícita de persona puede crear un vínculo.');
        }
        if ($isPersonLink) {
            if (($item['crea_vinculo'] ?? false) !== true || $claim->es_vacante) {
                throw new RuntimeException('El vínculo no fue aceptado como relación explícita verificable.');
            }
            $linkedCargoId = $this->findCargoForVerifiedLink($claim, $source, $sourceText);
        } elseif (($item['crea_vinculo'] ?? false) === true) {
            throw new RuntimeException('La afirmación no autoriza la creación de un vínculo.');
        }
        $createsLink = $isPersonLink && $linkedCargoId !== null;

        $parameters = [
            $organizationId,
            $expedientId,
            (int) $source['fuente_id'],
            $claim->sujeto_tipo,
            $claim->sujeto,
            $claim->atributo,
            $claim->valor,
            $claim->texto_literal,
            $sourceText,
            json_encode(array_values($instructions), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $claim->idioma,
            $claim->traduccion_es,
            $claim->es_inferencia ? 1 : 0,
            $isVacancy ? 1 : 0,
            $linkedCargoId,
            null,
            $newCargo === null
                ? null
                : json_encode([
                    'titulo_original' => $newCargo['titulo_original'],
                    'idioma_titulo' => $newCargo['idioma_titulo'],
                    'traduccion_titulo' => $newCargo['traduccion_titulo'],
                    'familia_funcional' => $newCargo['familia_funcional'],
                    'nivel' => $newCargo['nivel'],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $newPerson === null
                ? null
                : json_encode($newPerson, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $createsLink ? 1 : 0,
            null,
        ];

        $this->connection->exec(
            'SET @preverix_extraction_assertion_id = NULL,
                 @preverix_extraction_inserted = 0,
                 @preverix_extraction_discarded = 0,
                 @preverix_extraction_discard_code = NULL,
                 @preverix_extraction_discard_reason = NULL'
        );
        $call = $this->connection->prepare(
            'CALL registrar_extraccion_verificada(
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                @preverix_extraction_assertion_id,
                @preverix_extraction_inserted,
                @preverix_extraction_discarded,
                @preverix_extraction_discard_code,
                @preverix_extraction_discard_reason
            )'
        );

        try {
            $call->execute($parameters);
        } catch (PDOException $exception) {
            if (!$this->isDuplicateKeyViolation($exception)
                || !$this->sameAssertionExists($claim, (int) $source['fuente_id'])
            ) {
                throw $exception;
            }

            return ['status' => 'duplicate', 'assertion_id' => null];
        } finally {
            $call->closeCursor();
        }

        $output = $this->connection->query(
            'SELECT
                @preverix_extraction_assertion_id AS assertion_id,
                @preverix_extraction_inserted AS inserted,
                @preverix_extraction_discarded AS discarded,
                @preverix_extraction_discard_code AS discard_code,
                @preverix_extraction_discard_reason AS discard_reason'
        )->fetch();

        if (!is_array($output)) {
            throw new RuntimeException('El procedimiento no devolvió el resultado de persistencia.');
        }
        if ((int) $output['discarded'] === 1) {
            return [
                'status' => 'discarded',
                'codigo_vr' => (string) $output['discard_code'],
                'motivo' => (string) $output['discard_reason'],
            ];
        }
        if ($output['assertion_id'] === null) {
            throw new RuntimeException('El procedimiento no devolvió el identificador de afirmación.');
        }

        if ((int) $output['inserted'] === 1) {
            return ['status' => 'inserted', 'assertion_id' => (int) $output['assertion_id']];
        }
        if (!$this->sameAssertionExists($claim, (int) $source['fuente_id'])) {
            throw new RuntimeException(
                'El procedimiento encontró una clave existente que no coincide con la misma fuente y afirmación.'
            );
        }

        return ['status' => 'duplicate', 'assertion_id' => (int) $output['assertion_id']];
    }

    private function findCargoForVerifiedLink(stdClass $claim, array $source, string $sourceText): int
    {
        $sourceId = filter_var(
            $source['fuente_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($sourceId === false) {
            throw new RuntimeException('No se puede asociar el vínculo sin una fuente válida.');
        }

        $verifier = new ExtractionVerifier();
        if (
            $claim->valor === ''
            || !$verifier->vr2ContainsLiteral($sourceText, $claim->texto_literal)
            || !$verifier->vr2ContainsLiteral($claim->texto_literal, $claim->valor)
        ) {
            throw new RuntimeException('El cargo del vínculo no está respaldado literalmente por la fuente.');
        }

        $statement = $this->connection->prepare(
            'SELECT cargo_id, titulo_original, fuente_id, es_simulado, es_vacante
               FROM cargos
              WHERE fuente_id = :fuente_id
                AND titulo_original = :titulo_original'
        );
        try {
            $statement->execute([
                ':fuente_id' => $sourceId,
                ':titulo_original' => $claim->valor,
            ]);
            $candidates = array_values(array_filter(
                $statement->fetchAll(PDO::FETCH_ASSOC),
                static fn (array $candidate): bool =>
                    (int) ($candidate['fuente_id'] ?? 0) === $sourceId
                    && ($candidate['titulo_original'] ?? null) === $claim->valor
            ));
        } finally {
            $statement->closeCursor();
        }

        if (count($candidates) !== 1) {
            throw new RuntimeException(
                count($candidates) === 0
                    ? 'No existe un cargo de la misma fuente cuyo título original coincida exactamente con el vínculo.'
                    : 'El título del vínculo coincide con varios cargos de la misma fuente; la asociación es ambigua.'
            );
        }

        $cargo = $candidates[0];
        if ((int) ($cargo['es_vacante'] ?? 1) !== 0) {
            throw new RuntimeException('No se puede vincular una persona con una vacante.');
        }
        if ((int) ($cargo['es_simulado'] ?? -1) !== (int) ($source['es_simulada'] ?? -2)) {
            throw new RuntimeException('El cargo y la fuente tienen distinta naturaleza simulada.');
        }

        $cargoId = filter_var(
            $cargo['cargo_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($cargoId === false) {
            throw new RuntimeException('El cargo candidato no tiene un identificador válido.');
        }

        return $cargoId;
    }

    public function saveDiscard(array $discard): void
    {
        $this->connection->exec('SET @preverix_extraction_discard_id = NULL');
        $call = $this->connection->prepare(
            'CALL registrar_descarte_extraccion(?, ?, ?)'
        );
        try {
            $call->execute([
                (int) $discard['fuente_id'],
                (string) $discard['codigo_vr'],
                (string) $discard['motivo'],
            ]);
        } finally {
            $call->closeCursor();
        }
    }

    private function sameAssertionExists(stdClass $claim, int $sourceId): bool
    {
        $key = (new ExtractionVerifier())->vr7IdempotencyKey($claim, $sourceId);
        $statement = $this->connection->prepare(
            "SELECT COUNT(*)
               FROM afirmacion_extraccion AS extraccion
               INNER JOIN afirmaciones AS afirmacion
                   ON afirmacion.afirmacion_id = extraccion.afirmacion_id
              WHERE extraccion.fuente_id = :fuente_id
                AND afirmacion.fuente_id = :fuente_principal
                AND extraccion.clave_idempotencia = :clave
                AND REGEXP_REPLACE(LOWER(TRIM(afirmacion.sujeto)), '[[:space:]]+', ' ')
                    = REGEXP_REPLACE(LOWER(TRIM(:sujeto)), '[[:space:]]+', ' ')
                AND REGEXP_REPLACE(LOWER(TRIM(afirmacion.atributo)), '[[:space:]]+', ' ')
                    = REGEXP_REPLACE(LOWER(TRIM(:atributo)), '[[:space:]]+', ' ')
                AND REGEXP_REPLACE(LOWER(TRIM(afirmacion.valor)), '[[:space:]]+', ' ')
                    = REGEXP_REPLACE(LOWER(TRIM(:valor)), '[[:space:]]+', ' ')"
        );
        $statement->execute([
            ':fuente_id' => $sourceId,
            ':fuente_principal' => $sourceId,
            ':clave' => $key,
            ':sujeto' => $claim->sujeto,
            ':atributo' => $claim->atributo,
            ':valor' => $claim->valor,
        ]);

        return (int) $statement->fetchColumn() === 1;
    }

    private function isDuplicateKeyViolation(PDOException $exception): bool
    {
        $driverCode = $exception->errorInfo[1] ?? null;
        return (string) $exception->getCode() === '23000' && (int) $driverCode === 1062;
    }

    private static function singleLiteralValue(
        array $claims,
        string $attribute,
        string $sourceText,
        ExtractionVerifier $verifier
    ): ?string {
        $values = [];
        foreach ($claims as $claim) {
            if ($claim->atributo === $attribute
                && !$claim->es_inferencia
                && $verifier->vr2ContainsLiteral($sourceText, $claim->valor)
            ) {
                $values[$claim->valor] = true;
            }
        }

        return count($values) === 1 ? (string) array_key_first($values) : null;
    }

    private static function normalizeSubject(string $subject): string
    {
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', trim($subject));
        if ($normalized === null) {
            throw new InvalidArgumentException('El sujeto contiene una codificación no válida.');
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($normalized, 'UTF-8')
            : strtolower($normalized);
    }
}
