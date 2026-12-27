<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReportRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function create(int $listingId, int $reporterId, string $reason, ?string $details): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO reports (listing_id, reporter_id, reason, details, status)
            VALUES (:listing_id, :reporter_id, :reason, :details, \'open\')
            RETURNING id
        ');
        $stmt->execute([
            'listing_id' => $listingId,
            'reporter_id' => $reporterId,
            'reason' => $reason,
            'details' => $details,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function hasOpenReport(int $listingId, int $reporterId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1 FROM reports
            WHERE listing_id = :listing_id AND reporter_id = :reporter_id AND status = \'open\'
            LIMIT 1
        ');
        $stmt->execute(['listing_id' => $listingId, 'reporter_id' => $reporterId]);
        return $stmt->fetchColumn() !== false;
    }
}
