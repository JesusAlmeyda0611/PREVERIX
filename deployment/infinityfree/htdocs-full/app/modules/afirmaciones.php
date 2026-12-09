<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/PublicAssertionPersistence.php';

$pageTitle = 'Registrar o corregir afirmaciones';
$activePage = 'afirmaciones';
$connectionError = null;
$formError = null;
$formErrors = [];
$pdo = null;
$organizations = [];
$organizationById = [];
$expedients = [];
$expedientById = [];
$sources = [];
$sourceById = [];
$cargos = [];
$cargoById = [];
$cells = [];
$cellById = [];
$activeAssertions = [];
$activeAssertionsById = [];
$selectedAssertion = null;
$flash = $_SESSION['p4_flash'] ?? null;
unset($_SESSION['p4_flash']);

$evidenceStates = [
    'Confirmado por el cliente',
    'Declarado por el profesional',
    'Corroborado por fuentes independientes',
    'Reportado por tercero',
    'Sugerido por PREVERIX',
    'Pendiente o en conflicto',
    'Validado por el usuario',
];
$evidenceClassMap = [
    'Confirmado por el cliente' => 'confirmed',
    'Declarado por el profesional' => 'declared',
    'Corroborado por fuentes independientes' => 'corroborated',
    'Reportado por tercero' => 'reported',
    'Sugerido por PREVERIX' => 'suggested',
    'Pendiente o en conflicto' => 'pending',
    'Validado por el usuario' => 'validated',
];
$vigencyStates = ['Vigente con evidencia', 'Vigencia pendiente'];
$vigencyClassMap = [
    'Vigente con evidencia' => 'current',
    'Vigencia pendiente' => 'review',
    'Histórico' => 'historical',
];
$sourceTypes = ['Simulada'];
$independenceStates = ['Independiente', 'Dependiente', 'No determinada', 'No aplica'];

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

$readPostText = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$parsePositiveId = static function ($value): ?int {
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $value = (string) $value;
    if ($value === '' || !ctype_digit($value) || $value === '0') {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($id) ? $id : null;
};
$hasValidDate = static function (string $value): bool {
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $dateErrors = DateTimeImmutable::getLastErrors();
    return $date !== false
        && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
};
$countCharacters = static function (string $value): ?int {
    $count = preg_match_all('/./us', $value);
    return $count === false ? null : $count;
};
$setFlash = static function (string $type, string $message): void {
    $_SESSION['p4_flash'] = ['type' => $type, 'message' => $message];
};
$redirect = static function (string $url): void {
    header('Location: ' . $url, true, 303);
    exit;
};

$newFormValues = [
    'sujeto' => '',
    'atributo' => '',
    'valor' => '',
    'organizacion_id' => '',
    'expediente_id' => '',
    'fuente_id' => '',
    'cargo_id' => '',
    'celda_matriz_id' => '',
    'estado_evidencia' => 'Pendiente o en conflicto',
    'estado_vigencia' => 'Vigencia pendiente',
];
$sourceFormValues = [
    'tipo_fuente' => '',
    'enlace_o_documento' => '',
    'autor' => '',
    'seccion' => '',
    'origen_fuente' => '',
    'fecha_consulta' => '',
    'fecha_dato' => '',
];
$correctionValues = [
    'valor' => '',
    'fuente_id' => '',
    'estado_evidencia' => '',
    'estado_vigencia' => '',
    'motivo_correccion' => '',
];
$newCheckedIds = [];
$correctionCheckedIds = [];
$currentDateTime = date('Y-m-d H:i:s');
$selectedMode = (($_GET['modo'] ?? '') === 'corregir') ? 'corregir' : 'registrar';

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';

    $organizationsQuery = $pdo->prepare(
            'SELECT organizacion_id, razon_social, nombre_comercial
             FROM organizaciones
             WHERE es_simulada = 1
               AND identificador_visible = :identificador
             ORDER BY organizacion_id'
    );
    $organizationsQuery->execute([':identificador' => 'DEMO-ORG-DIA4']);
    $organizations = $organizationsQuery->fetchAll();
    foreach ($organizations as $organization) {
        $organizationById[(int) $organization['organizacion_id']] = $organization;
    }

    $expedientsQuery = $pdo->prepare(
        'SELECT
            expediente.expediente_id,
            expediente.organizacion_id,
            expediente.cliente,
            organizacion.razon_social
         FROM expedientes AS expediente
         INNER JOIN organizaciones AS organizacion
            ON organizacion.organizacion_id = expediente.organizacion_id
         WHERE organizacion.es_simulada = 1
           AND organizacion.identificador_visible = :identificador
         ORDER BY expediente.expediente_id'
    );
    $expedientsQuery->execute([':identificador' => 'DEMO-ORG-DIA4']);
    $expedients = $expedientsQuery->fetchAll();
    foreach ($expedients as $expedition) {
        $expedientById[(int) $expedition['expediente_id']] = $expedition;
    }

    $sourcesQuery = $pdo->prepare(
        'SELECT
            fuente_id,
            identificador_visible,
            tipo_fuente,
            es_simulada,
            enlace_o_documento,
            autor,
            seccion,
            origen_fuente,
            fecha_consulta,
            fecha_dato
         FROM fuentes
         WHERE es_simulada = 1
           AND tipo_fuente = :tipo_fuente
         ORDER BY fuente_id'
    );
    $sourcesQuery->execute([':tipo_fuente' => 'Simulada']);
    $sources = $sourcesQuery->fetchAll();
    foreach ($sources as $source) {
        $sourceById[(int) $source['fuente_id']] = $source;
    }

    $cargosQuery = $pdo->prepare(
        'SELECT cargo_id, identificador_visible, titulo_original
         FROM cargos
         WHERE es_simulado = 1
           AND identificador_visible LIKE :identificador
         ORDER BY titulo_original, cargo_id'
    );
    $cargosQuery->execute([':identificador' => 'DEMO-%']);
    $cargos = $cargosQuery->fetchAll();
    foreach ($cargos as $cargo) {
        $cargoById[(int) $cargo['cargo_id']] = $cargo;
    }

    $cellsQuery = $pdo->prepare(
        'SELECT celda_matriz_id, expediente_id, familia, nivel
         FROM celdas_matriz
         WHERE expediente_id = :expediente_id
         ORDER BY expediente_id, familia, nivel'
    );
    $cellsQuery->execute([':expediente_id' => 2]);
    $cells = $cellsQuery->fetchAll();
    foreach ($cells as $cell) {
        $cellById[(int) $cell['celda_matriz_id']] = $cell;
    }

    $activeAssertionsQuery = $pdo->prepare(
        "SELECT
            afirmacion.afirmacion_id,
            afirmacion.organizacion_id,
            afirmacion.expediente_id,
            afirmacion.fuente_id,
            afirmacion.afirmacion_anterior_id,
            afirmacion.cargo_id,
            afirmacion.celda_matriz_id,
            afirmacion.sujeto,
            afirmacion.atributo,
            afirmacion.valor,
            afirmacion.estado_evidencia,
            afirmacion.estado_vigencia,
            afirmacion.version,
            afirmacion.fecha_creacion,
            afirmacion.motivo_correccion,
            fuente.tipo_fuente AS fuente_tipo,
            fuente.es_simulada AS fuente_es_simulada,
            fuente.identificador_visible AS fuente_identificador,
            fuente.enlace_o_documento AS fuente_documento
         FROM afirmaciones AS afirmacion
         INNER JOIN fuentes AS fuente
            ON fuente.fuente_id = afirmacion.fuente_id
         WHERE afirmacion.es_historico = 0
           AND afirmacion.estado_vigencia <> 'Histórico'
           AND afirmacion.organizacion_id = :organizacion_id
           AND afirmacion.expediente_id = :expediente_id
           AND fuente.es_simulada = 1
         ORDER BY afirmacion.afirmacion_id DESC"
    );
    $activeAssertionsQuery->execute([
        ':organizacion_id' => 2,
        ':expediente_id' => 2,
    ]);
    $activeAssertions = $activeAssertionsQuery->fetchAll();
    foreach ($activeAssertions as $assertion) {
        $activeAssertionsById[(int) $assertion['afirmacion_id']] = $assertion;
    }
} catch (PDOException $exception) {
    error_log('[PREVERIX] Error al cargar P4: ' . $exception->getMessage());
    $connectionError = 'No fue posible consultar las opciones de P4. Revisa la conexión local con MySQL.';
} catch (RuntimeException $exception) {
    $connectionError = $exception->getMessage();
}

