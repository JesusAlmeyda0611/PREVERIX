<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/services/R01PlanPersistence.php';

function r01Expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function r01ExpectValidationFailure(PDO $pdo, string $json, string $expectedMessage): void
{
    try {
        R01PlanValidator::validate($pdo, 1, $json);
    } catch (R01PlanValidationException $exception) {
        foreach ($exception->errors() as $error) {
            if (str_contains($error, $expectedMessage)) {
                return;
            }
        }
        throw new RuntimeException(
            'No se encontró el error esperado "' . $expectedMessage . '": '
                . implode(' | ', $exception->errors())
        );
    }

    throw new RuntimeException('Se esperaba que el plan no superara la validación.');
}

function r01Fixture(): PDO
{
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
            oferta TEXT NOT NULL,
            ruta TEXT NOT NULL,
            objetivo TEXT NOT NULL
        );
        CREATE TABLE fuentes (
            fuente_id INTEGER PRIMARY KEY,
            identificador_visible TEXT,
            tipo_fuente TEXT NOT NULL,
            es_simulada INTEGER NOT NULL
        );
        CREATE TABLE cargos (
            cargo_id INTEGER PRIMARY KEY,
            titulo_original TEXT NOT NULL,
            es_simulado INTEGER NOT NULL,
            es_vacante INTEGER NOT NULL,
            familia_funcional TEXT,
            nivel TEXT,
            fuente_id INTEGER,
            identificador_visible TEXT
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
        CREATE TABLE afirmaciones (
            afirmacion_id INTEGER PRIMARY KEY,
            organizacion_id INTEGER NOT NULL,
            expediente_id INTEGER NOT NULL,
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
            cargo_id INTEGER,
            fuente_id INTEGER,
            es_simulada INTEGER
        );
        CREATE TABLE planes_r01 (
            plan_r01_id INTEGER PRIMARY KEY AUTOINCREMENT,
            expediente_id INTEGER NOT NULL,
            plan_json TEXT NOT NULL,
            contexto_json TEXT NOT NULL,
            fecha_aceptacion TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE acciones (
            accion_id INTEGER PRIMARY KEY AUTOINCREMENT,
            expediente_id INTEGER NOT NULL,
            plan_r01_id INTEGER NOT NULL,
            descripcion_paso TEXT NOT NULL,
            canal TEXT,
            estado TEXT NOT NULL
        );'
    );
    $pdo->exec(
        "INSERT INTO organizaciones VALUES (1, 0);
         INSERT INTO expedientes VALUES
            (1, 1, 'Expediente de prueba', 'Oferta de prueba', 'R01', 'Objetivo de prueba');
         INSERT INTO fuentes VALUES
            (1, 'FUENTE-OFICIAL-1', 'Oficial de la organización', 0);
         INSERT INTO cargos VALUES
            (1, 'Jefe de compras', 0, 0, 'Cadena de suministro', 'Gerencia', 1, 'CARGO-1');
         INSERT INTO afirmaciones VALUES
            (1, 1, 1, 1, 1, 1, 'Jefe de compras', 'Título', 'Jefe de compras',
             'Confirmado por el cliente', 'Vigente con evidencia', 0),
            (2, 1, 1, 1, NULL, NULL, 'Organización', 'Canal oficial', 'Canal de prueba',
             'Confirmado por el cliente', 'Vigente con evidencia', 0);"
    );

    $families = ['Cadena de suministro', 'Compras de bienes', 'Materiales y almacenes'];
    $levels = ['Gerencia', 'Jefatura / superint.', 'Profesional'];
    $insertCell = $pdo->prepare(
        'INSERT INTO celdas_matriz
            (celda_matriz_id, expediente_id, familia, nivel, aplicable, prioridad, estado_investigacion)
         VALUES (:cell_id, 1, :family, :level, 1, :priority, :state)'
    );
    $cellId = 1;
    foreach ($families as $family) {
        foreach ($levels as $level) {
            $insertCell->execute([
                ':cell_id' => $cellId++,
                ':family' => $family,
                ':level' => $level,
                ':priority' => 'Media',
                ':state' => 'Pendiente',
            ]);
        }
    }

    return $pdo;
}

