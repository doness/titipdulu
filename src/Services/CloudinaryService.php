<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Logger;
use App\Core\ValkeyClient;

/**
 * Klien Cloudinary ringan berbasis REST API murni PHP (tanpa SDK Composer).
 * Berfungsi sebagai CDN gambar PUBLIK prioritas utama (dengan f_auto,q_auto),
 * sementara S3/U3 Altare dan penyimpanan lokal bertindak sebagai backup/fallback otomatis.
 *
 * Dokumen sensitif (KYC KTP/Selfie, bukti sengketa, chat, bukti transfer)
 * TIDAK PERNAH diunggah ke Cloudinary.
 */
final class CloudinaryService
{
    private const HEALTH_TTL = 300; // 5 menit
    private const MANIFEST_FILE = 'cloudinary_manifest.json';

    /** @var array<string, bool>|null */
    private static ?array $manifestMemory = null;

    /**
     * @return array{
     *   enabled: bool,
     *   priority: bool,
     *   cloud_name: string,
     *   api_key: string,
     *   api_secret: string,
     *   folder: string,
     *   transform: string,
     *   assume_all: bool
     * }
     */
    public function config(): array
    {
        $enabledFlag = strtolower(trim(Env::get('CLOUDINARY_ENABLED', '0')));
        $enabled = in_array($enabledFlag, ['1', 'true', 'yes', 'on'], true);

        $priorityFlag = strtolower(trim(Env::get('CLOUDINARY_PRIORITY', '1')));
        $priority = in_array($priorityFlag, ['1', 'true', 'yes', 'on'], true);

        $assumeFlag = strtolower(trim(Env::get('CLOUDINARY_ASSUME_ALL', '0')));
        $assumeAll = in_array($assumeFlag, ['1', 'true', 'yes', 'on'], true);

        $cloudName = trim(Env::get('CLOUDINARY_CLOUD_NAME', ''));
        $apiKey = trim(Env::get('CLOUDINARY_API_KEY', ''));
        $apiSecret = trim(Env::get('CLOUDINARY_API_SECRET', ''));

        $url = trim(Env::get('CLOUDINARY_URL', ''));
        if ($url !== '' && ($cloudName === '' || $apiKey === '' || $apiSecret === '')) {
            $parsed = parse_url($url);
            if (is_array($parsed)) {
                if ($cloudName === '' && !empty($parsed['host'])) {
                    $cloudName = trim((string) $parsed['host']);
                }
                if ($apiKey === '' && !empty($parsed['user'])) {
                    $apiKey = urldecode((string) $parsed['user']);
                }
                if ($apiSecret === '' && !empty($parsed['pass'])) {
                    $apiSecret = urldecode((string) $parsed['pass']);
                }
            }
        }

        $folder = trim(trim(Env::get('CLOUDINARY_FOLDER', 'titipdulu')), '/');
        $transform = trim(Env::get('CLOUDINARY_DELIVERY_TRANSFORM', 'f_auto,q_auto'));

        return [
            'enabled' => $enabled && $cloudName !== '' && $apiKey !== '' && $apiSecret !== '',
            'priority' => $priority,
            'cloud_name' => $cloudName,
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
            'folder' => $folder,
            'transform' => $transform,
            'assume_all' => $assumeAll,
        ];
    }

    public function isEnabled(): bool
    {
        return $this->config()['enabled'];
    }

    public function isPriority(): bool
    {
        $cfg = $this->config();
        return $cfg['enabled'] && $cfg['priority'];
    }

    /**
     * Mengubah objectKey (contoh: "games/mobile-legends.png" atau "listings/abc.jpg")
     * menjadi public_id Cloudinary tanpa ekstensi (contoh: "titipdulu/games/mobile-legends").
     */
    public function toPublicId(string $objectKey): string
    {
        $clean = ltrim(str_starts_with($objectKey, 's3:') ? substr($objectKey, 3) : $objectKey, '/');
        $clean = str_replace(['\\', '..'], ['/', ''], $clean);
        $withoutExt = preg_replace('/\.[a-zA-Z0-9]{2,5}$/', '', $clean) ?? $clean;
        $cfg = $this->config();
        if ($cfg['folder'] !== '') {
            return $cfg['folder'] . '/' . ltrim($withoutExt, '/');
        }
        return ltrim($withoutExt, '/');
    }

    public function deliveryUrl(string $objectKey, ?string $transformOverride = null): string
    {
        $cfg = $this->config();
        $publicId = $this->toPublicId($objectKey);
        $encodedId = implode('/', array_map('rawurlencode', explode('/', $publicId)));
        $transform = trim((string) ($transformOverride ?? $cfg['transform']), '/');
        $txSegment = $transform !== '' ? $transform . '/' : '';
        return sprintf(
            'https://res.cloudinary.com/%s/image/upload/%s%s',
            rawurlencode($cfg['cloud_name']),
            $txSegment,
            $encodedId
        );
    }