$renderSourceAssociations = static function (
    string $prefix,
    string $checkboxName,
    string $resultName,
    string $reasonName,
    array $checkedIds
) use ($sources, $parseSourceReference, $independenceStates): void {
    if ($sources === []) {
        echo '<p class="p4-empty-inline">No hay fuentes registradas. Registra una fuente antes de guardar una afirmación.</p>';
        return;
    }
    $checkedMap = array_fill_keys(array_map('strval', $checkedIds), true);
    ?>
    <div class="p4-association-list" data-p4-association-list>
        <?php foreach ($sources as $source): ?>
            <?php
            $sourceId = (int) $source['fuente_id'];
            $reference = $parseSourceReference($source['enlace_o_documento'] === null
                ? null
                : (string) $source['enlace_o_documento']);
            $sourceTitle = $reference['title'] ?? 'Sin título registrado';
            $isChecked = isset($checkedMap[(string) $sourceId]);
            ?>
            <article class="p4-association-row" data-p4-association-row>
                <label class="p4-association-source" for="<?= e($prefix . '-source-' . $sourceId) ?>">
                    <input
                        id="<?= e($prefix . '-source-' . $sourceId) ?>"
                        type="checkbox"
                        name="<?= e($checkboxName) ?>"
                        value="<?= e($sourceId) ?>"
                        data-p4-source-checkbox
                        <?= $isChecked ? 'checked' : '' ?>>
                    <span class="p4-association-copy">
                        <strong><?= e('#' . $sourceId . ' · ' . $sourceTitle) ?></strong>
                        <small>
                            <?= e((string) $source['tipo_fuente']) ?>
                            · Origen: <?= e((string) ($source['origen_fuente'] ?: 'No consignado')) ?>
                            <?php if ($source['identificador_visible'] !== null): ?>
                                · <?= e((string) $source['identificador_visible']) ?>
                            <?php endif; ?>
                        </small>
                        <small>
                            URL/documento: <?= e((string) ($reference['url'] ?? $reference['document'] ?? 'No consignado')) ?>
                            · Fecha del dato: <?= e((string) ($source['fecha_dato'] ?? 'No consignada')) ?>
                            · Consulta: <?= e((string) $source['fecha_consulta']) ?>
                        </small>
                        <?php if ((int) $source['es_simulada'] === 1): ?>
                            <span class="simulation-badge">SIMULADO</span>
                        <?php endif; ?>
                    </span>
                </label>
                <div class="p4-association-review">
                    <div class="field-group">
                        <label for="<?= e($prefix . '-review-' . $sourceId) ?>">Revisión de independencia</label>
                        <select
                            id="<?= e($prefix . '-review-' . $sourceId) ?>"
                            name="<?= e($resultName) ?>[<?= e($sourceId) ?>]"
                            data-p4-association-result>
                            <?php foreach ($independenceStates as $independenceState): ?>
                                <option value="<?= e($independenceState) ?>"
                                    <?= $independenceState === 'No determinada' ? 'selected' : '' ?>>
                                    <?= e($independenceState) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="<?= e($prefix . '-reason-' . $sourceId) ?>">Motivo de revisión</label>
                        <input
                            id="<?= e($prefix . '-reason-' . $sourceId) ?>"
                            type="text"
                            name="<?= e($reasonName) ?>[<?= e($sourceId) ?>]"
                            maxlength="2000"
                            data-p4-association-reason>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
};

$renderSourceOptions = static function (string $selectedValue) use ($sources, $parseSourceReference): void {
    foreach ($sources as $source) {
        $sourceId = (int) $source['fuente_id'];
        $reference = $parseSourceReference($source['enlace_o_documento'] === null
            ? null
            : (string) $source['enlace_o_documento']);
        $sourceLabel = '#' . $sourceId
            . ' · ' . ($reference['title'] ?? 'Sin título registrado')
            . ' · ' . (string) $source['tipo_fuente'];
        if ($source['origen_fuente'] !== null && $source['origen_fuente'] !== '') {
            $sourceLabel .= ' · ' . (string) $source['origen_fuente'];
        }
        if ($reference['url'] !== null) {
            $sourceLabel .= ' · ' . $reference['url'];
        }
        $sourceLabel .= ' · consulta ' . (string) $source['fecha_consulta'];
        if ($source['fecha_dato'] !== null) {
            $sourceLabel .= ' · dato ' . (string) $source['fecha_dato'];
        }
        if ($source['identificador_visible'] !== null) {
            $sourceLabel .= ' · ' . (string) $source['identificador_visible'];
        }
        ?>
        <option value="<?= e($sourceId) ?>" <?= (string) $sourceId === $selectedValue ? 'selected' : '' ?>>
            <?= e($sourceLabel) ?>
        </option>
        <?php
    }
};

