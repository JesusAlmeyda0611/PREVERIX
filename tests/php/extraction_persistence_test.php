<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/ExtractionVerifier.php';
require_once dirname(__DIR__, 2) . '/app/services/ExtractionPersistence.php';
require_once dirname(__DIR__, 2) . '/app/services/ExtractionContract.php';

final class PersistenceTestPDO extends PDO
{
    public array $cargoCandidates = [];
    public array $personCandidates = [];
    public array $linkCandidates = [];
    public array $procedureParameters = [];
    public array $procedureCallsHistory = [];
    public array $pendingAssertions = [];
    public array $committedAssertions = [];
    public array $assertionCargoIds = [];
    public array $procedureOutput = [
        'assertion_id' => 501,
        'inserted' => 1,
        'discarded' => 0,
        'discard_code' => null,
        'discard_reason' => null,
    ];
    public ?PDOException $procedureException = null;
    public bool $sameAssertionExists = false;
    public int $procedureCalls = 0;
    public int $sameAssertionChecks = 0;
    public int $failOnProcedureCall = 0;
    public bool $transactionActive = false;
    public array $currentOutput = [];
    public int $nextCargoId = 700;
    private array $cargoSnapshot = [];

    public function __construct()
    {
    }

    public function exec(string $statement): int|false
    {
        return 0;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new PersistenceTestStatement($this, $query);
    }

    public function query(
        string $query,
        ?int $fetchMode = null,
        mixed ...$fetchModeArgs
    ): PDOStatement|false {
        return new PersistenceTestStatement($this, $query);
    }

    public function beginTransaction(): bool
    {
        $this->transactionActive = true;
        $this->cargoSnapshot = $this->cargoCandidates;
        return true;
    }

    public function commit(): bool
    {
        $this->committedAssertions = array_merge($this->committedAssertions, $this->pendingAssertions);
        $this->pendingAssertions = [];
        $this->transactionActive = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->cargoCandidates = $this->cargoSnapshot;
        $this->pendingAssertions = [];
        $this->transactionActive = false;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->transactionActive;
    }
}

final class PersistenceTestStatement extends PDOStatement
{
    public function __construct(
        private PersistenceTestPDO $connection,
        private string $query
    ) {
    }

    public function execute(?array $params = null): bool
    {
        if (strpos($this->query, 'CALL registrar_extraccion_verificada') !== false) {
            $this->connection->procedureCalls++;
            $this->connection->procedureParameters = $params ?? [];
            $this->connection->procedureCallsHistory[] = $params ?? [];
            if ($this->connection->failOnProcedureCall === $this->connection->procedureCalls) {
                throw new PDOException('Simulated procedure failure', 45000);
            }
            if ($this->connection->procedureException !== null) {
                throw $this->connection->procedureException;
            }
            $assertionId = 500 + $this->connection->procedureCalls;
            $this->connection->currentOutput = $this->connection->procedureOutput;
            $this->connection->currentOutput['assertion_id'] = $assertionId;
            $this->connection->pendingAssertions[] = $params;
            if (!$this->connection->transactionActive) {
                $this->connection->committedAssertions[] = $params;
            }
            if (($params[3] ?? null) === 'cargo' && is_string($params[16] ?? null)) {
                $cargoPayload = json_decode($params[16], true, 512, JSON_THROW_ON_ERROR);
                $cargoId = null;
                foreach ($this->connection->cargoCandidates as $candidate) {
                    if ((int) $candidate['fuente_id'] === (int) $params[2]
                        && $candidate['titulo_original'] === $cargoPayload['titulo_original']
                    ) {
                        $cargoId = (int) $candidate['cargo_id'];
                        break;
                    }
                }
                if ($cargoId === null) {
                    $cargoId = $this->connection->nextCargoId++;
                    $sourceId = (int) $params[2];
                    $titleSubject = strtolower(trim($params[4]));
                    $this->connection->cargoCandidates[] = [
                        'cargo_id' => $cargoId,
                        'identificador_visible' => 'DEMO-C-' . substr(
                            hash('sha256', $sourceId . "\x1f" . $titleSubject),
                            0,
                            24
                        ),
                        'titulo_original' => $cargoPayload['titulo_original'],
                        'idioma_titulo' => $cargoPayload['idioma_titulo'],
                        'fuente_id' => (int) $params[2],
                        'es_simulado' => (int) $params[0] === 2 ? 1 : 0,
                        'es_vacante' => (int) $params[13],
                    ];
                }
                $this->connection->assertionCargoIds[$assertionId] = $cargoId;
            } elseif (($params[14] ?? null) !== null) {
                $this->connection->assertionCargoIds[$assertionId] = (int) $params[14];
            }
        } elseif (strpos($this->query, 'FROM afirmacion_extraccion') !== false) {
            $this->connection->sameAssertionChecks++;
        }

        $this->params = $params;
        return true;
    }

