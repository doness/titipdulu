<?php

declare(strict_types=1);

namespace App\Payment;

use App\Core\Env;
use App\Repositories\PaymentRepository;

/**
 * Gateway pembayaran simulasi untuk development dan pengujian lokal.
 * Menggunakan alur yang sama persis dengan BorderPay: redirect ke halaman bayar, lalu webhook + verifikasi getPayment().
 */
final class MockGateway implements PaymentGatewayInterface
{
    /** @var array<string, array{status: string, amount: int, method: string}> */
    private static array $overrides = [];

    public static function setTestOverride(string $reference, string $status, int $amount, string $method = 'qris'): void
    {
        self::$overrides[$reference] = [
            'status' => $status,
            'amount' => $amount,
            'method' => $method,
        ];
    }

    public static function clearOverrides(): void
    {
        self::$overrides = [];
    }

    public function createPayment(array $payload): array
    {
        $reference = (string) $payload['reference'];
        $method = strtolower(trim((string) ($payload['method'] ?? 'qris')));
        $bankCode = strtoupper(trim((string) ($payload['bank_code'] ?? '')));
        $amount = (int) ($payload['amount'] ?? 0);
        $fee = $method === 'va' ? 3500 : 0;

        return [
            'reference' => $reference,
            'checkout_url' => '/mock-pay/' . rawurlencode($reference),
            'external_id' => 'mock_' . $reference,
            'payment_channel' => $method,
            'qr_string' => $method === 'qris' ? 'TITIPDULU-MOCK-QRIS-' . $reference : null,
            'va_number' => $method === 'va' ? '8888' . substr(preg_replace('/\D/', '', md5($reference)) . '123456789012', 0, 12) : null,
            'va_bank' => $bankCode !== '' ? $bankCode : ($method === 'va' ? 'BCA' : null),
            'channel_fee' => $fee,
            'customer_pays' => $amount + $fee,
            'expires_at' => gmdate('c', time() + 3600),
        ];
    }

    public function getPayment(string $reference): array
    {
        if (isset(self::$overrides[$reference])) {
            $ov = self::$overrides[$reference];
            return [
                'reference' => $reference,
                'status' => $ov['status'],
                'amount' => $ov['amount'],
                'method' => $ov['method'],
                'raw' => array_merge(['reference' => $reference, 'source' => 'mock_override'], $ov),
            ];
        }

        $payment = (new PaymentRepository())->findByReference($reference);
        $amount = is_array($payment) ? (int) $payment['amount'] : 0;
        $status = is_array($payment) && ($payment['status'] ?? '') === 'paid' ? 'paid' : 'paid';

        return [
            'reference' => $reference,
            'status' => $status,
            'amount' => $amount,
            'method' => 'qris_mock',
            'raw' => [
                'reference' => $reference,
                'status' => $status,
                'amount' => $amount,
                'method' => 'qris_mock',
                'source' => 'mock_gateway',
            ],
        ];
    }

    public function handleWebhook(string $rawBody, array $headers): array
    {
        $expected = Env::get('BORDERPAY_WEBHOOK_TOKEN', 'placeholder_webhook_token');
        $lower = [];
        foreach ($headers as $k => $v) {
            $lower[strtolower($k)] = $v;
        }
        $incoming = (string) ($lower['x-webhook-token'] ?? '');
        if ($expected !== '' && $incoming !== '' && !hash_equals($expected, $incoming)) {
            return ['valid' => false];
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded) || empty($decoded['reference'])) {
            return ['valid' => false];
        }

        return [
            'valid' => true,
            'reference' => (string) $decoded['reference'],
        ];
    }
}
