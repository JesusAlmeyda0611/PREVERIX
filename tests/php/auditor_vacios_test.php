<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/AuditorVacios.php';

function auditorExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$makeClaim = static function (string $evidence, string $vigency = 'Vigente con evidencia'): array {
    return [
        'estado_evidencia' => $evidence,
        'estado_vigencia' => $vigency,
    ];
};

auditorExpect(
    AuditorVacios::classify(false, []) === 'No aplica',
    'Una celda no aplicable no debe generar vacío.'
);
auditorExpect(
    AuditorVacios::classify(true, []) === 'Sin evidencia',
    'Una celda sin afirmaciones debe quedar sin evidencia.'
);
auditorExpect(
    AuditorVacios::classify(true, [
        $makeClaim('Sugerido por PREVERIX'),
        $makeClaim('Pendiente o en conflicto', 'Vigencia pendiente'),
    ]) === 'Solo sugerida',
    'Las sugerencias y afirmaciones pendientes deben clasificarse como solo sugeridas.'
);
auditorExpect(
    AuditorVacios::classify(true, [
        $makeClaim('Reportado por tercero'),
    ]) === 'Evidencia parcial',
    'Una afirmación de tercero debe clasificarse como evidencia parcial.'
);
auditorExpect(
    AuditorVacios::classify(true, [
        $makeClaim('Declarado por el profesional'),
    ]) === 'Evidencia parcial',
    'Una afirmación declarada por el profesional debe clasificarse como evidencia parcial.'
);
auditorExpect(
    AuditorVacios::classify(true, [
        $makeClaim('Confirmado por el cliente'),
    ]) === 'Con evidencia del cliente',
    'La confirmación vigente del cliente debe cubrir la celda.'
);
auditorExpect(
    AuditorVacios::classify(true, [
        $makeClaim('Corroborado por fuentes independientes'),
    ]) === 'Con evidencia del cliente',
    'La corroboración independiente vigente debe cubrir la celda.'
);
auditorExpect(
    AuditorVacios::classify(true, [
        $makeClaim('Confirmado por el cliente', 'Vigencia pendiente'),
    ]) === 'Evidencia parcial',
    'Una afirmación confirmada sin vigencia verificada no debe cubrir la celda.'
);
auditorExpect(
    AuditorVacios::CLOSURE_MESSAGE
        === 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
    'El texto de cierre obligatorio debe conservarse literalmente.'
);

$procurementHeadTask = AuditorVacios::correctiveTask(
    'Compras de bienes',
    'Jefatura / superint.'
);
auditorExpect(
    str_contains($procurementHeadTask, '"Minera Las Bambas" jefe compras de bienes')
        && str_contains($procurementHeadTask, '"Las Bambas" procurement head goods'),
    'La tarea de la celda crítica debe incorporar las consultas del D0.'
);
$supplyChainTask = AuditorVacios::correctiveTask('Cadena de suministro', 'Gerencia');
auditorExpect(
    str_contains($supplyChainTask, '"Minera Las Bambas" gerencia cadena de suministro')
        && str_contains($supplyChainTask, '"Las Bambas" supply chain manager'),
    'La tarea de cadena de suministro debe incluir las consultas del D0.'
);
$industrialBuyerTask = AuditorVacios::correctiveTask('Compras de bienes', 'Profesional');
auditorExpect(
    str_contains($industrialBuyerTask, '"Minera Las Bambas" comprador de materiales industriales')
        && str_contains($industrialBuyerTask, '"Las Bambas" industrial materials buyer'),
    'La tarea de comprador industrial debe incluir las consultas del D0.'
);
$otherCellTask = AuditorVacios::correctiveTask('Materiales y almacenes', 'Profesional');
auditorExpect(
    str_contains($otherCellTask, 'El D0 no define consultas específicas'),
    'Las celdas sin consultas D0 no deben recibir términos de búsqueda inventados.'
);

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec(
    'CREATE TABLE organizaciones (
        organizacion_id INTEGER PRIMARY KEY,
        es_simulada INTEGER NOT NULL
    );
    CREATE TABLE expedientes (
        expediente_id INTEGER PRIMARY KEY,
        organizacion_id INTEGER NOT NULL,
        cliente TEXT NOT NULL,
        ruta TEXT NOT NULL
    );
    CREATE TABLE celdas_matriz (
        celda_matriz_id INTEGER PRIMARY KEY,
        expediente_id INTEGER NOT NULL,
        familia TEXT NOT NULL,
        nivel TEXT NOT NULL,
        aplicable INTEGER NOT NULL,
        prioridad TEXT NOT NULL,
        estado_investigacion TEXT NOT NULL
    );
    CREATE TABLE fuentes (
        fuente_id INTEGER PRIMARY KEY,
        es_simulada INTEGER NOT NULL
    );
    CREATE TABLE cargos (
        cargo_id INTEGER PRIMARY KEY,
        identificador_visible TEXT,
        es_simulado INTEGER NOT NULL,
        titulo_original TEXT NOT NULL,
        familia_funcional TEXT,
        nivel TEXT,
        fuente_id INTEGER
    );
    CREATE TABLE afirmaciones (
        afirmacion_id INTEGER PRIMARY KEY,
        organizacion_id INTEGER NOT NULL,
        expediente_id INTEGER,
        fuente_id INTEGER NOT NULL,
        cargo_id INTEGER,
        celda_matriz_id INTEGER,
        sujeto TEXT NOT NULL,
        atributo TEXT NOT NULL,
        valor TEXT NOT NULL,
        estado_evidencia TEXT NOT NULL,
        estado_vigencia TEXT NOT NULL,
        es_historico INTEGER NOT NULL
    );
    CREATE TABLE afirmacion_extraccion (
        afirmacion_id INTEGER PRIMARY KEY,
        fuente_id INTEGER,
        cargo_id INTEGER,
        es_simulada INTEGER
    );'
);

