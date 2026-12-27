<?php

declare(strict_types=1);

namespace App\Controllers;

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
        $latestListings = (new ListingRepository())->search(['context' => 'home'], 1, 8)['items'];
        $promotedIds = [];
        foreach ($latestListings as $ll) {
            if ((int) ($ll['active_bid'] ?? 0) > 0) {
                $promotedIds[] = (int) $ll['id'];
            }
        }
        if ($promotedIds !== []) {
            (new \App\Services\AdService())->recordListingImpressions($promotedIds);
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
            (new \App\Services\AdService())->recordBannerImpressions($sponsoredBannerIds);
        }

        $preloadHero = !empty($heroBanners[0]['image_path']) ? (string) $heroBanners[0]['image_path'] : '/assets/hero-banner.jpg';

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
