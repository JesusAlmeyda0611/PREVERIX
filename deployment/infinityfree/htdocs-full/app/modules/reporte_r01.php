<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/AuditorVacios.php';

$pageTitle = 'Reporte estratégico R01';
$activePage = 'reporte-r01';
$pdo = null;
$planRow = null;
$plan = null;
$context = null;
$savedActions = [];
$pageError = null;
$planId = filter_var(
    $_GET['plan_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!is_int($planId)) {
    http_response_code(400);
    $pageError = 'Selecciona un plan R01 aceptado válido.';
} else {
    try {
        $pdo = require dirname(__DIR__) . '/config/database.php';
        $planQuery = $pdo->prepare(
            'SELECT
                plan.plan_r01_id,
                plan.expediente_id,
                plan.plan_json,
                plan.contexto_json,
                plan.fecha_aceptacion
             FROM planes_r01 AS plan
             WHERE plan.plan_r01_id = :plan_r01_id
             LIMIT 1'
        );
        $planQuery->execute([':plan_r01_id' => $planId]);
        $planRow = $planQuery->fetch();
        if ($planRow === false) {
            http_response_code(404);
            $pageError = 'El plan aceptado no está disponible.';
        } else {
            $plan = json_decode((string) $planRow['plan_json'], true, 64, JSON_THROW_ON_ERROR);
            $context = json_decode((string) $planRow['contexto_json'], true, 64, JSON_THROW_ON_ERROR);
            if (
                !is_array($plan)
                || !is_array($context)
                || !is_array($plan['plan_r01'] ?? null)
                || !is_array($context['expediente'] ?? null)
                || !is_array($context['celdas'] ?? null)
                || !is_array($context['referencias'] ?? null)
            ) {
                throw new RuntimeException('El plan guardado no contiene una fotografía de reporte válida.');
            }
            foreach ($plan['plan_r01'] as $step) {
                if (!is_array($step) || !is_array($step['afirmaciones_citadas'] ?? null)) {
                    throw new RuntimeException('El plan guardado contiene un paso o cita inválidos.');
                }
                foreach ($step['afirmaciones_citadas'] as $citation) {
                    if (!is_string($citation) || !isset($context['referencias'][$citation])) {
                        throw new RuntimeException('Una cita del plan no existe en la fotografía aceptada.');
                    }
                }
            }

            $actionsQuery = $pdo->prepare(
                'SELECT accion_id, descripcion_paso, canal, estado
                 FROM acciones
                 WHERE plan_r01_id = :plan_r01_id
                   AND expediente_id = :expediente_id
                 ORDER BY accion_id'
            );
            $actionsQuery->execute([
                ':plan_r01_id' => $planId,
                ':expediente_id' => (int) $planRow['expediente_id'],
            ]);
            $savedActions = $actionsQuery->fetchAll();
            if (
                count($savedActions) !== count($plan['plan_r01'] ?? [])
                || array_filter(
                    $savedActions,
                    static fn (array $action): bool => $action['estado'] !== 'Pendiente'
                ) !== []
            ) {
                throw new RuntimeException('Las acciones guardadas no coinciden con el plan aceptado.');
            }
            foreach ($plan['plan_r01'] as $index => $step) {
                if ($savedActions[$index]['descripcion_paso'] !== $step['accion']) {
                    throw new RuntimeException('La descripción de una acción no coincide con el plan aceptado.');
                }
            }
        }
    } catch (PDOException $exception) {
        error_log('[PREVERIX] Error al consultar el reporte R01: ' . $exception->getMessage());
        http_response_code(503);
        $pageError = 'No fue posible consultar el reporte. Verifica la conexión y la migración R01.';
    } catch (JsonException | RuntimeException $exception) {
        error_log('[PREVERIX] Error al cargar la fotografía del reporte R01: ' . $exception->getMessage());
        http_response_code(500);
        $pageError = 'El reporte guardado no pudo validarse.';
    }
}

$coverageClasses = [
    'No aplica' => 'coverage-not-applicable',
    'Sin evidencia' => 'coverage-none',
    'Solo sugerida' => 'coverage-suggested',
    'Evidencia parcial' => 'coverage-partial',
    'Con evidencia del cliente' => 'coverage-confirmed',
];
$families = [];
$levels = [];
$cellsByCombination = [];
$gaps = [];
if (is_array($context) && is_array($context['celdas'] ?? null)) {
    foreach ($context['celdas'] as $cell) {
        $families[(string) $cell['familia']] = true;
        $levels[(string) $cell['nivel']] = true;
        $cellsByCombination[(string) $cell['familia'] . "\0" . (string) $cell['nivel']] = $cell;
        if ($cell['motivo_vacio'] !== null) {
            $gaps[] = $cell;
        }
    }
    $families = array_keys($families);
    $levels = array_keys($levels);
}

require dirname(__DIR__) . '/includes/header.php';
?>

<?php if ($pageError !== null): ?>
    <section class="empty-state" role="alert">
        <h1>No se pudo mostrar el reporte R01</h1>
        <p><?= e($pageError) ?></p>
        <a class="button button-secondary" href="index.php?page=estratega">Volver a Importar plan</a>
    </section>
<?php elseif (is_array($plan) && is_array($context)): ?>
    <?php $case = $context['expediente']; ?>
    <div class="r01-report-controls print-hidden">
        <a class="button button-secondary" href="index.php?page=estratega&amp;expediente_id=<?= e((int) $case['expediente_id']) ?>">
            Volver al estratega
        </a>
        <a class="button button-secondary" href="report_pdf.php?plan_id=<?= e($planId) ?>">
            Descargar PDF
        </a>
        <button class="button button-primary" type="button" data-r01-print>Imprimir / Guardar como PDF</button>
    </div>

    <article class="r01-report">
        <header class="r01-report-header">
            <div>
                <span class="eyebrow">PREVERIX · REPORTE ACEPTADO</span>
                <h1>Plan estratégico R01</h1>
                <p>Plan #<?= e($planId) ?> · Aceptado <?= e((string) ($planRow['fecha_aceptacion'] ?? '')) ?></p>
            </div>
            <span class="<?= $case['simulado'] ? 'simulation-badge' : 'record-chip' ?>">
                <?= $case['simulado'] ? 'DEMO · SIMULADO' : 'REAL' ?>
            </span>
        </header>

        <section class="r01-report-case" aria-label="Ficha del expediente">
            <h2>Ficha</h2>
            <dl>
                <div><dt>Cliente</dt><dd><?= e((string) $case['cliente']) ?></dd></div>
                <div><dt>Expediente / ruta</dt><dd>#<?= e((int) $case['expediente_id']) ?> · <?= e((string) $case['ruta']) ?></dd></div>
                <div class="r01-report-wide"><dt>Oferta</dt><dd><?= e((string) $case['oferta']) ?></dd></div>
                <div class="r01-report-wide"><dt>Objetivo</dt><dd><?= e((string) $case['objetivo']) ?></dd></div>
            </dl>
        </section>

        <div class="r01-report-overview">
            <section class="r01-report-map">
                <h2>Mapa familia × nivel</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Familia</th>
                            <?php foreach ($levels as $level): ?>
                                <th><?= e($level) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($families as $family): ?>
                            <tr>
                                <th><?= e($family) ?></th>
                                <?php foreach ($levels as $level): ?>
                                    <?php $cell = $cellsByCombination[$family . "\0" . $level]; ?>
                                    <td class="<?= e($coverageClasses[$cell['estado_cobertura']] ?? 'coverage-none') ?>">
                                        <strong><?= e((string) $cell['estado_cobertura']) ?></strong>
                                        <small><?= e((int) $cell['cantidad_cargos']) ?> cargos ·
                                            <?= e((int) $cell['cantidad_afirmaciones']) ?> afirmaciones</small>
                                        <?php if ($case['simulado']): ?><small>SIMULADO</small><?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="r01-report-gaps">
                <h2>Vacíos que limitan el plan (<?= e(count($gaps)) ?>)</h2>
                <?php if ($gaps === []): ?>
                    <p><?= e(AuditorVacios::CLOSURE_MESSAGE) ?></p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($gaps as $gap): ?>
                            <li>
                                <strong><?= e((string) $gap['familia']) ?> × <?= e((string) $gap['nivel']) ?></strong>
                                <span><?= e((string) $gap['motivo_vacio']) ?></span>
                                <small><?= e((string) $gap['tarea_correctiva']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <section class="r01-report-plan">
            <h2>Plan aceptado · acciones Pendiente</h2>
            <table>
                <thead>
                    <tr>
                        <th>Paso</th>
                        <th>Acción y cargo/canal</th>
                        <th>Pertinencia</th>
                        <th>Confianza / evidencia citada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plan['plan_r01'] as $step): ?>
                        <tr>
                            <td><?= e((int) $step['paso']) ?></td>
                            <td>
                                <strong><?= e((string) $step['accion']) ?></strong>
                                <span><?= e((string) $step['cargo_o_canal']) ?>
                                    · <?= $step['es_verificacion'] ? 'Verificación' : 'Acción respaldada' ?>
                                    · <?= $step['simulado'] ? 'SIMULADO' : 'REAL' ?></span>
                            </td>
                            <td><?= e((string) $step['pertinencia']) ?></td>
                            <td>
                                <?= e((string) $step['confianza']) ?>
                                <?php foreach ($step['afirmaciones_citadas'] as $citation): ?>
                                    <?php $reference = $context['referencias'][$citation]; ?>
                                    <small>
                                        <?= e($citation) ?> · <?= e((string) $reference['atributo']) ?>
                                        · Fuente #<?= e((int) $reference['fuente_id']) ?>
                                    </small>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <footer class="r01-report-warning">
            <strong>Advertencia</strong>
            <p><?= e((string) $plan['advertencia']) ?></p>
            <span><?= e(count($savedActions)) ?> acciones aceptadas como Pendiente · no implica contacto ni recepción de RFQ.</span>
        </footer>
    </article>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
