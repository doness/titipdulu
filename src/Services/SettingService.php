<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Formatter;
use App\Repositories\SettingRepository;

final class SettingService
{
    private const VALKEY_CACHE_KEY = 'td:cache:settings_v1';
    private const VALKEY_CACHE_TTL = 300;

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    private ?SettingRepository $repo;

    public function __construct(?SettingRepository $repo = null)
    {
        $this->repo = $repo;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        if (self::$cache === null) {
            $vk = \App\Core\ValkeyClient::instance();
            if ($vk->isAvailable()) {
                $cachedJson = $vk->get(self::VALKEY_CACHE_KEY);
                if (is_string($cachedJson) && $cachedJson !== '') {
                    $decoded = json_decode($cachedJson, true);
                    if (is_array($decoded)) {
                        self::$cache = array_map('strval', $decoded);
                    }
                }
            }
        }

        if (self::$cache === null) {
            try {
                $repo = $this->repo ?? new SettingRepository();
                $this->repo = $repo;
                self::$cache = $repo->all();
                $vk = \App\Core\ValkeyClient::instance();
                if ($vk->isAvailable()) {
                    $json = json_encode(self::$cache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if ($json !== false) {
                        $vk->set(self::VALKEY_CACHE_KEY, $json, self::VALKEY_CACHE_TTL);
                    }
                }
            } catch (\Throwable) {
                self::$cache = [];
            }
        }
        $merged = array_merge(self::defaults(), self::$cache);

        // Auto-fallback ke .env jika nilai di DB kosong
        $envFallbackMap = [
            'magic_publishable_key' => 'MAGIC_PUBLISHABLE_KEY',
            'google_client_id' => 'GOOGLE_CLIENT_ID',
            'google_redirect_uri' => 'GOOGLE_REDIRECT_URI',
            'mail_driver' => 'MAIL_DRIVER',
            'smtp_host' => 'SMTP_HOST',
            'smtp_port' => 'SMTP_PORT',
            'smtp_encryption' => 'SMTP_ENCRYPTION',
            'smtp_username' => 'SMTP_USERNAME',
            'mail_from_address' => 'MAIL_FROM_ADDRESS',
            'mail_from_name' => 'MAIL_FROM_NAME',
            'admin_alert_emails' => 'ADMIN_ALERT_EMAILS',
            'ga4_id' => 'GA4_ID',
            'gtm_id' => 'GTM_ID',
            'meta_pixel_id' => 'META_PIXEL_ID',
            'tiktok_pixel_id' => 'TIKTOK_PIXEL_ID',
            's3_enabled' => 'S3_ENABLED',
            's3_backup_private_enabled' => 'S3_BACKUP_PRIVATE_ENABLED',
            's3_endpoint' => 'S3_ENDPOINT',
            's3_region' => 'S3_REGION',
            's3_bucket' => 'S3_BUCKET',
            's3_access_key' => 'S3_ACCESS_KEY',
            's3_public_url' => 'S3_PUBLIC_URL',
        ];
        foreach ($envFallbackMap as $sKey => $eKey) {
            if (trim((string) ($merged[$sKey] ?? '')) === '') {
                $envVal = trim(\App\Core\Env::get($eKey, ''));
                if ($envVal !== '') {
                    $merged[$sKey] = $envVal;
                }
            }
        }

        return $merged;
    }

    /**
     * Mengambil secret dari kolom terenkripsi DB, atau fallback ke .env bila belum ada di DB.
     */
    public function secret(string $encSettingKey, string $envKey): string
    {
        $enc = trim($this->string($encSettingKey, ''));
        if ($enc !== '') {
            try {
                return \App\Core\Crypto::decrypt($enc);
            } catch (\Throwable) {
                // fallback ke .env
            }
        }
        return trim(\App\Core\Env::get($envKey, ''));
    }

    public function int(string $key, int $default = 0): int
    {
        $all = $this->all();
        return isset($all[$key]) ? (int) $all[$key] : $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $all = $this->all();
        return $all[$key] ?? $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $all = $this->all();
        if (!isset($all[$key])) {
            return $default;
        }
        return in_array(strtolower(trim($all[$key])), ['1', 'true', 'yes', 'on'], true);
    }

    public static function clearCache(): void
    {
        self::$cache = null;
        $vk = \App\Core\ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $vk->del(self::VALKEY_CACHE_KEY);
        }
    }

