<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Copy;
use App\Core\Env;
use App\Core\Request;
use App\Core\View;
use App\Repositories\ListingRepository;
use App\Services\GameService;

/**
 * Controller Programmatic SEO untuk 60 halaman landing per game (/game/{slug})
 * dan 10 halaman landing kota Ingress (/game/ingress/kota/{city}).
 */
final class ProgrammaticSeoController
{
    /** @var array<string, string> */
    public const INGRESS_CITIES = [
        'jakarta' => 'Jakarta',
        'bandung' => 'Bandung',
        'surabaya' => 'Surabaya',
        'yogyakarta' => 'Yogyakarta',
        'semarang' => 'Semarang',
        'medan' => 'Medan',
        'denpasar' => 'Denpasar (Bali)',
        'makassar' => 'Makassar',
        'tangerang' => 'Tangerang',
        'bekasi' => 'Bekasi',
    ];

    public function gameLanding(Request $request): void
    {
        $slug = strtolower(trim((string) ($request->params['slug'] ?? '')));
        $gameService = new GameService();
        $game = $slug !== '' ? $gameService->findBySlug($slug) : null;

        if ($game === null) {
            http_response_code(404);
            View::render('pages/404', [
                'pageTitle' => Copy::get('errors.not_found_title'),
                'metaDescription' => Copy::get('errors.not_found_desc'),
                'noindex' => true,
            ]);
            return;
        }

        $cacheKey = 'td:cache:pseo_game:' . $slug;
        $listingsRes = Cache::getJson($cacheKey);
        if (!is_array($listingsRes)) {
            $listingsRes = (new ListingRepository())->search(['game_slug' => $slug], 1, 12);
            Cache::setJson($cacheKey, $listingsRes, 600);
        }
        $allGames = $gameService->activeGames();
        Cache::sendPublicCacheHeaders(120, 600, 1800);
        $relatedGames = [];
        foreach ($allGames as $g) {
            if ((string) $g['slug'] === $slug) {
                continue;
            }
            if ((string) ($g['genre'] ?? '') === (string) ($game['genre'] ?? '')) {
                $relatedGames[] = $g;
            }
            if (count($relatedGames) >= 6) {
                break;
            }
        }

        $gameName = (string) $game['name'];
        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $methods = is_array($game['allowed_delivery_methods'] ?? null) ? $game['allowed_delivery_methods'] : [];
        $methodLabels = array_map(static fn (string $m): string => Copy::get('listing.delivery_labels.' . $m), $methods);
        $seoParagraphs = $this->buildGameSeoParagraphs($game, $methodLabels);

        $gameFaq = [
            [
                'q' => 'Bagaimana cara beli item atau akun ' . $gameName . ' lewat rekber Titip Dulu?',
                'a' => 'Pilih listing ' . $gameName . ' yang kamu mau, bayar lewat QRIS, virtual account, atau e-wallet. Uangmu ditahan di Titip Dulu sampai penjual menyerahkan barang lewat ' . implode(', ', $methodLabels) . ' dan kamu konfirmasi.',
            ],
            [
                'q' => 'Berapa lama masa cek untuk transaksi ' . $gameName . '?',
                'a' => Copy::interpolate('Setelah penjual menandai barang dikirim, kamu memiliki {{check_hours}} jam untuk mengecek kesesuaian item atau akun ' . $gameName . '. Jika ada kendala, ajukan sengketa sebelum masa cek habis.'),
            ],
            [
                'q' => 'Kapan penjual ' . $gameName . ' menerima uang penjualan?',
                'a' => Copy::interpolate('Dana masuk ke saldo penjual setelah pembeli konfirmasi dan melewati masa tunggu H+{{hold_days}} ({{hold_hours}} jam). Minimal penarikan Rp {{withdrawal_min}} ke rekening bank terverifikasi.'),
            ],
        ];

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $appUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Katalog Game', 'item' => $appUrl . '/katalog'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $gameName, 'item' => $appUrl . '/game/' . $slug],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $f): array => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $gameFaq),
            ],
        ];

        View::render('pages/game_landing', [
            'pageTitle' => 'Rekber Jual Beli Item dan Akun ' . $gameName . ' | Titip Dulu',
            'metaDescription' => 'Jual beli item dan akun ' . $gameName . ' dengan rekening bersama Titip Dulu. Dana pembeli ditahan sampai barang diterima, metode serah terima: ' . implode(', ', $methodLabels) . '.',
            'canonicalPath' => '/game/' . $slug,
            'game' => $game,
            'listings' => $listingsRes['items'],
            'totalListings' => $listingsRes['total'],
            'relatedGames' => $relatedGames,
            'gameFaq' => $gameFaq,
            'seoParagraphs' => $seoParagraphs,
            'ingressCities' => $slug === 'ingress' ? self::INGRESS_CITIES : [],
            'jsonLdBlocks' => $jsonLd,
        ]);
    }

    public function ingressCityLanding(Request $request): void
    {
        $citySlug = strtolower(trim((string) ($request->params['city'] ?? '')));
        if (!isset(self::INGRESS_CITIES[$citySlug])) {
            http_response_code(404);
            View::render('pages/404', [
                'pageTitle' => Copy::get('errors.not_found_title'),
                'metaDescription' => Copy::get('errors.not_found_desc'),
                'noindex' => true,
            ]);
            return;
        }

        $cityName = self::INGRESS_CITIES[$citySlug];
        $searchCity = explode(' ', $cityName)[0];
        $game = (new GameService())->findBySlug('ingress');
        $cacheKey = 'td:cache:pseo_ingress_city:' . $citySlug;
        $listingsRes = Cache::getJson($cacheKey);
        if (!is_array($listingsRes)) {
            $listingsRes = (new ListingRepository())->search([
                'game_slug' => 'ingress',
                'city' => $searchCity,
            ], 1, 12);
            Cache::setJson($cacheKey, $listingsRes, 600);
        }
        Cache::sendPublicCacheHeaders(120, 600, 1800);

        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $appUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Ingress', 'item' => $appUrl . '/game/ingress'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $cityName, 'item' => $appUrl . '/game/ingress/kota/' . $citySlug],
                ],
            ],
        ];

        View::render('pages/ingress_city', [
            'pageTitle' => 'Rekber Jual Beli Item Ingress ' . $cityName . ' (Drop Capsule) | Titip Dulu',
            'metaDescription' => 'Cari XMP Burster, Resonator, Portal Shield, dan item Ingress lain di ' . $cityName . '. Serah terima tatap muka lewat Capsule dengan dana ditahan di rekening bersama Titip Dulu.',
            'canonicalPath' => '/game/ingress/kota/' . $citySlug,
            'game' => $game,
            'citySlug' => $citySlug,
            'cityName' => $cityName,
            'listings' => $listingsRes['items'],
            'allCities' => self::INGRESS_CITIES,
            'jsonLdBlocks' => $jsonLd,
            'preloadHeroImage' => '/assets/seo/seo-geo-ar.webp',
        ]);
    }

    /**
     * 256 halaman intent spesifik per game: /game/{slug}/{intent} (beli-akun, beli-item, rekber, cara-aman).
     */
    public function gameIntentLanding(Request $request): void
    {
        $slug = strtolower(trim((string) ($request->params['slug'] ?? '')));
        $intent = strtolower(trim((string) ($request->params['intent'] ?? '')));

        if (!isset(\App\Services\PseoContentService::INTENTS[$intent])) {
            $this->render404();
            return;
        }

        $game = $slug !== '' ? (new GameService())->findBySlug($slug) : null;
        if ($game === null) {
            $this->render404();
            return;
        }

        $pseo = new \App\Services\PseoContentService();
        $methods = is_array($game['allowed_delivery_methods'] ?? null) ? $game['allowed_delivery_methods'] : [];
        $methodLabels = array_map(static fn (string $m): string => Copy::get('listing.delivery_labels.' . $m), $methods);
        $stats = $pseo->gameListingStats((int) $game['id']);
        $pageData = $pseo->buildGameIntentPage($game, $intent, $methodLabels, $stats);

        $searchFilters = ['game_slug' => $slug];
        if ($intent === 'beli-akun') {
            $searchFilters['type'] = 'account';
        } elseif ($intent === 'beli-item' && !in_array($slug, \App\Services\PseoContentService::SOCMED_SLUGS, true) && !in_array(strtolower((string) ($game['genre'] ?? '')), ['akun_digital', 'ai_saas'], true)) {
            $searchFilters['type'] = 'item';
        }
        $listingsRes = (new ListingRepository())->search($searchFilters, 1, 8);
        $listings = $listingsRes['items'];
        if ($listings === []) {
            $listings = (new ListingRepository())->search(['game_slug' => $slug], 1, 8)['items'];
        }

        $gameName = (string) $game['name'];
        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $canonicalPath = '/game/' . $slug . '/' . $intent;

        $relatedLinks = [];
        foreach (\App\Services\PseoContentService::INTENTS as $iKey => $iMeta) {
            if ($iKey === $intent) {
                continue;
            }
            $relatedLinks[] = [
                'href' => '/game/' . $slug . '/' . $iKey,
                'label' => $iMeta['label'] . ' ' . $gameName,
            ];
        }
        if (in_array($slug, \App\Services\PseoContentService::POPULAR_CITY_GAMES, true)) {
            foreach (array_slice(\App\Services\PseoContentService::INDONESIAN_CITIES, 0, 5, true) as $cSlug => $cInfo) {
                $relatedLinks[] = [
                    'href' => '/rekber/' . $slug . '/' . $cSlug,
                    'label' => 'Rekber ' . $gameName . ' ' . $cInfo['name'],
                ];
            }
        }

        $jsonLd = $this->buildPseoJsonLd(
            $appUrl,
            [
                ['name' => 'Beranda', 'path' => '/'],
                ['name' => $gameName, 'path' => '/game/' . $slug],
                ['name' => $pageData['title'], 'path' => $canonicalPath],
            ],
            $pageData['title'],
            $pageData['meta_desc'],
            $pageData['hero_image'],
            $pageData['faqs']
        );

        View::render('pages/pseo_landing', [
            'pageTitle' => $pageData['meta_title'],
            'metaDescription' => $pageData['meta_desc'],
            'canonicalPath' => $canonicalPath,
            'preloadHeroImage' => $pageData['hero_image'],
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Katalog', 'href' => '/katalog'],
                ['label' => $gameName, 'href' => '/game/' . $slug],
                ['label' => \App\Services\PseoContentService::INTENTS[$intent]['short'], 'href' => null],
            ],
            'pageData' => $pageData,
            'game' => $game,
            'listings' => $listings,
            'stats' => $stats,
            'feeRows' => !empty($pageData['show_fee_table']) ? $pseo->feeSimulationTable() : [],
            'primaryCta' => ['label' => 'Lihat Listing ' . $gameName, 'href' => '/jelajah?game=' . rawurlencode($slug)],
            'secondaryCta' => ['label' => 'Jual ' . $gameName, 'href' => '/jual/baru'],
            'relatedLinks' => $relatedLinks,
            'jsonLdBlocks' => $jsonLd,
        ]);
    }

    /**
     * 300 halaman rekber game per kota besar: /rekber/{game}/{city}.
     */
    public function gameCityLanding(Request $request): void
    {
        $gameSlug = strtolower(trim((string) ($request->params['game'] ?? '')));
        $citySlug = strtolower(trim((string) ($request->params['city'] ?? '')));

        if (
            !in_array($gameSlug, \App\Services\PseoContentService::POPULAR_CITY_GAMES, true)
            || !isset(\App\Services\PseoContentService::INDONESIAN_CITIES[$citySlug])
        ) {
            $this->render404();
            return;
        }

        $game = (new GameService())->findBySlug($gameSlug);
        Cache::sendPublicCacheHeaders(120, 600, 1800);
        if ($game === null) {
            $this->render404();
            return;
        }

        $pseo = new \App\Services\PseoContentService();
        $cityInfo = \App\Services\PseoContentService::INDONESIAN_CITIES[$citySlug];
        $methods = is_array($game['allowed_delivery_methods'] ?? null) ? $game['allowed_delivery_methods'] : [];
        $methodLabels = array_map(static fn (string $m): string => Copy::get('listing.delivery_labels.' . $m), $methods);
        $stats = $pseo->gameListingStats((int) $game['id'], $cityInfo['name']);
        $pageData = $pseo->buildGameCityPage($game, $citySlug, $methodLabels, $stats);

        $listings = (new ListingRepository())->search([
            'game_slug' => $gameSlug,
            'city' => $cityInfo['name'],
        ], 1, 8)['items'];
        if ($listings === []) {
            $listings = (new ListingRepository())->search(['game_slug' => $gameSlug], 1, 8)['items'];
        }

        $gameName = (string) $game['name'];
        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $canonicalPath = '/rekber/' . $gameSlug . '/' . $citySlug;

        $relatedLinks = [
            ['href' => '/game/' . $gameSlug . '/beli-akun', 'label' => 'Beli Akun ' . $gameName . ' Aman'],
            ['href' => '/game/' . $gameSlug . '/rekber', 'label' => 'Biaya Rekber ' . $gameName],
            ['href' => '/game/' . $gameSlug . '/cara-aman', 'label' => 'Cara Aman Transaksi ' . $gameName],
        ];
        foreach (\App\Services\PseoContentService::INDONESIAN_CITIES as $otherSlug => $otherCity) {
            if ($otherSlug === $citySlug) {
                continue;
            }
            $relatedLinks[] = [
                'href' => '/rekber/' . $gameSlug . '/' . $otherSlug,
                'label' => 'Rekber ' . $gameName . ' ' . $otherCity['name'],
            ];
            if (count($relatedLinks) >= 10) {
                break;
            }
        }

        $jsonLd = $this->buildPseoJsonLd(
            $appUrl,
            [
                ['name' => 'Beranda', 'path' => '/'],
                ['name' => $gameName, 'path' => '/game/' . $gameSlug],
                ['name' => $pageData['title'], 'path' => $canonicalPath],
            ],
            $pageData['title'],
            $pageData['meta_desc'],
            $pageData['hero_image'],
            $pageData['faqs']
        );

        View::render('pages/pseo_landing', [
            'pageTitle' => $pageData['meta_title'],
            'metaDescription' => $pageData['meta_desc'],
            'canonicalPath' => $canonicalPath,
            'preloadHeroImage' => $pageData['hero_image'],
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => $gameName, 'href' => '/game/' . $gameSlug],
                ['label' => 'Rekber ' . $cityInfo['name'], 'href' => null],
            ],
            'pageData' => $pageData,
            'game' => $game,
            'listings' => $listings,
            'stats' => $stats,
            'feeRows' => $pseo->feeSimulationTable(),
            'primaryCta' => ['label' => 'Cari Listing ' . $gameName, 'href' => '/jelajah?game=' . rawurlencode($gameSlug)],
            'secondaryCta' => ['label' => 'Pasang Jualan', 'href' => '/jual/baru'],
            'relatedLinks' => $relatedLinks,
            'jsonLdBlocks' => $jsonLd,
        ]);
    }

    /**
     * Direktori 25 panduan editorial & hub kota: /panduan.
     */
    public function guideIndex(Request $request): void
    {
        $pseo = new \App\Services\PseoContentService();
        $guides = $pseo->allGuides();
        $cities = \App\Services\PseoContentService::INDONESIAN_CITIES;
        $popularGames = (new GameService())->activeGames();
        Cache::sendPublicCacheHeaders(120, 600, 1800);
        $popularGames = array_values(array_filter(
            $popularGames,
            static fn (array $g): bool => in_array((string) $g['slug'], \App\Services\PseoContentService::POPULAR_CITY_GAMES, true)
        ));

        View::render('pages/guides_index', [
            'pageTitle' => 'Panduan Rekber & Keamanan Transaksi Game | Titip Dulu',
            'metaDescription' => 'Kumpulan panduan lengkap cara aman jual beli akun game, item in-game, akun media sosial, dan layanan rekber per kota di Indonesia.',
            'canonicalPath' => '/panduan',
            'preloadHeroImage' => '/assets/seo/seo-guide.webp',
            'guides' => $guides,
            'cities' => $cities,
            'popularGames' => $popularGames,
        ]);
    }

    /**
     * Halaman detail 25 panduan editorial: /panduan/{slug}.
     */
    public function guideShow(Request $request): void
    {
        $slug = strtolower(trim((string) ($request->params['slug'] ?? '')));
        $pseo = new \App\Services\PseoContentService();
        $guides = $pseo->allGuides();

        if (!isset($guides[$slug])) {
            $this->render404();
            return;
        }

        $g = $guides[$slug];
        $pageData = [
            'title' => $g['title'],
            'meta_title' => $g['title'] . ' | Titip Dulu',
            'meta_desc' => $g['summary'],
            'subtitle' => $g['summary'],
            'badge' => 'Panduan · ' . $g['category'],
            'hero_image' => $g['image'],
            'sections' => $g['sections'],
            'checklist' => $g['checklist'],
            'show_fee_table' => false,
            'faqs' => $g['faqs'],
        ];

        $relatedLinks = [];
        foreach ($guides as $otherSlug => $other) {
            if ($otherSlug === $slug) {
                continue;
            }
            $relatedLinks[] = [
                'href' => '/panduan/' . $otherSlug,
                'label' => $other['title'],
            ];
            if (count($relatedLinks) >= 6) {
                break;
            }
        }

        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $canonicalPath = '/panduan/' . $slug;
        $jsonLd = $this->buildPseoJsonLd(
            $appUrl,
            [
                ['name' => 'Beranda', 'path' => '/'],
                ['name' => 'Panduan', 'path' => '/panduan'],
                ['name' => $g['title'], 'path' => $canonicalPath],
            ],
            $g['title'],
            $g['summary'],
            $g['image'],
            $g['faqs']
        );

        View::render('pages/pseo_landing', [
            'pageTitle' => $pageData['meta_title'],
            'metaDescription' => $pageData['meta_desc'],
            'canonicalPath' => $canonicalPath,
            'preloadHeroImage' => $pageData['hero_image'],
            'breadcrumbs' => [
                ['label' => 'Beranda', 'href' => '/'],
                ['label' => 'Panduan', 'href' => '/panduan'],
                ['label' => $g['category'], 'href' => null],
            ],
            'pageData' => $pageData,
            'game' => null,
            'listings' => (new ListingRepository())->search(['context' => 'home'], 1, 4)['items'],
            'stats' => ['count' => 0, 'min_price' => 0, 'max_price' => 0],
            'feeRows' => $pseo->feeSimulationTable(),
            'primaryCta' => ['label' => 'Jelajahi Katalog', 'href' => '/jelajah'],
            'secondaryCta' => ['label' => 'Semua Panduan', 'href' => '/panduan'],
            'relatedLinks' => $relatedLinks,
            'jsonLdBlocks' => $jsonLd,
        ]);
    }

    private function render404(): void
    {
        http_response_code(404);
        View::render('pages/404', [
            'pageTitle' => Copy::get('errors.not_found_title'),
            'metaDescription' => Copy::get('errors.not_found_desc'),
            'noindex' => true,
        ]);
    }

    /**
     * @param list<array{name: string, path: string}> $crumbs
     * @param list<array{q: string, a: string}> $faqs
     * @return list<array<string, mixed>>
     */
    private function buildPseoJsonLd(
        string $appUrl,
        array $crumbs,
        string $title,
        string $desc,
        string $imagePath,
        array $faqs
    ): array {
        $crumbItems = [];
        foreach ($crumbs as $i => $c) {
            $crumbItems[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['name'],
                'item' => $appUrl . $c['path'],
            ];
        }

        $blocks = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $crumbItems,
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $title,
                'description' => $desc,
                'image' => $appUrl . $imagePath,
                'author' => ['@type' => 'Organization', 'name' => 'Titip Dulu'],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'Titip Dulu',
                    'logo' => ['@type' => 'ImageObject', 'url' => $appUrl . '/assets/logo-icon.png'],
                ],
            ],
        ];

        if ($faqs !== []) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $f): array => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $faqs),
            ];
        }

        return $blocks;
    }

    /**
     * Menyusun paragraf deskripsi Programmatic SEO per game.
     * Memakai kolom seo_description dari database jika terisi, atau generator kontekstual
     * berdasarkan genre, platform, dan metode serah terima game tersebut.
     *
     * @param array<string, mixed> $game
     * @param list<string> $methodLabels
     * @return list<string>
     */
    private function buildGameSeoParagraphs(array $game, array $methodLabels): array
    {
        $custom = trim((string) ($game['seo_description'] ?? ''));
        if ($custom !== '') {
            $parts = preg_split('/\r?\n\s*\r?\n/', $custom) ?: [];
            $out = [];
            foreach ($parts as $p) {
                $clean = trim($p);
                if ($clean !== '') {
                    $out[] = Copy::interpolate($clean);
                }
            }
            if ($out !== []) {
                return $out;
            }
        }

        $gameName = (string) ($game['name'] ?? 'Game');
        $genreKey = (string) ($game['genre'] ?? 'lainnya');
        $genresMap = Copy::raw('catalog.genres');
        $genreLabel = is_array($genresMap) && isset($genresMap[$genreKey]) ? (string) $genresMap[$genreKey] : 'game populer';

        $platforms = is_array($game['platforms'] ?? null) ? $game['platforms'] : ['mobile'];
        $platformMap = ['mobile' => 'HP (Mobile)', 'pc' => 'PC', 'console' => 'Console'];
        $platformLabels = array_map(static fn (string $p): string => $platformMap[$p] ?? strtoupper($p), $platforms);
        $methodsText = $methodLabels !== [] ? implode(', ', $methodLabels) : 'serah terima yang disepakati';

        return [
            'Titip Dulu menyediakan rekening bersama untuk jual beli item maupun akun ' . $gameName . ' (kategori ' . $genreLabel . ' di platform ' . implode(', ', $platformLabels) . '). Pembayaran pembeli ditahan di sistem sehingga uang tidak langsung berpindah ke penjual sebelum barang atau akun benar-benar kamu terima.',
            'Penyerahan pesanan ' . $gameName . ' di Titip Dulu mendukung metode ' . $methodsText . '. Seluruh komunikasi dan kesepakatan dilakukan lewat ruang chat pesanan di platform, sedangkan penjual wajib mengunggah bukti serah terima agar riwayat transaksi mudah diperiksa bila muncul kendala.',
            Copy::interpolate('Setelah penjual menandai pesanan dikirim, pembeli memiliki masa cek {{check_hours}} jam untuk memeriksa kelengkapan item atau keamanan akun ' . $gameName . '. Penjual telah melewati verifikasi KTP, dan pencairan saldo diproses manual ke rekening bank setelah masa tunggu H+{{hold_days}} dengan minimal penarikan Rp {{withdrawal_min}}.'),
        ];
    }
}
