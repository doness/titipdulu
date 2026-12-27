<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class KycRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestForUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM kyc_verifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 1
        ');
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM kyc_verifications WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(?string $status = null): array
    {
        $where = $status !== null && $status !== '' ? 'WHERE k.status = :status' : '';
        $stmt = $this->pdo->prepare("
            SELECT k.*, u.name AS user_name, u.email AS user_email,
                   u.bank_name, u.bank_account_number, u.bank_account_name
            FROM kyc_verifications k
            JOIN users u ON u.id = k.user_id
            {$where}
            ORDER BY k.created_at DESC
            LIMIT 100
        ");
        if ($status !== null && $status !== '') {
            $stmt->execute(['status' => $status]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll() ?: [];
    }

    public function createAndUpdateUser(
        int $userId,
        string $fullName,
        string $nikHash,
        string $ktpPath,
        ?string $selfiePath,
        string $bankName,
        string $bankAccountNumber,
        string $bankAccountName
    ): int {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO kyc_verifications (
                    user_id, full_name, nik_hash, ktp_image_path, selfie_image_path, status
                ) VALUES (
                    :user_id, :full_name, :nik_hash, :ktp_path, :selfie_path, \'pending\'
                )
                RETURNING id
            ');
            $stmt->execute([
                'user_id' => $userId,
                'full_name' => $fullName,
                'nik_hash' => $nikHash,
                'ktp_path' => $ktpPath,
                'selfie_path' => $selfiePath,
            ]);
            $kycId = (int) $stmt->fetchColumn();

            $upd = $this->pdo->prepare('
                UPDATE users
                SET kyc_status = \'pending\',
                    role = CASE WHEN role = \'buyer\' THEN \'seller\' ELSE role END,
                    bank_name = :bank_name,
                    bank_account_number = :bank_account_number,
                    bank_account_name = :bank_account_name,
                    updated_at = NOW()
                WHERE id = :user_id
            ');
            $upd->execute([
                'user_id' => $userId,
                'bank_name' => $bankName,
                'bank_account_number' => $bankAccountNumber,
                'bank_account_name' => $bankAccountName,
            ]);

            $this->pdo->commit();
            return $kycId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
