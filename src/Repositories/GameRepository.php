<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class GameRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allActive(): array
    {
        $stmt = $this->pdo->query("
            SELECT g.id, g.slug, g.name, g.allowed_delivery_methods, g.attribute_schema,
                   g.risk_note, g.seo_description, g.accent_color, g.pattern_type, g.icon_path, g.cover_path,
                   g.platforms, g.genre, g.sort_order,
                   (SELECT COUNT(*) FROM listings l WHERE l.game_id = g.id AND l.status = 'active') AS active_listing_count
            FROM games g
            WHERE g.is_active = TRUE
            ORDER BY g.sort_order ASC, g.name ASC
        ");
        $rows = $stmt->fetchAll();
        return array_map([$this, 'hydrate'], $rows ?: []);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, slug, name, allowed_delivery_methods, attribute_schema, risk_note, seo_description, accent_color, pattern_type, icon_path, cover_path, platforms, genre, sort_order
            FROM games
            WHERE slug = :slug AND is_active = TRUE
            LIMIT 1
        ');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, slug, name, allowed_delivery_methods, attribute_schema, risk_note, seo_description, accent_color, pattern_type, icon_path, cover_path, platforms, genre, sort_order
            FROM games
            WHERE id = :id AND is_active = TRUE
            LIMIT 1
        ');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $row['allowed_delivery_methods'] = json_decode((string) ($row['allowed_delivery_methods'] ?? '[]'), true) ?: [];
        $row['attribute_schema'] = json_decode((string) ($row['attribute_schema'] ?? '{}'), true) ?: [];
        $row['platforms'] = json_decode((string) ($row['platforms'] ?? '["mobile"]'), true) ?: ['mobile'];
        return $row;
    }
}
