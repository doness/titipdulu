<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReviewRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(
        int $orderId,
        int $listingId,
        int $sellerId,
        int $buyerId,
        int $rating,
        ?string $comment
    ): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO seller_reviews (order_id, listing_id, seller_id, buyer_id, rating, comment)
            VALUES (:order_id, :listing_id, :seller_id, :buyer_id, :rating, :comment)
            RETURNING id
        ');
        $stmt->execute([
            'order_id' => $orderId,
            'listing_id' => $listingId,
            'seller_id' => $sellerId,
            'buyer_id' => $buyerId,
            'rating' => $rating,
            'comment' => $comment,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByOrderId(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM seller_reviews WHERE order_id = :order_id LIMIT 1');
        $stmt->execute(['order_id' => $orderId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array{avg: float, count: int}
     */
    public function summaryForSeller(int $sellerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT COALESCE(ROUND(AVG(rating)::numeric, 1), 0) AS avg_rating, COUNT(*) AS review_count
            FROM seller_reviews
            WHERE seller_id = :seller_id
        ');
        $stmt->execute(['seller_id' => $sellerId]);
        $row = $stmt->fetch();
        return [
            'avg' => is_array($row) ? (float) $row['avg_rating'] : 0.0,
            'count' => is_array($row) ? (int) $row['review_count'] : 0,
        ];
    }

    /**
     * Batch ambil rating beberapa penjual sekaligus (mencegah N+1 query di halaman jelajah/beranda).
     *
     * @param list<int> $sellerIds
     * @return array<int, array{avg: float, count: int}>
     */
    public function summariesForSellers(array $sellerIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $sellerIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("
            SELECT seller_id, COALESCE(ROUND(AVG(rating)::numeric, 1), 0) AS avg_rating, COUNT(*) AS review_count
            FROM seller_reviews
            WHERE seller_id IN ({$placeholders})
            GROUP BY seller_id
        ");
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $out[(int) $row['seller_id']] = [
                'avg' => (float) $row['avg_rating'],
                'count' => (int) $row['review_count'],
            ];
        }
        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRecentForSeller(int $sellerId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare('
            SELECT r.*, u.name AS buyer_name, l.title AS listing_title
            FROM seller_reviews r
            JOIN users u ON u.id = r.buyer_id
            JOIN listings l ON l.id = r.listing_id
            WHERE r.seller_id = :seller_id
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':seller_id', $sellerId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', max(1, min(20, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
}
