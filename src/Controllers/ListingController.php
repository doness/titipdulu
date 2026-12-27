<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AttributeSchemaService;
use App\Services\GameService;
use App\Services\ListingService;
use App\Services\ReportService;

final class ListingController
{
    public function browse(Request $request): void
    {
        $gameService = new GameService();
        $listingService = new ListingService();
        $schemaService = new AttributeSchemaService();

        $games = $gameService->activeGames();
        $result = $listingService->browse($request->query);
        $promotedIds = [];
        foreach ($result['items'] as $it) {
            if ((int) ($it['active_bid'] ?? 0) > 0) {
                $promotedIds[] = (int) $it['id'];
            }
        }
        if ($promotedIds !== []) {
            (new \App\Services\AdService())->recordListingImpressions($promotedIds);
        }
        $selectedGame = $result['selected_game'];
        $filterableFields = is_array($selectedGame)
            ? $schemaService->filterableFields($selectedGame['attribute_schema'] ?? [])
            : [];

        $ga4Events = [];
        $listItems = [];
        foreach (array_slice($result['items'], 0, 12) as $idx => $it) {
            $listItems[] = [
                'item_id' => 'L' . (int) $it['id'],
                'item_name' => mb_substr((string) ($it['title'] ?? ''), 0, 80),
                'item_category' => (string) ($it['game_name'] ?? ''),
                'item_variant' => (string) ($it['type'] ?? 'item'),
                'price' => (int) ($it['price'] ?? 0),
                'index' => $idx + 1,
            ];
        }
        $ga4Events[] = [
            'name' => 'view_item_list',
            'params' => [
                'item_list_id' => is_array($selectedGame) ? 'game_' . (string) $selectedGame['slug'] : 'katalog_semua',
                'item_list_name' => is_array($selectedGame) ? (string) $selectedGame['name'] : 'Semua Katalog',
                'items' => $listItems,
            ],
        ];
        $searchTerm = trim((string) ($result['filters']['q'] ?? ''));
        if ($searchTerm !== '') {
            $ga4Events[] = [
                'name' => 'search',
                'params' => [
                    'search_term' => mb_substr($searchTerm, 0, 100),
                    'game_slug' => is_array($selectedGame) ? (string) $selectedGame['slug'] : 'all',
                    'results_count' => (int) $result['total'],
                ],
            ];
        }

        View::render('listings/browse', [
            'pageTitle' => is_array($selectedGame)
                ? Copy::get('meta.browse_game_title', ['game' => (string) $selectedGame['name']])
                : Copy::get('meta.browse_title'),
            'metaDescription' => Copy::get('meta.browse_desc'),
            'canonicalPath' => '/jelajah',
            'games' => $games,
            'selectedGame' => $selectedGame,
            'filterableFields' => $filterableFields,
            'filters' => $result['filters'],
            'listings' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'totalPages' => $result['total_pages'],
            'rawQuery' => $request->query,
            'ga4Events' => $ga4Events,
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) ($request->params['id'] ?? 0);
        $listing = $id > 0 ? (new ListingService())->detail($id) : null;

        if ($listing === null) {
            http_response_code(404);
            View::render('pages/404', [
                'pageTitle' => Copy::get('errors.not_found_title'),
                'metaDescription' => Copy::get('errors.not_found_desc'),
                'noindex' => true,
            ]);
            return;
        }

        $currentUser = Session::get('auth_user');
        $isOwner = is_array($currentUser) && (int) ($currentUser['id'] ?? 0) === (int) $listing['seller_id'];
        if (($listing['status'] ?? '') !== 'active' && !$isOwner && ($currentUser['role'] ?? '') !== 'admin') {
            http_response_code(404);
            View::render('pages/404', [
                'pageTitle' => Copy::get('errors.not_found_title'),
                'metaDescription' => Copy::get('errors.not_found_desc'),
                'noindex' => true,
            ]);
            return;
        }

        if (!$isOwner && ($listing['status'] ?? '') === 'active') {
            (new \App\Services\AdService())->recordListingClick((int) $listing['id']);
        }

        $appUrl = rtrim(\App\Core\Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $related = (new \App\Repositories\ListingRepository())->search(['game_slug' => (string) $listing['game_slug']], 1, 4)['items'];
        $related = array_values(array_filter($related, static fn (array $r): bool => (int) $r['id'] !== (int) $listing['id']));

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $appUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => (string) $listing['game_name'], 'item' => $appUrl . '/game/' . (string) $listing['game_slug']],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => (string) $listing['title'], 'item' => $appUrl . '/listing/' . $listing['id']],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => (string) $listing['title'],
                'description' => mb_substr(strip_tags((string) $listing['description']), 0, 200),
                'category' => (string) $listing['game_name'],
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'IDR',
                    'price' => (int) $listing['price'],
                    'availability' => ($listing['status'] ?? '') === 'active' ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'url' => $appUrl . '/listing/' . $listing['id'],
                ],
            ],
        ];

        $reviewRepo = new \App\Repositories\ReviewRepository();
        $sellerRating = $reviewRepo->summaryForSeller((int) $listing['seller_id']);
        $sellerReviews = $reviewRepo->listRecentForSeller((int) $listing['seller_id'], 5);

        $ga4ViewItem = [[
            'name' => 'view_item',
            'params' => [
                'currency' => 'IDR',
                'value' => (int) $listing['price'],
                'items' => [[
                    'item_id' => 'L' . (int) $listing['id'],
                    'item_name' => mb_substr((string) $listing['title'], 0, 80),
                    'item_category' => (string) $listing['game_name'],
                    'item_variant' => (string) ($listing['type'] ?? 'item'),
                    'price' => (int) $listing['price'],
                ]],
            ],
        ]];

        View::render('listings/show', [
            'pageTitle' => (string) $listing['title'] . ' | ' . Copy::get('brand.name'),
            'metaDescription' => mb_substr(strip_tags((string) $listing['description']), 0, 155),
            'canonicalPath' => '/listing/' . $listing['id'],
            'listing' => $listing,
            'isOwner' => $isOwner,
            'relatedListings' => array_slice($related, 0, 3),
            'sellerRating' => $sellerRating,
            'sellerReviews' => $sellerReviews,
            'jsonLdBlocks' => $jsonLd,
            'ga4Events' => $ga4ViewItem,
        ]);
    }

    public function sellerIndex(Request $request): void
    {
        $user = Session::get('auth_user');
        $listings = (new ListingService())->sellerListings((int) $user['id']);

        View::render('listings/seller_index', [
            'pageTitle' => Copy::get('listing.my_listings_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('listing.my_listings_sub'),
            'noindex' => true,
            'listings' => $listings,
        ]);
    }

    public function createForm(Request $request): void
    {
        $games = (new GameService())->activeGames();
        $selectedGameId = (int) ($request->input('game_id') ?: (Session::old('game_id') ?: ($games[0]['id'] ?? 0)));

        View::render('listings/form', [
            'pageTitle' => Copy::get('listing.create_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('listing.create_sub'),
            'noindex' => true,
            'isEdit' => false,
            'games' => $games,
            'selectedGameId' => $selectedGameId,
            'listing' => null,
            'errors' => Session::get('_listing_errors', []),
        ]);
        Session::remove('_listing_errors');
    }

    public function store(Request $request): void
    {
        $user = Session::get('auth_user');
        $result = (new ListingService())->create((int) $user['id'], $request->post, $_FILES);

        if (!$result['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_listing_errors', $result['errors']);
            Response::redirect('/jual/baru');
        }

        \App\Services\AnalyticsService::pushEvent('create_listing', [
            'item_id' => 'L' . (int) $result['id'],
            'listing_type' => (string) ($request->post['type'] ?? 'item'),
            'currency' => 'IDR',
            'value' => (int) preg_replace('/\D+/', '', (string) ($request->post['price'] ?? '0')),
        ]);
        Session::flash('success', Copy::get('listing.created_success'));
        Response::redirect('/listing/' . $result['id']);
    }

    public function editForm(Request $request): void
    {
        $user = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $listing = $id > 0 ? (new ListingService())->detail($id, false) : null;

        if ($listing === null || (int) $listing['seller_id'] !== (int) $user['id']) {
            Session::flash('danger', Copy::get('listing.err_not_found'));
            Response::redirect('/jual');
        }

        $games = (new GameService())->activeGames();

        View::render('listings/form', [
            'pageTitle' => Copy::get('listing.edit_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('listing.edit_title'),
            'noindex' => true,
            'isEdit' => true,
            'games' => $games,
            'selectedGameId' => (int) $listing['game_id'],
            'listing' => $listing,
            'errors' => Session::get('_listing_errors', []),
        ]);
        Session::remove('_listing_errors');
    }

    public function update(Request $request): void
    {
        $user = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $result = (new ListingService())->update($id, (int) $user['id'], $request->post, $_FILES);

        if (!$result['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_listing_errors', $result['errors']);
            Response::redirect('/jual/' . $id . '/edit');
        }

        Session::flash('success', Copy::get('listing.updated_success'));
        Response::redirect('/listing/' . $id);
    }

    public function delete(Request $request): void
    {
        $user = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        (new ListingService())->delete($id, (int) $user['id']);

        Session::flash('info', Copy::get('listing.deleted_success'));
        Response::redirect('/jual');
    }

    public function report(Request $request): void
    {
        $user = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $reason = $request->input('reason');
        $details = $request->input('details');

        $result = (new ReportService())->submit($id, (int) $user['id'], $reason, $details);
        Session::flash($result['ok'] ? 'success' : 'warning', $result['message']);
        Response::redirect('/listing/' . $id);
    }

    /**
     * Endpoint JSON untuk live search suggestion di navbar (GET /api/search-suggest?q=...).
     */
    public function searchSuggest(Request $request): void
    {
        $q = trim($request->input('q'));
        if (mb_strlen($q) < 2) {
            Response::json(['games' => [], 'listings' => [], 'query' => $q]);
            return;
        }

        $pdo = \App\Core\Database::connection();
        $base = Request::basePath();
        $like = '%' . $q . '%';

        $gStmt = $pdo->prepare('
            SELECT slug, name, icon_path, platforms
            FROM games
            WHERE is_active = TRUE AND (LOWER(name) LIKE LOWER(:q1) OR LOWER(slug) LIKE LOWER(:q2))
            ORDER BY sort_order ASC, name ASC
            LIMIT 4
        ');
        $gStmt->execute(['q1' => $like, 'q2' => $like]);
        $games = [];
        foreach ($gStmt->fetchAll() ?: [] as $row) {
            $icon = (string) ($row['icon_path'] ?? '');
            $games[] = [
                'name' => (string) $row['name'],
                'url' => $base . '/jelajah?game=' . rawurlencode((string) $row['slug']),
                'icon' => $icon !== '' ? $base . $icon : '',
                'platforms' => json_decode((string) ($row['platforms'] ?? '["mobile"]'), true) ?: ['mobile'],
            ];
        }

        $lStmt = $pdo->prepare("
            SELECT l.id, l.title, l.price, l.type, l.city,
                   g.name AS game_name, g.icon_path AS game_icon_path
            FROM listings l
            JOIN games g ON g.id = l.game_id
            WHERE l.status = 'active' AND g.is_active = TRUE
              AND (LOWER(l.title) LIKE LOWER(:q1) OR LOWER(g.name) LIKE LOWER(:q2) OR LOWER(COALESCE(l.city, '')) LIKE LOWER(:q3))
            ORDER BY l.created_at DESC
            LIMIT 5
        ");
        $lStmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);
        $listings = [];
        foreach ($lStmt->fetchAll() ?: [] as $row) {
            $icon = (string) ($row['game_icon_path'] ?? '');
            $listings[] = [
                'title' => (string) $row['title'],
                'game_name' => (string) $row['game_name'],
                'price_formatted' => \App\Core\Formatter::rupiah((int) $row['price']),
                'url' => $base . '/listing/' . (int) $row['id'],
                'icon' => $icon !== '' ? $base . $icon : '',
            ];
        }

        Response::json([
            'query' => $q,
            'games' => $games,
            'listings' => $listings,
            'all_url' => $base . '/jelajah?q=' . rawurlencode($q),
        ]);
    }

    public function chat(Request $request): void
    {
        $user = Session::get('auth_user');
        $userId = (int) ($user['id'] ?? 0);
        $listingId = (int) ($request->params['id'] ?? 0);
        $listing = $listingId > 0 ? (new ListingService())->detail($listingId) : null;
        if ($listing === null) {
            http_response_code(404);
            View::render('pages/404', [
                'pageTitle' => Copy::get('errors.not_found_title'),
                'metaDescription' => Copy::get('errors.not_found_desc'),
                'noindex' => true,
            ]);
            return;
        }

        $sellerId = (int) $listing['seller_id'];
        $isSellerView = $userId === $sellerId;

        // Jika pembeli sudah punya pesanan aktif untuk listing ini, arahkan langsung ke chat pesanan
        if (!$isSellerView) {
            $pdo = \App\Core\Database::connection();
            $ordStmt = $pdo->prepare("
                SELECT order_code FROM orders
                WHERE listing_id = :lid AND buyer_id = :bid AND status IN ('dibuat', 'dibayar', 'barang_dikirim', 'sengketa')
                ORDER BY id DESC LIMIT 1
            ");
            $ordStmt->execute(['lid' => $listingId, 'bid' => $userId]);
            $activeCode = $ordStmt->fetchColumn();
            if (is_string($activeCode) && $activeCode !== '') {
                Response::redirect('/pesanan/' . rawurlencode($activeCode) . '#chat');
            }
        }

        $repo = new \App\Repositories\InquiryRepository();
        $sellerThreads = [];
        $targetBuyerId = $userId;
        $targetBuyerName = (string) ($user['name'] ?? 'Pembeli');

        if ($isSellerView) {
            $sellerThreads = $repo->listBuyersForListing($listingId, $sellerId);
            $requestedBuyer = (int) $request->input('pembeli', '0');
            $targetBuyerId = 0;
            foreach ($sellerThreads as $th) {
                if ($requestedBuyer > 0 && (int) $th['buyer_id'] === $requestedBuyer) {
                    $targetBuyerId = (int) $th['buyer_id'];
                    $targetBuyerName = (string) $th['buyer_name'];
                    break;
                }
            }
            if ($targetBuyerId === 0 && !empty($sellerThreads)) {
                $targetBuyerId = (int) $sellerThreads[0]['buyer_id'];
                $targetBuyerName = (string) $sellerThreads[0]['buyer_name'];
            }
        }

        $messages = $targetBuyerId > 0 ? $repo->listThread($listingId, $targetBuyerId) : [];

        View::render('listings/chat', [
            'pageTitle' => 'Tanya Penjual · ' . (string) $listing['title'] . ' | ' . Copy::get('brand.name'),
            'metaDescription' => 'Chat tanya penjual sebelum checkout.',
            'noindex' => true,
            'listing' => $listing,
            'messages' => $messages,
            'sellerThreads' => $sellerThreads,
            'isSellerView' => $isSellerView,
            'targetBuyerId' => $targetBuyerId,
            'targetBuyerName' => $targetBuyerName,
        ]);
    }

    public function sendChat(Request $request): void
    {
        $user = Session::get('auth_user');
        $userId = (int) ($user['id'] ?? 0);
        $listingId = (int) ($request->params['id'] ?? 0);
        $buyerId = (int) $request->input('buyer_id', (string) $userId);
        if ($buyerId <= 0) {
            $buyerId = $userId;
        }

        $res = (new \App\Services\InquiryService())->send($listingId, $buyerId, $userId, $request->input('message'), $request->ip());
        if (!$res['ok']) {
            Session::flash('warning', (string) $res['error']);
        } else {
            if ($userId === $buyerId) {
                \App\Services\AnalyticsService::pushEvent('contact_seller', [
                    'item_id' => 'L' . $listingId,
                ]);
            }
            if (!empty($res['was_censored'])) {
                Session::flash('warning', Copy::get('chat.censored_notice'));
            }
        }

        $suffix = $userId !== $buyerId ? '?pembeli=' . $buyerId : '';
        Response::redirect('/listing/' . $listingId . '/chat' . $suffix);
    }

    public function inquiriesIndex(Request $request): void
    {
        $user = Session::get('auth_user');
        $userId = (int) ($user['id'] ?? 0);
        $threads = (new \App\Repositories\InquiryRepository())->listThreadsForUser($userId);

        View::render('listings/inquiries', [
            'pageTitle' => 'Chat Tanya Penjual | ' . Copy::get('brand.name'),
            'metaDescription' => 'Daftar percakapan tanya jawab sebelum checkout.',
            'noindex' => true,
            'threads' => $threads,
            'userId' => $userId,
        ]);
    }
}
