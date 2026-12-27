<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$buyerSteps = App\Core\Copy::raw('how_it_works.buyer_steps') ?: [];
$sellerSteps = App\Core\Copy::raw('how_it_works.seller_steps') ?: [];
$whyItems = App\Core\Copy::raw('home.why_items') ?: [];
$faqItems = array_slice(App\Core\Copy::raw('faq.items') ?: [], 0, 5);
$latestListings = is_array($latestListings ?? null) ? $latestListings : [];
$settings = is_array($settings ?? null) ? $settings : [];

$officialOn = ($settings['feature_official_store_enabled'] ?? '0') === '1';
$starOn = ($settings['feature_star_seller_enabled'] ?? '0') === '1';
$tierPlanOn = ($settings['feature_seller_tier_plan_enabled'] ?? '0') === '1';

$calcConfig = [
    'buyer_fee_bps' => (int) ($settings['buyer_fee_bps'] ?? 150),
    'buyer_fee_min' => (int) ($settings['buyer_fee_min'] ?? 1500),
    'buyer_fee_max' => (int) ($settings['buyer_fee_max'] ?? 10000),
    'fee_percent' => (int) ($settings['fee_percent'] ?? 4),
    'fee_min_amount' => (int) ($settings['fee_min_amount'] ?? 3000),
    'fee_max_amount' => (int) ($settings['fee_max_amount'] ?? 100000),
];

$digitalShowcase = array_values(array_filter($games, static function (array $g): bool {
    $gn = strtolower((string) ($g['genre'] ?? ''));
    return $gn === 'ai_saas' || $gn === 'akun_digital';
}));
usort($digitalShowcase, static function (array $a, array $b): int {
    $aPrio = strtolower((string) ($a['genre'] ?? '')) === 'ai_saas' ? 0 : 1;
    $bPrio = strtolower((string) ($b['genre'] ?? '')) === 'ai_saas' ? 0 : 1;
    if ($aPrio !== $bPrio) {
        return $aPrio <=> $bPrio;
    }
    return ((int) ($a['sort_order'] ?? 999)) <=> ((int) ($b['sort_order'] ?? 999));
});
$gameShowcase = array_values(array_filter($games, static function (array $g): bool {
    $gn = strtolower((string) ($g['genre'] ?? ''));
    return $gn !== 'ai_saas' && $gn !== 'akun_digital';
}));
?>

<?php
$heroBanners = is_array($heroBanners ?? null) ? $heroBanners : [];
if ($heroBanners === []) {
    $heroBanners = [[
        'title' => copy_text('home.hero_title'),
        'subtitle' => copy_text('home.hero_sub'),
        'banner_mode' => 'text_overlay',
        'image_path' => '/assets/hero-banner.jpg',
        'bg_color' => '#064E3B',
        'cta_primary_label' => copy_text('buttons.search_items'),
        'cta_primary_url' => '/jelajah',
        'cta_secondary_label' => copy_text('buttons.start_selling'),
        'cta_secondary_url' => '/jual/baru',
    ]];
}
$hasMultipleSlides = count($heroBanners) > 1;
?>

