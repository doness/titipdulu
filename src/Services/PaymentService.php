<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Payment\PaymentGatewayFactory;
use App\Payment\PaymentGatewayInterface;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use PDO;

final class PaymentService
{
    private PDO $pdo;
    private PaymentRepository $payments;
    private OrderRepository $orders;
    private LedgerService $ledger;
    private SettingService $settings;

    public function __construct(
        ?PDO $pdo = null,
        ?PaymentRepository $payments = null,
        ?OrderRepository $orders = null,
        ?LedgerService $ledger = null,
        ?SettingService $settings = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->payments = $payments ?? new PaymentRepository($this->pdo);
        $this->orders = $orders ?? new OrderRepository($this->pdo);
        $this->ledger = $ledger ?? new LedgerService($this->pdo);
        $this->settings = $settings ?? new SettingService();
    }

    /**
     * @return array{ok: bool, reference?: string, checkout_url?: string, error?: string}
     */
    public function createForOrder(int $orderId, string $orderCode, int $amount, string $description, ?PaymentGatewayInterface $gateway = null): array
    {
        $gw = $gateway ?? PaymentGatewayFactory::make();
        $gatewayName = $gw instanceof \App\Payment\MockGateway ? 'mock' : 'borderpay';
        $reference = 'td_' . $orderId . '_' . bin2hex(random_bytes(5));
        $appUrl = rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/');

        try {
            $created = $gw->createPayment([
                'amount' => $amount,
                'reference' => $reference,
                'return_url' => $appUrl . '/pesanan/' . rawurlencode($orderCode),
                'description' => 'Titip Dulu #' . $orderCode . ': ' . mb_substr($description, 0, 80),
            ]);

            $this->payments->create(
                $orderId,
                $gatewayName,
                $reference,
                $amount,
                $created['checkout_url'],
                $created['external_id'] ?? null,
                $created
            );

            return [
                'ok' => true,
                'reference' => $reference,
                'checkout_url' => $created['checkout_url'],
            ];
        } catch (\Throwable $e) {
            Logger::error('Payment creation failed', ['order_id' => $orderId, 'message' => $e->getMessage()]);
            return ['ok' => false, 'error' => Copy::get('notifications.payment_error')];
        }
    }

