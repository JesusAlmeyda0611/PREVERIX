<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/A2Simulation.php';

$pageTitle = 'Simulación A2';
$activePage = 'simulacion-a2';
$matrix = null;
$pageError = null;

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';
    $matrixQuery = $pdo->prepare(
        'SELECT
            celda.celda_matriz_id,
            celda.familia,
            celda.nivel,
            celda.aplicable
         FROM celdas_matriz AS celda
         INNER JOIN expedientes AS expediente
            ON expediente.expediente_id = celda.expediente_id
         INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = expediente.organizacion_id
         WHERE organizacion.identificador_visible = :organizacion
           AND organizacion.es_simulada = 1
           AND expediente.cliente = :cliente
         ORDER BY celda.familia, celda.nivel'
    );
    $matrixQuery->execute([
        ':organizacion' => 'DEMO-ORG-DIA4',
        ':cliente' => 'PREVERIX - DEMO A2',
    ]);
    $matrix = A2Simulation::fullCoverage($matrixQuery->fetchAll());
} catch (PDOException $exception) {
    http_response_code(503);
    error_log('[PREVERIX] Error al cargar la matriz DEMO A2: ' . $exception->getMessage());
    $pageError = 'No fue posible consultar la matriz DEMO. Verifica la conexión local con MariaDB.';
} catch (RuntimeException $exception) {
    http_response_code(500);
    $pageError = $exception->getMessage();
}

$coverageClasses = [
    'Con evidencia del cliente' => 'coverage-confirmed',
];
$families = [];
$levels = [];
$cellsByCombination = [];
if ($matrix !== null) {
    foreach ($matrix['celdas'] as $cell) {
        $families[(string) $cell['familia']] = true;
        $levels[(string) $cell['nivel']] = true;
        $cellsByCombination[(string) $cell['familia'] . "\0" . (string) $cell['nivel']] = $cell;
    }
    $families = array_keys($families);
    $levels = array_keys($levels);
}

require dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="eyebrow">DÍA 5 · A2 · ESCENARIO DE PRUEBA</span>
        <h1>Simulación de cobertura completa</h1>
        <p>Vista sintética aislada para comprobar la clasificación y el cierre del auditor.</p>
    </div>
    <span class="simulation-badge"><?= e(A2Simulation::LABEL) ?></span>
</section>

<?php if ($pageError !== null): ?>
    <section class="empty-state" role="alert">
        <h2>No se pudo mostrar la simulación</h2>
        <p><?= e($pageError) ?></p>
    </section>
<?php elseif ($matrix !== null): ?>
    <div class="auditor-notice auditor-notice-warning" role="note">
        <strong>Escenario sintético, no evidencia real.</strong>
        <p>La estructura familia × nivel procede del expediente DEMO A2; los cargos y afirmaciones usados para simular cobertura se generan en memoria. No provienen de fuentes del cliente, no se guardan en la base de datos y no alteran la clasificación de ningún expediente.</p>
    </div>

    <section class="auditor-map-section">
        <div class="card-heading">
            <div>
                <h2><?= e($matrix['etiqueta']) ?></h2>
                <p>Nueve celdas cubiertas únicamente dentro de este escenario de demostración.</p>
            </div>
            <span class="auditor-result-label">9 de 9 · solo memoria</span>
        </div>

        <?php if ($matrix['mensaje_cierre'] !== null): ?>
            <div class="auditor-notice auditor-notice-closure" role="status">
                <?= e((string) $matrix['mensaje_cierre']) ?>
            </div>
        <?php endif; ?>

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
                                <td>
                                    <div class="auditor-cell <?= e($coverageClasses[$cell['estado_cobertura']]) ?>">
                                        <span class="auditor-cell-state"><?= e($cell['estado_cobertura']) ?></span>
                                        <span class="auditor-cell-count">1 cargo sintético · 1 afirmación sintética</span>
                                        <span class="simulation-badge">No persistido</span>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="auditor-toolbar form-card">
        <p>Para ver la transición persistida con las validaciones vigentes, registra una afirmación DEMO desde P4 y vuelve al auditor del expediente «PREVERIX - DEMO A2».</p>
        <div class="form-actions">
            <a class="button button-secondary" href="index.php?page=auditoria">Abrir auditor de expedientes</a>
            <a class="button button-primary" href="index.php?page=afirmaciones">Registrar por P4</a>
        </div>
    </section>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
