<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Logger;

/**
 * Klien S3-compatible ringan (AWS Signature Version 4 murni PHP tanpa dependensi Composer).
 * Mendukung U3 Altare (Garage S3), Cloudflare R2, MinIO, Wasabi, dan AWS S3.
 *
 * Hanya digunakan untuk gambar PUBLIK (ikon game, banner beranda, gambar SEO, foto listing).
 * Dokumen sensitif (KTP/Selfie KYC, bukti sengketa, chat) TETAP disimpan terenkripsi lokal di storage/.
 */
final class S3StorageService
{
    private SettingService $settings;

    public function __construct(?SettingService $settings = null)
    {
        $this->settings = $settings ?? new SettingService();
    }

    /**
     * @return array{enabled: bool, endpoint: string, region: string, bucket: string, access_key: string, secret_key: string, public_url: string}
     */
    public function config(): array
    {
        $envEnabled = in_array(strtolower(trim(Env::get('S3_ENABLED', '0'))), ['1', 'true', 'yes', 'on'], true);
        $enabled = $this->settings->bool('s3_enabled', $envEnabled);
        $endpoint = rtrim(trim($this->settings->string('s3_endpoint', Env::get('S3_ENDPOINT', ''))), '/');
        $region = trim($this->settings->string('s3_region', Env::get('S3_REGION', 'auto'))) ?: 'auto';
        $bucket = trim($this->settings->string('s3_bucket', Env::get('S3_BUCKET', '')));
        $accessKey = trim($this->settings->string('s3_access_key', Env::get('S3_ACCESS_KEY', '')));
        $secretKey = trim($this->settings->secret('s3_secret_key_enc', 'S3_SECRET_KEY'));
        $publicUrl = rtrim(trim($this->settings->string('s3_public_url', Env::get('S3_PUBLIC_URL', ''))), '/');

        if ($bucket === '' && $publicUrl !== '') {
            $host = (string) parse_url($publicUrl, PHP_URL_HOST);
            if ($host !== '' && str_contains($host, '.')) {
                $bucket = explode('.', $host)[0];
            }
        }

        return [
            'enabled' => $enabled && $endpoint !== '' && $bucket !== '' && $accessKey !== '' && $secretKey !== '' && $publicUrl !== '',
            'endpoint' => $endpoint,
            'region' => $region,
            'bucket' => $bucket,
            'access_key' => $accessKey,
            'secret_key' => $secretKey,
            'public_url' => $publicUrl,
        ];
    }

    public function isEnabled(): bool
    {
        return $this->config()['enabled'];
    }

    public function publicUrl(string $objectKey): string
    {
        $cfg = $this->config();
        $cleanKey = ltrim($objectKey, '/');
        return $cfg['public_url'] . '/' . $cleanKey;
    }

    /**
     * Mengunggah file lokal ke bucket S3/U3 menggunakan AWS SigV4 (path-style).
     *
     * @return array{ok: bool, url?: string, key?: string, error?: string}
     */
    public function putFile(string $localPath, string $objectKey, string $contentType = 'application/octet-stream', string $cacheControl = 'public, max-age=31536000, immutable'): array
    {
        if (!is_file($localPath)) {
            return ['ok' => false, 'error' => 'File lokal tidak ditemukan.'];
        }
        $body = @file_get_contents($localPath);
        if (!is_string($body)) {
            return ['ok' => false, 'error' => 'Gagal membaca file lokal.'];
        }
        return $this->putContent($body, $objectKey, $contentType, $cacheControl);
    }

