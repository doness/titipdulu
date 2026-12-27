<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Manajer koneksi dual-database PostgreSQL (Neon <-> Altare) dengan:
 * - Failover otomatis saat kuota habis / koneksi gagal
 * - Circuit breaker terkoordinasi melalui DbHealthStore (Valkey + file fallback)
 * - Dukungan sslrootcert (relatif ke BASE_PATH) untuk sertifikat self-signed Altare
 * - DatabaseUnavailableException agar entry point menampilkan maintenance HTTP 503
 */
final class Database
{
    public const NODE_NEON = 'neon';
    public const NODE_ALTARE = 'altare';
    /** @var list<string> */
    public const KNOWN_NODES = [self::NODE_NEON, self::NODE_ALTARE];

    private static ?PDO $appPdo = null;
    private static ?string $appNode = null;
    private static ?PDO $directPdo = null;
    private static ?string $directNode = null;

    /**
     * Koneksi utama aplikasi (boleh memakai Neon pooler atau failover ke Altare).
     */
    public static function connection(): PDO
    {
        if (self::$appPdo === null) {
            [$pdo, $node] = self::connectWithFailover(false);
            self::$appPdo = $pdo;
            self::$appNode = $node;
        }

        return self::$appPdo;
    }

    /**
     * Koneksi langsung (non-pooler) untuk migrasi dan DDL, dengan dukungan failover.
     */
    public static function directConnection(): PDO
    {
        if (self::$directPdo === null) {
            [$pdo, $node] = self::connectWithFailover(true);
            self::$directPdo = $pdo;
            self::$directNode = $node;
        }

        return self::$directPdo;
    }

    /**
     * Koneksi langsung ke node spesifik tanpa failover (dipakai health check & sync script).
     */
    public static function connectionForNode(string $node, bool $direct = false): PDO
    {
        $url = self::buildNodeUrl($node, $direct);
        if ($url === '') {
            throw new RuntimeException("Koneksi database node '{$node}' belum dikonfigurasi di .env");
        }

        $options = self::nodeConnectOptions($node);
        try {
            return self::connectFromUrl($url, $options);
        } catch (DatabaseUnavailableException $e) {
            throw new DatabaseUnavailableException($e->getMessage(), $node, $e->reason, $e->getCode(), $e);
        } catch (PDOException $e) {
            if (DatabaseUnavailableException::isUnavailableThrowable($e)) {
                $reason = DatabaseUnavailableException::classifyReason($e);
                throw new DatabaseUnavailableException($e->getMessage(), $node, $reason, 0, $e);
            }
            throw $e;
        }
    }