    /**
     * Membuat atau mengganti metode pembayaran (QRIS / Virtual Account / E-Wallet) secara internal
     * pada pesanan yang masih berstatus 'dibuat', tanpa membuat order ganda.
     *
     * @return array{ok: bool, payment?: array<string, mixed>, error?: string}
     */
    public function selectMethodForOrder(
        string $orderCode,
        int $buyerId,
        string $method,
        ?string $bankCode = null,
        ?PaymentGatewayInterface $gateway = null
    ): array {
        $order = $this->orders->findByCode($orderCode);
        if ($order === null || (int) $order['buyer_id'] !== $buyerId) {
            return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
        }
        if ((string) $order['status'] !== 'dibuat') {
            return ['ok' => false, 'error' => 'Pesanan ini tidak lagi menunggu pembayaran.'];
        }

        $cleanMethod = strtolower(trim($method));
        if (!in_array($cleanMethod, ['qris', 'va', 'ewallet'], true)) {
            return ['ok' => false, 'error' => 'Pilih metode pembayaran yang valid (QRIS, Virtual Account, atau E-Wallet).'];
        }

        $allowedVaBanks = ['BCA', 'BNI', 'BRI', 'MANDIRI', 'PERMATA', 'CIMB', 'BSI'];
        $allowedEwallets = ['DANA', 'OVO', 'SHOPEEPAY', 'LINKAJA', 'GOPAY'];
        $cleanBank = strtoupper(trim((string) $bankCode));

        if ($cleanMethod === 'va' && !in_array($cleanBank, $allowedVaBanks, true)) {
            return ['ok' => false, 'error' => 'Pilih bank Virtual Account yang tersedia.'];
        }
        if ($cleanMethod === 'ewallet' && !in_array($cleanBank, $allowedEwallets, true)) {
            return ['ok' => false, 'error' => 'Pilih dompet digital (E-Wallet) yang tersedia.'];
        }

        $gw = $gateway ?? PaymentGatewayFactory::make();
        $gatewayName = $gw instanceof \App\Payment\MockGateway ? 'mock' : 'borderpay';
        $orderId = (int) $order['id'];
        $orderTotal = (int) $order['buyer_total_amount'];

        // Untuk QRIS (di mana BorderPay memotong fee kanal dari merchant), lakukan gross-up
        // agar biaya kanal pembayaran ditagihkan transparan ke pembeli dan margin tetap utuh.
        $chargeAmount = $orderTotal;
        if ($cleanMethod === 'qris') {
            $qrisFeePct = max(0.0, min(10.0, (float) $this->settings->string('qris_fee_percent', '1.0')));
            if ($qrisFeePct > 0.0) {
                $rate = $qrisFeePct / 100.0;
                $chargeAmount = (int) ceil($orderTotal / (1.0 - $rate));
            }
        }

        $reference = 'td_' . $orderId . '_' . $cleanMethod . '_' . bin2hex(random_bytes(4));
        $appUrl = rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/');

        try {
            $created = $gw->createPayment([
                'amount' => $chargeAmount,
                'reference' => $reference,
                'method' => $cleanMethod,
                'bank_code' => $cleanBank !== '' ? $cleanBank : null,
                'return_url' => $appUrl . '/bayar/' . rawurlencode($orderCode),
                'description' => 'Titip Dulu #' . $orderCode . ': ' . mb_substr((string) ($order['listing_title'] ?? ''), 0, 80),
            ]);

            // Pastikan channel_fee yang disimpan adalah selisih aktual yang dibayar pembeli di atas orderTotal
            $actualCustomerPays = max($chargeAmount, (int) ($created['customer_pays'] ?? $chargeAmount));
            $created['customer_pays'] = $actualCustomerPays;
            $created['channel_fee'] = max(0, $actualCustomerPays - $orderTotal);

            // Tandai percobaan pembayaran pending sebelumnya sebagai diganti/expired
            $this->payments->expirePendingForOrder($orderId);

            $this->payments->create(
                $orderId,
                $gatewayName,
                (string) ($created['reference'] ?? $reference),
                $chargeAmount,
                (string) ($created['checkout_url'] ?? ''),
                $created['external_id'] ?? null,
                $created
            );

            $saved = $this->payments->latestActiveForOrder($orderId);
            return ['ok' => true, 'payment' => $saved ?? $created];
        } catch (\Throwable $e) {
            Logger::error('selectMethodForOrder failed', [
                'order_code' => $orderCode,
                'method' => $cleanMethod,
                'bank_code' => $cleanBank,
                'message' => $e->getMessage(),
            ]);
            return ['ok' => false, 'error' => 'Gagal menyiapkan metode pembayaran tersebut: ' . $e->getMessage()];
        }
    }

    /**
     * Mengecek status pembayaran langsung ke gateway dari halaman /bayar/{code} (auto-polling / tombol cek).
     *
     * @return array{ok: bool, order_status: string, payment_status: string, redirect?: string}
     */
    public function checkOrderStatus(string $orderCode, int $buyerId): array
    {
        $order = $this->orders->findByCode($orderCode);
        if ($order === null || (int) $order['buyer_id'] !== $buyerId) {
            return ['ok' => false, 'order_status' => 'not_found', 'payment_status' => 'not_found'];
        }

        if ((string) $order['status'] === 'dibayar') {
            return [
                'ok' => true,
                'order_status' => 'dibayar',
                'payment_status' => 'paid',
                'redirect' => '/pesanan/' . rawurlencode($orderCode),
            ];
        }

        $payment = $this->payments->latestActiveForOrder((int) $order['id']);
        if ($payment === null) {
            return ['ok' => true, 'order_status' => (string) $order['status'], 'payment_status' => 'unselected'];
        }

        // Untuk MockGateway, jangan otomatis melunasi saat polling — hanya via tombol simulasi
        if ((string) ($payment['gateway'] ?? '') === 'mock') {
            return [
                'ok' => true,
                'order_status' => (string) $order['status'],
                'payment_status' => (string) $payment['status'],
            ];
        }

        try {
            $res = $this->verifyAndSettle((string) $payment['reference']);
            $freshOrder = $this->orders->findByCode($orderCode);
            $newOrderStatus = (string) ($freshOrder['status'] ?? $order['status']);
            $out = [
                'ok' => true,
                'order_status' => $newOrderStatus,
                'payment_status' => (string) ($res['status'] ?? 'pending'),
            ];
            if ($newOrderStatus === 'dibayar') {
                $out['redirect'] = '/pesanan/' . rawurlencode($orderCode);
            }
            return $out;
        } catch (\Throwable $e) {
            Logger::warning('checkOrderStatus polling error', ['order_code' => $orderCode, 'message' => $e->getMessage()]);
            return ['ok' => true, 'order_status' => (string) $order['status'], 'payment_status' => 'pending'];
        }
    }

