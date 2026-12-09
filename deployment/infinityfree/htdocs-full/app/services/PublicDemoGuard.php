<?php
declare(strict_types=1);

final class PublicDemoGuard
{
    public const ORGANIZATION_ID = 2;
    public const EXPEDITION_ID = 2;

    public static function assertDemoSource(PDO $pdo, int $sourceId): array
    {
        $statement = $pdo->prepare(
            'SELECT fuente_id, identificador_visible, tipo_fuente, es_simulada
               FROM fuentes
              WHERE fuente_id = :fuente_id
              LIMIT 1'
        );
        $statement->execute([':fuente_id' => $sourceId]);
        $source = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        if (!is_array($source)
            || (int) $source['es_simulada'] !== 1
            || (string) $source['tipo_fuente'] !== 'Simulada'
            || !is_string($source['identificador_visible'])
            || !str_starts_with($source['identificador_visible'], 'DEMO-')
        ) {
            throw new RuntimeException('La operación pública solo admite fuentes DEMO.');
        }

        return $source;
    }

    public static function assertDemoScope(
        PDO $pdo,
        ?int $organizationId,
        ?int $expeditionId
    ): void {
        if ($organizationId !== self::ORGANIZATION_ID
            || $expeditionId !== self::EXPEDITION_ID
        ) {
            throw new RuntimeException('La operación pública está limitada al expediente DEMO #2.');
        }

        $statement = $pdo->prepare(
            'SELECT expediente.expediente_id
               FROM expedientes AS expediente
               INNER JOIN organizaciones AS organizacion
                  ON organizacion.organizacion_id = expediente.organizacion_id
              WHERE expediente.expediente_id = :expediente_id
                AND expediente.organizacion_id = :organizacion_id
                AND organizacion.es_simulada = 1
                AND organizacion.identificador_visible = :identificador
              LIMIT 1'
        );
        $statement->execute([
            ':expediente_id' => self::EXPEDITION_ID,
            ':organizacion_id' => self::ORGANIZATION_ID,
            ':identificador' => 'DEMO-ORG-DIA4',
        ]);
        $found = $statement->fetchColumn();
        $statement->closeCursor();
        if ((int) $found !== self::EXPEDITION_ID) {
            throw new RuntimeException('El expediente DEMO público no está disponible.');
        }
    }

    public static function assertDemoSources(PDO $pdo, array $sourceIds): void
    {
        foreach ($sourceIds as $sourceId) {
            self::assertDemoSource($pdo, (int) $sourceId);
        }
    }
}
