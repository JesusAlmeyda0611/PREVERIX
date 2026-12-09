<?php
declare(strict_types=1);

final class ExpeditionIndicators
{
    public static function fetch(PDO $pdo, int $expedienteId, int $organizacionId): array
    {
        return [
            'afirmaciones' => self::count(
                $pdo,
                <<<'SQL'
SELECT COUNT(DISTINCT afirmacion.afirmacion_id)
FROM afirmaciones AS afirmacion
INNER JOIN organizaciones AS organizacion
    ON organizacion.organizacion_id = afirmacion.organizacion_id
INNER JOIN fuentes AS fuente
    ON fuente.fuente_id = afirmacion.fuente_id
LEFT JOIN afirmacion_extraccion AS extraccion
    ON extraccion.afirmacion_id = afirmacion.afirmacion_id
LEFT JOIN cargos AS cargo
    ON cargo.cargo_id = COALESCE(extraccion.cargo_id, afirmacion.cargo_id)
WHERE afirmacion.organizacion_id = :afirmacion_organizacion_id
  AND afirmacion.expediente_id = :afirmacion_expediente_id
  AND organizacion.es_simulada = 0
  AND fuente.es_simulada = 0
  AND afirmacion.es_historico = 0
  AND afirmacion.estado_vigencia <> 'Histórico'
  AND (
      COALESCE(extraccion.cargo_id, afirmacion.cargo_id) IS NULL
      OR cargo.es_simulado = 0
  )
  AND (
      extraccion.afirmacion_id IS NULL
      OR (
          extraccion.es_simulada = 0
          AND (
              extraccion.persona_id IS NULL
              OR EXISTS (
                  SELECT 1
                  FROM personas AS persona
                  WHERE persona.persona_id = extraccion.persona_id
                    AND persona.es_simulada = 0
              )
          )
          AND (
              extraccion.vinculo_id IS NULL
              OR EXISTS (
                  SELECT 1
                  FROM vinculos AS vinculo
                  INNER JOIN organizaciones AS vinculo_organizacion
                      ON vinculo_organizacion.organizacion_id = vinculo.organizacion_id
                  INNER JOIN fuentes AS vinculo_fuente
                      ON vinculo_fuente.fuente_id = vinculo.fuente_id
                  INNER JOIN personas AS vinculo_persona
                      ON vinculo_persona.persona_id = vinculo.persona_id
                  LEFT JOIN cargos AS vinculo_cargo
                      ON vinculo_cargo.cargo_id = vinculo.cargo_id
                  WHERE vinculo.vinculo_id = extraccion.vinculo_id
                    AND vinculo.organizacion_id = :afirmacion_vinculo_organizacion_id
                    AND vinculo_organizacion.es_simulada = 0
                    AND vinculo_fuente.es_simulada = 0
                    AND vinculo_persona.es_simulada = 0
                    AND (
                        vinculo.cargo_id IS NULL
                        OR vinculo_cargo.es_simulado = 0
                    )
              )
          )
      )
  )
SQL,
                [
                    ':afirmacion_organizacion_id' => $organizacionId,
                    ':afirmacion_expediente_id' => $expedienteId,
                    ':afirmacion_vinculo_organizacion_id' => $organizacionId,
                ]
            ),
            'cargos' => self::count(
                $pdo,
                <<<'SQL'
SELECT COUNT(DISTINCT cargo.cargo_id)
FROM cargos AS cargo
WHERE cargo.es_simulado = 0
  AND (
      EXISTS (
          SELECT 1
          FROM afirmaciones AS afirmacion
          INNER JOIN organizaciones AS organizacion
              ON organizacion.organizacion_id = afirmacion.organizacion_id
          INNER JOIN fuentes AS fuente
              ON fuente.fuente_id = afirmacion.fuente_id
          WHERE afirmacion.cargo_id = cargo.cargo_id
            AND afirmacion.organizacion_id = :cargo_afirmacion_organizacion_id
            AND afirmacion.expediente_id = :cargo_afirmacion_expediente_id
            AND organizacion.es_simulada = 0
            AND fuente.es_simulada = 0
            AND afirmacion.es_historico = 0
            AND afirmacion.estado_vigencia <> 'Histórico'
            AND NOT EXISTS (
                SELECT 1
                FROM afirmacion_extraccion AS extraccion
                WHERE extraccion.afirmacion_id = afirmacion.afirmacion_id
                  AND extraccion.es_simulada = 1
            )
      )
      OR EXISTS (
          SELECT 1
          FROM vinculos AS vinculo
          INNER JOIN organizaciones AS organizacion
              ON organizacion.organizacion_id = vinculo.organizacion_id
          INNER JOIN fuentes AS fuente
              ON fuente.fuente_id = vinculo.fuente_id
          INNER JOIN personas AS persona
              ON persona.persona_id = vinculo.persona_id
          WHERE vinculo.cargo_id = cargo.cargo_id
            AND vinculo.organizacion_id = :cargo_vinculo_organizacion_id
            AND organizacion.es_simulada = 0
            AND fuente.es_simulada = 0
            AND persona.es_simulada = 0
      )
  )
SQL,
                [
                    ':cargo_afirmacion_organizacion_id' => $organizacionId,
                    ':cargo_afirmacion_expediente_id' => $expedienteId,
                    ':cargo_vinculo_organizacion_id' => $organizacionId,
                ]
            ),
            'personas' => self::count(
                $pdo,
                <<<'SQL'
SELECT COUNT(DISTINCT persona.persona_id)
FROM personas AS persona
WHERE persona.es_simulada = 0
  AND (
      EXISTS (
          SELECT 1
          FROM vinculos AS vinculo
          INNER JOIN organizaciones AS organizacion
              ON organizacion.organizacion_id = vinculo.organizacion_id
          INNER JOIN fuentes AS fuente
              ON fuente.fuente_id = vinculo.fuente_id
          LEFT JOIN cargos AS cargo
              ON cargo.cargo_id = vinculo.cargo_id
          WHERE vinculo.persona_id = persona.persona_id
            AND vinculo.organizacion_id = :persona_vinculo_organizacion_id
            AND organizacion.es_simulada = 0
            AND fuente.es_simulada = 0
            AND (
                vinculo.cargo_id IS NULL
                OR cargo.es_simulado = 0
            )
      )
      OR EXISTS (
          SELECT 1
          FROM afirmacion_extraccion AS extraccion
          INNER JOIN afirmaciones AS afirmacion
              ON afirmacion.afirmacion_id = extraccion.afirmacion_id
          INNER JOIN organizaciones AS organizacion
              ON organizacion.organizacion_id = afirmacion.organizacion_id
          INNER JOIN fuentes AS fuente
              ON fuente.fuente_id = afirmacion.fuente_id
          WHERE extraccion.persona_id = persona.persona_id
            AND extraccion.es_simulada = 0
            AND afirmacion.organizacion_id = :persona_afirmacion_organizacion_id
            AND afirmacion.expediente_id = :persona_afirmacion_expediente_id
            AND organizacion.es_simulada = 0
            AND fuente.es_simulada = 0
            AND afirmacion.es_historico = 0
            AND afirmacion.estado_vigencia <> 'Histórico'
      )
  )
SQL,
                [
                    ':persona_vinculo_organizacion_id' => $organizacionId,
                    ':persona_afirmacion_organizacion_id' => $organizacionId,
                    ':persona_afirmacion_expediente_id' => $expedienteId,
                ]
            ),
            'vinculos' => self::count(
                $pdo,
                <<<'SQL'
SELECT COUNT(DISTINCT vinculo.vinculo_id)
FROM vinculos AS vinculo
INNER JOIN organizaciones AS organizacion
    ON organizacion.organizacion_id = vinculo.organizacion_id
INNER JOIN fuentes AS fuente
    ON fuente.fuente_id = vinculo.fuente_id
INNER JOIN personas AS persona
    ON persona.persona_id = vinculo.persona_id
LEFT JOIN cargos AS cargo
    ON cargo.cargo_id = vinculo.cargo_id
WHERE vinculo.organizacion_id = :vinculo_organizacion_id
  AND organizacion.es_simulada = 0
  AND fuente.es_simulada = 0
  AND persona.es_simulada = 0
  AND (
      vinculo.cargo_id IS NULL
      OR cargo.es_simulado = 0
  )
SQL,
                [':vinculo_organizacion_id' => $organizacionId]
            ),
        ];
    }

    private static function count(PDO $pdo, string $sql, array $parameters): int
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }
}
