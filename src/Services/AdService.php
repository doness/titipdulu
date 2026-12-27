<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Payment\PaymentGatewayFactory;
use App\Payment\PaymentGatewayInterface;
use PDO;

/**
 * Layanan Monetisasi Iklan & Boost Listing (Daily Bid Auction + Saldo Iklan Terpisah):
 * - Saldo Iklan (ad_wallets) 100% terpisah dari Saldo Escrow (wallets) dan tidak bisa ditarik tunai.
 * - Top-up Saldo Iklan via BorderPay (QRIS / VA >= Rp 10.000 / E-Wallet) atau konversi 1 klik dari Saldo Dompet Penjual.
 * - Kampanye Boost Listing berbasis bid harian (semakin besar bid, semakin tinggi urutan di Beranda & Kategori Game).
 * - Auto-refund pro-rata sisa hari ke Saldo Iklan jika dihentikan atau listing sudah terjual.
 */
final class AdService
{
    private PDO $pdo;
    private SettingService $settings;
    private LedgerService $ledger;
    private AuditLogService $audit;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->settings = new SettingService();
        $this->ledger = new LedgerService($this->pdo);
        $this->audit = new AuditLogService();
    }

    public function isEnabled(): bool
    {
        return $this->settings->bool('feature_ads_enabled', true);
    }

    public function minBidPerDay(): int
    {
        return max(1000, $this->settings->int('ad_min_bid_per_day', 5000));
    }

    public function minTopup(): int
    {
        return max(5000, $this->settings->int('ad_min_topup', 10000));
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrCreateAdWallet(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ad_wallets WHERE user_id = :uid LIMIT 1');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            return $row;
        }

        $ins = $this->pdo->prepare('
            INSERT INTO ad_wallets (user_id, balance, total_topped_up, total_spent)
            VALUES (:uid, 0, 0, 0)
            ON CONFLICT (user_id) DO NOTHING
        ');
        $ins->execute(['uid' => $userId]);

        $stmt->execute(['uid' => $userId]);
        return $stmt->fetch() ?: ['user_id' => $userId, 'balance' => 0, 'total_topped_up' => 0, 'total_spent' => 0];
    }

    /**
     * Konversi 1 klik dari Saldo Dompet Penjual (available_balance) ke Saldo Iklan (Rp 0 biaya admin).
     *
     * @return array{ok: bool, error?: string}
     */
    public function transferFromSellerWallet(int $userId, int $amount, string $ip, string $userAgent): array
    {
        $minTopup = $this->minTopup();
        if ($amount < $minTopup) {
            return ['ok' => false, 'error' => 'Minimal konversi saldo iklan adalah Rp ' . number_format($minTopup, 0, ',', '.') . '.'];
        }
        if ($amount > 50_000_000) {
            return ['ok' => false, 'error' => 'Nominal terlalu besar untuk sekali konversi.'];
        }

        $this->getOrCreateAdWallet($userId);

        $this->pdo->beginTransaction();
        try {
            $wStmt = $this->pdo->prepare('SELECT * FROM wallets WHERE user_id = :uid FOR UPDATE');
            $wStmt->execute(['uid' => $userId]);
            $wallet = $wStmt->fetch();
            if (!is_array($wallet) || (int) $wallet['available_balance'] < $amount) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Saldo tersedia di Dompet Penjual tidak mencukupi.'];
            }

            $this->pdo->prepare('
                UPDATE wallets
                SET available_balance = available_balance - :amt, updated_at = NOW()
                WHERE id = :wid
            ')->execute(['amt' => $amount, 'wid' => (int) $wallet['id']]);

            $this->pdo->prepare('
                UPDATE ad_wallets
                SET balance = balance + :amt,
                    total_topped_up = total_topped_up + :amt2,
                    updated_at = NOW()
                WHERE user_id = :uid
            ')->execute(['amt' => $amount, 'amt2' => $amount, 'uid' => $userId]);

            $ref = 'td_ad_xfer_' . $userId . '_' . bin2hex(random_bytes(5));
            $this->pdo->prepare("
                INSERT INTO ad_topups (user_id, source, amount, fee, customer_pays, status, reference, gateway, payment_channel, paid_at)
                VALUES (:uid, 'wallet_transfer', :amt, 0, :amt2, 'paid', :ref, 'internal', 'wallet_transfer', NOW())
            ")->execute(['uid' => $userId, 'amt' => $amount, 'amt2' => $amount, 'ref' => $ref]);

            $this->ledger->recordAdTransferFromSellerWallet((int) $wallet['id'], $amount, $userId);
            $this->pdo->commit();

            $this->audit->record($userId, 'seller', 'ad_wallet_transfer', 'ad_wallet', (string) $userId, $ip, $userAgent, null, ['amount' => $amount]);
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Logger::error('Ad wallet transfer failed', ['user_id' => $userId, 'message' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal memindahkan saldo ke Saldo Iklan.'];
        }
    }

    /**
     * Membuat transaksi Top-Up Saldo Iklan melalui BorderPay (QRIS / VA >= Rp 10rb / E-Wallet).
     *
     * @return array{ok: bool, topup_id?: int, error?: string}
     */
    public function createBorderPayTopup(
        int $userId,
        int $amount,
        string $method,
        string $bankCode = '',
        ?PaymentGatewayInterface $gateway = null
    ): array {
        $minTopup = $this->minTopup();
        if ($amount < $minTopup) {
            return ['ok' => false, 'error' => 'Minimal isi saldo iklan adalah Rp ' . number_format($minTopup, 0, ',', '.') . '.'];
        }
        if ($amount > 50_000_000) {
            return ['ok' => false, 'error' => 'Maksimal isi saldo sekali transaksi adalah Rp 50.000.000.'];
        }

        $cleanMethod = strtolower(trim($method));
        if (!in_array($cleanMethod, ['qris', 'va', 'ewallet'], true)) {
            return ['ok' => false, 'error' => 'Pilih metode pembayaran (QRIS, Virtual Account, atau E-Wallet).'];
        }
        if ($cleanMethod === 'va' && $amount < 10000) {
            return ['ok' => false, 'error' => 'Virtual Account hanya tersedia untuk minimal Rp 10.000.'];
        }

        $cleanBank = strtoupper(trim($bankCode));
        $allowedVa = ['BCA', 'BNI', 'BRI', 'MANDIRI', 'PERMATA', 'CIMB', 'BSI'];
        $allowedEw = ['DANA', 'OVO', 'SHOPEEPAY', 'LINKAJA', 'GOPAY'];
        if ($cleanMethod === 'va' && !in_array($cleanBank, $allowedVa, true)) {
            return ['ok' => false, 'error' => 'Pilih bank Virtual Account yang tersedia.'];
        }
        if ($cleanMethod === 'ewallet' && !in_array($cleanBank, $allowedEw, true)) {
            return ['ok' => false, 'error' => 'Pilih E-Wallet yang tersedia.'];
        }

        $gw = $gateway ?? PaymentGatewayFactory::make();
        $gatewayName = $gw instanceof \App\Payment\MockGateway ? 'mock' : 'borderpay';
        $reference = 'td_ad_' . $userId . '_' . bin2hex(random_bytes(5));

        $chargeAmount = $amount;
        if ($cleanMethod === 'qris') {
            $qrisPct = (float) $this->settings->string('qris_fee_percent', '1.0');
            if ($qrisPct > 0 && $qrisPct < 20) {
                $chargeAmount = (int) ceil($amount / (1.0 - ($qrisPct / 100.0)));
            }
        }

        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        try {
            $created = $gw->createPayment([
                'amount' => $chargeAmount,
                'reference' => $reference,
                'method' => $cleanMethod,
                'bank_code' => $cleanBank,
                'return_url' => $appUrl . '/iklan',
                'description' => 'Top-Up Saldo Iklan Titip Dulu',
            ]);

            $customerPays = max($chargeAmount, (int) ($created['customer_pays'] ?? $chargeAmount));
            $fee = max(0, $customerPays - $amount);

            $stmt = $this->pdo->prepare("
                INSERT INTO ad_topups (
                    user_id, source, amount, fee, customer_pays, status, reference, gateway,
                    external_id, payment_channel, qr_string, va_number, va_bank, checkout_url, expires_at
                ) VALUES (
                    :uid, 'borderpay', :amt, :fee, :pays, 'pending', :ref, :gw,
                    :ext, :ch, :qr, :va, :bank, :url, COALESCE(:exp::timestamptz, NOW() + INTERVAL '60 minutes')
                )
                RETURNING id
            ");
            $stmt->execute([
                'uid' => $userId,
                'amt' => $amount,
                'fee' => $fee,
                'pays' => $customerPays,
                'ref' => $reference,
                'gw' => $gatewayName,
                'ext' => $created['external_id'] ?? null,
                'ch' => $cleanMethod,
                'qr' => $created['qr_string'] ?? null,
                'va' => $created['va_number'] ?? null,
                'bank' => $created['va_bank'] ?? ($cleanBank !== '' ? $cleanBank : null),
                'url' => $created['checkout_url'] ?? null,
                'exp' => $created['expires_at'] ?? null,
            ]);
            $topupId = (int) $stmt->fetchColumn();

            return ['ok' => true, 'topup_id' => $topupId];
        } catch (\Throwable $e) {
            Logger::error('Ad BorderPay topup failed', ['user_id' => $userId, 'message' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal membuat tagihan isi saldo iklan: ' . $e->getMessage()];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTopupForUser(int $topupId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ad_topups WHERE id = :id AND user_id = :uid LIMIT 1');
        $stmt->execute(['id' => $topupId, 'uid' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Memverifikasi & melunasi Top-Up Saldo Iklan secara idempotent (dipanggil dari webhook & polling).
     *
     * @return array{ok: bool, http_status: int, status: string}
     */
    public function settleBorderPayTopup(string $reference, ?PaymentGatewayInterface $gateway = null): array
    {
        $previewStmt = $this->pdo->prepare('SELECT * FROM ad_topups WHERE reference = :ref LIMIT 1');
        $previewStmt->execute(['ref' => $reference]);
        $preview = $previewStmt->fetch();
        if (!is_array($preview)) {
            return ['ok' => false, 'http_status' => 404, 'status' => 'not_found'];
        }
        if (($preview['status'] ?? '') === 'paid') {
            return ['ok' => true, 'http_status' => 200, 'status' => 'paid'];
        }

        $gw = $gateway ?? PaymentGatewayFactory::make((string) ($preview['gateway'] ?? 'borderpay'));
        $verified = $gw->getPayment($reference);

        $this->getOrCreateAdWallet((int) $preview['user_id']);

        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT * FROM ad_topups WHERE reference = :ref FOR UPDATE');
            $lock->execute(['ref' => $reference]);
            $topup = $lock->fetch();
            if (!is_array($topup)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'http_status' => 404, 'status' => 'not_found'];
            }
            if (($topup['status'] ?? '') === 'paid') {
                $this->pdo->commit();
                return ['ok' => true, 'http_status' => 200, 'status' => 'paid'];
            }

            if ($verified['status'] !== 'paid') {
                if (in_array($verified['status'], ['expired', 'failed'], true)) {
                    $this->pdo->prepare('UPDATE ad_topups SET status = :st WHERE id = :id')
                        ->execute(['st' => $verified['status'], 'id' => (int) $topup['id']]);
                }
                $this->pdo->commit();
                return ['ok' => true, 'http_status' => 200, 'status' => $verified['status']];
            }

            $creditAmount = (int) $topup['amount'];
            $uid = (int) $topup['user_id'];

            $this->pdo->prepare("UPDATE ad_topups SET status = 'paid', paid_at = NOW() WHERE id = :id")
                ->execute(['id' => (int) $topup['id']]);

            $this->pdo->prepare('
                UPDATE ad_wallets
                SET balance = balance + :amt,
                    total_topped_up = total_topped_up + :amt2,
                    updated_at = NOW()
                WHERE user_id = :uid
            ')->execute(['amt' => $creditAmount, 'amt2' => $creditAmount, 'uid' => $uid]);

            $this->ledger->recordAdTopupFromGateway((int) $topup['id'], $creditAmount, $uid);
            $this->pdo->commit();

            AnalyticsService::sendServerPurchase(
                $reference,
                $creditAmount,
                (string) ($topup['method'] ?? 'qris'),
                [[
                    'item_id' => 'AD_TOPUP',
                    'item_name' => 'Top-Up Saldo Iklan',
                    'item_category' => 'Saldo Iklan',
                    'price' => $creditAmount,
                    'quantity' => 1,
                ]],
                $uid,
                'ad_topup_purchase'
            );

            return ['ok' => true, 'http_status' => 200, 'status' => 'paid'];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Logger::error('Settle ad topup failed', ['reference' => $reference, 'message' => $e->getMessage()]);
            return ['ok' => false, 'http_status' => 500, 'status' => 'error'];
        }
    }

    /**
     * Membuat kampanye Boost Listing berbasis Bid Harian (khusus penjual terverifikasi KYC).
     *
     * @return array{ok: bool, error?: string}
     */
    public function createCampaign(
        int $sellerId,
        int $listingId,
        string $placement,
        int $bidPerDay,
        int $durationDays,
        string $ip,
        string $userAgent
    ): array {
        if (!$this->isEnabled()) {
            return ['ok' => false, 'error' => 'Fitur iklan boost sedang dinonaktifkan sementara.'];
        }

        $uStmt = $this->pdo->prepare('SELECT id, kyc_status, is_active FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute(['id' => $sellerId]);
        $seller = $uStmt->fetch();
        if (!is_array($seller) || empty($seller['is_active']) || ($seller['kyc_status'] ?? '') !== 'verified') {
            return ['ok' => false, 'error' => 'Hanya penjual terverifikasi KYC yang dapat mengiklankan listing.'];
        }

        if (!in_array($placement, ['both', 'category', 'home'], true)) {
            $placement = 'both';
        }
        if (!in_array($durationDays, [1, 3, 7, 14], true)) {
            return ['ok' => false, 'error' => 'Pilih durasi tayang yang tersedia (1, 3, 7, atau 14 hari).'];
        }

        $minBid = $this->minBidPerDay();
        if ($bidPerDay < $minBid) {
            return ['ok' => false, 'error' => 'Bid harian minimal adalah Rp ' . number_format($minBid, 0, ',', '.') . '.'];
        }
        if ($bidPerDay > 5_000_000) {
            return ['ok' => false, 'error' => 'Bid harian maksimal Rp 5.000.000.'];
        }

        $totalBudget = $bidPerDay * $durationDays;
        $this->getOrCreateAdWallet($sellerId);

        $this->pdo->beginTransaction();
        try {
            $lStmt = $this->pdo->prepare('SELECT id, game_id, seller_id, status, title FROM listings WHERE id = :id LIMIT 1');
            $lStmt->execute(['id' => $listingId]);
            $listing = $lStmt->fetch();
            if (!is_array($listing) || (int) $listing['seller_id'] !== $sellerId || ($listing['status'] ?? '') !== 'active') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Listing tidak ditemukan atau tidak dalam status aktif.'];
            }

            // Cegah kampanye ganda aktif pada listing yang sama
            $dup = $this->pdo->prepare("SELECT id FROM ad_campaigns WHERE listing_id = :lid AND status = 'active' AND ends_at > NOW() LIMIT 1");
            $dup->execute(['lid' => $listingId]);
            if ($dup->fetch()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Listing ini sudah memiliki kampanye boost aktif. Hentikan dulu jika ingin mengubah bid.'];
            }

            $awStmt = $this->pdo->prepare('SELECT * FROM ad_wallets WHERE user_id = :uid FOR UPDATE');
            $awStmt->execute(['uid' => $sellerId]);
            $aw = $awStmt->fetch();
            if (!is_array($aw) || (int) $aw['balance'] < $totalBudget) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Saldo Iklan tidak cukup (butuh Rp ' . number_format($totalBudget, 0, ',', '.') . '). Isi saldo iklan terlebih dahulu.'];
            }

            $this->pdo->prepare('
                UPDATE ad_wallets
                SET balance = balance - :amt,
                    total_spent = total_spent + :amt2,
                    updated_at = NOW()
                WHERE user_id = :uid
            ')->execute(['amt' => $totalBudget, 'amt2' => $totalBudget, 'uid' => $sellerId]);

            $ins = $this->pdo->prepare("
                INSERT INTO ad_campaigns (
                    seller_id, listing_id, game_id, placement, bid_per_day, duration_days,
                    total_budget, spent_amount, status, starts_at, ends_at
                ) VALUES (
                    :sid, :lid, :gid, :pl, :bid, :days,
                    :tot, :tot2, 'active', NOW(), NOW() + (:days2 || ' days')::interval
                )
                RETURNING id
            ");
            $ins->execute([
                'sid' => $sellerId,
                'lid' => $listingId,
                'gid' => (int) $listing['game_id'],
                'pl' => $placement,
                'bid' => $bidPerDay,
                'days' => $durationDays,
                'tot' => $totalBudget,
                'tot2' => $totalBudget,
                'days2' => $durationDays,
            ]);
            $campaignId = (int) $ins->fetchColumn();

            $this->ledger->recordAdCampaignSpend($campaignId, $totalBudget, $sellerId);
            $this->pdo->commit();

            $this->audit->record($sellerId, 'seller', 'ad_campaign_created', 'ad_campaign', (string) $campaignId, $ip, $userAgent, null, [
                'listing_id' => $listingId,
                'bid_per_day' => $bidPerDay,
                'duration_days' => $durationDays,
                'total_budget' => $totalBudget,
            ]);
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Logger::error('Create ad campaign failed', ['seller_id' => $sellerId, 'message' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal mengaktifkan kampanye boost.'];
        }
    }

    /**
     * Menghentikan kampanye aktif (oleh penjual atau admin) dengan opsi pengembalian sisa hari penuh ke Saldo Iklan.
     *
     * @return array{ok: bool, refunded?: int, error?: string}
     */
    public function stopCampaign(
        int $campaignId,
        int $actorId,
        bool $isAdmin,
        bool $refundRemaining,
        string $note,
        string $ip,
        string $userAgent
    ): array {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM ad_campaigns WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $campaignId]);
            $c = $stmt->fetch();
            if (!is_array($c)) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Kampanye tidak ditemukan.'];
            }
            if (!$isAdmin && (int) $c['seller_id'] !== $actorId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Kamu tidak berhak mengelola kampanye ini.'];
            }
            if (($c['status'] ?? '') !== 'active') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Kampanye ini sudah tidak aktif.'];
            }

            $remainingSeconds = max(0, strtotime((string) $c['ends_at']) - time());
            $remainingFullDays = (int) floor($remainingSeconds / 86400);
            $refund = $refundRemaining ? min((int) $c['total_budget'], $remainingFullDays * (int) $c['bid_per_day']) : 0;

            $newStatus = $isAdmin ? 'rejected' : 'cancelled';
            $this->pdo->prepare('
                UPDATE ad_campaigns
                SET status = :st,
                    refunded_amount = :ref,
                    spent_amount = GREATEST(0, total_budget - :ref2),
                    moderation_note = :note,
                    updated_at = NOW()
                WHERE id = :id
            ')->execute([
                'st' => $newStatus,
                'ref' => $refund,
                'ref2' => $refund,
                'note' => trim($note) !== '' ? mb_substr(trim($note), 0, 500) : null,
                'id' => $campaignId,
            ]);

            if ($refund > 0) {
                $this->getOrCreateAdWallet((int) $c['seller_id']);
                $this->pdo->prepare('
                    UPDATE ad_wallets
                    SET balance = balance + :ref,
                        total_spent = GREATEST(0, total_spent - :ref2),
                        updated_at = NOW()
                    WHERE user_id = :uid
                ')->execute(['ref' => $refund, 'ref2' => $refund, 'uid' => (int) $c['seller_id']]);

                $this->ledger->recordAdCampaignRefund($campaignId, $refund, $actorId > 0 ? $actorId : null);
            }

            $this->pdo->commit();
            $this->audit->record($actorId > 0 ? $actorId : null, $isAdmin ? 'admin' : 'seller', 'ad_campaign_stopped', 'ad_campaign', (string) $campaignId, $ip, $userAgent, ['status' => 'active'], ['status' => $newStatus, 'refunded' => $refund]);
            return ['ok' => true, 'refunded' => $refund];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Logger::error('Stop ad campaign failed', ['campaign_id' => $campaignId, 'message' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'Gagal menghentikan kampanye.'];
        }
    }

    /**
     * Cron idempotent: selesaikan kampanye kedaluwarsa & hentikan otomatis (dengan refund sisa hari) jika listing sudah terjual.
     *
     * @return array{completed: int, auto_refunded_sold: int}
     */
    public function runCronTasks(): array
    {
        $completed = (int) $this->pdo->exec("
            UPDATE ad_campaigns
            SET status = 'completed', updated_at = NOW()
            WHERE status = 'active' AND ends_at <= NOW()
        ");

        $soldRows = $this->pdo->query("
            SELECT ac.id
            FROM ad_campaigns ac
            JOIN listings l ON l.id = ac.listing_id
            WHERE ac.status = 'active' AND l.status <> 'active'
            LIMIT 50
        ")->fetchAll() ?: [];

        $autoRefunded = 0;
        foreach ($soldRows as $sr) {
            $res = $this->stopCampaign((int) $sr['id'], 0, true, true, 'Otomatis dihentikan karena listing terjual atau nonaktif.', '127.0.0.1', 'cron');
            if ($res['ok']) {
                $autoRefunded++;
            }
        }

        return ['completed' => $completed, 'auto_refunded_sold' => $autoRefunded];
    }

    /**
     * Mengambil 3 bid tertinggi saat ini di Beranda / kategori game secara anonim (untuk panduan bidding penjual).
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveLeaderboard(?int $gameId = null): array
    {
        if ($gameId !== null && $gameId > 0) {
            $stmt = $this->pdo->prepare("
                SELECT ac.bid_per_day, ac.placement, g.name AS game_name
                FROM ad_campaigns ac
                JOIN games g ON g.id = ac.game_id
                JOIN listings l ON l.id = ac.listing_id
                WHERE ac.status = 'active' AND ac.ends_at > NOW() AND l.status = 'active' AND ac.game_id = :gid
                ORDER BY ac.bid_per_day DESC, ac.created_at ASC
                LIMIT 3
            ");
            $stmt->execute(['gid' => $gameId]);
            return $stmt->fetchAll() ?: [];
        }

        return $this->pdo->query("
            SELECT ac.bid_per_day, ac.placement, g.name AS game_name
            FROM ad_campaigns ac
            JOIN games g ON g.id = ac.game_id
            JOIN listings l ON l.id = ac.listing_id
            WHERE ac.status = 'active' AND ac.ends_at > NOW() AND l.status = 'active'
            ORDER BY ac.bid_per_day DESC, ac.created_at ASC
            LIMIT 5
        ")->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listSellerCampaigns(int $sellerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT ac.*, l.title AS listing_title, l.status AS listing_status, l.price AS listing_price, g.name AS game_name
            FROM ad_campaigns ac
            JOIN listings l ON l.id = ac.listing_id
            JOIN games g ON g.id = ac.game_id
            WHERE ac.seller_id = :sid
            ORDER BY CASE WHEN ac.status = \'active\' THEN 0 ELSE 1 END, ac.created_at DESC
            LIMIT 50
        ');
        $stmt->execute(['sid' => $sellerId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listSellerTopups(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ad_topups WHERE user_id = :uid ORDER BY created_at DESC LIMIT 20');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array{campaigns: list<array<string, mixed>>, stats: array<string, int>}
     */
    public function listForAdmin(): array
    {
        $campaigns = $this->pdo->query('
            SELECT ac.*, l.title AS listing_title, l.status AS listing_status,
                   g.name AS game_name, u.name AS seller_name, u.email AS seller_email
            FROM ad_campaigns ac
            JOIN listings l ON l.id = ac.listing_id
            JOIN games g ON g.id = ac.game_id
            JOIN users u ON u.id = ac.seller_id
            ORDER BY CASE WHEN ac.status = \'active\' THEN 0 ELSE 1 END, ac.bid_per_day DESC, ac.created_at DESC
            LIMIT 100
        ')->fetchAll() ?: [];

        $statsRow = $this->pdo->query("
            SELECT
                (SELECT COUNT(*) FROM ad_campaigns WHERE status = 'active' AND ends_at > NOW()) AS active_count,
                (SELECT COALESCE(SUM(spent_amount), 0) FROM ad_campaigns) AS total_ad_revenue,
                (SELECT COALESCE(SUM(balance), 0) FROM ad_wallets) AS total_ad_wallet_balance,
                (SELECT COALESCE(SUM(amount), 0) FROM ad_topups WHERE status = 'paid') AS total_topups_paid
        ")->fetch() ?: [];

        return [
            'campaigns' => $campaigns,
            'stats' => [
                'active_count' => (int) ($statsRow['active_count'] ?? 0),
                'total_ad_revenue' => (int) ($statsRow['total_ad_revenue'] ?? 0),
                'total_ad_wallet_balance' => (int) ($statsRow['total_ad_wallet_balance'] ?? 0),
                'total_topups_paid' => (int) ($statsRow['total_topups_paid'] ?? 0),
            ],
        ];
    }

    public function recordBannerClick(int $bannerId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT id, cta_primary_url FROM hero_banners WHERE id = :id AND is_active = TRUE LIMIT 1');
        $stmt->execute(['id' => $bannerId]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $this->pdo->prepare('UPDATE hero_banners SET clicks_count = clicks_count + 1 WHERE id = :id')
            ->execute(['id' => $bannerId]);
        $url = trim((string) ($row['cta_primary_url'] ?? ''));
        return $url !== '' ? $url : '/jelajah';
    }

    /**
     * @param list<int> $bannerIds
     */
    public function recordBannerImpressions(array $bannerIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $bannerIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return;
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->pdo->prepare("UPDATE hero_banners SET impressions_count = impressions_count + 1 WHERE id IN ({$placeholders})");
            $stmt->execute($ids);
        } catch (\Throwable) {
            // Abaikan error statistik non-kritikal
        }
    }

    public function recordListingClick(int $listingId): void
    {
        try {
            $this->pdo->prepare("
                UPDATE ad_campaigns
                SET clicks_count = clicks_count + 1
                WHERE listing_id = :lid AND status = 'active' AND ends_at > NOW()
            ")->execute(['lid' => $listingId]);
        } catch (\Throwable) {
            // Abaikan error statistik non-kritikal
        }
    }

    /**
     * @param list<int> $listingIds
     */
    public function recordListingImpressions(array $listingIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $listingIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return;
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->pdo->prepare("
                UPDATE ad_campaigns
                SET impressions_count = impressions_count + 1
                WHERE listing_id IN ({$placeholders}) AND status = 'active' AND ends_at > NOW()
            ");
            $stmt->execute($ids);
        } catch (\Throwable) {
            // Abaikan error statistik non-kritikal
        }
    }
}
