<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class NotificationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(
        int $userId,
        string $title,
        string $body,
        ?string $linkUrl = null,
        string $category = 'transaction'
    ): int {
        $cat = in_array($category, ['transaction', 'chat'], true) ? $category : 'transaction';
        $stmt = $this->pdo->prepare('
            INSERT INTO user_notifications (user_id, category, title, body, link_url)
            VALUES (:user_id, :category, :title, :body, :link_url)
            RETURNING id
        ');
        $stmt->execute([
            'user_id' => $userId,
            'category' => $cat,
            'title' => mb_substr(trim($title), 0, 180),
            'body' => trim($body),
            'link_url' => $linkUrl,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRecentByCategory(int $userId, string $category, int $limit = 10): array
    {
        $cat = in_array($category, ['transaction', 'chat'], true) ? $category : 'transaction';
        $stmt = $this->pdo->prepare('
            SELECT * FROM user_notifications
            WHERE user_id = :user_id AND category = :category
            ORDER BY created_at DESC, id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':category', $cat);
        $stmt->bindValue(':lim', max(1, min(30, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array{transaction: int, chat: int}
     */
    public function countUnreadByCategory(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT category, COUNT(*) AS cnt
            FROM user_notifications
            WHERE user_id = :user_id AND is_read = FALSE
            GROUP BY category
        ');
        $stmt->execute(['user_id' => $userId]);
        $out = ['transaction' => 0, 'chat' => 0];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $c = (string) ($row['category'] ?? 'transaction');
            if (isset($out[$c])) {
                $out[$c] = (int) $row['cnt'];
            }
        }
        return $out;
    }

    public function markAllRead(int $userId, ?string $category = null): void
    {
        if ($category !== null && in_array($category, ['transaction', 'chat'], true)) {
            $stmt = $this->pdo->prepare('
                UPDATE user_notifications
                SET is_read = TRUE
                WHERE user_id = :user_id AND category = :category AND is_read = FALSE
            ');
            $stmt->execute(['user_id' => $userId, 'category' => $category]);
            return;
        }

        $stmt = $this->pdo->prepare('UPDATE user_notifications SET is_read = TRUE WHERE user_id = :user_id AND is_read = FALSE');
        $stmt->execute(['user_id' => $userId]);
    }

    public function purgeOlderThanDays(int $days): int
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM user_notifications
            WHERE created_at < NOW() - (:days * INTERVAL '1 day')
        ");
        $stmt->bindValue(':days', max(1, $days), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount();
    }
}
