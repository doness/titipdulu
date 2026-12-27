<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\S3StorageService;

/**
 * Helper Hybrid Asset (S3/U3 + Fallback Lokal Otomatis).
 *
 * Jika S3 aktif dan Public Address sehat (HTTP 200, di-cache 60 detik via Circuit Breaker),
 * gambar publik (/assets/games/*, /assets/banners/*, /assets/seo/*, /assets/avatars/inkfolk/*)
 * disajikan dari CDN S3 sambil tetap menyisipkan atribut data-fallback-src lokal.
 * Jika S3 sedang down atau masih Private (403), langsung jatuh ke path lokal tanpa delay.
 */
final class Asset
{
    /** @var array<string, string> */
    private const PREFIX_MAP = [
        '/assets/games/' => 'games/',
        '/assets/banners/' => 'banners/',
        '/assets/seo/' => 'seo/',
        '/assets/avatars/inkfolk/' => 'avatars/inkfolk/',
    ];

    private static ?bool $healthyCache = null;
    private static ?string $publicBaseCache = null;

    public static function url(string $path): string
    {
        $clean = trim($path);
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        $s3Key = self::toS3Key($clean);
        if ($s3Key === null) {
            return $clean;
        }

        if (!self::isS3Ready()) {
            return $clean;
        }

        return (string) self::$publicBaseCache . '/' . $s3Key;
    }

    /**
     * Mengembalikan atribut HTML siap pakai: src="..." (dan data-fallback-src="..." jika memakai S3).
     */
    public static function imgAttrs(string $localPath): string
    {
        $clean = trim($localPath);
        $resolved = self::url($clean);
        $escSrc = htmlspecialchars($resolved, ENT_QUOTES, 'UTF-8');

        if ($resolved !== $clean && $clean !== '') {
            $escFallback = htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
            return 'src="' . $escSrc . '" data-fallback-src="' . $escFallback . '"';
        }

        return 'src="' . $escSrc . '"';
    }

    public static function toS3Key(string $localPath): ?string
    {
        foreach (self::PREFIX_MAP as $localPrefix => $s3Prefix) {
            if (str_starts_with($localPath, $localPrefix)) {
                $rel = substr($localPath, strlen($localPrefix));
                if ($rel !== '' && !str_contains($rel, '..')) {
                    return $s3Prefix . ltrim($rel, '/');
                }
            }
        }
        return null;
    }

    public static function clearRuntimeCache(): void
    {
        self::$healthyCache = null;
        self::$publicBaseCache = null;
    }

    private static function isS3Ready(): bool
    {
        if (self::$healthyCache !== null) {
            return self::$healthyCache;
        }

        try {
            $s3 = new S3StorageService();
            $cfg = $s3->config();
            if (!$cfg['enabled']) {
                self::$healthyCache = false;
                return false;
            }
            self::$publicBaseCache = $cfg['public_url'];
            self::$healthyCache = $s3->isPublicHealthy();
            return self::$healthyCache;
        } catch (\Throwable) {
            self::$healthyCache = false;
            return false;
        }
    }
}
