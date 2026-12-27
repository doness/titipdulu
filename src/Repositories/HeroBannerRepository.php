<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class HeroBannerRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Daftar slide aktif yang sedang dalam masa tayang untuk Beranda.
     *
     * @return list<array<string, mixed>>
     */
    public function listActiveForHome(): array
    {
        $stmt = $this->pdo->query("
            SELECT * FROM hero_banners
            WHERE is_active = TRUE
              AND (starts_at IS NULL OR starts_at <= NOW())
              AND (ends_at IS NULL OR ends_at >= NOW())
            ORDER BY sort_order ASC, id ASC
            LIMIT 10
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllForAdmin(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM hero_banners ORDER BY sort_order ASC, id ASC');
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM hero_banners WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO hero_banners (
                title, subtitle, banner_mode, image_path, bg_color,
                cta_primary_label, cta_primary_url, cta_secondary_label, cta_secondary_url,
                sort_order, is_active, is_sponsored, partner_name, starts_at, ends_at
            ) VALUES (
                :title, :subtitle, :banner_mode, :image_path, :bg_color,
                :cta_primary_label, :cta_primary_url, :cta_secondary_label, :cta_secondary_url,
                :sort_order, :is_active, :is_sponsored, :partner_name, :starts_at, :ends_at
            )
            RETURNING id
        ');
        $stmt->execute($data);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->pdo->prepare('
            UPDATE hero_banners
            SET title = :title,
                subtitle = :subtitle,
                banner_mode = :banner_mode,
                image_path = :image_path,
                bg_color = :bg_color,
                cta_primary_label = :cta_primary_label,
                cta_primary_url = :cta_primary_url,
                cta_secondary_label = :cta_secondary_label,
                cta_secondary_url = :cta_secondary_url,
                sort_order = :sort_order,
                is_active = :is_active,
                is_sponsored = :is_sponsored,
                partner_name = :partner_name,
                starts_at = :starts_at,
                ends_at = :ends_at,
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute($data);
    }

    public function setActive(int $id, bool $active): void
    {
        $stmt = $this->pdo->prepare('UPDATE hero_banners SET is_active = :act, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['act' => $active ? 'true' : 'false', 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM hero_banners WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