    public function hydrateCopyVars(): void
    {
        $all = $this->all();
        $buyerBps = (int) ($all['buyer_fee_bps'] ?? 150);
        $buyerPctLabel = rtrim(rtrim(number_format($buyerBps / 100, 2, ',', '.'), '0'), ',');

        $holdHours = (int) ($all['hold_hours'] ?? 120);
        $holdDays = max(1, (int) round($holdHours / 24));

        Copy::setGlobalVars([
            'check_hours' => (string) ((int) ($all['check_hours'] ?? 24)),
            'hold_hours' => (string) $holdHours,
            'hold_days' => (string) $holdDays,
            'fee_percent' => (string) ((int) ($all['fee_percent'] ?? 4)),
            'fee_min' => Formatter::number((int) ($all['fee_min_amount'] ?? 3000)),
            'fee_max' => Formatter::number((int) ($all['fee_max_amount'] ?? 100000)),
            'buyer_fee_percent' => $buyerPctLabel,
            'buyer_fee_min' => Formatter::number((int) ($all['buyer_fee_min'] ?? 1500)),
            'buyer_fee_max' => Formatter::number((int) ($all['buyer_fee_max'] ?? 10000)),
            'withdrawal_fee' => Formatter::number((int) ($all['withdrawal_fee'] ?? 2500)),
            'withdrawal_free_threshold' => Formatter::number((int) ($all['withdrawal_free_threshold'] ?? 500000)),
            'deliver_hours' => (string) ((int) ($all['deliver_deadline_hours'] ?? 24)),
            'min_age' => (string) ((int) ($all['min_age'] ?? 17)),
            'pay_deadline_minutes' => (string) ((int) ($all['pay_deadline_minutes'] ?? 60)),
            'withdrawal_min' => Formatter::number((int) ($all['withdrawal_min'] ?? 50000)),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'buyer_fee_bps' => '150',
            'buyer_fee_min' => '1500',
            'buyer_fee_max' => '10000',
            'fee_percent' => '4',
            'fee_min_amount' => '3000',
            'fee_max_amount' => '100000',
            'fee_payer' => 'split',
            'auth_email_password_enabled' => '1',
            'auth_google_enabled' => '0',
            'auth_magic_link_enabled' => '1',
            'magic_publishable_key' => '',
            'magic_secret_key_enc' => '',
            'google_client_id' => '',
            'google_client_secret_enc' => '',
            'google_redirect_uri' => '',
            'kyc_require_selfie' => '1',
            'withdrawals_frozen' => '0',
            'feature_star_seller_enabled' => '0',
            'feature_official_store_enabled' => '0',
            'feature_ads_enabled' => '1',
            'ad_min_bid_per_day' => '5000',
            'ad_min_topup' => '10000',
            'admin_alert_enabled' => '1',
            'admin_alert_emails' => '',
            'chat_retention_days' => '14',
            'notification_retention_days' => '14',
            'qris_fee_percent' => '1.0',
            'ga4_id' => '',
            'ga4_api_secret_enc' => '',
            'gtm_id' => '',
            'meta_pixel_id' => '',
            'tiktok_pixel_id' => '',
            's3_enabled' => '',
            's3_backup_private_enabled' => '0',
            's3_endpoint' => '',
            's3_region' => 'auto',
            's3_bucket' => '',
            's3_access_key' => '',
            's3_secret_key_enc' => '',
            's3_public_url' => '',
            'gsc_verification' => '',
            'bing_verification' => '',
            'custom_head_code' => '',
            'custom_footer_code' => '',
            'auth_neon_url' => '',
            'mail_driver' => 'log',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_encryption' => 'tls',
            'smtp_username' => '',
            'smtp_password_enc' => '',
            'mail_from_address' => 'noreply@titipdulu.com',
            'mail_from_name' => 'Titip Dulu',
            'min_order_amount' => '15000',
            'max_order_amount' => '25000000',
            'pay_deadline_minutes' => '60',
            'deliver_deadline_hours' => '24',
            'check_hours' => '24',
            'hold_hours' => '120',
            'withdrawal_min' => '50000',
            'withdrawal_fee' => '2500',
            'withdrawal_free_threshold' => '500000',
            'withdrawal_two_approver_threshold' => '1000000',
            'min_age' => '17',
        ];
    }
}
