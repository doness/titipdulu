<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PayoutAccountRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM user_payout_accounts
            WHERE user_id = :uid
            ORDER BY is_primary DESC, id ASC
        ');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM user_payout_accounts
            WHERE id = :id AND user_id = :uid
            LIMIT 1
        ');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPrimaryForUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM user_payout_accounts
            WHERE user_id = :uid
            ORDER BY is_primary DESC, id ASC
            LIMIT 1
        ');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(
        int $userId,
        string $accountType,
        string $providerCode,
        string $providerName,
        string $accountNumber,
        string $accountHolderName,
        bool $makePrimary
    ): int {
        $existing = $this->listByUser($userId);
        $shouldBePrimary = $makePrimary || $existing === [];

        $this->pdo->beginTransaction();
        try {
            if ($shouldBePrimary) {
                $clear = $this->pdo->prepare('UPDATE user_payout_accounts SET is_primary = FALSE, updated_at = NOW() WHERE user_id = :uid AND is_primary = TRUE');
                $clear->execute(['uid' => $userId]);
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO user_payout_accounts (
                    user_id, account_type, provider_code, provider_name,
                    account_number, account_holder_name, is_primary
                ) VALUES (
                    :uid, :type, :pcode, :pname, :num, :holder, :prim
                )
                RETURNING id
            ');
            $stmt->execute([
                'uid' => $userId,
                'type' => $accountType,
                'pcode' => $providerCode,
                'pname' => $providerName,
                'num' => $accountNumber,
                'holder' => $accountHolderName,
                'prim' => $shouldBePrimary ? 'true' : 'false',
            ]);
            $newId = (int) $stmt->fetchColumn();

            if ($shouldBePrimary) {
                $this->syncPrimaryToUserRow($userId, $accountType, $providerName, $accountNumber, $accountHolderName);
            }

            $this->pdo->commit();
            return $newId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateForUser(
        int $id,
        int $userId,
        string $accountType,
        string $providerCode,
        string $providerName,
        string $accountNumber,
        string $accountHolderName,
        bool $makePrimary
    ): bool {
        $existing = $this->findForUser($id, $userId);
        if ($existing === null) {
            return false;
        }

        $currentlyPrimary = !empty($existing['is_primary']);
        $finalPrimary = $currentlyPrimary || $makePrimary;

        $this->pdo->beginTransaction();
        try {
            if ($makePrimary && !$currentlyPrimary) {
                $clear = $this->pdo->prepare('UPDATE user_payout_accounts SET is_primary = FALSE, updated_at = NOW() WHERE user_id = :uid AND is_primary = TRUE');
                $clear->execute(['uid' => $userId]);
            }

            $stmt = $this->pdo->prepare('
                UPDATE user_payout_accounts
                SET account_type = :type,
                    provider_code = :pcode,
                    provider_name = :pname,
                    account_number = :num,
                    account_holder_name = :holder,
                    is_primary = :prim,
                    updated_at = NOW()
                WHERE id = :id AND user_id = :uid
            ');
            $stmt->execute([
                'id' => $id,
                'uid' => $userId,
                'type' => $accountType,
                'pcode' => $providerCode,
                'pname' => $providerName,
                'num' => $accountNumber,
                'holder' => $accountHolderName,
                'prim' => $finalPrimary ? 'true' : 'false',
            ]);

            if ($finalPrimary) {
                $this->syncPrimaryToUserRow($userId, $accountType, $providerName, $accountNumber, $accountHolderName);
            }

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function setPrimary(int $id, int $userId): bool
    {
        $target = $this->findForUser($id, $userId);
        if ($target === null) {
            return false;
        }

        $this->pdo->beginTransaction();
        try {
            $clear = $this->pdo->prepare('UPDATE user_payout_accounts SET is_primary = FALSE, updated_at = NOW() WHERE user_id = :uid AND is_primary = TRUE');
            $clear->execute(['uid' => $userId]);

            $set = $this->pdo->prepare('UPDATE user_payout_accounts SET is_primary = TRUE, updated_at = NOW() WHERE id = :id AND user_id = :uid');
            $set->execute(['id' => $id, 'uid' => $userId]);

            $this->syncPrimaryToUserRow(
                $userId,
                (string) $target['account_type'],
                (string) $target['provider_name'],
                (string) $target['account_number'],
                (string) $target['account_holder_name']
            );

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $target = $this->findForUser($id, $userId);
        if ($target === null) {
            return false;
        }

        $wasPrimary = !empty($target['is_primary']);
        $this->pdo->beginTransaction();
        try {
            $del = $this->pdo->prepare('DELETE FROM user_payout_accounts WHERE id = :id AND user_id = :uid');
            $del->execute(['id' => $id, 'uid' => $userId]);

            if ($wasPrimary) {
                $next = $this->findPrimaryForUser($userId);
                if ($next !== null) {
                    $promote = $this->pdo->prepare('UPDATE user_payout_accounts SET is_primary = TRUE, updated_at = NOW() WHERE id = :id');
                    $promote->execute(['id' => (int) $next['id']]);
                    $this->syncPrimaryToUserRow(
                        $userId,
                        (string) $next['account_type'],
                        (string) $next['provider_name'],
                        (string) $next['account_number'],
                        (string) $next['account_holder_name']
                    );
                } else {
                    $clearUser = $this->pdo->prepare('UPDATE users SET bank_name = NULL, bank_account_number = NULL, bank_account_name = NULL, updated_at = NOW() WHERE id = :uid');
                    $clearUser->execute(['uid' => $userId]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function syncPrimaryToUserRow(
        int $userId,
        string $accountType,
        string $providerName,
        string $accountNumber,
        string $accountHolderName
    ): void {
        $label = $accountType === 'ewallet' ? 'E-Wallet: ' . $providerName : $providerName;
        $stmt = $this->pdo->prepare('
            UPDATE users
            SET bank_name = :bname,
                bank_account_number = :bnum,
                bank_account_name = :bholder,
                updated_at = NOW()
            WHERE id = :uid
        ');
        $stmt->execute([
            'uid' => $userId,
            'bname' => $label,
            'bnum' => $accountNumber,
            'bholder' => $accountHolderName,
        ]);
    }
}
