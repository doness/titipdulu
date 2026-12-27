<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\PseoContentService;

final class SeoController
{
    /**
     * Sitemap Index utama (/sitemap.xml) yang memecah 650+ URL ke 4 sub-sitemap bersih
     * agar mudah dipantau dan dirayapi oleh Google Search Console.
     */
    public function sitemap(Request $request): void
    {
        $base = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $today = date('Y-m-d');

        $subs = [
            '/sitemap-core.xml',
            '/sitemap-games.xml',
            '/sitemap-cities.xml',
            '/sitemap-listings.xml',
        ];

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];
        foreach ($subs as $sub) {
            $loc = htmlspecialchars($base . $sub, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = "  <sitemap><loc>{$loc}</loc><lastmod>{$today}</lastmod></sitemap>";
        }
        $lines[] = '</sitemapindex>';

        Response::xml(implode("\n", $lines));
    }

    public function sitemapCore(Request $request): void
    {
        $today = date('Y-m-d');
        $entries = [
            ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily', 'lastmod' => $today],
            ['loc' => '/katalog', 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => $today],
            ['loc' => '/jelajah', 'priority' => '0.9', 'changefreq' => 'hourly', 'lastmod' => $today],
            ['loc' => '/panduan', 'priority' => '0.8', 'changefreq' => 'weekly', 'lastmod' => $today],
            ['loc' => '/cara-kerja', 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $today],
            ['loc' => '/biaya', 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $today],
            ['loc' => '/faq', 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $today],
            ['loc' => '/kontak', 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $today],
            ['loc' => '/syarat-ketentuan', 'priority' => '0.4', 'changefreq' => 'yearly', 'lastmod' => $today],
            ['loc' => '/kebijakan-privasi', 'priority' => '0.4', 'changefreq' => 'yearly', 'lastmod' => $today],
            ['loc' => '/kebijakan-cookie', 'priority' => '0.3', 'changefreq' => 'yearly', 'lastmod' => $today],
        ];

        $guides = (new PseoContentService())->allGuides();
        foreach (array_keys($guides) as $gSlug) {
            $entries[] = [
                'loc' => '/panduan/' . rawurlencode($gSlug),
                'priority' => '0.8',
                'changefreq' => 'monthly',
                'lastmod' => $today,
            ];
        }

        $this->renderUrlSet($entries);
    }

    public function sitemapGames(Request $request): void
    {
        $cacheKey = 'sitemap_games_xml_v1';
        $cachedXml = Cache::getStringWithFileFallback($cacheKey, 86400);
        if ($cachedXml !== null) {
            header('Cache-Control: public, max-age=3600, s-maxage=86400');
            Response::xml($cachedXml);
            return;
        }

        $today = date('Y-m-d');
        $entries = [];

        try {
            $pdo = Database::connection();
            $games = $pdo->query('SELECT slug, updated_at FROM games WHERE is_active = TRUE ORDER BY sort_order ASC, name ASC')->fetchAll() ?: [];
            foreach ($games as $g) {
                $slug = rawurlencode((string) $g['slug']);
                $mod = substr((string) ($g['updated_at'] ?? $today), 0, 10);
                $entries[] = ['loc' => '/game/' . $slug, 'priority' => '0.8', 'changefreq' => 'daily', 'lastmod' => $mod];

                foreach (array_keys(PseoContentService::INTENTS) as $intent) {
                    $entries[] = [
                        'loc' => '/game/' . $slug . '/' . $intent,
                        'priority' => '0.7',
                        'changefreq' => 'weekly',
                        'lastmod' => $mod,
                    ];
                }
            }
        } catch (\Throwable) {
            // Kembalikan list kosong jika DB sementara sibuk
        }

        $xml = $this->buildUrlSetXml($entries);
        if ($entries !== []) {
            Cache::setStringWithFileFallback($cacheKey, $xml, 86400);
        }
        header('Cache-Control: public, max-age=3600, s-maxage=86400');
        Response::xml($xml);
    }

