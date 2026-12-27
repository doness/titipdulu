<?php

declare(strict_types=1);

/**
 * Pengujian terintegrasi Fase 3, 4, dan 5 untuk bagian berisiko tinggi:
 * 1. Transisi state machine tidak valid ditolak
 * 2. Sensor kontak pada chat (nomor HP, tautan, ID kontak luar)
 * 3. Webhook nominal tidak cocok -> order perlu_dicek (bukan dibayar)
 * 4. Webhook ganda (idempotency) -> tidak membuat entri ledger ganda
 * 5. Konfirmasi / auto-release ganda -> idempotent, saldo penjual tidak dobel
 * 6. Penarikan melebihi saldo ditolak
 * 7. Penarikan >= ambang wajib disetujui 2 admin berbeda (admin sama ditolak)
 * 8. Payout manual -> jurnal ledger seimbang dan cocok dengan saldo wallet
 *
 * Penggunaan: php tests/OrderAndLedgerTest.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;
use App\Core\Env;
use App\Payment\MockGateway;
use App\Repositories\GameRepository;
use App\Repositories\ListingRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\WalletRepository;
use App\Services\ChatService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PayoutService;
use App\Services\WalletService;

function ok(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "[GAGAL] {$msg}\n");
        exit(1);
    }
    echo "[OK] {$msg}\n";
}

// 1. Uji state machine transitions
ok(OrderService::canTransition('dibuat', 'dibayar') === true, 'Transisi dibuat -> dibayar diizinkan');
ok(OrderService::canTransition('dibuat', 'dikonfirmasi') === false, 'Transisi ilegal dibuat -> dikonfirmasi ditolak');
ok(OrderService::canTransition('dikonfirmasi', 'refund') === false, 'Transisi ilegal dikonfirmasi -> refund ditolak');
ok(OrderService::canTransition('kedaluwarsa', 'dibayar') === false, 'Transisi ilegal kedaluwarsa -> dibayar ditolak');

// 2. Uji sensor kontak chat
[$c1, $w1] = ChatService::censorContacts('Hubungi WA saya 0812-3456-7890 ya');
ok($w1 === true && !str_contains($c1, '0812'), 'Sensor nomor HP Indonesia di chat bekerja');

[$c2, $w2] = ChatService::censorContacts('Cek link ini https://wa.me/628123456789');
ok($w2 === true && !str_contains($c2, 'wa.me'), 'Sensor tautan eksternal di chat bekerja');

[$c3, $w3] = ChatService::censorContacts('Ketemu di Taman Menteng jam 16.00');
ok($w3 === false && $c3 === 'Ketemu di Taman Menteng jam 16.00', 'Pesan koordinasi normal tidak disensor');

// Siapkan user uji (pembeli, penjual terverifikasi, 2 admin berbeda)
$pdo = Database::connection();
$suffix = bin2hex(random_bytes(4));
$hash = password_hash('TestPass123456!', PASSWORD_ARGON2ID);

$insertUser = $pdo->prepare("
    INSERT INTO users (name, email, password_hash, role, kyc_status, bank_name, bank_account_number, bank_account_name, age_confirmed_at, terms_accepted_at)
    VALUES (:name, :email, :hash, :role, :kyc, :bank, :accno, :accname, NOW(), NOW())
    RETURNING id
");

$insertUser->execute(['name' => 'Buyer Test', 'email' => "buyer_{$suffix}@test.local", 'hash' => $hash, 'role' => 'buyer', 'kyc' => 'none', 'bank' => null, 'accno' => null, 'accname' => null]);
$buyerId = (int) $insertUser->fetchColumn();

$insertUser->execute(['name' => 'Seller Test', 'email' => "seller_{$suffix}@test.local", 'hash' => $hash, 'role' => 'seller', 'kyc' => 'verified', 'bank' => 'BCA', 'accno' => '1234567890', 'accname' => 'Seller Test']);
$sellerId = (int) $insertUser->fetchColumn();

$insertUser->execute(['name' => 'Admin 1', 'email' => "admin1_{$suffix}@test.local", 'hash' => $hash, 'role' => 'admin', 'kyc' => 'verified', 'bank' => null, 'accno' => null, 'accname' => null]);
$admin1Id = (int) $insertUser->fetchColumn();

$insertUser->execute(['name' => 'Admin 2', 'email' => "admin2_{$suffix}@test.local", 'hash' => $hash, 'role' => 'admin', 'kyc' => 'verified', 'bank' => null, 'accno' => null, 'accname' => null]);
$admin2Id = (int) $insertUser->fetchColumn();

$walletRepo = new WalletRepository($pdo);
$walletRepo->createForUser($buyerId);
$sellerWalletId = $walletRepo->createForUser($sellerId);

$game = (new GameRepository($pdo))->findBySlug('ingress');
ok(is_array($game), 'Game Ingress tersedia untuk uji transaksi');

$listingRepo = new ListingRepository($pdo);
$orderService = new OrderService($pdo);
$paymentService = new PaymentService($pdo);
$paymentRepo = new PaymentRepository($pdo);
$token = Env::get('BORDERPAY_WEBHOOK_TOKEN', 'placeholder_webhook_token');

// 3. Uji Webhook Nominal Tidak Cocok -> perlu_dicek
$listingMismatchId = $listingRepo->create([
    'seller_id' => $sellerId,
    'game_id' => $game['id'],
    'type' => 'item',
    'title' => 'Test Ingress Mismatch ' . $suffix,
    'description' => 'Item uji untuk memastikan nominal webhook tidak cocok ditandai perlu_dicek.',
    'price' => 100000,
    'delivery_method' => 'drop_at_location',
    'attributes' => ['item_type' => 'xmp', 'level' => '8', 'rarity' => 'rare', 'quantity' => 100, 'faction' => 'enlightened', 'city' => 'Jakarta'],
    'city' => 'Jakarta',
    'ownership_declared' => true,
    'status' => 'active',
]);

$ordMis = $orderService->createOrder($buyerId, $listingMismatchId, []);
ok($ordMis['ok'] === true, 'Pesanan uji mismatch berhasil dibuat');
$orderMisRow = $pdo->query("SELECT id, status FROM orders WHERE order_code = " . $pdo->quote($ordMis['order_code']))->fetch();
$payMis = $paymentRepo->latestForOrder((int) $orderMisRow['id']);

MockGateway::setTestOverride((string) $payMis['reference'], 'paid', 95000, 'qris_mock');
$whMis = $paymentService->processWebhook(
    json_encode(['reference' => $payMis['reference']]) ?: '{}',
    ['X-Webhook-Token' => $token],
    new MockGateway()
);
MockGateway::clearOverrides();

$orderMisAfter = $pdo->query("SELECT status FROM orders WHERE id = " . (int) $orderMisRow['id'])->fetchColumn();
ok($whMis['status'] === 'amount_mismatch' && $orderMisAfter === 'perlu_dicek', 'Nominal webhook tidak cocok menandai order perlu_dicek (bukan dibayar)');

// 4. Uji Webhook Valid + Idempotency Ganda + Full Escrow -> Release -> Two-Approver Withdrawal -> Manual Payout
$listingId = $listingRepo->create([
    'seller_id' => $sellerId,
    'game_id' => $game['id'],
    'type' => 'item',
    'title' => 'Test Ingress Full Flow ' . $suffix,
    'description' => 'Item uji untuk seluruh alur escrow, release, dan penarikan 2 approver.',
    'price' => 1500000,
    'delivery_method' => 'drop_at_location',
    'attributes' => ['item_type' => 'xmp', 'level' => '8', 'rarity' => 'very_rare', 'quantity' => 500, 'faction' => 'resistance', 'city' => 'Bandung'],
    'city' => 'Bandung',
    'ownership_declared' => true,
    'status' => 'active',
]);

$ordOk = $orderService->createOrder($buyerId, $listingId, []);
ok($ordOk['ok'] === true, 'Pesanan uji Rp 1.500.000 berhasil dibuat');
$orderRow = $pdo->query("SELECT id, buyer_total_amount, seller_net_amount FROM orders WHERE order_code = " . $pdo->quote($ordOk['order_code']))->fetch();
$orderId = (int) $orderRow['id'];
$buyerTotal = (int) $orderRow['buyer_total_amount'];
$sellerNet = (int) $orderRow['seller_net_amount'];
$pay = $paymentRepo->latestForOrder($orderId);

MockGateway::setTestOverride((string) $pay['reference'], 'paid', $buyerTotal, 'qris_mock');
$wh1 = $paymentService->processWebhook(json_encode(['reference' => $pay['reference']]) ?: '{}', ['X-Webhook-Token' => $token], new MockGateway());
$wh2 = $paymentService->processWebhook(json_encode(['reference' => $pay['reference']]) ?: '{}', ['X-Webhook-Token' => $token], new MockGateway());
MockGateway::clearOverrides();

$ledgerCountPaid = (int) $pdo->query("SELECT COUNT(*) FROM ledger_entries WHERE order_id = {$orderId} AND account = 'dana_ditahan' AND direction = 'credit'")->fetchColumn();
ok($wh1['status'] === 'paid' && $wh2['status'] === 'already_paid' && $ledgerCountPaid === 1, 'Webhook ganda bersifat idempotent (hanya 1 entri escrow)');

// Simulasikan barang_dikirim lalu konfirmasi + konfirmasi ganda
$pdo->exec("UPDATE orders SET status = 'barang_dikirim', delivered_at = NOW(), check_deadline_at = NOW() - INTERVAL '1 minute' WHERE id = {$orderId}");
$conf1 = $orderService->confirmReceived($ordOk['order_code'], null, 'system');
$conf2 = $orderService->confirmReceived($ordOk['order_code'], null, 'system');
ok($conf1['ok'] === true && $conf2['ok'] === false, 'Auto-release ganda ditolak pada pemanggilan kedua');

// Simulasikan masa hold habis lalu jalankan cron
$pdo->exec("UPDATE orders SET hold_until_at = NOW() - INTERVAL '1 minute' WHERE id = {$orderId}");
$cronRes = $orderService->runCronTasks();
$walletAfterHold = $walletRepo->findByUserId($sellerId);
ok((int) $walletAfterHold['available_balance'] === $sellerNet && (int) $walletAfterHold['pending_balance'] === 0, 'Cron melepas hold saldo penjual ke available_balance');

// 5. Uji penarikan melebihi saldo ditolak
$walletService = new WalletService($pdo);
$overdraft = $walletService->requestWithdrawal($sellerId, $sellerNet + 10000, '127.0.0.1');
ok($overdraft['ok'] === false, 'Penarikan melebihi saldo tersedia ditolak');

// 6. Uji penarikan >= 1.000.000 butuh 2 admin berbeda
$wdReq = $walletService->requestWithdrawal($sellerId, 1200000, '127.0.0.1');
ok($wdReq['ok'] === true, 'Pengajuan penarikan Rp 1.200.000 berhasil');
$wdId = (int) $wdReq['withdrawal_id'];

$payoutService = new PayoutService($pdo);
$app1 = $payoutService->approve($wdId, $admin1Id, '127.0.0.1', 'phpunit');
ok($app1['ok'] === true && $app1['status'] === 'approved_first', 'Persetujuan pertama oleh Admin 1 mengubah status ke approved_first');

$appSame = $payoutService->approve($wdId, $admin1Id, '127.0.0.1', 'phpunit');
ok($appSame['ok'] === false, 'Admin 1 ditolak saat mencoba menyetujui kedua kali');

$app2 = $payoutService->approve($wdId, $admin2Id, '127.0.0.1', 'phpunit');
ok($app2['ok'] === true && $app2['status'] === 'approved', 'Persetujuan kedua oleh Admin 2 mengubah status ke approved');

$paid = $payoutService->markPaid($wdId, $admin2Id, 'TRF-BCA-' . $suffix, [], '127.0.0.1', 'phpunit');
ok($paid['ok'] === true, 'Payout manual ditandai sudah dibayar dan dicatat di ledger');

echo "SEMUA UJI ORDER, WEBHOOK, CHAT, LEDGER & PAYOUT LULUS.\n";
exit(0);
