<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class RateLimitRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Memeriksa dan mencatat hit rate limit dalam satu transaksi aman.
     *
     * @return array{allowed: bool, retry_after: int}
     */
    public function consume(string $key, int $maxHits, int $windowSeconds, int $lockSeconds): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                SELECT hits,
                       EXTRACT(EPOCH FROM (NOW() - window_started_at))::int AS elapsed,
                       CASE
                           WHEN locked_until IS NOT NULL AND locked_until > NOW()
                           THEN EXTRACT(EPOCH FROM (locked_until - NOW()))::int
                           ELSE 0
                       END AS lock_remaining
                FROM rate_limits
                WHERE key = :key
                FOR UPDATE
            ');
            $stmt->execute(['key' => $key]);
            $row = $stmt->fetch();

            if (!is_array($row)) {
                $ins = $this->pdo->prepare('
                    INSERT INTO rate_limits (key, hits, window_started_at, locked_until, updated_at)
                    VALUES (:key, 1, NOW(), NULL, NOW())
                ');
                $ins->execute(['key' => $key]);
                $this->pdo->commit();
                return ['allowed' => true, 'retry_after' => 0];
            }

            if ((int) $row['lock_remaining'] > 0) {
                $this->pdo->commit();
                return ['allowed' => false, 'retry_after' => (int) $row['lock_remaining']];
            }

            if ((int) $row['elapsed'] >= $windowSeconds) {
                $reset = $this->pdo->prepare('
                    UPDATE rate_limits
                    SET hits = 1, window_started_at = NOW(), locked_until = NULL, updated_at = NOW()
                    WHERE key = :key
                ');
                $reset->execute(['key' => $key]);
                $this->pdo->commit();
                return ['allowed' => true, 'retry_after' => 0];
            }

            $newHits = (int) $row['hits'] + 1;
            if ($newHits > $maxHits) {
                $lock = $this->pdo->prepare('
                    UPDATE rate_limits
                    SET hits = :hits,
                        locked_until = NOW() + (:lock_seconds || \' seconds\')::interval,
                        updated_at = NOW()
                    WHERE key = :key
                ');
                $lock->execute([
                    'key' => $key,
                    'hits' => $newHits,
                    'lock_seconds' => $lockSeconds,
                ]);
                $this->pdo->commit();
                return ['allowed' => false, 'retry_after' => $lockSeconds];
            }

            $upd = $this->pdo->prepare('
                UPDATE rate_limits
                SET hits = :hits, updated_at = NOW()
                WHERE key = :key
            ');
            $upd->execute(['key' => $key, 'hits' => $newHits]);
            $this->pdo->commit();

            return ['allowed' => true, 'retry_after' => 0];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
