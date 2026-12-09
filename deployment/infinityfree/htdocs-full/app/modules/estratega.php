<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/R01PlanPersistence.php';
require_once dirname(__DIR__) . '/services/Auth.php';

Auth::requireAuthenticated();

$pageTitle = 'Estratega R01 · Importar plan';
$activePage = 'estratega';
$pdo = null;
$expeditions = [];
$selectedExpedition = null;
$selectedExpeditionId = null;
$rawPlanJson = '';
$preview = null;
$formErrors = [];
$connectionError = null;
$parsePositiveId = static function (mixed $value): ?int {
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($parsed) ? $parsed : null;
};

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';
    $expeditionsQuery = $pdo->prepare(
        'SELECT
            expediente.expediente_id,
            expediente.organizacion_id,
            expediente.cliente,
            expediente.oferta,
            expediente.ruta,
            expediente.objetivo,
            organizacion.es_simulada
         FROM expedientes AS expediente
         INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = expediente.organizacion_id
         WHERE organizacion.es_simulada = 1
           AND organizacion.identificador_visible = :identificador
         ORDER BY organizacion.es_simulada, expediente.expediente_id'
    );
    $expeditionsQuery->execute([':identificador' => 'DEMO-ORG-DIA4']);
    $expeditions = $expeditionsQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('[PREVERIX] Error al consultar expedientes para el estratega R01: ' . $exception->getMessage());
    $connectionError = 'No fue posible consultar los expedientes. Revisa la conexión local a la base de datos.';
} catch (RuntimeException $exception) {
    $connectionError = $exception->getMessage();
}

$requestValue = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['expediente_id'] ?? null)
    : ($_GET['expediente_id'] ?? null);
