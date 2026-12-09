<?php
declare(strict_types=1);

final class OrganizationScope
{
    public static function cargoPredicate(): string
    {
        return "cargo.es_simulado = :cargo_es_simulada
            AND (
                cargo.fuente_id IS NULL
                OR EXISTS (
                    SELECT 1
                    FROM fuentes AS cargo_fuente_scope
                    WHERE cargo_fuente_scope.fuente_id = cargo.fuente_id
                      AND cargo_fuente_scope.es_simulada = :cargo_fuente_es_simulada
                )
            )
            AND (
                EXISTS (
                    SELECT 1
                    FROM afirmaciones AS cargo_afirmacion_scope
                    INNER JOIN fuentes AS cargo_afirmacion_fuente_scope
                        ON cargo_afirmacion_fuente_scope.fuente_id = cargo_afirmacion_scope.fuente_id
                    WHERE cargo_afirmacion_scope.cargo_id = cargo.cargo_id
                      AND cargo_afirmacion_scope.organizacion_id = :cargo_afirmacion_organizacion_id
                      AND cargo_afirmacion_scope.es_historico = 0
                      AND cargo_afirmacion_scope.estado_vigencia <> 'Histórico'
                      AND cargo_afirmacion_fuente_scope.es_simulada = :cargo_afirmacion_fuente_es_simulada
                )
                OR EXISTS (
                    SELECT 1
                    FROM vinculos AS cargo_vinculo_scope
                    INNER JOIN personas AS cargo_vinculo_persona_scope
                        ON cargo_vinculo_persona_scope.persona_id = cargo_vinculo_scope.persona_id
                    INNER JOIN fuentes AS cargo_vinculo_fuente_scope
                        ON cargo_vinculo_fuente_scope.fuente_id = cargo_vinculo_scope.fuente_id
                    WHERE cargo_vinculo_scope.cargo_id = cargo.cargo_id
                      AND cargo_vinculo_scope.organizacion_id = :cargo_vinculo_organizacion_id
                      AND cargo_vinculo_fuente_scope.es_simulada = :cargo_vinculo_fuente_es_simulada
                      AND cargo_vinculo_persona_scope.es_simulada = :cargo_vinculo_persona_es_simulada
                )
            )";
    }

    public static function cargoParameters(int $organizationId, int $isSimulated): array
    {
        return [
            ':cargo_es_simulada' => $isSimulated,
            ':cargo_fuente_es_simulada' => $isSimulated,
            ':cargo_afirmacion_organizacion_id' => $organizationId,
            ':cargo_afirmacion_fuente_es_simulada' => $isSimulated,
            ':cargo_vinculo_organizacion_id' => $organizationId,
            ':cargo_vinculo_fuente_es_simulada' => $isSimulated,
            ':cargo_vinculo_persona_es_simulada' => $isSimulated,
        ];
    }

    public static function personPredicate(): string
    {
        return "persona.es_simulada = :persona_es_simulada
            AND (
                persona.fuente_id IS NULL
                OR EXISTS (
                    SELECT 1
                    FROM fuentes AS persona_fuente_scope
                    WHERE persona_fuente_scope.fuente_id = persona.fuente_id
                      AND persona_fuente_scope.es_simulada = :persona_fuente_es_simulada
                )
            )
            AND (
                EXISTS (
                    SELECT 1
                    FROM vinculos AS persona_vinculo_scope
                    LEFT JOIN cargos AS persona_vinculo_cargo_scope
                        ON persona_vinculo_cargo_scope.cargo_id = persona_vinculo_scope.cargo_id
                    INNER JOIN fuentes AS persona_vinculo_fuente_scope
                        ON persona_vinculo_fuente_scope.fuente_id = persona_vinculo_scope.fuente_id
                    WHERE persona_vinculo_scope.persona_id = persona.persona_id
                      AND persona_vinculo_scope.organizacion_id = :persona_vinculo_organizacion_id
                      AND persona_vinculo_fuente_scope.es_simulada = :persona_vinculo_fuente_es_simulada
                      AND (
                          persona_vinculo_scope.cargo_id IS NULL
                          OR persona_vinculo_cargo_scope.es_simulado = :persona_vinculo_cargo_es_simulado
                      )
                )
                OR EXISTS (
                    SELECT 1
                    FROM afirmaciones AS persona_afirmacion_scope
                    INNER JOIN fuentes AS persona_afirmacion_fuente_scope
                        ON persona_afirmacion_fuente_scope.fuente_id = persona_afirmacion_scope.fuente_id
                    WHERE persona_afirmacion_scope.organizacion_id = :persona_afirmacion_organizacion_id
                      AND persona_afirmacion_scope.es_historico = 0
                      AND persona_afirmacion_scope.estado_vigencia <> 'Histórico'
                      AND (
                          persona_afirmacion_scope.sujeto = persona.nombre
                          OR (
                              persona.identificador_visible IS NOT NULL
                              AND persona_afirmacion_scope.sujeto = persona.identificador_visible
                          )
                      )
                      AND persona_afirmacion_fuente_scope.es_simulada = :persona_afirmacion_fuente_es_simulada
                )
            )";
    }

    public static function personParameters(int $organizationId, int $isSimulated): array
    {
        return [
            ':persona_es_simulada' => $isSimulated,
            ':persona_fuente_es_simulada' => $isSimulated,
            ':persona_vinculo_organizacion_id' => $organizationId,
            ':persona_vinculo_fuente_es_simulada' => $isSimulated,
            ':persona_vinculo_cargo_es_simulado' => $isSimulated,
            ':persona_afirmacion_organizacion_id' => $organizationId,
            ':persona_afirmacion_fuente_es_simulada' => $isSimulated,
        ];
    }
}
