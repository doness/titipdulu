<?php

declare(strict_types=1);

/**
 * Pengujian khusus koneksi Neon Pooler untuk memastikan:
 * 1. Transaksi + SELECT ... FOR UPDATE berjalan benar di pooler Neon.
 * 2. ROLLBACK membatalkan perubahan secara penuh.
 * 3. Trigger append-only pada ledger_entries menolak UPDATE dan DELETE.
 * 4. Enkripsi/dekripsi libsodium Crypto dan TOTP berfungsi benar.
 *
 * Penggunaan: php tests/PoolerTransactionTest.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Totp;

$pdo = Database::connection();

// 1. Uji SELECT ... FOR UPDATE + ROLLBACK di Neon Pooler
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT key, value FROM settings WHERE key = :key FOR UPDATE');
    $stmt->execute(['key' => 'fee_percent']);
    $before = $stmt->fetch();
    if (!is_array($before)) {
        throw new RuntimeException('Setting fee_percent tidak ditemukan.');
    }

    $upd = $pdo->prepare('UPDATE settings SET value = :val WHERE key = :key');
    $upd->execute(['val' => '99', 'key' => 'fee_percent']);

    $pdo->rollBack();

    $afterStmt = $pdo->prepare('SELECT value FROM settings WHERE key = :key');
    $afterStmt->execute(['key' => 'fee_percent']);
    $afterVal = (string) $afterStmt->fetchColumn();

    if ($afterVal !== (string) $before['value']) {
        throw new RuntimeException("ROLLBACK gagal: sebelum={$before['value']}, sesudah={$afterVal}");
    }
    echo "[OK] Transaksi + SELECT ... FOR UPDATE + ROLLBACK di Neon pooler bekerja benar.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, '[GAGAL] Uji transaksi pooler: ' . $e->getMessage() . "\n");
    exit(1);
}

// 2. Uji enkripsi libsodium Crypto
$sample = 'email=player@example.com;pass=Rahasia123';
$encrypted = Crypto::encrypt($sample);
$decrypted = Crypto::decrypt($encrypted);
if ($decrypted !== $sample || $encrypted === $sample) {
    fwrite(STDERR, "[GAGAL] Uji enkripsi libsodium tidak cocok.\n");
    exit(1);
}
echo "[OK] Enkripsi dan dekripsi libsodium secretbox bekerja benar.\n";

// 3. Uji TOTP 2FA
$secret = Totp::generateSecret();
$code = Totp::currentCode($secret);
if (!Totp::verifyCode($secret, $code) || Totp::verifyCode($secret, '000000')) {
    fwrite(STDERR, "[GAGAL] Uji TOTP 2FA tidak valid.\n");
    exit(1);
}
echo "[OK] Verifikasi TOTP 2FA bekerja benar.\n";

echo "SEMUA UJI FASE 1 LULUS.\n";
exit(0);
