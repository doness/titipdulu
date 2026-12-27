<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AuditLogRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array<string, mixed>|null $beforeData
     * @param array<string, mixed>|null $afterData
     */
    public function insert(
        ?int $actorId,
        string $actorRole,
        string $action,
        ?string $entityType,
        ?string $entityId,
        string $ipAddress,
        string $userAgent,
        ?array $beforeData = null,
        ?array $afterData = null
    ): void {
        $stmt = $this->pdo->prepare('
            INSERT INTO audit_logs (
                actor_id, actor_role, action, entity_type, entity_id,
                ip_address, user_agent, before_data, after_data
            ) VALUES (
                :actor_id, :actor_role, :action, :entity_type, :entity_id,
                :ip_address, :user_agent, :before_data, :after_data
            )
        ');
        $stmt->execute([
            'actor_id' => $actorId,
            'actor_role' => $actorRole,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'before_data' => $beforeData !== null ? json_encode($beforeData, JSON_UNESCAPED_UNICODE) : null,
            'after_data' => $afterData !== null ? json_encode($afterData, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
