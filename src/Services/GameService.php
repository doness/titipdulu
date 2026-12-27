<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\GameRepository;

final class GameService
{
    private GameRepository $repo;

    public function __construct(?GameRepository $repo = null)
    {
        $this->repo = $repo ?? new GameRepository();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeGames(): array
    {
        try {
            return $this->repo->allActive();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->repo->findBySlug($slug);
    }
}
