<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Database;
use App\Payment\ManualPayoutProvider;
use App\Payment\PayoutProviderInterface;
use App\Repositories\WalletRepository;
use App\Repositories\WithdrawalRepository;
use PDO;

/**
 * Layanan persetujuan penarikan (termasuk aturan 2 admin berbeda) dan eksekusi payout mode "manual".
 */
final class PayoutService
{
    private PDO $pdo;
    private WithdrawalRepository $withdrawals;
    private WalletRepository $wallets;
    private LedgerService $ledger;
    private UploadService $uploads;
    private AuditLogService $audit;
    private PayoutProviderInterface $provider;

    public function __construct(
        ?PDO $pdo = null,
        ?PayoutProviderInterface $provider = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->withdrawals = new WithdrawalRepository($this->pdo);
        $this->wallets = new WalletRepository($this->pdo);
        $this->ledger = new LedgerService($this->pdo);
        $this->uploads = new UploadService();
        $this->audit = new AuditLogService();
        $this->provider = $provider ?? new ManualPayoutProvider();
    }

    /**
     * @return array{ok: bool, status?: string, error?: string}
     */
    public function approve(int $withdrawalId, int $adminId, string $ip, string $userAgent): array
    {
        $this->pdo->beginTransaction();
        try {
            $wd = $this->withdrawals->findByIdForUpdate($withdrawalId);
            if ($wd === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('admin.err_withdrawal_not_found')];
            }

            $status = (string) $wd['status'];
            $requiresTwo = (bool) $wd['requires_two_approvers'];
            $before = ['status' => $status, 'first_approver_id' => $wd['first_approver_id'], 'second_approver_id' => $wd['second_approver_id']];

            if ($status === 'pending') {
                if ($requiresTwo) {
                    $upd = $this->pdo->prepare('
                        UPDATE withdrawals
                        SET status = \'approved_first\',
                            first_approver_id = :admin_id,
                            first_approved_at = NOW(),
                            updated_at = NOW()
                        WHERE id = :id
                    ');
                    $upd->execute(['id' => $withdrawalId, 'admin_id' => $adminId]);
                    $newStatus = 'approved_first';
                } else {
                    $upd = $this->pdo->prepare('
                        UPDATE withdrawals
                        SET status = \'approved\',
                            first_approver_id = :admin_id,
                            first_approved_at = NOW(),
                            updated_at = NOW()
                        WHERE id = :id
                    ');
                    $upd->execute(['id' => $withdrawalId, 'admin_id' => $adminId]);
                    $newStatus = 'approved';
                }
            } elseif ($status === 'approved_first' && $requiresTwo) {
                if ((int) $wd['first_approver_id'] === $adminId) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => Copy::get('admin.err_same_approver')];
                }
                $upd = $this->pdo->prepare('
                    UPDATE withdrawals
                    SET status = \'approved\',
                        second_approver_id = :admin_id,
                        second_approved_at = NOW(),
                        updated_at = NOW()
                    WHERE id = :id
                ');
                $upd->execute(['id' => $withdrawalId, 'admin_id' => $adminId]);
                $newStatus = 'approved';
            } else {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('admin.err_withdrawal_status')];
            }

            $this->pdo->commit();

            $this->audit->record(
                $adminId,
                'admin',
                'withdrawal_approved',
                'withdrawal',
                (string) $withdrawalId,
                $ip,
                $userAgent,
                $before,
                ['status' => $newStatus, 'approver_id' => $adminId]
            );

            return ['ok' => true, 'status' => $newStatus];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function reject(int $withdrawalId, int $adminId, string $reason, string $ip, string $userAgent): array
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 4) {
            return ['ok' => false, 'error' => Copy::get('admin.err_reject_reason')];
        }

        $this->pdo->beginTransaction();
        try {
            $wd = $this->withdrawals->findByIdForUpdate($withdrawalId);
            if ($wd === null || !in_array((string) $wd['status'], ['pending', 'approved_first', 'approved'], true)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('admin.err_withdrawal_status')];
            }

