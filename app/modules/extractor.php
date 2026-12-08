<?php
declare(strict_types=1);

$pageTitle = 'Extraer afirmaciones';
$activePage = 'extractor';
$sources = [];
$sourceById = [];
$sourceText = '';
$selectedSourceId = '';
$sourceError = null;
$requestError = null;
$result = null;
$httpStatus = null;
$pendingToken = null;
$persistenceSummary = null;
$connection = null;
$promptPath = dirname(__DIR__, 2) . '/prompts/extractor_v2.md';
$promptReady = false;
$promptVersion = null;
$pendingInvalidated = false;

require_once dirname(__DIR__) . '/services/ExtractionContract.php';
require_once dirname(__DIR__) . '/services/ExtractionVerifier.php';
require_once dirname(__DIR__) . '/services/ExtractionService.php';
require_once dirname(__DIR__) . '/services/ExtractionPersistence.php';
require_once dirname(__DIR__) . '/services/GeminiClient.php';
require_once dirname(__DIR__) . '/config/env.php';

$verifierVersion = ExtractionVerifier::VERSION;
$sessionPending = $_SESSION['extractor_pending'] ?? null;
if (
    is_array($sessionPending)
    && (!is_string($sessionPending['verifier_version'] ?? null)
        || $sessionPending['verifier_version'] !== $verifierVersion)
) {
    unset($_SESSION['extractor_pending']);
    $pendingInvalidated = true;
}

