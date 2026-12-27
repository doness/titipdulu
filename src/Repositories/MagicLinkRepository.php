<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MagicLinkRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function create(
        string $email,
        string $purpose,
        string $tokenHash,
        array $payload,
        string $ip,
        string $userAgent,
        int $ttlMinutes = 15
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO auth_magic_links (
                email, purpose, token_hash, payload_json, ip_address, user_agent, expires_at
            ) VALUES (
                :email, :purpose, :token_hash, :payload_json, :ip, :ua,
                NOW() + (:ttl || ' minutes')::interval
            )
            RETURNING id
        ");
        $stmt->execute([
            'email' => strtolower(trim($email)),
            'purpose' => $purpose,
            'token_hash' => $tokenHash,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'ip' => $ip,
            'ua' => mb_substr($userAgent, 0, 500),
            'ttl' => $ttlMinutes,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengonsumsi token secara atomik (sekali pakai, anti race-condition).
     *
     * @return array<string, mixed>|null
     */
    public function consumeByHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare('
            UPDATE auth_magic_links
            SET used_at = NOW()
            WHERE token_hash = :hash
              AND used_at IS NULL
              AND expires_at > NOW()
            RETURNING id, email, purpose, payload_json, expires_at, created_at
        ');
        $stmt->execute(['hash' => $tokenHash]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $row['payload'] = json_decode((string) ($row['payload_json'] ?? '{}'), true) ?: [];
        return $row;
    }

    public function pruneExpired(): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM auth_magic_links WHERE expires_at < NOW() - INTERVAL '1 day'");
        $stmt->execute();
        return $stmt->rowCount();
    }
}
