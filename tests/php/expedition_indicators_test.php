<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/ExpeditionIndicators.php';

function indicatorExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec(
    'CREATE TABLE organizaciones (organizacion_id INTEGER PRIMARY KEY, es_simulada INTEGER NOT NULL);
     CREATE TABLE fuentes (fuente_id INTEGER PRIMARY KEY, es_simulada INTEGER NOT NULL);
     CREATE TABLE cargos (cargo_id INTEGER PRIMARY KEY, es_simulado INTEGER NOT NULL);
     CREATE TABLE personas (persona_id INTEGER PRIMARY KEY, es_simulada INTEGER NOT NULL);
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
         expediente_id INTEGER NOT NULL,
         fuente_id INTEGER NOT NULL,
         cargo_id INTEGER NULL,
         es_historico INTEGER NOT NULL,
         estado_vigencia TEXT NOT NULL
     );
     CREATE TABLE afirmacion_extraccion (
         afirmacion_id INTEGER PRIMARY KEY,
         es_simulada INTEGER NOT NULL,
         cargo_id INTEGER NULL,
         persona_id INTEGER NULL,
         vinculo_id INTEGER NULL
     );
     INSERT INTO organizaciones VALUES (1, 0), (2, 1);
     INSERT INTO fuentes VALUES (1, 0), (2, 1);
     INSERT INTO cargos VALUES (11, 0), (12, 1);
     INSERT INTO personas VALUES (21, 0), (22, 1);
     INSERT INTO vinculos VALUES
         (31, 21, 1, 11, 1),
         (32, 22, 2, 12, 2);
     INSERT INTO afirmaciones VALUES
         (41, 1, 1, 1, 11, 0, "Vigente con evidencia"),
         (42, 2, 2, 2, 12, 0, "Vigente con evidencia"),
         (43, 1, 1, 1, NULL, 1, "Histórico"),
         (44, 1, 1, 1, 12, 0, "Vigente con evidencia"),
         (45, 1, 99, 1, NULL, 0, "Vigente con evidencia");
     INSERT INTO afirmacion_extraccion VALUES
         (41, 0, 11, 21, 31),
         (42, 1, 12, 22, 32),
         (44, 1, 12, 22, 32);'
);

$realIndicators = ExpeditionIndicators::fetch($pdo, 1, 1);
indicatorExpect(
    $realIndicators === [
        'afirmaciones' => 1,
        'cargos' => 1,
        'personas' => 1,
        'vinculos' => 1,
    ],
    'Los indicadores reales deben excluir DEMO, afirmaciones históricas y otros expedientes.'
);

$demoIndicators = ExpeditionIndicators::fetch($pdo, 2, 2);
indicatorExpect(
    $demoIndicators === [
        'afirmaciones' => 0,
        'cargos' => 0,
        'personas' => 0,
        'vinculos' => 0,
    ],
    'Los indicadores del expediente real no deben incluir ni presentar registros DEMO como reales.'
);

echo "Indicadores del expediente: aislamiento real/DEMO validado con SQLite en memoria.\n";
