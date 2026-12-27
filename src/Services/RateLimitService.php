<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ValkeyClient;
use App\Repositories\RateLimitRepository;

/**
 * Rate limiter hemat kuota DB:
 * - Fast path menggunakan Valkey INCR + EXPIRE (0 write PostgreSQL!)
 * - Fallback otomatis ke RateLimitRepository PostgreSQL bila Valkey sedang down
 */
final class RateLimitService
{
    private ?RateLimitRepository $repo;

    public function __construct(?RateLimitRepository $repo = null)
    {
        $this->repo = $repo;
    }

    /**
     * @return array{allowed: bool, retry_after: int}
     */
    public function check(string $action, string $identifier, int $maxHits, int $windowSeconds, int $lockSeconds): array
    {
        $key = $action . ':' . hash('sha256', strtolower($identifier));

        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $lockKey = 'td:rl:lock:' . $key;
            $lockTtl = $vk->ttl($lockKey);
            if (is_int($lockTtl) && $lockTtl > 0) {
                return ['allowed' => false, 'retry_after' => $lockTtl];
            }

            $hitKey = 'td:rl:hit:' . $key;
            $hits = $vk->incr($hitKey, max(1, $windowSeconds));
            if (is_int($hits)) {
                if ($hits > $maxHits) {
                    $vk->set($lockKey, '1', max(1, $lockSeconds));
                    return ['allowed' => false, 'retry_after' => max(1, $lockSeconds)];
                }
                return ['allowed' => true, 'retry_after' => 0];
            }
        }

        $repo = $this->repo ?? new RateLimitRepository();
        $this->repo = $repo;
        return $repo->consume($key, $maxHits, $windowSeconds, $lockSeconds);
    }
}
