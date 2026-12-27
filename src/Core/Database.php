<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $appPdo = null;
    private static ?PDO $directPdo = null;

    /**
     * Koneksi utama aplikasi (boleh memakai Neon pooler).
     */
    public static function connection(): PDO
    {
        if (self::$appPdo === null) {
            $url = Env::get('DATABASE_URL');
            if ($url === '') {
                throw new RuntimeException('DATABASE_URL belum dikonfigurasi di .env');
            }
            self::$appPdo = self::connectFromUrl($url);
        }

        return self::$appPdo;
    }

    /**
     * Koneksi langsung (non-pooler) untuk migrasi dan DDL.
     */
    public static function directConnection(): PDO
    {
        if (self::$directPdo === null) {
            $url = Env::get('DATABASE_DIRECT_URL');
            if ($url === '') {
                $url = Env::get('DATABASE_URL');
            }
            if ($url === '') {
                throw new RuntimeException('DATABASE_DIRECT_URL atau DATABASE_URL belum dikonfigurasi di .env');
            }
            self::$directPdo = self::connectFromUrl($url);
        }

        return self::$directPdo;
    }

    public static function connectFromUrl(string $url): PDO
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            throw new RuntimeException('Format URL database PostgreSQL tidak valid.');
        }

        $host = $parts['host'];
        $port = $parts['port'] ?? 5432;
        $dbName = ltrim($parts['path'] ?? '', '/');
        $user = isset($parts['user']) ? urldecode($parts['user']) : '';
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';

        $queryParams = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
        }

        // Wajib sslmode=require untuk koneksi Neon PostgreSQL
        $sslMode = isset($queryParams['sslmode']) && is_string($queryParams['sslmode'])
            ? $queryParams['sslmode']
            : 'require';

        $dsnParts = [
            "host={$host}",
            "port={$port}",
            "dbname={$dbName}",
            "sslmode={$sslMode}",
        ];

        $dsn = 'pgsql:' . implode(';', $dsnParts);
        $isPooler = str_contains($host, '-pooler');

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // PgBouncer transaction pooler di Neon tidak selalu mendukung DEALLOCATE native stmt di dalam transaksi.
            PDO::ATTR_EMULATE_PREPARES => $isPooler,
        ]);

        $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");

        return $pdo;
    }
}