    private ?array $params = null;

    public function fetch(
        int $mode = PDO::FETCH_DEFAULT,
        int $cursorOrientation = PDO::FETCH_ORI_NEXT,
        int $cursorOffset = 0
    ): mixed {
        return $this->connection->currentOutput !== []
            ? $this->connection->currentOutput
            : $this->connection->procedureOutput;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if (strpos($this->query, 'FROM cargos') !== false) {
            $candidates = $this->connection->cargoCandidates;
            if (strpos($this->query, 'DEMO-C-') !== false) {
                $sourceId = (int) ($this->params[':fuente_id'] ?? 0);
                $title = strtolower(trim((string) ($this->params[':titulo_original'] ?? '')));
                $identifier = 'DEMO-C-' . substr(
                    hash('sha256', $sourceId . "\x1f" . $title),
                    0,
                    24
                );
                return array_values(array_filter(
                    $candidates,
                    static fn (array $candidate): bool =>
                        ($candidate['identificador_visible'] ?? null) === $identifier
                ));
            }
            return array_values(array_filter(
                $candidates,
                function (array $candidate): bool {
                    if ((int) ($candidate['fuente_id'] ?? 0)
                        !== (int) ($this->params[':fuente_id'] ?? 0)
                        || ($candidate['titulo_original'] ?? null)
                            !== ($this->params[':titulo_original'] ?? null)
                    ) {
                        return false;
                    }
                    return !array_key_exists(':idioma_titulo', $this->params)
                        || ($candidate['idioma_titulo'] ?? null)
                            === $this->params[':idioma_titulo'];
                }
            ));
        }
        if (strpos($this->query, 'FROM personas') !== false) {
            $candidates = $this->connection->personCandidates;
            if (strpos($this->query, 'DEMO-P-') !== false) {
                $sourceId = (int) ($this->params[':fuente_id'] ?? 0);
                $name = strtolower(trim((string) ($this->params[':nombre'] ?? '')));
                $identifier = 'DEMO-P-' . substr(
                    hash('sha256', $sourceId . "\x1f" . $name),
                    0,
                    24
                );
                return array_values(array_filter(
                    $candidates,
                    static fn (array $candidate): bool =>
                        ($candidate['identificador_visible'] ?? null) === $identifier
                ));
            }
            return $candidates;
        }
        if (strpos($this->query, 'FROM vinculos') !== false) {
            return array_values(array_filter(
                $this->connection->linkCandidates,
                fn (array $link): bool =>
                    (int) ($link['persona_id'] ?? 0) === (int) ($this->params[':persona_id'] ?? 0)
                    && (int) ($link['organizacion_id'] ?? 0)
                        === (int) ($this->params[':organizacion_id'] ?? 0)
                    && (int) ($link['cargo_id'] ?? 0) === (int) ($this->params[':cargo_id'] ?? 0)
                    && (int) ($link['fuente_id'] ?? 0) === (int) ($this->params[':fuente_id'] ?? 0)
            ));
        }
        if (strpos($this->query, 'SELECT afirmacion.cargo_id') !== false) {
            return [];
        }

        return [];
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (strpos($this->query, 'FROM afirmaciones') !== false
            && strpos($this->query, 'SELECT cargo_id') !== false
        ) {
            $assertionId = (int) ($this->params[':afirmacion_id'] ?? $this->params[0] ?? 0);
            return $this->connection->assertionCargoIds[$assertionId] ?? false;
        }
        return $this->connection->sameAssertionExists ? 1 : 0;
    }

    public function closeCursor(): bool
    {
        return true;
    }
}

function persistenceExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function linkItem(
    string $subject = 'DEMO Carla Mendoza Ríos',
    string $title = 'Senior Contracts Specialist',
    string $literal = 'Titular: Senior Contracts Specialist.'
): array {
    return [
        'afirmacion' => (object) [
            'sujeto_tipo' => 'persona',
            'sujeto' => $subject,
            'atributo' => 'vinculo',
            'valor' => $title,
            'texto_literal' => $literal,
            'idioma' => 'es',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante' => false,
        ],
        'crea_vinculo' => true,
    ];
}

function persistenceSource(): array
{
    return [
        'fuente_id' => 12,
        'es_simulada' => 1,
    ];
}

function saveLink(PersistenceTestPDO $connection, array $item): array
{
    return (new ExtractionPersistence($connection))->saveAccepted(
        $item,
        persistenceSource(),
        'Titular: Senior Contracts Specialist. Acerca de: DEMO Carla Mendoza Ríos.',
        [],
        1,
        null,
        []
    );
}

$existingCargo = [
    'cargo_id' => 13,
    'identificador_visible' => 'DEMO-C-' . substr(
        hash('sha256', '12' . "\x1f" . 'senior contracts specialist'),
        0,
        24
    ),
    'titulo_original' => 'Senior Contracts Specialist',
    'idioma_titulo' => 'es',
    'fuente_id' => 12,
    'es_simulado' => 1,
    'es_vacante' => 0,
];
$existingCargoConnection = new PersistenceTestPDO();
$existingCargoConnection->cargoCandidates = [$existingCargo];
$savedLink = saveLink($existingCargoConnection, linkItem());
persistenceExpect($savedLink['status'] === 'inserted', 'No se persistió el vínculo de prueba.');
persistenceExpect(
    $existingCargoConnection->procedureParameters[14] === 13,
    'No se envió el cargo existente como p_cargo_id.'
);
persistenceExpect(
    json_decode($existingCargoConnection->procedureParameters[17], true) === [
        'nombre' => 'DEMO Carla Mendoza Ríos',
    ],
    'Se perdió p_nueva_persona_json al crear el vínculo.'
);
persistenceExpect(
    $existingCargoConnection->procedureParameters[18] === 1,
    'No se habilitó p_crear_vinculo para la relación explícita.'
);

$batchText = 'Titular: Senior Contracts Specialist. Acerca de: DEMO Carla Mendoza Ríos.';
$batchAccepted = [
    linkItem(),
    [
        'afirmacion' => (object) [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Senior Contracts Specialist',
            'atributo' => 'titulo',
            'valor' => 'Senior Contracts Specialist',
            'texto_literal' => 'Titular: Senior Contracts Specialist.',
            'idioma' => 'en',
            'traduccion_es' => 'Especialista Senior de Contratos',
            'es_inferencia' => false,
            'es_vacante' => false,
        ],
        'crea_vinculo' => false,
    ],
];
$batchVerifier = new ExtractionVerifier();
$batchCargoPayloads = ExtractionPersistence::buildEntityPayloads(
    $batchAccepted,
    $batchText,
    $batchVerifier
);
$batchOrder = ExtractionPersistence::persistenceOrder($batchAccepted);
persistenceExpect(
    $batchOrder === [1, 0],
    'La persistencia no priorizó el cargo antes del vínculo sin cambiar el orden de visualización.'
);
$batchConnection = new PersistenceTestPDO();
$batchPersistence = new ExtractionPersistence($batchConnection);
$batchResults = [];
foreach ($batchOrder as $batchIndex) {
    $batchResults[$batchIndex] = $batchPersistence->saveAccepted(
        $batchAccepted[$batchIndex],
        persistenceSource(),
        $batchText,
        [],
        2,
        null,
        $batchCargoPayloads
    );
}
persistenceExpect(
    $batchResults[1]['status'] === 'inserted'
        && $batchResults[0]['status'] === 'inserted'
        && $batchConnection->procedureCalls === 2
        && $batchConnection->procedureParameters[14] === 700,
    'El vínculo no recuperó el cargo creado previamente dentro del mismo lote.'
);

