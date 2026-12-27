<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Copy;
use App\Core\Request;
use App\Core\View;
use App\Repositories\ListingRepository;
use App\Services\GameService;
use App\Services\SettingService;

final class HomeController
{
    public function index(Request $request): void
    {
        $games = (new GameService())->activeGames();
        $latestListings = Cache::getJson('td:cache:home_latest_v1');
        if (!is_array($latestListings)) {
            $latestListings = (new ListingRepository())->search(['context' => 'home'], 1, 8)['items'];
            Cache::setJson('td:cache:home_latest_v1', $latestListings, 120);
        }
        $promotedIds = [];
        foreach ($latestListings as $ll) {
            if ((int) ($ll['active_bid'] ?? 0) > 0) {
                $promotedIds[] = (int) $ll['id'];
            }
        }
        if ($promotedIds !== []) {
            \App\Core\StatBuffer::recordAdImpressions($promotedIds);
        }
        $settings = (new SettingService())->all();
        $heroBanners = (new \App\Services\HeroBannerService())->activeBanners();
        $sponsoredBannerIds = [];
        foreach ($heroBanners as $hb) {
            if (!empty($hb['is_sponsored']) && !empty($hb['id'])) {
                $sponsoredBannerIds[] = (int) $hb['id'];
            }
        }
        if ($sponsoredBannerIds !== []) {
            \App\Core\StatBuffer::recordBannerImpressions($sponsoredBannerIds);
        }

        $preloadHero = !empty($heroBanners[0]['image_path']) ? (string) $heroBanners[0]['image_path'] : '/assets/hero-banner.jpg';
        Cache::sendPublicCacheHeaders(60, 180, 600);

        View::render('pages/home', [
            'pageTitle' => Copy::get('meta.home_title'),
            'metaDescription' => Copy::get('meta.home_desc'),
            'canonicalPath' => '/',
            'preloadHeroImage' => $preloadHero,
            'games' => $games,
            'latestListings' => $latestListings,
            'settings' => $settings,
            'heroBanners' => $heroBanners,
            'schemaType' => 'organization',
        ]);
    }
}
