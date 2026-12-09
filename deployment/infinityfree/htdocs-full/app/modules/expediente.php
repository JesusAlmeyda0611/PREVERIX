<?php
declare(strict_types=1);

$pageTitle = 'Ficha del expediente';
$activePage = 'expediente';
$connectionError = null;
$databaseError = null;
$successMessage = null;
$formError = null;
$fieldErrors = [];
$expediente = null;
$pdo = null;
$indicatorSummary = null;
$indicatorError = null;

require_once dirname(__DIR__) . '/services/ExpeditionIndicators.php';
require_once dirname(__DIR__) . '/services/PublicDemoGuard.php';

$fieldNames = [
    'cliente',
    'pais',
    'oferta',
    'ruta',
    'objetivo',
    'profundidad',
    'modo',
    'formato_reporte',
];

$selectExpedienteSql = <<<'SQL'
SELECT
    expediente_id,
    organizacion_id,
    cliente,
    pais,
    oferta,
    ruta,
    objetivo,
    profundidad,
    modo,
    formato_reporte
FROM expedientes
WHERE expediente_id = 2
  AND organizacion_id = 2
ORDER BY expediente_id ASC
LIMIT 1
SQL;

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';
    $selectExpediente = $pdo->prepare($selectExpedienteSql);
    $selectExpediente->execute();
    $expediente = $selectExpediente->fetch() ?: null;
} catch (RuntimeException $exception) {
    $connectionError = $exception->getMessage();
} catch (PDOException $exception) {
    error_log('[PREVERIX] Error al consultar el expediente: ' . $exception->getMessage());
    $connectionError = 'No fue posible conectar con la base de datos. Revisa la configuración local y el servicio MySQL.';
}

if ($pdo instanceof PDO && $expediente !== null) {
    try {
        $indicatorSummary = ExpeditionIndicators::fetch(
            $pdo,
            (int) $expediente['expediente_id'],
            (int) $expediente['organizacion_id']
        );
    } catch (PDOException $exception) {
        error_log('[PREVERIX] Error al consultar indicadores reales del expediente: ' . $exception->getMessage());
        $indicatorError = 'No fue posible consultar los indicadores de evidencia real. Revisa el registro técnico.';
    }
}

