<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PaymentRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @param array<string, mixed> $details
     */
    public function create(
        int $orderId,
        string $gateway,
        string $reference,
        int $amount,
        string $checkoutUrl,
        ?string $externalId = null,
        array $details = []
    ): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO payments (
                order_id, gateway, reference, external_id, amount, status, checkout_url,
                payment_channel, qr_string, va_number, va_bank, channel_fee, customer_pays, expires_at
            ) VALUES (
                :order_id, :gateway, :reference, :external_id, :amount, \'pending\', :checkout_url,
                :payment_channel, :qr_string, :va_number, :va_bank, :channel_fee, :customer_pays, :expires_at
            )
            RETURNING id
        ');
        $stmt->execute([
            'order_id' => $orderId,
            'gateway' => $gateway,
            'reference' => $reference,
            'external_id' => $externalId,
            'amount' => $amount,
            'checkout_url' => $checkoutUrl,
            'payment_channel' => $details['payment_channel'] ?? null,
            'qr_string' => $details['qr_string'] ?? null,
            'va_number' => $details['va_number'] ?? null,
            'va_bank' => $details['va_bank'] ?? null,
            'channel_fee' => (int) ($details['channel_fee'] ?? 0),
            'customer_pays' => isset($details['customer_pays']) ? (int) $details['customer_pays'] : $amount,
            'expires_at' => !empty($details['expires_at']) ? (string) $details['expires_at'] : null,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function expirePendingForOrder(int $orderId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE payments
            SET status = 'expired', updated_at = NOW()
            WHERE order_id = :order_id AND status = 'pending'
        ");
        $stmt->execute(['order_id' => $orderId]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestActiveForOrder(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM payments
            WHERE order_id = :order_id
              AND status IN ('pending', 'paid')
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ");
        $stmt->execute(['order_id' => $orderId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByReference(string $reference): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE reference = :ref LIMIT 1');
        $stmt->execute(['ref' => $reference]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByReferenceForUpdate(string $reference): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE reference = :ref FOR UPDATE');
        $stmt->execute(['ref' => $reference]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestForOrder(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM payments
            WHERE order_id = :order_id
            ORDER BY created_at DESC
            LIMIT 1
        ');
        $stmt->execute(['order_id' => $orderId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $verifiedPayload
     */
    public function markPaid(int $paymentId, string $method, array $verifiedPayload): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE payments
            SET status = \'paid\',
                method = :method,
                verified_payload = :payload,
                paid_at = NOW(),
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            'id' => $paymentId,
            'method' => $method,
            'payload' => json_encode($verifiedPayload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * @param array<string, mixed> $verifiedPayload
     */
    public function markStatus(int $paymentId, string $status, array $verifiedPayload): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE payments
            SET status = :status,
                verified_payload = :payload,
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            'id' => $paymentId,
            'status' => $status,
            'payload' => json_encode($verifiedPayload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Data rekonsiliasi pembayaran vs order untuk halaman admin.
     *
     * @return list<array<string, mixed>>
     */
    public function reconciliationRows(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('
            SELECT p.id, p.reference, p.gateway, p.amount AS payment_amount, p.method, p.status AS payment_status,
                   p.paid_at, p.created_at,
                   o.id AS order_id, o.order_code, o.buyer_total_amount AS order_amount, o.status AS order_status
            FROM payments p
            JOIN orders o ON o.id = p.order_id
            ORDER BY p.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
}
