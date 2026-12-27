<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Mencari pengguna berdasarkan email penuh atau username (bagian sebelum @ atau nama persis).
     *
     * @return array<string, mixed>|null
     */
    public function findByLoginIdentifier(string $identifier): ?array
    {
        $clean = strtolower(trim($identifier));
        if ($clean === '') {
            return null;
        }
        $stmt = $this->pdo->prepare('
            SELECT * FROM users
            WHERE LOWER(email) = :id1
               OR LOWER(SPLIT_PART(email, \'@\', 1)) = :id2
            LIMIT 1
        ');
        $stmt->execute(['id1' => $clean, 'id2' => $clean]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByGoogleSub(string $googleSub): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE google_sub = :sub LIMIT 1');
        $stmt->execute(['sub' => $googleSub]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function linkGoogleSub(int $userId, string $googleSub): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE users
            SET google_sub = :sub,
                updated_at = NOW()
            WHERE id = :id AND (google_sub IS NULL OR google_sub = :sub2)
        ');
        $stmt->execute(['id' => $userId, 'sub' => $googleSub, 'sub2' => $googleSub]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByNeonAuthId(string $neonAuthUserId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE neon_auth_user_id = :nid LIMIT 1');
        $stmt->execute(['nid' => $neonAuthUserId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function linkNeonAuthId(int $userId, string $neonAuthUserId): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE users
            SET neon_auth_user_id = :nid,
                updated_at = NOW()
            WHERE id = :id AND (neon_auth_user_id IS NULL OR neon_auth_user_id = :nid2)
        ');
        $stmt->execute(['id' => $userId, 'nid' => $neonAuthUserId, 'nid2' => $neonAuthUserId]);
    }

    /**
     * Memverifikasi session token Neon Auth langsung terhadap tabel neon_auth.session + neon_auth.user
     * di database PostgreSQL Neon yang sama (anti-spoofing, tanpa ketergantungan request keluar).
     *
     * @return array<string, mixed>|null
     */
    public function findActiveNeonAuthSession(string $sessionToken): ?array
    {
        $clean = trim($sessionToken);
        if ($clean === '') {
            return null;
        }
        $stmt = $this->pdo->prepare('
            SELECT
                u.id::text AS neon_user_id,
                u.email,
                u.name,
                u."emailVerified" AS email_verified,
                u.banned,
                s."expiresAt" AS expires_at
            FROM neon_auth.session s
            JOIN neon_auth."user" u ON u.id = s."userId"
            WHERE s.token = :token
              AND s."expiresAt" > NOW()
            LIMIT 1
        ');
        $stmt->execute(['token' => $clean]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO users (
                name, email, password_hash, phone, role, neon_auth_user_id, google_sub, avatar_path,
                age_confirmed_at, terms_accepted_at
            ) VALUES (
                :name, :email, :password_hash, :phone, :role, :neon_auth_user_id, :google_sub, :avatar_path,
                NOW(), NOW()
            )
            RETURNING id
        ');
        $stmt->execute([
            'name' => $data['name'],
            'email' => strtolower((string) $data['email']),
            'password_hash' => $data['password_hash'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'] ?? 'buyer',
            'neon_auth_user_id' => $data['neon_auth_user_id'] ?? null,
            'google_sub' => $data['google_sub'] ?? null,
            'avatar_path' => $data['avatar_path'] ?? \App\Core\Avatar::randomLocalPath(),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function recordFailedLogin(int $userId, int $maxAttempts, int $lockMinutes): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE users
            SET failed_login_attempts = failed_login_attempts + 1,
                locked_until = CASE
                    WHEN failed_login_attempts + 1 >= :max_attempts
                    THEN NOW() + (:lock_minutes || \' minutes\')::interval
                    ELSE locked_until
                END,
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            'id' => $userId,
            'max_attempts' => $maxAttempts,
            'lock_minutes' => $lockMinutes,
        ]);
    }

    public function recordSuccessfulLogin(int $userId): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE users
            SET failed_login_attempts = 0,
                locked_until = NULL,
                last_login_at = NOW(),
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute(['id' => $userId]);
    }
}
