<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Payment\MockGateway;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;

final class PaymentWebhookController
{
    /**
     * Health check / ping endpoint untuk verifikasi URL webhook BorderPay (GET /webhooks/borderpay).
     */
    public function borderpayPing(Request $request): void
    {
        Response::json([
            'ok' => true,
            'status' => 'webhook_ready',
            'method_expected' => 'POST',
        ], 200);
    }

    /**
     * Endpoint webhook BorderPay (POST /webhooks/borderpay).
     * Idempotent, memverifikasi token + memanggil GET /payments/{reference}, lalu membalas 200.
     */
    public function borderpay(Request $request): void
    {
        $rawBody = (string) file_get_contents('php://input');
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        $normalizedHeaders = [];
        foreach ($headers as $k => $v) {
            $normalizedHeaders[strtolower((string) $k)] = (string) $v;
        }
        // Fallback aman untuk Nginx + PHP-FPM (aaPanel) bila getallheaders() tidak meneruskan header custom
        foreach ($_SERVER as $sk => $sv) {
            if (str_starts_with((string) $sk, 'HTTP_') && is_string($sv)) {
                $hName = strtolower(str_replace('_', '-', substr((string) $sk, 5)));
                if (!isset($normalizedHeaders[$hName])) {
                    $normalizedHeaders[$hName] = $sv;
                }
            }
        }

        $res = (new PaymentService())->processWebhook($rawBody, $normalizedHeaders);
        Response::json([
            'ok' => $res['ok'],
            'status' => $res['status'],
        ], $res['http_status']);
    }

    /**
     * Halaman simulasi pembayaran lokal khusus MockGateway (hanya aktif saat non-production).
     */
    public function showMockPay(Request $request): void
    {
        if (Env::isProduction()) {
            http_response_code(404);
            exit;
        }

        $reference = (string) ($request->params['reference'] ?? '');
        $payment = (new PaymentRepository())->findByReference($reference);
        if ($payment === null) {
            http_response_code(404);
            exit;
        }

        $order = (new OrderRepository())->findByIdForUpdate((int) $payment['order_id']);
        // Tidak perlu lock untuk tampilan; ambil via query cepat
        $orderStmt = \App\Core\Database::connection()->prepare('SELECT order_code, status, buyer_total_amount FROM orders WHERE id = :id');
        $orderStmt->execute(['id' => (int) $payment['order_id']]);
        $orderRow = $orderStmt->fetch() ?: [];

        View::render('orders/mock_pay', [
            'pageTitle' => Copy::get('order.mock_pay_title'),
            'metaDescription' => Copy::get('order.mock_pay_sub'),
            'noindex' => true,
            'payment' => $payment,
            'order' => $orderRow,
        ]);
    }

    /**
     * Memicu simulasi webhook MockGateway lalu mengarahkan ke return URL halaman pesanan.
     */
    public function processMockPay(Request $request): void
    {
        if (Env::isProduction()) {
            http_response_code(404);
            exit;
        }

        $reference = (string) ($request->params['reference'] ?? '');
        $action = $request->input('sim_action', 'paid');
        $payment = (new PaymentRepository())->findByReference($reference);
        if ($payment === null) {
            http_response_code(404);
            exit;
        }

        if ($action === 'mismatch') {
            MockGateway::setTestOverride($reference, 'paid', max(1000, (int) $payment['amount'] - 1000), 'qris_mock');
        } else {
            MockGateway::setTestOverride($reference, 'paid', (int) $payment['amount'], 'qris_mock');
        }

        $token = Env::get('BORDERPAY_WEBHOOK_TOKEN', 'placeholder_webhook_token');
        $res = (new PaymentService())->processWebhook(
            json_encode(['reference' => $reference], JSON_UNESCAPED_SLASHES) ?: '{}',
            ['X-Webhook-Token' => $token],
            new MockGateway()
        );
        MockGateway::clearOverrides();

        $orderStmt = \App\Core\Database::connection()->prepare('SELECT order_code FROM orders WHERE id = :id');
        $orderStmt->execute(['id' => (int) $payment['order_id']]);
        $orderCode = (string) $orderStmt->fetchColumn();

        if ($res['status'] === 'paid') {
            Session::flash('success', Copy::get('notifications.buyer_paid'));
        } elseif ($res['status'] === 'amount_mismatch') {
            Session::flash('warning', Copy::get('notifications.payment_error'));
        }

        Response::redirect('/pesanan/' . rawurlencode($orderCode));
    }
}
