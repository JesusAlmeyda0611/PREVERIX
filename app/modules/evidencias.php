<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/OrganizationScope.php';

$pageTitle = 'Detalle con evidencia';
$connectionError = null;
$selectionError = null;
$expediente = null;
$organization = null;
$organizationId = null;
$entity = null;
$claimChains = [];
$pdo = null;

$evidenceClassMap = [
    'Confirmado por el cliente' => 'confirmed',
    'Declarado por el profesional' => 'declared',
    'Corroborado por fuentes independientes' => 'corroborated',
    'Reportado por tercero' => 'reported',
    'Sugerido por PREVERIX' => 'suggested',
    'Pendiente o en conflicto' => 'pending',
    'Validado por el usuario' => 'validated',
];
$vigencyClassMap = [
    'Vigente con evidencia' => 'current',
    'Vigencia pendiente' => 'review',
    'Histórico' => 'historical',
];

$entityType = $_GET['tipo'] ?? null;
$rawEntityId = $_GET['id'] ?? null;
$rawOrganizationId = $_GET['organizacion_id'] ?? null;
$entityId = is_string($rawEntityId)
    ? filter_var($rawEntityId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$requestedOrganizationId = is_string($rawOrganizationId)
    ? filter_var($rawOrganizationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

if (!is_string($entityType)
    || !in_array($entityType, ['cargo', 'persona'], true)
    || $entityId === false
    || $requestedOrganizationId === false
) {
    http_response_code(400);
    $selectionError = 'Selecciona un cargo o una persona y una organización válida desde el directorio para consultar su detalle.';
} else {
    try {
        $pdo = require dirname(__DIR__) . '/config/database.php';

        $organizationQuery = $pdo->prepare(
            'SELECT organizacion_id, razon_social, nombre_comercial, es_simulada
             FROM organizaciones
             WHERE organizacion_id = :organizacion_id'
        );
        $organizationQuery->execute([':organizacion_id' => $requestedOrganizationId]);
        $organization = $organizationQuery->fetch() ?: null;

        if ($organization === null) {
            http_response_code(404);
            $selectionError = 'La organización solicitada no existe.';
        } else {
            $organizationId = (int) $organization['organizacion_id'];
            $organizationIsSimulated = (int) $organization['es_simulada'];
            if (!in_array($organizationIsSimulated, [0, 1], true)) {
                throw new RuntimeException('La organización seleccionada tiene una clasificación de naturaleza inválida.');
            }

            $expedienteQuery = $pdo->prepare(
                'SELECT expediente_id, organizacion_id
                 FROM expedientes
                 WHERE organizacion_id = :organizacion_id
                 ORDER BY expediente_id ASC
                 LIMIT 1'
            );
            $expedienteQuery->execute([':organizacion_id' => $organizationId]);
            $expediente = $expedienteQuery->fetch() ?: null;

            if ($entityType === 'cargo') {
                $entityQuery = $pdo->prepare(
                    'SELECT
                        cargo.cargo_id,
                        cargo.identificador_visible,
                        cargo.es_simulado,
                        cargo.titulo_original,
                        cargo.idioma_titulo,
                        cargo.traduccion_titulo,
                        cargo.familia_funcional,
                        cargo.nivel
                     FROM cargos AS cargo
                     WHERE cargo.cargo_id = :cargo_id
                       AND ' . OrganizationScope::cargoPredicate()
                );
                $entityQuery->execute(array_merge(
                    [':cargo_id' => $entityId],
                    OrganizationScope::cargoParameters($organizationId, $organizationIsSimulated)
                ));
            } else {
                $entityQuery = $pdo->prepare(
                    'SELECT
                        persona.persona_id,
                        persona.identificador_visible,
                        persona.nombre,
                        persona.es_simulada
                     FROM personas AS persona
                     WHERE persona.persona_id = :persona_id
                       AND ' . OrganizationScope::personPredicate()
                );
                $entityQuery->execute(array_merge(
                    [':persona_id' => $entityId],
                    OrganizationScope::personParameters($organizationId, $organizationIsSimulated)
                ));
            }

            $entity = $entityQuery->fetch() ?: null;

            if ($entity === null) {
                http_response_code(404);
                $selectionError = 'El registro solicitado no existe o no está asociado a la organización seleccionada.';
            } else {
                $candidateQuery = $entityType === 'cargo'
                    ? $pdo->prepare(
                        'SELECT afirmacion_id, afirmacion_anterior_id
                         FROM afirmaciones AS afirmacion
                         INNER JOIN fuentes AS fuente
                            ON fuente.fuente_id = afirmacion.fuente_id
                         WHERE afirmacion.organizacion_id = :organizacion_id
                           AND afirmacion.cargo_id = :cargo_id
                           AND fuente.es_simulada = :fuente_es_simulada
                         ORDER BY afirmacion_id'
                    )
                    : $pdo->prepare(
                        'SELECT afirmacion_id, afirmacion_anterior_id
                         FROM afirmaciones AS afirmacion
                         INNER JOIN fuentes AS fuente
                            ON fuente.fuente_id = afirmacion.fuente_id
                         WHERE afirmacion.organizacion_id = :organizacion_id
                           AND fuente.es_simulada = :fuente_es_simulada
                           AND (
                               afirmacion.sujeto = :sujeto_identificador
                               OR afirmacion.sujeto = :sujeto_nombre
                           )
                         ORDER BY afirmacion_id'
                    );

                $candidateParameters = [
                    ':organizacion_id' => $organizationId,
                    ':fuente_es_simulada' => $organizationIsSimulated,
                ];
                if ($entityType === 'cargo') {
                    $candidateParameters[':cargo_id'] = $entityId;
                } else {
                    $candidateParameters[':sujeto_identificador'] = $entity['identificador_visible'];
                    $candidateParameters[':sujeto_nombre'] = $entity['nombre'];
                }
                $candidateQuery->execute($candidateParameters);
                $candidateAssertions = $candidateQuery->fetchAll();

                $parentQuery = $pdo->prepare(
                    'SELECT afirmacion.afirmacion_anterior_id
                     FROM afirmaciones AS afirmacion
                     INNER JOIN fuentes AS fuente
                        ON fuente.fuente_id = afirmacion.fuente_id
                     WHERE afirmacion.afirmacion_id = :afirmacion_id
                       AND afirmacion.organizacion_id = :organizacion_id
                       AND fuente.es_simulada = :fuente_es_simulada'
                );
                $chainQuery = $pdo->prepare(
                    'WITH RECURSIVE versiones (afirmacion_id, profundidad) AS (
                        SELECT afirmacion.afirmacion_id, 0
                        FROM afirmaciones AS afirmacion
                        INNER JOIN fuentes AS fuente_raiz
                            ON fuente_raiz.fuente_id = afirmacion.fuente_id
                        WHERE afirmacion.afirmacion_id = :raiz_id
                          AND afirmacion.organizacion_id = :organizacion_raiz
                          AND fuente_raiz.es_simulada = :naturaleza_raiz
                        UNION ALL
                        SELECT siguiente.afirmacion_id, versiones.profundidad + 1
                        FROM afirmaciones AS siguiente
                        INNER JOIN versiones
                            ON siguiente.afirmacion_anterior_id = versiones.afirmacion_id
                        INNER JOIN fuentes AS fuente_siguiente
                            ON fuente_siguiente.fuente_id = siguiente.fuente_id
                        WHERE siguiente.organizacion_id = :organizacion_siguiente
                          AND fuente_siguiente.es_simulada = :naturaleza_siguiente
                          AND versiones.profundidad < 999
                    )
                    SELECT
                        afirmacion.afirmacion_id,
                        afirmacion.afirmacion_anterior_id,
                        afirmacion.sujeto,
                        afirmacion.atributo,
                        afirmacion.valor,
                        afirmacion.estado_evidencia,
                        afirmacion.estado_vigencia,
                        afirmacion.version,
                        afirmacion.fecha_creacion,
                        afirmacion.motivo_correccion,
                        afirmacion.es_historico,
                        afirmacion.fuente_id AS fuente_principal_id,
                        fuente_principal.identificador_visible AS principal_identificador,
                        fuente_principal.tipo_fuente AS principal_tipo,
                        fuente_principal.es_simulada AS principal_es_simulada,
                        fuente_principal.enlace_o_documento AS principal_documento,
                        fuente_principal.autor AS principal_autor,
                        fuente_principal.origen_fuente AS principal_origen,
                        fuente_principal.seccion AS principal_seccion,
                        fuente_principal.fecha_dato AS principal_fecha_dato,
                        fuente_principal.fecha_consulta AS principal_fecha_consulta,
                        asociacion.fuente_id AS fuente_asociada_id,
                        fuente_asociada.identificador_visible AS asociada_identificador,
                        fuente_asociada.tipo_fuente AS asociada_tipo,
                        fuente_asociada.es_simulada AS asociada_es_simulada,
                        fuente_asociada.enlace_o_documento AS asociada_documento,
                        fuente_asociada.autor AS asociada_autor,
                        fuente_asociada.origen_fuente AS asociada_origen,
                        fuente_asociada.seccion AS asociada_seccion,
                        fuente_asociada.fecha_dato AS asociada_fecha_dato,
                        fuente_asociada.fecha_consulta AS asociada_fecha_consulta,
                        asociacion.resultado_revision_independencia,
                        asociacion.motivo_revision_independencia
                    FROM versiones
                    INNER JOIN afirmaciones AS afirmacion
                        ON afirmacion.afirmacion_id = versiones.afirmacion_id
                    LEFT JOIN fuentes AS fuente_principal
                        ON fuente_principal.fuente_id = afirmacion.fuente_id
                    LEFT JOIN afirmacion_fuente AS asociacion
                        ON asociacion.afirmacion_id = afirmacion.afirmacion_id
                       AND EXISTS (
                            SELECT 1
                            FROM fuentes AS fuente_scope
                            WHERE fuente_scope.fuente_id = asociacion.fuente_id
                              AND fuente_scope.es_simulada = :naturaleza_asociada
                       )
                    LEFT JOIN fuentes AS fuente_asociada
                        ON fuente_asociada.fuente_id = asociacion.fuente_id
                    ORDER BY afirmacion.version, afirmacion.afirmacion_id, asociacion.fuente_id'
                );

                $roots = [];
                foreach ($candidateAssertions as $candidate) {
                    $currentId = (int) $candidate['afirmacion_id'];
                    $visited = [];
                    $depth = 0;

                    while (true) {
                        if (isset($visited[$currentId])) {
                            throw new RuntimeException('Se detectó un ciclo en el historial de afirmaciones.');
                        }
                        $visited[$currentId] = true;

                        $parentQuery->execute([
                            ':afirmacion_id' => $currentId,
                            ':organizacion_id' => $organizationId,
                            ':fuente_es_simulada' => $organizationIsSimulated,
                        ]);
                        $parent = $parentQuery->fetch();
                        if ($parent === false || $parent['afirmacion_anterior_id'] === null) {
                            break;
                        }

                        $currentId = (int) $parent['afirmacion_anterior_id'];
                        $depth++;
                        if ($depth >= 1000) {
                            throw new RuntimeException('El historial supera la profundidad máxima consultable.');
                        }
                    }

                    $roots[$currentId] = $currentId;
                }

                foreach ($roots as $rootId) {
                    $chainQuery->execute([
                        ':raiz_id' => $rootId,
                        ':organizacion_raiz' => $organizationId,
                        ':organizacion_siguiente' => $organizationId,
                        ':naturaleza_raiz' => $organizationIsSimulated,
                        ':naturaleza_siguiente' => $organizationIsSimulated,
                        ':naturaleza_asociada' => $organizationIsSimulated,
                    ]);
                    $rows = $chainQuery->fetchAll();
                    $versionsById = [];

                    foreach ($rows as $row) {
                        $assertionId = (int) $row['afirmacion_id'];
                        if (!isset($versionsById[$assertionId])) {
                            $versionsById[$assertionId] = [
                                'afirmacion_id' => $assertionId,
                                'afirmacion_anterior_id' => $row['afirmacion_anterior_id'] === null
                                    ? null
                                    : (int) $row['afirmacion_anterior_id'],
                                'sujeto' => $row['sujeto'],
                                'atributo' => $row['atributo'],
                                'valor' => $row['valor'],
                                'estado_evidencia' => $row['estado_evidencia'],
                                'estado_vigencia' => $row['estado_vigencia'],
                                'version' => (int) $row['version'],
                                'fecha_creacion' => $row['fecha_creacion'],
                                'motivo_correccion' => $row['motivo_correccion'],
                                'es_historico' => (int) $row['es_historico'],
                                'fuente_principal_id' => (int) $row['fuente_principal_id'],
                                'fuente_principal' => [
                                    'identificador_visible' => $row['principal_identificador'],
                                    'tipo_fuente' => $row['principal_tipo'],
                                    'es_simulada' => (int) $row['principal_es_simulada'],
                                    'enlace_o_documento' => $row['principal_documento'],
                                    'autor' => $row['principal_autor'],
                                    'origen_fuente' => $row['principal_origen'],
                                    'seccion' => $row['principal_seccion'],
                                    'fecha_dato' => $row['principal_fecha_dato'],
                                    'fecha_consulta' => $row['principal_fecha_consulta'],
                                ],
                                'fuentes' => [],
                            ];
                        }

                        if ($row['fuente_asociada_id'] !== null) {
                            $versionsById[$assertionId]['fuentes'][] = [
                                'fuente_id' => (int) $row['fuente_asociada_id'],
                                'identificador_visible' => $row['asociada_identificador'],
                                'tipo_fuente' => $row['asociada_tipo'],
                                'es_simulada' => (int) $row['asociada_es_simulada'],
                                'enlace_o_documento' => $row['asociada_documento'],
                                'autor' => $row['asociada_autor'],
                                'origen_fuente' => $row['asociada_origen'],
                                'seccion' => $row['asociada_seccion'],
                                'fecha_dato' => $row['asociada_fecha_dato'],
                                'fecha_consulta' => $row['asociada_fecha_consulta'],
                                'resultado_revision_independencia' => $row['resultado_revision_independencia'],
                                'motivo_revision_independencia' => $row['motivo_revision_independencia'],
                                'es_principal' => (int) $row['fuente_asociada_id']
                                    === (int) $row['fuente_principal_id'],
                            ];
                        }
                    }

                    $versions = array_values($versionsById);
                    usort(
                        $versions,
                        static fn (array $left, array $right): int =>
                            [$left['version'], $left['afirmacion_id']]
                            <=> [$right['version'], $right['afirmacion_id']]
                    );

                    if ($versions !== []) {
                        $claimChains[] = $versions;
                    }
                }

                usort(
                    $claimChains,
                    static fn (array $left, array $right): int =>
                        [$left[0]['sujeto'], $left[0]['atributo'], $left[0]['afirmacion_id']]
                        <=> [$right[0]['sujeto'], $right[0]['atributo'], $right[0]['afirmacion_id']]
                );
            }
        }
    } catch (RuntimeException $exception) {
        error_log('[PREVERIX] Error al consultar el historial de evidencias: ' . $exception->getMessage());
        $connectionError = 'No fue posible consultar el detalle y el historial de evidencias.';
    } catch (PDOException $exception) {
        error_log('[PREVERIX] Error de base de datos en P3: ' . $exception->getMessage());
        $connectionError = 'No fue posible consultar el detalle. Revisa la conexión local con MySQL.';
    }
}

$parseSourceReference = static function (?string $document): array {
    if ($document === null || $document === '') {
        return ['title' => null, 'url' => null, 'document' => $document];
    }

    $title = null;
    $url = null;
    if (preg_match('/Título:\s*(.*?)\s*URL:\s*(https?:\/\/[^\s]+)/iu', $document, $matches) === 1) {
        $title = trim($matches[1]);
        $url = rtrim($matches[2], '.,;:)]}');
    } elseif (preg_match('/^\s*(https?:\/\/\S+)\s*$/iu', $document, $matches) === 1) {
        $url = rtrim($matches[1], '.,;:)]}');
    }

    if ($url !== null) {
        $parts = parse_url($url);
        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || !is_array($parts)
            || !isset($parts['scheme'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        ) {
            $url = null;
        }
    }

    return ['title' => $title, 'url' => $url, 'document' => $document];
};

require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">P3 · DETALLE CON EVIDENCIA</div>
        <h1>Detalle con evidencia</h1>
        <p>Consulta afirmaciones, fuentes y versiones sin modificar los registros.</p>
    </div>
    <a class="button button-secondary" href="index.php?page=directorio">Volver al directorio</a>
</section>

<?php if ($connectionError !== null): ?>
    <section class="empty-state" role="alert">
        <div class="empty-icon" aria-hidden="true">!</div>
        <h2>No se pudo consultar la evidencia</h2>
        <p><?= e($connectionError) ?></p>
        <p class="muted">No se muestran datos de ejemplo como sustituto de los registros reales.</p>
    </section>
<?php elseif ($selectionError !== null): ?>
    <section class="empty-state" role="status">
        <div class="empty-icon" aria-hidden="true">—</div>
        <h2>Selecciona un registro del directorio</h2>
        <p><?= e($selectionError) ?></p>
        <a class="button button-primary" href="index.php?page=directorio">Abrir directorio</a>
    </section>
<?php else: ?>
    <section class="evidence-entity-card">
        <div class="evidence-entity-main">
            <span class="eyebrow"><?= $entityType === 'cargo' ? 'CARGO' : 'PERSONA' ?></span>
            <?php if ($entityType === 'cargo'): ?>
                <h2><?= e((string) $entity['titulo_original']) ?></h2>
                <dl class="evidence-entity-fields">
                    <div>
                        <dt>Título original</dt>
                        <dd><?= e((string) $entity['titulo_original']) ?></dd>
                    </div>
                    <div>
                        <dt>Idioma original</dt>
                        <dd><?= e((string) $entity['idioma_titulo']) ?></dd>
                    </div>
                    <div>
                        <dt>Traducción al español</dt>
                        <dd><?= $entity['traduccion_titulo'] === null || $entity['traduccion_titulo'] === ''
                            ? 'No registrada'
                            : e((string) $entity['traduccion_titulo']) ?></dd>
                    </div>
                    <div>
                        <dt>Familia funcional</dt>
                        <dd><?= $entity['familia_funcional'] === null
                            ? 'No consignado'
                            : e((string) $entity['familia_funcional']) ?></dd>
                    </div>
                    <div>
                        <dt>Nivel</dt>
                        <dd><?= $entity['nivel'] === null
                            ? 'No consignado'
                            : e((string) $entity['nivel']) ?></dd>
                    </div>
                    <div>
                        <dt>Identificador</dt>
                        <dd><?= $entity['identificador_visible'] === null
                            ? 'Sin identificador visible'
                            : e((string) $entity['identificador_visible']) ?></dd>
                    </div>
                </dl>
            <?php else: ?>
                <h2><?= e((string) $entity['nombre']) ?></h2>
                <dl class="evidence-entity-fields">
                    <div>
                        <dt>Identificador</dt>
                        <dd><?= $entity['identificador_visible'] === null
                            ? 'Sin identificador visible'
                            : e((string) $entity['identificador_visible']) ?></dd>
                    </div>
                    <div>
                        <dt>Tipo de registro</dt>
                        <dd>Persona; sus cargos, si existen, se consultan mediante vínculos.</dd>
                    </div>
                </dl>
            <?php endif; ?>
            <?php if ((int) ($entity['es_simulado'] ?? $entity['es_simulada']) === 1): ?>
                <span class="simulation-badge">SIMULADO</span>
            <?php endif; ?>
        </div>
        <div class="evidence-entity-context">
            <?php if ($expediente !== null): ?>
                <span class="summary-label">EXPEDIENTE</span>
                <strong>#<?= e((int) $expediente['expediente_id']) ?></strong>
                <span>Organización: #<?= e($organizationId) ?></span>
            <?php else: ?>
                <span class="summary-label">ORGANIZACIÓN</span>
                <strong>#<?= e($organizationId) ?></strong>
                <span>Sin expediente disponible para esta organización.</span>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($entityType === 'persona'): ?>
        <div class="directory-disclaimer evidence-association-note">
            <strong>Asociación de afirmaciones por sujeto</strong>
            <p>El esquema no contiene una clave persona_id en afirmaciones. Para esta vista se consultan coincidencias exactas entre el campo sujeto y el identificador visible o el nombre registrado de la persona; esto no convierte el vínculo en un atributo de la persona.</p>
        </div>
    <?php endif; ?>

    <section class="directory-section evidence-details-section">
        <div class="directory-section-heading">
            <div>
                <span class="eyebrow">AFIRMACIONES Y VERSIONES</span>
                <h2>Historial de evidencia</h2>
            </div>
            <span class="directory-section-count"><?= e(count($claimChains)) ?> cadenas</span>
        </div>

        <?php if ($claimChains === []): ?>
            <div class="evidence-empty">
                <strong>No se encontraron afirmaciones asociadas.</strong>
                <p><?= $entityType === 'persona'
                    ? 'No hay afirmaciones cuyo campo sujeto coincida exactamente con la referencia de esta persona.'
                    : 'No hay afirmaciones vinculadas a este cargo en la organización consultada.' ?></p>
            </div>
        <?php else: ?>
            <div class="evidence-chain-list">
                <?php foreach ($claimChains as $chain): ?>
                    <article class="evidence-chain">
                        <header class="evidence-chain-heading">
                            <div>
                                <span class="summary-label">SUJETO · <?= e((string) $chain[0]['sujeto']) ?></span>
                                <h3><?= e((string) $chain[0]['atributo']) ?></h3>
                            </div>
                            <?php
                            $chainIsSimulated = (int) ($entity['es_simulado'] ?? $entity['es_simulada']) === 1;
                            foreach ($chain as $chainVersion) {
                                if (str_starts_with((string) $chainVersion['sujeto'], 'DEMO-')) {
                                    $chainIsSimulated = true;
                                }
                                foreach ($chainVersion['fuentes'] as $chainSource) {
                                    if ($chainSource['es_simulada'] === 1) {
                                        $chainIsSimulated = true;
                                    }
                                }
                            }
                            ?>
                            <?php if ($chainIsSimulated): ?>
                                <span class="simulation-badge">SIMULADO</span>
                            <?php endif; ?>
                        </header>

                        <div class="evidence-version-list">
                            <?php foreach ($chain as $version): ?>
                                <?php
                                $evidenceClass = $evidenceClassMap[$version['estado_evidencia']] ?? 'unknown';
                                $vigencyClass = $vigencyClassMap[$version['estado_vigencia']] ?? 'unknown';
                                $versionIsSimulated = $chainIsSimulated
                                    || (int) $version['fuente_principal']['es_simulada'] === 1;
                                $associatedSourceIds = array_column($version['fuentes'], 'fuente_id');
                                ?>
                                <section class="evidence-version">
                                    <div class="evidence-version-heading">
                                        <div>
                                            <span class="evidence-version-number">Versión <?= e($version['version']) ?></span>
                                            <time datetime="<?= e((string) $version['fecha_creacion']) ?>">
                                                Creada <?= e((string) $version['fecha_creacion']) ?>
                                            </time>
                                        </div>
                                        <div class="status-list">
                                            <span class="status-badge evidence-<?= e($evidenceClass) ?>">
                                                <?= e((string) $version['estado_evidencia']) ?>
                                            </span>
                                            <span class="status-badge vigency-<?= e($vigencyClass) ?>">
                                                <?= e((string) $version['estado_vigencia']) ?>
                                            </span>
                                            <?php if ((int) $version['es_historico'] === 1): ?>
                                                <span class="history-badge">VERSIÓN HISTÓRICA</span>
                                            <?php else: ?>
                                                <span class="current-version-badge">
                                                    <?= $version['estado_vigencia'] === 'Vigente con evidencia'
                                                        ? 'VERSIÓN VIGENTE'
                                                        : 'VERSIÓN ACTUAL' ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($versionIsSimulated): ?>
                                                <span class="simulation-badge">SIMULADO</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <dl class="evidence-claim-fields">
                                        <div>
                                            <dt>Sujeto</dt>
                                            <dd><?= e((string) $version['sujeto']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Atributo</dt>
                                            <dd><?= e((string) $version['atributo']) ?></dd>
                                        </div>
                                        <div class="evidence-value-field">
                                            <dt>Valor</dt>
                                            <dd><?= e((string) $version['valor']) ?></dd>
                                        </div>
                                    </dl>

                                    <?php if ($version['afirmacion_anterior_id'] !== null): ?>
                                        <p class="evidence-correction-note">
                                            <strong>Motivo de corrección:</strong>
                                            <?= $version['motivo_correccion'] === null
                                                ? 'No consignado'
                                                : e((string) $version['motivo_correccion']) ?>
                                        </p>
                                    <?php endif; ?>

                                    <div class="evidence-source-section">
                                        <h4>Fuentes de esta versión</h4>
                                        <?php if ($version['fuentes'] === []): ?>
                                            <p class="evidence-source-warning">No se encontró una asociación en afirmacion_fuente para esta afirmación.</p>
                                            <?php
                                            $principalReference = $parseSourceReference(
                                                $version['fuente_principal']['enlace_o_documento']
                                            );
                                            ?>
                                            <article class="evidence-source-card">
                                                <div class="evidence-source-heading">
                                                    <strong>Fuente principal registrada</strong>
                                                    <?php if ($version['fuente_principal']['es_simulada'] === 1): ?>
                                                        <span class="simulation-badge">SIMULADO</span>
                                                    <?php endif; ?>
                                                </div>
                                                <p><?= e((string) ($principalReference['title'] ?? $principalReference['document'] ?? '')) ?></p>
                                            </article>
                                        <?php else: ?>
                                            <div class="evidence-source-list">
                                                <?php foreach ($version['fuentes'] as $source): ?>
                                                    <?php $sourceReference = $parseSourceReference($source['enlace_o_documento']); ?>
                                                    <article class="evidence-source-card">
                                                        <div class="evidence-source-heading">
                                                            <strong><?= $source['es_principal'] ? 'Fuente principal' : 'Fuente asociada' ?></strong>
                                                            <span class="source-type"><?= e((string) $source['tipo_fuente']) ?></span>
                                                            <?php if ($source['es_simulada'] === 1): ?>
                                                                <span class="simulation-badge">SIMULADO</span>
                                                            <?php endif; ?>
                                                            <?php if ($source['identificador_visible'] !== null): ?>
                                                                <span class="directory-identifier"><?= e((string) $source['identificador_visible']) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <h5><?= e((string) ($sourceReference['title'] ?? 'Documento o referencia de la fuente')) ?></h5>
                                                        <?php if ($sourceReference['url'] !== null): ?>
                                                            <a class="evidence-source-url"
                                                               href="<?= e($sourceReference['url']) ?>"
                                                               target="_blank"
                                                               rel="noopener noreferrer">
                                                                <?= e($sourceReference['url']) ?>
                                                            </a>
                                                        <?php endif; ?>
                                                        <p class="evidence-source-document">
                                                            <?= e((string) ($sourceReference['document'] ?? '')) ?>
                                                        </p>
                                                        <dl class="evidence-source-metadata">
                                                            <div>
                                                                <dt>Autor</dt>
                                                                <dd><?= $source['autor'] === null || $source['autor'] === ''
                                                                    ? 'No consignado'
                                                                    : e((string) $source['autor']) ?></dd>
                                                            </div>
                                                            <div>
                                                                <dt>Origen</dt>
                                                                <dd><?= $source['origen_fuente'] === null || $source['origen_fuente'] === ''
                                                                    ? 'No consignado'
                                                                    : e((string) $source['origen_fuente']) ?></dd>
                                                            </div>
                                                            <div>
                                                                <dt>Sección</dt>
                                                                <dd><?= $source['seccion'] === null || $source['seccion'] === ''
                                                                    ? 'No consignada'
                                                                    : e((string) $source['seccion']) ?></dd>
                                                            </div>
                                                            <div>
                                                                <dt>Fecha del dato</dt>
                                                                <dd><?= $source['fecha_dato'] === null
                                                                    ? 'No consignada'
                                                                    : e((string) $source['fecha_dato']) ?></dd>
                                                            </div>
                                                            <div>
                                                                <dt>Fecha de consulta</dt>
                                                                <dd><?= e((string) $source['fecha_consulta']) ?></dd>
                                                            </div>
                                                            <div>
                                                                <dt>Revisión de independencia</dt>
                                                                <dd><?= e((string) ($source['resultado_revision_independencia'] ?? 'No consignada')) ?></dd>
                                                            </div>
                                                        </dl>
                                                        <?php if ($source['motivo_revision_independencia'] !== null): ?>
                                                            <p class="evidence-independence-note">
                                                                <?= e((string) $source['motivo_revision_independencia']) ?>
                                                            </p>
                                                        <?php endif; ?>
                                                    </article>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php if (!in_array($version['fuente_principal_id'], $associatedSourceIds, true)): ?>
                                                <p class="evidence-source-warning">La fuente principal indicada en la afirmación no aparece entre sus fuentes asociadas.</p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </section>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="directory-section evidence-state-legend">
        <div class="state-legends">
            <div>
                <h3>Estados oficiales de evidencia</h3>
                <div class="status-list">
                    <?php foreach ($evidenceClassMap as $state => $className): ?>
                        <span class="status-badge evidence-<?= e($className) ?>"><?= e($state) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <h3>Estados oficiales de vigencia</h3>
                <div class="status-list">
                    <?php foreach ($vigencyClassMap as $state => $className): ?>
                        <span class="status-badge vigency-<?= e($className) ?>"><?= e($state) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <p class="directory-filter-help">Los datos SIMULADO/DEMO- son demostrativos. El estado «Validado por el usuario» en un fixture DEMO no acredita una validación humana real.</p>
    </section>
<?php endif; ?>
<?php
require dirname(__DIR__) . '/includes/footer.php';
