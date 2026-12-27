<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Request;
use App\Core\View;
use App\Services\GameService;
use App\Services\SettingService;

final class PageController
{
    public function howItWorks(Request $request): void
    {
        View::render('pages/how_it_works', [
            'pageTitle' => Copy::get('meta.how_title'),
            'metaDescription' => Copy::get('meta.how_desc'),
            'canonicalPath' => '/cara-kerja',
        ]);
    }

    public function faq(Request $request): void
    {
        $legalSvc = new \App\Services\LegalDocumentService();
        View::render('pages/faq', [
            'pageTitle' => Copy::get('meta.faq_title'),
            'metaDescription' => Copy::get('meta.faq_desc'),
            'canonicalPath' => '/faq',
            'schemaType' => 'faq',
            'faqItems' => $legalSvc->faqItems(),
        ]);
    }

    public function fees(Request $request): void
    {
        $legalSvc = new \App\Services\LegalDocumentService();
        View::render('pages/fees', [
            'pageTitle' => Copy::get('meta.fees_title'),
            'metaDescription' => Copy::get('meta.fees_desc'),
            'canonicalPath' => '/biaya',
            'feesData' => $legalSvc->feesData(),
        ]);
    }

    public function terms(Request $request): void
    {
        $legalSvc = new \App\Services\LegalDocumentService();
        View::render('pages/terms', [
            'pageTitle' => Copy::get('meta.terms_title'),
            'metaDescription' => Copy::get('meta.terms_desc'),
            'canonicalPath' => '/syarat-ketentuan',
            'sections' => $legalSvc->termsSections(),
        ]);
    }

    public function privacy(Request $request): void
    {
        $legalSvc = new \App\Services\LegalDocumentService();
        View::render('pages/privacy', [
            'pageTitle' => Copy::get('meta.privacy_title'),
            'metaDescription' => Copy::get('meta.privacy_desc'),
            'canonicalPath' => '/kebijakan-privasi',
            'sections' => $legalSvc->privacySections(),
            'activeIntegrations' => $legalSvc->activeIntegrationLabels(),
        ]);
    }

    public function cookies(Request $request): void
    {
        $legalSvc = new \App\Services\LegalDocumentService();
        View::render('pages/cookies', [
            'pageTitle' => Copy::get('legal.cookies_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => 'Penjelasan penggunaan cookie esensial dan analitik opsional di Titip Dulu.',
            'canonicalPath' => '/kebijakan-cookie',
            'sections' => $legalSvc->cookieSections(),
            'activeIntegrations' => $legalSvc->activeIntegrationLabels(),
        ]);
    }

    public function supportChat(Request $request): void
    {
        View::render('pages/support_chat_full', [
            'pageTitle' => 'Bantuan & Live Chat Admin | ' . Copy::get('brand.name'),
            'metaDescription' => 'Hubungi admin Titip Dulu secara langsung melalui halaman live chat bantuan.',
            'canonicalPath' => '/bantuan-chat',
            'noindex' => true,
        ]);
    }

    public function catalog(Request $request): void
    {
        $games = (new GameService())->activeGames();
        View::render('pages/catalog', [
            'pageTitle' => Copy::get('catalog.title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('catalog.subtitle'),
            'canonicalPath' => '/katalog',
            'games' => $games,
        ]);
    }

    public function browsePlaceholder(Request $request): void
    {
        $games = (new GameService())->activeGames();
        $selectedSlug = $request->input('game');
        $query = $request->input('q');

        View::render('pages/browse_placeholder', [
            'pageTitle' => Copy::get('meta.browse_title'),
            'metaDescription' => Copy::get('meta.browse_desc'),
            'canonicalPath' => '/jelajah',
            'games' => $games,
            'selectedSlug' => $selectedSlug,
            'query' => $query,
        ]);
    }
}