function r01Plan(PDO $pdo): array
{
    $audit = AuditorVacios::audit($pdo, 1);
    $voids = [];
    foreach ($audit['celdas'] as $cell) {
        if ($cell['motivo_vacio'] !== null) {
            $voids[] = $cell['familia'] . ' × ' . $cell['nivel'] . ': ' . $cell['motivo_vacio'];
        }
    }

    $actions = [
        'Completar el registro de proveedor en el canal respaldado y documentar el proceso.',
        'Verificar la categoría o rubro de proveedor aplicable antes de avanzar.',
        'Evaluar el cargo registrado como interlocutor pertinente para la revisión.',
        'Preparar la presentación de la oferta FRP/PRFV y sus productos para el expediente.',
        'Revisar requisitos de evaluación y establecer seguimiento para una eventual solicitud de cotización.',
    ];
    $steps = [];
    foreach ($actions as $index => $action) {
        $steps[] = [
            'paso' => $index + 1,
            'accion' => $action,
            'cargo_o_canal' => 'CARGO:1',
            'pertinencia' => 'alta',
            'confianza' => 'Confirmado por el cliente',
            'afirmaciones_citadas' => ['AF:1'],
            'es_verificacion' => false,
            'simulado' => false,
        ];
    }

    return [
        'plan_r01' => $steps,
        'vacios_que_limitan_el_plan' => $voids,
        'advertencia' => 'El plan no garantiza una solicitud de cotización.',
    ];
}

