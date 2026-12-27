<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Database;
use App\Repositories\DisputeRepository;
use App\Repositories\OrderRepository;
use PDO;

final class DisputeService
{
    private PDO $pdo;
    private DisputeRepository $disputes;
    private OrderRepository $orders;
    private LedgerService $ledger;
    private UploadService $uploads;
    private AuditLogService $audit;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->disputes = new DisputeRepository($this->pdo);
        $this->orders = new OrderRepository($this->pdo);
        $this->ledger = new LedgerService($this->pdo);
        $this->uploads = new UploadService();
        $this->audit = new AuditLogService();
    }

    /**
     * Pembeli membuka sengketa untuk pesanan dibayar / barang_dikirim.
     *
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string}
     */
    public function openDispute(string $orderCode, int $buyerId, string $reason, array $files): array
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 10) {
            return ['ok' => false, 'error' => Copy::get('dispute.err_reason')];
        }

        $uploaded = null;
        if (!empty($files['evidence_image']) && (int) ($files['evidence_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->uploads->storeImage($files['evidence_image'], 'evidence');
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $uploaded = $up;
        }

        $this->pdo->beginTransaction();
        try {
            $order = $this->orders->findByCodeForUpdate($orderCode);
            if ($order === null || (int) $order['buyer_id'] !== $buyerId) {
                $this->pdo->rollBack();
                if ($uploaded !== null) {
                    $this->uploads->delete((string) $uploaded['path']);
                }
                return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
            }

            if (!OrderService::canTransition((string) $order['status'], 'sengketa')) {
                $this->pdo->rollBack();
                if ($uploaded !== null) {
                    $this->uploads->delete((string) $uploaded['path']);
                }
                return ['ok' => false, 'error' => Copy::get('order.err_invalid_transition')];
            }

            $disputeId = $this->disputes->create((int) $order['id'], $buyerId, mb_substr($cleanReason, 0, 1500));
            if ($uploaded !== null) {
                $this->disputes->addEvidence($disputeId, $buyerId, (string) $uploaded['path'], (string) $uploaded['mime'], 'Bukti awal sengketa');
            }

            $upd = $this->pdo->prepare("UPDATE orders SET status = 'sengketa', updated_at = NOW() WHERE id = :id");
            $upd->execute(['id' => (int) $order['id']]);
            $this->orders->addEvent((int) $order['id'], (string) $order['status'], 'sengketa', $buyerId, 'buyer', 'Pembeli mengajukan sengketa');

            $this->pdo->commit();
            (new NotificationService())->notifyAdmins(
                'SENGKETA BARU #' . (string) $order['order_code'],
                'Pembeli membuka sengketa untuk pesanan #' . (string) $order['order_code'] . '. Dana pesanan dibekukan dan menunggu peninjauan bukti serta chat oleh admin.',
                '/admin/sengketa'
            );
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($uploaded !== null) {
                $this->uploads->delete((string) $uploaded['path']);
            }
            throw $e;
        }
    }

    /**
     * Admin memutuskan sengketa: refund ke pembeli (manual transfer) atau cairkan ke penjual.
     *
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string}
     */
    public function resolve(
        int $disputeId,
        int $adminId,
        string $decision,
        string $note,
        string $refundRef,
        array $files,
        string $ip,
        string $userAgent
    ): array {
        if (!in_array($decision, ['resolved_release', 'resolved_refund'], true)) {
            return ['ok' => false, 'error' => Copy::get('errors.server_error')];
        }

        $cleanNote = trim($note);
        if (mb_strlen($cleanNote) < 5) {
            return ['ok' => false, 'error' => Copy::get('dispute.err_resolution_note')];
        }

        if ($decision === 'resolved_release') {
            $dispute = $this->disputes->findById($disputeId);
            if ($dispute === null || !in_array((string) $dispute['status'], ['open', 'under_review'], true)) {
                return ['ok' => false, 'error' => Copy::get('dispute.err_not_open')];
            }

            $ordStmt = $this->pdo->prepare('SELECT order_code FROM orders WHERE id = :id');
            $ordStmt->execute(['id' => (int) $dispute['order_id']]);
            $orderCode = (string) $ordStmt->fetchColumn();

            $res = (new OrderService($this->pdo))->confirmReceived($orderCode, $adminId, 'admin', 'Sengketa diputuskan cair ke penjual: ' . $cleanNote);
            if (!$res['ok']) {
                return $res;
            }

            $upd = $this->pdo->prepare("
                UPDATE disputes
                SET status = 'resolved_release', resolution_note = :note, resolved_by = :admin_id, resolved_at = NOW(), updated_at = NOW()
                WHERE id = :id
            ");
            $upd->execute(['id' => $disputeId, 'note' => mb_substr($cleanNote, 0, 1000), 'admin_id' => $adminId]);

            $this->audit->record($adminId, 'admin', 'dispute_resolved_release', 'dispute', (string) $disputeId, $ip, $userAgent, ['status' => $dispute['status']], ['status' => 'resolved_release', 'note' => $cleanNote]);
            return ['ok' => true];
        }

        // resolved_refund (refund manual ke pembeli)
        $cleanRef = trim($refundRef);
        if (mb_strlen($cleanRef) < 3) {
            return ['ok' => false, 'error' => Copy::get('admin.err_transfer_ref')];
        }

        $proofPath = null;
        if (!empty($files['refund_proof']) && (int) ($files['refund_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->uploads->storeImage($files['refund_proof'], 'transfers');
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $proofPath = (string) $up['path'];
        }

        $this->pdo->beginTransaction();
        try {
            $dispute = $this->disputes->findByIdForUpdate($disputeId);
            if ($dispute === null || !in_array((string) $dispute['status'], ['open', 'under_review'], true)) {
                $this->pdo->rollBack();
                if ($proofPath !== null) {
                    $this->uploads->delete($proofPath);
                }
                return ['ok' => false, 'error' => Copy::get('dispute.err_not_open')];
            }

            $order = $this->orders->findByIdForUpdate((int) $dispute['order_id']);
            if ($order === null || !OrderService::canTransition((string) $order['status'], 'refund')) {
                $this->pdo->rollBack();
                if ($proofPath !== null) {
                    $this->uploads->delete($proofPath);
                }
                return ['ok' => false, 'error' => Copy::get('order.err_invalid_transition')];
            }

            $updOrder = $this->pdo->prepare("UPDATE orders SET status = 'refund', updated_at = NOW() WHERE id = :id");
            $updOrder->execute(['id' => (int) $order['id']]);
            $this->orders->addEvent((int) $order['id'], (string) $order['status'], 'refund', $adminId, 'admin', 'Sengketa diputuskan refund ke pembeli: ' . $cleanNote);

            $this->ledger->recordOrderRefund((int) $order['id'], (int) $order['buyer_total_amount'], $adminId, $cleanRef);

            $updDispute = $this->pdo->prepare("
                UPDATE disputes
                SET status = 'resolved_refund',
                    resolution_note = :note,
                    resolved_by = :admin_id,
                    resolved_at = NOW(),
                    refund_transfer_reference = :ref,
                    refund_transfer_proof_path = :proof,
                    refund_paid_by = :paid_by,
                    refund_paid_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $updDispute->execute([
                'id' => $disputeId,
                'note' => mb_substr($cleanNote, 0, 1000),
                'admin_id' => $adminId,
                'ref' => mb_substr($cleanRef, 0, 120),
                'proof' => $proofPath,
                'paid_by' => $adminId,
            ]);

            $this->pdo->commit();

            $this->audit->record($adminId, 'admin', 'dispute_resolved_refund', 'dispute', (string) $disputeId, $ip, $userAgent, ['status' => $dispute['status']], ['status' => 'resolved_refund', 'ref' => $cleanRef]);
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($proofPath !== null) {
                $this->uploads->delete($proofPath);
            }
            throw $e;
        }
    }
}
