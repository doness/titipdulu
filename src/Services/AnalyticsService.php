<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Logger;
use App\Core\Session;

/**
 * Pusat pelacakan Google Analytics 4 (GA4) untuk Full-Funnel & Retargeting.
 *
 * Prinsip privasi & keamanan:
 * - Tidak pernah mengirim PII (nama asli, email, HP, NIK, rekening bank).
 * - user_id menggunakan hash HMAC-SHA256 satu arah berbasis APP_KEY.
 * - Mendukung antrean event one-shot lintas redirect (Session) dan
 *   Server-Side GA4 Measurement Protocol untuk konversi pembayaran lunas.
 */
final class AnalyticsService
{
    private const SESSION_KEY = '_ga4_queued_events';

    public static function pseudonymizedUserId(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        $secret = Env::get('APP_KEY', 'titipdulu-default-key');
        return 'td_' . substr(hash_hmac('sha256', 'ga4_uid_' . $userId, $secret), 0, 16);
    }

    /**
     * @param array<string, mixed>|null $user
     * @return array<string, string>
     */
    public static function userProperties(?array $user): array
    {
        if (!is_array($user) || empty($user['id'])) {
            return [
                'is_logged_in' => 'no',
                'user_role' => 'guest',
                'kyc_verified' => 'no',
            ];
        }

        $role = (string) ($user['role'] ?? 'buyer');
        if (!in_array($role, ['buyer', 'seller', 'admin'], true)) {
            $role = 'buyer';
        }

        return [
            'is_logged_in' => 'yes',
            'user_role' => $role,
            'kyc_verified' => (($user['kyc_status'] ?? '') === 'verified') ? 'yes' : 'no',
        ];
    }

    /**
     * Memasukkan event GA4 one-shot ke Session agar otomatis terkirim setelah redirect.
     *
     * @param array<string, mixed> $params
     */
    public static function pushEvent(string $name, array $params = [], ?string $dedupeKey = null): void
    {
        $cleanName = preg_replace('/[^a-z0-9_]/i', '', $name) ?? '';
        if ($cleanName === '') {
            return;
        }
        $queue = Session::get(self::SESSION_KEY, []);
        if (!is_array($queue)) {
            $queue = [];
        }
        if (count($queue) >= 12) {
            array_shift($queue);
        }
        $entry = [
            'name' => $cleanName,
            'params' => $params,
        ];
        if ($dedupeKey !== null && $dedupeKey !== '') {
            $entry['dedupe_key'] = $dedupeKey;
        }
        $queue[] = $entry;
        Session::set(self::SESSION_KEY, $queue);
    }

    /**
     * Mengambil dan menghapus seluruh antrean event one-shot dari Session.
     *
     * @return list<array<string, mixed>>
     */
    public static function consumeEvents(): array
    {
        $queue = Session::get(self::SESSION_KEY, []);
        Session::remove(self::SESSION_KEY);
        return is_array($queue) ? array_values($queue) : [];
    }

    /**
     * Mengirim event konversi pembayaran (purchase / ad_topup_purchase) langsung dari server
     * ke GA4 Measurement Protocol agar konversi QRIS/VA tidak hilang saat pembeli menutup tab.
     *
     * Non-blocking secara efektif (timeout ketat 2 detik, error hanya dicatat ke log).
     *
     * @param list<array<string, mixed>> $items
     */
    public static function sendServerPurchase(
        string $transactionId,
        int $value,
        string $paymentType = 'qris',
        array $items = [],
        ?int $userId = null,
        string $eventName = 'purchase'
    ): void {
        try {
            $settings = new SettingService();
            $measurementId = trim($settings->string('ga4_id', Env::get('GA4_ID', '')));
            $apiSecret = trim($settings->secret('ga4_api_secret_enc', 'GA4_API_SECRET'));
            if ($measurementId === '' || $apiSecret === '') {
                return;
            }

            $uidHash = ($userId !== null && $userId > 0) ? self::pseudonymizedUserId($userId) : '';
            $clientId = $uidHash !== ''
                ? substr(hash('sha256', 'cid_' . $uidHash), 0, 10) . '.' . substr((string) abs(crc32($uidHash)), 0, 10)
                : substr(hash('sha256', 'tx_' . $transactionId), 0, 10) . '.' . time();

            $eventParams = [
                'transaction_id' => $transactionId,
                'currency' => 'IDR',
                'value' => $value,
                'tax' => 0,
                'shipping' => 0,
                'payment_type' => $paymentType !== '' ? strtolower($paymentType) : 'qris',
                'engagement_time_msec' => 100,
            ];
            if ($items !== []) {
                $eventParams['items'] = $items;
            }

            $payload = [
                'client_id' => $clientId,
                'non_personalized_ads' => false,
                'events' => [[
                    'name' => $eventName,
                    'params' => $eventParams,
                ]],
            ];
            if ($uidHash !== '') {
                $payload['user_id'] = $uidHash;
            }

            $url = 'https://www.google-analytics.com/mp/collect?measurement_id='
                . rawurlencode($measurementId)
                . '&api_secret=' . rawurlencode($apiSecret);

            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($body)) {
                return;
            }

            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                if ($ch !== false) {
                    curl_setopt_array($ch, [
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => $body,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_CONNECTTIMEOUT => 2,
                        CURLOPT_TIMEOUT => 2,
                    ]);
                    curl_exec($ch);
                    curl_close($ch);
                }
            }
        } catch (\Throwable $e) {
            Logger::warning('GA4 Measurement Protocol send skipped', ['message' => $e->getMessage()]);
        }
    }
}
