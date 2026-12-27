<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class WalletRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function createForUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO wallets (user_id, available_balance, pending_balance)
            VALUES (:user_id, 0, 0)
            ON CONFLICT (user_id) DO NOTHING
            RETURNING id
        ');
        $stmt->execute(['user_id' => $userId]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $select = $this->pdo->prepare('SELECT id FROM wallets WHERE user_id = :user_id LIMIT 1');
        $select->execute(['user_id' => $userId]);
        return (int) $select->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM wallets WHERE user_id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Mengunci baris wallet dengan SELECT ... FOR UPDATE untuk operasi uang yang aman dari race condition.
     *
     * @return array<string, mixed>|null
     */
    public function findByUserIdForUpdate(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM wallets WHERE user_id = :user_id FOR UPDATE');
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $walletId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM wallets WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $walletId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function addPendingBalance(int $walletId, int $amount): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE wallets
            SET pending_balance = pending_balance + :amount, updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute(['id' => $walletId, 'amount' => $amount]);
    }

    public function releasePendingToAvailable(int $walletId, int $amount): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE wallets
            SET pending_balance = pending_balance - :amt1,
                available_balance = available_balance + :amt2,
                updated_at = NOW()
            WHERE id = :id AND pending_balance >= :amt3
        ');
        $stmt->execute(['id' => $walletId, 'amt1' => $amount, 'amt2' => $amount, 'amt3' => $amount]);
    }

    public function deductAvailableBalance(int $walletId, int $amount): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE wallets
            SET available_balance = available_balance - :amt1, updated_at = NOW()
            WHERE id = :id AND available_balance >= :amt2
        ');
        $stmt->execute(['id' => $walletId, 'amt1' => $amount, 'amt2' => $amount]);
        return $stmt->rowCount() === 1;
    }

    public function refundAvailableBalance(int $walletId, int $amount): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE wallets
            SET available_balance = available_balance + :amount, updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute(['id' => $walletId, 'amount' => $amount]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ledgerHistory(int $walletId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM ledger_entries
            WHERE wallet_id = :wallet_id
            ORDER BY created_at DESC, id DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':wallet_id', $walletId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
}
