<?php
declare(strict_types=1);
/** @var string $content */
/** @var string $pageTitle */
/** @var string $metaDescription */
/** @var string|null $canonicalPath */
/** @var bool|null $noindex */
/** @var string|null $schemaType */
/** @var string $appUrl */
/** @var string $ga4Id */

$canonicalUrl = $appUrl . ($canonicalPath ?? '/');
$cssVersion = is_file(BASE_PATH . '/public/assets/app.css') ? (string) filemtime(BASE_PATH . '/public/assets/app.css') : '1';
$jsVersion = is_file(BASE_PATH . '/public/assets/app.js') ? (string) filemtime(BASE_PATH . '/public/assets/app.js') : '1';
$currentLang = App\Core\Copy::lang();

$siteSettings = new App\Services\SettingService();
$cookieConsent = (string) ($_COOKIE['td_cookie_consent'] ?? '');
$pathNow = (string) ($currentPath ?? '/');
$isSensitiveRoute = App\Core\SecurityHeaders::isSensitivePath($pathNow);
$isStrictlyPrivateRoute = App\Core\SecurityHeaders::isStrictlyPrivatePath($pathNow);
$allowTracking = !$isSensitiveRoute && $cookieConsent === 'all';
$effectiveGa4Id = trim($siteSettings->string('ga4_id', $ga4Id ?? ''));
$allowGa4 = !$isStrictlyPrivateRoute && $effectiveGa4Id !== '';
$gtmId = trim($siteSettings->string('gtm_id', ''));
$metaPixelId = trim($siteSettings->string('meta_pixel_id', ''));
$tiktokPixelId = trim($siteSettings->string('tiktok_pixel_id', ''));
$gscVerification = trim($siteSettings->string('gsc_verification', ''));
$bingVerification = trim($siteSettings->string('bing_verification', ''));
$customHeadCode = $allowTracking ? trim($siteSettings->string('custom_head_code', '')) : '';
$customFooterCode = $allowTracking ? trim($siteSettings->string('custom_footer_code', '')) : '';

