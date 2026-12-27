<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MessageRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(
        int $orderId,
        int $senderId,
        string $bodyOriginal,
        string $bodyCensored,
        bool $wasCensored,
        ?string $attachmentPath = null
    ): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO messages (order_id, sender_id, body_original, body_censored, was_censored, attachment_path)
            VALUES (:order_id, :sender_id, :body_original, :body_censored, :was_censored, :attachment_path)
            RETURNING id
        ');
        $stmt->execute([
            'order_id' => $orderId,
            'sender_id' => $senderId,
            'body_original' => $bodyOriginal,
            'body_censored' => $bodyCensored,
            'was_censored' => $wasCensored ? 'true' : 'false',
            'attachment_path' => $attachmentPath,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, u.name AS sender_name, u.email AS sender_email, u.role AS sender_role
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.order_id = :order_id
            ORDER BY m.created_at ASC, m.id ASC
        ');
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdWithOrder(int $messageId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, o.buyer_id, o.seller_id, o.order_code
            FROM messages m
            JOIN orders o ON o.id = m.order_id
            WHERE m.id = :id
            LIMIT 1
        ');
        $stmt->execute(['id' => $messageId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Ambil pesan chat yang sudah melewati masa retensi (misal > 30 hari / hari ke-31),
     * mengecualikan pesanan yang masih berstatus sengketa atau perlu_dicek.
     *
     * @return list<array{id: int, attachment_path: string|null}>
     */
    public function findExpiredForPurge(int $retentionDays): array
    {
        $days = max(1, $retentionDays);
        $stmt = $this->pdo->prepare("
            SELECT m.id, m.attachment_path
            FROM messages m
            JOIN orders o ON o.id = m.order_id
            WHERE m.created_at < NOW() - (:days * INTERVAL '1 day')
              AND o.status NOT IN ('sengketa', 'perlu_dicek')
            ORDER BY m.id ASC
            LIMIT 1000
        ");
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @param list<int> $ids
     */
    public function deleteByIds(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("DELETE FROM messages WHERE id IN ({$placeholders})");
        $stmt->execute(array_values($ids));
        return $stmt->rowCount();
    }

    /**
     * Daftar thread chat pesanan untuk pantauan dan transcript di Panel Admin.
     *
     * @return list<array<string, mixed>>
     */
    public function listOrderChatThreadsForAdmin(string $filter = 'all', string $q = ''): array
    {
        $where = [];
        $params = [];

        if ($filter === 'censored') {
            $where[] = 'EXISTS (SELECT 1 FROM messages m2 WHERE m2.order_id = o.id AND m2.was_censored = TRUE)';
        } elseif ($filter === 'dispute') {
            $where[] = "o.status = 'sengketa'";
        }

        $cleanQ = trim($q);
        if ($cleanQ !== '') {
            $where[] = '(
                o.order_code ILIKE :q1
                OR b.name ILIKE :q2
                OR s.name ILIKE :q3
                OR l.title ILIKE :q4
                OR EXISTS (SELECT 1 FROM messages m3 WHERE m3.order_id = o.id AND m3.body_original ILIKE :q5)
            )';
            $like = '%' . $cleanQ . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT
                o.id AS order_id,
                o.order_code,
                o.status AS order_status,
                o.buyer_total_amount,
                l.title AS listing_title,
                b.name AS buyer_name,
                b.email AS buyer_email,
                s.name AS seller_name,
                s.email AS seller_email,
                COUNT(m.id) AS message_count,
                SUM(CASE WHEN m.was_censored THEN 1 ELSE 0 END) AS censored_count,
                SUM(CASE WHEN m.attachment_path IS NOT NULL THEN 1 ELSE 0 END) AS attachment_count,
                MAX(m.created_at) AS last_message_at
            FROM orders o
            JOIN messages m ON m.order_id = o.id
            JOIN listings l ON l.id = o.listing_id
            JOIN users b ON b.id = o.buyer_id
            JOIN users s ON s.id = o.seller_id
            {$whereSql}
            GROUP BY o.id, l.title, b.name, b.email, s.name, s.email
            ORDER BY MAX(m.created_at) DESC
            LIMIT 80
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }
}
