<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Penulis file .env aman (whitelist ketat + atomic replace + sanitasi newline).
 * Key inti seperti DATABASE_URL, DATABASE_DIRECT_URL, dan APP_KEY TIDAK pernah disentuh.
 */
final class EnvWriter
{
    /** @var list<string> */
    private const ALLOWED_KEYS = [
        'AUTH_EMAIL_PASSWORD_ENABLED',
        'AUTH_MAGIC_LINK_ENABLED',
        'AUTH_GOOGLE_ENABLED',
        'MAGIC_PUBLISHABLE_KEY',
        'MAGIC_SECRET_KEY',
        'GOOGLE_CLIENT_ID',
        'GOOGLE_CLIENT_SECRET',
        'GOOGLE_REDIRECT_URI',
        'MAIL_DRIVER',
        'SMTP_HOST',
        'SMTP_PORT',
        'SMTP_ENCRYPTION',
        'SMTP_USERNAME',
        'SMTP_PASSWORD',
        'MAIL_FROM_ADDRESS',
        'MAIL_FROM_NAME',
        'ADMIN_ALERT_ENABLED',
        'ADMIN_ALERT_EMAILS',
        'GA4_ID',
        'GA4_API_SECRET',
        'GTM_ID',
        'META_PIXEL_ID',
        'TIKTOK_PIXEL_ID',
        'S3_ENABLED',
        'S3_BACKUP_PRIVATE_ENABLED',
        'S3_ENDPOINT',
        'S3_REGION',
        'S3_BUCKET',
        'S3_ACCESS_KEY',
        'S3_SECRET_KEY',
        'S3_PUBLIC_URL',
    ];

    /**
     * Memperbarui sekumpulan key yang diizinkan di file .env.
     * Mengembalikan true jika berhasil menulis ke .env, false jika file tidak bisa ditulis.
     *
     * @param array<string, string> $pairs
     */
    public static function update(array $pairs, ?string $basePath = null): bool
    {
        $filtered = [];
        foreach ($pairs as $k => $v) {
            $key = strtoupper(trim((string) $k));
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                continue;
            }
            $val = str_replace(["\r", "\n"], '', (string) $v);
            $filtered[$key] = $val;
        }

        if ($filtered === []) {
            return true;
        }

        $root = $basePath ?? BASE_PATH;
        $envPath = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($envPath) || !is_writable($envPath)) {
            return false;
        }

        $raw = file_get_contents($envPath);
        if ($raw === false) {
            return false;
        }

        $eol = str_contains($raw, "\r\n") ? "\r\n" : "\n";
        $lines = preg_split('/\r\n|\n|\r/', $raw) ?: [];
        $seen = [];

        foreach ($lines as $idx => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $existingKey = strtoupper(trim(substr($trimmed, 0, $pos)));
            if (array_key_exists($existingKey, $filtered)) {
                $lines[$idx] = $existingKey . '=' . self::formatValue($filtered[$existingKey]);
                $seen[$existingKey] = true;
            }
        }

        $toAppend = [];
        foreach ($filtered as $k => $v) {
            if (!isset($seen[$k])) {
                $toAppend[] = $k . '=' . self::formatValue($v);
            }
        }

        if ($toAppend !== []) {
            if ($lines !== [] && trim((string) end($lines)) !== '') {
                $lines[] = '';
            }
            foreach ($toAppend as $newLine) {
                $lines[] = $newLine;
            }
        }

        $nextContent = implode($eol, $lines);
        if (!str_ends_with($nextContent, $eol)) {
            $nextContent .= $eol;
        }

        $tmpPath = $envPath . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmpPath, $nextContent, LOCK_EX) === false) {
            return false;
        }

        if (!@rename($tmpPath, $envPath)) {
            // Fallback Windows ketika file tujuan sedang di-lock oleh editor
            $written = @file_put_contents($envPath, $nextContent, LOCK_EX) !== false;
            @unlink($tmpPath);
            return $written;
        }

        return true;
    }

    private static function formatValue(string $val): string
    {
        if ($val === '') {
            return '';
        }
        if (preg_match('/[\s#"\'\\\\]/', $val)) {
            $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $val);
            return '"' . $escaped . '"';
        }
        return $val;
    }
}