$ga4QueuedEvents = [];
$ga4UserIdHash = '';
$ga4UserProps = [];
if ($allowGa4) {
    $ga4AuthUser = is_array($currentUser ?? null) ? $currentUser : App\Core\Session::get('auth_user');
    $ga4UserIdHash = (is_array($ga4AuthUser) && !empty($ga4AuthUser['id']))
        ? App\Services\AnalyticsService::pseudonymizedUserId((int) $ga4AuthUser['id'])
        : '';
    $ga4UserProps = App\Services\AnalyticsService::userProperties(is_array($ga4AuthUser) ? $ga4AuthUser : null);
    $ga4QueuedEvents = App\Services\AnalyticsService::consumeEvents();
    if (!empty($ga4Events) && is_array($ga4Events)) {
        $ga4QueuedEvents = array_merge($ga4QueuedEvents, $ga4Events);
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#F5F1E8">
    <?php if ($gscVerification !== ''): ?>
        <meta name="google-site-verification" content="<?= e($gscVerification) ?>">
    <?php endif; ?>
    <?php if ($bingVerification !== ''): ?>
        <meta name="msvalidate.01" content="<?= e($bingVerification) ?>">
    <?php endif; ?>
    <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png?v=4">
    <link rel="shortcut icon" type="image/png" href="/favicon.png?v=4">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=4">
    <title><?= e($pageTitle ?? copy_text('meta.home_title')) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? copy_text('meta.home_desc')) ?>">
    <?php if (!empty($noindex)): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php else: ?>
        <link rel="canonical" href="<?= e($canonicalUrl) ?>">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="<?= $currentLang === 'en' ? 'en_US' : 'id_ID' ?>">
        <meta property="og:site_name" content="<?= e(copy_text('brand.name')) ?>">
        <meta property="og:title" content="<?= e($pageTitle ?? copy_text('meta.home_title')) ?>">
        <meta property="og:description" content="<?= e($metaDescription ?? copy_text('meta.home_desc')) ?>">
        <meta property="og:url" content="<?= e($canonicalUrl) ?>">
        <meta property="og:image" content="<?= e($appUrl . '/assets/og-image.jpg?v=4') ?>">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="<?= e(copy_text('brand.name')) ?>: <?= e(copy_text('brand.tagline')) ?>">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="<?= e($pageTitle ?? copy_text('meta.home_title')) ?>">
        <meta name="twitter:description" content="<?= e($metaDescription ?? copy_text('meta.home_desc')) ?>">
        <meta name="twitter:image" content="<?= e($appUrl . '/assets/og-image.jpg?v=4') ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php if (!empty($preloadHeroImage) && is_string($preloadHeroImage)): ?>
        <link rel="preload" as="image" href="<?= e(App\Core\Asset::url($preloadHeroImage)) ?>" fetchpriority="high">
    <?php endif; ?>
    <script src="/assets/theme-init.js"></script>
    <link rel="stylesheet" href="/assets/app.css?v=<?= e($cssVersion) ?>">

    <?php if (($schemaType ?? '') === 'organization'): ?>
        <script type="application/ld+json"><?= json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => copy_text('brand.name'),
            'url' => $appUrl,
            'logo' => $appUrl . '/assets/logo-icon.png',
            'image' => $appUrl . '/assets/og-image.jpg',
            'description' => copy_text('meta.home_desc'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
        <script type="application/ld+json"><?= json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => copy_text('brand.name'),
            'url' => $appUrl,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $appUrl . '/jelajah?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php elseif (($schemaType ?? '') === 'faq'): ?>
        <?php
        $faqItems = App\Core\Copy::raw('faq.items');
        $entities = [];
        if (is_array($faqItems)) {
            foreach ($faqItems as $item) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => App\Core\Copy::interpolate((string) $item['q']),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => App\Core\Copy::interpolate((string) $item['a']),
                    ],
                ];
            }
        }
        ?>
        <script type="application/ld+json"><?= json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php endif; ?>

    <?php if (!empty($jsonLdBlocks) && is_array($jsonLdBlocks)): ?>
        <?php foreach ($jsonLdBlocks as $block): ?>
            <script type="application/ld+json"><?= json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($allowTracking && $gtmId !== ''): ?>
        <!-- Google Tag Manager -->
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtmId) ?>');</script>
    <?php endif; ?>

    <?php if ($allowGa4): ?>
        <!-- Google Analytics 4 + Consent Mode v2 -->
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('consent', 'default', {
                ad_storage: '<?= $cookieConsent === 'all' ? 'granted' : 'denied' ?>',
                analytics_storage: '<?= $cookieConsent === 'all' ? 'granted' : 'denied' ?>',
                ad_user_data: '<?= $cookieConsent === 'all' ? 'granted' : 'denied' ?>',
                ad_personalization: '<?= $cookieConsent === 'all' ? 'granted' : 'denied' ?>',
                wait_for_update: 500
            });
            gtag('js', new Date());
            gtag('set', 'user_properties', <?= json_encode($ga4UserProps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>);
            gtag('config', '<?= e($effectiveGa4Id) ?>', <?= json_encode(
                array_filter([
                    'user_id' => $ga4UserIdHash !== '' ? $ga4UserIdHash : null,
                    'allow_google_signals' => $cookieConsent === 'all',
                    'allow_ad_personalization_signals' => $cookieConsent === 'all',
                ], static fn ($v): bool => $v !== null),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ) ?>);
            window.__TD_GA4_EVENTS__ = <?= json_encode($ga4QueuedEvents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        </script>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($effectiveGa4Id) ?>"></script>
    <?php endif; ?>

    <?php if ($allowTracking && $metaPixelId !== ''): ?>
        <!-- Meta Pixel -->
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e($metaPixelId) ?>');fbq('track','PageView');</script>
    <?php endif; ?>

    <?php if ($allowTracking && $tiktokPixelId !== ''): ?>
        <!-- TikTok Pixel -->
        <script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=i;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript";o.async=!0;o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load('<?= e($tiktokPixelId) ?>');ttq.page();}(window,document,'ttq');</script>
    <?php endif; ?>

    <?php if ($customHeadCode !== ''): ?>
        <?= $customHeadCode ?>
    <?php endif; ?>
</head>
<?php
$isAdminRoute = str_starts_with((string) ($currentPath ?? '/'), '/admin');
$hasBottomNav = !$isAdminRoute && ($currentPath ?? '/') !== '/bantuan-chat';
$bodyClasses = 'bg-[#F7F8FA] text-[#14213D] antialiased';
if ($isAdminRoute) {
    $bodyClasses .= ' td-is-admin';
}
if ($hasBottomNav) {
    $bodyClasses .= ' td-has-bottom-nav';
}
?>
<body class="<?= $bodyClasses ?>">
    <div id="td-top-loader" class="td-top-loader" aria-hidden="true"></div>
    <?php if ($allowTracking && $gtmId !== ''): ?>
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($gtmId) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <?php endif; ?>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 td-btn td-btn-primary">
        <?= e(copy_text('nav.skip_to_content')) ?>
    </a>

    <?php App\Core\View::partial('navbar', [
        'currentUser' => $currentUser,
        'currentPath' => $currentPath,
        'navbarGames' => $navbarGames ?? [],
        'navbarWalletBalance' => $navbarWalletBalance ?? 0,
        'navbarNotifications' => $navbarNotifications ?? null,
    ]); ?>
    <?php App\Core\View::partial('flash', ['flashes' => $flashes]); ?>

    <main id="main-content" class="flex-1 relative">
        <div id="td-page-skeleton" class="td-page-skeleton hidden" aria-hidden="true">
            <div class="td-container py-6 sm:py-8 space-y-5">
                <!-- Preset 1: Grid Katalog / Beranda -->
                <div data-skel-preset="grid" class="space-y-5">
                    <div class="space-y-2.5">
                        <div class="td-skeleton h-7 w-48 sm:w-72 rounded-[10px]"></div>
                        <div class="td-skeleton h-4 w-64 sm:w-96 rounded-[8px]"></div>
                    </div>
                    <?php App\Core\View::partial('skeleton', ['variant' => 'listing_cards', 'count' => 8]); ?>
                </div>

                <!-- Preset 2: Detail Listing / Checkout / Bayar / Pesanan -->
                <div data-skel-preset="detail" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-8 space-y-4">
                        <div class="td-skeleton h-56 sm:h-72 w-full rounded-[16px]"></div>
                        <div class="td-card p-5 space-y-3">
                            <div class="td-skeleton h-6 w-3/4 rounded-[8px]"></div>
                            <div class="td-skeleton h-4 w-full rounded-[6px]"></div>
                            <div class="td-skeleton h-4 w-5/6 rounded-[6px]"></div>
                        </div>
                    </div>
                    <div class="lg:col-span-4 space-y-4">
                        <div class="td-card p-5 space-y-3">
                            <div class="td-skeleton h-5 w-1/2 rounded-[8px]"></div>
                            <div class="td-skeleton h-9 w-2/3 rounded-[10px]"></div>
                            <div class="td-skeleton h-11 w-full rounded-[12px]"></div>
                            <div class="td-skeleton h-11 w-full rounded-[12px]"></div>
                        </div>
                    </div>
                </div>

                <!-- Preset 3: Editorial / Panduan / Legal / pSEO -->
                <div data-skel-preset="editorial" class="hidden space-y-5">
                    <div class="td-skeleton h-48 sm:h-64 w-full rounded-[18px]"></div>
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-8 td-card p-6 space-y-3.5">
                            <div class="td-skeleton h-6 w-2/3 rounded-[8px]"></div>
                            <div class="td-skeleton h-4 w-full rounded-[6px]"></div>
                            <div class="td-skeleton h-4 w-11/12 rounded-[6px]"></div>
                            <div class="td-skeleton h-4 w-4/5 rounded-[6px]"></div>
                            <div class="td-skeleton h-6 w-1/2 rounded-[8px] mt-4"></div>
                            <div class="td-skeleton h-4 w-full rounded-[6px]"></div>
                        </div>
                        <div class="lg:col-span-4 td-card p-5 space-y-3">
                            <div class="td-skeleton h-5 w-2/3 rounded-[8px]"></div>
                            <div class="td-skeleton h-4 w-full rounded-[6px]"></div>
                            <div class="td-skeleton h-4 w-5/6 rounded-[6px]"></div>
                            <div class="td-skeleton h-10 w-full rounded-[10px]"></div>
                        </div>
                    </div>
                </div>

                <!-- Preset 4: Dashboard Akun & Admin -->
                <div data-skel-preset="dashboard" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="hidden lg:block lg:col-span-3 td-card p-4 space-y-2.5">
                        <div class="td-skeleton h-10 w-full rounded-[10px]"></div>
                        <div class="td-skeleton h-9 w-full rounded-[10px]"></div>
                        <div class="td-skeleton h-9 w-full rounded-[10px]"></div>
                        <div class="td-skeleton h-9 w-full rounded-[10px]"></div>
                        <div class="td-skeleton h-9 w-full rounded-[10px]"></div>
                    </div>
                    <div class="lg:col-span-9 space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="td-skeleton h-20 rounded-[14px]"></div>
                            <div class="td-skeleton h-20 rounded-[14px]"></div>
                            <div class="td-skeleton h-20 rounded-[14px]"></div>
                            <div class="td-skeleton h-20 rounded-[14px]"></div>
                        </div>
                        <div class="td-card p-5 space-y-3">
                            <div class="td-skeleton h-5 w-48 rounded-[8px]"></div>
                            <div class="td-skeleton h-12 w-full rounded-[10px]"></div>
                            <div class="td-skeleton h-12 w-full rounded-[10px]"></div>
                            <div class="td-skeleton h-12 w-full rounded-[10px]"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?= $content ?>
    </main>

    <?php App\Core\View::partial('footer'); ?>
    <?php App\Core\View::partial('mobile_bottom_nav', [
        'currentUser' => $currentUser,
        'currentPath' => $currentPath,
        'navbarNotifications' => $navbarNotifications ?? null,
    ]); ?>
    <?php App\Core\View::partial('support_chat_widget', ['currentUser' => $currentUser, 'currentPath' => $currentPath]); ?>
    <?php App\Core\View::partial('cookie_consent', ['currentPath' => $currentPath]); ?>

    <script src="/assets/app.js?v=<?= e($jsVersion) ?>" defer></script>
    <?php if ($customFooterCode !== ''): ?>
        <?= $customFooterCode ?>
    <?php endif; ?>
</body>
</html>
