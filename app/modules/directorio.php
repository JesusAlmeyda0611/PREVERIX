<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/OrganizationScope.php';

$pageTitle = 'Directorio';
$connectionError = null;
$expediente = null;
$organizacion = null;
$organizacionesDisponibles = [];
$organizacionId = null;
$cargosById = [];
$personasById = [];
$featuredEvidence = [];
$linkCount = 0;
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

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';

    $defaultExpedienteQuery = $pdo->query(
        'SELECT organizacion_id
         FROM expedientes
         ORDER BY expediente_id ASC
         LIMIT 1'
    );
    $defaultExpediente = $defaultExpedienteQuery->fetch() ?: null;

    $organizacionesQuery = $pdo->query(
        'SELECT organizacion_id, razon_social, nombre_comercial, es_simulada
         FROM organizaciones
         ORDER BY razon_social, organizacion_id'
    );
    $organizacionesDisponibles = $organizacionesQuery->fetchAll();

    $organizacionIds = array_map(
        static fn (array $row): int => (int) $row['organizacion_id'],
        $organizacionesDisponibles
    );

    $organizacionSolicitada = filter_input(INPUT_GET, 'organizacion_id', FILTER_VALIDATE_INT);
    if ($organizacionSolicitada !== false
        && $organizacionSolicitada !== null
        && in_array((int) $organizacionSolicitada, $organizacionIds, true)
    ) {
        $organizacionId = (int) $organizacionSolicitada;
    } elseif ($defaultExpediente !== null) {
        $organizacionId = (int) $defaultExpediente['organizacion_id'];
    } elseif ($organizacionesDisponibles !== []) {
        $organizacionId = (int) $organizacionesDisponibles[0]['organizacion_id'];
    }

    if ($organizacionId !== null) {
        $organizacionQuery = $pdo->prepare(
            'SELECT organizacion_id, razon_social, nombre_comercial, es_simulada
             FROM organizaciones
             WHERE organizacion_id = :organizacion_id'
        );
        $organizacionQuery->execute([':organizacion_id' => $organizacionId]);
        $organizacion = $organizacionQuery->fetch() ?: null;

        if ($organizacion === null) {
            throw new RuntimeException('La organización seleccionada no está disponible.');
        }

        $expedienteQuery = $pdo->prepare(
            'SELECT expediente_id, organizacion_id
             FROM expedientes
             WHERE organizacion_id = :organizacion_id
             ORDER BY expediente_id ASC
             LIMIT 1'
        );
        $expedienteQuery->execute([':organizacion_id' => $organizacionId]);
        $expediente = $expedienteQuery->fetch() ?: null;
        if ($expediente !== null && (int) $expediente['organizacion_id'] !== $organizacionId) {
            throw new RuntimeException('El expediente consultado no corresponde a la organización seleccionada.');
        }

        $organizationIsSimulated = (int) $organizacion['es_simulada'];
        if (!in_array($organizationIsSimulated, [0, 1], true)) {
            throw new RuntimeException('La organización seleccionada tiene una clasificación de naturaleza inválida.');
        }

        $cargosQuery = $pdo->prepare(
            'SELECT
                cargo.cargo_id,
                cargo.identificador_visible,
                cargo.es_simulado,
                cargo.titulo_original,
                cargo.idioma_titulo,
                cargo.traduccion_titulo,
                cargo.familia_funcional,
                cargo.nivel,
                cargo.fuente_id AS cargo_fuente_id,
                cargo_fuente.identificador_visible AS cargo_fuente_identificador,
                cargo_fuente.tipo_fuente AS cargo_fuente_tipo,
                cargo_fuente.es_simulada AS cargo_fuente_es_simulada,
                cargo_fuente.enlace_o_documento AS cargo_fuente_documento,
                vinculo.vinculo_id,
                vinculo.fuente_id AS vinculo_fuente_id,
                persona.persona_id,
                persona.identificador_visible AS persona_identificador_visible,
                persona.nombre AS persona_nombre,
                persona.es_simulada AS persona_es_simulada,
                organizacion.razon_social AS vinculada_organizacion,
                vinculo_fuente.identificador_visible AS vinculo_fuente_identificador,
                vinculo_fuente.tipo_fuente AS vinculo_fuente_tipo,
                vinculo_fuente.es_simulada AS vinculo_fuente_es_simulada,
                vinculo_fuente.enlace_o_documento AS vinculo_fuente_documento
             FROM cargos AS cargo
             LEFT JOIN fuentes AS cargo_fuente
                ON cargo_fuente.fuente_id = cargo.fuente_id
             LEFT JOIN vinculos AS vinculo
                ON vinculo.cargo_id = cargo.cargo_id
               AND vinculo.organizacion_id = :organizacion_id
               AND EXISTS (
                    SELECT 1
                    FROM personas AS persona_scope
                    WHERE persona_scope.persona_id = vinculo.persona_id
                      AND persona_scope.es_simulada = :cargo_link_persona_es_simulada
               )
               AND EXISTS (
                    SELECT 1
                    FROM fuentes AS fuente_scope
                    WHERE fuente_scope.fuente_id = vinculo.fuente_id
                      AND fuente_scope.es_simulada = :cargo_link_fuente_es_simulada
               )
             LEFT JOIN personas AS persona
                ON persona.persona_id = vinculo.persona_id
             LEFT JOIN organizaciones AS organizacion
                ON organizacion.organizacion_id = vinculo.organizacion_id
             LEFT JOIN fuentes AS vinculo_fuente
                ON vinculo_fuente.fuente_id = vinculo.fuente_id
             WHERE ' . OrganizationScope::cargoPredicate() . '
             ORDER BY cargo.familia_funcional, cargo.nivel, cargo.cargo_id, persona.persona_id'
        );
        $cargosQuery->execute(array_merge(
            [':organizacion_id' => $organizacionId],
            OrganizationScope::cargoParameters($organizacionId, $organizationIsSimulated),
            [
                ':cargo_link_persona_es_simulada' => $organizationIsSimulated,
                ':cargo_link_fuente_es_simulada' => $organizationIsSimulated,
            ]
        ));

        foreach ($cargosQuery->fetchAll() as $row) {
            $cargoId = (int) $row['cargo_id'];
            if (!isset($cargosById[$cargoId])) {
                $cargosById[$cargoId] = [
                    'cargo_id' => $cargoId,
                    'identificador_visible' => $row['identificador_visible'],
                    'es_simulado' => (int) $row['es_simulado'],
                    'titulo_original' => $row['titulo_original'],
                    'idioma_titulo' => $row['idioma_titulo'],
                    'traduccion_titulo' => $row['traduccion_titulo'],
                    'familia_funcional' => $row['familia_funcional'],
                    'nivel' => $row['nivel'],
                    'fuente_id' => $row['cargo_fuente_id'],
                    'fuente_identificador' => $row['cargo_fuente_identificador'],
                    'fuente_tipo' => $row['cargo_fuente_tipo'],
                    'fuente_es_simulada' => $row['cargo_fuente_es_simulada'] === null
                        ? null
                        : (int) $row['cargo_fuente_es_simulada'],
                    'fuente_documento' => $row['cargo_fuente_documento'],
                    'vinculos' => [],
                    'afirmaciones' => [],
                ];
            }

            if ($row['vinculo_id'] !== null) {
                $cargosById[$cargoId]['vinculos'][] = [
                    'vinculo_id' => (int) $row['vinculo_id'],
                    'persona_id' => (int) $row['persona_id'],
                    'persona_identificador_visible' => $row['persona_identificador_visible'],
                    'persona_nombre' => $row['persona_nombre'],
                    'persona_es_simulada' => (int) $row['persona_es_simulada'],
                    'organizacion' => $row['vinculada_organizacion'],
                    'fuente_id' => (int) $row['vinculo_fuente_id'],
                    'fuente_identificador' => $row['vinculo_fuente_identificador'],
                    'fuente_tipo' => $row['vinculo_fuente_tipo'],
                    'fuente_es_simulada' => (int) $row['vinculo_fuente_es_simulada'],
                    'fuente_documento' => $row['vinculo_fuente_documento'],
                ];
            }
        }

        $personasQuery = $pdo->prepare(
            'SELECT
                persona.persona_id,
                persona.identificador_visible,
                persona.nombre,
                persona.es_simulada,
                persona.fuente_id AS persona_fuente_id,
                persona_fuente.tipo_fuente AS persona_fuente_tipo,
                persona_fuente.identificador_visible AS persona_fuente_identificador,
                persona_fuente.es_simulada AS persona_fuente_es_simulada,
                persona_fuente.enlace_o_documento AS persona_fuente_documento,
                vinculo.vinculo_id,
                vinculo.cargo_id,
                organizacion.razon_social AS vinculada_organizacion,
                cargo.identificador_visible AS cargo_identificador_visible,
                cargo.es_simulado AS cargo_es_simulado,
                cargo.titulo_original AS cargo_titulo_original,
                cargo.traduccion_titulo AS cargo_traduccion_titulo,
                vinculo_fuente.fuente_id AS vinculo_fuente_id,
                vinculo_fuente.identificador_visible AS vinculo_fuente_identificador,
                vinculo_fuente.tipo_fuente AS vinculo_fuente_tipo,
                vinculo_fuente.es_simulada AS vinculo_fuente_es_simulada,
                vinculo_fuente.enlace_o_documento AS vinculo_fuente_documento
             FROM personas AS persona
             LEFT JOIN fuentes AS persona_fuente
                ON persona_fuente.fuente_id = persona.fuente_id
             LEFT JOIN vinculos AS vinculo
                ON vinculo.persona_id = persona.persona_id
               AND vinculo.organizacion_id = :organizacion_id
               AND EXISTS (
                    SELECT 1
                    FROM fuentes AS fuente_scope
                    WHERE fuente_scope.fuente_id = vinculo.fuente_id
                      AND fuente_scope.es_simulada = :persona_link_fuente_es_simulada
               )
               AND (
                    vinculo.cargo_id IS NULL
                    OR EXISTS (
                        SELECT 1
                        FROM cargos AS cargo_scope
                        WHERE cargo_scope.cargo_id = vinculo.cargo_id
                          AND cargo_scope.es_simulado = :persona_link_cargo_es_simulado
                    )
               )
             LEFT JOIN organizaciones AS organizacion
                ON organizacion.organizacion_id = vinculo.organizacion_id
             LEFT JOIN cargos AS cargo
                ON cargo.cargo_id = vinculo.cargo_id
             LEFT JOIN fuentes AS vinculo_fuente
                ON vinculo_fuente.fuente_id = vinculo.fuente_id
             WHERE ' . OrganizationScope::personPredicate() . '
             ORDER BY persona.persona_id, vinculo.vinculo_id'
        );
        $personasQuery->execute(array_merge(
            [':organizacion_id' => $organizacionId],
            OrganizationScope::personParameters($organizacionId, $organizationIsSimulated),
            [
                ':persona_link_fuente_es_simulada' => $organizationIsSimulated,
                ':persona_link_cargo_es_simulado' => $organizationIsSimulated,
            ]
        ));

        foreach ($personasQuery->fetchAll() as $row) {
            $personaId = (int) $row['persona_id'];
            if (!isset($personasById[$personaId])) {
                $personasById[$personaId] = [
                    'persona_id' => $personaId,
                    'identificador_visible' => $row['identificador_visible'],
                    'nombre' => $row['nombre'],
                    'es_simulada' => (int) $row['es_simulada'],
                    'fuente_id' => $row['persona_fuente_id'],
                    'fuente_tipo' => $row['persona_fuente_tipo'],
                    'fuente_identificador' => $row['persona_fuente_identificador'],
                    'fuente_es_simulada' => $row['persona_fuente_es_simulada'] === null
                        ? null
                        : (int) $row['persona_fuente_es_simulada'],
                    'fuente_documento' => $row['persona_fuente_documento'],
                    'vinculos' => [],
                ];
            }

            if ($row['vinculo_id'] !== null) {
                $personasById[$personaId]['vinculos'][] = [
                    'vinculo_id' => (int) $row['vinculo_id'],
                    'cargo_id' => $row['cargo_id'] === null ? null : (int) $row['cargo_id'],
                    'cargo_identificador_visible' => $row['cargo_identificador_visible'],
                    'cargo_es_simulado' => $row['cargo_es_simulado'] === null
                        ? null
                        : (int) $row['cargo_es_simulado'],
                    'cargo_titulo_original' => $row['cargo_titulo_original'],
                    'cargo_traduccion_titulo' => $row['cargo_traduccion_titulo'],
                    'organizacion' => $row['vinculada_organizacion'],
                    'fuente_id' => (int) $row['vinculo_fuente_id'],
                    'fuente_identificador' => $row['vinculo_fuente_identificador'],
                    'fuente_tipo' => $row['vinculo_fuente_tipo'],
                    'fuente_es_simulada' => (int) $row['vinculo_fuente_es_simulada'],
                    'fuente_documento' => $row['vinculo_fuente_documento'],
                ];
            }
        }

        $afirmacionesQuery = $pdo->prepare(
            'SELECT
                afirmacion.afirmacion_id,
                afirmacion.cargo_id,
                afirmacion.sujeto,
                afirmacion.atributo,
                afirmacion.valor,
                afirmacion.estado_evidencia,
                afirmacion.estado_vigencia,
                afirmacion.version,
                afirmacion.es_historico,
                afirmacion.fuente_id AS fuente_principal_id,
                fuente.fuente_id AS fuente_asociada_id,
                fuente.identificador_visible AS fuente_identificador_visible,
                fuente.tipo_fuente,
                fuente.es_simulada,
                fuente.enlace_o_documento,
                asociacion.resultado_revision_independencia
             FROM afirmaciones AS afirmacion
             INNER JOIN organizaciones AS organizacion_afirmacion
                ON organizacion_afirmacion.organizacion_id = afirmacion.organizacion_id
             INNER JOIN fuentes AS fuente_principal
                ON fuente_principal.fuente_id = afirmacion.fuente_id
             INNER JOIN afirmacion_fuente AS asociacion
                ON asociacion.afirmacion_id = afirmacion.afirmacion_id
             INNER JOIN fuentes AS fuente
                ON fuente.fuente_id = asociacion.fuente_id
             WHERE afirmacion.organizacion_id = :organizacion_id
               AND afirmacion.cargo_id IS NOT NULL
               AND fuente_principal.es_simulada = organizacion_afirmacion.es_simulada
               AND fuente.es_simulada = organizacion_afirmacion.es_simulada
             ORDER BY afirmacion.cargo_id, afirmacion.version, afirmacion.afirmacion_id, fuente.fuente_id'
        );
        $afirmacionesQuery->execute([':organizacion_id' => $organizacionId]);
        $afirmacionesById = [];
        $activeCargoClaimKeys = [];
        $skipAfirmaciones = [];
        $appendUniqueSource = static function (array &$afirmacion, array $source): void {
            foreach ($afirmacion['fuentes'] as $existingSource) {
                if ($existingSource['fuente_id'] === $source['fuente_id']) {
                    return;
                }
            }
            $afirmacion['fuentes'][] = $source;
        };

        foreach ($afirmacionesQuery->fetchAll() as $row) {
            $afirmacionId = (int) $row['afirmacion_id'];
            $source = [
                'fuente_id' => (int) $row['fuente_asociada_id'],
                'identificador_visible' => $row['fuente_identificador_visible'],
                'tipo_fuente' => $row['tipo_fuente'],
                'es_simulada' => (int) $row['es_simulada'],
                'enlace_o_documento' => $row['enlace_o_documento'],
                'resultado_revision_independencia' => $row['resultado_revision_independencia'],
                'es_principal' => (int) $row['fuente_asociada_id'] === (int) $row['fuente_principal_id'],
            ];
            if (isset($skipAfirmaciones[$afirmacionId])) {
                $appendUniqueSource(
                    $afirmacionesById[$skipAfirmaciones[$afirmacionId]],
                    $source
                );
                continue;
            }
            if (!isset($afirmacionesById[$afirmacionId])) {
                $claimKey = null;
                if ((int) $row['es_historico'] === 0) {
                    $claimKey = (int) $row['cargo_id'] . '|' . mb_strtolower(
                        trim(preg_replace('/[\p{Z}\s]+/u', ' ', $row['sujeto'] . '|' . $row['atributo'] . '|' . $row['valor'])),
                        'UTF-8'
                    );
                    if (isset($activeCargoClaimKeys[$claimKey])) {
                        $skipAfirmaciones[$afirmacionId] = $activeCargoClaimKeys[$claimKey];
                        $appendUniqueSource(
                            $afirmacionesById[$activeCargoClaimKeys[$claimKey]],
                            $source
                        );
                        continue;
                    }
                    $activeCargoClaimKeys[$claimKey] = $afirmacionId;
                }

                $afirmacionesById[$afirmacionId] = [
                    'cargo_id' => (int) $row['cargo_id'],
                    'sujeto' => $row['sujeto'],
                    'atributo' => $row['atributo'],
                    'valor' => $row['valor'],
                    'estado_evidencia' => $row['estado_evidencia'],
                    'estado_vigencia' => $row['estado_vigencia'],
                    'version' => (int) $row['version'],
                    'es_historico' => (int) $row['es_historico'],
                    'fuente_principal_id' => (int) $row['fuente_principal_id'],
                    'fuentes' => [],
                ];
            }

            $appendUniqueSource($afirmacionesById[$afirmacionId], $source);
        }

        foreach ($afirmacionesById as $afirmacion) {
            if (isset($cargosById[$afirmacion['cargo_id']])) {
                $cargosById[$afirmacion['cargo_id']]['afirmaciones'][] = $afirmacion;
            }
        }

        $evidenciaDestacadaQuery = $pdo->prepare(
            'SELECT
                afirmacion.afirmacion_id,
                afirmacion.sujeto,
                afirmacion.atributo,
                afirmacion.valor,
                afirmacion.estado_evidencia,
                afirmacion.estado_vigencia,
                afirmacion.version,
                afirmacion.fuente_id AS fuente_principal_id,
                fuente.fuente_id AS fuente_asociada_id,
                fuente.identificador_visible AS fuente_identificador_visible,
                fuente.tipo_fuente,
                fuente.es_simulada,
                fuente.enlace_o_documento,
                asociacion.resultado_revision_independencia
             FROM afirmaciones AS afirmacion
             INNER JOIN organizaciones AS organizacion_afirmacion
                ON organizacion_afirmacion.organizacion_id = afirmacion.organizacion_id
             INNER JOIN fuentes AS fuente_principal
                ON fuente_principal.fuente_id = afirmacion.fuente_id
             INNER JOIN afirmacion_fuente AS asociacion
                ON asociacion.afirmacion_id = afirmacion.afirmacion_id
             INNER JOIN fuentes AS fuente
                ON fuente.fuente_id = asociacion.fuente_id
             WHERE afirmacion.organizacion_id = :organizacion_id
               AND afirmacion.es_historico = 0
               AND afirmacion.estado_evidencia IN (:estado_confirmado, :estado_sugerido)
               AND fuente_principal.es_simulada = organizacion_afirmacion.es_simulada
               AND fuente.es_simulada = organizacion_afirmacion.es_simulada
             ORDER BY afirmacion.estado_evidencia, afirmacion.afirmacion_id, fuente.fuente_id'
        );
        $evidenciaDestacadaQuery->execute([
            ':organizacion_id' => $organizacionId,
            ':estado_confirmado' => 'Confirmado por el cliente',
            ':estado_sugerido' => 'Sugerido por PREVERIX',
        ]);

        foreach ($evidenciaDestacadaQuery->fetchAll() as $row) {
            $afirmacionId = (int) $row['afirmacion_id'];
            if (!isset($featuredEvidence[$row['estado_evidencia']][$afirmacionId])) {
                $featuredEvidence[$row['estado_evidencia']][$afirmacionId] = [
                    'sujeto' => $row['sujeto'],
                    'atributo' => $row['atributo'],
                    'valor' => $row['valor'],
                    'estado_evidencia' => $row['estado_evidencia'],
                    'estado_vigencia' => $row['estado_vigencia'],
                    'version' => (int) $row['version'],
                    'fuente_principal_id' => (int) $row['fuente_principal_id'],
                    'fuentes' => [],
                ];
            }

            $featuredEvidence[$row['estado_evidencia']][$afirmacionId]['fuentes'][] = [
                'fuente_id' => (int) $row['fuente_asociada_id'],
                'identificador_visible' => $row['fuente_identificador_visible'],
                'tipo_fuente' => $row['tipo_fuente'],
                'es_simulada' => (int) $row['es_simulada'],
                'enlace_o_documento' => $row['enlace_o_documento'],
                'resultado_revision_independencia' => $row['resultado_revision_independencia'],
                'es_principal' => (int) $row['fuente_asociada_id'] === (int) $row['fuente_principal_id'],
            ];
        }

        foreach ($featuredEvidence as $estado => $afirmaciones) {
            $featuredEvidence[$estado] = reset($afirmaciones);
        }

        $vinculosQuery = $pdo->prepare(
            'SELECT COUNT(*) AS total
             FROM vinculos AS vinculo
             INNER JOIN organizaciones AS organizacion
                ON organizacion.organizacion_id = vinculo.organizacion_id
             INNER JOIN personas AS persona
                ON persona.persona_id = vinculo.persona_id
             INNER JOIN fuentes AS fuente
                ON fuente.fuente_id = vinculo.fuente_id
             LEFT JOIN cargos AS cargo
                ON cargo.cargo_id = vinculo.cargo_id
             WHERE vinculo.organizacion_id = :organizacion_id
               AND persona.es_simulada = :persona_es_simulada
               AND fuente.es_simulada = :fuente_es_simulada
               AND (vinculo.cargo_id IS NULL OR cargo.es_simulado = :cargo_es_simulado)'
        );
        $vinculosQuery->execute([
            ':organizacion_id' => $organizacionId,
            ':persona_es_simulada' => $organizationIsSimulated,
            ':fuente_es_simulada' => $organizationIsSimulated,
            ':cargo_es_simulado' => $organizationIsSimulated,
        ]);
        $linkCount = (int) $vinculosQuery->fetchColumn();
    }
} catch (RuntimeException $exception) {
    $connectionError = $exception->getMessage();
} catch (PDOException $exception) {
    error_log('[PREVERIX] Error al consultar el directorio: ' . $exception->getMessage());
    $connectionError = 'No fue posible consultar el directorio. Revisa la conexión local con MySQL.';
}

