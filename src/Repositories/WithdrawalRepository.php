<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class WithdrawalRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO withdrawals (
                user_id, wallet_id, amount, bank_name, bank_account_number, bank_account_name,
                status, requires_two_approvers, payout_mode
            ) VALUES (
                :user_id, :wallet_id, :amount, :bank_name, :bank_account_number, :bank_account_name,
                \'pending\', :requires_two_approvers, :payout_mode
            )
            RETURNING id
        ');
        $stmt->execute([
            'user_id' => (int) $data['user_id'],
            'wallet_id' => (int) $data['wallet_id'],
            'amount' => (int) $data['amount'],
            'bank_name' => (string) $data['bank_name'],
            'bank_account_number' => (string) $data['bank_account_number'],
            'bank_account_name' => (string) $data['bank_account_name'],
            'requires_two_approvers' => !empty($data['requires_two_approvers']) ? 'true' : 'false',
            'payout_mode' => (string) ($data['payout_mode'] ?? 'manual'),
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM withdrawals WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM withdrawals WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM withdrawals
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT 50
        ');
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(?string $status = null): array
    {
        $where = $status !== null && $status !== '' ? 'WHERE w.status = :status' : '';
        $stmt = $this->pdo->prepare("
            SELECT w.*,
                   u.name AS user_name,
                   u.email AS user_email,
                   a1.name AS first_approver_name,
                   a2.name AS second_approver_name
            FROM withdrawals w
            JOIN users u ON u.id = w.user_id
            LEFT JOIN users a1 ON a1.id = w.first_approver_id
            LEFT JOIN users a2 ON a2.id = w.second_approver_id
            {$where}
            ORDER BY w.created_at DESC
            LIMIT 100
        ");
        if ($status !== null && $status !== '') {
            $stmt->execute(['status' => $status]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll() ?: [];
    }
}