$selectedExpeditionId = $parsePositiveId($requestValue);
if ($selectedExpeditionId === null && $expeditions !== []) {
    $selectedExpeditionId = (int) $expeditions[0]['expediente_id'];
}
foreach ($expeditions as $expedition) {
    if ((int) $expedition['expediente_id'] === $selectedExpeditionId) {
        $selectedExpedition = $expedition;
        break;
    }
}
if ($requestValue !== null && $selectedExpeditionId === null) {
    $formErrors[] = 'Selecciona un expediente válido.';
} elseif ($selectedExpeditionId !== null && $selectedExpedition === null && $expeditions !== []) {
    $formErrors[] = 'El expediente seleccionado no está disponible.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO && $selectedExpedition !== null) {
    $postedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($postedToken) || !hash_equals((string) $_SESSION['csrf_token'], $postedToken)) {
        $formErrors[] = 'La sesión del formulario venció. Recarga la página antes de continuar.';
    } else {
        $formAction = $_POST['form_action'] ?? '';
        if ($formAction === 'previsualizar') {
            $postedJson = $_POST['plan_json'] ?? '';
            $rawPlanJson = is_string($postedJson) ? $postedJson : '';
            try {
                $preview = R01PlanValidator::validate($pdo, $selectedExpeditionId, $rawPlanJson);
                $draftToken = bin2hex(random_bytes(24));
                $_SESSION['r01_draft'] = [
                    'expediente_id' => $selectedExpeditionId,
                    'json' => $rawPlanJson,
                    'token' => $draftToken,
                ];
            } catch (R01PlanValidationException $exception) {
                $formErrors = $exception->errors();
                unset($_SESSION['r01_draft']);
            } catch (PDOException $exception) {
                error_log('[PREVERIX] Error al validar referencias del plan R01: ' . $exception->getMessage());
                $formErrors[] = 'No se pudo verificar la evidencia en la base. No se preparó el plan para aceptación.';
            } catch (RuntimeException $exception) {
                error_log('[PREVERIX] Error al previsualizar el plan R01: ' . $exception->getMessage());
                $formErrors[] = 'No se pudo completar la validación del plan. No se preparó para aceptación.';
            } catch (JsonException $exception) {
                error_log('[PREVERIX] Error al serializar el borrador R01: ' . $exception->getMessage());
                $formErrors[] = 'No se pudo preparar la previsualización del plan.';
            }
        } elseif ($formAction === 'aceptar') {
            $draft = $_SESSION['r01_draft'] ?? null;
            $postedDraftToken = $_POST['draft_token'] ?? null;
            $confirmed = ($_POST['confirmar_aceptacion'] ?? '') === '1';
            if (
                !is_array($draft)
                || (int) ($draft['expediente_id'] ?? 0) !== $selectedExpeditionId
                || !is_string($draft['json'] ?? null)
                || !is_string($draft['token'] ?? null)
                || !is_string($postedDraftToken)
                || !hash_equals($draft['token'], $postedDraftToken)
            ) {
                $formErrors[] = 'La previsualización venció o pertenece a otro expediente. Importa nuevamente el JSON.';
                unset($_SESSION['r01_draft']);
            } elseif (!$confirmed) {
                $formErrors[] = 'Confirma expresamente que aceptas el plan antes de guardarlo.';
            } else {
                $rawPlanJson = $draft['json'];
                try {
                    $savedPlan = R01PlanPersistence::accept(
                        $pdo,
                        $selectedExpeditionId,
                        $draft['json']
                    );
                    unset($_SESSION['r01_draft']);
                    header(
                        'Location: index.php?page=reporte-r01&plan_id='
                            . rawurlencode((string) $savedPlan['plan_r01_id'])
                    );
                    exit;
                } catch (R01PlanValidationException $exception) {
                    $formErrors = $exception->errors();
                    unset($_SESSION['r01_draft']);
                } catch (PDOException $exception) {
                    error_log('[PREVERIX] Error al guardar el plan R01: ' . $exception->getMessage());
                    $formErrors[] = 'No se guardó el plan. La operación completa fue revertida; vuelve a validar la evidencia.';
                    unset($_SESSION['r01_draft']);
                } catch (RuntimeException | JsonException $exception) {
                    error_log('[PREVERIX] Error al aceptar el plan R01: ' . $exception->getMessage());
                    $formErrors[] = 'No se pudo guardar el plan. No se confirmó ninguna acción.';
                    unset($_SESSION['r01_draft']);
                }
            }
        } else {
            $formErrors[] = 'La operación solicitada no es válida.';
        }
    }
} elseif (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    && $pdo instanceof PDO
    && $selectedExpeditionId !== null
) {
    $draft = $_SESSION['r01_draft'] ?? null;
    if (
        is_array($draft)
        && (int) ($draft['expediente_id'] ?? 0) === $selectedExpeditionId
        && is_string($draft['json'] ?? null)
    ) {
        $rawPlanJson = $draft['json'];
        try {
            $preview = R01PlanValidator::validate($pdo, $selectedExpeditionId, $rawPlanJson);
        } catch (R01PlanValidationException $exception) {
            $formErrors = $exception->errors();
            unset($_SESSION['r01_draft']);
        } catch (PDOException $exception) {
            error_log('[PREVERIX] Error al revalidar el borrador R01: ' . $exception->getMessage());
            $formErrors[] = 'No se pudo revalidar el borrador. Importa nuevamente el plan.';
            unset($_SESSION['r01_draft']);
        } catch (RuntimeException $exception) {
            error_log('[PREVERIX] Error al cargar el borrador R01: ' . $exception->getMessage());
            $formErrors[] = 'No se pudo revalidar el borrador. Importa nuevamente el plan.';
            unset($_SESSION['r01_draft']);
        }
    }
}

$draft = $_SESSION['r01_draft'] ?? null;
$draftToken = is_array($draft) && is_string($draft['token'] ?? null)
    ? $draft['token']
    : '';
$coverageClasses = [
    'No aplica' => 'coverage-not-applicable',
    'Sin evidencia' => 'coverage-none',
    'Solo sugerida' => 'coverage-suggested',
    'Evidencia parcial' => 'coverage-partial',
    'Con evidencia del cliente' => 'coverage-confirmed',
];

require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="eyebrow">DÍA 5 · RUTA B · ACEPTACIÓN HUMANA</span>
        <h1>Importar plan estratégico R01</h1>
        <p>Genera el borrador en el chat de Copilot usando las cuatro herramientas MCP y pega aquí su JSON.</p>
    </div>
    <span class="read-write-badge">La aplicación valida antes de escribir</span>
</section>

<?php if ($connectionError !== null): ?>
    <section class="empty-state" role="alert">
        <h2>Conexión no disponible</h2>
        <p><?= e($connectionError) ?></p>
        <p>Si la migración R01 todavía no está instalada, la pantalla de aceptación no puede guardar planes.</p>
    </section>