$formValues = [];
if ($expediente !== null) {
    foreach ($fieldNames as $fieldName) {
        $formValues[$fieldName] = (string) $expediente[$fieldName];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO && $expediente !== null) {
    $postedToken = $_POST['csrf_token'] ?? null;
    if (
        !is_string($postedToken)
        || !hash_equals((string) $_SESSION['csrf_token'], $postedToken)
    ) {
        $formError = 'La sesión del formulario venció. Recarga la página antes de guardar.';
    }

    foreach ($fieldNames as $fieldName) {
        $postedValue = $_POST[$fieldName] ?? '';
        $formValues[$fieldName] = is_string($postedValue) ? trim($postedValue) : '';
    }

    foreach (['cliente', 'pais', 'oferta', 'objetivo', 'ruta', 'profundidad', 'modo', 'formato_reporte'] as $requiredField) {
        if ($formValues[$requiredField] === '') {
            $fieldErrors[$requiredField] = 'Este campo es obligatorio.';
        }
    }

    $lengthLimits = [
        'cliente' => 255,
        'pais' => 100,
        'ruta' => 3,
        'profundidad' => 100,
        'modo' => 100,
        'formato_reporte' => 50,
    ];

    foreach ($lengthLimits as $fieldName => $maximumLength) {
        $characterCount = preg_match_all('/./us', $formValues[$fieldName]);
        if ($characterCount === false) {
            $fieldErrors[$fieldName] = 'El texto debe tener una codificación válida.';
        } elseif ($characterCount > $maximumLength) {
            $fieldErrors[$fieldName] = 'El máximo permitido es ' . $maximumLength . ' caracteres.';
        }
    }

    if (!in_array($formValues['ruta'], ['R00', 'R01'], true)) {
        $fieldErrors['ruta'] = 'Selecciona una ruta permitida: R00 o R01.';
    }

    if (!in_array($formValues['profundidad'], ['Estándar', 'Ampliada'], true)) {
        $fieldErrors['profundidad'] = 'Selecciona Estándar o Ampliada.';
    }

    if (!in_array($formValues['modo'], ['Desde cero', 'Continuidad'], true)) {
        $fieldErrors['modo'] = 'Selecciona Desde cero o Continuidad.';
    }

    if ($formError === null && $fieldErrors === []) {
        try {
            PublicDemoGuard::assertDemoScope($pdo, 2, 2);
            $pdo->beginTransaction();

            $lockExpediente = $pdo->prepare(
                'SELECT expediente_id, cliente, pais, oferta, ruta, objetivo, profundidad, modo, formato_reporte
                 FROM expedientes
                 WHERE expediente_id = :expediente_id
                 FOR UPDATE'
            );
            $lockExpediente->execute([
                ':expediente_id' => (int) $expediente['expediente_id'],
            ]);
            $currentExpediente = $lockExpediente->fetch();

            if ($currentExpediente === false) {
                $pdo->rollBack();
                $formError = 'El expediente ya no está disponible. No se guardaron cambios.';
            } else {
                $updateExpediente = $pdo->prepare(
                    'UPDATE expedientes
                     SET cliente = :cliente,
                         pais = :pais,
                         oferta = :oferta,
                         ruta = :ruta,
                         objetivo = :objetivo,
                         profundidad = :profundidad,
                         modo = :modo,
                         formato_reporte = :formato_reporte
                     WHERE expediente_id = :expediente_id'
                );

                $updateExpediente->execute([
                    ':cliente' => $formValues['cliente'],
                    ':pais' => $formValues['pais'],
                    ':oferta' => $formValues['oferta'],
                    ':ruta' => $formValues['ruta'],
                    ':objetivo' => $formValues['objetivo'],
                    ':profundidad' => $formValues['profundidad'],
                    ':modo' => $formValues['modo'],
                    ':formato_reporte' => $formValues['formato_reporte'],
                    ':expediente_id' => (int) $currentExpediente['expediente_id'],
                ]);

                $decisionFields = ['profundidad', 'modo', 'formato_reporte'];
                $insertHistory = $pdo->prepare(
                    'INSERT INTO historial_decisiones_expediente
                        (expediente_id, decision, valor_anterior, valor_nuevo, fecha_cambio)
                     VALUES
                        (:expediente_id, :decision, :valor_anterior, :valor_nuevo, CURRENT_TIMESTAMP)'
                );

                foreach ($decisionFields as $decisionField) {
                    if ((string) $currentExpediente[$decisionField] !== $formValues[$decisionField]) {
                        $insertHistory->execute([
                            ':expediente_id' => (int) $currentExpediente['expediente_id'],
                            ':decision' => $decisionField,
                            ':valor_anterior' => (string) $currentExpediente[$decisionField],
                            ':valor_nuevo' => $formValues[$decisionField],
                        ]);
                    }
                }

                $refreshExpediente = $pdo->prepare(
                    'SELECT
                        expediente_id,
                        cliente,
                        pais,
                        oferta,
                        ruta,
                        objetivo,
                        profundidad,
                        modo,
                        formato_reporte
                     FROM expedientes
                     WHERE expediente_id = :expediente_id'
                );
                $refreshExpediente->execute([
                    ':expediente_id' => (int) $currentExpediente['expediente_id'],
                ]);
                $updatedExpediente = $refreshExpediente->fetch();

                if ($updatedExpediente === false) {
                    $pdo->rollBack();
                    $formError = 'El expediente no pudo volver a consultarse. No se guardaron cambios.';
                } else {
                    $pdo->commit();
                    $successMessage = 'Los datos del expediente se guardaron correctamente.';
                    $expediente = $updatedExpediente;
                    foreach ($fieldNames as $fieldName) {
                        $formValues[$fieldName] = (string) $expediente[$fieldName];
                    }
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PREVERIX] Error al guardar el expediente: ' . $exception->getMessage());
            $formError = 'No se pudieron guardar los cambios. La transacción fue revertida; revisa los datos y vuelve a intentarlo.';
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">P1 · REGISTRO COMERCIAL</div>
        <h1>Ficha del expediente</h1>
        <p>Consulta y actualiza la información base del caso PREVERIX.</p>
    </div>
    <?php if ($expediente !== null): ?>
        <div class="record-chip">
            <span class="record-chip-label">EXPEDIENTE</span>
            <strong>#<?= e((int) $expediente['expediente_id']) ?></strong>
        </div>
    <?php endif; ?>
</section>

<?php if ($successMessage !== null): ?>
    <div class="notice notice-success" role="status">
        <span class="notice-icon" aria-hidden="true">✓</span>
        <span><?= e($successMessage) ?></span>
    </div>
<?php endif; ?>

<?php if ($formError !== null): ?>
    <div class="notice notice-error" role="alert">
        <span class="notice-icon" aria-hidden="true">!</span>
        <span><?= e($formError) ?></span>
    </div>
<?php endif; ?>

<?php if ($connectionError !== null): ?>
    <section class="empty-state" role="alert">
        <div class="empty-icon" aria-hidden="true">!</div>
        <h2>No se pudo cargar el expediente</h2>
        <p><?= e($connectionError) ?></p>
        <p class="muted">PREVERIX no muestra datos de ejemplo como sustituto de los registros reales.</p>
    </section>
<?php elseif ($expediente === null): ?>
    <section class="empty-state" role="status">
        <div class="empty-icon" aria-hidden="true">—</div>
        <h2>No hay expedientes registrados</h2>
        <p>No se creó ni se completó un expediente automáticamente. Verifica los datos existentes en la base.</p>
    </section>
<?php else: ?>
    <?php if ($indicatorError !== null): ?>
        <div class="notice notice-error" role="alert">
            <span class="notice-icon" aria-hidden="true">!</span>
            <span><?= e($indicatorError) ?></span>
        </div>
    <?php elseif ($indicatorSummary !== null): ?>
        <section class="summary-row summary-row-indicators" aria-label="Indicadores reales del expediente">
            <article class="summary-card">
                <span class="summary-label">AFIRMACIONES REALES ACTIVAS</span>
                <strong><?= e($indicatorSummary['afirmaciones']) ?></strong>
                <p><?= $indicatorSummary['afirmaciones'] === 0 ? 'Sin afirmaciones activas con fuente real.' : 'Vinculadas al expediente y respaldadas por fuentes reales.' ?></p>
            </article>
            <article class="summary-card">
                <span class="summary-label">CARGOS REALES DE LA ORGANIZACIÓN</span>
                <strong><?= e($indicatorSummary['cargos']) ?></strong>
                <p><?= $indicatorSummary['cargos'] === 0 ? 'Sin cargos reales relacionados mediante evidencia o vínculo.' : 'Cargos reales con evidencia activa o vínculo de la organización.' ?></p>
            </article>
            <article class="summary-card">
                <span class="summary-label">PERSONAS REALES DE LA ORGANIZACIÓN</span>
                <strong><?= e($indicatorSummary['personas']) ?></strong>
                <p><?= $indicatorSummary['personas'] === 0 ? 'Sin personas reales relacionadas mediante evidencia o vínculo.' : 'Personas reales con evidencia activa o vínculo de la organización.' ?></p>
            </article>
            <article class="summary-card">
                <span class="summary-label">VÍNCULOS REALES DE LA ORGANIZACIÓN</span>
                <strong><?= e($indicatorSummary['vinculos']) ?></strong>
                <p><?= $indicatorSummary['vinculos'] === 0 ? 'Sin vínculos reales registrados para la organización.' : 'Vínculos reales registrados para la organización.' ?></p>
            </article>
        </section>
    <?php endif; ?>

    <div class="summary-row">
        <section class="summary-card summary-card-route">
            <div class="summary-card-top">
                <span class="summary-label">RUTA SELECCIONADA</span>
                <span class="route-pill"><?= e($formValues['ruta']) ?></span>
            </div>
            <strong><?= $formValues['ruta'] === 'R00' ? 'Conocer la organización' : 'Conseguir mi primera cotización' ?></strong>
            <p>El hito seleccionado es un objetivo del expediente, no una confirmación de avance.</p>
        </section>
        <section class="summary-card summary-card-note">
            <span class="summary-label">NOTA SOBRE R01</span>
            <strong>La ruta no acredita una RFQ</strong>
            <p>Elegir R01 no significa que se haya recibido una solicitud de cotización. Esa recepción requiere evidencia oficial registrada por separado.</p>
        </section>
    </div>

    <div class="content-grid">
        <section class="form-card">
            <div class="card-heading">
                <div>
                    <span class="eyebrow">DATOS DEL CASO</span>
                    <h2>Información del expediente</h2>
                </div>
                <span class="read-write-badge"><span aria-hidden="true"></span> Editable</span>
            </div>

            <p class="form-intro">Estos datos describen el expediente y permanecen separados de las afirmaciones, evidencias y vínculos.</p>

            <?php if ($fieldErrors !== []): ?>
                <div class="notice notice-error field-summary" role="alert">
                    <strong>Revisa los campos señalados.</strong>
                    <span>Los datos no se guardaron.</span>
                </div>
            <?php endif; ?>

            <form method="post" action="index.php" class="expediente-form">
                <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">

                <div class="form-section">
                    <div class="section-title">
                        <span class="section-number">01</span>
                        <div>
                            <h3>Organización y oferta</h3>
                            <p>Información principal del caso comercial.</p>
                        </div>
                    </div>

                    <div class="field-grid">
                        <div class="field-group">
                            <label for="cliente">Cliente objetivo <span class="required-mark">*</span></label>
                            <input id="cliente" name="cliente" type="text" maxlength="255" required
                                   value="<?= e($formValues['cliente']) ?>"
                                   aria-invalid="<?= isset($fieldErrors['cliente']) ? 'true' : 'false' ?>">
                            <?php if (isset($fieldErrors['cliente'])): ?>
                                <span class="field-error"><?= e($fieldErrors['cliente']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="field-group">
                            <label for="pais">País <span class="required-mark">*</span></label>
                            <input id="pais" name="pais" type="text" maxlength="100" required
                                   value="<?= e($formValues['pais']) ?>"
                                   aria-invalid="<?= isset($fieldErrors['pais']) ? 'true' : 'false' ?>">
                            <?php if (isset($fieldErrors['pais'])): ?>
                                <span class="field-error"><?= e($fieldErrors['pais']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="field-group field-span">
                            <label for="oferta">Oferta <span class="required-mark">*</span></label>
                            <textarea id="oferta" name="oferta" rows="3" required
                                      aria-invalid="<?= isset($fieldErrors['oferta']) ? 'true' : 'false' ?>"><?= e($formValues['oferta']) ?></textarea>
                            <?php if (isset($fieldErrors['oferta'])): ?>
                                <span class="field-error"><?= e($fieldErrors['oferta']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="field-group field-span">
                            <label for="objetivo">Objetivo comercial <span class="required-mark">*</span></label>
                            <textarea id="objetivo" name="objetivo" rows="3" required
                                      aria-invalid="<?= isset($fieldErrors['objetivo']) ? 'true' : 'false' ?>"><?= e($formValues['objetivo']) ?></textarea>
                            <?php if (isset($fieldErrors['objetivo'])): ?>
                                <span class="field-error"><?= e($fieldErrors['objetivo']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-title">
                        <span class="section-number">02</span>
                        <div>
                            <h3>Ruta comercial</h3>
                            <p>R00 y R01 se gestionan como hitos independientes.</p>
                        </div>
                    </div>

                    <fieldset class="route-options" aria-describedby="route-note">
                        <legend class="visually-hidden">Selecciona la ruta del expediente</legend>
                        <label class="route-option <?= $formValues['ruta'] === 'R00' ? 'is-selected' : '' ?>">
                            <input type="radio" name="ruta" value="R00" required
                                   <?= $formValues['ruta'] === 'R00' ? 'checked' : '' ?>>
                            <span class="route-option-content">
                                <span class="route-code">R00</span>
                                <strong>Conocer la organización</strong>
                                <small>Identificar un cargo o canal pertinente con evidencia.</small>
                            </span>
                            <span class="radio-indicator" aria-hidden="true"></span>
                        </label>
                        <label class="route-option <?= $formValues['ruta'] === 'R01' ? 'is-selected' : '' ?>">
                            <input type="radio" name="ruta" value="R01" required
                                   <?= $formValues['ruta'] === 'R01' ? 'checked' : '' ?>>
                            <span class="route-option-content">
                                <span class="route-code">R01</span>
                                <strong>Conseguir mi primera cotización</strong>
                                <small>Objetivo: recibir una RFQ por vía oficial.</small>
                            </span>
                            <span class="radio-indicator" aria-hidden="true"></span>
                        </label>
                    </fieldset>
                    <?php if (isset($fieldErrors['ruta'])): ?>
                        <span class="field-error"><?= e($fieldErrors['ruta']) ?></span>
                    <?php endif; ?>
                    <p class="route-disclaimer" id="route-note" aria-live="polite">
                        R01 es una ruta objetivo. Seleccionarla no registra ni confirma que se haya recibido una RFQ.
                    </p>
                </div>

                <div class="form-section">
                    <div class="section-title">
                        <span class="section-number">03</span>
                        <div>
                            <h3>Decisiones del D0</h3>
                            <p>Los cambios de profundidad, modo o formato se guardan en el historial del expediente.</p>
                        </div>
                    </div>

                    <div class="field-grid field-grid-three">
                        <div class="field-group">
                            <label for="profundidad">Profundidad <span class="required-mark">*</span></label>
                            <select id="profundidad" name="profundidad" required
                                    aria-invalid="<?= isset($fieldErrors['profundidad']) ? 'true' : 'false' ?>">
                                <option value="Estándar" <?= $formValues['profundidad'] === 'Estándar' ? 'selected' : '' ?>>Estándar</option>
                                <option value="Ampliada" <?= $formValues['profundidad'] === 'Ampliada' ? 'selected' : '' ?>>Ampliada</option>
                            </select>
                            <?php if (isset($fieldErrors['profundidad'])): ?>
                                <span class="field-error"><?= e($fieldErrors['profundidad']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="field-group">
                            <label for="modo">Modo <span class="required-mark">*</span></label>
                            <select id="modo" name="modo" required
                                    aria-invalid="<?= isset($fieldErrors['modo']) ? 'true' : 'false' ?>">
                                <option value="Desde cero" <?= $formValues['modo'] === 'Desde cero' ? 'selected' : '' ?>>Desde cero</option>
                                <option value="Continuidad" <?= $formValues['modo'] === 'Continuidad' ? 'selected' : '' ?>>Continuidad</option>
                            </select>
                            <?php if (isset($fieldErrors['modo'])): ?>
                                <span class="field-error"><?= e($fieldErrors['modo']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="field-group">
                            <label for="formato_reporte">Formato del reporte <span class="required-mark">*</span></label>
                            <input id="formato_reporte" name="formato_reporte" type="text" maxlength="50" required
                                   value="<?= e($formValues['formato_reporte']) ?>"
                                   aria-invalid="<?= isset($fieldErrors['formato_reporte']) ? 'true' : 'false' ?>">
                            <?php if (isset($fieldErrors['formato_reporte'])): ?>
                                <span class="field-error"><?= e($fieldErrors['formato_reporte']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <p><span class="required-mark">*</span> Campos obligatorios</p>
                    <button class="button button-primary" type="submit">
                        <span aria-hidden="true">↻</span>
                        <span data-submit-label>Guardar cambios</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="side-summary" aria-label="Resumen del expediente">
            <section class="side-card">
                <div class="side-card-icon" aria-hidden="true">i</div>
                <h2>Ficha, no afirmación</h2>
                <p>La información de esta pantalla describe el expediente. Los hechos sobre la organización, cargos o personas deben registrarse aparte con su fuente y estado de evidencia.</p>
            </section>
            <section class="side-card side-card-accent">
                <span class="summary-label">HITOS INDEPENDIENTES</span>
                <div class="milestone">
                    <span class="milestone-code">R00</span>
                    <span>Conocer la organización</span>
                </div>
                <div class="milestone">
                    <span class="milestone-code">R01</span>
                    <span>Recibir una primera cotización oficial</span>
                </div>
                <p class="side-footnote">Alcanzar R00 no implica que R01 se haya conseguido.</p>
            </section>
            <section class="side-card side-card-neutral">
                <span class="summary-label">TRAZABILIDAD</span>
                <p>El expediente mantiene sus decisiones de configuración en un historial separado del historial de versiones de afirmaciones.</p>
            </section>
        </aside>
    </div>
<?php endif; ?>
<?php
require dirname(__DIR__) . '/includes/footer.php';
