<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Repositories\OrderRepository;
use App\Repositories\ReviewRepository;

final class ReviewService
{
    private ReviewRepository $reviews;
    private OrderRepository $orders;

    public function __construct(?ReviewRepository $reviews = null, ?OrderRepository $orders = null)
    {
        $this->reviews = $reviews ?? new ReviewRepository();
        $this->orders = $orders ?? new OrderRepository();
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function submitReview(string $orderCode, int $buyerId, int $rating, string $rawComment): array
    {
        $order = $this->orders->findByCode($orderCode);
        if ($order === null || (int) $order['buyer_id'] !== $buyerId) {
            return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
        }
        if ((string) $order['status'] !== 'dikonfirmasi') {
            return ['ok' => false, 'error' => 'Rating penjual hanya bisa diberikan setelah pesanan selesai.'];
        }
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'error' => 'Pilih nilai bintang antara 1 sampai 5.'];
        }

        $existing = $this->reviews->findByOrderId((int) $order['id']);
        if ($existing !== null) {
            return ['ok' => false, 'error' => 'Kamu sudah memberikan rating untuk pesanan ini.'];
        }

        $comment = trim($rawComment);
        if (mb_strlen($comment) > 500) {
            return ['ok' => false, 'error' => 'Ulasan maksimal 500 karakter.'];
        }

        $this->reviews->create(
            (int) $order['id'],
            (int) $order['listing_id'],
            (int) $order['seller_id'],
            $buyerId,
            $rating,
            $comment !== '' ? $comment : null
        );

        return ['ok' => true];
    }

    public static function maskBuyerName(string $name): string
    {
        $clean = trim($name);
        $len = mb_strlen($clean);
        if ($len <= 2) {
            return $len === 0 ? 'Pembeli' : mb_substr($clean, 0, 1) . '***';
        }
        return mb_substr($clean, 0, 1) . '***' . mb_substr($clean, -1);
    }
}
