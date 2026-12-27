<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class InquiryRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(
        int $listingId,
        int $buyerId,
        int $sellerId,
        int $senderId,
        string $bodyOriginal,
        string $bodyCensored,
        bool $wasCensored
    ): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO listing_inquiries (listing_id, buyer_id, seller_id, sender_id, body_original, body_censored, was_censored)
            VALUES (:listing_id, :buyer_id, :seller_id, :sender_id, :body_original, :body_censored, :was_censored)
            RETURNING id
        ');
        $stmt->execute([
            'listing_id' => $listingId,
            'buyer_id' => $buyerId,
            'seller_id' => $sellerId,
            'sender_id' => $senderId,
            'body_original' => $bodyOriginal,
            'body_censored' => $bodyCensored,
            'was_censored' => $wasCensored ? 'true' : 'false',
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listThread(int $listingId, int $buyerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT i.*, u.name AS sender_name
            FROM listing_inquiries i
            JOIN users u ON u.id = i.sender_id
            WHERE i.listing_id = :listing_id AND i.buyer_id = :buyer_id
            ORDER BY i.created_at ASC, i.id ASC
        ');
        $stmt->execute([
            'listing_id' => $listingId,
            'buyer_id' => $buyerId,
        ]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Daftar pembeli yang bertanya pada listing milik penjual tertentu.
     *
     * @return list<array<string, mixed>>
     */
    public function listBuyersForListing(int $listingId, int $sellerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT i.buyer_id, u.name AS buyer_name, MAX(i.created_at) AS last_at, COUNT(*) AS msg_count
            FROM listing_inquiries i
            JOIN users u ON u.id = i.buyer_id
            WHERE i.listing_id = :listing_id AND i.seller_id = :seller_id
            GROUP BY i.buyer_id, u.name
            ORDER BY last_at DESC
        ');
        $stmt->execute([
            'listing_id' => $listingId,
            'seller_id' => $sellerId,
        ]);
        return $stmt->fetchAll() ?: [];
    }

    public function purgeOlderThanDays(int $days): int
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM listing_inquiries
            WHERE created_at < NOW() - (:days * INTERVAL '1 day')
        ");
        $stmt->bindValue(':days', max(1, $days), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Daftar thread chat tanya penjual (pra-order) untuk pantauan Panel Admin.
     *
     * @return list<array<string, mixed>>
     */
    public function listThreadsForAdmin(string $filter = 'all', string $q = ''): array
    {
        $where = [];
        $params = [];

        if ($filter === 'censored') {
            $where[] = 'EXISTS (SELECT 1 FROM listing_inquiries i2 WHERE i2.listing_id = i.listing_id AND i2.buyer_id = i.buyer_id AND i2.was_censored = TRUE)';
        }

        $cleanQ = trim($q);
        if ($cleanQ !== '') {
            $where[] = '(
                l.title ILIKE :q1
                OR b.name ILIKE :q2
                OR s.name ILIKE :q3
                OR EXISTS (SELECT 1 FROM listing_inquiries i3 WHERE i3.listing_id = i.listing_id AND i3.buyer_id = i.buyer_id AND i3.body_original ILIKE :q4)
            )';
            $like = '%' . $cleanQ . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                i.listing_id,
                i.buyer_id,
                i.seller_id,
                l.title AS listing_title,
                l.price AS listing_price,
                g.name AS game_name,
                b.name AS buyer_name,
                b.email AS buyer_email,
                s.name AS seller_name,
                s.email AS seller_email,
                COUNT(*) AS message_count,
                SUM(CASE WHEN i.was_censored = TRUE THEN 1 ELSE 0 END) AS censored_count,
                MAX(i.created_at) AS last_message_at
            FROM listing_inquiries i
            JOIN listings l ON l.id = i.listing_id
            JOIN games g ON g.id = l.game_id
            JOIN users b ON b.id = i.buyer_id
            JOIN users s ON s.id = i.seller_id
            {$whereSql}
            GROUP BY i.listing_id, i.buyer_id, i.seller_id, l.title, l.price, g.name, b.name, b.email, s.name, s.email
            ORDER BY last_message_at DESC
            LIMIT 100
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Metadata 1 thread chat tanya penjual (listing + pembeli + penjual).
     *
     * @return array<string, mixed>|null
     */
    public function findThreadMeta(int $listingId, int $buyerId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT
                l.id AS listing_id,
                l.title AS listing_title,
                l.price AS listing_price,
                g.name AS game_name,
                b.id AS buyer_id,
                b.name AS buyer_name,
                b.email AS buyer_email,
                s.id AS seller_id,
                s.name AS seller_name,
                s.email AS seller_email
            FROM listings l
            JOIN games g ON g.id = l.game_id
            JOIN users s ON s.id = l.seller_id
            JOIN users b ON b.id = :buyer_id
            WHERE l.id = :listing_id
            LIMIT 1
        ');
        $stmt->execute(['listing_id' => $listingId, 'buyer_id' => $buyerId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Daftar semua thread chat tanya milik pengguna (baik sebagai penjual maupun calon pembeli).
     *
     * @return list<array<string, mixed>>
     */
    public function listThreadsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT
                i.listing_id,
                i.buyer_id,
                i.seller_id,
                l.title AS listing_title,
                l.price AS listing_price,
                g.name AS game_name,
                g.icon_path AS game_icon_path,
                b.name AS buyer_name,
                s.name AS seller_name,
                COUNT(*) AS message_count,
                MAX(i.created_at) AS last_message_at
            FROM listing_inquiries i
            JOIN listings l ON l.id = i.listing_id
            JOIN games g ON g.id = l.game_id
            JOIN users b ON b.id = i.buyer_id
            JOIN users s ON s.id = i.seller_id
            WHERE i.buyer_id = :u1 OR i.seller_id = :u2
            GROUP BY i.listing_id, i.buyer_id, i.seller_id, l.title, l.price, g.name, g.icon_path, b.name, s.name
            ORDER BY last_message_at DESC
            LIMIT 80
        ');
        $stmt->execute(['u1' => $userId, 'u2' => $userId]);
        return $stmt->fetchAll() ?: [];
    }
}
