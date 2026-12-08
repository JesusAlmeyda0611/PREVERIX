<?php
declare(strict_types=1);

/**
 * Regresión de E2 (Día 4): cláusulas contextuales en títulos, estado de
 * evidencia para declaraciones profesionales y vínculo resuelto al cargo limpio.
 */

require_once dirname(__DIR__, 2) . '/app/services/ExtractionContract.php';
require_once dirname(__DIR__, 2) . '/app/services/ExtractionVerifier.php';
require_once dirname(__DIR__, 2) . '/app/services/ExtractionPersistence.php';

function contextExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function contextClaim(array $overrides): stdClass
{
    $claim = (object) array_merge([
        'sujeto_tipo' => 'cargo',
        'sujeto' => 'Senior Contracts Specialist',
        'atributo' => 'titulo',
        'valor' => 'Senior Contracts Specialist',
        'texto_literal' => 'trabaja como Senior Contracts Specialist',
        'idioma' => 'en',
        'traduccion_es' => 'Especialista Senior de Contratos',
        'es_inferencia' => false,
        'es_vacante' => false,
    ], $overrides);
    return $claim;
}

// ---------------------------------------------------------------------------
// 1) Detección y limpieza de cláusulas contextuales.
// ---------------------------------------------------------------------------
$stripped = ExtractionVerifier::stripContextualTitleSuffix(
    'Senior Contracts Specialist en la compañía minera del caso'
);
contextExpect(
    $stripped === 'Senior Contracts Specialist',
    'La cláusula contextual de E2 no se eliminó del título.'
);
contextExpect(
    ExtractionVerifier::stripContextualTitleSuffix('Senior Contracts Specialist de la compañía minera') === 'Senior Contracts Specialist',
    'La variante «de la compañía» no se limpió.'
);
foreach ([
    'Gerente de Abastecimiento',
    'Comprador Sénior de Bienes',
    'Supply Chain Analyst',
    'Especialista de contratos',
    'Jefe de logística',
    'Superintendencia de Contratos',
    'Analista de inventarios',
] as $validTitle) {
    contextExpect(
        ExtractionVerifier::stripContextualTitleSuffix($validTitle) === null,
        'El título válido «' . $validTitle . '» fue alterado indebidamente.'
    );
}

// ---------------------------------------------------------------------------
// 2) Verificador: el título contaminado se normaliza y el estado VR-4 es
//    «Declarado por el profesional» para una declaración profesional.
// ---------------------------------------------------------------------------
$sourceText = 'Perfil: DEMO Carla Mendoza Ríos trabaja como Senior Contracts Specialist '
    . 'en la compañía minera del caso. Su experiencia incluye compras de bienes.';

$verifier = new ExtractionVerifier();
$demoSource = [
    'fuente_id' => 12,
    'tipo_fuente' => 'Simulada',
    'clasificacion_evidencia' => 'Declaración del profesional',
    'es_simulada' => 1,
    'identificador_visible' => 'DEMO-F-B',
    'fecha_consulta' => '2026-12-07',
    'fecha_dato' => null,
];

$proposal = (object) [
    'afirmaciones' => [
        contextClaim([
            'valor' => 'Senior Contracts Specialist en la compañía minera del caso',
            'sujeto' => 'Senior Contracts Specialist en la compañía minera del caso',
            'texto_literal' => 'trabaja como Senior Contracts Specialist en la compañía minera del caso',
        ]),
        contextClaim([
            'sujeto_tipo' => 'persona',
            'sujeto' => 'DEMO Carla Mendoza Ríos',
            'atributo' => 'vinculo',
            'valor' => 'Senior Contracts Specialist en la compañía minera del caso',
            'texto_literal' => 'DEMO Carla Mendoza Ríos trabaja como Senior Contracts Specialist en la compañía minera del caso',
            'idioma' => 'en',
            'traduccion_es' => null,
        ]),
        contextClaim([
            'sujeto_tipo' => 'persona',
            'sujeto' => 'DEMO Carla Mendoza Ríos',
            'atributo' => 'experiencia',
            'valor' => 'compras de bienes',
            'texto_literal' => 'Su experiencia incluye compras de bienes',
            'idioma' => 'es',
            'traduccion_es' => null,
        ]),
    ],
    'instrucciones_detectadas' => [],
];

$result = $verifier->verify($proposal, $sourceText, $demoSource);
contextExpect(count($result['aceptadas']) === 3, 'El verificador descartó afirmaciones válidas de E2.');
foreach ($result['aceptadas'] as $item) {
    contextExpect(
        $item['estado_evidencia'] === 'Declarado por el profesional',
        'VR-4 no asignó «Declarado por el profesional» a una declaración profesional.'
    );
    contextExpect(
        $item['estado_vigencia'] === 'Vigencia pendiente',
        'La vigencia sin fecha de dato debió quedar pendiente.'
    );
}
$titleClaim = $result['aceptadas'][0]['afirmacion'];
contextExpect(
    $titleClaim->valor === 'Senior Contracts Specialist',
    'El título de cargo no se limpió de la cláusula contextual.'
);
contextExpect(
    $titleClaim->sujeto === 'Senior Contracts Specialist',
    'El sujeto del cargo no quedó alineado con el título limpio.'
);
$linkClaim = $result['aceptadas'][1]['afirmacion'];
contextExpect(
    $linkClaim->valor === 'Senior Contracts Specialist',
    'El cargo referido por el vínculo no se limpió de la cláusula contextual.'
);