    /**
     * Memeriksa status koneksi satu node dengan SELECT 1 tanpa mengubah koneksi global.
     *
     * @return array{ok: bool, node: string, latency_ms: float, configured: bool, reason?: string, error?: string, sslrootcert?: string, sslrootcert_exists?: bool}
     */
    public static function probeNode(string $node, bool $direct = false): array
    {
        $opts = self::nodeConnectOptions($node);
        $certPath = (string) ($opts['sslrootcert'] ?? '');
        $certExists = $certPath !== '' ? is_file($certPath) : false;

        if (!self::isNodeConfigured($node)) {
            return [
                'ok' => false,
                'node' => $node,
                'latency_ms' => 0.0,
                'configured' => false,
                'reason' => 'not_configured',
                'error' => "Node '{$node}' belum dikonfigurasi di .env.",
                'sslrootcert' => $certPath,
                'sslrootcert_exists' => $certExists,
            ];
        }

        $start = microtime(true);
        try {
            $pdo = self::connectionForNode($node, $direct);
            $val = $pdo->query('SELECT 1')->fetchColumn();
            $latency = round((microtime(true) - $start) * 1000, 2);
            if ((string) $val !== '1') {
                return [
                    'ok' => false,
                    'node' => $node,
                    'latency_ms' => $latency,
                    'configured' => true,
                    'reason' => 'unexpected_probe',
                    'error' => 'SELECT 1 mengembalikan nilai tidak terduga.',
                    'sslrootcert' => $certPath,
                    'sslrootcert_exists' => $certExists,
                ];
            }

            return [
                'ok' => true,
                'node' => $node,
                'latency_ms' => $latency,
                'configured' => true,
                'sslrootcert' => $certPath,
                'sslrootcert_exists' => $certExists,
            ];
        } catch (Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 2);
            return [
                'ok' => false,
                'node' => $node,
                'latency_ms' => $latency,
                'configured' => true,
                'reason' => DatabaseUnavailableException::classifyReason($e),
                'error' => $e->getMessage(),
                'sslrootcert' => $certPath,
                'sslrootcert_exists' => $certExists,
            ];
        }
    }

    public static function activeNode(): ?string
    {
        return self::$appNode ?? self::$directNode;
    }

    public static function isNodeConfigured(string $node): bool
    {
        return self::buildNodeUrl($node, false) !== '' || self::buildNodeUrl($node, true) !== '';
    }

    public static function resetConnections(): void
    {
        self::$appPdo = null;
        self::$appNode = null;
        self::$directPdo = null;
        self::$directNode = null;
    }

    /**
     * @param array{sslrootcert?: string, connect_timeout?: int} $options
     */
    public static function connectFromUrl(string $url, array $options = []): PDO
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            throw new RuntimeException('Format URL database PostgreSQL tidak valid.');
        }

        $host = (string) $parts['host'];
        $port = $parts['port'] ?? 5432;
        $dbName = ltrim((string) ($parts['path'] ?? ''), '/');
        $user = isset($parts['user']) ? urldecode((string) $parts['user']) : '';
        $pass = isset($parts['pass']) ? urldecode((string) $parts['pass']) : '';

        $queryParams = [];
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
        }

        // Wajib sslmode=require minimal untuk koneksi Neon & Altare PostgreSQL
        $sslMode = isset($queryParams['sslmode']) && is_string($queryParams['sslmode']) && $queryParams['sslmode'] !== ''
            ? $queryParams['sslmode']
            : 'require';

        $timeout = isset($options['connect_timeout'])
            ? (int) $options['connect_timeout']
            : (int) Env::get('DATABASE_CONNECT_TIMEOUT', '3');
        $timeout = max(1, min(30, $timeout));

        $dsnParts = [
            "host={$host}",
            "port={$port}",
            "dbname={$dbName}",
            "sslmode={$sslMode}",
            "connect_timeout={$timeout}",
        ];

        $sslRootCert = '';
        if (!empty($options['sslrootcert']) && is_string($options['sslrootcert'])) {
            $sslRootCert = self::resolvePath($options['sslrootcert']);
        } elseif (!empty($queryParams['sslrootcert']) && is_string($queryParams['sslrootcert'])) {
            $sslRootCert = self::resolvePath($queryParams['sslrootcert']);
        }

        if ($sslRootCert !== '' && is_file($sslRootCert)) {
            $dsnParts[] = "sslrootcert={$sslRootCert}";
        }

        $dsn = 'pgsql:' . implode(';', $dsnParts);
        $isPooler = str_contains($host, '-pooler');

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => $timeout,
                // PgBouncer transaction pooler di Neon tidak selalu mendukung DEALLOCATE native stmt di dalam transaksi.
                PDO::ATTR_EMULATE_PREPARES => $isPooler,
            ]);

            $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");

            return $pdo;
        } catch (PDOException $e) {
            if (DatabaseUnavailableException::isUnavailableThrowable($e)) {
                $reason = DatabaseUnavailableException::classifyReason($e);
                throw new DatabaseUnavailableException($e->getMessage(), $host, $reason, 0, $e);
            }
            throw $e;
        }
    }

    /**
     * @return array{0: PDO, 1: string}
     */
    private static function connectWithFailover(bool $direct): array
    {
        $candidates = DbHealthStore::orderedCandidates();
        if ($candidates === []) {
            throw new DatabaseUnavailableException(
                'Seluruh node database PostgreSQL sedang tidak tersedia atau belum dikonfigurasi.',
                'all',
                'unavailable'
            );
        }

        $previousActive = DbHealthStore::getActivePrimary();
        $errors = [];

        foreach ($candidates as $node) {
            try {
                $pdo = self::connectionForNode($node, $direct);

                // Jika berpindah dari node aktif sebelumnya, catat failover dan arahkan request berikutnya ke node sehat
                if ($node !== $previousActive) {
                    Logger::warning('Database failover activated', [
                        'from' => $previousActive,
                        'to' => $node,
                        'mode' => $direct ? 'direct' : 'app',
                    ]);
                    DbHealthStore::setActivePrimary($node);
                    DbHealthStore::markHealthy($node);
                } else {
                    $state = DbHealthStore::getState();
                    $nodeStatus = $state['nodes'][$node]['status'] ?? DbHealthStore::STATUS_HEALTHY;
                    if ($nodeStatus === DbHealthStore::STATUS_OPEN) {
                        // Hanya pulihkan otomatis bila node ini memang satu-satunya yang berhasil dijangkau
                        DbHealthStore::markHealthy($node);
                    }
                }

                return [$pdo, $node];
            } catch (Throwable $e) {
                $reason = DatabaseUnavailableException::classifyReason($e);
                $errors[$node] = "[{$node}:{$reason}] " . $e->getMessage();

                if (DatabaseUnavailableException::isUnavailableThrowable($e)) {
                    DbHealthStore::markFailure($node, $reason, $e->getMessage());
                    Logger::warning('Database node unavailable', [
                        'node' => $node,
                        'reason' => $reason,
                        'message' => $e->getMessage(),
                    ]);
                    continue;
                }

                throw $e;
            }
        }

        $combinedReason = str_contains(strtolower(implode(' ', $errors)), 'quota') ? 'quota' : 'connection';
        throw new DatabaseUnavailableException(
            'Semua koneksi database gagal: ' . implode(' | ', $errors),
            'all',
            $combinedReason
        );
    }

    private static function buildNodeUrl(string $node, bool $direct): string
    {
        if ($node === self::NODE_NEON) {
            if ($direct) {
                $directUrl = trim(Env::get('DATABASE_DIRECT_URL', ''));
                if ($directUrl !== '') {
                    return $directUrl;
                }
            }
            return trim(Env::get('DATABASE_URL', ''));
        }

        if ($node === self::NODE_ALTARE) {
            if ($direct) {
                $directUrl = trim(Env::get('DATABASE_ALTARE_DIRECT_URL', ''));
                if ($directUrl !== '') {
                    return $directUrl;
                }
            }
            $url = trim(Env::get('DATABASE_ALTARE_URL', ''));
            if ($url !== '') {
                return $url;
            }

            $host = trim(Env::get('DATABASE_ALTARE_HOST', ''));
            $db = trim(Env::get('DATABASE_ALTARE_DATABASE', ''));
            $user = trim(Env::get('DATABASE_ALTARE_USER', ''));
            $pass = Env::get('DATABASE_ALTARE_PASSWORD', '');
            if ($host !== '' && $db !== '' && $user !== '') {
                $port = trim(Env::get('DATABASE_ALTARE_PORT', '5432'));
                $sslMode = trim(Env::get('DATABASE_ALTARE_SSLMODE', 'require'));
                return sprintf(
                    'postgresql://%s:%s@%s:%s/%s?sslmode=%s',
                    rawurlencode($user),
                    rawurlencode($pass),
                    $host,
                    $port !== '' ? $port : '5432',
                    rawurlencode($db),
                    rawurlencode($sslMode !== '' ? $sslMode : 'require')
                );
            }
        }

        return '';
    }

    /**
     * @return array{sslrootcert?: string, connect_timeout: int}
     */
    private static function nodeConnectOptions(string $node): array
    {
        $opts = [
            'connect_timeout' => max(1, min(30, (int) Env::get('DATABASE_CONNECT_TIMEOUT', '3'))),
        ];

        if ($node === self::NODE_ALTARE) {
            $cert = trim(Env::get('DATABASE_ALTARE_SSLROOTCERT', ''));
            if ($cert !== '') {
                $opts['sslrootcert'] = self::resolvePath($cert);
            }
        } elseif ($node === self::NODE_NEON) {
            $cert = trim(Env::get('DATABASE_NEON_SSLROOTCERT', ''));
            if ($cert !== '') {
                $opts['sslrootcert'] = self::resolvePath($cert);
            }
        }

        return $opts;
    }

    private static function resolvePath(string $path): string
    {
        if ($path === '') {
            return '';
        }
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }
        return BASE_PATH . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }
}
