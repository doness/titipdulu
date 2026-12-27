<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Crypto;
use App\Core\Database;
use App\Repositories\ListingRepository;
use App\Repositories\OrderRepository;
use App\Repositories\WalletRepository;
use PDO;

final class OrderService
{
    /**
     * Transisi state machine pesanan yang diizinkan.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        'dibuat' => ['dibayar', 'dibatalkan', 'kedaluwarsa', 'perlu_dicek'],
        'dibayar' => ['barang_dikirim', 'sengketa', 'refund'],
        'barang_dikirim' => ['dikonfirmasi', 'sengketa'],
        'sengketa' => ['refund', 'dikonfirmasi'],
        'perlu_dicek' => ['dibayar', 'refund', 'dibatalkan'],
        'dikonfirmasi' => [],
        'refund' => [],
        'dibatalkan' => [],
        'kedaluwarsa' => [],
    ];

    private PDO $pdo;
    private OrderRepository $orders;
    private ListingRepository $listings;
    private WalletRepository $wallets;
    private SettingService $settings;
    private LedgerService $ledger;
    private UploadService $uploads;
    private AuditLogService $audit;

    public function __construct(
        ?PDO $pdo = null,
        ?OrderRepository $orders = null,
        ?ListingRepository $listings = null,
        ?WalletRepository $wallets = null,
        ?SettingService $settings = null,
        ?LedgerService $ledger = null,
        ?UploadService $uploads = null,
        ?AuditLogService $audit = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->orders = $orders ?? new OrderRepository($this->pdo);
        $this->listings = $listings ?? new ListingRepository($this->pdo);
        $this->wallets = $wallets ?? new WalletRepository($this->pdo);
        $this->settings = $settings ?? new SettingService();
        $this->ledger = $ledger ?? new LedgerService($this->pdo);
        $this->uploads = $uploads ?? new UploadService();
        $this->audit = $audit ?? new AuditLogService();
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::ALLOWED_TRANSITIONS[$from] ?? [], true);
    }

    /**
     * Menghitung rincian biaya dalam rupiah bulat (BIGINT) dengan skema Split Fee.
     * Invarian akuntansi: buyer_total_amount === seller_net_amount + fee_amount.
     *
     * @return array{item_amount: int, buyer_fee_amount: int, seller_fee_amount: int, fee_amount: int, fee_payer: string, buyer_total_amount: int, seller_net_amount: int}
     */
    public function calculateBreakdown(int $itemAmount, ?int $sellerId = null): array
    {
        $feePayer = $this->settings->string('fee_payer', 'split');
        if (!in_array($feePayer, ['seller', 'buyer', 'split'], true)) {
            $feePayer = 'split';
        }

        $sellerPercent = $this->settings->int('fee_percent', 4);
        $sellerBps = $sellerPercent * 100;
        if ($sellerId !== null && $sellerId > 0) {
            $tierResolved = (new SellerTierService($this->pdo, $this->settings))->resolveForSeller($sellerId);
            $sellerBps = (int) ($tierResolved['fee_bps'] ?? ($sellerPercent * 100));
        }
        $sellerMin = $this->settings->int('fee_min_amount', 3000);
        $sellerMax = $this->settings->int('fee_max_amount', 100000);

        $buyerBps = $this->settings->int('buyer_fee_bps', 150); // 150 = 1.50%
        $buyerMin = $this->settings->int('buyer_fee_min', 1500);
        $buyerMax = $this->settings->int('buyer_fee_max', 10000);

        $rawSellerFee = max($sellerMin, intdiv($itemAmount * $sellerBps, 10000));
        if ($sellerMax > 0) {
            $rawSellerFee = min($sellerMax, $rawSellerFee);
        }

        $rawBuyerFee = max($buyerMin, intdiv($itemAmount * $buyerBps, 10000));
        if ($buyerMax > 0) {
            $rawBuyerFee = min($buyerMax, $rawBuyerFee);
        }

        if ($feePayer === 'split') {
            $buyerFee = $rawBuyerFee;
            $sellerFee = min($itemAmount, $rawSellerFee);
        } elseif ($feePayer === 'buyer') {
            $buyerFee = $rawSellerFee;
            $sellerFee = 0;
        } else {
            $buyerFee = 0;
            $sellerFee = min($itemAmount, $rawSellerFee);
        }

        $totalFee = $buyerFee + $sellerFee;
        $buyerTotal = $itemAmount + $buyerFee;
        $sellerNet = max(0, $itemAmount - $sellerFee);

        return [
            'item_amount' => $itemAmount,
            'buyer_fee_amount' => $buyerFee,
            'seller_fee_amount' => $sellerFee,
            'fee_amount' => $totalFee,
            'fee_payer' => $feePayer,
            'buyer_total_amount' => $buyerTotal,
            'seller_net_amount' => $sellerNet,
        ];
    }