$cargos = array_values($cargosById);
$personas = array_values($personasById);
$buildFilterOptions = static function (array $values): array {
    $options = [];
    foreach ($values as $value) {
        $filterValue = $value === null ? 'N:' : 'V:' . (string) $value;
        $options[$filterValue] = [
            'value' => $filterValue,
            'label' => $value === null ? 'No consignado' : (string) $value,
        ];
    }

    $options = array_values($options);
    usort($options, static fn (array $left, array $right): int => strnatcasecmp($left['label'], $right['label']));
    return $options;
};
$familias = $buildFilterOptions(array_column($cargos, 'familia_funcional'));
$niveles = $buildFilterOptions(array_column($cargos, 'nivel'));

require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">P2 · DIRECTORIO</div>
        <h1>Directorio</h1>
        <p>Consulta cargos, personas y vínculos registrados para la organización seleccionada.</p>
    </div>
    <?php if ($expediente !== null && $organizacionId === (int) $expediente['organizacion_id']): ?>
        <div class="record-chip">
            <span class="record-chip-label">EXPEDIENTE</span>
            <strong>#<?= e((int) $expediente['expediente_id']) ?></strong>
        </div>
    <?php endif; ?>
</section>

<?php if ($connectionError === null && count($organizacionesDisponibles) > 1): ?>
    <section class="directory-filter-card" aria-label="Seleccionar organización">
        <form method="get" action="index.php" class="directory-filter-grid">
            <input type="hidden" name="page" value="directorio">
            <div class="directory-filter-group">
                <label for="directory-organization">Organización consultada</label>
                <select id="directory-organization" name="organizacion_id">
                    <?php foreach ($organizacionesDisponibles as $organizacionDisponible): ?>
                        <?php
                        $organizacionDisponibleId = (int) $organizacionDisponible['organizacion_id'];
                        $organizacionDisponibleNombre = $organizacionDisponible['nombre_comercial']
                            ?: $organizacionDisponible['razon_social'];
                        ?>
                        <option value="<?= e($organizacionDisponibleId) ?>"
                            <?= $organizacionId === $organizacionDisponibleId ? 'selected' : '' ?>>
                            <?= e((string) $organizacionDisponibleNombre) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="directory-filter-group">
                <span class="directory-record-meta">Los vínculos y las afirmaciones se consultan por separado para cada organización.</span>
                <button class="button button-primary" type="submit">Consultar organización</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if ($connectionError !== null): ?>
    <section class="empty-state" role="alert">
        <div class="empty-icon" aria-hidden="true">!</div>
        <h2>No se pudo consultar el directorio</h2>
        <p><?= e($connectionError) ?></p>
        <p class="muted">No se muestran datos de ejemplo como sustituto de los registros reales.</p>
    </section>
