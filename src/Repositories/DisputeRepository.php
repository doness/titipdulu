<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class DisputeRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(int $orderId, int $openedBy, string $reason): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO disputes (order_id, opened_by, reason, status)
            VALUES (:order_id, :opened_by, :reason, 'open')
            RETURNING id
        ");
        $stmt->execute([
            'order_id' => $orderId,
            'opened_by' => $openedBy,
            'reason' => $reason,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function addEvidence(int $disputeId, int $uploadedBy, string $filePath, string $mimeType, ?string $description): void
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO dispute_evidence (dispute_id, uploaded_by, file_path, mime_type, description)
            VALUES (:dispute_id, :uploaded_by, :file_path, :mime_type, :description)
        ');
        $stmt->execute([
            'dispute_id' => $disputeId,
            'uploaded_by' => $uploadedBy,
            'file_path' => $filePath,
            'mime_type' => $mimeType,
            'description' => $description,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(): array
    {
        $stmt = $this->pdo->query('
            SELECT d.*,
                   o.order_code, o.buyer_total_amount, o.seller_net_amount, o.status AS order_status,
                   l.title AS listing_title, g.name AS game_name,
                   b.name AS buyer_name, s.name AS seller_name
            FROM disputes d
            JOIN orders o ON o.id = d.order_id
            JOIN listings l ON l.id = o.listing_id
            JOIN games g ON g.id = l.game_id
            JOIN users b ON b.id = o.buyer_id
            JOIN users s ON s.id = o.seller_id
            ORDER BY CASE WHEN d.status IN (\'open\', \'under_review\') THEN 0 ELSE 1 END, d.created_at ASC
            LIMIT 100
        ');
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM disputes WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM disputes WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEvidence(int $disputeId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT de.*, u.name AS uploader_name
            FROM dispute_evidence de
            JOIN users u ON u.id = de.uploaded_by
            WHERE de.dispute_id = :id
            ORDER BY de.created_at ASC
        ');
        $stmt->execute(['id' => $disputeId]);
        return $stmt->fetchAll() ?: [];
    }
}
