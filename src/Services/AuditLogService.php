<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditLogRepository;

final class AuditLogService
{
    private AuditLogRepository $repo;

    public function __construct(?AuditLogRepository $repo = null)
    {
        $this->repo = $repo ?? new AuditLogRepository();
    }

    /**
     * @param array<string, mixed>|null $beforeData
     * @param array<string, mixed>|null $afterData
     */
    public function record(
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
        $this->repo->insert(
            $actorId,
            $actorRole,
            $action,
            $entityType,
            $entityId,
            $ipAddress,
            $userAgent,
            $beforeData,
            $afterData
        );
    }
}
