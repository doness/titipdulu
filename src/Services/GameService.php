<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Repositories\GameRepository;

final class GameService
{
    public const CACHE_KEY_ACTIVE = 'td:cache:games_active_v1';
    private const CACHE_TTL_ACTIVE = 1800; // 30 menit

    /** @var list<array<string, mixed>>|null */
    private static ?array $memoryCache = null;

    private ?GameRepository $repo;

    public function __construct(?GameRepository $repo = null)
    {
        $this->repo = $repo;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeGames(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        $cached = Cache::getJson(self::CACHE_KEY_ACTIVE);
        if (is_array($cached) && $cached !== []) {
            /** @var list<array<string, mixed>> $cached */
            self::$memoryCache = $cached;
            return $cached;
        }

        try {
            $repo = $this->repo ?? new GameRepository();
            $this->repo = $repo;
            $games = $repo->allActive();
            self::$memoryCache = $games;
            if ($games !== []) {
                Cache::setJson(self::CACHE_KEY_ACTIVE, $games, self::CACHE_TTL_ACTIVE);
            }
            return $games;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        foreach ($this->activeGames() as $game) {
            if ((string) ($game['slug'] ?? '') === $slug) {
                return $game;
            }
        }
        $repo = $this->repo ?? new GameRepository();
        $this->repo = $repo;
        return $repo->findBySlug($slug);
    }

    public static function clearCache(): void
    {
        self::$memoryCache = null;
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forgetFileAndValkey('sitemap_games_xml_v1');
    }
}
