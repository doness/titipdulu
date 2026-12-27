<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Penyimpan status Circuit Breaker & active_primary untuk dual-DB PostgreSQL (Neon <-> Altare).
 * Menggunakan Valkey sebagai shared state lintas worker PHP-FPM, dengan fallback file JSON
 * atomic di storage/cache/db_health.json jika Valkey tidak aktif atau sedang gangguan.
 */
final class DbHealthStore
{
    public const STATUS_HEALTHY = 'healthy';
    public const STATUS_OPEN = 'open';
    public const STATUS_RECOVERING = 'recovering';

    private const VALKEY_STATE_KEY = 'td:db:health_state_v1';
    private const CACHE_FILE_NAME = 'db_health.json';

    /**
     * @return array{
     *   active_primary: string,
     *   last_switch_at: int,
     *   nodes: array<string, array{
     *     status: string,
     *     reason: string,
     *     last_error: string,
     *     opened_at: int,
     *     retry_after: int,
     *     last_ok_at: int,
     *     consecutive_failures: int
     *   }>
     * }
     */
    public static function getState(): array
    {
        $default = self::defaultState();

        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $raw = $vk->get(self::VALKEY_STATE_KEY);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return self::normalizeState($decoded, $default);
                }
            }
        }

        $file = self::stateFilePath();
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return self::normalizeState($decoded, $default);
                }
            }
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $state
     */
    public static function saveState(array $state): void
    {
        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $vk->set(self::VALKEY_STATE_KEY, $json, 86400 * 7);
        }

        $file = self::stateFilePath();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
            if (!@rename($tmp, $file)) {
                @file_put_contents($file, $json, LOCK_EX);
                @unlink($tmp);
            }
        }
    }

    public static function getActivePrimary(): string
    {
        $state = self::getState();
        $active = $state['active_primary'];
        if (in_array($active, Database::KNOWN_NODES, true)) {
            return $active;
        }
        return self::configuredPrimary();
    }

    public static function configuredPrimary(): string
    {
        $primary = strtolower(trim(Env::get('DATABASE_PRIMARY', Database::NODE_NEON)));
        return in_array($primary, Database::KNOWN_NODES, true) ? $primary : Database::NODE_NEON;
    }

    public static function setActivePrimary(string $node): void
    {
        if (!in_array($node, Database::KNOWN_NODES, true)) {
            return;
        }
        $state = self::getState();
        if ($state['active_primary'] !== $node) {
            $state['active_primary'] = $node;
            $state['last_switch_at'] = time();
            self::saveState($state);
        }
    }

    public static function markFailure(string $node, string $reason, string $errorMessage): void
    {
        if (!in_array($node, Database::KNOWN_NODES, true)) {
            return;
        }
        $now = time();
        $baseTtl = max(15, (int) Env::get('DATABASE_CIRCUIT_BREAKER_TTL', '60'));
        $ttl = $reason === 'quota' ? max(300, $baseTtl) : $baseTtl;

        $state = self::getState();
        $nodeState = $state['nodes'][$node] ?? self::defaultNodeState();
        $nodeState['status'] = self::STATUS_OPEN;
        $nodeState['reason'] = $reason;
        $nodeState['last_error'] = mb_substr($errorMessage, 0, 500);
        $nodeState['opened_at'] = $now;
        $nodeState['retry_after'] = $now + $ttl;
        $nodeState['consecutive_failures'] = (int) ($nodeState['consecutive_failures'] ?? 0) + 1;
        $state['nodes'][$node] = $nodeState;

        self::saveState($state);
    }

    public static function markRecovering(string $node): void
    {
        if (!in_array($node, Database::KNOWN_NODES, true)) {
            return;
        }
        $state = self::getState();
        $nodeState = $state['nodes'][$node] ?? self::defaultNodeState();
        $nodeState['status'] = self::STATUS_RECOVERING;
        $state['nodes'][$node] = $nodeState;
        self::saveState($state);
    }

    public static function markHealthy(string $node): void
    {
        if (!in_array($node, Database::KNOWN_NODES, true)) {
            return;
        }
        $state = self::getState();
        $state['nodes'][$node] = [
            'status' => self::STATUS_HEALTHY,
            'reason' => '',
            'last_error' => '',
            'opened_at' => 0,
            'retry_after' => 0,
            'last_ok_at' => time(),
            'consecutive_failures' => 0,
        ];
        self::saveState($state);
    }

    public static function resetAll(): void
    {
        $state = self::defaultState();
        self::saveState($state);
    }

    /**
     * Mengembalikan daftar urutan node untuk dicoba pada koneksi aplikasi.
     * Node berstatus open yang belum melewati retry_after akan dilewati agar request tidak lambat.
     *
     * @return list<string>
     */
    public static function orderedCandidates(): array
    {
        $configuredPrimary = self::configuredPrimary();
        $failoverFlag = strtolower(trim(Env::get('DATABASE_FAILOVER_ENABLED', '1')));
        $failoverEnabled = in_array($failoverFlag, ['1', 'true', 'yes', 'on'], true);

        if (!$failoverEnabled) {
            return Database::isNodeConfigured($configuredPrimary) ? [$configuredPrimary] : [];
        }

        $state = self::getState();
        $activePrimary = $state['active_primary'];
        $baseOrder = array_values(array_unique([$activePrimary, $configuredPrimary, ...Database::KNOWN_NODES]));
        $configured = array_values(array_filter($baseOrder, static fn(string $n): bool => Database::isNodeConfigured($n)));

        $now = time();
        $healthy = [];
        $halfOpen = [];
        $recovering = [];

        foreach ($configured as $node) {
            $ns = $state['nodes'][$node] ?? self::defaultNodeState();
            $status = $ns['status'] ?? self::STATUS_HEALTHY;
            if ($status === self::STATUS_HEALTHY) {
                $healthy[] = $node;
            } elseif ($status === self::STATUS_OPEN && $now >= (int) ($ns['retry_after'] ?? 0)) {
                $halfOpen[] = $node;
            } elseif ($status === self::STATUS_RECOVERING) {
                $recovering[] = $node;
            }
        }

        $candidates = array_merge($healthy, $halfOpen);
        // Hanya gunakan node yang sedang recovering jika tidak ada node lain yang siap melayani
        if ($candidates === [] && $recovering !== []) {
            $candidates = $recovering;
        }

        return $candidates;
    }

    public static function acquireLock(string $name, int $ttlSeconds = 120): bool
    {
        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            return $vk->setNx('td:lock:' . $name, (string) getmypid(), $ttlSeconds);
        }
        return true;
    }

    public static function releaseLock(string $name): void
    {
        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $vk->del('td:lock:' . $name);
        }
    }

    private static function stateFilePath(): string
    {
        return BASE_PATH . '/storage/cache/' . self::CACHE_FILE_NAME;
    }

    /**
     * @return array{
     *   status: string,
     *   reason: string,
     *   last_error: string,
     *   opened_at: int,
     *   retry_after: int,
     *   last_ok_at: int,
     *   consecutive_failures: int
     * }
     */
    private static function defaultNodeState(): array
    {
        return [
            'status' => self::STATUS_HEALTHY,
            'reason' => '',
            'last_error' => '',
            'opened_at' => 0,
            'retry_after' => 0,
            'last_ok_at' => 0,
            'consecutive_failures' => 0,
        ];
    }

    /**
     * @return array{
     *   active_primary: string,
     *   last_switch_at: int,
     *   nodes: array<string, array{
     *     status: string,
     *     reason: string,
     *     last_error: string,
     *     opened_at: int,
     *     retry_after: int,
     *     last_ok_at: int,
     *     consecutive_failures: int
     *   }>
     * }
     */
    private static function defaultState(): array
    {
        $nodes = [];
        foreach (Database::KNOWN_NODES as $node) {
            $nodes[$node] = self::defaultNodeState();
        }
        return [
            'active_primary' => self::configuredPrimary(),
            'last_switch_at' => 0,
            'nodes' => $nodes,
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array<string, mixed> $default
     * @return array{
     *   active_primary: string,
     *   last_switch_at: int,
     *   nodes: array<string, array{
     *     status: string,
     *     reason: string,
     *     last_error: string,
     *     opened_at: int,
     *     retry_after: int,
     *     last_ok_at: int,
     *     consecutive_failures: int
     *   }>
     * }
     */
    private static function normalizeState(array $raw, array $default): array
    {
        $active = (string) ($raw['active_primary'] ?? $default['active_primary']);
        if (!in_array($active, Database::KNOWN_NODES, true)) {
            $active = self::configuredPrimary();
        }
        $nodes = [];
        foreach (Database::KNOWN_NODES as $node) {
            $n = isset($raw['nodes'][$node]) && is_array($raw['nodes'][$node]) ? $raw['nodes'][$node] : [];
            $status = (string) ($n['status'] ?? self::STATUS_HEALTHY);
            if (!in_array($status, [self::STATUS_HEALTHY, self::STATUS_OPEN, self::STATUS_RECOVERING], true)) {
                $status = self::STATUS_HEALTHY;
            }
            $nodes[$node] = [
                'status' => $status,
                'reason' => (string) ($n['reason'] ?? ''),
                'last_error' => (string) ($n['last_error'] ?? ''),
                'opened_at' => (int) ($n['opened_at'] ?? 0),
                'retry_after' => (int) ($n['retry_after'] ?? 0),
                'last_ok_at' => (int) ($n['last_ok_at'] ?? 0),
                'consecutive_failures' => (int) ($n['consecutive_failures'] ?? 0),
            ];
        }

        return [
            'active_primary' => $active,
            'last_switch_at' => (int) ($raw['last_switch_at'] ?? 0),
            'nodes' => $nodes,
        ];
    }
}
