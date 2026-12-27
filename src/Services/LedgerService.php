<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

/**
 * Layanan jurnal double-entry append-only (ledger_entries).
 * Setiap grup transaksi wajib seimbang (SUM debit === SUM credit).
 * Seluruh pemanggilan harus berada di dalam transaksi database aktif.
 */
final class LedgerService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * Pembeli membayar -> dana masuk ke akun escrow (dana_ditahan).
     */
    public function recordPaymentHeld(int $orderId, int $amount, ?int $actorId = null): string
    {
        return $this->postBalancedGroup('pay_' . $orderId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'pembayaran_masuk',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Pembayaran diterima untuk pesanan #' . $orderId,
                'created_by' => $actorId,
            ],
            [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'dana_ditahan',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Dana ditahan (escrow) pesanan #' . $orderId,
                'created_by' => $actorId,
            ],
        ]);
    }

    /**
     * Pesanan selesai -> dana dilepas dari escrow ke saldo_penjual (pending hold) dan pendapatan_platform.
     */
    public function recordOrderRelease(
        int $orderId,
        int $sellerWalletId,
        int $buyerTotalAmount,
        int $sellerNetAmount,
        int $feeAmount,
        ?int $actorId = null
    ): string {
        $entries = [
            [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'dana_ditahan',
                'direction' => 'debit',
                'amount' => $buyerTotalAmount,
                'description' => 'Pelepasan dana escrow pesanan #' . $orderId,
                'created_by' => $actorId,
            ],
        ];

        if ($sellerNetAmount > 0) {
            $entries[] = [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => $sellerWalletId,
                'account' => 'saldo_penjual',
                'direction' => 'credit',
                'amount' => $sellerNetAmount,
                'description' => 'Hasil penjualan pesanan #' . $orderId,
                'created_by' => $actorId,
            ];
        }

        if ($feeAmount > 0) {
            $entries[] = [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'pendapatan_platform',
                'direction' => 'credit',
                'amount' => $feeAmount,
                'description' => 'Fee layanan pesanan #' . $orderId,
                'created_by' => $actorId,
            ];
        }

        return $this->postBalancedGroup('rel_' . $orderId . '_' . bin2hex(random_bytes(4)), $entries);
    }

    /**
     * Penjual mengajukan penarikan -> saldo_penjual didebit, dana_ditahan dikredit hingga admin membayar.
     */
    public function recordWithdrawalRequested(int $withdrawalId, int $walletId, int $amount, int $actorId): string
    {
        return $this->postBalancedGroup('wdreq_' . $withdrawalId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => $withdrawalId,
                'wallet_id' => $walletId,
                'account' => 'saldo_penjual',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Pengajuan penarikan #' . $withdrawalId,
                'created_by' => $actorId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => $withdrawalId,
                'wallet_id' => null,
                'account' => 'dana_ditahan',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Dana penarikan #' . $withdrawalId . ' menunggu persetujuan admin',
                'created_by' => $actorId,
            ],
        ]);
    }

    /**
     * Admin menolak penarikan -> dana dikembalikan dari dana_ditahan ke saldo_penjual.
     */
    public function recordWithdrawalRejected(int $withdrawalId, int $walletId, int $amount, int $adminId): string
    {
        return $this->postBalancedGroup('wdrej_' . $withdrawalId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => $withdrawalId,
                'wallet_id' => null,
                'account' => 'dana_ditahan',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Pembatalan penahanan penarikan #' . $withdrawalId,
                'created_by' => $adminId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => $withdrawalId,
                'wallet_id' => $walletId,
                'account' => 'saldo_penjual',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Pengembalian saldo penarikan ditolak #' . $withdrawalId,
                'created_by' => $adminId,
            ],
        ]);
    }

    /**
     * Admin menandai penarikan sudah ditransfer -> dana_ditahan didebit, penarikan_keluar dikredit.
     */
    public function recordWithdrawalPaid(int $withdrawalId, int $amount, int $adminId, string $transferRef): string
    {
        return $this->postBalancedGroup('wdpaid_' . $withdrawalId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => $withdrawalId,
                'wallet_id' => null,
                'account' => 'dana_ditahan',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Pencairan penarikan #' . $withdrawalId . ' (' . $transferRef . ')',
                'created_by' => $adminId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => $withdrawalId,
                'wallet_id' => null,
                'account' => 'penarikan_keluar',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Transfer payout ke rekening penjual #' . $withdrawalId,
                'created_by' => $adminId,
            ],
        ]);
    }

    /**
     * Sengketa diputuskan refund ke pembeli -> dana_ditahan didebit, akun refund dikredit.
     */
    public function recordOrderRefund(int $orderId, int $buyerTotalAmount, ?int $adminId, string $transferRef): string
    {
        return $this->postBalancedGroup('ref_' . $orderId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'dana_ditahan',
                'direction' => 'debit',
                'amount' => $buyerTotalAmount,
                'description' => 'Pengembalian dana pesanan #' . $orderId . ' (' . $transferRef . ')',
                'created_by' => $adminId,
            ],
            [
                'order_id' => $orderId,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'refund',
                'direction' => 'credit',
                'amount' => $buyerTotalAmount,
                'description' => 'Refund pembeli pesanan #' . $orderId,
                'created_by' => $adminId,
            ],
        ]);
    }

    /**
     * Top-up Saldo Iklan via payment gateway (BorderPay).
     */
    public function recordAdTopupFromGateway(int $topupId, int $amount, int $userId): string
    {
        return $this->postBalancedGroup('ad_topup_' . $topupId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'pembayaran_masuk',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Top-up saldo iklan #' . $topupId . ' via payment gateway',
                'created_by' => $userId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'saldo_iklan_penjual',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Kredit saldo iklan #' . $topupId,
                'created_by' => $userId,
            ],
        ]);
    }

    /**
     * Konversi 1 klik dari Saldo Dompet Penjual (available_balance) ke Saldo Iklan (tanpa biaya admin).
     */
    public function recordAdTransferFromSellerWallet(int $walletId, int $amount, int $userId): string
    {
        return $this->postBalancedGroup('ad_xfer_' . $walletId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => $walletId,
                'account' => 'saldo_penjual',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Konversi saldo dompet penjual ke saldo iklan',
                'created_by' => $userId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'saldo_iklan_penjual',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Saldo iklan dari konversi dompet penjual',
                'created_by' => $userId,
            ],
        ]);
    }

    /**
     * Pemakaian Saldo Iklan untuk kampanye boost listing -> diakui sebagai pendapatan_iklan platform.
     */
    public function recordAdCampaignSpend(int $campaignId, int $amount, int $sellerId): string
    {
        return $this->postBalancedGroup('ad_spend_' . $campaignId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'saldo_iklan_penjual',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Biaya kampanye boost iklan #' . $campaignId,
                'created_by' => $sellerId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'pendapatan_iklan',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Pendapatan iklan kampanye boost #' . $campaignId,
                'created_by' => $sellerId,
            ],
        ]);
    }

    /**
     * Pengembalian pro-rata sisa hari kampanye ke Saldo Iklan penjual (non-tunai).
     */
    public function recordAdCampaignRefund(int $campaignId, int $amount, ?int $actorId): string
    {
        return $this->postBalancedGroup('ad_ref_' . $campaignId . '_' . bin2hex(random_bytes(4)), [
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'pendapatan_iklan',
                'direction' => 'debit',
                'amount' => $amount,
                'description' => 'Pengembalian pro-rata sisa hari kampanye #' . $campaignId,
                'created_by' => $actorId,
            ],
            [
                'order_id' => null,
                'withdrawal_id' => null,
                'wallet_id' => null,
                'account' => 'saldo_iklan_penjual',
                'direction' => 'credit',
                'amount' => $amount,
                'description' => 'Kredit kembali ke saldo iklan dari kampanye #' . $campaignId,
                'created_by' => $actorId,
            ],
        ]);
    }

    /**
     * @param list<array<string, mixed>> $entries
     */
    private function postBalancedGroup(string $groupId, array $entries): string
    {
        $debit = 0;
        $credit = 0;

        foreach ($entries as $entry) {
            $amt = (int) ($entry['amount'] ?? 0);
            if ($amt <= 0) {
                throw new InvalidArgumentException('Nominal entri ledger harus lebih dari 0.');
            }
            if (($entry['direction'] ?? '') === 'debit') {
                $debit += $amt;
            } elseif (($entry['direction'] ?? '') === 'credit') {
                $credit += $amt;
            } else {
                throw new InvalidArgumentException('Arah ledger harus debit atau credit.');
            }
        }

        if ($debit !== $credit) {
            throw new InvalidArgumentException("Jurnal ledger tidak seimbang: debit={$debit}, credit={$credit}");
        }

        $stmt = $this->pdo->prepare('
            INSERT INTO ledger_entries (
                transaction_group_id, order_id, withdrawal_id, wallet_id,
                account, direction, amount, description, created_by
            ) VALUES (
                :group_id, :order_id, :withdrawal_id, :wallet_id,
                :account, :direction, :amount, :description, :created_by
            )
        ');

        foreach ($entries as $entry) {
            $stmt->execute([
                'group_id' => $groupId,
                'order_id' => $entry['order_id'],
                'withdrawal_id' => $entry['withdrawal_id'],
                'wallet_id' => $entry['wallet_id'],
                'account' => $entry['account'],
                'direction' => $entry['direction'],
                'amount' => (int) $entry['amount'],
                'description' => (string) $entry['description'],
                'created_by' => $entry['created_by'],
            ]);
        }

        return $groupId;
    }
}