function r01Json(array $plan): string
{
    return json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

$pdo = r01Fixture();
$validPlan = r01Plan($pdo);
$validated = R01PlanValidator::validate($pdo, 1, r01Json($validPlan));
r01Expect(count($validated['plan']['plan_r01']) === 5, 'El plan válido debe conservar sus cinco pasos.');
r01Expect(
    $validated['plan']['advertencia'] === 'El plan no garantiza una solicitud de cotización.',
    'La advertencia debe conservarse literalmente.'
);
r01Expect(
    count($validated['plan']['vacios_que_limitan_el_plan']) === 8,
    'Los vacíos de la propuesta deben coincidir con las ocho celdas sin evidencia.'
);

$channelPlan = $validPlan;
foreach ($channelPlan['plan_r01'] as &$channelStep) {
    $channelStep['cargo_o_canal'] = 'CANAL:1';
    $channelStep['afirmaciones_citadas'] = ['AF:2'];
}
unset($channelStep);
R01PlanValidator::validate($pdo, 1, r01Json($channelPlan));

$wrongWarning = $validPlan;
$wrongWarning['advertencia'] = 'El plan garantiza una cotización.';
r01ExpectValidationFailure($pdo, r01Json($wrongWarning), 'advertencia debe conservar literalmente');

$wrongConfidence = $validPlan;
$wrongConfidence['plan_r01'][0]['confianza'] = 'Sugerido por PREVERIX';
r01ExpectValidationFailure($pdo, r01Json($wrongConfidence), 'no coincide con el estado de evidencia');

foreach (['alta', 'media', 'baja'] as $ordinal) {
    $ordinalConfidence = $validPlan;
    $ordinalConfidence['plan_r01'][0]['confianza'] = $ordinal;
    r01ExpectValidationFailure(
        $pdo,
        r01Json($ordinalConfidence),
        'alta, media y baja solo corresponden a pertinencia'
    );
}

$wrongVoids = $validPlan;
$wrongVoids['vacios_que_limitan_el_plan'] = [];
r01ExpectValidationFailure($pdo, r01Json($wrongVoids), 'debe coincidir exactamente');

$wrongReference = $validPlan;
$wrongReference['plan_r01'][0]['cargo_o_canal'] = 'CARGO:2';
r01ExpectValidationFailure($pdo, r01Json($wrongReference), 'no respalda el cargo CARGO:2');

$pdo->exec('UPDATE afirmaciones SET celda_matriz_id = NULL WHERE afirmacion_id = 1');
r01ExpectValidationFailure($pdo, r01Json($validPlan), 'no respalda el cargo CARGO:1');
$pdo->exec('UPDATE afirmaciones SET celda_matriz_id = 1 WHERE afirmacion_id = 1');

$pdo->exec('UPDATE afirmaciones SET es_historico = 1, estado_vigencia = \'Histórico\' WHERE afirmacion_id = 1');
r01ExpectValidationFailure($pdo, r01Json($validPlan), 'es histórica y no puede respaldar');
$pdo->exec('UPDATE afirmaciones SET es_historico = 0, estado_vigencia = \'Vigente con evidencia\' WHERE afirmacion_id = 1');

$pdo->exec('UPDATE cargos SET es_simulado = 1 WHERE cargo_id = 1');
r01ExpectValidationFailure($pdo, r01Json($validPlan), 'asociaciones de celda, cargo u organización incompatibles');
$pdo->exec('UPDATE cargos SET es_simulado = 0 WHERE cargo_id = 1');

$pdo->exec('UPDATE cargos SET es_vacante = 1 WHERE cargo_id = 1');
r01ExpectValidationFailure($pdo, r01Json($validPlan), 'está marcado como vacante y solo puede originar una verificación');
$pdo->exec('UPDATE cargos SET es_vacante = 0 WHERE cargo_id = 1');

$pdo->exec(
    "UPDATE afirmaciones
     SET estado_evidencia = 'Reportado por tercero'
     WHERE afirmacion_id = 1"
);
$unconfirmedPlan = $validPlan;
foreach ($unconfirmedPlan['plan_r01'] as &$step) {
    $step['confianza'] = 'Reportado por tercero';
    $step['es_verificacion'] = true;
}
unset($step);
$unconfirmedPlan['plan_r01'][0]['accion'] =
    'Completar el registro de proveedor y contactar al interlocutor registrado antes de confirmar cualquier dato.';
r01ExpectValidationFailure($pdo, r01Json($unconfirmedPlan), 'propone contacto directo');
$pdo->exec(
    "UPDATE afirmaciones
     SET estado_evidencia = 'Confirmado por el cliente'
     WHERE afirmacion_id = 1"
);

$accepted = R01PlanPersistence::accept($pdo, 1, r01Json($validPlan));
r01Expect($accepted['plan_r01_id'] === 1, 'La aceptación debe devolver el identificador generado.');
$savedActions = $pdo->query('SELECT estado FROM acciones ORDER BY accion_id')->fetchAll(PDO::FETCH_COLUMN);
r01Expect(
    $savedActions === array_fill(0, 5, 'Pendiente'),
    'Las acciones aceptadas deben persistirse exclusivamente como Pendiente.'
);
$savedContext = json_decode(
    (string) $pdo->query('SELECT contexto_json FROM planes_r01 WHERE plan_r01_id = 1')->fetchColumn(),
    true,
    64,
    JSON_THROW_ON_ERROR
);
r01Expect(isset($savedContext['referencias']['AF:1']), 'El plan debe conservar la fotografía de sus citas.');

$pdo->exec(
    "CREATE TRIGGER fail_r01_action
     BEFORE INSERT ON acciones
     BEGIN
        SELECT RAISE(ABORT, 'fallo de prueba');
     END"
);
try {
    R01PlanPersistence::accept($pdo, 1, r01Json($validPlan));
    throw new RuntimeException('La falla inyectada debía cancelar la aceptación.');
} catch (PDOException) {
    r01Expect(
        (int) $pdo->query('SELECT COUNT(*) FROM planes_r01')->fetchColumn() === 1,
        'El rollback debe retirar el plan parcialmente insertado.'
    );
    r01Expect(
        (int) $pdo->query('SELECT COUNT(*) FROM acciones')->fetchColumn() === 5,
        'El rollback debe conservar únicamente las acciones de la aceptación previa.'
    );
}

echo "R01PlanValidator y R01PlanPersistence: pruebas superadas.\n";