$renderSourceDetails = static function () use ($sources, $parseSourceReference): void {
    if ($sources === []) {
        echo '<div class="p4-empty-inline">Aún no hay fuentes registradas.</div>';
        return;
    }
    ?>
    <div class="p4-source-catalog">
        <?php foreach ($sources as $source): ?>
            <?php
            $reference = $parseSourceReference($source['enlace_o_documento'] === null
                ? null
                : (string) $source['enlace_o_documento']);
            ?>
            <article class="p4-source-card">
                <div class="p4-source-card-heading">
                    <strong>#<?= e((int) $source['fuente_id']) ?> · <?= e($reference['title'] ?? 'Sin título registrado') ?></strong>
                    <span class="source-type"><?= e((string) $source['tipo_fuente']) ?></span>
                    <?php if ((int) $source['es_simulada'] === 1): ?>
                        <span class="simulation-badge">SIMULADO</span>
                    <?php endif; ?>
                    <?php if ($source['identificador_visible'] !== null): ?>
                        <span class="directory-identifier"><?= e((string) $source['identificador_visible']) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($reference['url'] !== null): ?>
                    <a href="<?= e($reference['url']) ?>" target="_blank" rel="noopener noreferrer">
                        <?= e($reference['url']) ?>
                    </a>
                <?php endif; ?>
                <?php if ($reference['document'] !== null && $reference['document'] !== ''): ?>
                    <p class="p4-source-document"><?= e((string) $reference['document']) ?></p>
                <?php endif; ?>
                <dl class="p4-source-metadata">
                    <div><dt>Autor</dt><dd><?= $source['autor'] === null || $source['autor'] === '' ? 'No consignado' : e((string) $source['autor']) ?></dd></div>
                    <div><dt>Origen</dt><dd><?= $source['origen_fuente'] === null || $source['origen_fuente'] === '' ? 'No consignado' : e((string) $source['origen_fuente']) ?></dd></div>
                    <div><dt>Sección</dt><dd><?= $source['seccion'] === null || $source['seccion'] === '' ? 'No consignada' : e((string) $source['seccion']) ?></dd></div>
                    <div><dt>Fecha del dato</dt><dd><?= $source['fecha_dato'] === null ? 'No consignada' : e((string) $source['fecha_dato']) ?></dd></div>
                    <div><dt>Fecha de consulta</dt><dd><?= e((string) $source['fecha_consulta']) ?></dd></div>
                </dl>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO && $connectionError === null) {
    $postedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($postedToken) || !hash_equals((string) $_SESSION['csrf_token'], $postedToken)) {
        $formError = 'La sesión del formulario venció. Recarga la página antes de guardar.';
    } else {
        $action = $readPostText('accion');

        if ($action === 'crear_fuente') {
            foreach (array_keys($sourceFormValues) as $key) {
                $sourceFormValues[$key] = $readPostText($key);
            }
            $confirmOfficial = ($_POST['confirmar_fuente_oficial'] ?? '') === '1';
            $confirmSimulated = ($_POST['confirmar_fuente_simulada'] ?? '') === '1';

            if (!in_array($sourceFormValues['tipo_fuente'], $sourceTypes, true)) {
                $formErrors[] = 'Selecciona una categoría de fuente válida.';
            }
            if ($sourceFormValues['enlace_o_documento'] === '') {
                $formErrors[] = 'El enlace o documento es obligatorio.';
            }
            $documentLength = $countCharacters($sourceFormValues['enlace_o_documento']);
            if ($documentLength === null || $documentLength > 15000) {
                $formErrors[] = 'El enlace o documento debe tener una codificación válida y no superar 15 000 caracteres.';
            }
            foreach (['autor', 'seccion', 'origen_fuente'] as $sourceField) {
                $length = $countCharacters($sourceFormValues[$sourceField]);
                if ($length === null || $length > 255) {
                    $formErrors[] = 'Autor, sección y origen admiten hasta 255 caracteres cada uno.';
                    break;
                }
            }
            if (!$hasValidDate($sourceFormValues['fecha_consulta'])) {
                $formErrors[] = 'La fecha de consulta es obligatoria y debe ser una fecha válida.';
            }
            if ($sourceFormValues['fecha_dato'] !== '' && !$hasValidDate($sourceFormValues['fecha_dato'])) {
                $formErrors[] = 'La fecha del dato debe ser válida o quedar vacía si no se conoce.';
            }
            if ($sourceFormValues['tipo_fuente'] === 'Oficial de la organización' && !$confirmOfficial) {
                $formErrors[] = 'Confirma que revisaste la clasificación oficial y el respaldo de la fuente.';
            }
            if ($sourceFormValues['tipo_fuente'] === 'Simulada' && !$confirmSimulated) {
                $formErrors[] = 'Confirma que el registro es demostrativo y quedará identificado con DEMO-.';
            }

            if ($formErrors === []) {
                try {
                    $isSimulated = $sourceFormValues['tipo_fuente'] === 'Simulada';
                    $visibleIdentifier = null;
                    if ($isSimulated) {
                        $visibleIdentifier = 'DEMO-F-' . bin2hex(random_bytes(12));
                    }

                    $pdo->beginTransaction();
                    $insertSource = $pdo->prepare(
                        'INSERT INTO fuentes (
                            identificador_visible,
                            tipo_fuente,
                            es_simulada,
                            enlace_o_documento,
                            autor,
                            seccion,
                            origen_fuente,
                            fecha_consulta,
                            fecha_dato
                         ) VALUES (
                            :identificador_visible,
                            :tipo_fuente,
                            :es_simulada,
                            :enlace_o_documento,
                            :autor,
                            :seccion,
                            :origen_fuente,
                            :fecha_consulta,
                            :fecha_dato
                         )'
                    );
                    $insertSource->execute([
                        ':identificador_visible' => $visibleIdentifier,
                        ':tipo_fuente' => $sourceFormValues['tipo_fuente'],
                        ':es_simulada' => $isSimulated ? 1 : 0,
                        ':enlace_o_documento' => $sourceFormValues['enlace_o_documento'],
                        ':autor' => $sourceFormValues['autor'] === '' ? null : $sourceFormValues['autor'],
                        ':seccion' => $sourceFormValues['seccion'] === '' ? null : $sourceFormValues['seccion'],
                        ':origen_fuente' => $sourceFormValues['origen_fuente'] === '' ? null : $sourceFormValues['origen_fuente'],
                        ':fecha_consulta' => $sourceFormValues['fecha_consulta'],
                        ':fecha_dato' => $sourceFormValues['fecha_dato'] === '' ? null : $sourceFormValues['fecha_dato'],
                    ]);
                    $newSourceId = (int) $pdo->lastInsertId();
                    $insertSource->closeCursor();
                    $pdo->commit();
                    $setFlash(
                        'success',
                        'La fuente #' . $newSourceId . ' se registró correctamente.'
                            . ($visibleIdentifier === null ? '' : ' Identificador: ' . $visibleIdentifier . '.')
                    );
                    $redirect('index.php?page=afirmaciones');
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[PREVERIX] Error al registrar una fuente: ' . $exception->getMessage());
                    $formError = 'No se pudo registrar la fuente. La base rechazó la operación; revisa la categoría, el identificador y las fechas.';
                }
            } else {
                $formError = 'La fuente no se guardó. Corrige los campos indicados.';
            }
        } elseif ($action === 'crear_afirmacion' || $action === 'corregir_afirmacion') {
            $isCorrection = $action === 'corregir_afirmacion';
            $selectedMode = $isCorrection ? 'corregir' : 'registrar';
            $sourceField = $isCorrection ? 'correccion_fuente_id' : 'fuente_id';
            $associatedField = $isCorrection ? 'correccion_fuentes_asociadas' : 'fuentes_asociadas';
            $resultField = $isCorrection ? 'correccion_resultado_revision' : 'resultado_revision';
            $reasonField = $isCorrection ? 'correccion_motivo_revision' : 'motivo_revision';
            $postedSourceId = $parsePositiveId($_POST[$sourceField] ?? null);
            $rawAssociatedIds = $_POST[$associatedField] ?? [];
            $rawResults = $_POST[$resultField] ?? [];
            $rawReasons = $_POST[$reasonField] ?? [];
            if (!is_array($rawAssociatedIds)) {
                $rawAssociatedIds = [];
            }
            if (!is_array($rawResults)) {
                $rawResults = [];
            }
            if (!is_array($rawReasons)) {
                $rawReasons = [];
            }
            $subject = '';
            $attribute = '';
            $value = '';
            $organizationId = null;
            $expeditionId = null;
            $cargoId = null;
            $cellId = null;
            $previousId = null;
            $evidenceState = '';
            $vigencyState = '';
            $correctionReason = null;

            if ($isCorrection) {
                $postedAssertionId = $parsePositiveId($_POST['afirmacion_id'] ?? null);
                $selectedAssertion = $postedAssertionId === null
                    ? null
                    : ($activeAssertionsById[$postedAssertionId] ?? null);
                $correctionValues['valor'] = $readPostText('correccion_valor');
                $correctionValues['fuente_id'] = $postedSourceId === null ? '' : (string) $postedSourceId;
                $correctionValues['estado_evidencia'] = $readPostText('correccion_estado_evidencia');
                $correctionValues['estado_vigencia'] = $readPostText('correccion_estado_vigencia');
                $correctionValues['motivo_correccion'] = $readPostText('motivo_correccion');
                foreach ($rawAssociatedIds as $rawId) {
                    if (is_string($rawId) || is_int($rawId)) {
                        $correctionCheckedIds[] = (string) $rawId;
                    }
                }
                if ($selectedAssertion === null) {
                    $formErrors[] = 'Selecciona una afirmación que siga siendo la versión actual.';
                } else {
                    $subject = (string) $selectedAssertion['sujeto'];
                    $attribute = (string) $selectedAssertion['atributo'];
                    $value = $correctionValues['valor'];
                    $organizationId = (int) $selectedAssertion['organizacion_id'];
                    $expeditionId = $selectedAssertion['expediente_id'] === null
                        ? null
                        : (int) $selectedAssertion['expediente_id'];
                    $cargoId = $selectedAssertion['cargo_id'] === null ? null : (int) $selectedAssertion['cargo_id'];
                    $cellId = $selectedAssertion['celda_matriz_id'] === null ? null : (int) $selectedAssertion['celda_matriz_id'];
                    $previousId = (int) $selectedAssertion['afirmacion_id'];
                    $evidenceState = $correctionValues['estado_evidencia'];
                    $vigencyState = $correctionValues['estado_vigencia'];
                    $correctionReason = $correctionValues['motivo_correccion'];

                    if ($value === '') {
                        $formErrors[] = 'El nuevo valor es obligatorio.';
                    } elseif ($value === (string) $selectedAssertion['valor']) {
                        $formErrors[] = 'El nuevo valor debe diferir del valor de la versión actual.';
                    }
                    $valueLength = $countCharacters($value);
                    if ($valueLength === null || $valueLength > 15000) {
                        $formErrors[] = 'El valor excede el tamaño permitido para el campo de texto.';
                    }
                    if (!in_array($evidenceState, $evidenceStates, true)) {
                        $formErrors[] = 'Selecciona un estado de evidencia válido.';
                    }
                    if (!in_array($vigencyState, $vigencyStates, true)) {
                        $formErrors[] = 'Una nueva versión no puede crearse directamente como Histórica.';
                    }
                    if ($correctionReason === '') {
                        $formErrors[] = 'El motivo de corrección es obligatorio.';
                    } elseif (($reasonLength = $countCharacters($correctionReason)) === null || $reasonLength > 15000) {
                        $formErrors[] = 'El motivo de corrección excede el tamaño permitido.';
                    }
                }
            } else {
                foreach (array_keys($newFormValues) as $key) {
                    $newFormValues[$key] = $readPostText($key);
                }
                foreach ($rawAssociatedIds as $rawId) {
                    if (is_string($rawId) || is_int($rawId)) {
                        $newCheckedIds[] = (string) $rawId;
                    }
                }
                $subject = $newFormValues['sujeto'];
                $attribute = $newFormValues['atributo'];
                $value = $newFormValues['valor'];
                $organizationId = $parsePositiveId($newFormValues['organizacion_id']);
                $expeditionId = $parsePositiveId($newFormValues['expediente_id']);
                $cargoId = $newFormValues['cargo_id'] === '' ? null : $parsePositiveId($newFormValues['cargo_id']);
                $cellId = $newFormValues['celda_matriz_id'] === '' ? null : $parsePositiveId($newFormValues['celda_matriz_id']);
                $previousId = null;
                $evidenceState = $newFormValues['estado_evidencia'];
                $vigencyState = $newFormValues['estado_vigencia'];
                $correctionReason = null;

                foreach (['sujeto' => 'Sujeto', 'atributo' => 'Atributo', 'valor' => 'Valor'] as $key => $label) {
                    if ($newFormValues[$key] === '') {
                        $formErrors[] = $label . ' es obligatorio.';
                    }
                }
                foreach (['sujeto', 'atributo'] as $shortField) {
                    $length = $countCharacters($newFormValues[$shortField]);
                    if ($length === null || $length > 255) {
                        $formErrors[] = 'Sujeto y atributo admiten hasta 255 caracteres.';
                        break;
                    }
                }
                $valueLength = $countCharacters($value);
                if ($valueLength === null || $valueLength > 15000) {
                    $formErrors[] = 'El valor excede el tamaño permitido para el campo de texto.';
                }
                if (!in_array($evidenceState, $evidenceStates, true)) {
                    $formErrors[] = 'Selecciona un estado de evidencia válido.';
                }
                if (!in_array($vigencyState, $vigencyStates, true)) {
                    $formErrors[] = 'Una afirmación nueva no puede crearse directamente como Histórica.';
                }
                if ($organizationId === null || !isset($organizationById[$organizationId])) {
                    $formErrors[] = 'Selecciona una organización registrada.';
                }
                if ($expeditionId === null || !isset($expedientById[$expeditionId])) {
                    $formErrors[] = 'Selecciona un expediente registrado.';
                } else {
                    if ((int) $expedientById[$expeditionId]['organizacion_id'] !== $organizationId) {
                        $formErrors[] = 'El expediente debe pertenecer a la organización seleccionada.';
                    }
                }
                if ($newFormValues['cargo_id'] !== '' && ($cargoId === null || !isset($cargoById[$cargoId]))) {
                    $formErrors[] = 'Selecciona un cargo existente o deja el campo vacío.';
                }
                if ($newFormValues['celda_matriz_id'] !== '') {
                    if ($cellId === null
                        || !isset($cellById[$cellId])
                        || (int) $cellById[$cellId]['expediente_id'] !== $expeditionId
                    ) {
                        $formErrors[] = 'La celda debe pertenecer al expediente seleccionado.';
                    }
                }
            }

            $associationPayload = [];
            $seenAssociationIds = [];
            foreach ($rawAssociatedIds as $rawId) {
                $associationId = $parsePositiveId($rawId);
                if ($associationId === null || !isset($sourceById[$associationId])) {
                    $formErrors[] = 'La lista contiene una fuente inválida o no registrada.';
                    continue;
                }
                if (isset($seenAssociationIds[$associationId])) {
                    $formErrors[] = 'No se puede asociar dos veces la misma fuente.';
                    continue;
                }
                $seenAssociationIds[$associationId] = true;
                $result = $rawResults[(string) $associationId] ?? $rawResults[$associationId] ?? null;
                $reason = $rawReasons[(string) $associationId] ?? $rawReasons[$associationId] ?? null;
                if (!is_string($result) || !in_array($result, $independenceStates, true)) {
                    $formErrors[] = 'Cada fuente asociada requiere un resultado de revisión válido.';
                    continue;
                }
                if (!is_string($reason) || trim($reason) === '') {
                    $formErrors[] = 'Cada fuente asociada requiere el motivo de revisión.';
                    continue;
                }
                $reasonLength = $countCharacters(trim($reason));
                if ($reasonLength === null || $reasonLength > 2000) {
                    $formErrors[] = 'Un motivo de revisión no puede superar 2 000 caracteres.';
                    continue;
                }
                $associationPayload[] = [
                    'fuente_id' => $associationId,
                    'resultado_revision_independencia' => $result,
                    'motivo_revision_independencia' => trim($reason),
                ];
            }

            if ($postedSourceId === null || !isset($sourceById[$postedSourceId])) {
                $formErrors[] = 'Selecciona una fuente principal existente.';
            }
            $associatedSourceIds = array_column($associationPayload, 'fuente_id');
            if ($associatedSourceIds === []) {
                $formErrors[] = 'Asocia al menos una fuente a la afirmación.';
            } elseif ($postedSourceId !== null && !in_array($postedSourceId, $associatedSourceIds, true)) {
                $formErrors[] = 'La fuente principal también debe estar marcada como fuente asociada.';
            }
            if ($postedSourceId !== null && isset($sourceById[$postedSourceId])
                && $evidenceState === 'Confirmado por el cliente'
                && (
                    $sourceById[$postedSourceId]['tipo_fuente'] !== 'Oficial de la organización'
                    || (int) $sourceById[$postedSourceId]['es_simulada'] !== 0
                )
            ) {
                $formErrors[] = 'Confirmado por el cliente requiere una fuente principal clasificada como oficial y no simulada.';
            }
            $confirmOfficialSupportField = $isCorrection
                ? 'correccion_confirmar_respaldo_cliente'
                : 'confirmar_respaldo_cliente';
            $confirmUserValidationField = $isCorrection
                ? 'correccion_confirmar_validacion_humana'
                : 'confirmar_validacion_humana';
            if ($evidenceState === 'Confirmado por el cliente'
                && ($_POST[$confirmOfficialSupportField] ?? '') !== '1'
            ) {
                $formErrors[] = 'Confirma que la fuente oficial respalda específicamente el sujeto, atributo y valor.';
            }
            if ($evidenceState === 'Validado por el usuario'
                && ($_POST[$confirmUserValidationField] ?? '') !== '1'
            ) {
                $formErrors[] = '“Validado por el usuario” requiere una revisión humana explícita.';
            }

            if ($formErrors === []) {
                try {
                    $sourcesJson = json_encode(
                        $associationPayload,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    );
                    $newAssertionId = PublicAssertionPersistence::store($pdo, [
                        'organizacion_id' => $organizationId,
                        'expediente_id' => $expeditionId,
                        'fuente_id' => $postedSourceId,
                        'afirmacion_anterior_id' => $previousId,
                        'cargo_id' => $cargoId,
                        'celda_matriz_id' => $cellId,
                        'sujeto' => $subject,
                        'atributo' => $attribute,
                        'valor' => $value,
                        'estado_evidencia' => $evidenceState,
                        'estado_vigencia' => $vigencyState,
                        'fecha_creacion' => date('Y-m-d H:i:s'),
                        'motivo_correccion' => $correctionReason,
                        'fuentes' => $associationPayload,
                    ]);
                    $newVersion = $isCorrection
                        ? (int) $selectedAssertion['version'] + 1
                        : 1;
                    $setFlash(
                        'success',
                        'La afirmación #' . $newAssertionId . ' se guardó como versión '
                            . $newVersion . '.'
                    );
                    if ($isCorrection) {
                        $redirect('index.php?page=afirmaciones&modo=corregir&afirmacion_id=' . $newAssertionId);
                    }
                    $redirect('index.php?page=afirmaciones');
                } catch (PDOException $exception) {
                    error_log('[PREVERIX] Error al guardar la afirmación DEMO: ' . $exception->getMessage());
                    $driverMessage = is_array($exception->errorInfo ?? null)
                        ? (string) ($exception->errorInfo[2] ?? '')
                        : '';
                    $formError = $driverMessage !== '' && ($exception->errorInfo[0] ?? '') === '45000'
                        ? 'La base rechazó la afirmación: ' . $driverMessage
                        : 'No se guardó la afirmación. La operación fue rechazada por la base de datos; revisa sus reglas y vuelve a intentarlo.';
                } catch (JsonException | RuntimeException $exception) {
                    error_log('[PREVERIX] Error al preparar P4: ' . $exception->getMessage());
                    $formError = 'No se pudo completar el registro. No se confirmó una nueva versión.';
                }
            } else {
                $formError = 'La afirmación no se guardó. Corrige los datos señalados.';
            }
        } else {
            $formError = 'La operación solicitada no es válida.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $selectedMode === 'corregir') {
    $requestedAssertionId = $parsePositiveId($_GET['afirmacion_id'] ?? null);
    $selectedAssertion = $requestedAssertionId === null
        ? null
        : ($activeAssertionsById[$requestedAssertionId] ?? null);
    if ($requestedAssertionId !== null && $selectedAssertion === null) {
        $formError = 'La afirmación solicitada ya no es una versión actual disponible para corregir.';
    }
    if ($selectedAssertion !== null) {
        $correctionValues['estado_evidencia'] = (string) $selectedAssertion['estado_evidencia'];
        $correctionValues['estado_vigencia'] = (string) $selectedAssertion['estado_vigencia'];
    }
}

