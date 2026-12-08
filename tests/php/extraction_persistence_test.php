<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/ExtractionVerifier.php';
require_once dirname(__DIR__, 2) . '/app/services/ExtractionPersistence.php';

final class PersistenceTestPDO extends PDO
{
    public array $cargoCandidates = [];
    public array $procedureParameters = [];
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
            if ($this->connection->procedureException !== null) {
                throw $this->connection->procedureException;
            }
            if (($params[3] ?? null) === 'cargo' && is_string($params[16] ?? null)) {
                $cargoPayload = json_decode($params[16], true, 512, JSON_THROW_ON_ERROR);
                $this->connection->cargoCandidates[] = [
                    'cargo_id' => 700,
                    'titulo_original' => $cargoPayload['titulo_original'],
                    'fuente_id' => (int) $params[2],
                    'es_simulado' => 1,
                    'es_vacante' => (int) $params[13],
                ];
            }
        } elseif (strpos($this->query, 'FROM afirmacion_extraccion') !== false) {
            $this->connection->sameAssertionChecks++;
        }

        return true;
    }

    public function fetch(
        int $mode = PDO::FETCH_DEFAULT,
        int $cursorOrientation = PDO::FETCH_ORI_NEXT,
        int $cursorOffset = 0
    ): mixed {
        return $this->connection->procedureOutput;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if (strpos($this->query, 'FROM cargos') !== false) {
            return $this->connection->cargoCandidates;
        }

        return [];
    }

    public function fetchColumn(int $column = 0): mixed
    {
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
    'titulo_original' => 'Senior Contracts Specialist',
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

echo "Persistencia de extracción: pruebas unitarias locales superadas.\n";