<section class="td-container pt-3 sm:pt-5 pb-4 sm:pb-6 space-y-3.5 sm:space-y-4">
    <div class="td-hero-slider rounded-[16px] sm:rounded-[20px] overflow-hidden relative shadow-card" data-hero-slider>
        <div class="td-hero-track" data-hero-track>
            <?php foreach ($heroBanners as $idx => $slide): ?>
                <?php
                $sMode = (string) ($slide['banner_mode'] ?? 'text_overlay');
                $sBg = (string) ($slide['bg_color'] ?? '#064E3B');
                $sImg = (string) ($slide['image_path'] ?? '');
                $sTitle = (string) ($slide['title'] ?? '');
                $sSub = (string) ($slide['subtitle'] ?? '');
                $sCta1Label = trim((string) ($slide['cta_primary_label'] ?? ''));
                $sCta1Url = trim((string) ($slide['cta_primary_url'] ?? ''));
                $sCta2Label = trim((string) ($slide['cta_secondary_label'] ?? ''));
                $sCta2Url = trim((string) ($slide['cta_secondary_url'] ?? ''));
                $sIsSponsored = !empty($slide['is_sponsored']);
                $sPartnerName = trim((string) ($slide['partner_name'] ?? ''));
                $sTrackUrl = ($sIsSponsored && !empty($slide['id']) && $sCta1Url !== '')
                    ? '/go/banner/' . (int) $slide['id']
                    : $sCta1Url;
                $headingTag = $idx === 0 ? 'h1' : 'h2';
                ?>
                <div class="td-hero-slide relative text-white min-h-[200px] sm:min-h-[320px] flex items-center" style="background-color: <?= e($sBg) ?>;">
                    <?php if ($sIsSponsored): ?>
                        <span class="absolute top-3 right-3 z-20 px-2.5 py-1 rounded-full text-[10px] font-bold bg-black/55 backdrop-blur-sm text-white/95 border border-white/20">
                            Partner<?= $sPartnerName !== '' ? ' · ' . e($sPartnerName) : '' ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($sMode === 'image_only' && $sImg !== ''): ?>
                        <?php if ($sTrackUrl !== ''): ?>
                            <a href="<?= e($sTrackUrl) ?>" <?= str_starts_with($sCta1Url, 'http') ? 'rel="sponsored noopener"' : '' ?> class="block w-full h-full">
                                <img <?= App\Core\Asset::imgAttrs($sImg) ?> alt="<?= e($sTitle) ?>" class="w-full h-[200px] sm:h-[320px] object-cover">
                            </a>
                        <?php else: ?>
                            <img <?= App\Core\Asset::imgAttrs($sImg) ?> alt="<?= e($sTitle) ?>" class="w-full h-[200px] sm:h-[320px] object-cover">
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($sImg !== ''): ?>
                            <img
                                <?= App\Core\Asset::imgAttrs($sImg) ?>
                                alt=""
                                class="absolute inset-0 w-full h-full object-cover object-right opacity-95 pointer-events-none select-none"
                            >
                        <?php endif; ?>
                        <div class="absolute inset-0 pointer-events-none" style="background: linear-gradient(90deg, <?= e($sBg) ?> 0%, <?= e($sBg) ?>e6 52%, transparent 100%);"></div>

                        <div class="relative z-10 p-5 pb-10 sm:p-10 lg:p-12 max-w-2xl space-y-2.5 sm:space-y-4">
                            <<?= $headingTag ?> class="text-[21px] sm:text-[40px] leading-[1.16] font-bold tracking-tight">
                                <?= e($sTitle) ?>
                            </<?= $headingTag ?>>

                            <?php if ($sSub !== ''): ?>
                                <p class="text-xs sm:text-base text-white/85 max-w-lg leading-relaxed line-clamp-2 sm:line-clamp-none">
                                    <?= e($sSub) ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($sCta1Label !== '' || $sCta2Label !== ''): ?>
                                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 pt-1">
                                    <?php if ($sCta1Label !== '' && $sTrackUrl !== ''): ?>
                                        <a href="<?= e($sTrackUrl) ?>" <?= str_starts_with($sCta1Url, 'http') ? 'rel="sponsored noopener"' : '' ?> class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-5 min-h-[38px] sm:min-h-[44px] rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-sm border border-white/25 text-white text-xs sm:text-sm font-semibold transition-colors duration-150">
                                            <span><?= e($sCta1Label) ?></span>
                                            <?= td_icon('arrow-right', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($sCta2Label !== '' && $sCta2Url !== ''): ?>
                                        <a href="<?= e($sCta2Url) ?>" class="td-btn td-btn-emerald rounded-full px-3.5 sm:px-5 min-h-[38px] sm:min-h-[44px] text-xs sm:text-sm">
                                            <?= e($sCta2Label) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($hasMultipleSlides): ?>
            <button type="button" data-hero-prev aria-label="Slide sebelumnya" class="td-hero-arrow td-hero-arrow-prev hidden sm:inline-flex">
                <?= td_icon('chevron-left', 'w-5 h-5') ?>
            </button>
            <button type="button" data-hero-next aria-label="Slide berikutnya" class="td-hero-arrow td-hero-arrow-next hidden sm:inline-flex">
                <?= td_icon('chevron-right', 'w-5 h-5') ?>
            </button>
            <div class="td-hero-dots" role="tablist" aria-label="Pilih slide banner">
                <?php foreach ($heroBanners as $idx => $_s): ?>
                    <button
                        type="button"
                        data-hero-dot="<?= $idx ?>"
                        aria-label="Slide <?= $idx + 1 ?>"
                        aria-current="<?= $idx === 0 ? 'true' : 'false' ?>"
                        class="td-hero-dot <?= $idx === 0 ? 'is-active' : '' ?>"
                    ></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    $homeWalletBal = (int) ($navbarWalletBalance ?? 0);
    $homeNotif = is_array($navbarNotifications ?? null) ? $navbarNotifications : [];
    $hbCnt = is_array($homeNotif['buyer_counts'] ?? null) ? $homeNotif['buyer_counts'] : [];
    $hsCnt = is_array($homeNotif['seller_counts'] ?? null) ? $homeNotif['seller_counts'] : [];
    $homeActiveOrders = (int) ($hbCnt['dibuat'] ?? 0)
        + (int) ($hbCnt['dibayar'] ?? 0)
        + (int) ($hbCnt['barang_dikirim'] ?? 0)
        + (int) ($hbCnt['sengketa'] ?? 0)
        + (int) ($hsCnt['dibayar'] ?? 0)
        + (int) ($hsCnt['barang_dikirim'] ?? 0)
        + (int) ($hsCnt['sengketa'] ?? 0);
    $homeKycVerified = is_array($currentUser ?? null) && ($currentUser['kyc_status'] ?? '') === 'verified';
    ?>

    <!-- Mobile Quick Status Pills (< 1024px) -->
    <div class="flex lg:hidden items-center gap-2 overflow-x-auto td-no-scrollbar py-0.5">
        <?php if (is_array($currentUser ?? null)): ?>
            <a href="/dompet" class="td-mobile-pill">
                <span class="w-6 h-6 rounded-full bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                    <?= td_icon('wallet', 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-bold text-[#111827] whitespace-nowrap"><?= e(Formatter::rupiah($homeWalletBal)) ?></span>
            </a>
            <a href="/pesanan" class="td-mobile-pill">
                <span class="w-6 h-6 rounded-full bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <?= td_icon('shopping-bag', 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-semibold text-[#111827] whitespace-nowrap"><?= $homeActiveOrders ?> Pesanan</span>
            </a>
            <a href="/akun/kyc" class="td-mobile-pill">
                <span class="w-6 h-6 rounded-full <?= $homeKycVerified ? 'bg-[#E8F8F0] text-[#008A45]' : 'bg-[#FEF3C7] text-[#B45309]' ?> flex items-center justify-center shrink-0">
                    <?= td_icon('shield', 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-semibold text-[#111827] whitespace-nowrap"><?= $homeKycVerified ? 'KYC Terverifikasi' : 'Verifikasi KYC' ?></span>
            </a>
        <?php else: ?>
            <a href="/katalog" class="td-mobile-pill">
                <span class="w-6 h-6 rounded-full bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                    <?= td_icon('layers', 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-bold text-[#111827] whitespace-nowrap">Katalog (<?= count($games) ?>)</span>
            </a>
            <a href="/cara-kerja" class="td-mobile-pill">
                <span class="w-6 h-6 rounded-full bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center shrink-0">
                    <?= td_icon('shield', 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-semibold text-[#111827] whitespace-nowrap">Cara Kerja</span>
            </a>
            <a href="/biaya" class="td-mobile-pill">
                <span class="w-6 h-6 rounded-full bg-[#FEF3C7] text-[#B45309] flex items-center justify-center shrink-0">
                    <?= td_icon('wallet', 'w-3.5 h-3.5') ?>
                </span>
                <span class="font-semibold text-[#111827] whitespace-nowrap">Rincian Biaya</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Mobile App-Style Strips (< 1024px): 2 Strip Kompak Tanpa Duplikasi -->
    <div class="block lg:hidden space-y-3 pt-1">
        <!-- Strip 1: Game Populer -->
        <div class="space-y-1.5">
            <div class="td-mobile-strip-head">
                <span class="text-xs font-bold text-[#14213D]">Game Populer</span>
                <a href="/katalog" class="text-[11px] font-semibold text-[#00B65E]">Lihat semua</a>
            </div>
            <div class="flex items-start gap-3 overflow-x-auto td-no-scrollbar pb-1">
                <?php foreach (array_slice($gameShowcase, 0, 10) as $mg): ?>
                    <a href="/game/<?= e((string) $mg['slug']) ?>" class="td-mobile-game-icon">
                        <span class="td-mobile-game-avatar" style="background-color: <?= e((string) ($mg['accent_color'] ?? '#0B3B5C')) ?>;">
                            <?php if (!empty($mg['icon_path'])): ?>
                                <img src="<?= e((string) $mg['icon_path']) ?>" alt="<?= e((string) $mg['name']) ?>" width="48" height="48" loading="lazy" class="w-full h-full object-cover">
                            <?php else: ?>
                                <?= td_icon('gamepad', 'w-6 h-6 text-white') ?>
                            <?php endif; ?>
                        </span>
                        <span class="td-mobile-game-label"><?= e((string) $mg['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Strip 2: AI Tools, SaaS & Akun Digital -->
        <?php if (!empty($digitalShowcase)): ?>
            <div class="space-y-1.5">
                <div class="td-mobile-strip-head">
                    <span class="text-xs font-bold text-[#14213D]">AI Tools &amp; Akun Digital</span>
                    <a href="/katalog?genre=ai_saas" class="text-[11px] font-semibold text-[#00B65E]">Lihat semua</a>
                </div>
                <div class="flex items-start gap-3 overflow-x-auto td-no-scrollbar pb-1">
                    <?php foreach (array_slice($digitalShowcase, 0, 10) as $md): ?>
                        <a href="/game/<?= e((string) $md['slug']) ?>" class="td-mobile-game-icon">
                            <span class="td-mobile-game-avatar" style="background-color: <?= e((string) ($md['accent_color'] ?? '#0B3B5C')) ?>;">
                                <?php if (!empty($md['icon_path'])): ?>
                                    <img src="<?= e((string) $md['icon_path']) ?>" alt="<?= e((string) $md['name']) ?>" width="48" height="48" loading="lazy" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <?= td_icon('globe', 'w-6 h-6 text-white') ?>
                                <?php endif; ?>
                            </span>
                            <span class="td-mobile-game-label"><?= e((string) $md['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="hidden lg:block bg-white rounded-[16px] shadow-card border border-[#EAEEF4] p-4 sm:p-5 space-y-3" data-fee-calculator='<?= e(json_encode($calcConfig)) ?>'>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-[8px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                    <?= td_icon('wallet', 'w-4 h-4') ?>
                </span>
                <div>
                    <p class="text-sm font-bold text-[#111827]"><?= e(copy_text('home.calc_title')) ?></p>
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('home.calc_sub')) ?></p>
                </div>
            </div>

            <div class="grid grid-cols-5 sm:flex items-center gap-1.5 w-full sm:w-auto">
                <?php foreach ([['50000', '50 rb'], ['100000', '100 rb'], ['500000', '500 rb'], ['1000000', '1 jt'], ['5000000', '5 jt']] as [$val, $lbl]): ?>
                    <button type="button" data-calc-preset="<?= e($val) ?>" class="px-2 sm:px-2.5 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#009E52] text-[#5B6578] text-center transition-colors duration-150">
                        <?= e($lbl) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-4">
                <label for="home-calc-price" class="sr-only"><?= e(copy_text('fees.col_price')) ?></label>
                <div class="td-rupiah-wrap">
                    <span class="td-rupiah-prefix">Rp</span>
                    <input
                        id="home-calc-price"
                        type="text"
                        inputmode="numeric"
                        data-rupiah-input
                        data-calc-input
                        value="100.000"
                        placeholder="100.000"
                        class="td-rupiah-input bg-[#F4F6F9] focus:bg-white text-base"
                    >
                </div>
            </div>

            <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div class="rounded-[10px] bg-[#F4F6F9] px-3.5 py-2.5 flex sm:block items-center justify-between gap-2">
                    <p class="text-xs sm:text-[11px] text-[#5B6578]"><?= e(copy_text('home.calc_buyer_pays')) ?></p>
                    <p class="text-sm font-bold text-[#111827] whitespace-nowrap" data-calc-buyer>Rp 101.500</p>
                </div>
                <div class="rounded-[10px] bg-[#F4F6F9] px-3.5 py-2.5 flex sm:block items-center justify-between gap-2">
                    <p class="text-xs sm:text-[11px] text-[#5B6578]"><?= e(copy_text('home.calc_protection')) ?></p>
                    <p class="text-sm font-bold text-[#0B3B5C] whitespace-nowrap" data-calc-buyer-fee>Rp 1.500</p>
                </div>
                <div class="rounded-[10px] bg-[#E8F8F0] px-3.5 py-2.5 flex sm:block items-center justify-between gap-2">
                    <p class="text-xs sm:text-[11px] text-[#007A3D]"><?= e(copy_text('home.calc_seller_net')) ?></p>
                    <p class="text-sm font-bold text-[#009E52] whitespace-nowrap" data-calc-seller>Rp 96.000</p>
                </div>
            </div>

            <div class="lg:col-span-2">
                <a href="/jelajah" class="td-btn td-btn-emerald w-full rounded-[10px] text-sm">
                    <?= e(copy_text('buttons.search_items')) ?>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="hidden lg:block td-container py-5 space-y-4" data-platform-tabs>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-[6px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center">
                <?= td_icon('gamepad', 'w-4 h-4') ?>
            </span>
            <h2 class="text-lg sm:text-xl font-bold text-[#111827]"><?= e(copy_text('home.games_heading')) ?></h2>
        </div>

        <div class="flex items-center gap-1.5 overflow-x-auto td-no-scrollbar sm:flex-wrap pb-1 sm:pb-0">
            <?php foreach ([['all', 'layers', copy_text('catalog.platform_all')], ['mobile', 'smartphone', copy_text('catalog.platform_mobile')], ['pc', 'monitor', copy_text('catalog.platform_pc')], ['console', 'tv', copy_text('catalog.platform_console')]] as [$pk, $pi, $pl]): ?>
                <button
                    type="button"
                    data-platform-btn="<?= e($pk) ?>"
                    aria-pressed="<?= $pk === 'all' ? 'true' : 'false' ?>"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors duration-150 shrink-0 <?= $pk === 'all' ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#111827] border-[#E5E9F0] hover:bg-[#F4F6F9]' ?>"
                >
                    <?= td_icon($pi, 'w-3.5 h-3.5') ?>
                    <span><?= e($pl) ?></span>
                </button>
            <?php endforeach; ?>
            <a href="/katalog" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-white border border-[#E5E9F0] hover:bg-[#F4F6F9] text-xs font-semibold text-[#111827] transition-colors duration-150 shrink-0">
                <span><?= e(copy_text('catalog.view_all_count', ['count' => (string) count($games)])) ?></span>
                <?= td_icon('arrow-right', 'w-3.5 h-3.5') ?>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <?php foreach (array_slice($gameShowcase, 0, 12) as $game): ?>
            <?php
            $isIngress = ($game['slug'] ?? '') === 'ingress';
            $count = (int) ($game['active_listing_count'] ?? 0);
            $accent = (string) ($game['accent_color'] ?? '#0B3B5C');
            $platforms = is_array($game['platforms'] ?? null) ? $game['platforms'] : ['mobile'];
            $genre = (string) ($game['genre'] ?? 'lainnya');
            ?>
            <a
                href="/game/<?= e((string) $game['slug']) ?>"
                data-game-card
                data-platforms="<?= e(implode(',', $platforms)) ?>"
                data-genre="<?= e($genre) ?>"
                data-name="<?= e((string) $game['name']) ?>"
                class="group rounded-[16px] overflow-hidden relative p-4 min-h-[124px] flex flex-col items-center justify-center text-center gap-2 shadow-card hover:shadow-card-hover transition-all duration-150 hover:-translate-y-0.5 text-white"
                style="background: linear-gradient(145deg, <?= e($accent) ?> 0%, #0F172A 130%);"
            >
                <?php if ($isIngress): ?>
                    <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F2A93B] text-[#111827]">
                        <?= e(copy_text('home.ingress_pilot_badge')) ?>
                    </span>
                <?php endif; ?>

                <?php if (!empty($game['icon_path'])): ?>
                    <img
                        src="<?= e((string) $game['icon_path']) ?>"
                        alt="<?= e((string) $game['name']) ?>"
                        width="56"
                        height="56"
                        loading="lazy"
                        class="w-14 h-14 rounded-[14px] object-cover shadow-md ring-2 ring-white/20 group-hover:scale-105 transition-transform duration-150"
                    >
                <?php else: ?>
                    <span class="w-14 h-14 rounded-[14px] bg-white/15 flex items-center justify-center">
                        <?= td_icon('gamepad', 'w-7 h-7') ?>
                    </span>
                <?php endif; ?>

                <div class="w-full">
                    <p class="font-bold text-xs sm:text-sm truncate"><?= e((string) $game['name']) ?></p>
                    <p class="text-[11px] text-white/75"><?= $count ?> listing</p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if (!empty($digitalShowcase)): ?>
<section class="hidden lg:block td-container py-4 space-y-3.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-[6px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center">
                <?= td_icon('globe', 'w-4 h-4') ?>
            </span>
            <h2 class="text-base sm:text-xl font-bold text-[#111827]">AI Tools, SaaS, Email &amp; Streaming Populer</h2>
        </div>
        <div class="flex items-center gap-1.5">
            <a href="/katalog?genre=ai_saas" class="px-3 py-1.5 rounded-full bg-white border border-[#E5E9F0] hover:bg-[#F4F6F9] text-xs font-semibold text-[#111827] transition-colors">AI &amp; SaaS</a>
            <a href="/katalog?genre=akun_digital" class="px-3 py-1.5 rounded-full bg-white border border-[#E5E9F0] hover:bg-[#F4F6F9] text-xs font-semibold text-[#111827] transition-colors">Email &amp; Streaming</a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
        <?php foreach (array_slice($digitalShowcase, 0, 12) as $dg): ?>
            <?php
            $dCount = (int) ($dg['active_listing_count'] ?? 0);
            $dAccent = (string) ($dg['accent_color'] ?? '#0B3B5C');
            ?>
            <a
                href="/game/<?= e((string) $dg['slug']) ?>"
                class="group rounded-[14px] overflow-hidden relative p-3.5 min-h-[112px] flex flex-col items-center justify-center text-center gap-2 shadow-card hover:shadow-card-hover transition-all duration-150 hover:-translate-y-0.5 text-white"
                style="background: linear-gradient(145deg, <?= e($dAccent) ?> 0%, #0F172A 135%);"
            >
                <?php if (!empty($dg['icon_path'])): ?>
                    <img
                        src="<?= e((string) $dg['icon_path']) ?>"
                        alt="<?= e((string) $dg['name']) ?>"
                        width="48"
                        height="48"
                        loading="lazy"
                        class="w-12 h-12 rounded-[12px] object-cover shadow-md ring-2 ring-white/20 group-hover:scale-105 transition-transform duration-150"
                    >
                <?php endif; ?>
                <div class="w-full">
                    <p class="font-bold text-xs sm:text-sm truncate"><?= e((string) $dg['name']) ?></p>
                    <p class="text-[11px] text-white/75"><?= $dCount ?> listing</p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="td-container py-4 sm:py-6 space-y-3.5 sm:space-y-4" data-home-listings>
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-[6px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center">
                <?= td_icon('check-circle', 'w-4 h-4') ?>
            </span>
            <h2 class="text-base sm:text-xl font-bold text-[#111827]"><?= e(copy_text('home.latest_heading')) ?></h2>
        </div>
        <a href="/jelajah" class="px-3 py-1.5 rounded-full bg-white border border-[#E5E9F0] hover:bg-[#F4F6F9] text-xs font-semibold text-[#111827] transition-colors duration-150">
            <?= e(copy_text('buttons.search_items')) ?>
        </a>
    </div>

    <!-- Tab Filter Cepat Listing (Mobile & Desktop) -->
    <div class="flex items-center gap-1.5 overflow-x-auto td-no-scrollbar pb-0.5">
        <?php foreach ([['all', 'Semua'], ['item', 'Item Game'], ['koin', 'Koin / Mata Uang'], ['akun', 'Akun Game'], ['ai_saas', 'AI & SaaS'], ['medsos', 'Akun Digital']] as [$fk, $fl]): ?>
            <button
                type="button"
                data-home-filter="<?= e($fk) ?>"
                aria-pressed="<?= $fk === 'all' ? 'true' : 'false' ?>"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors shrink-0 <?= $fk === 'all' ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#111827] border-[#E5E9F0] hover:bg-[#F4F6F9]' ?>"
            >
                <?= e($fl) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <?php if (empty($latestListings)): ?>
        <?php App\Core\View::partial('empty_state', [
            'message' => copy_text('browse.empty_listing'),
            'ctaHref' => '/jual/baru',
            'ctaLabel' => copy_text('buttons.start_selling'),
        ]); ?>
    <?php else: ?>
        <?php $socialSlugs = ['instagram', 'facebook', 'tiktok', 'gmail']; ?>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4">
            <?php foreach ($latestListings as $item): ?>
                <?php
                $accent = (string) ($item['game_accent_color'] ?? '#0B3B5C');
                $isVerified = ($item['seller_kyc_status'] ?? '') === 'verified';
                $itemTypeVal = (string) ($item['type'] ?? 'item');
                $gGenre = strtolower((string) ($item['game_genre'] ?? ''));
                $typeLabel = $gGenre === 'ai_saas'
                    ? 'AI & SaaS'
                    : ($gGenre === 'akun_digital'
                        ? 'Akun Digital'
                        : ($itemTypeVal === 'akun'
                            ? copy_text('listing.type_akun')
                            : ($itemTypeVal === 'koin' ? copy_text('listing.type_koin') : copy_text('listing.type_item'))));
                $gSlug = (string) ($item['game_slug'] ?? '');
                $filterBucket = $gGenre === 'ai_saas'
                    ? 'ai_saas'
                    : (($gGenre === 'akun_digital' || in_array($gSlug, $socialSlugs, true))
                        ? 'medsos'
                        : ($itemTypeVal === 'akun' ? 'akun' : ($itemTypeVal === 'koin' ? 'koin' : 'item')));
                $sTier = (string) ($item['seller_tier'] ?? 'regular');
                $itemIsOfficial = $officialOn && $sTier === 'official_store';
                $itemIsStar = $starOn && $sTier === 'star_seller';
                $itemStock = max(0, (int) ($item['stock'] ?? 1));
                $itemUnit = trim((string) ($item['unit_label'] ?? 'pcs')) ?: 'pcs';
                $showItemUnit = $itemTypeVal !== 'akun' || $itemStock > 1;
                ?>
                <a
                    href="/listing/<?= (int) $item['id'] ?>"
                    data-home-listing-card
                    data-listing-bucket="<?= e($filterBucket) ?>"
                    class="td-home-listing-card bg-white border border-[#EAEEF4] shadow-card hover:shadow-card-hover transition-all duration-150 hover:-translate-y-0.5"
                >
                    <div class="td-home-listing-thumb overflow-hidden flex items-center justify-center relative" style="background-color: <?= e($accent) ?>;">
                        <?php if (!empty($item['cover_image_id'])): ?>
                            <img <?= App\Core\Asset::listingImageAttrs((int) $item['cover_image_id'], isset($item['cover_file_path']) ? (string) $item['cover_file_path'] : null) ?> alt="<?= e((string) $item['title']) ?>" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        <?php elseif (!empty($item['game_icon_path'])): ?>
                            <img <?= App\Core\Asset::imgAttrs((string) $item['game_icon_path']) ?> alt="<?= e((string) $item['game_name']) ?>" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?= td_icon('gamepad', 'w-8 h-8 text-white') ?>
                        <?php endif; ?>
                        <?php if ($isVerified): ?>
                            <span class="sm:hidden absolute top-1.5 right-1.5 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-[#FEF3C7] text-[#B45309] shadow-sm">
                                <?= td_icon('check', 'w-2.5 h-2.5') ?>
                                <span>KYC</span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="td-home-listing-body">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1">
                                <?php if ((int) ($item['active_bid'] ?? 0) > 0): ?>
                                    <span class="td-ubadge td-ubadge-amber text-[10px]">Dipromosikan</span>
                                <?php endif; ?>
                                <?php if ($itemIsOfficial): ?>
                                    <span class="td-ubadge td-ubadge-official text-[10px]">Official</span>
                                <?php elseif ($itemIsStar): ?>
                                    <span class="td-ubadge td-ubadge-star-seller text-[10px]">Star Seller</span>
                                <?php endif; ?>
                                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E8F8F0] text-[#008A45] truncate max-w-full">
                                    <?= e((string) $item['game_name']) ?>
                                </span>
                                <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EFF6FF] text-[#1D4ED8]">
                                    <?= e($typeLabel) ?>
                                </span>
                                <?php if ($isVerified): ?>
                                    <span class="hidden sm:inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#B45309]">
                                        <?= td_icon('check', 'w-3 h-3') ?>
                                        <span>KYC</span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h3 class="font-bold text-xs sm:text-sm text-[#111827] line-clamp-2 leading-snug">
                                <?= e((string) $item['title']) ?>
                            </h3>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-0.5 sm:gap-2 pt-0.5 sm:pt-1">
                            <p class="text-sm sm:text-base font-extrabold text-[#00A854] sm:text-[#111827]">
                                <?= e(Formatter::rupiah((int) $item['price'])) ?><?php if ($showItemUnit): ?><span class="text-[11px] font-normal text-[#5B6578]"> / <?= e($itemUnit) ?></span><?php endif; ?>
                            </p>
                            <?php if (!empty($item['city'])): ?>
                                <span class="text-[10px] sm:text-[11px] font-medium text-[#5B6578] truncate"><?= e((string) $item['city']) ?></span>
                            <?php else: ?>
                                <span class="text-[10px] sm:text-[11px] font-medium text-[#5B6578] truncate"><?= e(copy_text('listing.delivery_labels.' . (string) $item['delivery_method'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <p data-home-filter-empty class="hidden text-center text-xs text-[#5B6578] py-4">
            Belum ada listing terbaru di kategori ini. <a href="/jelajah" class="font-semibold text-[#00B65E]">Lihat semua di Jelajah</a>.
        </p>
    <?php endif; ?>
</section>

<section class="td-container py-5">
    <div class="bg-white rounded-[16px] border border-[#EAEEF4] shadow-card p-5 sm:p-8" data-tabs>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <h2 class="text-lg sm:text-xl font-bold text-[#111827]"><?= e(copy_text('home.how_heading')) ?></h2>
            <div role="tablist" class="grid grid-cols-2 sm:inline-flex w-full sm:w-auto p-1 rounded-[10px] bg-[#F4F6F9]">
                <button type="button" role="tab" aria-selected="true" data-tab-target="buyer" class="px-4 min-h-[40px] rounded-[8px] text-xs sm:text-sm font-semibold bg-[#0B3B5C] text-white text-center transition-colors duration-150">
                    <?= e(copy_text('home.how_buyer_tab')) ?>
                </button>
                <button type="button" role="tab" aria-selected="false" data-tab-target="seller" class="px-4 min-h-[40px] rounded-[8px] text-xs sm:text-sm font-semibold bg-transparent text-[#5B6578] text-center transition-colors duration-150">
                    <?= e(copy_text('home.how_seller_tab')) ?>
                </button>
            </div>
        </div>

        <div data-tab-panel="buyer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php foreach ($buyerSteps as $i => $step): ?>
                <div class="rounded-[12px] p-3.5 sm:p-4 space-y-2 bg-[#F4F6F9]">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-[#00B65E] text-white text-xs font-bold shrink-0"><?= $i + 1 ?></span>
                        <h3 class="text-sm font-bold text-[#111827]"><?= e(App\Core\Copy::interpolate((string) $step['title'])) ?></h3>
                    </div>
                    <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(App\Core\Copy::interpolate((string) $step['body'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div data-tab-panel="seller" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php foreach ($sellerSteps as $i => $step): ?>
                <div class="rounded-[12px] p-3.5 sm:p-4 space-y-2 bg-[#F4F6F9]">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-[#00B65E] text-white text-xs font-bold shrink-0"><?= $i + 1 ?></span>
                        <h3 class="text-sm font-bold text-[#111827]"><?= e(App\Core\Copy::interpolate((string) $step['title'])) ?></h3>
                    </div>
                    <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(App\Core\Copy::interpolate((string) $step['body'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="td-container py-4 pb-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <div class="lg:col-span-7 bg-white rounded-[16px] border border-[#EAEEF4] shadow-card p-6 flex flex-col justify-between gap-5">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-[#111827]"><?= e(copy_text('home.why_heading')) ?></h2>
                    <span class="td-badge bg-[#E8F8F0] text-[#008A45]">Rekening Bersama</span>
                </div>

                <?php
                $homeHoldHours = (int) ($settings['hold_hours'] ?? 24);
                $whyCards = [
                    ['lock', 'Uang ditahan di escrow', $whyItems[0] ?? 'Uang ditahan, bukan langsung ke penjual'],
                    ['shield', 'Verifikasi identitas penjual', $whyItems[1] ?? 'Penjual melewati verifikasi identitas'],
                    ['message', 'Bukti chat tersimpan rapi', $whyItems[2] ?? 'Chat tersimpan di platform, jadi admin bisa membaca bukti, bukan cuma cerita'],
                    ['wallet', 'Pencairan aman (' . $homeHoldHours . ' jam)', 'Penarikan saldo melewati masa tunggu pengamanan dan diperiksa admin sebelum ditransfer'],
                ];
                ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <?php foreach ($whyCards as [$wIcon, $wTitle, $wDesc]): ?>
                        <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-3.5 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-[8px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                                    <?= td_icon($wIcon, 'w-4 h-4') ?>
                                </span>
                                <h3 class="text-xs sm:text-sm font-bold text-[#111827]"><?= e($wTitle) ?></h3>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed"><?= e(App\Core\Copy::interpolate((string) $wDesc)) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                    <span class="px-2.5 py-1 rounded-full bg-[#F4F6F9] border border-[#E5E9F0] text-[#111827]">QRIS</span>
                    <span class="px-2.5 py-1 rounded-full bg-[#F4F6F9] border border-[#E5E9F0] text-[#111827]">Virtual Account</span>
                    <span class="px-2.5 py-1 rounded-full bg-[#F4F6F9] border border-[#E5E9F0] text-[#111827]">E-Wallet</span>
                    <span class="px-2.5 py-1 rounded-full bg-[#E8F8F0] text-[#008A45]">Enkripsi Kredensial</span>
                    <span class="px-2.5 py-1 rounded-full bg-[#EAF2F7] text-[#0B3B5C]">Masa Cek <?= e(copy_text('home.check_hours_badge')) ?></span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-[#5B6578]">
                    <span>Punya kendala transaksi atau ingin kerja sama komunitas?</span>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="/kontak" class="font-semibold text-[#00B65E] hover:underline">Halaman Kontak</a>
                        <button type="button" data-open-support-chat class="font-semibold text-[#0B3B5C] hover:underline">Chat Admin</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 flex flex-col justify-between gap-4">
            <div class="td-callout-warn space-y-1.5 flex-1">
                <div class="flex items-center gap-2 td-callout-title-warn">
                    <?= td_icon('alert', 'w-4 h-4 shrink-0') ?>
                    <h2 class="text-sm font-bold"><?= e(rtrim(copy_text('home.risk_box_title'), '.')) ?></h2>
                </div>
                <p class="text-xs sm:text-sm leading-relaxed"><?= e(rtrim(copy_text('home.risk_box_body'), '.')) ?></p>
            </div>

            <div class="bg-white rounded-[16px] border border-[#EAEEF4] shadow-card p-5 space-y-2 flex-1">
                <h2 class="text-base font-bold text-[#111827]"><?= e(copy_text('home.fees_heading')) ?></h2>
                <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(copy_text('home.fees_body')) ?></p>
                <a href="/biaya" class="text-xs sm:text-sm font-semibold text-[#00B65E] hover:text-[#009E52] inline-flex items-center gap-1 pt-1">
                    <span><?= e(copy_text('buttons.view_fees')) ?></span>
                    <?= td_icon('arrow-right', 'w-4 h-4') ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Editorial SEO Description Block -->
    <article class="mt-8 bg-white rounded-[16px] border border-[#EAEEF4] shadow-card p-6 sm:p-8 space-y-3">
        <h2 class="text-base sm:text-lg font-bold text-[#111827]"><?= e(copy_text('home.seo_title')) ?></h2>
        <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(copy_text('home.seo_intro')) ?></p>

        <details class="group pt-1">
            <summary class="inline-flex items-center gap-1.5 cursor-pointer list-none text-xs sm:text-sm font-semibold text-[#00B65E] hover:text-[#009E52] min-h-[36px]">
                <span><?= e(copy_text('home.seo_expand_label')) ?></span>
                <span class="group-open:rotate-180 transition-transform duration-150"><?= td_icon('chevron-down', 'w-4 h-4') ?></span>
            </summary>

            <div class="mt-4 pt-4 border-t border-[#E5E9F0] grid grid-cols-1 md:grid-cols-2 gap-5 text-xs sm:text-sm text-[#5B6578] leading-relaxed">
                <div class="space-y-1.5">
                    <h3 class="text-sm font-bold text-[#111827]"><?= e(copy_text('home.seo_sub1_title')) ?></h3>
                    <p><?= e(copy_text('home.seo_sub1_body')) ?></p>
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-sm font-bold text-[#111827]"><?= e(copy_text('home.seo_sub2_title')) ?></h3>
                    <p><?= e(copy_text('home.seo_sub2_body')) ?></p>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-[#E5E9F0] flex flex-wrap items-center gap-2 text-xs">
                <span class="font-semibold text-[#111827]"><?= e(copy_text('home.seo_links_label')) ?></span>
                <a href="/game/ingress" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Ingress</a>
                <a href="/game/mobile-legends" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Mobile Legends</a>
                <a href="/game/free-fire" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Free Fire</a>
                <a href="/game/roblox" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Roblox</a>
                <a href="/game/valorant" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Valorant</a>
                <a href="/game/dota-2" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Dota 2</a>
                <a href="/game/chatgpt" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">ChatGPT</a>
                <a href="/game/canva" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Canva</a>
                <a href="/game/netflix" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#5B6578] font-medium transition-colors">Netflix</a>
                <a href="/katalog" class="px-2.5 py-1 rounded-full bg-[#E8F8F0] text-[#008A45] font-semibold hover:underline">Lihat <?= count($games) ?> Kategori</a>
            </div>
        </details>
    </article>
</section>
