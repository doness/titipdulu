<?php

declare(strict_types=1);

/**
 * Script CLI Tanggap Darurat Keamanan Titip Dulu.
 *
 * Penggunaan:
 *   php scripts/security_lockdown.php --status
 *   php scripts/security_lockdown.php --freeze-withdrawals
 *   php scripts/security_lockdown.php --unfreeze-withdrawals
 *   php scripts/security_lockdown.php --purge-sessions
 *   php scripts/security_lockdown.php --freeze-withdrawals --purge-sessions
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Hanya dapat dijalankan lewat CLI.\n");
}

require_once dirname(__DIR__) . '/src/Core/Bootstrap.php';

use App\Core\Database;
use App\Services\SettingService;

$args = array_slice($argv, 1);
if ($args === [] || in_array('--help', $args, true)) {
    echo "Penggunaan:\n";
    echo "  php scripts/security_lockdown.php --status\n";
    echo "  php scripts/security_lockdown.php --freeze-withdrawals\n";
    echo "  php scripts/security_lockdown.php --unfreeze-withdrawals\n";
    echo "  php scripts/security_lockdown.php --purge-sessions\n";
    exit(0);
}

$pdo = Database::connection();

if (in_array('--freeze-withdrawals', $args, true)) {
    $pdo->exec("INSERT INTO settings (key, value, updated_at) VALUES ('withdrawals_frozen', '1', NOW()) ON CONFLICT (key) DO UPDATE SET value = '1', updated_at = NOW()");
    SettingService::clearCache();
    echo "[DARURAT] Seluruh pengajuan penarikan saldo DIBEKUKAN (withdrawals_frozen = 1).\n";
}

if (in_array('--unfreeze-withdrawals', $args, true)) {
    $pdo->exec("INSERT INTO settings (key, value, updated_at) VALUES ('withdrawals_frozen', '0', NOW()) ON CONFLICT (key) DO UPDATE SET value = '0', updated_at = NOW()");
    SettingService::clearCache();
    echo "[NORMAL] Pengajuan penarikan saldo dibuka kembali (withdrawals_frozen = 0).\n";
}

if (in_array('--purge-sessions', $args, true)) {
    $sessPath = session_save_path();
    if ($sessPath === '') {
        $sessPath = sys_get_temp_dir();
    }
    $count = 0;
    foreach (glob(rtrim($sessPath, '/\\') . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) {
        if (is_file($file) && @unlink($file)) {
            $count++;
        }
    }
    echo "[DARURAT] {$count} file sesi PHP dihapus dari {$sessPath}.\n";
}

if (in_array('--status', $args, true)) {
    $settings = new SettingService();
    $frozen = $settings->bool('withdrawals_frozen', false);
    $selfie = $settings->bool('kyc_require_selfie', true);
    $google = $settings->bool('auth_google_enabled', false);
    echo "Status Keamanan Titip Dulu:\n";
    echo "  withdrawals_frozen : " . ($frozen ? 'BEKU (DARURAT)' : 'NORMAL') . "\n";
    echo "  kyc_require_selfie : " . ($selfie ? 'WAJIB' : 'OPSIONAL') . "\n";
    echo "  auth_google_enabled: " . ($google ? 'AKTIF' : 'NONAKTIF') . "\n";
}
