<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use RuntimeException;

/**
 * Validasi dan penyimpanan file gambar aman di luar webroot (storage/).
 */
final class UploadService
{
    public const SOCIAL_ACCOUNT_SLUGS = ['instagram', 'facebook', 'gmail', 'tiktok'];
    public const DIGITAL_GENRES = ['akun_digital', 'ai_saas'];

    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const KYC_ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const SOCIAL_ORDER_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'text/plain' => 'txt',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/zip' => 'xlsx',
    ];

    public static function isSocialAccountSlug(string $slug): bool
    {
        return in_array(strtolower(trim($slug)), self::SOCIAL_ACCOUNT_SLUGS, true);
    }

    public static function isDigitalGenre(string $genre): bool
    {
        return in_array(strtolower(trim($genre)), self::DIGITAL_GENRES, true);
    }

    public static function isDigitalCategory(string $slug, string $genre = ''): bool
    {
        return self::isSocialAccountSlug($slug) || self::isDigitalGenre($genre);
    }

    /**
     * Deteksi MIME file nyata yang aman meskipun ekstensi PHP fileinfo tidak aktif di server (misal aaPanel).
     */
    public static function detectMime(string $path, string $origName = ''): string
    {
        if (!is_file($path)) {
            return 'application/octet-stream';
        }

        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($path);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        if (function_exists('mime_content_type')) {
            $detected = @mime_content_type($path);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        // Fallback aman berbasis magic bytes nyata (tidak bisa dipalsukan lewat nama file)
        $fh = @fopen($path, 'rb');
        $head = $fh !== false ? (string) fread($fh, 16) : '';
        if ($fh !== false) {
            fclose($fh);
        }

        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
            return 'image/png';
        }
        if (strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if (str_starts_with($head, '%PDF-')) {
            return 'application/pdf';
        }
        if (str_starts_with($head, "PK\x03\x04")) {
            return 'application/zip';
        }

        $imgInfo = @getimagesize($path);
        if (is_array($imgInfo) && !empty($imgInfo['mime'])) {
            return (string) $imgInfo['mime'];
        }

        $lowerName = strtolower(trim($origName !== '' ? $origName : $path));
        if (str_ends_with($lowerName, '.txt') && strpos($head, "\0") === false) {
            return 'text/plain';
        }

        return 'application/octet-stream';
    }

    /**
     * @param array<string, mixed> $file Entri dari $_FILES
     * @return array{ok: bool, error?: string, path?: string, mime?: string, size?: int}
     */
    public function storeImage(array $file, string $subDir, int $maxBytes = 5_242_880): array
    {
        return $this->storeWithMimes($file, $subDir, self::ALLOWED_MIMES, $maxBytes, Copy::get('upload.err_mime'));
    }

    /**
     * Penyimpanan lampiran chat atau serah terima pesanan.
     * Jika $allowTxtXlsx = true (khusus IG/FB/TikTok/Gmail), izinkan juga file .txt dan .xlsx.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, error?: string, path?: string, mime?: string, size?: int}
     */
    public function storeOrderAttachment(array $file, string $subDir, bool $allowTxtXlsx = false, int $maxBytes = 5_242_880): array
    {
        if (!$allowTxtXlsx) {
            return $this->storeImage($file, $subDir, $maxBytes);
        }

        $origName = strtolower((string) ($file['name'] ?? ''));
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath !== '' && is_uploaded_file($tmpPath)) {
            $mime = self::detectMime($tmpPath, $origName);
            // Jika MIME terdeteksi application/zip, pastikan ekstensi file memang .xlsx
            if ($mime === 'application/zip' && !str_ends_with($origName, '.xlsx')) {
                return ['ok' => false, 'error' => 'Format file tidak didukung. Gunakan gambar (JPG/PNG/WebP), .txt, atau .xlsx.'];
            }
            // Jika MIME text/plain tapi ekstensi bukan .txt, tolak (mencegah .php/.html/.js)
            if ($mime === 'text/plain' && !str_ends_with($origName, '.txt')) {
                return ['ok' => false, 'error' => 'File teks hanya diperbolehkan berekstensi .txt.'];
            }
        }

        return $this->storeWithMimes(
            $file,
            $subDir,
            self::SOCIAL_ORDER_MIMES,
            $maxBytes,
            'Format file tidak didukung. Gunakan gambar (JPG/PNG/WebP), .txt, atau .xlsx.'
        );
    }

    /**
     * Penyimpanan dokumen KYC terenkripsi at-rest menggunakan libsodium (Crypto::encrypt).
     * Mendukung PDF, PNG, JPG, JPEG, WebP maks 5 MB.
     *
     * @param array<string, mixed> $file Entri dari $_FILES
     * @return array{ok: bool, error?: string, path?: string, mime?: string, size?: int}
     */
    public function storeKycDocument(array $file, string $subDir = 'kyc', int $maxBytes = 5_242_880): array
    {
        return $this->storeWithMimes(
            $file,
            $subDir,
            self::KYC_ALLOWED_MIMES,
            $maxBytes,
            'Format file tidak didukung. Gunakan PDF, PNG, JPG, atau JPEG.',
            true
        );
    }

    /**
     * @param array<string, mixed> $file
     * @param array<string, string> $allowedMimes
     * @return array{ok: bool, error?: string, path?: string, mime?: string, size?: int}
     */
    private function storeWithMimes(
        array $file,
        string $subDir,
        array $allowedMimes,
        int $maxBytes,
        string $mimeError,
        bool $encryptAtRest = false
    ): array {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => Copy::get('upload.err_failed')];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => Copy::get('upload.err_failed')];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => Copy::get('upload.err_size')];
        }

        $mime = self::detectMime($tmpPath, (string) ($file['name'] ?? ''));
        if (!isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => $mimeError];
        }

        $ext = $allowedMimes[$mime];
        $safeDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'misc';
        $targetDir = BASE_PATH . '/storage/' . $safeDir;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            \App\Core\Logger::error('Upload failed: cannot create storage directory', ['dir' => $targetDir]);
            return ['ok' => false, 'error' => 'Folder penyimpanan server belum bisa ditulis. Hubungi admin untuk cek izin folder storage/.'];
        }
        if (!is_writable($targetDir)) {
            \App\Core\Logger::error('Upload failed: storage directory not writable', ['dir' => $targetDir]);
            return ['ok' => false, 'error' => 'Folder penyimpanan server belum bisa ditulis. Hubungi admin untuk cek izin folder storage/.'];
        }

        if ($encryptAtRest) {
            $rawBytes = file_get_contents($tmpPath);
            if ($rawBytes === false) {
                return ['ok' => false, 'error' => Copy::get('upload.err_failed')];
            }
            $ciphertext = \App\Core\Crypto::encrypt($mime . "\0" . $rawBytes);
            $filename = bin2hex(random_bytes(16)) . '.' . $ext . '.enc';
            $relativePath = $safeDir . '/' . $filename;
            $fullPath = BASE_PATH . '/storage/' . $relativePath;
            if (file_put_contents($fullPath, $ciphertext, LOCK_EX) === false) {
                return ['ok' => false, 'error' => Copy::get('upload.err_failed')];
            }
            @chmod($fullPath, 0640);
            @unlink($tmpPath);

            // Mirror terenkripsi ke S3/U3 jika diaktifkan (tetap aman karena ciphertext libsodium)
            $this->mirrorPrivateEncryptedToS3($relativePath, $ciphertext);
        } else {
            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            $relativePath = $safeDir . '/' . $filename;
            $fullPath = BASE_PATH . '/storage/' . $relativePath;

            if (!move_uploaded_file($tmpPath, $fullPath)) {
                return ['ok' => false, 'error' => Copy::get('upload.err_failed')];
            }
            @chmod($fullPath, 0640);

            // Multi-CDN gambar publik listing: Prioritas Cloudinary + Backup otomatis S3/U3 Altare
            if ($safeDir === 'listings') {
                $objectKey = 'listings/' . $filename;
                $cld = new CloudinaryService();
                if ($cld->isEnabled()) {
                    $cld->uploadFile($fullPath, $objectKey);
                }
                $s3 = new S3StorageService();
                if ($s3->isEnabled()) {
                    $s3->putFile($fullPath, $objectKey, $mime);
                }
            } else {
                // Mirror privat terenkripsi (evidence, chat, transfer, disputes) ke S3/U3 bila diaktifkan
                $rawForBackup = @file_get_contents($fullPath);
                if (is_string($rawForBackup)) {
                    $encForS3 = \App\Core\Crypto::encrypt($mime . "\0" . $rawForBackup);
                    $this->mirrorPrivateEncryptedToS3($relativePath . '.enc', $encForS3);
                }
            }
        }

        return [
            'ok' => true,
            'path' => $relativePath,
            'mime' => $mime,
            'size' => $size,
        ];
    }

    private function mirrorPrivateEncryptedToS3(string $relativeEncPath, string $ciphertext): void
    {
        try {
            $settings = new SettingService();
            if (!$settings->bool('s3_backup_private_enabled', false)) {
                return;
            }
            $s3 = new S3StorageService($settings);
            if (!$s3->isEnabled()) {
                return;
            }
            $s3->putContent($ciphertext, 'private/' . ltrim($relativeEncPath, '/'), 'application/octet-stream', 'private, no-store');
        } catch (\Throwable) {
            // Jangan gagalkan upload lokal bila mirror S3 sementara gagal
        }
    }

    public function absolutePath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
        $full = BASE_PATH . '/storage/' . $clean;
        $realBase = realpath(BASE_PATH . '/storage');
        $realFile = realpath($full);

        if ($realBase === false || $realFile === false) {
            return null;
        }
        if (!str_starts_with($realFile, $realBase)) {
            return null;
        }
        return is_file($realFile) ? $realFile : null;
    }

    public function delete(string $relativePath): void
    {
        $full = $this->absolutePath($relativePath);
        if ($full !== null) {
            @unlink($full);
        }
    }
}
