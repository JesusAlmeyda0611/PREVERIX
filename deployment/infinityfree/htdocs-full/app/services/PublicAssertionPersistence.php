<?php
declare(strict_types=1);

require_once __DIR__ . '/PublicDemoGuard.php';

final class PublicAssertionPersistence
{
    public static function store(PDO $pdo, array $parameters): int
    {
        $organizationId = (int) $parameters['organizacion_id'];
        $expeditionId = (int) $parameters['expediente_id'];
        $sourceId = (int) $parameters['fuente_id'];
        $previousId = $parameters['afirmacion_anterior_id'];
        $sourceIds = array_values(array_map(
            static fn (array $association): int => (int) $association['fuente_id'],
            $parameters['fuentes']
        ));

        PublicDemoGuard::assertDemoScope($pdo, $organizationId, $expeditionId);
        PublicDemoGuard::assertDemoSources($pdo, array_values(array_unique([
            $sourceId,
            ...$sourceIds,
        ])));

        if ($parameters['estado_evidencia'] === 'Confirmado por el cliente') {
            throw new RuntimeException('La demo pública no permite confirmar hechos reales.');
        }

        if ($pdo->inTransaction() || !$pdo->beginTransaction()) {
            throw new RuntimeException('No se pudo iniciar la transacción de afirmación.');
        }

        try {
            $version = 1;
            if ($previousId !== null) {
                $previousId = (int) $previousId;
                $lockSuffix = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                    ? ' FOR UPDATE'
                    : '';
                $previousStatement = $pdo->prepare(
                    'SELECT afirmacion_id, organizacion_id, expediente_id, version,
                            estado_vigencia, es_historico
                       FROM afirmaciones
                      WHERE afirmacion_id = :afirmacion_id
                      ' . $lockSuffix
                );
                $previousStatement->execute([':afirmacion_id' => $previousId]);
                $previous = $previousStatement->fetch(PDO::FETCH_ASSOC);
                $previousStatement->closeCursor();

                if (!is_array($previous)
                    || (int) $previous['organizacion_id'] !== $organizationId
                    || (int) $previous['expediente_id'] !== $expeditionId
                    || (int) $previous['es_historico'] !== 0
                    || (string) $previous['estado_vigencia'] === 'Histórico'
                ) {
                    throw new RuntimeException('La versión anterior ya no está vigente.');
                }
                $version = (int) $previous['version'] + 1;
            }

            $duplicateStatement = $pdo->prepare(
                'SELECT afirmacion_id
                   FROM afirmaciones
                  WHERE organizacion_id = :organizacion_id
                    AND expediente_id = :expediente_id
                    AND fuente_id = :fuente_id
                    AND sujeto = :sujeto
                    AND atributo = :atributo
                    AND valor = :valor
                    AND es_historico = 0
                  LIMIT 1'
            );
            $duplicateStatement->execute([
                ':organizacion_id' => $organizationId,
                ':expediente_id' => $expeditionId,
                ':fuente_id' => $sourceId,
                ':sujeto' => $parameters['sujeto'],
                ':atributo' => $parameters['atributo'],
                ':valor' => $parameters['valor'],
            ]);
            $duplicate = $duplicateStatement->fetchColumn();
            $duplicateStatement->closeCursor();
            if ($duplicate !== false && $previousId === null) {
                throw new RuntimeException('La afirmación ya existe como versión vigente.');
            }

            if ($previousId !== null) {
                $historyStatement = $pdo->prepare(
                    'UPDATE afirmaciones
                        SET estado_vigencia = :historico,
                            es_historico = 1
                      WHERE afirmacion_id = :afirmacion_id
                        AND es_historico = 0'
                );
                $historyStatement->execute([
                    ':historico' => 'Histórico',
                    ':afirmacion_id' => $previousId,
                ]);
                if ($historyStatement->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo historizar la versión anterior.');
                }
                $historyStatement->closeCursor();
            }

            $insert = $pdo->prepare(
                'INSERT INTO afirmaciones (
                    organizacion_id, expediente_id, fuente_id, afirmacion_anterior_id,
                    cargo_id, celda_matriz_id, sujeto, atributo, valor,
                    estado_evidencia, estado_vigencia, version, fecha_creacion,
                    motivo_correccion, es_historico
                 ) VALUES (
                    :organizacion_id, :expediente_id, :fuente_id, :afirmacion_anterior_id,
                    :cargo_id, :celda_matriz_id, :sujeto, :atributo, :valor,
                    :estado_evidencia, :estado_vigencia, :version, :fecha_creacion,
                    :motivo_correccion, 0
                 )'
            );
            $insert->execute([
                ':organizacion_id' => $organizationId,
                ':expediente_id' => $expeditionId,
                ':fuente_id' => $sourceId,
                ':afirmacion_anterior_id' => $previousId,
                ':cargo_id' => $parameters['cargo_id'],
                ':celda_matriz_id' => $parameters['celda_matriz_id'],
                ':sujeto' => $parameters['sujeto'],
                ':atributo' => $parameters['atributo'],
                ':valor' => $parameters['valor'],
                ':estado_evidencia' => $parameters['estado_evidencia'],
                ':estado_vigencia' => $parameters['estado_vigencia'],
                ':version' => $version,
                ':fecha_creacion' => $parameters['fecha_creacion'],
                ':motivo_correccion' => $parameters['motivo_correccion'],
            ]);
            $assertionId = (int) $pdo->lastInsertId();
            $insert->closeCursor();

            $association = $pdo->prepare(
                'INSERT INTO afirmacion_fuente (
                    afirmacion_id, fuente_id, resultado_revision_independencia,
                    motivo_revision_independencia
                 ) VALUES (
                    :afirmacion_id, :fuente_id, :resultado,
                    :motivo
                 )'
            );
            foreach ($parameters['fuentes'] as $item) {
                $association->execute([
                    ':afirmacion_id' => $assertionId,
                    ':fuente_id' => (int) $item['fuente_id'],
                    ':resultado' => $item['resultado_revision_independencia'],
                    ':motivo' => $item['motivo_revision_independencia'],
                ]);
            }
            $association->closeCursor();

            $pdo->commit();
            return $assertionId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
