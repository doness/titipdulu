<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Services\ChatService;
use App\Services\ListingService;
use App\Services\OrderService;

final class OrderController
{
    public function index(Request $request): void
    {
        $user = Session::get('auth_user');
        $tab = $request->input('tab', 'all');
        if (!in_array($tab, ['all', 'buyer', 'seller'], true)) {
            $tab = 'all';
        }

        $orders = (new OrderRepository())->findForUser((int) $user['id'], $tab);

        View::render('orders/index', [
            'pageTitle' => Copy::get('order.list_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('order.list_sub'),
            'noindex' => true,
            'orders' => $orders,
            'tab' => $tab,
            'userId' => (int) $user['id'],
        ]);
    }

    public function showCheckout(Request $request): void
    {
        $user = Session::get('auth_user');
        $listingId = (int) ($request->params['listing_id'] ?? 0);
        $listing = $listingId > 0 ? (new ListingService())->detail($listingId, false) : null;

        if ($listing === null || ($listing['status'] ?? '') !== 'active') {
            Session::flash('warning', Copy::get('order.err_listing_unavailable'));
            Response::redirect('/jelajah');
        }

        if ((int) $listing['seller_id'] === (int) $user['id']) {
            Session::flash('warning', Copy::get('order.err_own_listing'));
            Response::redirect('/listing/' . $listingId);
        }

        $availStock = max(0, (int) ($listing['stock'] ?? 1));
        if ($availStock <= 0) {
            Session::flash('warning', 'Stok listing ini sudah habis.');
            Response::redirect('/listing/' . $listingId);
        }

        $isAkun = ((string) ($listing['type'] ?? 'item')) === 'akun';
        $allowMultiQty = !$isAkun || $availStock > 1;
        $minQty = $allowMultiQty ? max(1, (int) ($listing['min_order_qty'] ?? 1)) : 1;
        $rawReqQty = preg_replace('/\D+/', '', $request->input('qty', (string) $minQty)) ?? '';
        $reqQty = (int) ($rawReqQty !== '' ? $rawReqQty : $minQty);
        $qty = $allowMultiQty ? max($minQty, min($availStock, $reqQty)) : 1;

        $subtotal = (int) $listing['price'] * $qty;
        $breakdown = (new OrderService())->calculateBreakdown($subtotal, (int) $listing['seller_id']);

        $ga4Checkout = [
            [
                'name' => 'begin_checkout',
                'params' => [
                    'currency' => 'IDR',
                    'value' => (int) ($breakdown['buyer_total_amount'] ?? $subtotal),
                    'items' => [
                        [
                            'item_id' => 'L' . (int) $listing['id'],
                            'item_name' => mb_substr((string) $listing['title'], 0, 80),
                            'item_category' => (string) ($listing['game_name'] ?? ''),
                            'item_variant' => (string) ($listing['type'] ?? 'item'),
                            'price' => (int) $listing['price'],
                            'quantity' => $qty,
                        ]
                    ],
                ],
            ]
        ];

        View::render('orders/checkout', [
            'pageTitle' => Copy::get('order.checkout_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('order.checkout_sub'),
            'noindex' => true,
            'listing' => $listing,
            'breakdown' => $breakdown,
            'quantity' => $qty,
            'ga4Events' => $ga4Checkout,
        ]);
    }

    public function storeCheckout(Request $request): void
    {
        $user = Session::get('auth_user');
        $listingId = (int) ($request->params['listing_id'] ?? 0);

        $result = (new OrderService())->createOrder((int) $user['id'], $listingId, $request->post);
        if (!$result['ok']) {
            Session::flashOldInput($request->post);
            Session::flash('danger', (string) ($result['error'] ?? Copy::get('errors.server_error')));
            Response::redirect('/checkout/' . $listingId);
        }

        Response::redirect((string) $result['checkout_url']);
    }

    public function show(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $orderRepo = new OrderRepository();
        $order = $orderRepo->findByCode($code);

        if ($order === null) {
            http_response_code(404);
            View::render('pages/404', [
                'pageTitle' => Copy::get('errors.not_found_title'),
                'metaDescription' => Copy::get('errors.not_found_desc'),
                'noindex' => true,
            ]);
            return;
        }

        $userId = (int) $user['id'];
        $isBuyer = (int) $order['buyer_id'] === $userId;
        $isSeller = (int) $order['seller_id'] === $userId;
        $isAdmin = ($user['role'] ?? '') === 'admin' && Session::get('admin_2fa_verified') === true;

        if (!$isBuyer && !$isSeller && !$isAdmin) {
            Session::flash('danger', Copy::get('order.err_not_found'));
            Response::redirect('/pesanan');
        }

        $events = $orderRepo->getEvents((int) $order['id']);
        $payment = (new PaymentRepository())->latestForOrder((int) $order['id']);
        $messages = (new ChatService())->listForOrder((int) $order['id']);
        $orderReview = (new \App\Repositories\ReviewRepository())->findByOrderId((int) $order['id']);

        $revealedCredentials = Session::get('_revealed_creds_' . $code);
        Session::remove('_revealed_creds_' . $code);

        $ga4OrderEvents = [];
        if ($isBuyer && in_array((string) $order['status'], ['dibayar', 'barang_dikirim', 'selesai'], true)) {
            $ga4OrderEvents[] = [
                'name' => 'purchase',
                'dedupe_key' => 'paid_' . $code,
                'params' => [
                    'transaction_id' => $code,
                    'currency' => 'IDR',
                    'value' => (int) $order['buyer_total_amount'],
                    'tax' => 0,
                    'shipping' => 0,
                    'payment_type' => (string) ($payment['method'] ?? 'qris'),
                    'items' => [
                        [
                            'item_id' => 'L' . (int) $order['listing_id'],
                            'item_name' => mb_substr((string) ($order['listing_title'] ?? 'Item'), 0, 80),
                            'item_category' => (string) ($order['game_name'] ?? ''),
                            'price' => (int) $order['item_price'],
                            'quantity' => 1,
                        ]
                    ],
                ],
            ];
        }

        View::render('orders/show', [
            'pageTitle' => Copy::get('order.detail_title') . ' #' . $code . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('order.detail_title'),
            'noindex' => true,
            'order' => $order,
            'events' => $events,
            'payment' => $payment,
            'messages' => $messages,
            'orderReview' => $orderReview,
            'isBuyer' => $isBuyer,
            'isSeller' => $isSeller,
            'isAdmin' => $isAdmin,
            'revealedCredentials' => is_string($revealedCredentials) ? $revealedCredentials : null,
            'ga4Events' => $ga4OrderEvents,
        ]);
    }

    public function deliver(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $res = (new OrderService())->markDelivered($code, (int) $user['id'], $request->post, $_FILES);

        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('order.delivered_success') : (string) $res['error']);
        Response::redirect('/pesanan/' . rawurlencode($code));
    }

    public function revealCredentials(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $res = (new OrderService())->revealCredentials($code, (int) $user['id'], $request->ip(), $request->userAgent());

        if (!$res['ok']) {
            Session::flash('danger', (string) $res['error']);
        } else {
            Session::set('_revealed_creds_' . $code, (string) $res['credentials']);
        }
        Response::redirect('/pesanan/' . rawurlencode($code));
    }

    public function confirm(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $res = (new OrderService())->confirmReceived($code, (int) $user['id'], 'buyer');

        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('order.confirm_success') : (string) $res['error']);
        Response::redirect('/pesanan/' . rawurlencode($code));
    }

