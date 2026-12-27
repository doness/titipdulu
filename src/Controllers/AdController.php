<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\WalletRepository;
use App\Services\AdService;

final class AdController
{
    public function index(Request $request): void
    {
        $svc = new AdService();
        if (!$svc->isEnabled()) {
            Session::flash('info', 'Fitur Iklan & Boost Listing sedang dinonaktifkan oleh admin.');
            Response::redirect('/akun');
        }

        $user = Session::get('auth_user');
        $uid = (int) $user['id'];
        $adWallet = $svc->getOrCreateAdWallet($uid);
        $sellerWallet = (new WalletRepository())->findByUserId($uid) ?? ['available_balance' => 0, 'pending_balance' => 0];

        $pdo = Database::connection();
        $listingsStmt = $pdo->prepare("
            SELECT l.id, l.title, l.price, l.game_id, g.name AS game_name
            FROM listings l
            JOIN games g ON g.id = l.game_id
            WHERE l.seller_id = :sid AND l.status = 'active'
            ORDER BY l.created_at DESC
            LIMIT 100
        ");
        $listingsStmt->execute(['sid' => $uid]);
        $activeListings = $listingsStmt->fetchAll() ?: [];

        $uRow = (new \App\Repositories\UserRepository())->findById($uid) ?? $user;

        View::render('ads/index', [
            'pageTitle' => 'Iklan & Boost Listing | ' . Copy::get('brand.name'),
            'metaDescription' => 'Isi saldo iklan dan tingkatkan posisi listing kamu di urutan teratas Titip Dulu.',
            'noindex' => true,
            'user' => $uRow,
            'adWallet' => $adWallet,
            'sellerWallet' => $sellerWallet,
            'activeListings' => $activeListings,
            'campaigns' => $svc->listSellerCampaigns($uid),
            'topups' => $svc->listSellerTopups($uid),
            'leaderboard' => $svc->getActiveLeaderboard(),
            'minBid' => $svc->minBidPerDay(),
            'minTopup' => $svc->minTopup(),
        ]);
    }

    public function transferFromWallet(Request $request): void
    {
        $user = Session::get('auth_user');
        $amount = (int) preg_replace('/\D+/', '', $request->input('amount'));
        $res = (new AdService())->transferFromSellerWallet((int) $user['id'], $amount, $request->ip(), $request->userAgent());
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Saldo Dompet berhasil dipindahkan ke Saldo Iklan tanpa biaya admin.' : (string) $res['error']);
        Response::redirect('/iklan');
    }

    public function createTopup(Request $request): void
    {
        $user = Session::get('auth_user');
        $amount = (int) preg_replace('/\D+/', '', $request->input('amount'));
        $method = $request->input('method');
        $bankCode = $request->input('bank_code');

        $res = (new AdService())->createBorderPayTopup((int) $user['id'], $amount, $method, $bankCode);
        if (!$res['ok']) {
            Session::flash('danger', (string) ($res['error'] ?? 'Gagal membuat tagihan isi saldo iklan.'));
            Response::redirect('/iklan');
        }

        Response::redirect('/iklan/topup/' . (int) $res['topup_id']);
    }

    public function showTopup(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = (int) $user['id'];
        $topupId = (int) ($request->params['id'] ?? 0);
        $svc = new AdService();
        $topup = $svc->findTopupForUser($topupId, $uid);
        if ($topup === null) {
            Session::flash('danger', 'Tagihan isi saldo iklan tidak ditemukan.');
            Response::redirect('/iklan');
        }
        if (($topup['status'] ?? '') === 'paid') {
            Session::flash('success', 'Isi saldo iklan sudah lunas dan masuk ke Saldo Iklan kamu.');
            Response::redirect('/iklan');
        }

        View::render('ads/topup_pay', [
            'pageTitle' => 'Bayar Isi Saldo Iklan #' . $topupId . ' | ' . Copy::get('brand.name'),
            'metaDescription' => 'Selesaikan pembayaran top-up saldo iklan Titip Dulu.',
            'noindex' => true,
            'topup' => $topup,
        ]);
    }

    public function checkTopupStatus(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = (int) $user['id'];
        $topupId = (int) ($request->params['id'] ?? 0);
        $svc = new AdService();
        $topup = $svc->findTopupForUser($topupId, $uid);
        if ($topup === null) {
            Response::json(['paid' => false, 'status' => 'not_found'], 404);
        }

        if (($topup['status'] ?? '') === 'paid') {
            Response::json(['paid' => true, 'status' => 'paid', 'redirect' => '/iklan']);
        }

        $settled = $svc->settleBorderPayTopup((string) $topup['reference']);
        $isPaid = ($settled['status'] ?? '') === 'paid';
        if ($isPaid) {
            \App\Services\AnalyticsService::pushEvent('ad_topup_purchase', [
                'transaction_id' => (string) $topup['reference'],
                'currency' => 'IDR',
                'value' => (int) $topup['amount'],
                'payment_type' => (string) ($topup['method'] ?? 'qris'),
            ], 'adtopup_' . (string) $topup['reference']);
            Session::flash('success', 'Pembayaran berhasil. Saldo Iklan kamu sudah bertambah.');
        }
        Response::json([
            'paid' => $isPaid,
            'status' => (string) ($settled['status'] ?? 'pending'),
            'redirect' => $isPaid ? '/iklan' : null,
        ]);
    }

    public function createCampaign(Request $request): void
    {
        $user = Session::get('auth_user');
        $listingId = (int) $request->input('listing_id', '0');
        $placement = $request->input('placement', 'both');
        $bidPerDay = (int) preg_replace('/\D+/', '', $request->input('bid_per_day'));
        $durationDays = (int) $request->input('duration_days', '3');

        $res = (new AdService())->createCampaign(
            (int) $user['id'],
            $listingId,
            $placement,
            $bidPerDay,
            $durationDays,
            $request->ip(),
            $request->userAgent()
        );
        if ($res['ok']) {
            \App\Services\AnalyticsService::pushEvent('boost_campaign_start', [
                'item_id' => 'L' . $listingId,
                'placement' => $placement,
                'bid_per_day' => $bidPerDay,
                'duration_days' => $durationDays,
                'currency' => 'IDR',
                'value' => $bidPerDay * $durationDays,
            ]);
        }
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Kampanye Boost berhasil diaktifkan. Listing kamu sekarang tampil di posisi prioritas.' : (string) $res['error']);
        Response::redirect('/iklan');
    }

    public function stopCampaign(Request $request): void
    {
        $user = Session::get('auth_user');
        $campaignId = (int) ($request->params['id'] ?? 0);
        $res = (new AdService())->stopCampaign($campaignId, (int) $user['id'], false, true, 'Dihentikan oleh penjual.', $request->ip(), $request->userAgent());
        if ($res['ok']) {
            $ref = (int) ($res['refunded'] ?? 0);
            $msg = $ref > 0
                ? 'Kampanye dihentikan. Sisa hari sebesar Rp ' . number_format($ref, 0, ',', '.') . ' dikembalikan ke Saldo Iklan.'
                : 'Kampanye berhasil dihentikan.';
            Session::flash('info', $msg);
        } else {
            Session::flash('danger', (string) ($res['error'] ?? 'Gagal menghentikan kampanye.'));
        }
        Response::redirect('/iklan');
    }

    public function trackBannerClick(Request $request): void
    {
        $id = (int) ($request->params['id'] ?? 0);
        $target = (new AdService())->recordBannerClick($id) ?? '/jelajah';
        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            header('Location: ' . $target, true, 302);
            exit;
        }
        Response::redirect($target);
    }
}