$renderFieldErrors = static function (array $errors): void {
    if ($errors === []) {
        return;
    }
    ?>
    <ul class="p4-validation-list" role="alert">
        <?php foreach (array_values(array_unique($errors)) as $error): ?>
            <li><?= e((string) $error) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php
};

require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">P4 · BASE DE EVIDENCIAS</div>
        <h1>Registrar o corregir afirmaciones</h1>
        <p>Las afirmaciones solo se escriben mediante el procedimiento versionado y con fuentes asociadas.</p>
    </div>
    <a class="button button-secondary" href="index.php?page=evidencias">Consultar evidencias</a>
</section>

<?php if (is_array($flash) && isset($flash['message'])): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'success' ? 'notice-success' : 'notice-error' ?>" role="<?= ($flash['type'] ?? '') === 'success' ? 'status' : 'alert' ?>">
        <span class="notice-icon" aria-hidden="true"><?= ($flash['type'] ?? '') === 'success' ? '✓' : '!' ?></span>
        <span><?= e((string) $flash['message']) ?></span>
    </div>
<?php endif; ?>

<?php if ($formError !== null): ?>
    <div class="notice notice-error" role="alert">
        <span class="notice-icon" aria-hidden="true">!</span>
        <span><?= e($formError) ?></span>
    </div>