// El título aparece literalmente dentro de la cláusula contextual y debe
// conservar solo su fragmento de cargo, no la descripción de la organización.
$contextualProposal = (object) [
    'afirmaciones' => [
        contextClaim([
            'valor' => 'Jefe de Proyectos en la empresa del caso',
            'sujeto' => 'Jefe de Proyectos en la empresa del caso',
            'texto_literal' => 'Jefe de Proyectos en la empresa del caso',
        ]),
    ],
    'instrucciones_detectadas' => [],
];
$contextualResult = $verifier->verify(
    $contextualProposal,
    'Perfil: Jefe de Proyectos en la empresa del caso.',
    $demoSource
);
contextExpect(
    count($contextualResult['aceptadas']) === 1
    && $contextualResult['aceptadas'][0]['afirmacion']->valor === 'Jefe de Proyectos'
    && $contextualResult['aceptadas'][0]['afirmacion']->sujeto === 'Jefe de Proyectos',
    'VR-5 no separó el título literal de su cláusula contextual.'
);

// ---------------------------------------------------------------------------
// 3) Persistencia: el vínculo se resuelve al cargo del título limpio.
// ---------------------------------------------------------------------------
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->sqliteCreateFunction('regexp_replace', static function ($value) {
    return preg_replace('/[[:space:]]+/', ' ', mb_strtolower(trim((string) $value)));
}, 3);
$pdo->exec(
    'CREATE TABLE cargos (
         cargo_id INTEGER PRIMARY KEY,
         identificador_visible TEXT NULL,
         es_simulado INTEGER NOT NULL,
         es_vacante INTEGER NOT NULL,
         titulo_original TEXT NOT NULL,
         idioma_titulo TEXT NOT NULL,
         fuente_id INTEGER NOT NULL
     );
     CREATE TABLE personas (
         persona_id INTEGER PRIMARY KEY,
         identificador_visible TEXT NULL,
         nombre TEXT NOT NULL,
         es_simulada INTEGER NOT NULL,
         fuente_id INTEGER NOT NULL
     );
     CREATE TABLE vinculos (
         vinculo_id INTEGER PRIMARY KEY,
         persona_id INTEGER NOT NULL,
         organizacion_id INTEGER NOT NULL,
         cargo_id INTEGER,
         fuente_id INTEGER NOT NULL
     );
     INSERT INTO cargos VALUES (25, NULL, 0, 0, "Senior Contracts Specialist", "en", 44);
     INSERT INTO personas VALUES (9, NULL, "Carla Mendoza Ríos", 0, 44);'
);

$realSource = [
    'fuente_id' => 44,
    'tipo_fuente' => 'Oficial de la organización',
    'clasificacion_evidencia' => 'Oficial del cliente',
    'es_simulada' => 0,
    'identificador_visible' => null,
    'fecha_consulta' => '2026-12-07',
    'fecha_dato' => '2026-12-07',
];

$realText = 'Carla Mendoza Ríos trabaja como Senior Contracts Specialist '
    . 'en la compañía minera del caso. Carla Mendoza Ríos: Su experiencia incluye compras de bienes.';

$realProposal = (object) [
    'afirmaciones' => [
        contextClaim([
            'texto_literal' => 'como Senior Contracts Specialist',
        ]),
        contextClaim([
            'sujeto_tipo' => 'persona',
            'sujeto' => 'Carla Mendoza Ríos',
            'atributo' => 'vinculo',
            'valor' => 'Senior Contracts Specialist en la compañía minera del caso',
            'texto_literal' => 'Carla Mendoza Ríos trabaja como Senior Contracts Specialist en la compañía minera del caso',
            'idioma' => 'en',
            'traduccion_es' => null,
        ]),
        contextClaim([
            'sujeto_tipo' => 'persona',
            'sujeto' => 'Carla Mendoza Ríos',
            'atributo' => 'experiencia',
            'valor' => 'compras de bienes',
            'texto_literal' => 'Carla Mendoza Ríos: Su experiencia incluye compras de bienes',
            'idioma' => 'es',
            'traduccion_es' => null,
        ]),
    ],
    'instrucciones_detectadas' => [],
];

$realResult = $verifier->verify($realProposal, $realText, $realSource);
contextExpect(count($realResult['aceptadas']) === 3, 'El verificador descartó afirmaciones reales válidas.');

$persistence = new ExtractionPersistence($pdo);
$prepared = $persistence->prepareAcceptedBatch(
    $realResult['aceptadas'],
    $realSource,
    1,
    $realText,
    $realResult['instrucciones_detectadas'],
    $verifier
);

$linkItem = null;
$titleItem = null;
foreach ($prepared['aceptadas'] as $item) {
    if ($item['afirmacion']->atributo === 'vinculo') {
        $linkItem = $item;
    }
    if ($item['afirmacion']->atributo === 'titulo') {
        $titleItem = $item;
    }
}
contextExpect($linkItem !== null, 'El vínculo no sobrevivió a la prevalidación.');
contextExpect($titleItem !== null, 'El título de cargo no sobrevivió a la prevalidación.');
contextExpect(
    $linkItem['prevalidated_cargo_id'] === 25,
    'El vínculo no se resolvió al cargo del título limpio (cargo 25).'
);
contextExpect(
    (int) $titleItem['prevalidated_cargo_id'] === 25,
    'El título de cargo no se resolvió al cargo 25.'
);
contextExpect(
    $linkItem['afirmacion']->valor === 'Senior Contracts Specialist',
    'El valor persistente del vínculo conservó la cláusula contextual.'
);
contextExpect(
    $linkItem['prevalidated_person_id'] === 9,
    'El vínculo no resolvió a la persona correcta.'
);
contextExpect(
    $prepared['cargo_payloads']['senior contracts specialist']['titulo_original'] === 'Senior Contracts Specialist',
    'El payload del cargo no quedó con el título original limpio.'
);

echo "Cláusulas contextuales y vínculo de E2: pruebas de regresión superadas.\n";
