<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/OrganizationScope.php';
require_once dirname(__DIR__, 2) . '/app/services/ExtractionPersistence.php';

function scopeExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec(
    'CREATE TABLE fuentes (fuente_id INTEGER PRIMARY KEY, es_simulada INTEGER NOT NULL);
     CREATE TABLE cargos (
         cargo_id INTEGER PRIMARY KEY,
         es_simulado INTEGER NOT NULL,
         fuente_id INTEGER NULL
     );
     CREATE TABLE personas (
         persona_id INTEGER PRIMARY KEY,
         identificador_visible TEXT NULL,
         nombre TEXT NOT NULL,
         es_simulada INTEGER NOT NULL,
         fuente_id INTEGER NULL
     );
     CREATE TABLE vinculos (
         vinculo_id INTEGER PRIMARY KEY,
         persona_id INTEGER NOT NULL,
         organizacion_id INTEGER NOT NULL,
         cargo_id INTEGER NULL,
         fuente_id INTEGER NOT NULL
     );
     CREATE TABLE afirmaciones (
         afirmacion_id INTEGER PRIMARY KEY,
         organizacion_id INTEGER NOT NULL,
         cargo_id INTEGER NULL,
         sujeto TEXT NOT NULL,
         fuente_id INTEGER NOT NULL,
         es_historico INTEGER NOT NULL DEFAULT 0,
         estado_vigencia TEXT NOT NULL DEFAULT "Vigente con evidencia"
     );'
);

$pdo->exec(
    "INSERT INTO fuentes VALUES (101, 0), (102, 1), (103, 1);
     INSERT INTO cargos VALUES
         (11, 0, 101), (12, 1, 102), (13, 0, 103), (14, 0, 101), (15, 1, 102),
         (16, 0, 101), (17, 0, 101), (18, 1, 102);
     INSERT INTO personas VALUES
         (9, NULL, 'Rosa Quispe Tello', 0, 101),
         (10, 'DEMO-P-10', 'DEMO Carla Mendoza Ríos', 1, 102),
         (12, NULL, 'Persona sin organización', 0, 101),
         (13, NULL, 'Persona solo histórica', 0, 101);
     INSERT INTO afirmaciones VALUES
         (201, 1, 11, 'Gerente de Abastecimiento', 101, 0, 'Vigente con evidencia'),
         (202, 2, 12, 'Senior Contracts Specialist', 102, 0, 'Vigente con evidencia'),
         (203, 1, 13, 'Cargo simulado filtrado', 103, 0, 'Vigente con evidencia'),
         (204, 1, NULL, 'Rosa Quispe Tello', 101, 0, 'Vigente con evidencia'),
         (205, 2, NULL, 'DEMO-P-10', 102, 0, 'Vigente con evidencia'),
         (206, 1, 16, 'Cargo corregido del E2', 101, 1, 'Histórico'),
         (207, 1, 17, 'Cargo con respaldo activo', 101, 0, 'Vigente con evidencia'),
         (208, 2, 18, 'Cargo demo solo histórico', 102, 1, 'Histórico'),
         (209, 1, NULL, 'Persona solo histórica', 101, 1, 'Histórico');
     INSERT INTO vinculos VALUES
         (301, 9, 1, 11, 101),
         (302, 10, 2, 12, 102),
         (303, 9, 2, 15, 102);"
);

$selectIds = static function (
    PDO $connection,
    string $entity,
    string $predicate,
    array $parameters
): array {
    $key = $entity === 'cargo' ? 'cargo_id' : 'persona_id';
    $alias = $entity;
    $table = $entity === 'cargo' ? 'cargos' : 'personas';
    $statement = $connection->prepare(
        "SELECT {$alias}.{$key} FROM {$table} AS {$alias} WHERE {$predicate} ORDER BY {$alias}.{$key}"
    );
    $statement->execute($parameters);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
};

