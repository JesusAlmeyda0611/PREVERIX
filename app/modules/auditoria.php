<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/AuditorVacios.php';

$pageTitle = 'Auditor de vacíos y mapa';
$pdo = null;
$expeditions = [];
$report = null;
$selectedExpedition = null;
$selectedCell = null;
$pageError = null;
$selectedExpeditionId = null;

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';
    $expeditionsQuery = $pdo->query(
        'SELECT
            expediente.expediente_id,
            expediente.cliente,
            expediente.ruta,
            expediente.organizacion_id,
            organizacion.es_simulada
         FROM expedientes AS expediente
         INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = expediente.organizacion_id
         ORDER BY organizacion.es_simulada, expediente.expediente_id'
    );
    $expeditions = $expeditionsQuery->fetchAll();

    if ($expeditions === []) {
        $pageError = 'No hay expedientes disponibles para auditar.';
    } else {
        $rawExpeditionId = $_GET['expediente_id'] ?? null;
        if ($rawExpeditionId === null) {
            $selectedExpeditionId = (int) $expeditions[0]['expediente_id'];
        } elseif (is_string($rawExpeditionId)) {
            $validatedExpeditionId = filter_var(
                $rawExpeditionId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($validatedExpeditionId === false) {
                http_response_code(400);
                $pageError = 'Selecciona un expediente válido.';
            } else {
                $selectedExpeditionId = (int) $validatedExpeditionId;
            }
        } else {
            http_response_code(400);
            $pageError = 'Selecciona un expediente válido.';
        }

        if ($pageError === null) {
            foreach ($expeditions as $expedition) {
                if ((int) $expedition['expediente_id'] === $selectedExpeditionId) {
                    $selectedExpedition = $expedition;
                    break;
                }
            }

            if ($selectedExpedition === null) {
                http_response_code(404);
                $pageError = 'El expediente seleccionado no existe.';
            } else {
                $report = AuditorVacios::audit($pdo, $selectedExpeditionId);
                $rawCellId = $_GET['celda_matriz_id'] ?? null;
                if ($rawCellId !== null) {
                    $validatedCellId = is_string($rawCellId)
                        ? filter_var($rawCellId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                        : false;
                    if ($validatedCellId === false) {
                        http_response_code(400);
                        $pageError = 'Selecciona una celda válida.';
                    } else {
                        foreach ($report['celdas'] as $cell) {
                            if ($cell['celda_matriz_id'] === (int) $validatedCellId) {
                                $selectedCell = $cell;
                                break;
                            }
                        }
                        if ($selectedCell === null) {
                            http_response_code(404);
                            $pageError = 'La celda seleccionada no pertenece a este expediente.';
                        }
                    }
                }
            }
        }
    }
} catch (PDOException $exception) {
    http_response_code(503);
    error_log('PREVERIX auditor: error de acceso a datos: ' . $exception->getMessage());
    $pageError = 'No fue posible consultar el expediente. Verifica la conexión local a la base de datos.';
} catch (RuntimeException $exception) {
    http_response_code(500);
    $pageError = $exception->getMessage();
}

$families = [];
$levels = [];
$cellsByCombination = [];
if ($report !== null) {
    foreach ($report['celdas'] as $cell) {
        $families[(string) $cell['familia']] = true;
        $levels[(string) $cell['nivel']] = true;
        $cellsByCombination[(string) $cell['familia'] . "\0" . (string) $cell['nivel']] = $cell;
    }
    $families = array_keys($families);
    $levels = array_keys($levels);
}

$coverageClasses = [
    'No aplica' => 'coverage-not-applicable',
    'Sin evidencia' => 'coverage-none',
    'Solo sugerida' => 'coverage-suggested',
    'Evidencia parcial' => 'coverage-partial',
    'Con evidencia del cliente' => 'coverage-confirmed',
];
$evidenceClasses = [
    'Confirmado por el cliente' => 'evidence-confirmed',
    'Declarado por el profesional' => 'evidence-declared',
    'Corroborado por fuentes independientes' => 'evidence-corroborated',
    'Reportado por tercero' => 'evidence-reported',
    'Sugerido por PREVERIX' => 'evidence-suggested',
    'Pendiente o en conflicto' => 'evidence-pending',
    'Validado por el usuario' => 'evidence-validated',
];

require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="eyebrow">DÍA 5 · COBERTURA DE INVESTIGACIÓN</span>
        <h1>Auditor de vacíos y mapa</h1>
        <p>Evaluación determinista de las nueve celdas, sin generar ni inferir cargos.</p>
    </div>
    <?php if ($report !== null && $report['organizacion_simulada']): ?>
        <span class="simulation-badge">SIMULADO</span>
    <?php endif; ?>
</section>

<?php if ($pageError !== null): ?>
    <section class="empty-state" role="alert">
        <h2>No se pudo mostrar la auditoría</h2>
        <p><?= e($pageError) ?></p>
    </section>
<?php elseif ($report !== null && $selectedExpedition !== null): ?>
    <section class="auditor-toolbar form-card" aria-label="Selección de expediente">
        <form method="get" action="index.php" class="auditor-expedition-form">
            <input type="hidden" name="page" value="auditoria">
            <label for="expediente_id">Expediente</label>
            <select id="expediente_id" name="expediente_id">
                <?php foreach ($expeditions as $expedition): ?>
                    <option
                        value="<?= e((int) $expedition['expediente_id']) ?>"
                        <?= (int) $expedition['expediente_id'] === $selectedExpeditionId ? 'selected' : '' ?>
                    >
                        <?= (int) $expedition['es_simulada'] === 1 ? '[SIMULADO] ' : '[REAL] ' ?>
                        <?= e((string) $expedition['cliente']) ?> · <?= e((string) $expedition['ruta']) ?>
                        · #<?= e((int) $expedition['expediente_id']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="button button-primary" type="submit">Consultar matriz</button>
        </form>
        <p class="auditor-scope-note">
            La consulta se limita a la organización del expediente seleccionado.
            Los registros simulados nunca cubren una matriz real y conservan la etiqueta «Simulado».
        </p>
    </section>

    <?php if ($report['resultado_parcial']): ?>
        <div class="auditor-notice auditor-notice-warning" role="status">
            <strong>Resultado parcial</strong>
            <p><?= e((string) $report['causa_parcial']) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($report['mensaje_cierre'] !== null): ?>
        <div class="auditor-notice auditor-notice-closure" role="status">
            <?= e((string) $report['mensaje_cierre']) ?>
        </div>
    <?php endif; ?>

    <section class="auditor-map-section">
        <div class="card-heading">
            <div>
                <h2>Mapa familia × nivel</h2>
                <p><?= e((string) $selectedExpedition['cliente']) ?> · ruta <?= e((string) $selectedExpedition['ruta']) ?></p>
            </div>
            <span class="auditor-result-label">
                <?= $report['resultado_completo'] ? 'Matriz evaluada' : 'Resultado parcial' ?>
            </span>
        </div>

        <div class="auditor-legend" aria-label="Leyenda de cobertura">
            <?php foreach (array_keys($coverageClasses) as $coverage): ?>
                <span class="auditor-legend-item">
                    <span class="coverage-dot <?= e($coverageClasses[$coverage]) ?>" aria-hidden="true"></span>
                    <?= e($coverage) ?>
                </span>
            <?php endforeach; ?>
        </div>

        <div class="auditor-matrix-scroll">
            <table class="auditor-matrix">
                <thead>
                    <tr>
                        <th scope="col">Familia funcional</th>
                        <?php foreach ($levels as $level): ?>
                            <th scope="col"><?= e($level) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($families as $family): ?>
                        <tr>
                            <th scope="row"><?= e($family) ?></th>
                            <?php foreach ($levels as $level): ?>
                                <?php $cell = $cellsByCombination[$family . "\0" . $level]; ?>
                                <?php
                                $coverageClass = $coverageClasses[$cell['estado_cobertura']];
                                $cellUrl = 'index.php?page=auditoria&expediente_id='
                                    . rawurlencode((string) $selectedExpeditionId)
                                    . '&celda_matriz_id='
                                    . rawurlencode((string) $cell['celda_matriz_id'])
                                    . '#detalle-celda';
                                ?>
                                <td>
                                    <a
                                        class="auditor-cell <?= e($coverageClass) ?><?= $selectedCell !== null && $selectedCell['celda_matriz_id'] === $cell['celda_matriz_id'] ? ' is-selected' : '' ?>"
                                        href="<?= e($cellUrl) ?>"
                                        aria-label="<?= e($family . ', ' . $level . ': ' . $cell['estado_cobertura']) ?>"
                                    >
                                        <span class="auditor-cell-state"><?= e($cell['estado_cobertura']) ?></span>
                                        <span class="auditor-cell-count">
                                            <?= e($cell['cantidad_cargos']) ?> cargos ·
                                            <?= e($cell['cantidad_afirmaciones']) ?> afirmaciones
                                        </span>
                                        <?php if ($cell['cargos'] !== [] && $report['organizacion_simulada']): ?>
                                            <span class="simulation-badge">Simulado</span>
                                        <?php endif; ?>
                                    </a>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($report['vacios'] !== []): ?>
        <section class="auditor-gaps form-card">
            <div class="card-heading">
                <div>
                    <h2>Vacíos observados</h2>
                    <p>Las tareas son propuestas de investigación; no se ejecutan desde esta pantalla.</p>
                </div>
                <span class="record-chip"><?= e(count($report['vacios'])) ?> celdas</span>
            </div>
            <div class="auditor-gap-list">
                <?php foreach ($report['celdas'] as $cell): ?>
                    <?php if ($cell['motivo_vacio'] === null): ?>
                        <?php continue; ?>
                    <?php endif; ?>
                    <article class="auditor-gap">
                        <div class="auditor-gap-heading">
                            <h3><?= e((string) $cell['familia']) ?> · <?= e((string) $cell['nivel']) ?></h3>
                            <span class="coverage-dot <?= e($coverageClasses[$cell['estado_cobertura']]) ?>">
                                <?= e($cell['estado_cobertura']) ?>
                            </span>
                        </div>
                        <p><strong>Motivo:</strong> <?= e((string) $cell['motivo_vacio']) ?></p>
                        <p><strong>Tarea correctiva:</strong> <?= e((string) $cell['tarea_correctiva']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($selectedCell !== null): ?>
        <section class="auditor-cell-detail form-card" id="detalle-celda">
            <div class="card-heading">
                <div>
                    <span class="eyebrow">EVIDENCIA DE LA CELDA</span>
                    <h2><?= e((string) $selectedCell['familia']) ?> · <?= e((string) $selectedCell['nivel']) ?></h2>
                </div>
                <a class="button button-secondary" href="index.php?page=auditoria&amp;expediente_id=<?= e($selectedExpeditionId) ?>">
                    Volver al mapa
                </a>
            </div>

            <?php if ($selectedCell['cargos'] === []): ?>
                <div class="evidence-empty">
                    <strong>No hay cargos con evidencia vigente asociados a esta celda.</strong>
                    <p>Las afirmaciones históricas, no asociadas a un cargo o de otra naturaleza no se muestran como cobertura.</p>
                </div>
            <?php else: ?>
                <div class="auditor-cargo-list">
                    <?php foreach ($selectedCell['cargos'] as $cargo): ?>
                        <article class="auditor-cargo">
                            <div class="auditor-cargo-heading">
                                <h3><?= e((string) $cargo['titulo_original']) ?></h3>
                                <?php if ($cargo['es_simulado']): ?>
                                    <span class="simulation-badge">Simulado</span>
                                <?php endif; ?>
                            </div>
                            <p>
                                <?= $cargo['identificador_visible'] !== null
                                    ? e((string) $cargo['identificador_visible'])
                                    : 'Cargo real' ?>
                                · <?= e(count($cargo['afirmaciones'])) ?> afirmaciones no históricas
                            </p>
                            <ul class="auditor-claim-list">
                                <?php foreach ($cargo['afirmaciones'] as $claim): ?>
                                    <?php $evidenceClass = $evidenceClasses[$claim['estado_evidencia']] ?? 'evidence-unknown'; ?>
                                    <li>
                                        <span><?= e($claim['atributo']) ?>: <?= e($claim['valor']) ?></span>
                                        <span class="status-badge <?= e($evidenceClass) ?>"><?= e($claim['estado_evidencia']) ?></span>
                                        <span class="status-badge"><?= e($claim['estado_vigencia']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <a
                                class="button button-secondary"
                                href="index.php?page=evidencias&amp;tipo=cargo&amp;id=<?= e($cargo['cargo_id']) ?>&amp;organizacion_id=<?= e($selectedExpedition['organizacion_id']) ?>"
                            >
                                Abrir evidencia en P3
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