$pdo->exec(
    "INSERT INTO organizaciones VALUES (1, 0), (2, 1);
     INSERT INTO expedientes VALUES
        (1, 1, 'Expediente real de prueba', 'R00'),
        (2, 2, 'Expediente DEMO de prueba', 'R00');
     INSERT INTO fuentes VALUES (101, 0), (201, 1);"
);

$families = ['Cadena de suministro', 'Compras de bienes', 'Materiales y almacenes'];
$levels = ['Gerencia', 'Jefatura / superint.', 'Profesional'];
$cells = [];
$insertCell = $pdo->prepare(
    'INSERT INTO celdas_matriz
        (celda_matriz_id, expediente_id, familia, nivel, aplicable, prioridad, estado_investigacion)
     VALUES
        (:cell_id, :expedition_id, :family, :level, :applicable, :priority, :state)'
);
$cellId = 1;
foreach ($families as $familyIndex => $family) {
    foreach ($levels as $levelIndex => $level) {
        $applicable = $cellId === 1 ? 0 : 1;
        $insertCell->execute([
            ':cell_id' => $cellId,
            ':expedition_id' => 1,
            ':family' => $family,
            ':level' => $level,
            ':applicable' => $applicable,
            ':priority' => 'Media',
            ':state' => 'Pendiente',
        ]);
        $cells[$family . "\0" . $level] = $cellId;
        $cellId++;
    }
}

$demoCellId = 101;
foreach ($families as $family) {
    foreach ($levels as $level) {
        $insertCell->execute([
            ':cell_id' => $demoCellId,
            ':expedition_id' => 2,
            ':family' => $family,
            ':level' => $level,
            ':applicable' => 1,
            ':priority' => 'Media',
            ':state' => 'Pendiente',
        ]);
        $demoCellId++;
    }
}

$insertCargo = $pdo->prepare(
    'INSERT INTO cargos
        (cargo_id, identificador_visible, es_simulado, titulo_original, familia_funcional, nivel, fuente_id)
     VALUES (:cargo_id, :identifier, :simulated, :title, :family, :level, :source_id)'
);
$insertAssertion = $pdo->prepare(
    'INSERT INTO afirmaciones
        (afirmacion_id, organizacion_id, expediente_id, fuente_id, cargo_id, celda_matriz_id,
         sujeto, atributo, valor, estado_evidencia, estado_vigencia, es_historico)
     VALUES
        (:assertion_id, :organization_id, :expedition_id, :source_id, :cargo_id, :cell_id,
         :subject, :attribute, :value, :evidence, :vigency, :historical)'
);
$claimId = 1;
$addCargoClaim = static function (
    PDO $connection,
    PDOStatement $cargoStatement,
    PDOStatement $assertionStatement,
    int $cargoId,
    int $assertionId,
    int $cellId,
    string $family,
    string $level,
    string $title,
    string $evidence,
    string $vigency = 'Vigente con evidencia',
    int $historical = 0,
    int $organizationId = 1,
    int $expeditionId = 1,
    int $sourceId = 101,
    int $simulated = 0,
    bool $createCargo = true
): void {
    if ($createCargo) {
        $cargoStatement->execute([
            ':cargo_id' => $cargoId,
            ':identifier' => $simulated === 1 ? 'DEMO-C-' . $cargoId : null,
            ':simulated' => $simulated,
            ':title' => $title,
            ':family' => $family,
            ':level' => $level,
            ':source_id' => $sourceId,
        ]);
    }
    $assertionStatement->execute([
        ':assertion_id' => $assertionId,
        ':organization_id' => $organizationId,
        ':expedition_id' => $expeditionId,
        ':source_id' => $sourceId,
        ':cargo_id' => $cargoId,
        ':cell_id' => $cellId,
        ':subject' => $title,
        ':attribute' => 'Título',
        ':value' => $title,
        ':evidence' => $evidence,
        ':vigency' => $vigency,
        ':historical' => $historical,
    ]);
};