    public function hasUploaded(string $objectKey): bool
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return false;
        }
        if ($cfg['assume_all']) {
            return true;
        }
        $manifest = $this->loadManifest();
        $normalized = $this->normalizeKey($objectKey);
        return isset($manifest[$normalized]);
    }

    /**
     * Mengunggah file lokal gambar publik ke Cloudinary (signed upload SHA-1).
     *
     * @return array{ok: bool, url?: string, public_id?: string, bytes?: int, error?: string}
     */
    public function uploadFile(string $localPath, string $objectKey): array
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return ['ok' => false, 'error' => 'Cloudinary belum aktif atau konfigurasi belum lengkap.'];
        }
        if (!is_file($localPath)) {
            return ['ok' => false, 'error' => 'File lokal tidak ditemukan: ' . $localPath];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP curl tidak tersedia.'];
        }

        $publicId = $this->toPublicId($objectKey);
        $timestamp = time();
        $paramsToSign = [
            'overwrite' => 'true',
            'public_id' => $publicId,
            'timestamp' => (string) $timestamp,
        ];
        ksort($paramsToSign);
        $signPairs = [];
        foreach ($paramsToSign as $k => $v) {
            $signPairs[] = $k . '=' . $v;
        }
        $signature = sha1(implode('&', $signPairs) . $cfg['api_secret']);

        $endpoint = sprintf(
            'https://api.cloudinary.com/v1_1/%s/image/upload',
            rawurlencode($cfg['cloud_name'])
        );

        $mime = UploadService::detectMime($localPath);
        $postFields = [
            'file' => new \CURLFile($localPath, $mime, basename($localPath)),
            'api_key' => $cfg['api_key'],
            'timestamp' => (string) $timestamp,
            'public_id' => $publicId,
            'overwrite' => 'true',
            'signature' => $signature,
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 30,
        ]);

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            Logger::warning('Cloudinary upload curl error', ['key' => $objectKey, 'error' => $curlErr]);
            return ['ok' => false, 'error' => 'cURL error: ' . $curlErr];
        }

        $decoded = json_decode((string) $raw, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded) || empty($decoded['secure_url'])) {
            $apiErr = is_array($decoded) && isset($decoded['error']['message'])
                ? (string) $decoded['error']['message']
                : "HTTP {$httpCode}";
            Logger::warning('Cloudinary upload failed', ['key' => $objectKey, 'http' => $httpCode, 'error' => $apiErr]);
            return ['ok' => false, 'error' => $apiErr];
        }

        $this->markUploaded($objectKey);

        return [
            'ok' => true,
            'url' => (string) $decoded['secure_url'],
            'public_id' => (string) ($decoded['public_id'] ?? $publicId),
            'bytes' => (int) ($decoded['bytes'] ?? 0),
        ];
    }

    /**
     * Menghapus asset publik dari Cloudinary berdasarkan objectKey.
     */
    public function destroy(string $objectKey): bool
    {
        $cfg = $this->config();
        if (!$cfg['enabled'] || !function_exists('curl_init')) {
            return false;
        }

        $publicId = $this->toPublicId($objectKey);
        $timestamp = time();
        $signature = sha1("public_id={$publicId}&timestamp={$timestamp}" . $cfg['api_secret']);
        $endpoint = sprintf('https://api.cloudinary.com/v1_1/%s/image/destroy', rawurlencode($cfg['cloud_name']));

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'public_id' => $publicId,
                'timestamp' => (string) $timestamp,
                'api_key' => $cfg['api_key'],
                'signature' => $signature,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && is_string($raw)) {
            $decoded = json_decode($raw, true);
            $ok = is_array($decoded) && (($decoded['result'] ?? '') === 'ok' || ($decoded['result'] ?? '') === 'not found');
            if ($ok) {
                $this->unmarkUploaded($objectKey);
            }
            return $ok;
        }
        return false;
    }

    /**
     * Cek kesehatan Cloudinary Admin API (di-cache 5 menit di Valkey & file lokal).
     */
    public function isHealthy(bool $forceRefresh = false): bool
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return false;
        }

        $vk = ValkeyClient::instance();
        $vkKey = 'td:cache:cloudinary_health:' . md5($cfg['cloud_name']);
        if (!$forceRefresh && $vk->isAvailable()) {
            $cached = $vk->get($vkKey);
            if ($cached === '1' || $cached === '0') {
                return $cached === '1';
            }
        }

        $cacheFile = BASE_PATH . '/storage/cache/cloudinary_health.json';
        if (!$forceRefresh && is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (
                is_array($decoded)
                && ($decoded['cloud_name'] ?? '') === $cfg['cloud_name']
                && (time() - (int) ($decoded['checked_at'] ?? 0)) < self::HEALTH_TTL
            ) {
                $ok = !empty($decoded['healthy']);
                if ($vk->isAvailable()) {
                    $vk->set($vkKey, $ok ? '1' : '0', self::HEALTH_TTL);
                }
                return $ok;
            }
        }

        $ping = $this->ping();
        $healthy = $ping['ok'];

        $dir = dirname($cacheFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents($cacheFile, json_encode([
            'cloud_name' => $cfg['cloud_name'],
            'healthy' => $healthy,
            'checked_at' => time(),
        ]), LOCK_EX);

        if ($vk->isAvailable()) {
            $vk->set($vkKey, $healthy ? '1' : '0', self::HEALTH_TTL);
        }

        return $healthy;
    }

    /**
     * @return array{ok: bool, http_code: int, message: string}
     */
    public function ping(): array
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return ['ok' => false, 'http_code' => 0, 'message' => 'Cloudinary belum aktif atau konfigurasi belum lengkap.'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'http_code' => 0, 'message' => 'Ekstensi PHP curl tidak tersedia.'];
        }

        $url = sprintf('https://api.cloudinary.com/v1_1/%s/ping', rawurlencode($cfg['cloud_name']));
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $cfg['api_key'] . ':' . $cfg['api_secret'],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'http_code' => 0, 'message' => 'cURL error: ' . $err];
        }
        if ($code === 200) {
            return ['ok' => true, 'http_code' => 200, 'message' => 'OK'];
        }
        return ['ok' => false, 'http_code' => $code, 'message' => "HTTP {$code}: " . trim((string) $raw)];
    }

    public function markUploaded(string $objectKey): void
    {
        $manifest = $this->loadManifest();
        $normalized = $this->normalizeKey($objectKey);
        if (!isset($manifest[$normalized])) {
            $manifest[$normalized] = true;
            $this->saveManifest($manifest);
        }
    }

    /**
     * @param list<string> $keys
     */
    public function markManyUploaded(array $keys): void
    {
        $manifest = $this->loadManifest();
        $changed = false;
        foreach ($keys as $key) {
            $normalized = $this->normalizeKey($key);
            if ($normalized !== '' && !isset($manifest[$normalized])) {
                $manifest[$normalized] = true;
                $changed = true;
            }
        }
        if ($changed) {
            $this->saveManifest($manifest);
        }
    }

    public function unmarkUploaded(string $objectKey): void
    {
        $manifest = $this->loadManifest();
        $normalized = $this->normalizeKey($objectKey);
        if (isset($manifest[$normalized])) {
            unset($manifest[$normalized]);
            $this->saveManifest($manifest);
        }
    }

    public static function clearRuntimeCache(): void
    {
        self::$manifestMemory = null;
    }

    /**
     * @return array<string, bool>
     */
    private function loadManifest(): array
    {
        if (self::$manifestMemory !== null) {
            return self::$manifestMemory;
        }
        $file = BASE_PATH . '/storage/cache/' . self::MANIFEST_FILE;
        if (!is_file($file)) {
            self::$manifestMemory = [];
            return self::$manifestMemory;
        }
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            self::$manifestMemory = [];
            return self::$manifestMemory;
        }
        $map = [];
        foreach ($decoded as $k => $v) {
            if (is_string($k) && $v) {
                $map[$k] = true;
            } elseif (is_int($k) && is_string($v)) {
                $map[$v] = true;
            }
        }
        self::$manifestMemory = $map;
        return self::$manifestMemory;
    }

    /**
     * @param array<string, bool> $manifest
     */
    private function saveManifest(array $manifest): void
    {
        self::$manifestMemory = $manifest;
        $file = BASE_PATH . '/storage/cache/' . self::MANIFEST_FILE;
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $keys = array_keys($manifest);
        sort($keys);
        $json = json_encode($keys, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }
        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
            if (!@rename($tmp, $file)) {
                @file_put_contents($file, $json, LOCK_EX);
                @unlink($tmp);
            }
        }
    }

    private function normalizeKey(string $objectKey): string
    {
        $clean = ltrim(str_starts_with($objectKey, 's3:') ? substr($objectKey, 3) : $objectKey, '/');
        return str_replace(['\\', '..'], ['/', ''], $clean);
    }
}
