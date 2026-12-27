<?php

declare(strict_types=1);

/**
 * Automated Security Penetration Test Suite untuk Titip Dulu:
 * 1. Enkripsi at-rest file KYC (libsodium): file di disk tidak mengandung header PDF/PNG/JPG mentah & dekripsi byte-for-byte identik.
 * 2. Anti Open Redirect pada CsrfMiddleware::safeReferer().
 * 3. Filter data sensitif pada Session::flashOldInput() (nik, password, smtp_password, totp_code tidak boleh masuk session).
 * 4. Emergency Withdrawal Freeze (withdrawals_frozen = 1 wajib menolak pengajuan penarikan).
 */

require_once dirname(__DIR__) . '/src/Core/Bootstrap.php';

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;
use App\Services\SettingService;
use App\Services\WalletService;

$failures = 0;
function assertTrue(bool $cond, string $label, int &$failures): void
{
    if ($cond) {
        echo "[PASS] {$label}\n";
    } else {
        echo "[FAIL] {$label}\n";
        $failures++;
    }
}

// 1. Uji enkripsi at-rest dokumen KYC (simulasi PDF + header %PDF-1.7)
$fakePdf = "%PDF-1.7\n1 0 obj\n<< /Type /Catalog >>\nendobj\nNIK-SECRET-3201010101010001";
$enc = Crypto::encrypt("application/pdf\0" . $fakePdf);
assertTrue(!str_contains($enc, '%PDF-1.7'), 'Ciphertext KYC tidak mengandung header %PDF mentah', $failures);
assertTrue(!str_contains($enc, '3201010101010001'), 'Ciphertext KYC tidak mengandung data sensitif mentah', $failures);

$dec = Crypto::decrypt($enc);
$sep = strpos($dec, "\0");
$decMime = $sep !== false ? substr($dec, 0, $sep) : '';
$decBytes = $sep !== false ? substr($dec, $sep + 1) : '';
assertTrue($decMime === 'application/pdf' && $decBytes === $fakePdf, 'Dekripsi dokumen KYC mengembalikan MIME & isi byte-for-byte identik', $failures);

// 2. Uji anti Open Redirect di CsrfMiddleware::safeReferer()
$_SERVER['HTTP_HOST'] = 'titipdulu.com';
assertTrue(CsrfMiddleware::safeReferer('https://evil.com/phish') === '/', 'CsrfMiddleware memblokir external domain Open Redirect', $failures);
assertTrue(CsrfMiddleware::safeReferer('//evil.com/phish') === '/', 'CsrfMiddleware memblokir protocol-relative //evil.com Open Redirect', $failures);
assertTrue(CsrfMiddleware::safeReferer('https://titipdulu.com/akun/kyc?tab=1') === '/akun/kyc?tab=1', 'CsrfMiddleware mengizinkan same-origin referer', $failures);
assertTrue(CsrfMiddleware::safeReferer('/dompet') === '/dompet', 'CsrfMiddleware mengizinkan relative internal path', $failures);

// 3. Uji filter field sensitif pada Session::flashOldInput()
$_SESSION = [];
Session::flashOldInput([
    'full_name' => 'Budi Santoso',
    'nik' => '3201010101010001',
    'password' => 'rahasia123',
    'new_password' => 'rahasia456',
    'smtp_password' => 'smtppass',
    'totp_code' => '123456',
    'credentials' => 'user:pass',
    '_csrf' => 'token123',
]);
$old = $_SESSION['_old'] ?? [];
assertTrue(($old['full_name'] ?? '') === 'Budi Santoso', 'Session::flashOldInput mempertahankan field non-sensitif', $failures);
assertTrue(!isset($old['nik'], $old['password'], $old['new_password'], $old['smtp_password'], $old['totp_code'], $old['credentials'], $old['_csrf']), 'Session::flashOldInput menghapus seluruh field sensitif', $failures);

// 4. Uji Emergency Withdrawal Freeze (withdrawals_frozen = 1)
$pdo = Database::connection();
$origVal = (new SettingService())->string('withdrawals_frozen', '0');
$pdo->exec("INSERT INTO settings (key, value, updated_at) VALUES ('withdrawals_frozen', '1', NOW()) ON CONFLICT (key) DO UPDATE SET value = '1', updated_at = NOW()");
SettingService::clearCache();

$res = (new WalletService())->requestWithdrawal(1, 100000, '127.0.0.1');
assertTrue($res['ok'] === false && str_contains((string) ($res['error'] ?? ''), 'dibekukan'), 'Emergency withdrawal freeze menolak pengajuan penarikan', $failures);

// Kembalikan status semula
$stmtRestore = $pdo->prepare("UPDATE settings SET value = :v, updated_at = NOW() WHERE key = 'withdrawals_frozen'");
$stmtRestore->execute(['v' => $origVal]);
SettingService::clearCache();

if ($failures > 0) {
    fwrite(STDERR, "\nSECURITY TEST GAGAL: {$failures} pengujian gagal.\n");
    exit(1);
}

echo "\nSEMUA PENGUJIAN PENETRASI KEAMANAN LULUS!\n";
