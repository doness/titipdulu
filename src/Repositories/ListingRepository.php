<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ListingRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Pencarian & filter listing aktif dengan dukungan filter atribut JSONB dinamis.
     *
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function search(array $filters, int $page = 1, int $perPage = 12): array
    {
        $where = ["l.status = 'active'", 'l.stock > 0', 'g.is_active = TRUE'];
        $params = [];

        if (!empty($filters['game_slug'])) {
            $where[] = 'g.slug = :game_slug';
            $params['game_slug'] = (string) $filters['game_slug'];
        }

        if (!empty($filters['type']) && in_array($filters['type'], ['item', 'akun', 'koin'], true)) {
            $where[] = 'l.type = :type';
            $params['type'] = (string) $filters['type'];
        }

        if (!empty($filters['min_price']) && (int) $filters['min_price'] > 0) {
            $where[] = 'l.price >= :min_price';
            $params['min_price'] = (int) $filters['min_price'];
        }

        if (!empty($filters['max_price']) && (int) $filters['max_price'] > 0) {
            $where[] = 'l.price <= :max_price';
            $params['max_price'] = (int) $filters['max_price'];
        }

        if (!empty($filters['city'])) {
            $where[] = 'LOWER(COALESCE(l.city, \'\')) LIKE LOWER(:city)';
            $params['city'] = '%' . trim((string) $filters['city']) . '%';
        }

        if (!empty($filters['q'])) {
            $where[] = '(LOWER(l.title) LIKE LOWER(:q1) OR LOWER(l.description) LIKE LOWER(:q2) OR LOWER(COALESCE(l.city, \'\')) LIKE LOWER(:q3) OR LOWER(g.name) LIKE LOWER(:q4))';
            $like = '%' . trim((string) $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        // Filter dinamis atribut JSONB (nama kolom sudah divalidasi whitelist dari attribute_schema)
        if (!empty($filters['attributes']) && is_array($filters['attributes'])) {
            $idx = 0;
            foreach ($filters['attributes'] as $attrKey => $attrVal) {
                if (!preg_match('/^[a-z0-9_]+$/', (string) $attrKey) || $attrVal === '') {
                    continue;
                }
                $idx++;
                $paramKey = "attr_{$idx}";
                if (is_array($attrVal) && ($attrVal['mode'] ?? '') === 'like') {
                    $where[] = "LOWER(COALESCE(l.attributes->>'{$attrKey}', '')) LIKE LOWER(:{$paramKey})";
                    $params[$paramKey] = '%' . trim((string) $attrVal['value']) . '%';
                } else {
                    $where[] = "l.attributes->>'{$attrKey}' = :{$paramKey}";
                    $params[$paramKey] = (string) (is_array($attrVal) ? ($attrVal['value'] ?? '') : $attrVal);
                }
            }
        }

        $whereSql = implode(' AND ', $where);

        $placementFilter = (($filters['context'] ?? '') === 'home')
            ? "ac.placement IN ('both', 'home')"
            : "ac.placement IN ('both', 'category')";

        $settingSvc = new \App\Services\SettingService();
        $officialOn = $settingSvc->string('feature_official_store_enabled', '0') === '1';
        $starOn = $settingSvc->string('feature_star_seller_enabled', '0') === '1';
        $priorityCases = [];
        if ($officialOn) {
            $priorityCases[] = "WHEN u.seller_tier = 'official_store' THEN 2";
        }
        if ($starOn) {
            $priorityCases[] = "WHEN u.seller_tier = 'star_seller' THEN 1";
        }
        $priorityExpr = $priorityCases !== []
            ? ('CASE ' . implode(' ', $priorityCases) . ' ELSE 0 END')
            : '0';

        $orderBy = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'l.price ASC, l.created_at DESC',
            'price_desc' => 'l.price DESC, l.created_at DESC',
            default => 'active_bid DESC, seller_priority DESC, l.created_at DESC',
        };

        $countSql = "SELECT COUNT(*) FROM listings l JOIN games g ON g.id = l.game_id WHERE {$whereSql}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $totalPages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT l.*,
                   g.slug AS game_slug,
                   g.name AS game_name,
                   g.genre AS game_genre,
                   g.accent_color AS game_accent_color,
                   g.pattern_type AS game_pattern_type,
                   g.icon_path AS game_icon_path,
                   u.name AS seller_name,
                   u.email AS seller_email,
                   u.store_slug AS seller_store_slug,
                   u.avatar_path AS seller_avatar_path,
                   u.kyc_status AS seller_kyc_status,
                   u.seller_tier AS seller_tier,
                   u.official_store_name AS seller_official_name,
                   cov.cover_image_id,
                   cov.cover_file_path,
                   COALESCE((
                       SELECT MAX(ac.bid_per_day)
                       FROM ad_campaigns ac
                       WHERE ac.listing_id = l.id
                         AND ac.status = 'active'
                         AND ac.ends_at > NOW()
                         AND {$placementFilter}
                   ), 0) AS active_bid,
                   ({$priorityExpr}) AS seller_priority
            FROM listings l
            JOIN games g ON g.id = l.game_id
            JOIN users u ON u.id = l.seller_id
            LEFT JOIN LATERAL (
                SELECT li.id AS cover_image_id, li.file_path AS cover_file_path
                FROM listing_images li
                WHERE li.listing_id = l.id
                ORDER BY li.sort_order ASC, li.id ASC
                LIMIT 1
            ) cov ON TRUE
            WHERE {$whereSql}
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll() ?: [];
        $items = array_map([$this, 'hydrate'], $rows);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT l.*,
                   g.slug AS game_slug,
                   g.name AS game_name,
                   g.genre AS game_genre,
                   g.risk_note AS game_risk_note,
                   g.accent_color AS game_accent_color,
                   g.pattern_type AS game_pattern_type,
                   g.icon_path AS game_icon_path,
                   g.attribute_schema AS game_attribute_schema,
                   g.allowed_delivery_methods AS game_allowed_delivery_methods,
                   u.name AS seller_name,
                   u.email AS seller_email,
                   u.store_slug AS seller_store_slug,
                   u.avatar_path AS seller_avatar_path,
                   u.kyc_status AS seller_kyc_status,
                   u.seller_tier AS seller_tier,
                   u.official_store_name AS seller_official_name,
                   u.created_at AS seller_joined_at
            FROM listings l
            JOIN games g ON g.id = l.game_id
            JOIN users u ON u.id = l.seller_id
            WHERE l.id = :id AND l.status <> \'deleted\'
            LIMIT 1
        ');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $hydrated = $this->hydrate($row);
        $hydrated['game_attribute_schema'] = json_decode((string) ($row['game_attribute_schema'] ?? '{}'), true) ?: [];
        $hydrated['game_allowed_delivery_methods'] = json_decode((string) ($row['game_allowed_delivery_methods'] ?? '[]'), true) ?: [];
        $hydrated['images'] = $this->getImages($id);
        return $hydrated;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findBySeller(int $sellerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT l.*,
                   g.name AS game_name,
                   g.slug AS game_slug,
                   (SELECT li.id FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order ASC, li.id ASC LIMIT 1) AS cover_image_id
            FROM listings l
            JOIN games g ON g.id = l.game_id
            WHERE l.seller_id = :seller_id AND l.status <> \'deleted\'
            ORDER BY l.created_at DESC
        ');
        $stmt->execute(['seller_id' => $sellerId]);
        $rows = $stmt->fetchAll() ?: [];
        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO listings (
                seller_id, game_id, type, title, description, price,
                delivery_method, attributes, city, server_name, stock, unit_label, min_order_qty,
                ownership_declared, status
            ) VALUES (
                :seller_id, :game_id, :type, :title, :description, :price,
                :delivery_method, :attributes, :city, :server_name, :stock, :unit_label, :min_order_qty,
                :ownership_declared, :status
            )
            RETURNING id
        ');
        $stmt->execute([
            'seller_id' => (int) $data['seller_id'],
            'game_id' => (int) $data['game_id'],
            'type' => (string) $data['type'],
            'title' => (string) $data['title'],
            'description' => (string) $data['description'],
            'price' => (int) $data['price'],
            'delivery_method' => (string) $data['delivery_method'],
            'attributes' => json_encode($data['attributes'], JSON_UNESCAPED_UNICODE),
            'city' => $data['city'],
            'server_name' => $data['server_name'] ?? null,
            'stock' => max(1, (int) ($data['stock'] ?? 1)),
            'unit_label' => (string) ($data['unit_label'] ?? 'pcs'),
            'min_order_qty' => max(1, (int) ($data['min_order_qty'] ?? 1)),
            'ownership_declared' => !empty($data['ownership_declared']) ? 'true' : 'false',
            'status' => (string) ($data['status'] ?? 'active'),
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $sellerId, array $data): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE listings
            SET type = :type,
                title = :title,
                description = :description,
                price = :price,
                delivery_method = :delivery_method,
                attributes = :attributes,
                city = :city,
                server_name = :server_name,
                stock = :stock,
                unit_label = :unit_label,
                min_order_qty = :min_order_qty,
                status = :status,
                updated_at = NOW()
            WHERE id = :id AND seller_id = :seller_id AND status NOT IN (\'sold\', \'deleted\')
        ');
        $stmt->execute([
            'id' => $id,
            'seller_id' => $sellerId,
            'type' => (string) $data['type'],
            'title' => (string) $data['title'],
            'description' => (string) $data['description'],
            'price' => (int) $data['price'],
            'delivery_method' => (string) $data['delivery_method'],
            'attributes' => json_encode($data['attributes'], JSON_UNESCAPED_UNICODE),
            'city' => $data['city'],
            'server_name' => $data['server_name'] ?? null,
            'stock' => max(0, (int) ($data['stock'] ?? 1)),
            'unit_label' => (string) ($data['unit_label'] ?? 'pcs'),
            'min_order_qty' => max(1, (int) ($data['min_order_qty'] ?? 1)),
            'status' => (string) $data['status'],
        ]);
    }

    public function softDelete(int $id, int $sellerId): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE listings
            SET status = \'deleted\', updated_at = NOW()
            WHERE id = :id AND seller_id = :seller_id AND status <> \'sold\'
        ');
        $stmt->execute(['id' => $id, 'seller_id' => $sellerId]);
    }

    public function incrementViewCount(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE listings SET view_count = view_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function addImage(int $listingId, string $filePath, string $mimeType, int $fileSize, int $sortOrder): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO listing_images (listing_id, file_path, mime_type, file_size, sort_order)
            VALUES (:listing_id, :file_path, :mime_type, :file_size, :sort_order)
            RETURNING id
        ');
        $stmt->execute([
            'listing_id' => $listingId,
            'file_path' => $filePath,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'sort_order' => $sortOrder,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getImages(int $listingId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, listing_id, file_path, mime_type, file_size, sort_order
            FROM listing_images
            WHERE listing_id = :listing_id
            ORDER BY sort_order ASC, id ASC
        ');
        $stmt->execute(['listing_id' => $listingId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findImageById(int $imageId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT li.*, l.status AS listing_status, l.seller_id
            FROM listing_images li
            JOIN listings l ON l.id = li.listing_id
            WHERE li.id = :id
            LIMIT 1
        ');
        $stmt->execute(['id' => $imageId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['price'] = (int) $row['price'];
        $row['attributes'] = json_decode((string) ($row['attributes'] ?? '{}'), true) ?: [];
        return $row;
    }
}