            $wallet = $this->wallets->findByIdForUpdate((int) $wd['wallet_id']);
            if ($wallet === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('errors.server_error')];
            }

            $before = ['status' => $wd['status']];

            $upd = $this->pdo->prepare('
                UPDATE withdrawals
                SET status = \'rejected\',
                    rejected_by = :admin_id,
                    rejected_at = NOW(),
                    rejection_reason = :reason,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $upd->execute([
                'id' => $withdrawalId,
                'admin_id' => $adminId,
                'reason' => mb_substr($cleanReason, 0, 500),
            ]);

            $this->wallets->refundAvailableBalance((int) $wallet['id'], (int) $wd['amount']);
            $this->ledger->recordWithdrawalRejected($withdrawalId, (int) $wallet['id'], (int) $wd['amount'], $adminId);

            $this->pdo->commit();

            $this->audit->record(
                $adminId,
                'admin',
                'withdrawal_rejected',
                'withdrawal',
                (string) $withdrawalId,
                $ip,
                $userAgent,
                $before,
                ['status' => 'rejected', 'reason' => $cleanReason]
            );

            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menandai penarikan sudah dibayar manual dengan nomor referensi dan bukti transfer.
     *
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string}
     */
    public function markPaid(int $withdrawalId, int $adminId, string $transferReference, array $files, string $ip, string $userAgent): array
    {
        $ref = trim($transferReference);
        if (mb_strlen($ref) < 3) {
            return ['ok' => false, 'error' => Copy::get('admin.err_transfer_ref')];
        }

        $proofPath = null;
        if (!empty($files['transfer_proof']) && (int) ($files['transfer_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->uploads->storeImage($files['transfer_proof'], 'transfers');
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $proofPath = (string) $up['path'];
        }

        $this->pdo->beginTransaction();
        try {
            $wd = $this->withdrawals->findByIdForUpdate($withdrawalId);
            if ($wd === null || (string) $wd['status'] !== 'approved') {
                $this->pdo->rollBack();
                if ($proofPath !== null) {
                    $this->uploads->delete($proofPath);
                }
                return ['ok' => false, 'error' => Copy::get('admin.err_must_be_approved')];
            }

            $payoutRes = $this->provider->executePayout(
                (int) $wd['amount'],
                [
                    'bank_name' => $wd['bank_name'],
                    'bank_account_number' => $wd['bank_account_number'],
                    'bank_account_name' => $wd['bank_account_name'],
                ],
                ['transfer_reference' => $ref]
            );

            if (!$payoutRes['ok']) {
                $this->pdo->rollBack();
                if ($proofPath !== null) {
                    $this->uploads->delete($proofPath);
                }
                return ['ok' => false, 'error' => Copy::get('admin.err_transfer_ref')];
            }

            $upd = $this->pdo->prepare('
                UPDATE withdrawals
                SET status = \'paid\',
                    payout_mode = :mode,
                    transfer_reference = :ref,
                    transfer_proof_path = :proof,
                    paid_by = :admin_id,
                    paid_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ');
            $upd->execute([
                'id' => $withdrawalId,
                'mode' => $this->provider->mode(),
                'ref' => mb_substr($payoutRes['transfer_reference'], 0, 120),
                'proof' => $proofPath,
                'admin_id' => $adminId,
            ]);

            $this->ledger->recordWithdrawalPaid($withdrawalId, (int) $wd['amount'], $adminId, $payoutRes['transfer_reference']);

            $this->pdo->commit();

            $this->audit->record(
                $adminId,
                'admin',
                'withdrawal_paid',
                'withdrawal',
                (string) $withdrawalId,
                $ip,
                $userAgent,
                ['status' => 'approved'],
                ['status' => 'paid', 'transfer_reference' => $payoutRes['transfer_reference'], 'payout_mode' => $this->provider->mode()]
            );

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