$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    301,
    $claimId++,
    $cells['Cadena de suministro' . "\0" . 'Gerencia'],
    'Cadena de suministro',
    'Gerencia',
    'Cargo histórico',
    'Confirmado por el cliente',
    'Histórico',
    1
);
$insertAssertion->execute([
    ':assertion_id' => $claimId++,
    ':organization_id' => 1,
    ':expedition_id' => 1,
    ':source_id' => 101,
    ':cargo_id' => null,
    ':cell_id' => $cells['Cadena de suministro' . "\0" . 'Jefatura / superint.'],
    ':subject' => 'Afirmación sin cargo',
    ':attribute' => 'Título',
    ':value' => 'Afirmación no asociada a un cargo',
    ':evidence' => 'Confirmado por el cliente',
    ':vigency' => 'Vigente con evidencia',
    ':historical' => 0,
]);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    302,
    $claimId++,
    $cells['Cadena de suministro' . "\0" . 'Profesional'],
    'Cadena de suministro',
    'Profesional',
    'Cargo sugerido',
    'Sugerido por PREVERIX',
    'Vigencia pendiente'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    303,
    $claimId++,
    $cells['Compras de bienes' . "\0" . 'Gerencia'],
    'Compras de bienes',
    'Gerencia',
    'Cargo de tercero',
    'Reportado por tercero',
    'Vigente con evidencia',
    0,
    1,
    1,
    101,
    0,
    false
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    303,
    $claimId++,
    $cells['Compras de bienes' . "\0" . 'Gerencia'],
    'Compras de bienes',
    'Gerencia',
    'Cargo de tercero',
    'Reportado por tercero'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    304,
    $claimId++,
    $cells['Materiales y almacenes' . "\0" . 'Jefatura / superint.'],
    'Materiales y almacenes',
    'Jefatura / superint.',
    'Cargo confirmado',
    'Confirmado por el cliente'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    305,
    $claimId++,
    $cells['Materiales y almacenes' . "\0" . 'Profesional'],
    'Materiales y almacenes',
    'Profesional',
    'Cargo corroborado',
    'Corroborado por fuentes independientes'
);

$report = AuditorVacios::audit($pdo, 1);
auditorExpect(
    count($report['celdas']) === 9,
    'El auditor debe evaluar las nueve celdas existentes de la matriz.'
);
$statusByCell = [];
foreach ($report['celdas'] as $cell) {
    $statusByCell[$cell['familia'] . "\0" . $cell['nivel']] = $cell;
}

