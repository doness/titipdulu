<?php

declare(strict_types=1);

/**
 * Script CLI untuk membuat akun admin awal beserta secret 2FA (TOTP).
 *
 * Penggunaan:
 *   php scripts/seed_admin.php admin@titipdulu.com "Nama Admin" "KataSandiKuat123"
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Totp;

if ($argc < 4) {
    fwrite(STDERR, "Penggunaan: php scripts/seed_admin.php <email> <nama> <password>\n");
    exit(1);
}

$email = strtolower(trim($argv[1]));
$name = trim($argv[2]);
$password = $argv[3];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Email tidak valid.\n");
    exit(1);
}
if (strlen($password) < 12) {
    fwrite(STDERR, "Kata sandi admin minimal 12 karakter.\n");
    exit(1);
}

$pdo = Database::directConnection();

$stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
$stmt->execute(['email' => $email]);
if ($stmt->fetchColumn() !== false) {
    fwrite(STDERR, "Akun dengan email {$email} sudah ada.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_ARGON2ID, [
    'memory_cost' => 65536,
    'time_cost' => 4,
    'threads' => 1,
]);

$totpSecret = Totp::generateSecret();
$encryptedTotp = Crypto::encrypt($totpSecret);

$pdo->beginTransaction();
try {
    $insert = $pdo->prepare('
        INSERT INTO users (
            name, email, password_hash, role, kyc_status,
            totp_secret, totp_enabled, age_confirmed_at, terms_accepted_at
        ) VALUES (
            :name, :email, :password_hash, \'admin\', \'verified\',
            :totp_secret, TRUE, NOW(), NOW()
        )
        RETURNING id
    ');
    $insert->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $hash,
        'totp_secret' => $encryptedTotp,
    ]);
    $adminId = (int) $insert->fetchColumn();

    $walletStmt = $pdo->prepare('
        INSERT INTO wallets (user_id, available_balance, pending_balance)
        VALUES (:user_id, 0, 0)
        ON CONFLICT (user_id) DO NOTHING
    ');
    $walletStmt->execute(['user_id' => $adminId]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Gagal membuat admin: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Akun admin berhasil dibuat (ID: {$adminId}).\n";
echo "Simpan secret TOTP 2FA ini di aplikasi autentikator kamu (hanya tampil sekali):\n";
echo "Secret: {$totpSecret}\n";
echo "URI   : " . Totp::provisioningUri($totpSecret, $email) . "\n";
