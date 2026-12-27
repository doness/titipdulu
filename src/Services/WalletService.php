<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Database;
use App\Core\Formatter;
use App\Repositories\PayoutAccountRepository;
use App\Repositories\UserRepository;
use App\Repositories\WalletRepository;
use App\Repositories\WithdrawalRepository;
use PDO;

final class WalletService
{
    private PDO $pdo;
    private WalletRepository $wallets;
    private WithdrawalRepository $withdrawals;
    private UserRepository $users;
    private LedgerService $ledger;
    private SettingService $settings;
    private RateLimitService $rateLimit;

    public function __construct(
        ?PDO $pdo = null,
        ?WalletRepository $wallets = null,
        ?WithdrawalRepository $withdrawals = null,
        ?UserRepository $users = null,
        ?LedgerService $ledger = null,
        ?SettingService $settings = null,
        ?RateLimitService $rateLimit = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->wallets = $wallets ?? new WalletRepository($this->pdo);
        $this->withdrawals = $withdrawals ?? new WithdrawalRepository($this->pdo);
        $this->users = $users ?? new UserRepository($this->pdo);
        $this->ledger = $ledger ?? new LedgerService($this->pdo);
        $this->settings = $settings ?? new SettingService();
        $this->rateLimit = $rateLimit ?? new RateLimitService();
    }

    /**
     * @return array{wallet: array<string, mixed>, ledger: list<array<string, mixed>>, withdrawals: list<array<string, mixed>>, user: array<string, mixed>}
     */
    public function summary(int $userId): array
    {
        $user = $this->users->findById($userId) ?? [];
        $wallet = $this->wallets->findByUserId($userId);
        if ($wallet === null) {
            $this->wallets->createForUser($userId);
            $wallet = $this->wallets->findByUserId($userId) ?? ['id' => 0, 'available_balance' => 0, 'pending_balance' => 0];
        }

        $ledger = (int) ($wallet['id'] ?? 0) > 0 ? $this->wallets->ledgerHistory((int) $wallet['id'], 50) : [];
        $withdrawals = $this->withdrawals->listByUser($userId);

        $holdStmt = $this->pdo->prepare("
            SELECT o.order_code, o.seller_net_amount, o.completed_at, o.hold_until_at, l.title AS listing_title
            FROM orders o
            JOIN listings l ON l.id = o.listing_id
            WHERE o.seller_id = :uid
              AND o.status = 'dikonfirmasi'
              AND o.funds_released_to_available = FALSE
            ORDER BY o.hold_until_at ASC
            LIMIT 50
        ");
        $holdStmt->execute(['uid' => $userId]);
        $pendingHolds = $holdStmt->fetchAll() ?: [];

        $payoutAccounts = (new PayoutAccountRepository($this->pdo))->listByUser($userId);

        return [
            'user' => $user,
            'wallet' => $wallet,
            'ledger' => $ledger,
            'withdrawals' => $withdrawals,
            'pending_holds' => $pendingHolds,
            'payout_accounts' => $payoutAccounts,
            'fee_config' => [
                'min_amount' => $this->settings->int('withdrawal_min', 50000),
                'transfer_fee' => $this->settings->int('withdrawal_fee', 2500),
                'free_threshold' => $this->settings->int('withdrawal_free_threshold', 500000),
            ],
        ];
    }

    /**
     * Penjual mengajukan penarikan saldo tersedia dengan SELECT ... FOR UPDATE pada wallet.
     *
     * @return array{ok: bool, withdrawal_id?: int, error?: string}
     */
    public function requestWithdrawal(int $userId, int $amount, string $ip, ?int $payoutAccountId = null): array
    {
        if ($this->settings->bool('withdrawals_frozen', false)) {
            return ['ok' => false, 'error' => 'Pengajuan penarikan saldo sedang dibekukan sementara oleh sistem demi keamanan. Silakan coba lagi nanti.'];
        }

        $limit = $this->rateLimit->check('withdrawal', $ip . '|' . $userId, 5, 600, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $user = $this->users->findById($userId);
        if ($user === null || ($user['kyc_status'] ?? '') !== 'verified') {
            return ['ok' => false, 'error' => Copy::get('wallet.err_kyc_required')];
        }

        $payoutRepo = new PayoutAccountRepository($this->pdo);
        $targetAccount = null;
        if ($payoutAccountId !== null && $payoutAccountId > 0) {
            $targetAccount = $payoutRepo->findForUser($payoutAccountId, $userId);
        }
        if ($targetAccount === null) {
            $targetAccount = $payoutRepo->findPrimaryForUser($userId);
        }

        if ($targetAccount !== null) {
            $destBankName = ((string) $targetAccount['account_type'] === 'ewallet' ? 'E-Wallet: ' : '') . (string) $targetAccount['provider_name'];
            $destNumber = (string) $targetAccount['account_number'];
            $destHolder = (string) $targetAccount['account_holder_name'];
        } elseif (!empty($user['bank_name']) && !empty($user['bank_account_number']) && !empty($user['bank_account_name'])) {
            $destBankName = (string) $user['bank_name'];
            $destNumber = (string) $user['bank_account_number'];
            $destHolder = (string) $user['bank_account_name'];
        } else {
            return ['ok' => false, 'error' => Copy::get('wallet.err_bank_missing')];
        }

        $minAmount = $this->settings->int('withdrawal_min', 50000);
        if ($amount < $minAmount) {
            return ['ok' => false, 'error' => Copy::get('wallet.err_min_amount', ['min' => Formatter::rupiah($minAmount)])];
        }

        $twoApproverThreshold = $this->settings->int('withdrawal_two_approver_threshold', 1000000);
        $requiresTwo = $amount >= $twoApproverThreshold;

        $this->pdo->beginTransaction();
        try {
            $wallet = $this->wallets->findByUserIdForUpdate($userId);
            if ($wallet === null || (int) $wallet['available_balance'] < $amount) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('wallet.err_insufficient_balance')];
            }

            $deducted = $this->wallets->deductAvailableBalance((int) $wallet['id'], $amount);
            if (!$deducted) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('wallet.err_insufficient_balance')];
            }

            $withdrawalId = $this->withdrawals->create([
                'user_id' => $userId,
                'wallet_id' => (int) $wallet['id'],
                'amount' => $amount,
                'bank_name' => $destBankName,
                'bank_account_number' => $destNumber,
                'bank_account_name' => $destHolder,
                'requires_two_approvers' => $requiresTwo,
                'payout_mode' => 'manual',
            ]);

            $this->ledger->recordWithdrawalRequested($withdrawalId, (int) $wallet['id'], $amount, $userId);

            $this->pdo->commit();
            (new NotificationService())->notifyAdmins(
                'Pengajuan Penarikan Baru #WD' . $withdrawalId . ' (' . \App\Core\Formatter::rupiah($amount) . ')',
                'Penjual mengajukan penarikan saldo sebesar ' . \App\Core\Formatter::rupiah($amount) . ' (#WD' . $withdrawalId . '). Silakan tinjau dan proses di menu Penarikan Admin.',
                '/admin/penarikan'
            );
            return ['ok' => true, 'withdrawal_id' => $withdrawalId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