$realCargos = $selectIds(
    $pdo,
    'cargo',
    OrganizationScope::cargoPredicate(),
    OrganizationScope::cargoParameters(1, 0)
);
$demoCargos = $selectIds(
    $pdo,
    'cargo',
    OrganizationScope::cargoPredicate(),
    OrganizationScope::cargoParameters(2, 1)
);
$realPeople = $selectIds(
    $pdo,
    'persona',
    OrganizationScope::personPredicate(),
    OrganizationScope::personParameters(1, 0)
);
$demoPeople = $selectIds(
    $pdo,
    'persona',
    OrganizationScope::personPredicate(),
    OrganizationScope::personParameters(2, 1)
);

scopeExpect($realCargos === [11, 17], 'La organización 1 recibió cargos ajenos, datos demostrativos o cargos con respaldo solo histórico (16).');
scopeExpect($demoCargos === [12], 'La organización 2 no recibió su cargo, recibió datos reales o un cargo con respaldo solo histórico (18).');
scopeExpect($realPeople === [9], 'La organización 1 recibió personas ajenas, simuladas o personas con respaldo solo histórico (12, 13).');
scopeExpect($demoPeople === [10], 'La organización 2 no recibió su persona o recibió datos reales.');

$demoLinkQuery = $pdo->prepare(
    'SELECT vinculo.vinculo_id
     FROM vinculos AS vinculo
     INNER JOIN fuentes AS fuente ON fuente.fuente_id = vinculo.fuente_id
     INNER JOIN personas AS persona ON persona.persona_id = vinculo.persona_id
     INNER JOIN cargos AS cargo ON cargo.cargo_id = vinculo.cargo_id
     WHERE vinculo.organizacion_id = :organizacion_id
       AND fuente.es_simulada = :es_simulada
       AND persona.es_simulada = :es_simulada
       AND cargo.es_simulado = :es_simulada'
);
$demoLinkQuery->execute([':organizacion_id' => 2, ':es_simulada' => 1]);
scopeExpect(
    array_map('intval', $demoLinkQuery->fetchAll(PDO::FETCH_COLUMN)) === [302],
    'La organización 2 no consultó sus vínculos de naturaleza demostrativa.'
);

$demoEvidenceQuery = $pdo->prepare(
    'SELECT afirmacion.afirmacion_id
     FROM afirmaciones AS afirmacion
     INNER JOIN fuentes AS fuente ON fuente.fuente_id = afirmacion.fuente_id
     WHERE afirmacion.organizacion_id = :organizacion_id
       AND afirmacion.es_historico = 0
       AND fuente.es_simulada = :es_simulada
     ORDER BY afirmacion.afirmacion_id'
);
$demoEvidenceQuery->execute([':organizacion_id' => 2, ':es_simulada' => 1]);
scopeExpect(
    array_map('intval', $demoEvidenceQuery->fetchAll(PDO::FETCH_COLUMN)) === [202, 205],
    'La organización 2 no consultó sus afirmaciones y evidencias demostrativas.'
);

$contextPdo = new PDO('sqlite::memory:');
$contextPdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$contextPdo->exec(
    'CREATE TABLE organizaciones (
         organizacion_id INTEGER PRIMARY KEY,
         identificador_visible TEXT NULL,
         es_simulada INTEGER NOT NULL
     );
     CREATE TABLE expedientes (
         expediente_id INTEGER PRIMARY KEY,
         organizacion_id INTEGER NOT NULL
     );
     INSERT INTO organizaciones VALUES (1, NULL, 0), (2, "DEMO-ORG-DIA4", 1);
     INSERT INTO expedientes VALUES (1, 2), (2, 1);'
);
$context = (new ExtractionPersistence($contextPdo))->resolveOrganizationContext([
    'es_simulada' => 0,
]);
scopeExpect(
    $context === ['organizacion_id' => 1, 'expediente_id' => 2],
    'El extractor eligió un expediente global que no corresponde a la organización real.'
);
$demoContext = (new ExtractionPersistence($contextPdo))->resolveOrganizationContext([
    'es_simulada' => 1,
]);
scopeExpect(
    $demoContext === ['organizacion_id' => 2, 'expediente_id' => null],
    'La fuente demostrativa recibió una organización o expediente incorrectos.'
);

echo "Aislamiento por organización: pruebas locales con SQLite superadas.\n";
