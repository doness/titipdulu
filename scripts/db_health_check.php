<?php

declare(strict_types=1);

/**
 * CLI diagnostik koneksi dual-DB PostgreSQL (Neon & Altare) dan Valkey TLS.
 *
 * Penggunaan:
 *   php scripts/db_health_check.php
 *   php scripts/db_health_check.php --reset   (reset state circuit breaker)
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;
use App\Core\DbHealthStore;
use App\Core\ValkeyClient;

$args = $argv ?? [];
if (in_array('--reset', $args, true)) {
    DbHealthStore::resetAll();
    echo "[OK] Circuit breaker direset.\n";
}

echo "=== Titip Dulu DB & Valkey Health Check ===\n";
echo "Waktu      : " . date('Y-m-d H:i:s P') . "\n";
echo "PHP        : " . PHP_VERSION . "\n";
echo "pdo_pgsql  : " . (extension_loaded('pdo_pgsql') ? 'ADA' : 'TIDAK ADA') . "\n";
echo "ext-redis  : " . (extension_loaded('redis') ? 'ADA' : 'TIDAK ADA (fallback resp2-socket)') . "\n";
echo "Active DB  : " . DbHealthStore::getActivePrimary() . " (configured primary: " . DbHealthStore::configuredPrimary() . ")\n\n";

$valkey = ValkeyClient::instance()->probe();
echo sprintf(
    "[VALKEY] %s | driver=%s | host=%s:%d | tls=%s | cert=%s | latency=%.2fms%s\n",
    $valkey['ok'] ? 'OK' : 'FAIL',
    $valkey['driver'],
    $valkey['host'] !== '' ? $valkey['host'] : '-',
    $valkey['port'],
    $valkey['tls'] ? 'yes' : 'no',
    $valkey['ca_cert_exists'] ? 'found' : 'missing',
    $valkey['latency_ms'],
    !empty($valkey['error']) ? ' | err=' . $valkey['error'] : ''
);

$state = DbHealthStore::getState();
$healthyCount = 0;

foreach (Database::KNOWN_NODES as $node) {
    $direct = ($node === Database::NODE_ALTARE);
    $probe = Database::probeNode($node, $direct);
    $cb = $state['nodes'][$node] ?? ['status' => 'unknown', 'retry_after' => 0, 'reason' => ''];
    $retryInfo = ($cb['status'] === DbHealthStore::STATUS_OPEN && (int) $cb['retry_after'] > time())
        ? ' (retry in ' . ((int) $cb['retry_after'] - time()) . 's)'
        : '';

    if ($probe['ok']) {
        $healthyCount++;
    }

    echo sprintf(
        "[DB:%s] %s | cb=%s%s | configured=%s | cert=%s | latency=%.2fms%s\n",
        strtoupper($node),
        $probe['ok'] ? 'OK' : 'FAIL',
        $cb['status'],
        $retryInfo,
        $probe['configured'] ? 'yes' : 'no',
        !empty($probe['sslrootcert']) ? (!empty($probe['sslrootcert_exists']) ? 'found' : 'missing') : 'n/a',
        $probe['latency_ms'],
        !empty($probe['error']) ? ' | reason=' . ($probe['reason'] ?? '-') . ' | err=' . $probe['error'] : ''
    );
}

echo "\nRingkasan: {$healthyCount}/" . count(Database::KNOWN_NODES) . " node PostgreSQL sehat.\n";
exit($healthyCount > 0 ? 0 : 1);