    /**
     * Membuat pesanan baru dari listing aktif dan langsung menginisiasi pembayaran.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, order_code?: string, checkout_url?: string, error?: string}
     */
    public function createOrder(int $buyerId, int $listingId, array $input): array
    {
        $listing = $this->listings->findById($listingId);
        if ($listing === null || ($listing['status'] ?? '') !== 'active') {
            return ['ok' => false, 'error' => Copy::get('order.err_listing_unavailable')];
        }

        if ((int) $listing['seller_id'] === $buyerId) {
            return ['ok' => false, 'error' => Copy::get('order.err_own_listing')];
        }

        $deliveryMethod = (string) $listing['delivery_method'];
        $buyerGameIdentity = trim((string) ($input['buyer_game_identity'] ?? ''));

        if (in_array($deliveryMethod, ['auction_house', 'mail', 'in_game_trade', 'guild_bank', 'gift'], true) && mb_strlen($buyerGameIdentity) < 2) {
            return ['ok' => false, 'error' => Copy::get('order.err_game_identity_required')];
        }

        $availStock = max(0, (int) ($listing['stock'] ?? 1));
        if ($availStock <= 0) {
            return ['ok' => false, 'error' => 'Stok listing ini sudah habis.'];
        }

        $isAkun = ((string) ($listing['type'] ?? 'item')) === 'akun';
        $allowMultiQty = !$isAkun || $availStock > 1;
        $minQty = $allowMultiQty ? max(1, (int) ($listing['min_order_qty'] ?? 1)) : 1;
        $rawQty = preg_replace('/\D+/', '', (string) ($input['quantity'] ?? $minQty)) ?? '';
        $qty = $allowMultiQty ? (int) ($rawQty !== '' ? $rawQty : $minQty) : 1;
        if ($qty < $minQty) {
            return ['ok' => false, 'error' => 'Minimal pembelian untuk listing ini adalah ' . $minQty . ' ' . (string) ($listing['unit_label'] ?? 'pcs') . '.'];
        }
        if ($qty > $availStock) {
            return ['ok' => false, 'error' => 'Jumlah beli melebihi stok tersedia (' . $availStock . ' ' . (string) ($listing['unit_label'] ?? 'pcs') . ').'];
        }

        $unitPrice = (int) $listing['price'];
        $subtotalAmount = $unitPrice * $qty;
        $minOrderAmt = $this->settings->int('min_order_amount', 15000);
        $maxOrderAmt = $this->settings->int('max_order_amount', 25000000);
        if ($subtotalAmount < $minOrderAmt) {
            return ['ok' => false, 'error' => 'Total harga item minimal ' . \App\Core\Formatter::rupiah($minOrderAmt) . '. Silakan tambah jumlah pembelian.'];
        }
        if ($subtotalAmount > $maxOrderAmt) {
            return ['ok' => false, 'error' => 'Total harga item maksimal ' . \App\Core\Formatter::rupiah($maxOrderAmt) . ' per transaksi.'];
        }

        $breakdown = $this->calculateBreakdown($subtotalAmount, (int) $listing['seller_id']);
        $payDeadlineMinutes = $this->settings->int('pay_deadline_minutes', 60);
        $orderCode = 'TD' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));

        $this->pdo->beginTransaction();
        try {
            $orderId = $this->orders->create([
                'order_code' => $orderCode,
                'listing_id' => $listingId,
                'buyer_id' => $buyerId,
                'seller_id' => (int) $listing['seller_id'],
                'delivery_method' => $deliveryMethod,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'unit_label' => (string) ($listing['unit_label'] ?? ($isAkun ? 'Akun' : 'pcs')),
                'server_name' => $listing['server_name'] ?? null,
                'item_amount' => $breakdown['item_amount'],
                'fee_amount' => $breakdown['fee_amount'],
                'buyer_fee_amount' => $breakdown['buyer_fee_amount'],
                'seller_fee_amount' => $breakdown['seller_fee_amount'],
                'fee_payer' => $breakdown['fee_payer'],
                'buyer_total_amount' => $breakdown['buyer_total_amount'],
                'seller_net_amount' => $breakdown['seller_net_amount'],
                'buyer_game_identity' => $buyerGameIdentity !== '' ? mb_substr($buyerGameIdentity, 0, 160) : null,
                'pay_deadline_minutes' => $payDeadlineMinutes,
            ]);

            $this->orders->addEvent($orderId, null, 'dibuat', $buyerId, 'buyer', 'Pesanan dibuat');
            $this->pdo->commit();

            (new NotificationService())->notifyAdmins(
                'Pesanan Baru #' . $orderCode . ' (' . \App\Core\Formatter::rupiah($breakdown['buyer_total_amount']) . ')',
                'Pesanan baru #' . $orderCode . ' untuk "' . (string) $listing['title'] . '" senilai ' . \App\Core\Formatter::rupiah($breakdown['buyer_total_amount']) . ' telah dibuat dan menunggu pembayaran.',
                '/pesanan/' . rawurlencode($orderCode)
            );
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return [
            'ok' => true,
            'order_code' => $orderCode,
            'checkout_url' => '/bayar/' . rawurlencode($orderCode),
        ];
    }

    /**
     * Penjual menyerahkan barang sesuai delivery_method dan mengubah status dibayar -> barang_dikirim.
     *
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string}
     */
    public function markDelivered(string $orderCode, int $sellerId, array $post, array $files): array
    {
        $orderPreview = $this->orders->findByCode($orderCode);
        if ($orderPreview === null || (int) $orderPreview['seller_id'] !== $sellerId) {
            return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
        }

        if (!self::canTransition((string) $orderPreview['status'], 'barang_dikirim')) {
            return ['ok' => false, 'error' => Copy::get('order.err_invalid_transition')];
        }

        $method = (string) $orderPreview['delivery_method'];
        $note = trim((string) ($post['delivery_note'] ?? ''));
        $proofPaths = [];
        $encryptedCreds = null;
        $checklist = [];

        $allowTxtXlsx = UploadService::isDigitalCategory(
            (string) ($orderPreview['game_slug'] ?? ''),
            (string) ($orderPreview['game_genre'] ?? '')
        );

        if ($method === 'account_credentials') {
            $credText = trim((string) ($post['account_credentials'] ?? ''));
            $uploaded = $this->uploadEvidenceImages($files, $allowTxtXlsx);
            if (!$uploaded['ok']) {
                return ['ok' => false, 'error' => (string) $uploaded['error']];
            }
            $proofPaths = $uploaded['paths'];

            if (mb_strlen($credText) < 6 && $proofPaths === []) {
                return ['ok' => false, 'error' => Copy::get('order.err_credentials_required')];
            }
            if ($credText !== '') {
                $encryptedCreds = Crypto::encrypt($credText);
            }
            $checklist = [
                'email_changed' => !empty($post['chk_email']),
                'phone_changed' => !empty($post['chk_phone']),
                'password_changed' => !empty($post['chk_password']),
                'old_access_removed' => !empty($post['chk_old_access']),
            ];
        } else {
            // Upload bukti screenshot serah terima
            $requiredCount = $method === 'drop_at_location' ? 2 : 1;
            $uploaded = $this->uploadEvidenceImages($files, $allowTxtXlsx);
            if (!$uploaded['ok']) {
                return ['ok' => false, 'error' => (string) $uploaded['error']];
            }
            if (count($uploaded['paths']) < $requiredCount) {
                foreach ($uploaded['paths'] as $p) {
                    $this->uploads->delete($p);
                }
                return [
                    'ok' => false,
                    'error' => $method === 'drop_at_location'
                        ? Copy::get('order.err_ingress_proofs_required')
                        : Copy::get('order.err_proof_required'),
                ];
            }
            $proofPaths = $uploaded['paths'];
        }

        $checkHours = $this->settings->int('check_hours', 24);

        $this->pdo->beginTransaction();
        try {
            $locked = $this->orders->findByCodeForUpdate($orderCode);
            if ($locked === null || (int) $locked['seller_id'] !== $sellerId || !self::canTransition((string) $locked['status'], 'barang_dikirim')) {
                $this->pdo->rollBack();
                foreach ($proofPaths as $p) {
                    $this->uploads->delete($p);
                }
                return ['ok' => false, 'error' => Copy::get('order.err_invalid_transition')];
            }

            $stmt = $this->pdo->prepare('
                UPDATE orders
                SET status = \'barang_dikirim\',
                    delivery_note = :note,
                    delivery_proof_paths = :proofs,
                    encrypted_credentials = COALESCE(:creds, encrypted_credentials),
                    credentials_checklist = :checklist,
                    delivered_at = NOW(),
                    check_deadline_at = NOW() + (:check_hours || \' hours\')::interval,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'id' => (int) $locked['id'],
                'note' => $note !== '' ? mb_substr($note, 0, 1000) : null,
                'proofs' => json_encode($proofPaths, JSON_UNESCAPED_SLASHES),
                'creds' => $encryptedCreds,
                'checklist' => json_encode($checklist),
                'check_hours' => $checkHours,
            ]);

            $this->orders->addEvent(
                (int) $locked['id'],
                (string) $locked['status'],
                'barang_dikirim',
                $sellerId,
                'seller',
                $note !== '' ? $note : 'Penjual menyerahkan barang'
            );

            $this->pdo->commit();
            $notifier = new NotificationService();
            $notifier->notify(
                (int) $locked['buyer_id'],
                'Barang Pesanan #' . (string) $locked['order_code'] . ' Sudah Dikirim',
                'Penjual sudah menandai barang terkirim. Silakan cek di dalam game dan konfirmasi dalam ' . $checkHours . ' jam, atau ajukan sengketa bila ada kendala.',
                '/pesanan/' . rawurlencode((string) $locked['order_code'])
            );
            $notifier->notifyAdmins(
                'Barang Dikirim #' . (string) $locked['order_code'],
                'Penjual sudah mengirim barang untuk pesanan #' . (string) $locked['order_code'] . '. Sekarang masuk masa cek pembeli (' . $checkHours . ' jam).',
                '/pesanan/' . rawurlencode((string) $locked['order_code'])
            );
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            foreach ($proofPaths as $p) {
                $this->uploads->delete($p);
            }
            throw $e;
        }
    }

    /**
     * Mendekripsi kredensial akun game khusus untuk pembeli SETELAH status dibayar, dan mencatat ke audit_logs.
     *
     * @return array{ok: bool, credentials?: string, error?: string}
     */
    public function revealCredentials(string $orderCode, int $buyerId, string $ip, string $userAgent): array
    {
        $order = $this->orders->findByCode($orderCode);
        if ($order === null || (int) $order['buyer_id'] !== $buyerId) {
            return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
        }

        $allowedStatuses = ['dibayar', 'barang_dikirim', 'dikonfirmasi', 'sengketa'];
        if (!in_array((string) $order['status'], $allowedStatuses, true)) {
            return ['ok' => false, 'error' => Copy::get('order.err_credentials_locked')];
        }

        if (empty($order['encrypted_credentials'])) {
            return ['ok' => false, 'error' => Copy::get('order.err_credentials_empty')];
        }

        $plaintext = Crypto::decrypt((string) $order['encrypted_credentials']);

        $this->audit->record(
            $buyerId,
            'buyer',
            'order_credentials_accessed',
            'order',
            (string) $order['id'],
            $ip,
            $userAgent,
            null,
            ['order_code' => $orderCode]
        );

        return ['ok' => true, 'credentials' => $plaintext];
    }

    /**
     * Pembeli mengonfirmasi barang diterima (atau cron auto-release setelah masa cek habis).
     * Mengunci baris order & wallet penjual, melepas dana dari escrow ke pending_balance penjual + fee platform.
     *
     * @return array{ok: bool, error?: string}
     */
    public function confirmReceived(string $orderCode, ?int $actorId, string $actorRole = 'buyer', ?string $note = null): array
    {
        $holdHours = $this->settings->int('hold_hours', 24);

        $this->pdo->beginTransaction();
        try {
            $order = $this->orders->findByCodeForUpdate($orderCode);
            if ($order === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
            }

            if ($actorRole === 'buyer' && (int) $order['buyer_id'] !== $actorId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
            }

            if (!self::canTransition((string) $order['status'], 'dikonfirmasi')) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('order.err_invalid_transition')];
            }

            // Pastikan wallet penjual ada lalu kunci barisnya
            $wallet = $this->wallets->findByUserIdForUpdate((int) $order['seller_id']);
            if ($wallet === null) {
                $walletId = $this->wallets->createForUser((int) $order['seller_id']);
                $wallet = $this->wallets->findByIdForUpdate($walletId);
            }
            $walletId = (int) $wallet['id'];

            $stmt = $this->pdo->prepare('
                UPDATE orders
                SET status = \'dikonfirmasi\',
                    completed_at = NOW(),
                    hold_until_at = NOW() + (:hold_hours || \' hours\')::interval,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'id' => (int) $order['id'],
                'hold_hours' => $holdHours,
            ]);

            $this->ledger->recordOrderRelease(
                (int) $order['id'],
                $walletId,
                (int) $order['buyer_total_amount'],
                (int) $order['seller_net_amount'],
                (int) $order['fee_amount'],
                $actorId
            );

            $this->wallets->addPendingBalance($walletId, (int) $order['seller_net_amount']);

            $this->orders->addEvent(
                (int) $order['id'],
                (string) $order['status'],
                'dikonfirmasi',
                $actorId,
                $actorRole,
                $note ?? ($actorRole === 'system' ? 'Auto-release setelah masa cek habis' : 'Pembeli mengonfirmasi barang diterima')
            );

            $this->pdo->commit();
            try {
                (new SellerTierService($this->pdo, $this->settings))->evaluateAndUpdateSeller((int) $order['seller_id']);
            } catch (\Throwable) {
                // Jangan blokir konfirmasi pesanan jika evaluasi tier gagal
            }
            (new NotificationService())->notifyAdmins(
                'Pesanan Selesai #' . (string) $order['order_code'] . ' (Fee: ' . \App\Core\Formatter::rupiah((int) $order['fee_amount']) . ')',
                'Pesanan #' . (string) $order['order_code'] . ' telah selesai (' . $actorRole . '). Dana bersih penjual ' . \App\Core\Formatter::rupiah((int) $order['seller_net_amount']) . ' masuk saldo tunggu, fee platform ' . \App\Core\Formatter::rupiah((int) $order['fee_amount']) . ' tercatat di ledger.',
                '/admin/keuangan'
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
     * Pembeli membatalkan pesanan yang belum dibayar (dibuat -> dibatalkan).
     *
     * @return array{ok: bool, error?: string}
     */
    public function cancelUnpaid(string $orderCode, int $buyerId): array
    {
        $this->pdo->beginTransaction();
        try {
            $order = $this->orders->findByCodeForUpdate($orderCode);
            if ($order === null || (int) $order['buyer_id'] !== $buyerId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
            }
            if (!self::canTransition((string) $order['status'], 'dibatalkan')) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('order.err_invalid_transition')];
            }

            $upd = $this->pdo->prepare('UPDATE orders SET status = \'dibatalkan\', updated_at = NOW() WHERE id = :id');
            $upd->execute(['id' => (int) $order['id']]);
            $this->orders->addEvent((int) $order['id'], (string) $order['status'], 'dibatalkan', $buyerId, 'buyer', 'Dibatalkan oleh pembeli');

            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cron idempotent (aman dijalankan paralel atau dua kali):
     * 1. Kedaluwarsakan pesanan dibuat yang melewati pay_deadline_at.
     * 2. Auto-release pesanan barang_dikirim yang melewati check_deadline_at.
     * 3. Lepas masa tunggu (hold_until_at) saldo penjual dari pending_balance ke available_balance.
     *
     * @return array{expired: int, auto_released: int, holds_released: int}
     */
    public function runCronTasks(): array
    {
        $expired = 0;
        $autoReleased = 0;
        $holdsReleased = 0;

        // 1. Kedaluwarsakan pesanan yang belum dibayar
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->query('
                SELECT id, status FROM orders
                WHERE status = \'dibuat\' AND pay_deadline_at <= NOW()
                FOR UPDATE SKIP LOCKED
                LIMIT 50
            ');
            $dueExpire = $stmt->fetchAll() ?: [];
            foreach ($dueExpire as $row) {
                $upd = $this->pdo->prepare('UPDATE orders SET status = \'kedaluwarsa\', updated_at = NOW() WHERE id = :id AND status = \'dibuat\'');
                $upd->execute(['id' => (int) $row['id']]);
                if ($upd->rowCount() === 1) {
                    $this->orders->addEvent((int) $row['id'], 'dibuat', 'kedaluwarsa', null, 'system', 'Waktu pembayaran habis');
                    $expired++;
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        // 2. Auto-batal & refund penuh jika penjual tidak mengirim dalam batas 2x24 jam (deliver_deadline_at)
        $autoRefunded = 0;
        $notifier = new NotificationService();
        $this->pdo->beginTransaction();
        $refundedNotifications = [];
        try {
            $dueDeliverStmt = $this->pdo->query("
                SELECT id, order_code, buyer_id, seller_id, buyer_total_amount
                FROM orders
                WHERE status = 'dibayar' AND deliver_deadline_at IS NOT NULL AND deliver_deadline_at <= NOW()
                FOR UPDATE SKIP LOCKED
                LIMIT 50
            ");
            $dueDeliver = $dueDeliverStmt->fetchAll() ?: [];
            foreach ($dueDeliver as $row) {
                $oid = (int) $row['id'];
                $upd = $this->pdo->prepare("UPDATE orders SET status = 'refund', updated_at = NOW() WHERE id = :id AND status = 'dibayar'");
                $upd->execute(['id' => $oid]);
                if ($upd->rowCount() === 1) {
                    $this->ledger->recordOrderRefund($oid, (int) $row['buyer_total_amount'], null, 'AUTO_SELLER_TIMEOUT_48H');
                    $this->orders->addEvent(
                        $oid,
                        'dibayar',
                        'refund',
                        null,
                        'system',
                        'Pesanan dibatalkan otomatis karena penjual tidak mengirim barang dalam batas waktu 2x24 jam. Dana dikembalikan penuh ke pembeli.'
                    );
                    $refundedNotifications[] = $row;
                    $autoRefunded++;
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
        foreach ($refundedNotifications as $r) {
            $code = (string) $r['order_code'];
            $link = '/pesanan/' . rawurlencode($code);
            $notifier->notify(
                (int) $r['buyer_id'],
                'Pesanan #' . $code . ' dibatalkan otomatis, dana dikembalikan',
                'Penjual tidak menyerahkan barang dalam batas waktu 2x24 jam. Pesanan dibatalkan otomatis dan danamu masuk antrean pengembalian penuh.',
                $link
            );
            $notifier->notify(
                (int) $r['seller_id'],
                'Pesanan #' . $code . ' dibatalkan karena melewati batas 2x24 jam',
                'Kamu melewati batas waktu 2x24 jam untuk menyerahkan barang. Pesanan dibatalkan otomatis dan dana dikembalikan ke pembeli.',
                $link
            );
        }

        // 3. Auto-release pesanan yang masa ceknya habis (3x24 jam)
        $dueReleaseStmt = $this->pdo->query("
            SELECT order_code, buyer_id, seller_id FROM orders
            WHERE status = 'barang_dikirim' AND check_deadline_at IS NOT NULL AND check_deadline_at <= NOW()
            LIMIT 50
        ");
        $dueRelease = $dueReleaseStmt->fetchAll() ?: [];
        foreach ($dueRelease as $row) {
            $code = (string) $row['order_code'];
            $res = $this->confirmReceived($code, null, 'system', 'Selesai otomatis setelah masa cek 3x24 jam habis tanpa sengketa');
            if ($res['ok']) {
                $autoReleased++;
                $link = '/pesanan/' . rawurlencode($code);
                $notifier->notify(
                    (int) $row['buyer_id'],
                    'Pesanan #' . $code . ' selesai otomatis',
                    'Masa pengecekan 3x24 jam telah berakhir tanpa laporan kendala. Pesanan diselesaikan otomatis dan dana diteruskan ke penjual.',
                    $link
                );
                $notifier->notify(
                    (int) $row['seller_id'],
                    'Pesanan #' . $code . ' selesai, dana masuk saldo tunggu',
                    'Masa cek pembeli 3x24 jam sudah berakhir. Dana hasil penjualan sudah masuk ke saldo tunggu kamu.',
                    $link
                );
            }
        }

        // 4. Pengingat adil 12 jam sebelum tenggat habis (penjual & pembeli)
        $remindersSent = 0;
        $remSellerStmt = $this->pdo->query("
            SELECT id, order_code, seller_id FROM orders
            WHERE status = 'dibayar'
              AND deliver_deadline_at IS NOT NULL
              AND deliver_deadline_at > NOW()
              AND deliver_deadline_at <= NOW() + INTERVAL '12 hours'
              AND deliver_reminder_sent_at IS NULL
            LIMIT 50
        ");
        foreach ($remSellerStmt->fetchAll() ?: [] as $row) {
            $upd = $this->pdo->prepare('UPDATE orders SET deliver_reminder_sent_at = NOW() WHERE id = :id AND deliver_reminder_sent_at IS NULL');
            $upd->execute(['id' => (int) $row['id']]);
            if ($upd->rowCount() === 1) {
                $code = (string) $row['order_code'];
                $notifier->notify(
                    (int) $row['seller_id'],
                    'Pengingat: segera kirim pesanan #' . $code,
                    'Sisa waktu serah terima tinggal kurang dari 12 jam. Segera serahkan barang agar pesanan tidak dibatalkan otomatis.',
                    '/pesanan/' . rawurlencode($code)
                );
                $remindersSent++;
            }
        }

        $remBuyerStmt = $this->pdo->query("
            SELECT id, order_code, buyer_id FROM orders
            WHERE status = 'barang_dikirim'
              AND check_deadline_at IS NOT NULL
              AND check_deadline_at > NOW()
              AND check_deadline_at <= NOW() + INTERVAL '12 hours'
              AND check_reminder_sent_at IS NULL
            LIMIT 50
        ");
        foreach ($remBuyerStmt->fetchAll() ?: [] as $row) {
            $upd = $this->pdo->prepare('UPDATE orders SET check_reminder_sent_at = NOW() WHERE id = :id AND check_reminder_sent_at IS NULL');
            $upd->execute(['id' => (int) $row['id']]);
            if ($upd->rowCount() === 1) {
                $code = (string) $row['order_code'];
                $notifier->notify(
                    (int) $row['buyer_id'],
                    'Pengingat: cek dan konfirmasi pesanan #' . $code,
                    'Masa cek pesanan tinggal kurang dari 12 jam. Segera konfirmasi jika barang sudah sesuai, atau ajukan sengketa jika ada kendala.',
                    '/pesanan/' . rawurlencode($code)
                );
                $remindersSent++;
            }
        }

        // 5. Pindahkan saldo penjual dari pending_balance ke available_balance setelah hold_until_at lewat
        $this->pdo->beginTransaction();
        try {
            $holdStmt = $this->pdo->query('
                SELECT id, seller_id, seller_net_amount
                FROM orders
                WHERE status = \'dikonfirmasi\'
                  AND funds_released_to_available = FALSE
                  AND hold_until_at IS NOT NULL
                  AND hold_until_at <= NOW()
                FOR UPDATE SKIP LOCKED
                LIMIT 50
            ');
            $dueHolds = $holdStmt->fetchAll() ?: [];
            foreach ($dueHolds as $row) {
                $wallet = $this->wallets->findByUserIdForUpdate((int) $row['seller_id']);
                if ($wallet === null) {
                    continue;
                }
                $this->wallets->releasePendingToAvailable((int) $wallet['id'], (int) $row['seller_net_amount']);
                $mark = $this->pdo->prepare('UPDATE orders SET funds_released_to_available = TRUE, updated_at = NOW() WHERE id = :id');
                $mark->execute(['id' => (int) $row['id']]);
                $holdsReleased++;
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return [
            'expired' => $expired,
            'auto_refunded' => $autoRefunded,
            'auto_released' => $autoReleased,
            'reminders_sent' => $remindersSent,
            'holds_released' => $holdsReleased,
        ];
    }

    /**
     * @param array<string, mixed> $files
     * @return array{ok: bool, paths: list<string>, error?: string}
     */
    private function uploadEvidenceImages(array $files, bool $allowTxtXlsx = false): array
    {
        if (empty($files['proof_images']) || !is_array($files['proof_images']['name'] ?? null)) {
            return ['ok' => true, 'paths' => []];
        }

        $paths = [];
        foreach ($files['proof_images']['name'] as $i => $name) {
            $err = (int) ($files['proof_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE || $name === '') {
                continue;
            }
            if (count($paths) >= 4) {
                break;
            }
            $single = [
                'name' => $name,
                'type' => $files['proof_images']['type'][$i] ?? '',
                'tmp_name' => $files['proof_images']['tmp_name'][$i] ?? '',
                'error' => $err,
                'size' => $files['proof_images']['size'][$i] ?? 0,
            ];
            $res = $this->uploads->storeOrderAttachment($single, 'evidence', $allowTxtXlsx);
            if (!$res['ok']) {
                foreach ($paths as $p) {
                    $this->uploads->delete($p);
                }
                return ['ok' => false, 'paths' => [], 'error' => (string) $res['error']];
            }
            $paths[] = (string) $res['path'];
        }

        return ['ok' => true, 'paths' => $paths];
    }
}
