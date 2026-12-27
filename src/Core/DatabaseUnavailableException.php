<?php

declare(strict_types=1);

namespace App\Core;

use PDOException;
use RuntimeException;
use Throwable;

/**
 * Exception khusus ketika koneksi database tidak tersedia (kuota habis, timeout, refused, dll.).
 * Memicu failover antar-node atau response maintenance HTTP 503.
 */
final class DatabaseUnavailableException extends RuntimeException
{
    /** @var list<string> */
    private const UNAVAILABLE_SQLSTATES = [
        '08001', // sqlclient_unable_to_establish_sqlconnection
        '08003', // connection_does_not_exist
        '08004', // sqlserver_rejected_establishment_of_sqlconnection
        '08006', // connection_failure
        '08007', // transaction_resolution_unknown
        '08P01', // protocol_violation
        '53300', // too_many_connections
        '53400', // configuration_limit_exceeded
        '57P01', // admin_shutdown
        '57P02', // crash_shutdown
        '57P03', // cannot_connect_now
    ];

    /** @var list<string> */
    private const CORE_TABLES = [
        'listings',
        'games',
        'users',
        'settings',
        'hero_banners',
        'orders',
    ];

    /** @var list<string> */
    private const QUOTA_KEYWORDS = [
        'exceeded the quota',
        'compute time quota',
        'data transfer quota',
        'storage quota',
        'quota',
        'project has exceeded',
    ];

    /** @var list<string> */
    private const CONNECTION_KEYWORDS = [
        'connection refused',
        'could not connect',
        'connection to server at',
        'timeout expired',
        'timed out',
        'server closed the connection',
        'ssl connection has been closed',
        'terminating connection',
        'no route to host',
        'name or service not known',
        'could not translate host name',
        'connection reset by peer',
        'broken pipe',
        'cannot execute',
        'read-only transaction',
        'network is unreachable',
        'failed to connect',
        'too many connections',
        'in recovery mode',
    ];

    public readonly string $node;
    public readonly string $reason;

    public function __construct(
        string $message,
        string $node = 'all',
        string $reason = 'unavailable',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->node = $node;
        $this->reason = $reason;
    }

    public static function isUnavailableThrowable(Throwable $e): bool
    {
        if ($e instanceof self) {
            return true;
        }

        if ($e instanceof PDOException) {
            $sqlState = strtoupper((string) $e->getCode());
            if ($sqlState !== '' && in_array($sqlState, self::UNAVAILABLE_SQLSTATES, true)) {
                return true;
            }
            $errorInfoState = isset($e->errorInfo[0]) ? strtoupper((string) $e->errorInfo[0]) : '';
            if ($errorInfoState !== '' && in_array($errorInfoState, self::UNAVAILABLE_SQLSTATES, true)) {
                return true;
            }
            // Failover ke DB cadangan yang belum di-seed (tabel inti belum ada) -> masuk mode maintenance 503
            if ($sqlState === '42P01' || $errorInfoState === '42P01') {
                $lowerMsg = strtolower($e->getMessage());
                foreach (self::CORE_TABLES as $tbl) {
                    if (str_contains($lowerMsg, 'relation "' . $tbl . '" does not exist')) {
                        return true;
                    }
                }
            }
        }

        $msg = strtolower($e->getMessage());
        foreach (self::QUOTA_KEYWORDS as $kw) {
            if (str_contains($msg, $kw)) {
                return true;
            }
        }
        foreach (self::CONNECTION_KEYWORDS as $kw) {
            if (str_contains($msg, $kw)) {
                return true;
            }
        }

        return false;
    }

    public static function classifyReason(Throwable $e): string
    {
        if ($e instanceof self) {
            return $e->reason;
        }

        $msg = strtolower($e->getMessage());
        if (str_contains($msg, 'does not exist') && str_contains($msg, 'relation "')) {
            return 'schema_missing';
        }
        foreach (self::QUOTA_KEYWORDS as $kw) {
            if (str_contains($msg, $kw)) {
                return 'quota';
            }
        }

        return 'connection';
    }
}