    /**
     * Memproses webhook secara idempotent:
     * 1. Validasi token webhook lewat gateway.
     * 2. JANGAN percaya payload webhook: panggil GET /payments/{reference} langsung ke server gateway.
     * 3. Pastikan status === paid DAN nominal === order.buyer_total_amount.
     * 4. Jika nominal tidak cocok -> tandai order perlu_dicek (jangan ubah ke dibayar).
     * 5. Jika cocok -> ubah order ke dibayar dan catat ledger dana_ditahan dalam satu transaksi.
     *
     * @param array<string, string> $headers
     * @return array{ok: bool, http_status: int, status: string}
     */
    public function processWebhook(string $rawBody, array $headers, ?PaymentGatewayInterface $gateway = null): array
    {
        $gw = $gateway ?? PaymentGatewayFactory::make();
        $parsed = $gw->handleWebhook($rawBody, $headers);

        if (!$parsed['valid'] || empty($parsed['reference'])) {
            return ['ok' => false, 'http_status' => 401, 'status' => 'invalid_signature'];
        }

        $ref = (string) $parsed['reference'];
        if (str_starts_with($ref, 'td_ad_')) {
            return (new AdService())->settleBorderPayTopup($ref, $gw);
        }

        return $this->verifyAndSettle($ref, $gw);
    }

    /**
     * Memverifikasi pembayaran langsung ke gateway dan memperbarui order + ledger secara idempotent.
     *
     * @return array{ok: bool, http_status: int, status: string}
     */
    public function verifyAndSettle(string $reference, ?PaymentGatewayInterface $gateway = null): array
    {
        $paymentPreview = $this->payments->findByReference($reference);
        if ($paymentPreview === null) {
            return ['ok' => false, 'http_status' => 404, 'status' => 'payment_not_found'];
        }

        $gw = $gateway ?? PaymentGatewayFactory::make((string) $paymentPreview['gateway']);
        $verified = $gw->getPayment($reference);

        $deliverHours = $this->settings->int('deliver_deadline_hours', 24);

        $this->pdo->beginTransaction();
        try {
            $payment = $this->payments->findByReferenceForUpdate($reference);
            if ($payment === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'http_status' => 404, 'status' => 'payment_not_found'];
            }

            // Idempotency: jika sudah lunas, jangan buat ledger ganda
            if (($payment['status'] ?? '') === 'paid') {
                $this->pdo->commit();
                return ['ok' => true, 'http_status' => 200, 'status' => 'already_paid'];
            }

            $order = $this->orders->findByIdForUpdate((int) $payment['order_id']);
            if ($order === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'http_status' => 404, 'status' => 'order_not_found'];
            }

            if ($verified['status'] !== 'paid') {
                if (in_array($verified['status'], ['expired', 'failed'], true)) {
                    $this->payments->markStatus((int) $payment['id'], $verified['status'], $verified['raw']);
                }
                $this->pdo->commit();
                return ['ok' => true, 'http_status' => 200, 'status' => $verified['status']];
            }

            // Verifikasi kecocokan nominal rupiah bulat secara eksak terhadap tagihan payment atau total order
            $expectedAmounts = array_unique([
                (int) $payment['amount'],
                (int) ($payment['customer_pays'] ?? $payment['amount']),
                (int) $order['buyer_total_amount'],
            ]);
            if (!in_array((int) $verified['amount'], $expectedAmounts, true)) {
                $this->payments->markStatus((int) $payment['id'], 'mismatch', $verified['raw']);
                if (OrderService::canTransition((string) $order['status'], 'perlu_dicek')) {
                    $upd = $this->pdo->prepare('UPDATE orders SET status = \'perlu_dicek\', updated_at = NOW() WHERE id = :id');
                    $upd->execute(['id' => (int) $order['id']]);
                    $this->orders->addEvent(
                        (int) $order['id'],
                        (string) $order['status'],
                        'perlu_dicek',
                        null,
                        'system',
                        'Nominal pembayaran tidak cocok dengan pesanan',
                        ['expected' => (int) $payment['amount'], 'received' => (int) $verified['amount']]
                    );
                }
                $this->pdo->commit();
                (new NotificationService())->notifyAdmins(
                    'PERHATIAN: Nominal Pembayaran Tidak Cocok #' . (string) $order['order_code'],
                    'Pembayaran untuk pesanan #' . (string) $order['order_code'] . ' ditandai perlu_dicek karena nominal tidak cocok. Diharapkan: ' . \App\Core\Formatter::rupiah((int) $payment['amount']) . ', diterima: ' . \App\Core\Formatter::rupiah((int) $verified['amount']) . '.',
                    '/admin/rekonsiliasi'
                );
                return ['ok' => true, 'http_status' => 200, 'status' => 'amount_mismatch'];
            }