auditorExpect(
    $statusByCell['Cadena de suministro' . "\0" . 'Gerencia']['estado_cobertura'] === 'No aplica',
    'La matriz debe preservar la condición No aplica.'
);
auditorExpect(
    $statusByCell['Cadena de suministro' . "\0" . 'Jefatura / superint.']['estado_cobertura'] === 'Sin evidencia',
    'Una afirmación solo histórica no debe contar como evidencia actual.'
);
auditorExpect(
    $statusByCell['Cadena de suministro' . "\0" . 'Profesional']['estado_cobertura'] === 'Solo sugerida',
    'La celda con una sugerencia debe aparecer en ese estado.'
);
$partialCell = $statusByCell['Compras de bienes' . "\0" . 'Gerencia'];
auditorExpect(
    $partialCell['estado_cobertura'] === 'Evidencia parcial'
        && $partialCell['cantidad_cargos'] === 1
        && $partialCell['cantidad_afirmaciones'] === 2,
    'La celda debe contar cargos únicos y afirmaciones activas por separado.'
);
auditorExpect(
    $statusByCell['Materiales y almacenes' . "\0" . 'Jefatura / superint.']['estado_cobertura']
        === 'Con evidencia del cliente',
    'La afirmación confirmada y vigente debe cubrir la celda.'
);
auditorExpect(
    $statusByCell['Materiales y almacenes' . "\0" . 'Profesional']['estado_cobertura']
        === 'Con evidencia del cliente',
    'La afirmación corroborada y vigente debe cubrir la celda.'
);
auditorExpect(
    $report['mensaje_cierre'] === null && count($report['vacios']) > 0,
    'El cierre de ausencia de vacíos no debe mostrarse cuando hay celdas vacías.'
);

$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    402,
    $claimId++,
    $cells['Cadena de suministro' . "\0" . 'Jefatura / superint.'],
    'Cadena de suministro',
    'Jefatura / superint.',
    'Cargo confirmado',
    'Confirmado por el cliente'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    302,
    $claimId++,
    $cells['Cadena de suministro' . "\0" . 'Profesional'],
    'Cadena de suministro',
    'Profesional',
    'Cargo sugerido',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    0,
    1,
    1,
    101,
    0,
    false
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    303,
    $claimId++,
    $cells['Compras de bienes' . "\0" . 'Gerencia'],
    'Compras de bienes',
    'Gerencia',
    'Cargo de tercero',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    0,
    1,
    1,
    101,
    0,
    false
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    403,
    $claimId++,
    $cells['Compras de bienes' . "\0" . 'Jefatura / superint.'],
    'Compras de bienes',
    'Jefatura / superint.',
    'Cargo confirmado',
    'Confirmado por el cliente'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    406,
    $claimId++,
    $cells['Compras de bienes' . "\0" . 'Profesional'],
    'Compras de bienes',
    'Profesional',
    'Cargo confirmado',
    'Confirmado por el cliente'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    404,
    $claimId++,
    $cells['Materiales y almacenes' . "\0" . 'Gerencia'],
    'Materiales y almacenes',
    'Gerencia',
    'Cargo confirmado',
    'Confirmado por el cliente'
);
$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    405,
    $claimId++,
    $cells['Materiales y almacenes' . "\0" . 'Jefatura / superint.'],
    'Materiales y almacenes',
    'Jefatura / superint.',
    'Cargo confirmado',
    'Confirmado por el cliente'
);
$closureReport = AuditorVacios::audit($pdo, 1);
auditorExpect(
    $closureReport['vacios'] === []
        && $closureReport['mensaje_cierre'] === AuditorVacios::CLOSURE_MESSAGE,
    'El auditor debe producir la frase obligatoria solo cuando la matriz no tiene vacíos.'
);

$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    401,
    $claimId,
    101,
    'Cadena de suministro',
    'Gerencia',
    'Cargo demostrativo',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    0,
    2,
    2,
    201,
    1
);
$demoReport = AuditorVacios::audit($pdo, 2);
$demoCell = $demoReport['celdas'][0];
auditorExpect(
    $demoReport['organizacion_simulada'] === true
        && $demoCell['cantidad_cargos'] === 1
        && $demoCell['cargos'][0]['es_simulado'] === true
        && $report['celdas'][0]['cantidad_cargos'] === 0,
    'Las afirmaciones simuladas deben permanecer aisladas y etiquetadas.'
);

$addCargoClaim(
    $pdo,
    $insertCargo,
    $insertAssertion,
    499,
    $claimId + 1,
    $cells['Materiales y almacenes' . "\0" . 'Gerencia'],
    'Materiales y almacenes',
    'Gerencia',
    'Cargo de naturaleza incompatible',
    'Confirmado por el cliente',
    'Vigente con evidencia',
    0,
    1,
    1,
    201,
    1
);
$associationRejected = false;
try {
    AuditorVacios::audit($pdo, 1);
} catch (RuntimeException $exception) {
    $associationRejected = str_contains($exception->getMessage(), 'asociaciones');
}
auditorExpect(
    $associationRejected,
    'Una asociación entre un expediente real y registros DEMO debe bloquear la auditoría.'
);

echo "Auditor de vacíos: estados, trazabilidad, aislamiento y cierre probados en SQLite.\n";
