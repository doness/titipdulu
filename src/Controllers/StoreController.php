<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Repositories\ReviewRepository;
use App\Services\BadgeService;
use App\Services\SellerTierService;

/**
 * Halaman Profil Penjual Publik (/toko/{username}).
 * Menampilkan produk tersedia (active & stock > 0), tab riwayat terjual (social proof),
 * tab ulasan pembeli, tier penjual, dan badge pencapaian.
 * Produk dijeda (paused), ditolak, atau dihapus 100% disembunyikan dari publik.
 */
final class StoreController
{
    public function show(Request $request): void
    {
        $rawSlug = trim((string) ($request->params['username'] ?? ''));
        $slug = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $rawSlug) ?? '');
        if ($slug === '') {
            $this->render404();
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            SELECT id, name, email, store_slug, avatar_path, kyc_status,
                   seller_tier, official_store_name, seller_tier_plan, seller_tier_override,
                   created_at, last_login_at
            FROM users
            WHERE is_active = TRUE
              AND (
                  LOWER(COALESCE(store_slug, '')) = :s1
                  OR LOWER(SPLIT_PART(email, '@', 1)) = :s2
              )
            LIMIT 1
        ");
        $stmt->execute(['s1' => $slug, 's2' => $slug]);
        $seller = $stmt->fetch();

        if (!is_array($seller)) {
            $this->render404();
            return;
        }

        $sellerId = (int) $seller['id'];
        $tab = $request->input('tab', 'tersedia');
        if (!in_array($tab, ['tersedia', 'terjual', 'ulasan'], true)) {
            $tab = 'tersedia';
        }
        $searchQ = trim($request->input('q', ''));
        $gameFilter = trim($request->input('game', ''));

        $whereAvail = ['l.seller_id = :sid', "l.status = 'active'", 'l.stock > 0'];
        $paramsAvail = ['sid' => $sellerId];
        if ($searchQ !== '') {
            $whereAvail[] = '(LOWER(l.title) LIKE LOWER(:q1) OR LOWER(g.name) LIKE LOWER(:q2))';
            $paramsAvail['q1'] = '%' . $searchQ . '%';
            $paramsAvail['q2'] = '%' . $searchQ . '%';
        }
        if ($gameFilter !== '') {
            $whereAvail[] = 'g.slug = :gslug';
            $paramsAvail['gslug'] = $gameFilter;
        }

        $availStmt = $pdo->prepare('
            SELECT l.*,
                   g.name AS game_name,
                   g.slug AS game_slug,
                   g.genre AS game_genre,
                   g.icon_path AS game_icon_path,
                   g.accent_color AS game_accent_color,
                   cov.cover_image_id,
                   cov.cover_file_path
            FROM listings l
            JOIN games g ON g.id = l.game_id
            LEFT JOIN LATERAL (
                SELECT li.id AS cover_image_id, li.file_path AS cover_file_path
                FROM listing_images li
                WHERE li.listing_id = l.id
                ORDER BY li.sort_order ASC, li.id ASC
                LIMIT 1
            ) cov ON TRUE
            WHERE ' . implode(' AND ', $whereAvail) . '
            ORDER BY l.created_at DESC
            LIMIT 48
        ');
        $availStmt->execute($paramsAvail);
        $availableListings = $availStmt->fetchAll() ?: [];

        $catStmt = $pdo->prepare("
            SELECT DISTINCT g.slug, g.name
            FROM listings l
            JOIN games g ON g.id = l.game_id
            WHERE l.seller_id = :sid AND l.status = 'active' AND l.stock > 0
            ORDER BY g.name ASC
        ");
        $catStmt->execute(['sid' => $sellerId]);
        $sellerCategories = $catStmt->fetchAll() ?: [];

        $soldStmt = $pdo->prepare("
            SELECT l.*,
                   g.name AS game_name,
                   g.slug AS game_slug,
                   g.genre AS game_genre,
                   g.icon_path AS game_icon_path,
                   g.accent_color AS game_accent_color,
                   cov.cover_image_id,
                   cov.cover_file_path
            FROM listings l
            JOIN games g ON g.id = l.game_id
            LEFT JOIN LATERAL (
                SELECT li.id AS cover_image_id, li.file_path AS cover_file_path
                FROM listing_images li
                WHERE li.listing_id = l.id
                ORDER BY li.sort_order ASC, li.id ASC
                LIMIT 1
            ) cov ON TRUE
            WHERE l.seller_id = :sid
              AND (l.status = 'sold' OR (l.status = 'active' AND l.stock <= 0))
            ORDER BY l.updated_at DESC
            LIMIT 16
        ");
        $soldStmt->execute(['sid' => $sellerId]);
        $soldListings = $soldStmt->fetchAll() ?: [];

        $statStmt = $pdo->prepare("
            SELECT
                COUNT(*) FILTER (WHERE status = 'dikonfirmasi')::int AS completed_sales,
                COALESCE(AVG(EXTRACT(EPOCH FROM (delivered_at - paid_at)) / 60.0) FILTER (WHERE status = 'dikonfirmasi' AND delivered_at IS NOT NULL AND paid_at IS NOT NULL), 0)::float AS avg_deliver_mins
            FROM orders
            WHERE seller_id = :sid
        ");
        $statStmt->execute(['sid' => $sellerId]);
        $perf = $statStmt->fetch() ?: [];

        $reviewRepo = new ReviewRepository($pdo);
        $reviewSummary = $reviewRepo->summaryForSeller($sellerId);
        $reviews = $reviewRepo->listRecentForSeller($sellerId, 20);

        $settingSvc = new \App\Services\SettingService();
        $sellerTierCode = (string) ($seller['seller_tier'] ?? 'regular');
        $showOfficialStore = $sellerTierCode === 'official_store'
            && $settingSvc->string('feature_official_store_enabled', '0') === '1';
        $showStarSeller = $sellerTierCode === 'star_seller'
            && $settingSvc->string('feature_star_seller_enabled', '0') === '1';

        $tierInfo = (new SellerTierService($pdo, $settingSvc))->resolveForSeller($sellerId);
        $sellerBadges = (new BadgeService($pdo, $settingSvc))->forUser($sellerId, 'seller');

        $currentUser = Session::get('auth_user');
        $isOwnStore = is_array($currentUser) && (int) ($currentUser['id'] ?? 0) === $sellerId;
        $displayName = trim((string) ($seller['official_store_name'] ?? '')) !== ''
            ? (string) $seller['official_store_name']
            : (string) $seller['name'];
        $storeSlug = SellerTierService::storeSlugForUser($seller);

        View::render('store/show', [
            'pageTitle' => $displayName . ' | Toko Penjual ' . Copy::get('brand.name'),
            'metaDescription' => 'Lihat etalase produk, riwayat terjual, dan ulasan pembeli dari ' . $displayName . ' di rekening bersama Titip Dulu.',
            'seller' => $seller,
            'displayName' => $displayName,
            'storeSlug' => $storeSlug,
            'tab' => $tab,
            'searchQ' => $searchQ,
            'gameFilter' => $gameFilter,
            'availableListings' => $availableListings,
            'soldListings' => $soldListings,
            'sellerCategories' => $sellerCategories,
            'completedSales' => (int) ($perf['completed_sales'] ?? 0),
            'avgDeliverMins' => (int) round((float) ($perf['avg_deliver_mins'] ?? 0)),
            'reviewSummary' => $reviewSummary,
            'reviews' => $reviews,
            'showOfficialStore' => $showOfficialStore,
            'showStarSeller' => $showStarSeller,
            'tierInfo' => $tierInfo,
            'sellerBadges' => $sellerBadges,
            'isOwnStore' => $isOwnStore,
        ]);
    }

    private function render404(): void
    {
        http_response_code(404);
        View::render('errors/404', [
            'pageTitle' => 'Toko Tidak Ditemukan | ' . Copy::get('brand.name'),
            'metaDescription' => 'Halaman profil penjual yang kamu cari tidak ditemukan.',
            'noindex' => true,
        ]);
    }
}
