<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\RateLimitRepository;

final class RateLimitService
{
    private RateLimitRepository $repo;

    public function __construct(?RateLimitRepository $repo = null)
    {
        $this->repo = $repo ?? new RateLimitRepository();
    }

    /**
     * @return array{allowed: bool, retry_after: int}
     */
    public function check(string $action, string $identifier, int $maxHits, int $windowSeconds, int $lockSeconds): array
    {
        $key = $action . ':' . hash('sha256', strtolower($identifier));
        return $this->repo->consume($key, $maxHits, $windowSeconds, $lockSeconds);
    }
}