    public function sitemapCities(Request $request): void
    {
        $today = date('Y-m-d');
        $entries = [];

        // 10 halaman kota Ingress eksisting
        foreach (array_keys(ProgrammaticSeoController::INGRESS_CITIES) as $citySlug) {
            $entries[] = [
                'loc' => '/game/ingress/kota/' . rawurlencode($citySlug),
                'priority' => '0.7',
                'changefreq' => 'weekly',
                'lastmod' => $today,
            ];
        }

        // 300 halaman 20 game populer x 15 kota besar Indonesia
        foreach (PseoContentService::POPULAR_CITY_GAMES as $gSlug) {
            foreach (array_keys(PseoContentService::INDONESIAN_CITIES) as $cSlug) {
                $entries[] = [
                    'loc' => '/rekber/' . rawurlencode($gSlug) . '/' . rawurlencode($cSlug),
                    'priority' => '0.7',
                    'changefreq' => 'weekly',
                    'lastmod' => $today,
                ];
            }
        }

        $this->renderUrlSet($entries);
    }

    public function sitemapListings(Request $request): void
    {
        $cacheKey = 'sitemap_listings_xml_v1';
        $cachedXml = Cache::getStringWithFileFallback($cacheKey, 21600); // 6 jam
        if ($cachedXml !== null) {
            header('Cache-Control: public, max-age=1800, s-maxage=21600');
            Response::xml($cachedXml);
            return;
        }

        $today = date('Y-m-d');
        $entries = [];

        try {
            $pdo = Database::connection();
            $listings = $pdo->query("SELECT id, updated_at FROM listings WHERE status = 'active' ORDER BY updated_at DESC LIMIT 1000")->fetchAll() ?: [];
            foreach ($listings as $l) {
                $entries[] = [
                    'loc' => '/listing/' . (int) $l['id'],
                    'priority' => '0.7',
                    'changefreq' => 'daily',
                    'lastmod' => substr((string) ($l['updated_at'] ?? $today), 0, 10),
                ];
            }
        } catch (\Throwable) {
            // Abaikan error sementara
        }

        $xml = $this->buildUrlSetXml($entries);
        if ($entries !== []) {
            Cache::setStringWithFileFallback($cacheKey, $xml, 21600);
        }
        header('Cache-Control: public, max-age=1800, s-maxage=21600');
        Response::xml($xml);
    }

    /**
     * @param list<array{loc: string, priority: string, changefreq: string, lastmod: string}> $entries
     */
    private function renderUrlSet(array $entries): void
    {
        header('Cache-Control: public, max-age=3600, s-maxage=43200');
        Response::xml($this->buildUrlSetXml($entries));
    }

    /**
     * @param list<array{loc: string, priority: string, changefreq: string, lastmod: string}> $entries
     */
    private function buildUrlSetXml(array $entries): string
    {
        $base = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];
        foreach ($entries as $e) {
            $loc = htmlspecialchars($base . $e['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = "  <url><loc>{$loc}</loc><lastmod>{$e['lastmod']}</lastmod><changefreq>{$e['changefreq']}</changefreq><priority>{$e['priority']}</priority></url>";
        }
        $lines[] = '</urlset>';
        return implode("\n", $lines);
    }

    public function switchLang(Request $request): void
    {
        $code = strtolower(trim((string) ($request->params['code'] ?? 'id')));
        if (!in_array($code, ['id', 'en'], true)) {
            $code = 'id';
        }

        Session::set('td_lang', $code);
        setcookie('td_lang', $code, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if (is_string($referer) && $referer !== '' && str_starts_with($referer, 'http')) {
            $refPath = parse_url($referer, PHP_URL_PATH) ?: '/';
            $refQuery = parse_url($referer, PHP_URL_QUERY);
            $base = Request::basePath();
            if ($base !== '' && str_starts_with($refPath, $base)) {
                $refPath = substr($refPath, strlen($base)) ?: '/';
            }
            $target = $refPath . ($refQuery ? '?' . $refQuery : '');
            Response::redirect($target);
        }

        Response::redirect('/');
    }
}
