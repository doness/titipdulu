<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\CloudinaryService;
use App\Services\S3StorageService;

/**
 * Helper Hybrid Asset Multi-CDN:
 * Prioritas 1: Cloudinary CDN (f_auto,q_auto) bila aktif, sehat, dan sudah terunggah/assume_all.
 * Prioritas 2: S3/U3 Altare Object Storage (backup & failover otomatis).
 * Prioritas 3: Path lokal (/assets/* atau /media/listing/{id}) sebagai fallback akhir.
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

    private static ?bool $s3HealthyCache = null;
    private static ?string $s3PublicBaseCache = null;
    private static ?bool $cloudinaryHealthyCache = null;
    private static ?CloudinaryService $cloudinaryInstance = null;

    public static function url(string $path): string
    {
        $clean = trim($path);
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        $objectKey = self::toS3Key($clean);
        if ($objectKey === null) {
            return $clean;
        }

        // Prioritas 1: Cloudinary CDN
        if (self::isCloudinaryReady()) {
            $cld = self::cloudinary();
            if ($cld->hasUploaded($objectKey)) {
                return $cld->deliveryUrl($objectKey);
            }
        }

        // Prioritas 2: Backup S3/U3 Altare
        if (self::isS3Ready()) {
            return (string) self::$s3PublicBaseCache . '/' . $objectKey;
        }

        return $clean;
    }

    /**
     * Mengembalikan atribut HTML siap pakai: src="..." (dan data-fallback-src="..." otomatis).
     */
    public static function imgAttrs(string $localPath): string
    {
        $clean = trim($localPath);
        $resolved = self::url($clean);
        $escSrc = htmlspecialchars($resolved, ENT_QUOTES, 'UTF-8');

        if ($resolved !== $clean && $clean !== '') {
            // Jika sumber utama Cloudinary dan S3 tersedia, jadikan S3 sebagai fallback pertama
            $fallback = $clean;
            $objectKey = self::toS3Key($clean);
            if ($objectKey !== null && str_contains($resolved, 'res.cloudinary.com') && self::isS3Ready()) {
                $fallback = (string) self::$s3PublicBaseCache . '/' . $objectKey;
            }
            return 'src="' . $escSrc . '" data-fallback-src="' . htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') . '"';
        }

        return 'src="' . $escSrc . '"';
    }

    /**
     * Resolusi URL foto listing:
     * Prioritas 1: Cloudinary CDN -> Prioritas 2: S3/U3 Altare -> Prioritas 3: /media/listing/{id}
     */
    public static function listingImageUrl(int $imageId, ?string $filePath = null): string
    {
        $fallback = '/media/listing/' . $imageId;
        if ($imageId <= 0) {
            return $fallback;
        }
        $rawPath = trim((string) ($filePath ?? ''));
        if ($rawPath === '') {
            return $fallback;
        }
        $cleanKey = str_starts_with($rawPath, 's3:') ? substr($rawPath, 3) : $rawPath;
        if (!str_starts_with($cleanKey, 'listings/') || str_contains($cleanKey, '..')) {
            return $fallback;
        }

        // Prioritas 1: Cloudinary CDN
        if (self::isCloudinaryReady()) {
            $cld = self::cloudinary();
            if ($cld->hasUploaded($cleanKey)) {
                return $cld->deliveryUrl($cleanKey);
            }
        }

        // Prioritas 2: Backup S3/U3 Altare
        if (self::isS3Ready()) {
            return (string) self::$s3PublicBaseCache . '/' . ltrim($cleanKey, '/');
        }

        return $fallback;
    }

    public static function listingImageAttrs(int $imageId, ?string $filePath = null): string
    {
        $localFallback = '/media/listing/' . $imageId;
        $resolved = self::listingImageUrl($imageId, $filePath);
        $escSrc = htmlspecialchars($resolved, ENT_QUOTES, 'UTF-8');

        if ($resolved !== $localFallback) {
            $fallback = $localFallback;
            $rawPath = trim((string) ($filePath ?? ''));
            $cleanKey = str_starts_with($rawPath, 's3:') ? substr($rawPath, 3) : $rawPath;
            if (str_contains($resolved, 'res.cloudinary.com') && self::isS3Ready() && $cleanKey !== '') {
                $fallback = (string) self::$s3PublicBaseCache . '/' . ltrim($cleanKey, '/');
            }
            return 'src="' . $escSrc . '" data-fallback-src="' . htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') . '"';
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
        self::$s3HealthyCache = null;
        self::$s3PublicBaseCache = null;
        self::$cloudinaryHealthyCache = null;
        self::$cloudinaryInstance = null;
        CloudinaryService::clearRuntimeCache();
    }

    private static function cloudinary(): CloudinaryService
    {
        if (self::$cloudinaryInstance === null) {
            self::$cloudinaryInstance = new CloudinaryService();
        }
        return self::$cloudinaryInstance;
    }

    private static function isCloudinaryReady(): bool
    {
        if (self::$cloudinaryHealthyCache !== null) {
            return self::$cloudinaryHealthyCache;
        }
        try {
            $cld = self::cloudinary();
            if (!$cld->isPriority()) {
                self::$cloudinaryHealthyCache = false;
                return false;
            }
            self::$cloudinaryHealthyCache = $cld->isHealthy();
            return self::$cloudinaryHealthyCache;
        } catch (\Throwable) {
            self::$cloudinaryHealthyCache = false;
            return false;
        }
    }

    private static function isS3Ready(): bool
    {
        if (self::$s3HealthyCache !== null) {
            return self::$s3HealthyCache;
        }

        try {
            $s3 = new S3StorageService();
            $cfg = $s3->config();
            if (!$cfg['enabled']) {
                self::$s3HealthyCache = false;
                return false;
            }
            self::$s3PublicBaseCache = $cfg['public_url'];
            self::$s3HealthyCache = $s3->isPublicHealthy();
            return self::$s3HealthyCache;
        } catch (\Throwable) {
            self::$s3HealthyCache = false;
            return false;
        }
    }
}
