<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Helper cache ringan berbasis Valkey TLS dengan fallback file statis opsional
 * (dipakai untuk katalog game, banner, sitemap XML, ringkasan navbar, dan halaman SEO publik).
 *
 * TIDAK BOLEH digunakan untuk data finansial transaksional (saldo checkout, verifikasi webhook, dll.).
 */
final class Cache
{
    /** @var list<string> */
    private const BOT_SIGNATURES = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'ahrefs',
        'semrush',
        'mj12',
        'bytespider',
        'gptbot',
        'claudebot',
        'dotbot',
        'petalbot',
        'yandex',
        'bingpreview',
        'lighthouse',
        'pagespeed',
        'uptimerobot',
        'headlesschrome',
    ];

    /**
     * @return array<mixed>|null
     */
    public static function getJson(string $key): ?array
    {
        $vk = ValkeyClient::instance();
        if (!$vk->isAvailable()) {
            return null;
        }
        $raw = $vk->get($key);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<mixed> $value
     */
    public static function setJson(string $key, array $value, int $ttlSeconds): void
    {
        $vk = ValkeyClient::instance();
        if (!$vk->isAvailable()) {
            return;
        }
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            $vk->set($key, $json, max(1, $ttlSeconds));
        }
    }

    public static function forget(string ...$keys): void
    {
        $vk = ValkeyClient::instance();
        if (!$vk->isAvailable()) {
            return;
        }
        foreach ($keys as $key) {
            $vk->del($key);
        }
    }

    public static function getStringWithFileFallback(string $key, int $ttlSeconds): ?string
    {
        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $val = $vk->get($key);
            if (is_string($val) && $val !== '') {
                return $val;
            }
        }

        $file = self::cacheFilePath($key);
        if (is_file($file) && (time() - (int) @filemtime($file)) < $ttlSeconds) {
            $content = @file_get_contents($file);
            if (is_string($content) && $content !== '') {
                return $content;
            }
        }

        return null;
    }

    public static function setStringWithFileFallback(string $key, string $content, int $ttlSeconds): void
    {
        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $vk->set($key, $content, max(1, $ttlSeconds));
        }

        $file = self::cacheFilePath($key);
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $content, LOCK_EX) !== false) {
            if (!@rename($tmp, $file)) {
                @file_put_contents($file, $content, LOCK_EX);
                @unlink($tmp);
            }
        }
    }

    public static function forgetFileAndValkey(string ...$keys): void
    {
        self::forget(...$keys);
        foreach ($keys as $key) {
            $file = self::cacheFilePath($key);
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Kirim header cache publik/edge (Cloudflare s-maxage) hanya untuk pengunjung belum login
     * dan halaman non-sensitif.
     */
    public static function sendPublicCacheHeaders(
        int $browserSeconds = 120,
        int $edgeSeconds = 600,
        int $staleSeconds = 1800
    ): void {
        if (headers_sent()) {
            return;
        }
        if (is_array(Session::get('auth_user')) && !empty(Session::get('auth_user')['id'])) {
            return;
        }
        $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        if (SecurityHeaders::isSensitivePath($path)) {
            return;
        }
        header(sprintf(
            'Cache-Control: public, max-age=%d, s-maxage=%d, stale-while-revalidate=%d',
            max(0, $browserSeconds),
            max(0, $edgeSeconds),
            max(0, $staleSeconds)
        ));
    }

    public static function isBotUserAgent(?string $userAgent = null): bool
    {
        $ua = strtolower(trim($userAgent ?? (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')));
        if ($ua === '') {
            return true;
        }
        foreach (self::BOT_SIGNATURES as $sig) {
            if (str_contains($ua, $sig)) {
                return true;
            }
        }
        return false;
    }

    private static function cacheFilePath(string $key): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $key) ?? 'item';
        return BASE_PATH . '/storage/cache/kv_' . $safe . '.cache';
    }
}