<?php elseif ($expeditions === []): ?>
    <section class="empty-state" role="status">
        <h2>No hay expedientes disponibles</h2>
        <p>No se puede importar un plan sin un expediente persistido.</p>
    </section>
<?php else: ?>
    <section class="r01-route-note" role="note">
        <strong>Ruta B</strong>
        <p>El agente consulta por MCP y solo entrega una propuesta. Esta pantalla verifica el contrato, las citas y la naturaleza de los datos; ninguna acción se guarda hasta que confirmes la aceptación.</p>
    </section>

    <?php if ($formErrors !== []): ?>
        <section class="r01-validation-errors" role="alert">
            <h2>No se puede aceptar este plan</h2>
            <p>La propuesta no se guardó. Corrige el JSON o consulta la evidencia indicada.</p>
            <ul>
                <?php foreach ($formErrors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($selectedExpedition !== null): ?>
        <section class="r01-case-card form-card">
            <div class="card-heading">
                <div>
                    <span class="eyebrow">EXPEDIENTE SELECCIONADO</span>
                    <h2><?= e((string) $selectedExpedition['cliente']) ?></h2>
                </div>
                <span class="<?= (int) $selectedExpedition['es_simulada'] === 1 ? 'simulation-badge' : 'record-chip' ?>">
                    <?= (int) $selectedExpedition['es_simulada'] === 1 ? 'DEMO · SIMULADO' : 'REAL' ?>
                </span>
            </div>
            <dl class="r01-case-fields">
                <div><dt>Expediente</dt><dd>#<?= e((int) $selectedExpedition['expediente_id']) ?></dd></div>
                <div><dt>Ruta</dt><dd><?= e((string) $selectedExpedition['ruta']) ?></dd></div>
                <div class="r01-case-wide"><dt>Oferta</dt><dd><?= e((string) $selectedExpedition['oferta']) ?></dd></div>
                <div class="r01-case-wide"><dt>Objetivo</dt><dd><?= e((string) $selectedExpedition['objetivo']) ?></dd></div>
            </dl>
        </section>
    <?php endif; ?>

    <section class="r01-import-card form-card">
        <div class="card-heading">
            <div>
                <span class="eyebrow">IMPORTAR JSON</span>
                <h2>Propuesta del agente</h2>
            </div>
            <span class="read-write-badge">Sin llamada a Gemini desde PHP</span>
        </div>
        <p class="form-intro">Selecciona el mismo expediente consultado por el agente. Puedes cargar un archivo .json o pegar su contenido. La vista previa no escribe en la base.</p>
        <form method="post" action="index.php?page=estratega" class="r01-import-form">
            <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
            <div class="field-grid r01-import-fields">
                <div class="field-group">
                    <label for="r01-expediente">Expediente</label>
                    <select id="r01-expediente" name="expediente_id" required>
                        <?php foreach ($expeditions as $expedition): ?>
                            <option
                                value="<?= e((int) $expedition['expediente_id']) ?>"
                                <?= (int) $expedition['expediente_id'] === $selectedExpeditionId ? 'selected' : '' ?>
                            >
                                <?= (int) $expedition['es_simulada'] === 1 ? '[DEMO] ' : '[REAL] ' ?>
                                <?= e((string) $expedition['cliente']) ?> · #<?= e((int) $expedition['expediente_id']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field-group">
                    <label for="r01-file">Archivo JSON (opcional)</label>
                    <input id="r01-file" type="file" accept=".json,application/json" data-r01-file>
                    <small class="field-help">El archivo se lee localmente en el navegador; su contenido se valida al previsualizar.</small>
                    <small class="field-help" role="status" aria-live="polite" data-r01-file-status></small>
                </div>
                <div class="field-group field-span">
                    <label for="r01-json">JSON del plan R01</label>
                    <textarea
                        id="r01-json"
                        name="plan_json"
                        rows="16"
                        maxlength="50000"
                        spellcheck="false"
                        placeholder='{"plan_r01":[...],"vacios_que_limitan_el_plan":[...],"advertencia":"El plan no garantiza una solicitud de cotización."}'
                        required
                    ><?= e($rawPlanJson) ?></textarea>
                    <small class="field-help">Solo JSON de la sección 4.4. Las citas deben usar AF:&lt;id&gt; y CARGO:&lt;id&gt; o CANAL:&lt;fuente_id&gt; obtenidos de MCP. Pertinencia admite alta/media/baja; confianza debe ser el estado de evidencia literal de las afirmaciones citadas.</small>
                </div>
            </div>
            <div class="r01-form-actions">
                <button class="button button-primary" type="submit" name="form_action" value="previsualizar">
                    Validar y previsualizar
                </button>
                <span>El plan debe contener entre cinco y ocho pasos, con las seis etapas R01.</span>
            </div>
        </form>
    </section>

    <?php if ($preview !== null && $selectedExpedition !== null): ?>
        <section class="r01-preview form-card">
            <div class="card-heading">
                <div>
                    <span class="eyebrow">VALIDACIÓN DETERMINISTA SUPERADA</span>
                    <h2>Previsualización del plan</h2>
                </div>
                <span class="record-chip"><?= e(count($preview['plan']['plan_r01'])) ?> pasos · sin guardar</span>
            </div>
            <p class="form-intro">Las citas, vigencia, evidencia y naturaleza se verificaron contra el expediente. La pertinencia es una valoración del agente; el código verifica su categoría permitida y que el cargo/canal esté asociado con evidencia del expediente, sin recalcular una opinión comercial.</p>

            <div class="r01-plan-preview">
                <?php foreach ($preview['plan']['plan_r01'] as $step): ?>
                    <article class="r01-step-card">
                        <div class="r01-step-heading">
                            <span class="r01-step-number"><?= e((int) $step['paso']) ?></span>
                            <span class="r01-relevance r01-relevance-<?= e((string) $step['pertinencia']) ?>">
                                Pertinencia <?= e((string) $step['pertinencia']) ?>
                            </span>
                            <?php if ($step['simulado']): ?>
                                <span class="simulation-badge">SIMULADO</span>
                            <?php endif; ?>
                        </div>
                        <p><?= e((string) $step['accion']) ?></p>
                        <dl class="r01-step-meta">
                            <div><dt>Cargo o canal</dt><dd><?= e((string) $step['cargo_o_canal']) ?></dd></div>
                            <div><dt>Confianza (evidencia)</dt><dd><?= e((string) $step['confianza']) ?></dd></div>
                            <div><dt>Tipo de paso</dt><dd><?= $step['es_verificacion'] ? 'Verificación' : 'Acción respaldada' ?></dd></div>
                        </dl>
                        <ul class="r01-citation-list">
                            <?php foreach ($step['afirmaciones_citadas'] as $citation): ?>
                                <?php $reference = $preview['references'][$citation]; ?>
                                <li>
                                    <strong><?= e($citation) ?></strong>
                                    <?= e((string) $reference['atributo']) ?>:
                                    <?= e((string) $reference['valor']) ?>
                                    <span><?= e((string) $reference['estado_evidencia']) ?> ·
                                        <?= e((string) $reference['estado_vigencia']) ?> ·
                                        <?= e((string) $reference['fuente']) ?>
                                    </span>
                                    <?php if ($reference['simulado']): ?>
                                        <span class="simulation-badge">SIMULADO</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($preview['plan']['vacios_que_limitan_el_plan'] !== []): ?>
                <div class="r01-gaps-preview">
                    <h3>Vacíos que limitan el plan</h3>
                    <ul>
                        <?php foreach ($preview['plan']['vacios_que_limitan_el_plan'] as $void): ?>
                            <li><?= e((string) $void) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="r01-accept-panel">
                <form method="post" action="index.php?page=estratega" data-r01-accept-form>
                    <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="form_action" value="aceptar">
                    <input type="hidden" name="expediente_id" value="<?= e((int) $selectedExpeditionId) ?>">
                    <input type="hidden" name="draft_token" value="<?= e($draftToken) ?>">
                    <label class="r01-confirm-label">
                        <input type="checkbox" name="confirmar_aceptacion" value="1" required>
                        <span>He revisado las citas y confirmo guardar estas acciones como <strong>Pendiente</strong>.</span>
                    </label>
                    <button class="button button-primary" type="submit">Aceptar plan</button>
                </form>
                <p>La aceptación guarda el JSON validado y sus acciones en una transacción. No confirma contactos, RFQ ni resultados comerciales.</p>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
