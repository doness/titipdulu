<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class OrderRepository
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
            INSERT INTO orders (
                order_code, listing_id, buyer_id, seller_id, delivery_method, status,
                quantity, unit_price, unit_label, server_name,
                item_amount, fee_amount, buyer_fee_amount, seller_fee_amount, fee_payer,
                buyer_total_amount, seller_net_amount,
                buyer_game_identity, pay_deadline_at
            ) VALUES (
                :order_code, :listing_id, :buyer_id, :seller_id, :delivery_method, \'dibuat\',
                :quantity, :unit_price, :unit_label, :server_name,
                :item_amount, :fee_amount, :buyer_fee_amount, :seller_fee_amount, :fee_payer,
                :buyer_total_amount, :seller_net_amount,
                :buyer_game_identity, NOW() + (:pay_minutes || \' minutes\')::interval
            )
            RETURNING id
        ');
        $stmt->execute([
            'order_code' => (string) $data['order_code'],
            'listing_id' => (int) $data['listing_id'],
            'buyer_id' => (int) $data['buyer_id'],
            'seller_id' => (int) $data['seller_id'],
            'delivery_method' => (string) $data['delivery_method'],
            'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
            'unit_price' => (int) ($data['unit_price'] ?? $data['item_amount']),
            'unit_label' => (string) ($data['unit_label'] ?? 'pcs'),
            'server_name' => $data['server_name'] ?? null,
            'item_amount' => (int) $data['item_amount'],
            'fee_amount' => (int) $data['fee_amount'],
            'buyer_fee_amount' => (int) ($data['buyer_fee_amount'] ?? 0),
            'seller_fee_amount' => (int) ($data['seller_fee_amount'] ?? 0),
            'fee_payer' => (string) $data['fee_payer'],
            'buyer_total_amount' => (int) $data['buyer_total_amount'],
            'seller_net_amount' => (int) $data['seller_net_amount'],
            'buyer_game_identity' => $data['buyer_game_identity'] ?? null,
            'pay_minutes' => (int) $data['pay_deadline_minutes'],
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT o.*,
                   l.title AS listing_title,
                   l.type AS listing_type,
                   l.city AS listing_city,
                   g.name AS game_name,
                   g.slug AS game_slug,
                   g.genre AS game_genre,
                   g.risk_note AS game_risk_note,
                   b.name AS buyer_name,
                   s.name AS seller_name,
                   s.kyc_status AS seller_kyc_status
            FROM orders o
            JOIN listings l ON l.id = o.listing_id
            JOIN games g ON g.id = l.game_id
            JOIN users b ON b.id = o.buyer_id
            JOIN users s ON s.id = o.seller_id
            WHERE o.order_code = :code
            LIMIT 1
        ');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCodeForUpdate(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE order_code = :code FOR UPDATE');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findForUser(int $userId, string $perspective = 'all'): array
    {
        $where = match ($perspective) {
            'buyer' => 'o.buyer_id = :uid',
            'seller' => 'o.seller_id = :uid',
            default => '(o.buyer_id = :uid OR o.seller_id = :uid)',
        };

        $stmt = $this->pdo->prepare("
            SELECT o.*,
                   l.title AS listing_title,
                   g.name AS game_name,
                   b.name AS buyer_name,
                   s.name AS seller_name
            FROM orders o
            JOIN listings l ON l.id = o.listing_id
            JOIN games g ON g.id = l.game_id
            JOIN users b ON b.id = o.buyer_id
            JOIN users s ON s.id = o.seller_id
            WHERE {$where}
            ORDER BY o.created_at DESC
            LIMIT 100
        ");
        $stmt->execute(['uid' => $userId]);
        $rows = $stmt->fetchAll() ?: [];
        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function addEvent(
        int $orderId,
        ?string $fromStatus,
        string $toStatus,
        ?int $actorId,
        string $actorRole,
        ?string $note = null,
        array $metadata = []
    ): void {
        $stmt = $this->pdo->prepare('
            INSERT INTO order_events (order_id, from_status, to_status, actor_id, actor_role, note, metadata)
            VALUES (:order_id, :from_status, :to_status, :actor_id, :actor_role, :note, :metadata)
        ');
        $stmt->execute([
            'order_id' => $orderId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actorId,
            'actor_role' => $actorRole,
            'note' => $note,
            'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEvents(int $orderId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT oe.*, u.name AS actor_name
            FROM order_events oe
            LEFT JOIN users u ON u.id = oe.actor_id
            WHERE oe.order_id = :order_id
            ORDER BY oe.created_at ASC, oe.id ASC
        ');
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['listing_id'] = (int) $row['listing_id'];
        $row['buyer_id'] = (int) $row['buyer_id'];
        $row['seller_id'] = (int) $row['seller_id'];
        $row['item_amount'] = (int) $row['item_amount'];
        $row['fee_amount'] = (int) $row['fee_amount'];
        $row['buyer_total_amount'] = (int) $row['buyer_total_amount'];
        $row['seller_net_amount'] = (int) $row['seller_net_amount'];
        $row['delivery_proof_paths'] = json_decode((string) ($row['delivery_proof_paths'] ?? '[]'), true) ?: [];
        $row['credentials_checklist'] = json_decode((string) ($row['credentials_checklist'] ?? '{}'), true) ?: [];
        return $row;
    }
}