            if (!OrderService::canTransition((string) $order['status'], 'dibayar')) {
                $this->pdo->commit();
                return ['ok' => true, 'http_status' => 200, 'status' => 'order_not_payable'];
            }

            $this->payments->markPaid((int) $payment['id'], (string) ($verified['method'] ?? 'borderpay'), $verified['raw']);

            $updOrder = $this->pdo->prepare('
                UPDATE orders
                SET status = \'dibayar\',
                    paid_at = NOW(),
                    deliver_deadline_at = NOW() + (:deliver_hours || \' hours\')::interval,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $updOrder->execute([
                'id' => (int) $order['id'],
                'deliver_hours' => $deliverHours,
            ]);

            // Kurangi stok listing secara atomik (FOR UPDATE). Hanya ubah ke 'sold' jika stok habis (<= 0).
            $lockList = $this->pdo->prepare('SELECT id, stock, type FROM listings WHERE id = :id FOR UPDATE');
            $lockList->execute(['id' => (int) $order['listing_id']]);
            $lockedL = $lockList->fetch();
            if (is_array($lockedL)) {
                $ordQty = max(1, (int) ($order['quantity'] ?? 1));
                $newStock = max(0, (int) ($lockedL['stock'] ?? 1) - $ordQty);
                $newListStatus = $newStock <= 0 ? 'sold' : 'active';
                $updListing = $this->pdo->prepare('UPDATE listings SET stock = :st, status = :status, updated_at = NOW() WHERE id = :id AND status = \'active\'');
                $updListing->execute(['st' => $newStock, 'status' => $newListStatus, 'id' => (int) $order['listing_id']]);
            }

            $this->orders->addEvent(
                (int) $order['id'],
                (string) $order['status'],
                'dibayar',
                null,
                'system',
                'Pembayaran terverifikasi (' . ($verified['method'] ?? 'borderpay') . '), dana ditahan di rekening bersama'
            );

            $this->ledger->recordPaymentHeld((int) $order['id'], (int) $order['buyer_total_amount'], null);

            $this->pdo->commit();

            $code = (string) $order['order_code'];
            AnalyticsService::sendServerPurchase(
                $code,
                (int) $order['buyer_total_amount'],
                (string) ($verified['method'] ?? 'borderpay'),
                [[
                    'item_id' => 'L' . (int) $order['listing_id'],
                    'item_name' => mb_substr((string) ($order['listing_title'] ?? 'Item'), 0, 80),
                    'item_category' => (string) ($order['game_name'] ?? ''),
                    'price' => (int) $order['item_price'],
                    'quantity' => 1,
                ]],
                (int) $order['buyer_id'],
                'purchase'
            );

            $rupiahTotal = \App\Core\Formatter::rupiah((int) $order['buyer_total_amount']);
            $notifier = new NotificationService();
            $notifier->notifyAdmins(
                'Pembayaran Lunas #' . $code . ' (' . $rupiahTotal . ')',
                'Pembayaran pesanan #' . $code . ' sebesar ' . $rupiahTotal . ' via ' . (string) ($verified['method'] ?? 'borderpay') . ' telah terverifikasi dan dana masuk ke rekening bersama (escrow).',
                '/pesanan/' . rawurlencode($code)
            );
            $notifier->notify(
                (int) $order['buyer_id'],
                'Pembayaran Pesanan #' . $code . ' Diterima',
                'Pembayaran sebesar ' . $rupiahTotal . ' sudah kami terima dan ditahan di rekening bersama. Penjual diminta menyerahkan barang maksimal dalam ' . $deliverHours . ' jam.',
                '/pesanan/' . rawurlencode($code)
            );
            $notifier->notify(
                (int) $order['seller_id'],
                'Pembeli Sudah Bayar Pesanan #' . $code,
                'Pembayaran sebesar ' . $rupiahTotal . ' sudah ditahan di Titip Dulu. Segera serahkan barang beserta bukti maksimal dalam ' . $deliverHours . ' jam agar pesanan tidak dibatalkan otomatis.',
                '/pesanan/' . rawurlencode($code)
            );

            return ['ok' => true, 'http_status' => 200, 'status' => 'paid'];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Logger::error('Webhook verifyAndSettle error', ['reference' => $reference, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
}