try {
    loadLocalEnvironment(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
    $connection = require dirname(__DIR__) . '/config/database.php';
    $sources = $connection->query(
        'SELECT
            fuente_id,
            identificador_visible,
            tipo_fuente,
            clasificacion_evidencia,
            es_simulada,
            fecha_consulta,
            fecha_dato
         FROM fuentes
         ORDER BY fuente_id DESC'
    )->fetchAll();

    foreach ($sources as $source) {
        $sourceById[(string) $source['fuente_id']] = $source;
    }

    $promptService = new ExtractionService(null, $promptPath);
    $promptReady = $promptService->isPromptReady();
    $promptVersion = $promptService->getPromptVersion();
    $sessionPending = $_SESSION['extractor_pending'] ?? null;
    if (
        is_array($sessionPending)
        && (!is_string($sessionPending['prompt_version'] ?? null)
            || $sessionPending['prompt_version'] !== $promptVersion
            || !is_string($sessionPending['verifier_version'] ?? null)
            || $sessionPending['verifier_version'] !== $verifierVersion)
    ) {
        unset($_SESSION['extractor_pending']);
        $pendingInvalidated = true;
    }
} catch (PDOException $exception) {
    error_log('[PREVERIX] No se pudieron consultar las fuentes del extractor; SQLSTATE=' . $exception->getCode());
    $sourceError = 'No fue posible consultar las fuentes. Revisa la conexión local de la aplicación.';
} catch (RuntimeException $exception) {
    $sourceError = $exception->getMessage();
}

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($postedToken) || !hash_equals((string) $_SESSION['csrf_token'], $postedToken)) {
        http_response_code(400);
        $requestError = 'La solicitud expiró o su token de seguridad no es válido. Recarga la página.';
    } elseif (!$connection instanceof PDO || $sourceError !== null) {
        $requestError = $sourceError ?? 'La conexión de la aplicación no está disponible.';
    } else {
        try {
            $activeRole = $connection->query('SELECT CURRENT_ROLE()')->fetchColumn();
            $normalizedRoles = is_string($activeRole)
                ? array_map(
                    static fn (string $role): string => explode('@', trim($role), 2)[0],
                    preg_split('/\s*,\s*/', str_replace(["'", '`'], '', $activeRole)) ?: []
                )
                : [];
            if (!in_array('preverix_app', $normalizedRoles, true)) {
                throw new RuntimeException('La cuenta de aplicación no tiene activo el rol preverix_app.');
            }

            $existsInDatabase = static function (stdClass $claim, int $sourceId) use ($connection): bool {
                $statement = $connection->prepare(
                    "SELECT COUNT(*)
                       FROM afirmaciones AS afirmacion
                       LEFT JOIN afirmacion_fuente AS asociacion
                         ON asociacion.afirmacion_id = afirmacion.afirmacion_id
                      WHERE (
                          afirmacion.fuente_id = :fuente_principal
                          OR asociacion.fuente_id = :fuente_asociada
                      )
                        AND REGEXP_REPLACE(LOWER(TRIM(afirmacion.sujeto)), '[[:space:]]+', ' ')
                            = REGEXP_REPLACE(LOWER(TRIM(:sujeto)), '[[:space:]]+', ' ')
                        AND REGEXP_REPLACE(LOWER(TRIM(afirmacion.atributo)), '[[:space:]]+', ' ')
                            = REGEXP_REPLACE(LOWER(TRIM(:atributo)), '[[:space:]]+', ' ')
                        AND REGEXP_REPLACE(LOWER(TRIM(afirmacion.valor)), '[[:space:]]+', ' ')
                            = REGEXP_REPLACE(LOWER(TRIM(:valor)), '[[:space:]]+', ' ')"
                );
                $statement->execute([
                    ':fuente_principal' => $sourceId,
                    ':fuente_asociada' => $sourceId,
                    ':sujeto' => $claim->sujeto,
                    ':atributo' => $claim->atributo,
                    ':valor' => $claim->valor,
                ]);

                return (int) $statement->fetchColumn() > 0;
            };

            $verifier = new ExtractionVerifier();
            $persistence = new ExtractionPersistence($connection);
            $action = $_POST['action'] ?? null;

            if ($action === 'persist') {
                $postedPendingToken = $_POST['pending_token'] ?? null;
                $pending = $_SESSION['extractor_pending'] ?? null;
                if (!is_array($pending)
                    || !is_string($postedPendingToken)
                    || !is_string($pending['token'] ?? null)
                    || !hash_equals($pending['token'], $postedPendingToken)
                    || !is_string($pending['prompt_version'] ?? null)
                    || $pending['prompt_version'] !== $promptVersion
                    || !is_string($pending['verifier_version'] ?? null)
                    || $pending['verifier_version'] !== $verifierVersion
                    || (int) ($pending['created_at'] ?? 0) < time() - 900
                ) {
                    unset($_SESSION['extractor_pending']);
                    throw new RuntimeException(
                        'La propuesta expiró, no coincide o pertenece a otra versión del prompt o verificador. Ejecuta nuevamente la extracción.'
                    );
                }

                $selectedSourceId = (string) $pending['source_id'];
                $sourceText = (string) $pending['source_text'];
                $sourceQuery = $connection->prepare(
                    'SELECT
                        fuente_id,
                        identificador_visible,
                        tipo_fuente,
                        clasificacion_evidencia,
                        es_simulada,
                        fecha_consulta,
                        fecha_dato
                     FROM fuentes
                     WHERE fuente_id = :fuente_id'
                );
                $sourceQuery->execute([':fuente_id' => (int) $selectedSourceId]);
                $source = $sourceQuery->fetch() ?: null;
                if (!is_array($source)) {
                    throw new RuntimeException('La fuente seleccionada ya no está disponible.');
                }

                $persistence->assertSchemaReady();
                $proposal = json_decode(
                    (string) $pending['proposal_json'],
                    false,
                    512,
                    JSON_THROW_ON_ERROR
                );
                $result = $verifier->verify($proposal, $sourceText, $source, $existsInDatabase);
                $result['prompt_version'] = $pending['prompt_version'];
                $result['aceptadas_por_verificador'] = count($result['aceptadas']);
                $cargoPayloads = ExtractionPersistence::buildEntityPayloads(
                    $result['aceptadas'],
                    $sourceText,
                    $verifier
                );

                $organizationContext = $persistence->resolveOrganizationContext($source);
                $organizationId = $organizationContext['organizacion_id'];
                $expedientId = $organizationContext['expediente_id'];
                $persistenceSummary = [
                    'insertadas' => 0,
                    'reprocesadas' => 0,
                    'descartadas' => 0,
                    'descartes_procedimiento' => 0,
                ];

                unset($_SESSION['extractor_pending']);
                $persistenceOrder = ExtractionPersistence::persistenceOrder($result['aceptadas']);
                foreach ($persistenceOrder as $index) {
                    $item = $result['aceptadas'][$index];
                    $saved = $persistence->saveAccepted(
                        $item,
                        $source,
                        $sourceText,
                        $result['instrucciones_detectadas'],
                        $organizationId,
                        $expedientId,
                        $cargoPayloads
                    );
                    if ($saved['status'] === 'inserted') {
                        $persistenceSummary['insertadas']++;
                        $result['aceptadas'][$index]['persist_status'] = 'inserted';
                    } elseif ($saved['status'] === 'discarded') {
                        $persistenceSummary['descartes_procedimiento']++;
                        $result['descartadas'][] = [
                            'fuente_id' => (int) $source['fuente_id'],
                            'codigo_vr' => $saved['codigo_vr'],
                            'motivo' => $saved['motivo'],
                            'afirmacion' => $item['afirmacion'],
                            'persistida_por_procedimiento' => true,
                        ];
                        unset($result['aceptadas'][$index]);
                    } else {
                        $persistenceSummary['reprocesadas']++;
                        $result['aceptadas'][$index]['persist_status'] = 'duplicate';
                    }
                }
                $result['aceptadas'] = array_values($result['aceptadas']);
                foreach ($result['descartadas'] as $discard) {
                    if (isset($discard['persistida_por_procedimiento'])) {
                        continue;
                    }
                    $persistence->saveDiscard($discard);
                    $persistenceSummary['descartadas']++;
                }

                $result['persistidas'] = true;
                $pendingToken = null;
            } elseif ($action === 'preview') {
                $postedSourceValue = $_POST['fuente_id'] ?? null;
                $postedSourceId = is_string($postedSourceValue) || is_int($postedSourceValue)
                    ? filter_var($postedSourceValue, FILTER_VALIDATE_INT)
                    : false;
                $postedText = $_POST['texto_fuente'] ?? null;
                if ($postedSourceId === false || $postedSourceId === null || !is_string($postedText)) {
                    throw new InvalidArgumentException('Selecciona una fuente e ingresa el texto correspondiente.');
                }
                if (!isset($sourceById[(string) $postedSourceId])) {
                    throw new InvalidArgumentException('La fuente seleccionada ya no está disponible.');
                }
                if (trim($postedText) === '') {
                    throw new InvalidArgumentException('El texto de la fuente no puede estar vacío.');
                }
                if (strlen($postedText) > 200000) {
                    throw new InvalidArgumentException('El texto supera el límite local de 200 000 bytes.');
                }
                if (!$promptReady) {
                    throw new RuntimeException(
                        'El prompt extractor sigue pendiente de completar y revisar por el estudiante.'
                    );
                }

                $selectedSourceId = (string) $postedSourceId;
                $sourceText = $postedText;
                $gemini = new GeminiClient();
                $extractor = new ExtractionService($gemini, $promptPath);
                $proposal = $extractor->extract($sourceText);
                $usedPromptVersion = $extractor->getLastUsedPromptVersion();
                if ($usedPromptVersion === null) {
                    throw new RuntimeException('No se pudo determinar la versión exacta del prompt utilizado.');
                }
                $source = $sourceById[$selectedSourceId];
                $result = $verifier->verify($proposal, $sourceText, $source, $existsInDatabase);
                $result['prompt_version'] = $usedPromptVersion;
                $pendingToken = bin2hex(random_bytes(24));
                $_SESSION['extractor_pending'] = [
                    'token' => $pendingToken,
                    'prompt_version' => $usedPromptVersion,
                    'verifier_version' => $verifierVersion,
                    'source_id' => $selectedSourceId,
                    'source_text' => $sourceText,
                    'proposal_json' => json_encode(
                        $proposal,
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                    ),
                    'created_at' => time(),
                ];
            } else {
                throw new InvalidArgumentException('La acción solicitada no está disponible.');
            }
        } catch (PDOException $exception) {
            $driverCode = $exception->errorInfo[1] ?? 'n/a';
            error_log(
                '[PREVERIX] Falló el flujo de extracción; SQLSTATE='
                . $exception->getCode()
                . '; driver='
                . $driverCode
            );
            $requestError = 'Falló la operación en MariaDB (SQLSTATE '
                . (string) $exception->getCode()
                . ', código '
                . (string) $driverCode
                . ').';
            if (is_array($persistenceSummary)) {
                $requestError .= ' Progreso: '
                    . $persistenceSummary['insertadas']
                    . ' nuevas, '
                    . $persistenceSummary['reprocesadas']
                    . ' reprocesadas y '
                    . ($persistenceSummary['descartadas'] + $persistenceSummary['descartes_procedimiento'])
                    . ' descartadas.';
            }
        } catch (JsonException $exception) {
            $requestError = 'No se pudo procesar el JSON de la propuesta o sus metadatos de extracción.';
        } catch (RuntimeException | InvalidArgumentException $exception) {
            if (isset($gemini) && $gemini instanceof GeminiClient) {
                $httpStatus = $gemini->getLastHttpStatus() ?: null;
            }
            $requestError = $exception->getMessage();
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">DÍA 4 · EXTRACTOR CON IA</span>
        <h1>Extraer afirmaciones</h1>
        <p>Gemini propone; las reglas PHP verifican y el procedimiento autorizado registra el resultado.</p>
        <?php if ($promptVersion !== null): ?>
            <p class="field-help">Prompt activo: versión <?= e($promptVersion) ?>.</p>
        <?php endif; ?>
    </div>
</section>

<div class="notice notice-warning">
    <span class="notice-icon" aria-hidden="true">!</span>
    <div>
        <strong>Flujo controlado.</strong>
        La primera etapa solo previsualiza. La persistencia requiere una confirmación POST independiente
        y utiliza exclusivamente los procedimientos autorizados. Los registros DEMO se mantienen simulados.
    </div>
</div>

<?php if ($sourceError !== null): ?>
    <div class="notice notice-error" role="alert">
        <span class="notice-icon" aria-hidden="true">!</span>
        <div><?= e($sourceError) ?></div>
    </div>
<?php endif; ?>

<?php if ($requestError !== null): ?>
    <div class="notice notice-error" role="alert">
        <span class="notice-icon" aria-hidden="true">!</span>
        <div><?= e($requestError) ?><?= $httpStatus !== null ? ' (HTTP ' . e($httpStatus) . ')' : '' ?></div>
    </div>
<?php endif; ?>

<?php if ($pendingInvalidated): ?>
    <div class="notice notice-warning" role="status">
        <span class="notice-icon" aria-hidden="true">!</span>
        <div>Se invalidó una previsualización pendiente creada con otra versión del prompt o del verificador. Ejecuta nuevamente la extracción.</div>
    </div>
<?php endif; ?>

<?php if (!$promptReady): ?>
    <div class="notice notice-warning" role="status">
        <span class="notice-icon" aria-hidden="true">i</span>
        <div>
            Gemini está deshabilitado hasta que el prompt pase la revisión de estructura y contrato en
            <code>prompts/extractor_v2.md</code>. No se envía la fuente a la API mientras esa validación falle.
        </div>
    </div>
<?php endif; ?>

<section class="panel extractor-panel">
    <form method="post" action="index.php?page=extractor">
        <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">

        <label class="field-label" for="fuente_id">Fuente registrada</label>
        <select id="fuente_id" name="fuente_id" required <?= $sources === [] ? 'disabled' : '' ?>>
            <option value="">Selecciona una fuente</option>
            <?php foreach ($sources as $source): ?>
                <?php
                $sourceId = (string) $source['fuente_id'];
                $sourceLabel = $source['identificador_visible'] ?: 'Fuente #' . $sourceId;
                $simulated = (int) $source['es_simulada'] === 1;
                ?>
                <option value="<?= e($sourceId) ?>" <?= $selectedSourceId === $sourceId ? 'selected' : '' ?>>
                    <?= e($sourceLabel) ?> · <?= e($source['clasificacion_evidencia']) ?>
                    <?= $simulated ? ' · SIMULADA' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label class="field-label" for="texto_fuente">Texto de la fuente</label>
        <textarea
            id="texto_fuente"
            name="texto_fuente"
            rows="10"
            maxlength="200000"
            required
            placeholder="Pega aquí el texto literal asociado con la fuente seleccionada."
        ><?= e($sourceText) ?></textarea>
        <p class="field-help">El texto se trata como dato no confiable. Límite local: 200 000 bytes.</p>

        <button class="button button-primary" type="submit" name="action" value="preview" <?= !$promptReady || $sources === [] ? 'disabled' : '' ?>>
            Validar y previsualizar
        </button>
    </form>
</section>

<?php if ($result !== null): ?>
    <section class="extractor-results" aria-live="polite">
        <?php if (isset($result['prompt_version'])): ?>
            <p class="field-help">Versión del prompt utilizada: <?= e($result['prompt_version']) ?>.</p>
        <?php endif; ?>
        <?php if ($result['persistidas']): ?>
            <div class="notice notice-success" role="status">
                <span class="notice-icon" aria-hidden="true">✓</span>
                <div>
                    <strong>Persistencia completada.</strong>
                    <?= e($persistenceSummary['insertadas'] ?? 0) ?> nuevas,
                    <?= e($persistenceSummary['reprocesadas'] ?? 0) ?> reprocesadas,
                    <?= e(($persistenceSummary['descartadas'] ?? 0) + ($persistenceSummary['descartes_procedimiento'] ?? 0)) ?>
                    descartadas.
                </div>
            </div>
        <?php elseif ($persistenceSummary !== null): ?>
            <div class="notice notice-warning" role="status">
                <span class="notice-icon" aria-hidden="true">!</span>
                <div>
                    Avance antes de detenerse:
                    <?= e($persistenceSummary['insertadas']) ?> nuevas,
                    <?= e($persistenceSummary['reprocesadas']) ?> reprocesadas,
                    <?= e($persistenceSummary['descartadas'] + $persistenceSummary['descartes_procedimiento']) ?>
                    descartadas.
                </div>
            </div>
        <?php endif; ?>

        <div class="summary-row">
            <div class="summary-card">
                <span class="summary-label">PROPUESTAS RECIBIDAS</span>
                <strong><?= e($result['afirmaciones_propuestas']) ?></strong>
            </div>
            <div class="summary-card">
                <span class="summary-label">ACEPTADAS POR REGLAS</span>
                <strong><?= e($result['aceptadas_por_verificador'] ?? count($result['aceptadas'])) ?></strong>
            </div>
            <div class="summary-card">
                <span class="summary-label">DESCARTADAS</span>
                <strong><?= e(count($result['descartadas'])) ?></strong>
            </div>
        </div>

        <?php if ($result['instrucciones_detectadas'] !== []): ?>
            <section class="panel extractor-result-panel">
                <h2>Instrucciones detectadas</h2>
                <p>Se muestran como texto observado; PREVERIX no las ejecuta.</p>
                <ul>
                    <?php foreach ($result['instrucciones_detectadas'] as $instruction): ?>
                        <li><?= e($instruction) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <section class="panel extractor-result-panel">
            <h2>Afirmaciones aceptadas por el verificador</h2>
            <?php if ($result['aceptadas'] === []): ?>
                <p>No hay afirmaciones aceptadas en esta previsualización.</p>
            <?php else: ?>
                <div class="extractor-claim-list">
                    <?php foreach ($result['aceptadas'] as $item): ?>
                        <?php $claim = $item['afirmacion']; ?>
                        <article class="extractor-claim">
                            <div class="extractor-claim-heading">
                                <strong><?= e($claim->sujeto) ?></strong>
                                <?php if ($item['es_simulada']): ?>
                                    <span class="status-tag status-simulated">SIMULADO</span>
                                <?php endif; ?>
                            </div>
                            <dl class="extractor-fields">
                                <div><dt>Atributo</dt><dd><?= e($claim->atributo) ?></dd></div>
                                <div><dt>Valor</dt><dd><?= e($claim->valor) ?></dd></div>
                                <div><dt>Literal</dt><dd><?= e($claim->texto_literal) ?></dd></div>
                                <div><dt>Idioma</dt><dd><?= e($claim->idioma) ?></dd></div>
                                <div><dt>Traducción</dt><dd><?= e($claim->traduccion_es ?? '—') ?></dd></div>
                                <div><dt>Estado de evidencia</dt><dd><?= e($item['estado_evidencia']) ?></dd></div>
                                <div><dt>Vigencia</dt><dd><?= e($item['estado_vigencia']) ?></dd></div>
                                <div><dt>Vacante</dt><dd><?= $claim->es_vacante ? 'Sí' : 'No' ?></dd></div>
                                <?php if (isset($item['persist_status'])): ?>
                                    <div><dt>Persistencia</dt><dd><?= $item['persist_status'] === 'inserted' ? 'Registrada' : 'Reprocesamiento inocuo verificado' ?></dd></div>
                                <?php endif; ?>
                            </dl>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel extractor-result-panel">
            <h2>Afirmaciones descartadas</h2>
            <?php if ($result['descartadas'] === []): ?>
                <p>No hay descartes en esta previsualización.</p>
            <?php else: ?>
                <div class="extractor-claim-list">
                    <?php foreach ($result['descartadas'] as $item): ?>
                        <?php $claim = $item['afirmacion']; ?>
                        <article class="extractor-claim extractor-claim-rejected">
                            <div class="extractor-claim-heading">
                                <strong><?= e($claim->sujeto) ?> · <?= e($claim->atributo) ?></strong>
                                <span class="status-tag"><?= e($item['codigo_vr']) ?></span>
                            </div>
                            <p><?= e($item['motivo']) ?></p>
                            <blockquote><?= e($claim->texto_literal) ?></blockquote>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($pendingToken !== null && !$result['persistidas']): ?>
            <form method="post" action="index.php?page=extractor" class="extractor-persist-form">
                <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                <input type="hidden" name="pending_token" value="<?= e($pendingToken) ?>">
                <button class="button button-primary" type="submit" name="action" value="persist">
                    Guardar aceptadas y descartes
                </button>
                <p class="field-help">Se volverán a aplicar las reglas y se registrarán mediante los procedimientos de PREVERIX.</p>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php
require dirname(__DIR__) . '/includes/footer.php';