<?php endif; ?>
<?php $renderFieldErrors($formErrors); ?>

<?php if ($connectionError !== null): ?>
    <section class="empty-state" role="alert">
        <div class="empty-icon" aria-hidden="true">!</div>
        <h2>No se pudo cargar P4</h2>
        <p><?= e($connectionError) ?></p>
        <p class="muted">No se muestran fuentes ni afirmaciones de ejemplo como reemplazo de los datos reales.</p>
    </section>
<?php else: ?>
    <div class="p4-notice">
        <strong>R01 no se acredita desde esta pantalla.</strong>
        <p>Registrar una afirmación o elegir la ruta R01 no significa que se haya recibido una RFQ. La evidencia de una RFQ debe respaldarla y vincularse al expediente correspondiente.</p>
    </div>
    <section class="form-card evidence-state-legend p4-state-legend" aria-label="Estados oficiales">
        <div>
            <h2>Estados de evidencia</h2>
            <div class="status-list">
                <?php foreach ($evidenceClassMap as $state => $className): ?>
                    <span class="status-badge evidence-<?= e($className) ?>"><?= e($state) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <h2>Estados de vigencia</h2>
            <div class="status-list">
                <?php foreach ($vigencyClassMap as $state => $className): ?>
                    <span class="status-badge vigency-<?= e($className) ?>"><?= e($state) ?></span>
                <?php endforeach; ?>
            </div>
            <p>“Histórico” se reserva para versiones anteriores marcadas por el procedimiento.</p>
        </div>
    </section>

    <section class="form-card p4-panel" id="registrar-afirmacion">
        <div class="card-heading">
            <div>
                <span class="eyebrow">NUEVA AFIRMACIÓN</span>
                <h2>Registrar evidencia</h2>
            </div>
            <span class="read-write-badge"><span aria-hidden="true"></span> Con fuente obligatoria</span>
        </div>
        <p class="form-intro">No se insertan afirmaciones directamente. El formulario llama al procedimiento existente, que administra la transacción y las asociaciones.</p>

        <form method="post" action="index.php?page=afirmaciones" class="expediente-form p4-form" data-p4-assertion-form>
            <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
            <input type="hidden" name="accion" value="crear_afirmacion">

            <div class="form-section">
                <div class="section-title">
                    <span class="section-number">01</span>
                    <div><h3>Contenido y contexto</h3><p>El sujeto y el atributo se conservan como texto de afirmación, separados de sus fuentes.</p></div>
                </div>
                <div class="field-grid">
                    <div class="field-group">
                        <label for="p4-sujeto">Sujeto <span class="required-mark">*</span></label>
                        <input id="p4-sujeto" name="sujeto" maxlength="255" required value="<?= e($newFormValues['sujeto']) ?>">
                    </div>
                    <div class="field-group">
                        <label for="p4-atributo">Atributo <span class="required-mark">*</span></label>
                        <input id="p4-atributo" name="atributo" maxlength="255" required value="<?= e($newFormValues['atributo']) ?>">
                    </div>
                    <div class="field-group field-span">
                        <label for="p4-valor">Valor <span class="required-mark">*</span></label>
                        <textarea id="p4-valor" name="valor" maxlength="15000" required><?= e($newFormValues['valor']) ?></textarea>
                    </div>
                    <div class="field-group">
                        <label for="p4-organizacion">Organización <span class="required-mark">*</span></label>
                        <select id="p4-organizacion" name="organizacion_id" required>
                            <option value="">Selecciona una organización</option>
                            <?php foreach ($organizations as $organization): ?>
                                <option value="<?= e((int) $organization['organizacion_id']) ?>"
                                    <?= (string) $organization['organizacion_id'] === $newFormValues['organizacion_id'] ? 'selected' : '' ?>>
                                    <?= e((string) $organization['razon_social']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="p4-expediente">Expediente <span class="required-mark">*</span></label>
                        <select id="p4-expediente" name="expediente_id" required>
                            <option value="">Selecciona un expediente</option>
                            <?php foreach ($expedients as $expedition): ?>
                                <option value="<?= e((int) $expedition['expediente_id']) ?>"
                                    <?= (string) $expedition['expediente_id'] === $newFormValues['expediente_id'] ? 'selected' : '' ?>>
                                    #<?= e((int) $expedition['expediente_id']) ?> · <?= e((string) $expedition['cliente']) ?> · <?= e((string) $expedition['razon_social']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="p4-cargo">Cargo (opcional)</label>
                        <select id="p4-cargo" name="cargo_id">
                            <option value="">Sin cargo asociado</option>
                            <?php foreach ($cargos as $cargo): ?>
                                <option value="<?= e((int) $cargo['cargo_id']) ?>"
                                    <?= (string) $cargo['cargo_id'] === $newFormValues['cargo_id'] ? 'selected' : '' ?>>
                                    <?= e((string) $cargo['titulo_original']) ?>
                                    <?= $cargo['identificador_visible'] === null ? '' : ' · ' . e((string) $cargo['identificador_visible']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="p4-celda">Celda de matriz (opcional)</label>
                        <select id="p4-celda" name="celda_matriz_id">
                            <option value="">Sin celda asociada</option>
                            <?php foreach ($cells as $cell): ?>
                                <option value="<?= e((int) $cell['celda_matriz_id']) ?>"
                                    <?= (string) $cell['celda_matriz_id'] === $newFormValues['celda_matriz_id'] ? 'selected' : '' ?>>
                                    Expediente #<?= e((int) $cell['expediente_id']) ?> · <?= e((string) $cell['familia']) ?> · <?= e((string) $cell['nivel']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title">
                    <span class="section-number">02</span>
                    <div><h3>Fuente y revisión</h3><p>Elige una fuente registrada y asóciala explícitamente a esta afirmación.</p></div>
                </div>
                <div class="field-grid">
                    <div class="field-group field-span">
                        <label for="p4-fuente-principal">Fuente principal <span class="required-mark">*</span></label>
                        <select id="p4-fuente-principal" name="fuente_id" required data-p4-primary-source>
                            <option value="">Selecciona una fuente existente</option>
                            <?php $renderSourceOptions($newFormValues['fuente_id']); ?>
                        </select>
                    </div>
                </div>
                <div class="p4-associations-heading">
                    <strong>Fuentes asociadas <span class="required-mark">*</span></strong>
                    <span>La fuente principal también debe estar marcada abajo. La revisión inicia en “No determinada”; no se presume independencia.</span>
                </div>
                <?php $renderSourceAssociations('new', 'fuentes_asociadas[]', 'resultado_revision', 'motivo_revision', $newCheckedIds); ?>
                <p class="p4-inline-note">“Corroborado por fuentes independientes” será aceptado solo si el procedimiento verifica dos orígenes distintos, reales y registrados como independientes.</p>
            </div>

            <div class="form-section">
                <div class="section-title">
                    <span class="section-number">03</span>
                    <div><h3>Estado y creación</h3><p>La fecha se asigna en el servidor al guardar la versión.</p></div>
                </div>
                <div class="field-grid">
                    <div class="field-group">
                        <label for="p4-fecha">Fecha de creación</label>
                        <input id="p4-fecha" type="text" value="<?= e($currentDateTime) ?>" readonly>
                    </div>
                    <div class="field-group">
                        <label for="p4-estado-evidencia">Estado de evidencia <span class="required-mark">*</span></label>
                        <select id="p4-estado-evidencia" name="estado_evidencia" required>
                            <?php foreach ($evidenceStates as $state): ?>
                                <option value="<?= e($state) ?>" <?= $state === $newFormValues['estado_evidencia'] ? 'selected' : '' ?>>
                                    <?= e($state) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="p4-estado-vigencia">Estado de vigencia <span class="required-mark">*</span></label>
                        <select id="p4-estado-vigencia" name="estado_vigencia" required>
                            <?php foreach ($vigencyStates as $state): ?>
                                <option value="<?= e($state) ?>" <?= $state === $newFormValues['estado_vigencia'] ? 'selected' : '' ?>>
                                    <?= e($state) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <p class="p4-inline-note">“Confirmado por el cliente” requiere una fuente principal oficial no simulada. “Validado por el usuario” exige una revisión manual; ninguna selección se asigna automáticamente.</p>
                <label class="p4-confirmation">
                    <input type="checkbox" name="confirmar_respaldo_cliente" value="1">
                    <span>Para “Confirmado por el cliente”, confirmo que la fuente oficial respalda específicamente el sujeto, atributo y valor.</span>
                </label>
                <label class="p4-confirmation">
                    <input type="checkbox" name="confirmar_validacion_humana" value="1">
                    <span>Para “Validado por el usuario”, confirmo que realicé una revisión humana de esta afirmación.</span>
                </label>
                <p class="p4-inline-note">Si falta una fuente principal o su asociación, el servidor rechaza la operación. No se guarda la afirmación ni el contenido intentado en la tabla de rechazos, conforme a R-01 y a la decisión de no persistir contenido rechazado.</p>
            </div>
            <div class="form-actions">
                <p>La base de datos vuelve a validar fuente, estados, asociaciones y versionado.</p>
                <button class="button button-primary" type="submit">Guardar afirmación</button>
            </div>
        </form>
    </section>

    <section class="form-card p4-panel" id="corregir-afirmacion">
        <div class="card-heading">
            <div>
                <span class="eyebrow">CORRECCIÓN VERSIONADA</span>
                <h2>Corregir una afirmación actual</h2>
            </div>
            <span class="read-write-badge"><span aria-hidden="true"></span> Sin sobrescribir</span>
        </div>
        <p class="form-intro">La corrección crea una versión nueva con el procedimiento y conserva la anterior como Histórica. No modifica afirmaciones ni asociaciones directamente.</p>

        <form method="get" action="index.php" class="p4-select-assertion">
            <input type="hidden" name="page" value="afirmaciones">
            <input type="hidden" name="modo" value="corregir">
            <div class="field-group">
                <label for="p4-assertion-select">Afirmación actual</label>
                <select id="p4-assertion-select" name="afirmacion_id">
                    <option value="">Selecciona una afirmación</option>
                    <?php foreach ($activeAssertions as $assertion): ?>
                        <?php
                        $assertionId = (int) $assertion['afirmacion_id'];
                        $assertionLabel = '#' . $assertionId
                            . ' · ' . (string) $assertion['sujeto']
                            . ' / ' . (string) $assertion['atributo']
                            . ' · v' . (int) $assertion['version'];
                        if ((int) $assertion['fuente_es_simulada'] === 1
                            || str_starts_with((string) $assertion['sujeto'], 'DEMO-')
                        ) {
                            $assertionLabel .= ' · SIMULADO';
                        }
                        ?>
                        <option value="<?= e($assertionId) ?>"
                            <?= $selectedAssertion !== null && (int) $selectedAssertion['afirmacion_id'] === $assertionId ? 'selected' : '' ?>>
                            <?= e($assertionLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="button button-secondary" type="submit">Cargar versión</button>
        </form>

        <?php if ($selectedAssertion !== null): ?>
            <div class="p4-current-assertion">
                <div class="p4-current-heading">
                    <div>
                        <span class="summary-label">AFIRMACIÓN #<?= e((int) $selectedAssertion['afirmacion_id']) ?></span>
                        <h3><?= e((string) $selectedAssertion['sujeto']) ?> · <?= e((string) $selectedAssertion['atributo']) ?></h3>
                        <?php if ((int) $selectedAssertion['fuente_es_simulada'] === 1
                            || str_starts_with((string) $selectedAssertion['sujeto'], 'DEMO-')
                        ): ?>
                            <span class="simulation-badge">SIMULADO</span>
                        <?php endif; ?>
                    </div>
                    <span class="evidence-version-number">Versión <?= e((int) $selectedAssertion['version']) ?></span>
                </div>
                <dl class="p4-current-fields">
                    <div><dt>Valor anterior</dt><dd><?= e((string) $selectedAssertion['valor']) ?></dd></div>
                    <div><dt>Organización</dt><dd><?= e((string) ($organizationById[(int) $selectedAssertion['organizacion_id']]['razon_social'] ?? ('#' . (int) $selectedAssertion['organizacion_id']))) ?></dd></div>
                    <div>
                        <dt>Estado</dt>
                        <dd class="status-list">
                            <span class="status-badge evidence-<?= e($evidenceClassMap[$selectedAssertion['estado_evidencia']] ?? 'unknown') ?>">
                                <?= e((string) $selectedAssertion['estado_evidencia']) ?>
                            </span>
                            <span class="status-badge vigency-<?= e($vigencyClassMap[$selectedAssertion['estado_vigencia']] ?? 'unknown') ?>">
                                <?= e((string) $selectedAssertion['estado_vigencia']) ?>
                            </span>
                        </dd>
                    </div>
                    <div><dt>Fuente principal</dt><dd>#<?= e((int) $selectedAssertion['fuente_id']) ?> · <?= e((string) $selectedAssertion['fuente_tipo']) ?>
                        <?= (int) $selectedAssertion['fuente_es_simulada'] === 1 ? ' · SIMULADO' : '' ?></dd></div>
                    <div><dt>Fecha de creación</dt><dd><?= e((string) $selectedAssertion['fecha_creacion']) ?></dd></div>
                </dl>
            </div>

            <form method="post"
                  action="index.php?page=afirmaciones&amp;modo=corregir&amp;afirmacion_id=<?= e((int) $selectedAssertion['afirmacion_id']) ?>"
                  class="expediente-form p4-form"
                  data-p4-assertion-form>
                <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                <input type="hidden" name="accion" value="corregir_afirmacion">
                <input type="hidden" name="afirmacion_id" value="<?= e((int) $selectedAssertion['afirmacion_id']) ?>">
                <div class="form-section">
                    <div class="field-grid">
                        <div class="field-group field-span">
                            <label for="p4-correction-value">Nuevo valor <span class="required-mark">*</span></label>
                            <textarea id="p4-correction-value" name="correccion_valor" maxlength="15000" required><?= e($correctionValues['valor']) ?></textarea>
                        </div>
                        <div class="field-group">
                            <label for="p4-correction-source">Nueva fuente principal <span class="required-mark">*</span></label>
                            <select id="p4-correction-source" name="correccion_fuente_id" required data-p4-primary-source>
                                <option value="">Selecciona una fuente existente</option>
                                <?php $renderSourceOptions($correctionValues['fuente_id']); ?>
                            </select>
                        </div>
                        <div class="field-group">
                            <label for="p4-correction-date">Fecha de creación</label>
                            <input id="p4-correction-date" type="text" value="<?= e($currentDateTime) ?>" readonly>
                        </div>
                        <div class="field-group">
                            <label for="p4-correction-evidence">Estado de evidencia <span class="required-mark">*</span></label>
                            <select id="p4-correction-evidence" name="correccion_estado_evidencia" required>
                                <?php foreach ($evidenceStates as $state): ?>
                                    <option value="<?= e($state) ?>"
                                        <?= $state === $correctionValues['estado_evidencia'] ? 'selected' : '' ?>>
                                        <?= e($state) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-group">
                            <label for="p4-correction-vigency">Estado de vigencia <span class="required-mark">*</span></label>
                            <select id="p4-correction-vigency" name="correccion_estado_vigencia" required>
                                <?php foreach ($vigencyStates as $state): ?>
                                    <option value="<?= e($state) ?>"
                                        <?= $state === $correctionValues['estado_vigencia'] ? 'selected' : '' ?>>
                                        <?= e($state) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <label class="p4-confirmation field-span">
                            <input type="checkbox" name="correccion_confirmar_respaldo_cliente" value="1">
                            <span>Para “Confirmado por el cliente”, confirmo que la fuente oficial respalda específicamente el sujeto, atributo y nuevo valor.</span>
                        </label>
                        <label class="p4-confirmation field-span">
                            <input type="checkbox" name="correccion_confirmar_validacion_humana" value="1">
                            <span>Para “Validado por el usuario”, confirmo que realicé una revisión humana de esta nueva versión.</span>
                        </label>
                        <div class="field-group field-span">
                            <label for="p4-correction-reason">Motivo de corrección <span class="required-mark">*</span></label>
                            <textarea id="p4-correction-reason" name="motivo_correccion" maxlength="15000" required><?= e($correctionValues['motivo_correccion']) ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="form-section">
                    <div class="p4-associations-heading">
                        <strong>Fuentes asociadas <span class="required-mark">*</span></strong>
                        <span>Incluye la fuente principal y registra el motivo de revisión de cada fuente seleccionada.</span>
                    </div>
                    <?php $renderSourceAssociations('correction', 'correccion_fuentes_asociadas[]', 'correccion_resultado_revision', 'correccion_motivo_revision', $correctionCheckedIds); ?>
                </div>
                <div class="form-actions">
                    <p>Sujeto, atributo, organización, expediente y relaciones se conservan de la versión seleccionada.</p>
                    <button class="button button-primary" type="submit">Crear nueva versión</button>
                </div>
            </form>
        <?php elseif ($activeAssertions === []): ?>
            <div class="p4-empty-inline">No hay afirmaciones actuales disponibles para corregir.</div>
        <?php else: ?>
            <div class="p4-empty-inline">Selecciona una afirmación para consultar sus datos antes de corregirla.</div>
        <?php endif; ?>
    </section>

    <section class="form-card p4-panel" id="registrar-fuente">
        <div class="card-heading">
            <div>
                <span class="eyebrow">FUENTES REGISTRADAS</span>
                <h2>Catálogo de fuentes</h2>
            </div>
            <span class="directory-section-count"><?= e(count($sources)) ?> registros</span>
        </div>
        <p class="form-intro">Los títulos y URL se muestran a partir del campo de documento existente; no se crean títulos ni fechas que no estén registrados.</p>
        <?php $renderSourceDetails(); ?>

        <details class="p4-source-create">
            <summary>Registrar una fuente</summary>
            <form method="post" action="index.php?page=afirmaciones#registrar-fuente" class="expediente-form p4-form">
                <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                <input type="hidden" name="accion" value="crear_fuente">
                <div class="form-section">
                    <div class="field-grid">
                        <div class="field-group">
                            <label for="p4-source-type">Tipo de fuente <span class="required-mark">*</span></label>
                            <select id="p4-source-type" name="tipo_fuente" required>
                                <option value="">Selecciona una categoría</option>
                                <?php foreach ($sourceTypes as $type): ?>
                                    <option value="<?= e($type) ?>" <?= $sourceFormValues['tipo_fuente'] === $type ? 'selected' : '' ?>>
                                        <?= e($type) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field-group field-span">
                            <label for="p4-source-document">Enlace o documento <span class="required-mark">*</span></label>
                            <textarea id="p4-source-document" name="enlace_o_documento" maxlength="15000" required><?= e($sourceFormValues['enlace_o_documento']) ?></textarea>
                            <small>El esquema almacena este dato en un solo campo. Para incluir título y URL usa el formato “Título: … URL: https://…”, o registra el documento disponible.</small>
                        </div>
                        <div class="field-group">
                            <label for="p4-source-author">Autor</label>
                            <input id="p4-source-author" name="autor" maxlength="255" value="<?= e($sourceFormValues['autor']) ?>">
                        </div>
                        <div class="field-group">
                            <label for="p4-source-section">Sección</label>
                            <input id="p4-source-section" name="seccion" maxlength="255" value="<?= e($sourceFormValues['seccion']) ?>">
                        </div>
                        <div class="field-group">
                            <label for="p4-source-origin">Origen</label>
                            <input id="p4-source-origin" name="origen_fuente" maxlength="255" value="<?= e($sourceFormValues['origen_fuente']) ?>">
                        </div>
                        <div class="field-group">
                            <label for="p4-source-consulted">Fecha de consulta <span class="required-mark">*</span></label>
                            <input id="p4-source-consulted" type="date" name="fecha_consulta" required value="<?= e($sourceFormValues['fecha_consulta']) ?>">
                        </div>
                        <div class="field-group">
                            <label for="p4-source-date">Fecha del dato</label>
                            <input id="p4-source-date" type="date" name="fecha_dato" value="<?= e($sourceFormValues['fecha_dato']) ?>">
                        </div>
                    </div>
                    <label class="p4-confirmation">
                        <input type="checkbox" name="confirmar_fuente_oficial" value="1">
                        <span>Confirmo que revisé que la fuente es oficial de la organización y respalda específicamente los datos que se le asociarán.</span>
                    </label>
                    <label class="p4-confirmation">
                        <input type="checkbox" name="confirmar_fuente_simulada" value="1">
                        <span>Confirmo que la fuente es solamente demostrativa, no se atribuye a una fuente real y debe llevar identificador DEMO-.</span>
                    </label>
                </div>
                <div class="form-actions">
                    <p>Las fuentes simuladas reciben un identificador DEMO-F secuencial generado desde los registros existentes.</p>
                    <button class="button button-primary" type="submit">Registrar fuente</button>
                </div>
            </form>
        </details>
    </section>
<?php endif; ?>
<?php
require dirname(__DIR__) . '/includes/footer.php';
