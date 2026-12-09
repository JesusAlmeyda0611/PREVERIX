<?php
declare(strict_types=1);

final class GeminiUsage
{
    public function __construct(
        private PDO $pdo,
        private int $dailyLimit
    ) {
    }

    public function consume(string $usageKey): int
    {
        if ($this->dailyLimit < 1) {
            throw new RuntimeException('El límite diario de Gemini no es válido.');
        }

        $this->pdo->beginTransaction();
        try {
            $lockSuffix = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? ' FOR UPDATE'
                : '';
            $dateExpression = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                ? 'CURRENT_DATE()'
                : "date('now')";
            $statement = $this->pdo->prepare(
                'SELECT request_count
                   FROM gemini_usage
                  WHERE usage_date = ' . $dateExpression . '
                    AND usage_key = :usage_key
                  ' . $lockSuffix
            );
            $statement->execute([':usage_key' => $usageKey]);
            $current = $statement->fetchColumn();
            $statement->closeCursor();

            if ($current === false) {
                $insert = $this->pdo->prepare(
                    'INSERT INTO gemini_usage (usage_date, usage_key, request_count)
                     VALUES (' . $dateExpression . ', :usage_key, 1)'
                );
                $insert->execute([':usage_key' => $usageKey]);
                $insert->closeCursor();
                $count = 1;
            } else {
                $count = (int) $current + 1;
                if ($count > $this->dailyLimit) {
                    $this->pdo->rollBack();
                    throw new RuntimeException(
                        'Se alcanzó el límite diario de solicitudes a Gemini.'
                    );
                }
                $update = $this->pdo->prepare(
                    'UPDATE gemini_usage
                        SET request_count = :request_count
                      WHERE usage_date = ' . $dateExpression . '
                        AND usage_key = :usage_key'
                );
                $update->execute([
                    ':request_count' => $count,
                    ':usage_key' => $usageKey,
                ]);
                $update->closeCursor();
            }
            $this->pdo->commit();
            return $count;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function refund(string $usageKey): void
    {
        $dateExpression = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'CURRENT_DATE()'
            : "date('now')";
        $statement = $this->pdo->prepare(
            'UPDATE gemini_usage
                SET request_count = CASE
                    WHEN request_count > 0 THEN request_count - 1
                    ELSE 0
                END
              WHERE usage_date = ' . $dateExpression . '
                AND usage_key = :usage_key'
        );
        $statement->execute([':usage_key' => $usageKey]);
        $statement->closeCursor();
    }
}
