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
            || $schema['procedure_comment'] !== 'preverix_extraction_atomic_v1'
        ) {
            throw new RuntimeException(
                'La persistencia atómica requiere database/migracion_dia4_atomico.sql aplicada y verificada; no se guardó ningún registro.'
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

    public function prepareAcceptedBatch(
        array $accepted,
        array $source,
        int $organizationId,
        string $sourceText,
        array $instructions,
        ExtractionVerifier $verifier,
        ?callable $existsInDatabase = null
    ): array {
        $sourceId = filter_var(
            $source['fuente_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($sourceId === false) {
            throw new RuntimeException('No se puede validar el lote sin una fuente válida.');
        }

        $accepted = array_values($accepted);
        $links = [];
        foreach ($accepted as $index => $item) {
            $claim = $item['afirmacion'] ?? null;
            if (!$claim instanceof stdClass) {
                throw new InvalidArgumentException('La propuesta aceptada no tiene una afirmación válida.');
            }
            if ($claim->atributo !== 'vinculo' || $claim->sujeto_tipo !== 'persona') {
                continue;
            }
            if (($item['crea_vinculo'] ?? false) !== true || $claim->es_vacante) {
                throw new RuntimeException('El vínculo no fue aceptado como relación explícita verificable.');
            }
            if ($claim->valor === ''
                || !$verifier->vr2ContainsLiteral($sourceText, $claim->texto_literal)
                || !$verifier->vr2ContainsLiteral($claim->texto_literal, $claim->valor)
            ) {
                throw new RuntimeException(
                    'No se puede resolver el vínculo de «' . $claim->sujeto
                    . '»: el título «' . $claim->valor . '» no está respaldado literalmente.'
                );
            }
            $links[$index] = $claim;
        }

        $derivedDuplicates = [];
        foreach ($links as $claim) {
            $linkTitle = ExtractionVerifier::stripContextualTitleSuffix($claim->valor) ?? $claim->valor;
            if ($linkTitle !== $claim->valor
                && !$verifier->vr2ContainsLiteral($sourceText, $linkTitle)
            ) {
                throw new RuntimeException(
                    'No se puede resolver el vínculo de «' . $claim->sujeto
                    . '»: el título «' . $linkTitle . '» sin la cláusula contextual no está respaldado literalmente.'
                );
            }
            $claim->valor = $linkTitle;
            $matchingTitles = [];
            $sameTitleDifferentLanguage = false;
            foreach ($accepted as $item) {
                $candidate = $item['afirmacion'] ?? null;
                if (!$candidate instanceof stdClass
                    || $candidate->sujeto_tipo !== 'cargo'
                    || $candidate->atributo !== 'titulo'
                    || $candidate->valor !== $claim->valor
                ) {
                    continue;
                }
                if (self::normalizeSubject($candidate->sujeto) !== self::normalizeSubject($claim->valor)) {
                    throw new RuntimeException(
                        'El vínculo de «' . $claim->sujeto
                        . '» coincide con un título cuya entidad cargo no es inequívoca.'
                    );
                }
                if ($candidate->idioma !== $claim->idioma) {
                    $sameTitleDifferentLanguage = true;
                    continue;
                }
                $matchingTitles[] = $candidate;
            }

            if (count($matchingTitles) > 1) {
                throw new RuntimeException(
                    'El vínculo de «' . $claim->sujeto
                    . '» coincide con más de una afirmación de cargo del mismo título.'
                );
            }
            if (count($matchingTitles) === 1) {
                if ($matchingTitles[0]->es_inferencia || $matchingTitles[0]->es_vacante) {
                    throw new RuntimeException(
                        'El vínculo de «' . $claim->sujeto
                        . '» no puede asociarse a un título inferido o a una vacante.'
                    );
                }
                continue;
            }
            if ($sameTitleDifferentLanguage) {
                throw new RuntimeException(
                    'El idioma del cargo «' . $claim->valor
                    . '» es ambiguo; falta una afirmación de título compatible con el vínculo.'
                );
            }

            $derivedTitle = (object) [
                'sujeto_tipo' => 'cargo',
                'sujeto' => $claim->valor,
                'atributo' => 'titulo',
                'valor' => $claim->valor,
                'texto_literal' => $claim->texto_literal,
                'idioma' => $claim->idioma,
                'traduccion_es' => null,
                'es_inferencia' => false,
                'es_vacante' => false,
            ];
            $derived = $verifier->verify(
                (object) [
                    'afirmaciones' => [$derivedTitle],
                    'instrucciones_detectadas' => array_values($instructions),
                ],
                $sourceText,
                $source,
                $existsInDatabase
            );
            if (count($derived['aceptadas']) === 1) {
                $accepted[] = $derived['aceptadas'][0];
                continue;
            }

            $reason = $derived['descartadas'][0] ?? null;
            if (is_array($reason) && ($reason['codigo_vr'] ?? null) === 'VR-7') {
                $derivedDuplicates[self::cargoTitleKey($claim->valor, $claim->idioma)] = true;
                continue;
            }
            $detail = is_array($reason) ? (string) ($reason['motivo'] ?? '') : '';
            throw new RuntimeException(
                'No se puede persistir el vínculo de «' . $claim->sujeto
                . '»: falta una afirmación inequívoca del cargo «' . $claim->valor . '».'
                . ($detail !== '' ? ' ' . $detail : '')
            );
        }

        $cargoPayloads = self::buildEntityPayloads($accepted, $sourceText, $verifier);
        $titleBindings = [];
        foreach ($accepted as $index => $item) {
            $claim = $item['afirmacion'];
            if ($claim->sujeto_tipo !== 'cargo' || $claim->atributo !== 'titulo') {
                continue;
            }
            $titleKey = self::cargoTitleKey($claim->valor, $claim->idioma);
            $subjectKey = self::normalizeSubject($claim->sujeto);
            if (isset($titleBindings[$titleKey])
                && $titleBindings[$titleKey]['subject_key'] !== $subjectKey
            ) {
                throw new RuntimeException(
                    'El título «' . $claim->valor . '» corresponde a más de un cargo posible.'
                );
            }
            $titleBindings[$titleKey] = [
                'subject_key' => $subjectKey,
                'title' => $claim->valor,
                'language' => $claim->idioma,
            ];
        }

        foreach ($links as $claim) {
            $titleKey = self::cargoTitleKey($claim->valor, $claim->idioma);
            if (!isset($titleBindings[$titleKey]) && !isset($derivedDuplicates[$titleKey])) {
                throw new RuntimeException(
                    'No se pudo preparar la afirmación de cargo requerida por el vínculo de «'
                    . $claim->sujeto . '».'
                );
            }
            if (isset($derivedDuplicates[$titleKey]) && !isset($titleBindings[$titleKey])) {
                $titleBindings[$titleKey] = [
                    'subject_key' => self::normalizeSubject($claim->valor),
                    'title' => $claim->valor,
                    'language' => $claim->idioma,
                ];
            }
        }

        $cargoIds = [];
        foreach ($titleBindings as $titleKey => $binding) {
            $cargoIds[$titleKey] = $this->findCargoCandidate(
                $sourceId,
                (int) ($source['es_simulada'] ?? -1),
                $binding['title'],
                $binding['language']
            );
        }
        foreach ($links as $claim) {
            $titleKey = self::cargoTitleKey($claim->valor, $claim->idioma);
            if (($cargoIds[$titleKey]['es_vacante'] ?? false) === true) {
                throw new RuntimeException(
                    'El vínculo de «' . $claim->sujeto . '» apunta a un cargo marcado como vacante.'
                );
            }
        }

        $personIds = [];
        foreach ($accepted as $item) {
            $claim = $item['afirmacion'];
            if ($claim->sujeto_tipo !== 'persona') {
                continue;
            }
            $personKey = self::normalizeSubject($claim->sujeto);
            if (array_key_exists($personKey, $personIds)) {
                continue;
            }
            $personIds[$personKey] = $this->findPersonCandidate(
                $sourceId,
                (int) ($source['es_simulada'] ?? -1),
                $claim->sujeto
            );
        }

        foreach ($links as $claim) {
            $titleKey = self::cargoTitleKey($claim->valor, $claim->idioma);
            $personId = $personIds[self::normalizeSubject($claim->sujeto)];
            $cargo = $cargoIds[$titleKey];
            if ($personId !== null && $cargo !== null) {
                $this->assertExistingLinkIsUnambiguous(
                    (int) $personId,
                    $organizationId,
                    (int) $cargo['cargo_id'],
                    $sourceId
                );
            }
        }

        foreach ($accepted as $index => &$item) {
            $claim = $item['afirmacion'];
            if ($claim->sujeto_tipo === 'cargo') {
                $subjectKey = self::normalizeSubject($claim->sujeto);
                $payload = $cargoPayloads[$subjectKey] ?? null;
                if (!is_array($payload)) {
                    throw new RuntimeException(
                        'No se pudo validar el cargo «' . $claim->sujeto . '» antes de persistir.'
                    );
                }
                $titleKey = self::cargoTitleKey(
                    $payload['titulo_original'],
                    $payload['idioma_titulo']
                );
                if (!array_key_exists($titleKey, $cargoIds)) {
                    throw new RuntimeException(
                        'El cargo «' . $claim->sujeto . '» no tiene una resolución prevalidada.'
                    );
                }
                if ($cargoIds[$titleKey] !== null) {
                    if ($cargoIds[$titleKey]['es_vacante'] !== $payload['es_vacante']) {
                        throw new RuntimeException(
                            'El estado de vacante del cargo existente contradice las afirmaciones del lote.'
                        );
                    }
                    $item['prevalidated_cargo_id'] = $cargoIds[$titleKey]['cargo_id'];
                } else {
                    $item['pending_cargo_title_key'] = $titleKey;
                }
            } elseif ($claim->atributo === 'vinculo' && $claim->sujeto_tipo === 'persona') {
                $titleKey = self::cargoTitleKey($claim->valor, $claim->idioma);
                if (!array_key_exists($titleKey, $cargoIds)) {
                    throw new RuntimeException(
                        'El vínculo de «' . $claim->sujeto . '» no tiene un cargo prevalidado.'
                    );
                }
                if ($cargoIds[$titleKey] !== null) {
                    $item['prevalidated_cargo_id'] = $cargoIds[$titleKey]['cargo_id'];
                } else {
                    $item['pending_cargo_title_key'] = $titleKey;
                }
                $item['prevalidated_person_id'] = $personIds[
                    self::normalizeSubject($claim->sujeto)
                ];
            } elseif ($claim->sujeto_tipo === 'persona') {
                $item['prevalidated_person_id'] = $personIds[
                    self::normalizeSubject($claim->sujeto)
                ];
            }
        }
        unset($item);

        return [
            'aceptadas' => $accepted,
            'cargo_payloads' => $cargoPayloads,
            'title_bindings' => $titleBindings,
        ];
    }

    public function persistAcceptedBatch(
        array $accepted,
        array $source,
        string $sourceText,
        array $instructions,
        int $organizationId,
        ?int $expedientId,
        ExtractionVerifier $verifier,
        ?callable $existsInDatabase = null
    ): array {
        $sourceIsSimulated = (int) ($source['es_simulada'] ?? -1);
        if (!in_array($sourceIsSimulated, [0, 1], true)
            || ($sourceIsSimulated === 1 && ($organizationId !== 2 || $expedientId !== null))
            || ($sourceIsSimulated === 0 && ($organizationId !== 1 || $expedientId === null))
        ) {
            throw new RuntimeException(
                'El lote no coincide con la separación entre la organización real y la demostrativa.'
            );
        }

        $prepared = $this->prepareAcceptedBatch(
            $accepted,
            $source,
            $organizationId,
            $sourceText,
            $instructions,
            $verifier,
            $existsInDatabase
        );
        $accepted = $prepared['aceptadas'];
        $cargoPayloads = $prepared['cargo_payloads'];
        if ($accepted === []) {
            return [
                'aceptadas' => [],
                'summary' => [
                    'insertadas' => 0,
                    'reprocesadas' => 0,
                    'descartes_procedimiento' => 0,
                ],
            ];
        }

        if ($this->connection->inTransaction() || !$this->connection->beginTransaction()) {
            throw new RuntimeException('No se pudo iniciar una transacción exclusiva para el lote de extracción.');
        }

        $summary = [
            'insertadas' => 0,
            'reprocesadas' => 0,
            'descartes_procedimiento' => 0,
        ];
        $cargoIdsByTitle = [];
        try {
            $this->connection->exec('SET @preverix_extraction_batch_transaction = 1');
            foreach (self::persistenceOrder($accepted) as $index) {
                $item = $accepted[$index];
                if (isset($item['pending_cargo_title_key'])
                    && $item['afirmacion']->sujeto_tipo === 'persona'
                    && $item['afirmacion']->atributo === 'vinculo'
                ) {
                    $titleKey = $item['pending_cargo_title_key'];
                    if (!isset($cargoIdsByTitle[$titleKey])) {
                        throw new RuntimeException(
                            'No se materializó dentro del lote el cargo requerido por el vínculo «'
                            . $item['afirmacion']->valor . '».'
                        );
                    }
                    $item['prevalidated_cargo_id'] = $cargoIdsByTitle[$titleKey];
                }

                $saved = $this->saveAccepted(
                    $item,
                    $source,
                    $sourceText,
                    $instructions,
                    $organizationId,
                    $expedientId,
                    $cargoPayloads
                );
                if ($saved['status'] === 'discarded') {
                    $summary['descartes_procedimiento']++;
                    throw new RuntimeException(
                        'El procedimiento rechazó una afirmación previamente aceptada ('
                        . $saved['codigo_vr'] . '); se revirtió todo el lote.'
                    );
                }
                if ($saved['status'] === 'inserted') {
                    $summary['insertadas']++;
                    $accepted[$index]['persist_status'] = 'inserted';
                } else {
                    $summary['reprocesadas']++;
                    $accepted[$index]['persist_status'] = 'duplicate';
                }

                if ($item['afirmacion']->sujeto_tipo === 'cargo'
                    && isset($item['pending_cargo_title_key'])
                    && !isset($cargoIdsByTitle[$item['pending_cargo_title_key']])
                ) {
                    $cargoId = $this->findCargoIdForSavedAssertion(
                        $saved['assertion_id'] ?? null,
                        (int) $source['fuente_id'],
                        $item['afirmacion']
                    );
                    $cargoIdsByTitle[$item['pending_cargo_title_key']] = $cargoId;
                }
            }

            $this->connection->exec('SET @preverix_extraction_batch_transaction = 0');
            if (!$this->connection->commit()) {
                throw new RuntimeException('MariaDB no confirmó la transacción completa del lote.');
            }
        } catch (Throwable $exception) {
            try {
                $this->connection->exec('SET @preverix_extraction_batch_transaction = 0');
            } catch (Throwable $resetException) {
                if ($this->connection->inTransaction()) {
                    if (!$this->connection->rollBack()) {
                        throw new RuntimeException(
                            'Falló el lote y MariaDB no confirmó el rollback de la transacción.',
                            0,
                            $exception
                        );
                    }
                }
                throw new RuntimeException(
                    'Falló el lote y no se pudo restablecer el control transaccional de la conexión.',
                    0,
                    $exception
                );
            }
            if ($this->connection->inTransaction()) {
                if (!$this->connection->rollBack()) {
                    throw new RuntimeException(
                        'Falló el lote y MariaDB no confirmó el rollback de la transacción.',
                        0,
                        $exception
                    );
                }
            }
            throw $exception;
        }

        return [
            'aceptadas' => array_values($accepted),
            'summary' => $summary,
        ];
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
            if (ExtractionVerifier::stripContextualTitleSuffix($titles[0]->valor) !== null) {
                throw new RuntimeException(
                    'El título «' . $titles[0]->valor
                    . '» arrastra una cláusula contextual y no puede registrarse como título original del cargo.'
                );
            }
            if (self::normalizeSubject($group['sujeto'])
                !== self::normalizeSubject($titles[0]->valor)
            ) {
                throw new RuntimeException(
                    'El sujeto del cargo no coincide de forma inequívoca con su título original.'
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
        $prevalidatedCargoId = null;
        if (array_key_exists('prevalidated_cargo_id', $item)) {
            $prevalidatedCargoId = filter_var(
                $item['prevalidated_cargo_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($prevalidatedCargoId === false) {
                throw new RuntimeException('La resolución prevalidada del cargo no es válida.');
            }
        }
        $prevalidatedPersonId = null;
        if (array_key_exists('prevalidated_person_id', $item)
            && $item['prevalidated_person_id'] !== null
        ) {
            $prevalidatedPersonId = filter_var(
                $item['prevalidated_person_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($prevalidatedPersonId === false) {
                throw new RuntimeException('La resolución prevalidada de la persona no es válida.');
            }
        }

        $newCargo = $claim->sujeto_tipo === 'cargo' && $prevalidatedCargoId === null
            ? ($cargoPayloads[$subjectKey] ?? null)
            : null;
        if ($claim->sujeto_tipo === 'cargo'
            && $prevalidatedCargoId === null
            && !is_array($newCargo)
        ) {
            throw new RuntimeException('Faltan datos verificables para crear el cargo de la afirmación.');
        }

        $newPerson = $claim->sujeto_tipo === 'persona' && $prevalidatedPersonId === null
            ? ['nombre' => $claim->sujeto]
            : null;
        $isVacancy = $claim->sujeto_tipo === 'cargo'
            && (bool) ($cargoPayloads[$subjectKey]['es_vacante'] ?? false);
        $isPersonLink = $claim->atributo === 'vinculo'
            && $claim->sujeto_tipo === 'persona';
        $linkedCargoId = $claim->sujeto_tipo === 'cargo' ? $prevalidatedCargoId : null;
        if ($claim->atributo === 'vinculo' && !$isPersonLink) {
            throw new RuntimeException('Solo una afirmación explícita de persona puede crear un vínculo.');
        }
        if ($isPersonLink) {
            if (($item['crea_vinculo'] ?? false) !== true || $claim->es_vacante) {
                throw new RuntimeException('El vínculo no fue aceptado como relación explícita verificable.');
            }
            $linkedCargoId = $prevalidatedCargoId
                ?? $this->findCargoForVerifiedLink($claim, $source, $sourceText);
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
            $prevalidatedPersonId,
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

    private function findCargoCandidate(
        int $sourceId,
        int $sourceIsSimulated,
        string $title,
        string $language
    ): ?array {
        if (!in_array($sourceIsSimulated, [0, 1], true)) {
            throw new RuntimeException('La naturaleza de la fuente no es válida para resolver un cargo.');
        }

        if ($sourceIsSimulated === 1) {
            $statement = $this->connection->prepare(
                'SELECT cargo_id, identificador_visible, titulo_original,
                        idioma_titulo, fuente_id, es_simulado, es_vacante
                   FROM cargos
                  WHERE identificador_visible = CONCAT(
                        \'DEMO-C-\',
                        LEFT(SHA2(CONCAT(
                            :fuente_id, CHAR(31),
                            REGEXP_REPLACE(LOWER(TRIM(:titulo_original)), \'[[:space:]]+\', \' \')
                        ), 256), 24)
                  )'
            );
            $parameters = [
                ':fuente_id' => $sourceId,
                ':titulo_original' => $title,
            ];
        } else {
            $statement = $this->connection->prepare(
                'SELECT cargo_id, identificador_visible, titulo_original,
                        idioma_titulo, fuente_id, es_simulado, es_vacante
                   FROM cargos
                  WHERE fuente_id = :fuente_id
                    AND es_simulado = 0
                    AND titulo_original = :titulo_original
                    AND idioma_titulo = :idioma_titulo'
            );
            $parameters = [
                ':fuente_id' => $sourceId,
                ':titulo_original' => $title,
                ':idioma_titulo' => $language,
            ];
        }
        try {
            $statement->execute($parameters);
            $candidates = array_values(array_filter(
                $statement->fetchAll(PDO::FETCH_ASSOC),
                static fn (array $candidate): bool =>
                    $sourceIsSimulated === 1
                    || (
                        (int) ($candidate['fuente_id'] ?? 0) === $sourceId
                        && (int) ($candidate['es_simulado'] ?? -1) === 0
                        && ($candidate['titulo_original'] ?? null) === $title
                        && ($candidate['idioma_titulo'] ?? null) === $language
                    )
            ));
        } finally {
            $statement->closeCursor();
        }

        if (count($candidates) > 1) {
            throw new RuntimeException(
                'El título «' . $title . '» coincide con varios cargos de la misma fuente.'
            );
        }
        if ($candidates === []) {
            return null;
        }

        $candidate = $candidates[0];
        if ((int) ($candidate['fuente_id'] ?? 0) !== $sourceId
            || (int) ($candidate['es_simulado'] ?? -1) !== $sourceIsSimulated
            || ($candidate['titulo_original'] ?? null) !== $title
            || ($candidate['idioma_titulo'] ?? null) !== $language
        ) {
            throw new RuntimeException(
                'El cargo existente «' . $title
                . '» no coincide en título original e idioma con la resolución del vínculo.'
            );
        }
        $cargoId = filter_var(
            $candidate['cargo_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($cargoId === false) {
            throw new RuntimeException('El cargo candidato no tiene un identificador válido.');
        }

        return [
            'cargo_id' => $cargoId,
            'es_vacante' => (int) ($candidate['es_vacante'] ?? 1) === 1,
        ];
    }

    private function findPersonCandidate(
        int $sourceId,
        int $sourceIsSimulated,
        string $name
    ): ?int {
        if (!in_array($sourceIsSimulated, [0, 1], true)) {
            throw new RuntimeException('La naturaleza de la fuente no es válida para resolver una persona.');
        }

        if ($sourceIsSimulated === 1) {
            $statement = $this->connection->prepare(
                'SELECT persona_id, identificador_visible, nombre, fuente_id, es_simulada
                   FROM personas
                  WHERE identificador_visible = CONCAT(
                        \'DEMO-P-\',
                        LEFT(SHA2(CONCAT(
                            :fuente_id, CHAR(31),
                            REGEXP_REPLACE(LOWER(TRIM(:nombre)), \'[[:space:]]+\', \' \')
                        ), 256), 24)
                  )'
            );
            $parameters = [
                ':fuente_id' => $sourceId,
                ':nombre' => $name,
            ];
        } else {
            $statement = $this->connection->prepare(
                "SELECT persona_id, identificador_visible, nombre, fuente_id, es_simulada
                   FROM personas
                  WHERE fuente_id = :fuente_id
                    AND es_simulada = 0
                    AND REGEXP_REPLACE(LOWER(TRIM(nombre)), '[[:space:]]+', ' ')
                        = REGEXP_REPLACE(LOWER(TRIM(:nombre_propuesto)), '[[:space:]]+', ' ')"
            );
            $parameters = [
                ':fuente_id' => $sourceId,
                ':nombre_propuesto' => $name,
            ];
        }
        try {
            $statement->execute($parameters);
            $candidates = array_values(array_filter(
                $statement->fetchAll(PDO::FETCH_ASSOC),
                static fn (array $candidate): bool =>
                    $sourceIsSimulated === 1
                    || (
                        (int) ($candidate['fuente_id'] ?? 0) === $sourceId
                        && (int) ($candidate['es_simulada'] ?? -1) === 0
                    )
            ));
        } finally {
            $statement->closeCursor();
        }

        if (count($candidates) > 1) {
            throw new RuntimeException(
                'La persona «' . $name . '» coincide con varios registros de la misma fuente.'
            );
        }
        if ($candidates === []) {
            return null;
        }

        $candidate = $candidates[0];
        if ((int) ($candidate['fuente_id'] ?? 0) !== $sourceId
            || (int) ($candidate['es_simulada'] ?? -1) !== $sourceIsSimulated
        ) {
            throw new RuntimeException(
                'La persona «' . $name . '» y su fuente tienen distinta naturaleza real o demostrativa.'
            );
        }
        $personId = filter_var(
            $candidate['persona_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($personId === false) {
            throw new RuntimeException('La persona candidata no tiene un identificador válido.');
        }

        return $personId;
    }

    private function assertExistingLinkIsUnambiguous(
        int $personId,
        int $organizationId,
        int $cargoId,
        int $sourceId
    ): void {
        $statement = $this->connection->prepare(
            'SELECT vinculo_id, persona_id, organizacion_id, cargo_id, fuente_id
               FROM vinculos
              WHERE persona_id = :persona_id
                AND organizacion_id = :organizacion_id
                AND cargo_id = :cargo_id
                AND fuente_id = :fuente_id'
        );
        try {
            $statement->execute([
                ':persona_id' => $personId,
                ':organizacion_id' => $organizationId,
                ':cargo_id' => $cargoId,
                ':fuente_id' => $sourceId,
            ]);
            $links = array_values(array_filter(
                $statement->fetchAll(PDO::FETCH_ASSOC),
                static fn (array $link): bool =>
                    (int) ($link['persona_id'] ?? 0) === $personId
                    && (int) ($link['organizacion_id'] ?? 0) === $organizationId
                    && (int) ($link['cargo_id'] ?? 0) === $cargoId
                    && (int) ($link['fuente_id'] ?? 0) === $sourceId
            ));
        } finally {
            $statement->closeCursor();
        }

        if (count($links) > 1) {
            throw new RuntimeException(
                'La persona y el cargo ya tienen varios vínculos equivalentes en la misma fuente.'
            );
        }
    }

    private function findCargoIdForSavedAssertion(
        mixed $assertionId,
        int $sourceId,
        stdClass $claim
    ): int {
        if ($assertionId !== null) {
            $id = filter_var(
                $assertionId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($id === false) {
                throw new RuntimeException('La afirmación del cargo no devolvió un identificador válido.');
            }
            $statement = $this->connection->prepare(
                'SELECT cargo_id
                   FROM afirmaciones
                  WHERE afirmacion_id = :afirmacion_id
                    AND fuente_id = :fuente_id'
            );
            $statement->execute([
                ':afirmacion_id' => $id,
                ':fuente_id' => $sourceId,
            ]);
            $cargoId = $statement->fetchColumn();
            $statement->closeCursor();
        } else {
            $statement = $this->connection->prepare(
                'SELECT afirmacion.cargo_id
                   FROM afirmacion_extraccion AS extraccion
                   INNER JOIN afirmaciones AS afirmacion
                       ON afirmacion.afirmacion_id = extraccion.afirmacion_id
                  WHERE extraccion.fuente_id = :fuente_id
                    AND afirmacion.fuente_id = :fuente_principal
                    AND afirmacion.sujeto_tipo = :sujeto_tipo
                    AND afirmacion.sujeto = :sujeto
                    AND afirmacion.atributo = :atributo
                    AND afirmacion.valor = :valor'
            );
            $statement->execute([
                ':fuente_id' => $sourceId,
                ':fuente_principal' => $sourceId,
                ':sujeto_tipo' => $claim->sujeto_tipo,
                ':sujeto' => $claim->sujeto,
                ':atributo' => $claim->atributo,
                ':valor' => $claim->valor,
            ]);
            $cargoIds = $statement->fetchAll(PDO::FETCH_COLUMN);
            $statement->closeCursor();
            if (count($cargoIds) !== 1) {
                throw new RuntimeException(
                    'No se pudo resolver de forma única el cargo creado por la afirmación guardada.'
                );
            }
            $cargoId = $cargoIds[0];
        }

        $validatedCargoId = filter_var(
            $cargoId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($validatedCargoId === false) {
            throw new RuntimeException(
                'La afirmación del cargo no quedó asociada a un cargo persistido de la misma fuente.'
            );
        }

        return $validatedCargoId;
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

    private static function cargoTitleKey(string $title, string $language): string
    {
        return $language . "\0" . self::normalizeSubject($title);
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
