<?php
declare(strict_types=1);

require_once __DIR__ . '/R01PlanValidator.php';

final class R01PlanPersistence
{
    /**
     * Revalida el JSON y registra el plan aceptado junto con sus acciones
     * dentro de una única transacción de aplicación.
     *
     * @return array{plan_r01_id: int, plan: array<string, mixed>, context: array<string, mixed>, references: array<string, array<string, mixed>>}
     */
    public static function accept(PDO $pdo, int $expedienteId, string $json): array
    {
        if ($pdo->inTransaction()) {
            throw new RuntimeException('La aceptación del plan requiere una transacción propia.');
        }

        $pdo->beginTransaction();
        try {
            $validated = R01PlanValidator::validate($pdo, $expedienteId, $json);
            $planJson = json_encode(
                $validated['plan'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
            $contextJson = json_encode(
                $validated['context'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            $insertPlan = $pdo->prepare(
                'INSERT INTO planes_r01 (expediente_id, plan_json, contexto_json)
                 VALUES (:expediente_id, :plan_json, :contexto_json)'
            );
            $insertPlan->execute([
                ':expediente_id' => $expedienteId,
                ':plan_json' => $planJson,
                ':contexto_json' => $contextJson,
            ]);
            $planId = filter_var(
                $pdo->lastInsertId(),
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if (!is_int($planId)) {
                throw new RuntimeException('La base no devolvió un identificador válido para el plan R01.');
            }

            $insertAction = $pdo->prepare(
                'INSERT INTO acciones (
                    expediente_id,
                    plan_r01_id,
                    descripcion_paso,
                    canal,
                    estado
                 ) VALUES (
                    :expediente_id,
                    :plan_r01_id,
                    :descripcion_paso,
                    :canal,
                    :estado
                 )'
            );
            foreach ($validated['plan']['plan_r01'] as $step) {
                $insertAction->execute([
                    ':expediente_id' => $expedienteId,
                    ':plan_r01_id' => $planId,
                    ':descripcion_paso' => (string) $step['accion'],
                    ':canal' => str_starts_with((string) $step['cargo_o_canal'], 'CANAL:')
                        ? (string) $step['cargo_o_canal']
                        : null,
                    ':estado' => 'Pendiente',
                ]);
            }

            $pdo->commit();
            return [
                'plan_r01_id' => $planId,
                'plan' => $validated['plan'],
                'context' => $validated['context'],
                'references' => $validated['references'],
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