    public function cancel(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $res = (new OrderService())->cancelUnpaid($code, (int) $user['id']);

        Session::flash($res['ok'] ? 'info' : 'danger', $res['ok'] ? Copy::get('order.cancelled_success') : (string) $res['error']);
        Response::redirect('/pesanan/' . rawurlencode($code));
    }

    public function sendChat(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $body = $request->input('message');

        $res = (new ChatService())->send($code, (int) $user['id'], $body, $request->ip(), $_FILES['attachment'] ?? []);
        if (!$res['ok']) {
            Session::flash('warning', (string) $res['error']);
        } elseif (!empty($res['was_censored'])) {
            Session::flash('warning', Copy::get('chat.censored_notice'));
        }
        Response::redirect('/pesanan/' . rawurlencode($code) . '#chat');
    }

    public function submitReview(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $rating = (int) $request->input('rating');
        $comment = $request->input('comment');

        $res = (new \App\Services\ReviewService())->submitReview($code, (int) $user['id'], $rating, $comment);
        Session::flash(
            $res['ok'] ? 'success' : 'danger',
            $res['ok'] ? 'Terima kasih, rating dan ulasanmu untuk penjual sudah tersimpan.' : (string) $res['error']
        );
        Response::redirect('/pesanan/' . rawurlencode($code));
    }