$missingCargoConnection = new PersistenceTestPDO();
$missingCargoRejected = false;
try {
    saveLink($missingCargoConnection, linkItem());
} catch (RuntimeException $exception) {
    $missingCargoRejected = strpos($exception->getMessage(), 'No existe un cargo') !== false;
}
persistenceExpect(
    $missingCargoRejected && $missingCargoConnection->procedureCalls === 0,
    'Se permitió persistir un vínculo sin cargo existente.'
);

$ambiguousCargoConnection = new PersistenceTestPDO();
$ambiguousCargoConnection->cargoCandidates = [
    $existingCargo,
    array_merge($existingCargo, ['cargo_id' => 15]),
];
$ambiguousCargoRejected = false;
try {
    saveLink($ambiguousCargoConnection, linkItem());
} catch (RuntimeException $exception) {
    $ambiguousCargoRejected = strpos($exception->getMessage(), 'ambigua') !== false;
}
persistenceExpect(
    $ambiguousCargoRejected && $ambiguousCargoConnection->procedureCalls === 0,
    'Se persistió un vínculo con varios cargos candidatos.'
);

$vacancyConnection = new PersistenceTestPDO();
$vacancyConnection->cargoCandidates = [
    array_merge($existingCargo, ['es_vacante' => 1]),
];
$vacancyRejected = false;
try {
    saveLink($vacancyConnection, linkItem());
} catch (RuntimeException $exception) {
    $vacancyRejected = strpos($exception->getMessage(), 'vacante') !== false;
}
persistenceExpect(
    $vacancyRejected && $vacancyConnection->procedureCalls === 0,
    'Se permitió vincular una persona con una vacante.'
);

$partialTitleConnection = new PersistenceTestPDO();
$partialTitleConnection->cargoCandidates = [$existingCargo];
$partialTitleRejected = false;
try {
    saveLink($partialTitleConnection, linkItem(title: 'Senior Contracts'));
} catch (RuntimeException $exception) {
    $partialTitleRejected = strpos($exception->getMessage(), 'No existe un cargo') !== false;
}
persistenceExpect(
    $partialTitleRejected && $partialTitleConnection->procedureCalls === 0,
    'Se aceptó una coincidencia parcial del título del cargo.'
);

$wrongSourceConnection = new PersistenceTestPDO();
$wrongSourceConnection->cargoCandidates = [
    array_merge($existingCargo, ['fuente_id' => 99]),
];
$wrongSourceRejected = false;
try {
    saveLink($wrongSourceConnection, linkItem());
} catch (RuntimeException $exception) {
    $wrongSourceRejected = strpos($exception->getMessage(), 'No existe un cargo') !== false;
}
persistenceExpect(
    $wrongSourceRejected && $wrongSourceConnection->procedureCalls === 0,
    'Se aceptó un cargo asociado a otra fuente.'
);

$experienceConnection = new PersistenceTestPDO();
$experienceText = 'DEMO Carla Mendoza Ríos trabajó anteriormente como Senior Contracts Specialist.';
$experienceConnection->cargoCandidates = [$existingCargo];
$experienceItem = [
    'afirmacion' => (object) [
        'sujeto_tipo' => 'persona',
        'sujeto' => 'DEMO Carla Mendoza Ríos',
        'atributo' => 'experiencia',
        'valor' => 'Senior Contracts Specialist',
        'texto_literal' => $experienceText,
        'idioma' => 'en',
        'traduccion_es' => null,
        'es_inferencia' => false,
        'es_vacante' => false,
    ],
    'crea_vinculo' => false,
];
(new ExtractionPersistence($experienceConnection))->saveAccepted(
    $experienceItem,
    persistenceSource(),
    $experienceText,
    [],
    1,
    null,
    []
);
persistenceExpect(
    $experienceConnection->procedureParameters[14] === null
        && $experienceConnection->procedureParameters[16] === null
        && $experienceConnection->procedureParameters[18] === 0
        && $experienceConnection->cargoCandidates === [$existingCargo]
        && $experienceConnection->procedureCalls === 1,
    'Una experiencia anterior creó un cargo o vínculo actual.'
);

