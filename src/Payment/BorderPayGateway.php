<?php

declare(strict_types=1);

namespace App\Payment;

use App\Core\Env;
use App\Core\Logger;
use RuntimeException;

/**
 * Implementasi gateway pembayaran BorderPay (borderpay.id).
 *
 * Catatan: Bagian yang bertanda TODO bergantung pada dokumentasi resmi API BorderPay
 * (nama field request/response dan nama header verifikasi token webhook).
 */
final class BorderPayGateway implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $apiKey;
    private string $webhookToken;

    public function __construct()
    {
        $mode = strtolower(Env::get('BORDERPAY_MODE', 'test'));
        $this->baseUrl = rtrim(Env::get('BORDERPAY_BASE_URL', 'https://borderpay.id/api/v1'), '/');
        $this->apiKey = $mode === 'live'
            ? Env::get('BORDERPAY_API_KEY_LIVE')
            : Env::get('BORDERPAY_API_KEY_TEST');
        $this->webhookToken = Env::get('BORDERPAY_WEBHOOK_TOKEN');
    }

    public function createPayment(array $payload): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('API key BorderPay belum dikonfigurasi.');
        }

        $returnUrl = trim((string) ($payload['return_url'] ?? ''));
        $mode = strtolower(Env::get('BORDERPAY_MODE', 'test'));
        if ($mode === 'live' && $returnUrl !== '' && !str_starts_with(strtolower($returnUrl), 'https://')) {
            $parsed = parse_url($returnUrl);
            $host = strtolower((string) ($parsed['host'] ?? ''));
            $pathAndQuery = (string) ($parsed['path'] ?? '/') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
            if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
                $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
                if (!str_starts_with(strtolower($appUrl), 'https://') || str_contains(strtolower($appUrl), 'localhost')) {
                    $appUrl = 'https://titipdulu.com';
                }
                $returnUrl = $appUrl . '/' . ltrim($pathAndQuery, '/');
            } else {
                $returnUrl = preg_replace('/^http:\/\//i', 'https://', $returnUrl) ?? $returnUrl;
            }
        }

        $body = [
            'amount' => (int) $payload['amount'],
            'currency' => 'IDR',
            'reference_id' => (string) $payload['reference'],
            'return_url' => $returnUrl,
            'description' => (string) ($payload['description'] ?? 'Pembayaran Titip Dulu'),
        ];

        $method = strtolower(trim((string) ($payload['method'] ?? '')));
        if (in_array($method, ['qris', 'va', 'ewallet'], true)) {
            $body['method'] = $method;
        }
        $bankCode = strtoupper(trim((string) ($payload['bank_code'] ?? '')));
        if ($bankCode !== '' && in_array($method, ['va', 'ewallet'], true)) {
            $body['bank_code'] = $bankCode;
        }

        $response = $this->request('POST', '/payments', $body);

        $data = is_array($response['data'] ?? null) ? $response['data'] : $response;
        $checkoutUrl = (string) ($data['pay_url'] ?? $data['checkout_url'] ?? $data['payment_url'] ?? $data['url'] ?? '');
        $externalId = (string) ($data['id'] ?? $data['payment_id'] ?? '');
        $returnedRef = (string) ($data['reference_id'] ?? $data['reference'] ?? $payload['reference']);
        $qrString = is_string($data['qr_string'] ?? null) ? $data['qr_string'] : null;
        $vaNumber = is_string($data['va_number'] ?? null) ? $data['va_number'] : null;
        $vaBank = is_string($data['va_bank'] ?? null) ? $data['va_bank'] : ($bankCode !== '' ? $bankCode : null);
        $channelFee = (int) ($data['fee'] ?? 0);
        $customerPays = (int) ($data['customer_pays'] ?? $payload['amount']);
        $expiresAt = is_string($data['expires_at'] ?? null) ? $data['expires_at'] : null;

        if ($checkoutUrl === '' && $qrString === null && $vaNumber === null) {
            Logger::error('BorderPay createPayment response missing payment data', ['reference' => $payload['reference']]);
            throw new RuntimeException('BorderPay tidak mengembalikan instruksi pembayaran.');
        }

        return [
            'reference' => $returnedRef,
            'checkout_url' => $checkoutUrl,
            'external_id' => $externalId,
            'payment_channel' => $method !== '' ? $method : 'session',
            'qr_string' => $qrString,
            'va_number' => $vaNumber,
            'va_bank' => $vaBank,
            'channel_fee' => $channelFee,
            'customer_pays' => $customerPays,
            'expires_at' => $expiresAt,
        ];
    }

    public function getPayment(string $reference): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('API key BorderPay belum dikonfigurasi.');
        }

        $response = $this->request('GET', '/payments/' . rawurlencode($reference));

        // TODO (BorderPay API Docs): Sesuaikan mapping status (misal: paid/settled/completed) dan field amount.
        $data = is_array($response['data'] ?? null) ? $response['data'] : $response;
        $rawStatus = strtolower((string) ($data['status'] ?? 'pending'));
        $normalizedStatus = match ($rawStatus) {
            'paid', 'settled', 'completed', 'success' => 'paid',
            'expired' => 'expired',
            'failed', 'cancelled', 'canceled' => 'failed',
            default => 'pending',
        };

        return [
            'reference' => (string) ($data['reference_id'] ?? $data['reference'] ?? $reference),
            'status' => $normalizedStatus,
            'amount' => (int) ($data['amount'] ?? 0),
            'method' => (string) ($data['payment_method'] ?? $data['method'] ?? $data['type'] ?? 'borderpay'),
            'raw' => $data,
        ];
    }

    public function handleWebhook(string $rawBody, array $headers): array
    {
        if ($this->webhookToken === '') {
            return ['valid' => false];
        }

        $lowerHeaders = [];
        foreach ($headers as $k => $v) {
            $lowerHeaders[strtolower($k)] = $v;
        }

        $incomingToken = trim((string) (
            $lowerHeaders['x-borderpay-token']
            ?? $lowerHeaders['x-webhook-token']
            ?? $lowerHeaders['x-callback-token']
            ?? ''
        ));
        $expectedToken = trim($this->webhookToken);

        if ($incomingToken === '' || $expectedToken === '' || !hash_equals($expectedToken, $incomingToken)) {
            return ['valid' => false];
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return ['valid' => false];
        }

        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded;
        $reference = (string) ($data['reference_id'] ?? $data['reference'] ?? '');

        if ($reference === '') {
            return ['valid' => false];
        }

        return [
            'valid' => true,
            'reference' => $reference,
        ];
    }

    /**
     * @param array<string, mixed>|null $jsonBody
     * @return array<string, mixed>
     */
    private function request(string $method, string $endpoint, ?array $jsonBody = null): array
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Gagal menginisialisasi koneksi HTTP ke BorderPay.');
        }

        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($jsonBody !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonBody, JSON_UNESCAPED_SLASHES));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $httpCode >= 400) {
            $errBody = is_string($raw) ? json_decode($raw, true) : null;
            $apiMsg = is_array($errBody) ? (string) ($errBody['error']['message'] ?? $errBody['message'] ?? '') : '';
            Logger::error('BorderPay API request failed', [
                'method' => $method,
                'endpoint' => $endpoint,
                'http_code' => $httpCode,
                'curl_error' => $curlErr,
                'api_message' => $apiMsg,
            ]);
            $detail = $apiMsg !== '' ? ' ' . $apiMsg : '';
            throw new RuntimeException('Gagal berkomunikasi dengan BorderPay (HTTP ' . $httpCode . ').' . $detail);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Respons BorderPay bukan JSON yang valid.');
        }

        return $decoded;
    }
}