<?php elseif ($organizacion === null): ?>
    <section class="empty-state" role="status">
        <div class="empty-icon" aria-hidden="true">—</div>
        <h2>No hay un expediente disponible</h2>
        <p>El directorio consulta los registros asociados al expediente existente y no crea datos automáticamente.</p>
    </section>
<?php else: ?>
    <div class="directory-summary">
        <section class="directory-count-card">
            <span class="summary-label">CARGOS REGISTRADOS</span>
            <strong><?= e(count($cargos)) ?></strong>
            <span>Incluye cargos sin titular asociado.</span>
        </section>
        <section class="directory-count-card">
            <span class="summary-label">PERSONAS REGISTRADAS</span>
            <strong><?= e(count($personas)) ?></strong>
            <span>Las personas simuladas se identifican con DEMO-.</span>
        </section>
        <section class="directory-count-card">
            <span class="summary-label">VÍNCULOS REGISTRADOS</span>
            <strong><?= e($linkCount) ?></strong>
            <span>Persona, organización y cargo son datos separados.</span>
        </section>
    </div>

    <div class="directory-disclaimer">
        <strong>Datos de demostración identificados</strong>
        <p>Los registros SIMULADO/DEMO- son ficticios y no afirman que esas personas trabajen en la organización consultada. La falta de un vínculo o cargo registrado no demuestra que una persona o cargo no exista.</p>
    </div>

    <section class="directory-filter-card" data-directory-filters>
        <div class="directory-filter-heading">
            <div>
                <span class="eyebrow">BÚSQUEDA Y FILTROS</span>
                <h2>Explorar el directorio</h2>
            </div>
            <button class="button button-secondary" type="button" data-directory-reset>Restablecer filtros</button>
        </div>
        <div class="directory-filter-grid">
            <div class="directory-filter-group directory-search-group">
                <label for="directory-search">Título de cargo o identificador de persona</label>
                <input id="directory-search" type="search" autocomplete="off" placeholder="Ej.: Supply Chain o DEMO-P007">
            </div>
            <div class="directory-filter-group">
                <label for="directory-family">Familia funcional</label>
                <select id="directory-family">
                    <option value="">Todas las familias</option>
                    <?php foreach ($familias as $familia): ?>
                        <option value="<?= e($familia['value']) ?>"><?= e($familia['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="directory-filter-group">
                <label for="directory-level">Nivel</label>
                <select id="directory-level">
                    <option value="">Todos los niveles</option>
                    <?php foreach ($niveles as $nivel): ?>
                        <option value="<?= e($nivel['value']) ?>"><?= e($nivel['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="directory-filter-group">
                <label for="directory-evidence">Estado de evidencia</label>
                <select id="directory-evidence">
                    <option value="">Todos los estados</option>
                    <?php foreach ($evidenceClassMap as $estado => $className): ?>
                        <option value="<?= e($estado) ?>"><?= e($estado) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="directory-filter-group">
                <label for="directory-vigency">Estado de vigencia</label>
                <select id="directory-vigency">
                    <option value="">Todos los estados</option>
                    <?php foreach ($vigencyClassMap as $estado => $className): ?>
                        <option value="<?= e($estado) ?>"><?= e($estado) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <p class="directory-filter-help" data-directory-results aria-live="polite"></p>
        <p class="directory-filter-help">La búsqueda se aplica a cargos y personas. Familia, nivel, evidencia y vigencia filtran los cargos y sus afirmaciones asociadas.</p>
        <p class="directory-filter-help">La pertinencia comercial no se deduce de la familia, el nivel ni el estado de evidencia; el esquema actual no registra un valor independiente para ese atributo.</p>
    </section>

    <section class="directory-section">
        <div class="directory-section-heading">
            <div>
                <span class="eyebrow">CARGOS</span>
                <h2>Cargos registrados</h2>
            </div>
            <span class="directory-section-count"><?= e(count($cargos)) ?> registros</span>
        </div>
        <div class="directory-table-wrap">
            <table class="directory-table">
                <caption class="visually-hidden">Cargos registrados, vínculos y afirmaciones asociadas</caption>
                <thead>
                <tr>
                    <th scope="col">Cargo</th>
                    <th scope="col">Familia y nivel</th>
                    <th scope="col">Pertinencia comercial</th>
                    <th scope="col">Vínculo / titular</th>
                    <th scope="col">Fuente y evidencia</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($cargos as $cargo): ?>
                    <?php
                    $searchValues = [
                        $cargo['titulo_original'],
                        $cargo['traduccion_titulo'],
                        $cargo['identificador_visible'],
                    ];
                    foreach ($cargo['vinculos'] as $cargoVinculo) {
                        $searchValues[] = $cargoVinculo['persona_identificador_visible'];
                    }
                    $searchText = implode(' ', array_filter(
                        $searchValues,
                        static fn ($value): bool => is_string($value) && $value !== ''
                    ));
                    $assertionPairs = [];
                    foreach ($cargo['afirmaciones'] as $cargoAfirmacion) {
                        $assertionPairs[] = $cargoAfirmacion['estado_evidencia']
                            . '::'
                            . $cargoAfirmacion['estado_vigencia'];
                    }
                    $assertionPairs = array_values(array_unique($assertionPairs));
                    ?>
                    <tr data-directory-cargo
                        data-search="<?= e($searchText) ?>"
                        data-family="<?= e($cargo['familia_funcional'] === null ? 'N:' : 'V:' . (string) $cargo['familia_funcional']) ?>"
                        data-level="<?= e($cargo['nivel'] === null ? 'N:' : 'V:' . (string) $cargo['nivel']) ?>"
                        data-assertion-pairs="<?= e(implode('||', $assertionPairs)) ?>">
                        <td>
                            <div class="directory-record-title"><?= e((string) $cargo['titulo_original']) ?></div>
                            <span class="directory-record-meta">Título original · <?= e((string) $cargo['idioma_titulo']) ?></span>
                            <?php if ((int) $cargo['es_simulado'] === 1): ?>
                                <span class="simulation-badge">SIMULADO</span>
                            <?php endif; ?>
                            <?php if ($cargo['identificador_visible'] !== null): ?>
                                <span class="directory-identifier"><?= e((string) $cargo['identificador_visible']) ?></span>
                            <?php endif; ?>
                            <a class="button button-secondary directory-detail-link"
                               href="index.php?page=evidencias&amp;tipo=cargo&amp;id=<?= e($cargo['cargo_id']) ?>&amp;organizacion_id=<?= e($organizacionId) ?>">
                                Ver detalle con evidencia
                            </a>
                            <?php if ($cargo['traduccion_titulo'] !== null && $cargo['traduccion_titulo'] !== ''): ?>
                                <div class="directory-translation">
                                    <span>Traducción</span>
                                    <strong><?= e((string) $cargo['traduccion_titulo']) ?></strong>
                                </div>
                            <?php endif; ?>
                            <?php if ($cargo['fuente_id'] !== null): ?>
                                <details class="directory-source-details">
                                    <summary>Fuente del registro · #<?= e((int) $cargo['fuente_id']) ?></summary>
                                    <div class="directory-source-entry">
                                        <span class="source-type"><?= e((string) $cargo['fuente_tipo']) ?></span>
                                        <?php if ((int) $cargo['fuente_es_simulada'] === 1): ?>
                                            <span class="simulation-badge">SIMULADO</span>
                                        <?php endif; ?>
                                        <?php if ($cargo['fuente_identificador'] !== null): ?>
                                            <span class="directory-identifier"><?= e((string) $cargo['fuente_identificador']) ?></span>
                                        <?php endif; ?>
                                        <p><?= e((string) $cargo['fuente_documento']) ?></p>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="directory-family"><?= $cargo['familia_funcional'] === null ? 'No consignado' : e((string) $cargo['familia_funcional']) ?></span>
                            <span class="directory-level"><?= $cargo['nivel'] === null ? 'No consignado' : e((string) $cargo['nivel']) ?></span>
                        </td>
                        <td>
                            <span class="relevance-not-recorded">No registrada</span>
                            <span class="directory-record-meta">No se infiere desde el cargo ni su evidencia.</span>
                        </td>
                        <td>
                            <?php if ($cargo['vinculos'] !== []): ?>
                                <ul class="directory-link-list">
                                    <?php foreach ($cargo['vinculos'] as $cargoVinculo): ?>
                                        <li>
                                            <strong><?= e((string) $cargoVinculo['persona_nombre']) ?></strong>
                                            <span class="directory-record-meta"><?= e((string) $cargoVinculo['persona_identificador_visible']) ?></span>
                                            <?php if ((int) $cargoVinculo['persona_es_simulada'] === 1): ?>
                                                <span class="simulation-badge">SIMULADO</span>
                                            <?php endif; ?>
                                            <span class="directory-link-org">Vínculo con <?= e((string) $cargoVinculo['organizacion']) ?></span>
                                            <?php if ((int) $cargoVinculo['fuente_es_simulada'] === 1): ?>
                                                <span class="directory-record-meta">Fuente del vínculo: <?= e((string) $cargoVinculo['fuente_identificador']) ?></span>
                                                <span class="simulation-badge">SIMULADO</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="empty-relation">Sin titular registrado</span>
                                <span class="directory-record-meta">La ausencia de vínculo no demuestra que no exista una persona.</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($cargo['afirmaciones'] !== []): ?>
                                <ul class="directory-claim-list">
                                    <?php foreach ($cargo['afirmaciones'] as $cargoAfirmacion): ?>
                                        <li class="directory-claim">
                                            <span class="directory-claim-heading"><?= e((string) $cargoAfirmacion['atributo']) ?> · v<?= e((int) $cargoAfirmacion['version']) ?></span>
                                            <p><?= e((string) $cargoAfirmacion['valor']) ?></p>
                                            <div class="status-list">
                                                <span class="status-badge evidence-<?= e($evidenceClassMap[$cargoAfirmacion['estado_evidencia']] ?? 'unknown') ?>">
                                                    <?= e((string) $cargoAfirmacion['estado_evidencia']) ?>
                                                </span>
                                                <span class="status-badge vigency-<?= e($vigencyClassMap[$cargoAfirmacion['estado_vigencia']] ?? 'unknown') ?>">
                                                    <?= e((string) $cargoAfirmacion['estado_vigencia']) ?>
                                                </span>
                                                <?php if ((int) $cargoAfirmacion['es_historico'] === 1): ?>
                                                    <span class="history-badge">VERSIÓN HISTÓRICA</span>
                                                <?php endif; ?>
                                            </div>
                                            <ul class="directory-source-list">
                                                <?php foreach ($cargoAfirmacion['fuentes'] as $afirmacionFuente): ?>
                                                    <li>
                                                        <span class="source-type"><?= $afirmacionFuente['es_principal'] ? 'Fuente principal' : 'Fuente asociada' ?> · <?= e((string) $afirmacionFuente['tipo_fuente']) ?></span>
                                                        <?php if ($afirmacionFuente['es_simulada'] === 1): ?>
                                                            <span class="simulation-badge">SIMULADO</span>
                                                        <?php endif; ?>
                                                        <?php if ($afirmacionFuente['identificador_visible'] !== null): ?>
                                                            <span class="directory-identifier"><?= e((string) $afirmacionFuente['identificador_visible']) ?></span>
                                                        <?php endif; ?>
                                                        <span class="directory-source-document"><?= e((string) $afirmacionFuente['enlace_o_documento']) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="directory-record-meta">Sin afirmaciones asociadas al cargo.</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="directory-no-results" data-cargo-empty hidden>
                    <td colspan="5">No hay cargos que coincidan con los filtros seleccionados.</td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="directory-section">
        <div class="directory-section-heading">
            <div>
                <span class="eyebrow">PERSONAS</span>
                <h2>Personas ficticias registradas</h2>
            </div>
            <span class="directory-section-count"><?= e(count($personas)) ?> registros</span>
        </div>
        <div class="directory-people-grid">
            <?php foreach ($personas as $persona): ?>
                <?php
                $personaHasKnownCargo = false;
                foreach ($persona['vinculos'] as $personaVinculo) {
                    if ($personaVinculo['cargo_id'] !== null) {
                        $personaHasKnownCargo = true;
                        break;
                    }
                }
                ?>
                <article class="person-card" data-directory-person
                         data-search="<?= e((string) $persona['identificador_visible'] . ' ' . (string) $persona['nombre']) ?>">
                    <div class="person-card-heading">
                        <div>
                            <h3><?= e((string) $persona['nombre']) ?></h3>
                            <span class="directory-identifier"><?= e((string) $persona['identificador_visible']) ?></span>
                        </div>
                        <?php if ((int) $persona['es_simulada'] === 1): ?>
                            <span class="simulation-badge">SIMULADO</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($persona['fuente_id'] !== null): ?>
                        <div class="person-source">
                            <span class="source-type"><?= e((string) $persona['fuente_tipo']) ?></span>
                            <?php if ($persona['fuente_es_simulada'] === 1): ?>
                                <span class="simulation-badge">SIMULADO</span>
                            <?php endif; ?>
                            <?php if ($persona['fuente_identificador'] !== null): ?>
                                <span class="directory-identifier"><?= e((string) $persona['fuente_identificador']) ?></span>
                            <?php endif; ?>
                            <p><?= e((string) $persona['fuente_documento']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($persona['vinculos'] !== []): ?>
                        <ul class="person-link-list">
                            <?php foreach ($persona['vinculos'] as $personaVinculo): ?>
                                <li>
                                    <span class="relationship-label">VÍNCULO · #<?= e((int) $personaVinculo['vinculo_id']) ?></span>
                                    <strong><?= e((string) $personaVinculo['organizacion']) ?></strong>
                                    <?php if ($personaVinculo['cargo_id'] !== null): ?>
                                        <span><?= e((string) $personaVinculo['cargo_titulo_original']) ?></span>
                                        <?php if ($personaVinculo['cargo_traduccion_titulo'] !== null): ?>
                                            <span class="directory-record-meta">Traducción: <?= e((string) $personaVinculo['cargo_traduccion_titulo']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($personaVinculo['cargo_es_simulado'] === 1): ?>
                                            <span class="simulation-badge">SIMULADO</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="empty-relation">Sin cargo conocido</span>
                                        <span class="directory-record-meta">El vínculo existe; no se ha asociado un cargo.</span>
                                    <?php endif; ?>
                                    <?php if ($personaVinculo['fuente_es_simulada'] === 1): ?>
                                        <span class="directory-record-meta">Fuente del vínculo: <?= e((string) $personaVinculo['fuente_identificador']) ?></span>
                                        <span class="simulation-badge">SIMULADO</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <span class="empty-relation">Sin vínculo registrado</span>
                        <p class="directory-record-meta">La ausencia de vínculo no demuestra que la persona no exista.</p>
                    <?php endif; ?>
                    <?php if (!$personaHasKnownCargo && $persona['vinculos'] !== []): ?>
                        <p class="person-no-role-note">Sin cargo conocido en los vínculos registrados.</p>
                    <?php endif; ?>
                    <a class="button button-secondary directory-detail-link"
                       href="index.php?page=evidencias&amp;tipo=persona&amp;id=<?= e($persona['persona_id']) ?>&amp;organizacion_id=<?= e($organizacionId) ?>">
                        Ver detalle con evidencia
                    </a>
                </article>
            <?php endforeach; ?>
            <div class="directory-no-results person-no-results" data-person-empty hidden>
                No hay personas que coincidan con la búsqueda.
            </div>
        </div>
    </section>

    <section class="directory-section evidence-showcase">
        <div class="directory-section-heading">
            <div>
                <span class="eyebrow">EVIDENCIA EN EL EXPEDIENTE</span>
                <h2>Estados distintos, respaldo visible</h2>
            </div>
        </div>
        <p class="directory-section-intro">Ejemplos consultados desde la base. Una sugerencia no es un hecho confirmado; las afirmaciones simuladas se señalan de forma explícita.</p>
        <div class="featured-evidence-grid">
            <?php foreach (['Confirmado por el cliente', 'Sugerido por PREVERIX'] as $estadoDestacado): ?>
                <?php $afirmacionDestacada = $featuredEvidence[$estadoDestacado] ?? null; ?>
                <?php
                $afirmacionDestacadaEsSimulada = false;
                if ($afirmacionDestacada !== null) {
                    foreach ($afirmacionDestacada['fuentes'] as $fuenteDestacada) {
                        if ($fuenteDestacada['es_simulada'] === 1) {
                            $afirmacionDestacadaEsSimulada = true;
                            break;
                        }
                    }
                }
                ?>
                <article class="featured-evidence-card <?= $estadoDestacado === 'Sugerido por PREVERIX' ? 'featured-evidence-suggested' : 'featured-evidence-confirmed' ?>">
                    <div class="featured-evidence-header">
                        <span class="status-badge evidence-<?= e($evidenceClassMap[$estadoDestacado]) ?>"><?= e($estadoDestacado) ?></span>
                        <?php if ($afirmacionDestacadaEsSimulada): ?>
                            <span class="simulation-badge">SIMULADO</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($afirmacionDestacada !== null): ?>
                        <strong><?= e((string) $afirmacionDestacada['sujeto']) ?> · <?= e((string) $afirmacionDestacada['atributo']) ?></strong>
                        <p><?= e((string) $afirmacionDestacada['valor']) ?></p>
                        <span class="status-badge vigency-<?= e($vigencyClassMap[$afirmacionDestacada['estado_vigencia']] ?? 'unknown') ?>">
                            <?= e((string) $afirmacionDestacada['estado_vigencia']) ?>
                        </span>
                        <ul class="directory-source-list">
                            <?php foreach ($afirmacionDestacada['fuentes'] as $afirmacionFuente): ?>
                                <li>
                                    <span class="source-type"><?= $afirmacionFuente['es_principal'] ? 'Fuente principal' : 'Fuente asociada' ?> · <?= e((string) $afirmacionFuente['tipo_fuente']) ?></span>
                                    <?php if ($afirmacionFuente['es_simulada'] === 1): ?>
                                        <span class="simulation-badge">SIMULADO</span>
                                    <?php endif; ?>
                                    <?php if ($afirmacionFuente['identificador_visible'] !== null): ?>
                                        <span class="directory-identifier"><?= e((string) $afirmacionFuente['identificador_visible']) ?></span>
                                    <?php endif; ?>
                                    <span class="directory-source-document"><?= e((string) $afirmacionFuente['enlace_o_documento']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>No se encontró una afirmación registrada con este estado.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="state-legends">
            <div>
                <h3>Estados oficiales de evidencia</h3>
                <div class="status-list">
                    <?php foreach ($evidenceClassMap as $estado => $className): ?>
                        <span class="status-badge evidence-<?= e($className) ?>"><?= e($estado) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <h3>Estados oficiales de vigencia</h3>
                <div class="status-list">
                    <?php foreach ($vigencyClassMap as $estado => $className): ?>
                        <span class="status-badge vigency-<?= e($className) ?>"><?= e($estado) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>
<?php
require dirname(__DIR__) . '/includes/footer.php';