$duplicateConnection = new PersistenceTestPDO();
$duplicateConnection->cargoCandidates = [$existingCargo];
$duplicateConnection->procedureException = new PDOException('Duplicate entry', 23000);
$duplicateConnection->procedureException->errorInfo = ['23000', 1062, 'Duplicate entry'];
$duplicateConnection->sameAssertionExists = true;
$duplicateLink = saveLink($duplicateConnection, linkItem());
persistenceExpect(
    $duplicateLink['status'] === 'duplicate'
        && $duplicateConnection->sameAssertionChecks === 1,
    'El reprocesamiento idempotente no se reconoció para la misma afirmación.'
);

function batchLink(string $person, string $title, string $literal): array
{
    return [
        'afirmacion' => (object) [
            'sujeto_tipo' => 'persona',
            'sujeto' => $person,
            'atributo' => 'vinculo',
            'valor' => $title,
            'texto_literal' => $literal,
            'idioma' => 'es',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante' => false,
        ],
        'crea_vinculo' => true,
    ];
}

function batchCargoTitle(string $title, string $literal): array
{
    return [
        'afirmacion' => (object) [
            'sujeto_tipo' => 'cargo',
            'sujeto' => $title,
            'atributo' => 'titulo',
            'valor' => $title,
            'texto_literal' => $literal,
            'idioma' => 'es',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante' => false,
        ],
        'crea_vinculo' => false,
    ];
}

function runAcceptedBatch(
    PersistenceTestPDO $connection,
    array $accepted,
    string $sourceText,
    array $source = ['fuente_id' => 12, 'es_simulada' => 1],
    int $organizationId = 2,
    ?int $expedientId = null,
    ?callable $existsInDatabase = null
): array {
    $isSimulated = (int) ($source['es_simulada'] ?? 0) === 1;
    $source = array_merge([
        'tipo_fuente' => $isSimulated ? 'Simulada' : 'Oficial de la organización',
        'clasificacion_evidencia' => $isSimulated ? 'Tercero' : 'Oficial del cliente',
        'identificador_visible' => $isSimulated ? 'DEMO-TEST' : null,
        'fecha_consulta' => '2026-01-10',
        'fecha_dato' => null,
    ], $source);
    return (new ExtractionPersistence($connection))->persistAcceptedBatch(
        $accepted,
        $source,
        $sourceText,
        [],
        $organizationId,
        $expedientId,
        new ExtractionVerifier(),
        $existsInDatabase
    );
}

$e1Text = 'DEMO Rosa Quispe Tello ocupa Gerente de Abastecimiento. '
    . 'DEMO Luis Paredes Soto ocupa Superintendencia de Contratos.';
$e1Accepted = [
    batchLink(
        'DEMO Rosa Quispe Tello',
        'Gerente de Abastecimiento',
        'DEMO Rosa Quispe Tello ocupa Gerente de Abastecimiento.'
    ),
    batchCargoTitle(
        'Gerente de Abastecimiento',
        'DEMO Rosa Quispe Tello ocupa Gerente de Abastecimiento.'
    ),
    batchLink(
        'DEMO Luis Paredes Soto',
        'Superintendencia de Contratos',
        'DEMO Luis Paredes Soto ocupa Superintendencia de Contratos.'
    ),
];
$e1Connection = new PersistenceTestPDO();
$e1Result = runAcceptedBatch($e1Connection, $e1Accepted, $e1Text);
$e1Links = array_values(array_filter(
    $e1Connection->procedureCallsHistory,
    static fn (array $parameters): bool =>
        ($parameters[5] ?? null) === 'vinculo'
));
$e1Derived = array_values(array_filter(
    $e1Result['aceptadas'],
    static fn (array $item): bool =>
        $item['afirmacion']->sujeto_tipo === 'cargo'
        && $item['afirmacion']->atributo === 'titulo'
        && $item['afirmacion']->valor === 'Superintendencia de Contratos'
));
persistenceExpect(
    count($e1Result['aceptadas']) === 4
        && count($e1Links) === 2
        && $e1Result['summary']['insertadas'] === 4
        && count($e1Derived) === 1
        && $e1Derived[0]['afirmacion']->texto_literal
            === 'DEMO Luis Paredes Soto ocupa Superintendencia de Contratos.'
        && $e1Derived[0]['afirmacion']->traduccion_es === null
        && $e1Connection->procedureCalls === 4,
    'El lote E1 no derivó de forma literal el segundo cargo y persistió ambos vínculos.'
);
persistenceExpect(
    $e1Links[0][14] === 700
        && $e1Links[1][14] === 701
        && $e1Links[0][0] === 2
        && $e1Links[1][0] === 2
        && $e1Links[0][1] === null
        && $e1Links[1][1] === null
        && !$e1Connection->inTransaction(),
    'E1 no conservó la asociación cargo-persona dentro de la organización demostrativa.'
);