    public function openDispute(Request $request): void
    {
        $user = Session::get('auth_user');
        $code = (string) ($request->params['code'] ?? '');
        $reason = $request->input('reason');

        $res = (new \App\Services\DisputeService())->openDispute($code, (int) $user['id'], $reason, $_FILES);
        Session::flash($res['ok'] ? 'warning' : 'danger', $res['ok'] ? Copy::get('dispute.opened_success') : (string) $res['error']);
        Response::redirect('/pesanan/' . rawurlencode($code));
    }

    public function showPay(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = (int) $user['id'];
        $code = (string) ($request->params['code'] ?? '');
        $order = (new \App\Repositories\OrderRepository())->findByCode($code);

        if ($order === null || (int) $order['buyer_id'] !== $uid) {
            Session::flash('danger', Copy::get('order.err_not_found'));
            Response::redirect('/pesanan');
        }

        if ((string) $order['status'] !== 'dibuat') {
            Response::redirect('/pesanan/' . rawurlencode($code));
        }

        $activePayment = (new \App\Repositories\PaymentRepository())->latestActiveForOrder((int) $order['id']);
        $choosingMethod = $activePayment === null || $request->input('ganti') === '1';

        $ga4PayEvents = [
            [
                'name' => 'view_payment_page',
                'params' => [
                    'order_code' => $code,
                    'currency' => 'IDR',
                    'value' => (int) $order['buyer_total_amount'],
                    'game_name' => (string) ($order['game_name'] ?? ''),
                ],
            ]
        ];

        View::render('orders/pay', [
            'pageTitle' => 'Pembayaran Pesanan #' . $code . ' | ' . Copy::get('brand.name'),
            'metaDescription' => 'Pilih metode pembayaran QRIS, Virtual Account, atau E-Wallet di Titip Dulu.',
            'noindex' => true,
            'order' => $order,
            'payment' => $activePayment,
            'choosingMethod' => $choosingMethod,
            'ga4Events' => $ga4PayEvents,
        ]);
    }

    public function selectPayMethod(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = (int) $user['id'];
        $code = (string) ($request->params['code'] ?? '');
        $method = strtolower(trim($request->input('method')));
        $bankCode = $request->input('bank_code');

        if ($method === 'va') {
            $order = (new \App\Repositories\OrderRepository())->findByCode($code);
            if ($order !== null && (int) ($order['buyer_total_amount'] ?? 0) < 10000) {
                Session::flash('warning', 'Virtual Account hanya tersedia untuk total pembayaran minimal Rp 10.000. Silakan gunakan QRIS atau E-Wallet.');
                Response::redirect('/bayar/' . rawurlencode($code) . '?ganti=1');
            }
        }

        $res = (new \App\Services\PaymentService())->selectMethodForOrder($code, $uid, $method, $bankCode);
        if (!$res['ok']) {
            Session::flash('danger', (string) ($res['error'] ?? Copy::get('notifications.payment_error')));
            Response::redirect('/bayar/' . rawurlencode($code) . '?ganti=1');
        }

        $payType = $method . ($bankCode !== '' ? '_' . strtolower($bankCode) : '');
        $payVal = (int) ($res['payment']['customer_pays'] ?? $res['payment']['amount'] ?? 0);
        \App\Services\AnalyticsService::pushEvent('add_payment_info', [
            'currency' => 'IDR',
            'value' => $payVal,
            'payment_type' => $payType,
            'order_code' => $code,
        ]);

        Response::redirect('/bayar/' . rawurlencode($code));
    }

    public function checkPayStatus(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = (int) $user['id'];
        $code = (string) ($request->params['code'] ?? '');

        $res = (new \App\Services\PaymentService())->checkOrderStatus($code, $uid);
        if (!empty($res['redirect'])) {
            Session::flash('success', Copy::get('notifications.buyer_paid'));
        }
        Response::json($res);
    }

    public function markNotificationsRead(Request $request): void
    {
        $user = Session::get('auth_user');
        $userId = (int) ($user['id'] ?? 0);
        $cat = $request->input('category', 'all');
        $cleanCat = in_array($cat, ['transaction', 'chat'], true) ? $cat : null;
        (new \App\Services\NotificationService())->markAllRead($userId, $cleanCat);
        Response::json(['ok' => true]);
    }
}