    /**
     * Mengunggah konten biner/string ke S3/U3.
     *
     * @return array{ok: bool, url?: string, key?: string, error?: string}
     */
    public function putContent(string $body, string $objectKey, string $contentType = 'application/octet-stream', string $cacheControl = 'public, max-age=31536000, immutable'): array
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return ['ok' => false, 'error' => 'Penyimpanan S3/U3 belum aktif atau konfigurasi belum lengkap.'];
        }

        $cleanKey = ltrim($objectKey, '/');
        $encodedKey = implode('/', array_map('rawurlencode', explode('/', $cleanKey)));
        $canonicalUri = '/' . rawurlencode($cfg['bucket']) . '/' . $encodedKey;
        $url = $cfg['endpoint'] . $canonicalUri;

        $parsed = parse_url($cfg['endpoint']);
        $host = (string) ($parsed['host'] ?? '');
        if (!empty($parsed['port'])) {
            $host .= ':' . $parsed['port'];
        }

        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $body);

        $headers = [
            'cache-control' => $cacheControl,
            'content-type' => $contentType,
            'host' => $host,
            'x-amz-content-sha256' => $payloadHash,
            'x-amz-date' => $amzDate,
        ];
        ksort($headers);

        $canonicalHeaders = '';
        $signedHeaderNames = [];
        foreach ($headers as $k => $v) {
            $canonicalHeaders .= $k . ':' . trim($v) . "\n";
            $signedHeaderNames[] = $k;
        }
        $signedHeaders = implode(';', $signedHeaderNames);

        $canonicalRequest = implode("\n", [
            'PUT',
            $canonicalUri,
            '',
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = $dateStamp . '/' . $cfg['region'] . '/s3/aws4_request';
        $stringToSign = implode("\n", [
            $algorithm,
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $cfg['secret_key'], true);
        $kRegion = hash_hmac('sha256', $cfg['region'], $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $authorization = sprintf(
            '%s Credential=%s/%s, SignedHeaders=%s, Signature=%s',
            $algorithm,
            $cfg['access_key'],
            $credentialScope,
            $signedHeaders,
            $signature
        );

        $curlHeaders = [
            'Authorization: ' . $authorization,
            'Cache-Control: ' . $cacheControl,
            'Content-Type: ' . $contentType,
            'x-amz-content-sha256: ' . $payloadHash,
            'x-amz-date: ' . $amzDate,
        ];

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'error' => 'Gagal inisialisasi cURL untuk S3.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
        ]);

        $resp = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'ok' => true,
                'key' => $cleanKey,
                'url' => $this->publicUrl($cleanKey),
            ];
        }

        Logger::error('S3/U3 upload failed', [
            'key' => $cleanKey,
            'http_code' => $httpCode,
            'curl_error' => $curlErr,
            'response' => is_string($resp) ? substr($resp, 0, 300) : '',
        ]);

        return [
            'ok' => false,
            'error' => 'Gagal mengunggah ke S3/U3 (HTTP ' . $httpCode . ')' . ($curlErr !== '' ? ': ' . $curlErr : ''),
        ];
    }

    /**
     * Mengunduh objek dari S3/U3 menggunakan AWS SigV4 GET (untuk fallback baca file privat terenkripsi).
     */
    public function getObject(string $objectKey): ?string
    {
        $cfg = $this->config();
        if (!$cfg['enabled'] || !function_exists('curl_init')) {
            return null;
        }

        $cleanKey = ltrim($objectKey, '/');
        $encodedKey = implode('/', array_map('rawurlencode', explode('/', $cleanKey)));
        $canonicalUri = '/' . rawurlencode($cfg['bucket']) . '/' . $encodedKey;
        $url = $cfg['endpoint'] . $canonicalUri;

        $parsed = parse_url($cfg['endpoint']);
        $host = (string) ($parsed['host'] ?? '');
        if (!empty($parsed['port'])) {
            $host .= ':' . $parsed['port'];
        }

        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', '');

        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
        $canonicalRequest = "GET\n{$canonicalUri}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";

        $credentialScope = $dateStamp . '/' . $cfg['region'] . '/s3/aws4_request';
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $cfg['secret_key'], true);
        $kRegion = hash_hmac('sha256', $cfg['region'], $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $auth = sprintf(
            'AWS4-HMAC-SHA256 Credential=%s/%s, SignedHeaders=%s, Signature=%s',
            $cfg['access_key'],
            $credentialScope,
            $signedHeaders,
            $signature
        );

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $auth,
                'x-amz-content-sha256: ' . $payloadHash,
                'x-amz-date: ' . $amzDate,
            ],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 12,
        ]);
        $data = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($httpCode === 200 && is_string($data)) ? $data : null;
    }

    /**
     * Circuit Breaker 60 detik: memastikan Public Address S3 mengembalikan HTTP 200.
     * Jika S3 down, timeout, atau masih Private (403), otomatis mengembalikan false agar
     * seluruh gambar langsung jatuh ke penyimpanan lokal tanpa memperlambat halaman.
     */
    public function isPublicHealthy(bool $forceRefresh = false): bool
    {
        $cfg = $this->config();
        if (!$cfg['enabled']) {
            return false;
        }

        $vk = \App\Core\ValkeyClient::instance();
        $vkKey = 'td:cache:s3_health:' . md5($cfg['public_url']);
        if (!$forceRefresh && $vk->isAvailable()) {
            $cached = $vk->get($vkKey);
            if ($cached === '1' || $cached === '0') {
                return $cached === '1';
            }
        }

        $cacheFile = BASE_PATH . '/storage/cache/s3_health.json';
        if (!$forceRefresh && is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (
                is_array($decoded)
                && ($decoded['public_url'] ?? '') === $cfg['public_url']
                && (time() - (int) ($decoded['checked_at'] ?? 0)) < 300
            ) {
                $isOk = !empty($decoded['healthy']);
                if ($vk->isAvailable()) {
                    $vk->set($vkKey, $isOk ? '1' : '0', 300);
                }
                return $isOk;
            }
        }

        $healthy = false;
        if (function_exists('curl_init')) {
            $probe = $cfg['public_url'] . '/images/favicon.png';
            $ch = curl_init($probe);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_NOBODY => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_TIMEOUT => 2,
                ]);
                curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                $healthy = ($code === 200);
            }
        }

        $dir = dirname($cacheFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($cacheFile, json_encode([
            'public_url' => $cfg['public_url'],
            'healthy' => $healthy,
            'checked_at' => time(),
        ]), LOCK_EX);

        if ($vk->isAvailable()) {
            $vk->set($vkKey, $healthy ? '1' : '0', 300);
        }

        return $healthy;
    }

    /**
     * Uji koneksi penuh (Upload PUT + Uji Akses Publik GET) untuk tombol tes di /admin/settings.
     *
     * @return array{ok: bool, put_ok: bool, public_ok: bool, public_http: int, message: string}
     */
    public function testConnection(): array
    {
        $cfg = $this->config();
        if ($cfg['endpoint'] === '' || $cfg['bucket'] === '' || $cfg['access_key'] === '' || $cfg['secret_key'] === '' || $cfg['public_url'] === '') {
            return [
                'ok' => false,
                'put_ok' => false,
                'public_ok' => false,
                'public_http' => 0,
                'message' => 'Konfigurasi S3/U3 belum lengkap. Isi Endpoint, Bucket, Public Address, Access Key, dan Secret Key terlebih dahulu.',
            ];
        }

        $favicon = BASE_PATH . '/public/favicon.png';
        $putRes = is_file($favicon)
            ? $this->putFile($favicon, 'images/favicon.png', 'image/png')
            : $this->putContent('ok', 'images/healthcheck.txt', 'text/plain');

        if (empty($putRes['ok'])) {
            return [
                'ok' => false,
                'put_ok' => false,
                'public_ok' => false,
                'public_http' => 0,
                'message' => 'Koneksi upload ke S3/U3 gagal: ' . (string) ($putRes['error'] ?? 'Periksa endpoint dan kredensial.'),
            ];
        }

        $probeUrl = (string) ($putRes['url'] ?? ($cfg['public_url'] . '/images/favicon.png'));
        $ch = curl_init($probeUrl);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 5,
        ]);
        curl_exec($ch);
        $pubHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Segarkan cache Circuit Breaker
        $this->isPublicHealthy(true);

        if ($pubHttp === 200) {
            return [
                'ok' => true,
                'put_ok' => true,
                'public_ok' => true,
                'public_http' => 200,
                'message' => 'Koneksi S3/U3 berhasil penuh! Upload terverifikasi dan Public Address terbuka (HTTP 200).',
            ];
        }

        return [
            'ok' => false,
            'put_ok' => true,
            'public_ok' => false,
            'public_http' => $pubHttp,
            'message' => 'Upload ke bucket berhasil, tetapi Public Address masih mengembalikan HTTP ' . $pubHttp . '. Aktifkan Public Access pada bucket di dashboard U3/S3. Selama belum publik, gambar otomatis memakai fallback lokal.',
        ];
    }
}