$missingTitleConnection = new PersistenceTestPDO();
$missingTitleRejected = false;
try {
    runAcceptedBatch(
        $missingTitleConnection,
        [batchLink('DEMO Persona', 'Título Ausente', 'DEMO Persona ocupa un cargo.')],
        'DEMO Persona ocupa un cargo.'
    );
} catch (RuntimeException $exception) {
    $missingTitleRejected = strpos($exception->getMessage(), 'no está respaldado literalmente') !== false;
}
persistenceExpect(
    $missingTitleRejected
        && $missingTitleConnection->procedureCalls === 0
        && !$missingTitleConnection->inTransaction(),
    'Se inició escritura aunque faltaba evidencia literal para el título del vínculo.'
);

$foreignCargoConnection = new PersistenceTestPDO();
$foreignCargo = array_merge($existingCargo, [
    'cargo_id' => 91,
    'fuente_id' => 99,
    'identificador_visible' => 'DEMO-C-' . substr(
        hash('sha256', '99' . "\x1f" . 'senior contracts specialist'),
        0,
        24
    ),
]);
$foreignCargoConnection->cargoCandidates = [
    $foreignCargo,
];
$foreignCargoResult = runAcceptedBatch(
    $foreignCargoConnection,
    [batchLink('DEMO Persona', 'Senior Contracts Specialist', 'DEMO Persona ocupa Senior Contracts Specialist.')],
    'DEMO Persona ocupa Senior Contracts Specialist.'
);
$foreignLinkCall = array_values(array_filter(
    $foreignCargoConnection->procedureCallsHistory,
    static fn (array $parameters): bool => ($parameters[5] ?? null) === 'vinculo'
))[0];
persistenceExpect(
    $foreignLinkCall[14] !== 91
        && (int) $foreignCargoConnection->cargoCandidates[1]['fuente_id'] === 12
        && count($foreignCargoResult['aceptadas']) === 2,
    'Se reutilizó un cargo de otra fuente en lugar de crear el cargo acreditado por la fuente actual.'
);

$ambiguousBatchConnection = new PersistenceTestPDO();
$ambiguousBatchConnection->cargoCandidates = [
    $existingCargo,
    array_merge($existingCargo, ['cargo_id' => 15]),
];
$ambiguousBatchRejected = false;
try {
    runAcceptedBatch(
        $ambiguousBatchConnection,
        [
            batchCargoTitle(
                'Senior Contracts Specialist',
                'DEMO Persona ocupa Senior Contracts Specialist.'
            ),
            batchLink(
                'DEMO Persona',
                'Senior Contracts Specialist',
                'DEMO Persona ocupa Senior Contracts Specialist.'
            ),
        ],
        'DEMO Persona ocupa Senior Contracts Specialist.'
    );
} catch (RuntimeException $exception) {
    $ambiguousBatchRejected = strpos($exception->getMessage(), 'varios cargos') !== false;
}
persistenceExpect(
    $ambiguousBatchRejected
        && $ambiguousBatchConnection->procedureCalls === 0
        && !$ambiguousBatchConnection->inTransaction(),
    'Se escribió un lote con una asociación de cargo ambigua.'
);

$ambiguousLinkConnection = new PersistenceTestPDO();
$ambiguousLinkConnection->cargoCandidates = [$existingCargo];
$ambiguousLinkConnection->personCandidates = [[
    'persona_id' => 21,
    'identificador_visible' => 'DEMO-P-' . substr(
        hash('sha256', '12' . "\x1f" . 'demo persona'),
        0,
        24
    ),
    'nombre' => 'DEMO Persona',
    'fuente_id' => 12,
    'es_simulada' => 1,
]];
$ambiguousLinkConnection->linkCandidates = [
    ['vinculo_id' => 81, 'persona_id' => 21, 'organizacion_id' => 2, 'cargo_id' => 13, 'fuente_id' => 12],
    ['vinculo_id' => 82, 'persona_id' => 21, 'organizacion_id' => 2, 'cargo_id' => 13, 'fuente_id' => 12],
];
$ambiguousLinkRejected = false;
try {
    runAcceptedBatch(
        $ambiguousLinkConnection,
        [
            batchCargoTitle(
                'Senior Contracts Specialist',
                'DEMO Persona ocupa Senior Contracts Specialist.'
            ),
            batchLink(
                'DEMO Persona',
                'Senior Contracts Specialist',
                'DEMO Persona ocupa Senior Contracts Specialist.'
            ),
        ],
        'DEMO Persona ocupa Senior Contracts Specialist.'
    );
} catch (RuntimeException $exception) {
    $ambiguousLinkRejected = strpos($exception->getMessage(), 'varios vínculos') !== false;
}
persistenceExpect(
    $ambiguousLinkRejected
        && $ambiguousLinkConnection->procedureCalls === 0
        && !$ambiguousLinkConnection->inTransaction(),
    'Se inició el lote con varios vínculos previos equivalentes.'
);

$experienceBatchConnection = new PersistenceTestPDO();
$experienceBatchText = 'DEMO Persona trabajó anteriormente como Senior Contracts Specialist.';
$experienceBatch = runAcceptedBatch(
    $experienceBatchConnection,
    [$experienceItem],
    $experienceBatchText
);
persistenceExpect(
    $experienceBatch['summary']['insertadas'] === 1
        && $experienceBatchConnection->procedureParameters[14] === null
        && $experienceBatchConnection->procedureParameters[16] === null
        && $experienceBatchConnection->procedureParameters[18] === 0
        && $experienceBatchConnection->cargoCandidates === [],
    'Una experiencia anterior creó un cargo o un vínculo en el lote.'
);

$idempotentBatchConnection = new PersistenceTestPDO();
$idempotentBatchConnection->cargoCandidates = [$existingCargo];
$idempotentBatchConnection->personCandidates = [[
    'persona_id' => 30,
    'identificador_visible' => 'DEMO-P-' . substr(
        hash('sha256', '12' . "\x1f" . 'demo carla mendoza ríos'),
        0,
        24
    ),
    'nombre' => 'DEMO Carla Mendoza Ríos',
    'fuente_id' => 12,
    'es_simulada' => 1,
]];
$idempotentBatchConnection->linkCandidates = [[
    'vinculo_id' => 33,
    'persona_id' => 30,
    'organizacion_id' => 2,
    'cargo_id' => 13,
    'fuente_id' => 12,
]];
$idempotentBatchConnection->procedureOutput['inserted'] = 0;
$idempotentBatchConnection->sameAssertionExists = true;
$idempotentBatchResult = runAcceptedBatch(
    $idempotentBatchConnection,
    [batchLink(
        'DEMO Carla Mendoza Ríos',
        'Senior Contracts Specialist',
        'Titular: Senior Contracts Specialist.'
    )],
    'Titular: Senior Contracts Specialist. Acerca de: DEMO Carla Mendoza Ríos.',
    existsInDatabase: static fn (stdClass $claim, int $sourceId): bool => true
);
persistenceExpect(
    $idempotentBatchResult['summary']['reprocesadas'] === 1
        && $idempotentBatchResult['summary']['insertadas'] === 0
        && $idempotentBatchConnection->procedureCalls === 1
        && $idempotentBatchConnection->procedureParameters[14] === 13
        && $idempotentBatchConnection->procedureParameters[15] === 30,
    'El reprocesamiento del lote no mantuvo el control idempotente VR-7.'
);

$failedBatchConnection = new PersistenceTestPDO();
$failedBatchConnection->failOnProcedureCall = 2;
$failedBatchRolledBack = false;
try {
    runAcceptedBatch($failedBatchConnection, $e1Accepted, $e1Text);
} catch (PDOException $exception) {
    $failedBatchRolledBack = $exception->getMessage() === 'Simulated procedure failure';
}
persistenceExpect(
    $failedBatchRolledBack
        && !$failedBatchConnection->inTransaction()
        && $failedBatchConnection->committedAssertions === []
        && $failedBatchConnection->cargoCandidates === [],
    'Un fallo durante la persistencia no revirtió todas las escrituras simuladas del lote.'
);

$realBatchConnection = new PersistenceTestPDO();
$realBatch = runAcceptedBatch(
    $realBatchConnection,
    [$experienceItem],
    $experienceBatchText,
    ['fuente_id' => 44, 'es_simulada' => 0],
    1,
    51
);
persistenceExpect(
    $realBatch['summary']['insertadas'] === 1
        && $realBatchConnection->procedureParameters[0] === 1
        && $realBatchConnection->procedureParameters[1] === 51
        && $realBatchConnection->procedureParameters[2] === 44,
    'El lote real no conservó la organización y el expediente de la fuente real.'
);

$crossOrganizationConnection = new PersistenceTestPDO();
$crossOrganizationRejected = false;
try {
    runAcceptedBatch(
        $crossOrganizationConnection,
        [$experienceItem],
        $experienceBatchText,
        ['fuente_id' => 44, 'es_simulada' => 0],
        2,
        null
    );
} catch (RuntimeException $exception) {
    $crossOrganizationRejected = strpos($exception->getMessage(), 'separación') !== false;
}
persistenceExpect(
    $crossOrganizationRejected && $crossOrganizationConnection->procedureCalls === 0,
    'Se permitió persistir información real en la organización demostrativa.'
);

$schemaSql = file_get_contents(dirname(__DIR__, 2) . '/database/schema.sql');
$atomicMigrationSql = file_get_contents(
    dirname(__DIR__, 2) . '/database/migracion_dia4_atomico.sql'
);
persistenceExpect(
    is_string($schemaSql) && is_string($atomicMigrationSql),
    'No se pudieron leer los archivos SQL para comprobar la migración atómica.'
);
$schemaSql = str_replace(["\r\n", "\r"], "\n", $schemaSql);
$atomicMigrationSql = str_replace(["\r\n", "\r"], "\n", $atomicMigrationSql);
$routineMarker = "CREATE DEFINER = 'preverix_version_definer'@'localhost'\n"
    . 'PROCEDURE registrar_extraccion_verificada(';
$schemaRoutineStart = strpos($schemaSql, $routineMarker);
$migrationRoutineMarker = "CREATE OR REPLACE DEFINER = 'preverix_version_definer'@'localhost'\n"
    . 'PROCEDURE registrar_extraccion_verificada(';
$migrationRoutineStart = strpos($atomicMigrationSql, $migrationRoutineMarker);
persistenceExpect(
    $schemaRoutineStart !== false && $migrationRoutineStart !== false,
    'Falta una definición completa del procedimiento de persistencia atómica.'
);
$schemaRoutineEnd = strpos($schemaSql, 'END//', $schemaRoutineStart);
$migrationRoutineEnd = strpos($atomicMigrationSql, 'END//', $migrationRoutineStart);
persistenceExpect(
    $schemaRoutineEnd !== false && $migrationRoutineEnd !== false,
    'La definición del procedimiento no termina antes del delimitador SQL.'
);
$schemaRoutine = substr($schemaSql, $schemaRoutineStart, $schemaRoutineEnd + 5 - $schemaRoutineStart);
$migrationRoutine = substr(
    $atomicMigrationSql,
    $migrationRoutineStart,
    $migrationRoutineEnd + 5 - $migrationRoutineStart
);
$migrationRoutine = str_replace(
    'CREATE OR REPLACE DEFINER =',
    'CREATE DEFINER =',
    $migrationRoutine
);
$commitCount = substr_count($schemaRoutine, 'COMMIT;');
$guardedCommitCount = preg_match_all(
    '/IF v_propietario_transaccion = 1 THEN\s+COMMIT;/',
    $schemaRoutine
);
persistenceExpect(
    $schemaRoutine === $migrationRoutine
        && strpos($schemaRoutine, 'COMMENT \'preverix_extraction_atomic_v1\'') !== false
        && strpos($schemaRoutine, 'COALESCE(@preverix_extraction_batch_transaction, 0) <> 1') !== false
        && $commitCount === $guardedCommitCount
        && substr_count($atomicMigrationSql, 'PROCEDURE registrar_extraccion_verificada(') === 1,
    'El esquema y la migración no comparten una única rutina completa con commits controlados.'
);

echo "Persistencia de extracción: pruebas unitarias locales superadas.\n";
