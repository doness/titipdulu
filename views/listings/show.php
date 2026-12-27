<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$accent = (string) ($listing['game_accent_color'] ?? '#0B3B5C');
$pattern = 'td-pattern-' . preg_replace('/[^a-z]/', '', (string) ($listing['game_pattern_type'] ?? 'grid'));
$images = is_array($listing['images'] ?? null) ? $listing['images'] : [];
$specs = is_array($listing['formatted_attributes'] ?? null) ? $listing['formatted_attributes'] : [];
$isVerified = ($listing['seller_kyc_status'] ?? '') === 'verified';
$listingTypeVal = (string) ($listing['type'] ?? 'item');
$listingGenreVal = strtolower((string) ($listing['game_genre'] ?? ''));
if ($listingGenreVal === 'ai_saas') {
    $typeLabel = 'Akun / Langganan';
} elseif ($listingGenreVal === 'akun_digital' || App\Services\UploadService::isSocialAccountSlug((string) ($listing['game_slug'] ?? ''))) {
    $typeLabel = 'Akun Digital';
} elseif ($listingTypeVal === 'akun') {
    $typeLabel = copy_text('listing.type_akun');
} elseif ($listingTypeVal === 'koin') {
    $typeLabel = copy_text('listing.type_koin');
} else {
    $typeLabel = copy_text('listing.type_item');
}
$reportReasons = App\Core\Copy::raw('report.reasons') ?: [];
?>

<section class="td-container py-8 sm:py-12 space-y-6">
    <nav aria-label="Breadcrumb" class="text-sm text-[#5B6578] flex flex-wrap items-center gap-2">
        <a href="/" class="hover:text-[#00B65E]">Beranda</a>
        <span>/</span>
        <a href="/game/<?= e((string) $listing['game_slug']) ?>"
            class="hover:text-[#00B65E]"><?= e((string) $listing['game_name']) ?></a>
        <span>/</span>
        <span class="text-[#14213D] font-medium truncate max-w-xs"><?= e((string) $listing['title']) ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 space-y-6">
            <div class="td-card overflow-hidden">
                <?php if (!empty($images)): ?>
                    <div class="bg-[#F0F3F8]">
                        <img <?= App\Core\Asset::listingImageAttrs((int) $images[0]['id'], isset($images[0]['file_path']) ? (string) $images[0]['file_path'] : null) ?> alt="<?= e((string) $listing['title']) ?>"
                            decoding="async" class="w-full max-h-[420px] object-contain mx-auto">
                    </div>
                    <?php if (count($images) > 1): ?>
                        <div class="p-3 grid grid-cols-4 gap-2 border-t border-[#E3E7EE] bg-white">
                            <?php foreach ($images as $img): ?>
                                <?php $imgUrl = App\Core\Asset::listingImageUrl((int) $img['id'], isset($img['file_path']) ? (string) $img['file_path'] : null); ?>
                                <a href="<?= e($imgUrl) ?>" target="_blank" rel="noopener"
                                    class="block rounded-[8px] overflow-hidden border border-[#E3E7EE] h-20 bg-[#F7F8FA]">
                                    <img <?= App\Core\Asset::listingImageAttrs((int) $img['id'], isset($img['file_path']) ? (string) $img['file_path'] : null) ?> alt="<?= e((string) $listing['title']) ?>"
                                        loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="h-44 p-6 flex items-center justify-between text-white"
                        style="background: linear-gradient(135deg, <?= e($accent) ?> 0%, #0F172A 130%);">
                        <div class="flex items-center gap-4">
                            <?php if (!empty($listing['game_icon_path'])): ?>
                                <img src="<?= e((string) $listing['game_icon_path']) ?>"
                                    alt="<?= e((string) $listing['game_name']) ?>"
                                    class="w-16 h-16 aspect-square object-cover rounded-[14px] ring-2 ring-white/25 shadow-md">
                            <?php endif; ?>
                            <div class="space-y-1">
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-white/20"><?= e((string) $listing['game_name']) ?></span>
                                <p class="text-xs sm:text-sm text-white/85 pt-1">
                                    <?= e(copy_text('listing.delivery_labels.' . (string) $listing['delivery_method'])) ?>
                                </p>
                            </div>
                        </div>
                        <span
                            class="px-3 py-1 rounded-full text-xs font-bold bg-white/15 text-white"><?= e($typeLabel) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="rounded-[12px] border border-[#FCD34D] bg-[#FFFBEB] p-5 space-y-1.5">
                <div class="flex items-center gap-2 text-[#B45309] font-semibold text-sm">
                    <?= td_icon('alert', 'w-4 h-4') ?>
                    <span><?= e(copy_text('browse.risk_label')) ?>: <?= e((string) $listing['game_name']) ?></span>
                </div>
                <p class="text-sm text-[#78350F] leading-relaxed"><?= e((string) $listing['game_risk_note']) ?></p>
            </div>

            <?php
            $detailStock = max(0, (int) ($listing['stock'] ?? 1));
            $detailUnit = trim((string) ($listing['unit_label'] ?? ($listingTypeVal === 'akun' ? 'Akun' : 'pcs'))) ?: 'pcs';
            $detailServer = trim((string) ($listing['server_name'] ?? ''));
            $showMultiStock = ($listingTypeVal !== 'akun') || ($detailStock > 1);
            $highlightAttrKeys = ['faction', 'nation', 'region', 'edition', 'league', 'os_platform', 'mode', 'team', 'access_type', 'duration', 'warranty', 'plan_tier', 'account_origin'];
            $rawListingAttrs = is_array($listing['attributes'] ?? null) ? $listing['attributes'] : [];
            $highlightPills = [];
            foreach ($specs as $sp) {
                $spName = (string) ($sp['name'] ?? '');
                $spLabel = (string) ($sp['label'] ?? '');
                $spVal = trim((string) ($sp['value'] ?? ''));
                if ($spVal === '') {
                    continue;
                }
                if (
                    in_array($spName, $highlightAttrKeys, true)
                    || preg_match('/^(Faksi|Bangsa|Nation|Region|Mode|League|Platform|Tim)/i', $spLabel)
                ) {
                    $highlightPills[] = $spLabel . ': ' . $spVal;
                }
            }
            ?>
            <div class="td-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E3E7EE]">
                    <h2 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('listing.detail_specs')) ?></h2>
                    <span class="text-xs font-semibold text-[#5B6578]"><?= e((string) $listing['game_name']) ?></span>
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E5E9F0] px-3.5 py-2.5">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#5B6578]">Tipe Listing</dt>
                        <dd class="font-bold text-[#14213D] mt-0.5"><?= e($typeLabel) ?></dd>
                    </div>
                    <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E5E9F0] px-3.5 py-2.5">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#5B6578]">
                            <?= e(copy_text('listing.detail_delivery')) ?>
                        </dt>
                        <dd class="font-bold text-[#14213D] mt-0.5">
                            <?= e(copy_text('listing.delivery_labels.' . (string) $listing['delivery_method'])) ?>
                        </dd>
                    </div>
                    <?php if ($detailServer !== ''): ?>
                        <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E5E9F0] px-3.5 py-2.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#5B6578]">Server / Region
                            </dt>
                            <dd class="font-bold text-[#008A45] mt-0.5"><?= e($detailServer) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if ($showMultiStock): ?>
                        <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E5E9F0] px-3.5 py-2.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#5B6578]">Stok &amp; Satuan
                            </dt>
                            <dd class="font-bold text-[#14213D] mt-0.5"><?= number_format($detailStock, 0, ',', '.') ?>
                                <?= e($detailUnit) ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($specs as $spec): ?>
                        <div class="rounded-[10px] bg-[#F8FAFC] border border-[#E5E9F0] px-3.5 py-2.5">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#5B6578]">
                                <?= e((string) $spec['label']) ?>
                            </dt>
                            <dd class="font-bold text-[#14213D] mt-0.5"><?= e((string) $spec['value']) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>

            <div class="td-card p-6 space-y-3">
                <h2 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('listing.detail_description')) ?></h2>
                <div class="text-sm sm:text-base text-[#14213D] whitespace-pre-line leading-relaxed">
                    <?= e((string) $listing['description']) ?>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-20">
            <div class="td-card p-6 space-y-5">
                <?php
                $listingStock = max(0, (int) ($listing['stock'] ?? 1));
                $listingUnit = trim((string) ($listing['unit_label'] ?? ($listingTypeVal === 'akun' ? 'Akun' : 'pcs'))) ?: 'pcs';
                $allowMultiQty = ($listingTypeVal !== 'akun') || ($listingStock > 1);
                $listingMinQty = $allowMultiQty ? max(1, (int) ($listing['min_order_qty'] ?? 1)) : 1;
                $listingServer = trim((string) ($listing['server_name'] ?? ''));
                $unitPrice = (int) $listing['price'];
                $initQty = min(max(1, $listingStock), $listingMinQty);
                $initSubtotal = $unitPrice * $initQty;
                ?>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $listing['game_name']) ?></span>
                    <span class="td-badge bg-[#F1F5F9] text-[#14213D]"><?= e($typeLabel) ?></span>
                    <?php if ($listingServer !== ''): ?>
                        <span class="td-badge bg-[#E8F8F0] text-[#008A45]">
                            <span>Server: <?= e($listingServer) ?></span>
                        </span>
                    <?php endif; ?>
                    <?php foreach (array_slice($highlightPills, 0, 3) as $hp): ?>
                        <span class="td-badge bg-[#EFF6FF] text-[#1D4ED8]"><?= e($hp) ?></span>
                    <?php endforeach; ?>
                    <?php if (!empty($listing['city'])): ?>
                        <span class="td-badge bg-[#F1F5F9] text-[#5B6578]">
                            <?= td_icon('map-pin', 'w-3.5 h-3.5') ?>
                            <span><?= e((string) $listing['city']) ?></span>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="space-y-1.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-[#14213D]"><?= e((string) $listing['title']) ?></h1>
                    <div class="flex flex-wrap items-baseline gap-2">
                        <p class="text-3xl font-bold text-[#0B3B5C]"><?= e(Formatter::rupiah($unitPrice)) ?></p>
                        <?php if ($allowMultiQty): ?>
                            <span class="text-sm font-semibold text-[#5B6578]">/ <?= e($listingUnit) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="rounded-[12px] bg-[#F8FAFC] border border-[#E5E9F0] p-3.5 space-y-2 text-xs sm:text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#5B6578]"><?= e(copy_text('listing.detail_delivery')) ?></span>
                        <span
                            class="font-semibold text-[#14213D] text-right"><?= e(copy_text('listing.delivery_labels.' . (string) $listing['delivery_method'])) ?></span>
                    </div>
                    <?php if ($listingServer !== ''): ?>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#5B6578]">Server / Region</span>
                            <span class="font-semibold text-[#14213D] text-right"><?= e($listingServer) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($allowMultiQty): ?>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#5B6578]">Stok Tersedia</span>
                            <span class="font-bold <?= $listingStock > 0 ? 'text-[#008A45]' : 'text-[#DC2626]' ?>">
                                <?= $listingStock > 0 ? number_format($listingStock, 0, ',', '.') . ' ' . e($listingUnit) : 'Habis' ?>
                            </span>
                        </div>
                        <?php if ($listingMinQty > 1): ?>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#5B6578]">Minimal Pembelian</span>
                                <span class="font-semibold text-[#14213D]"><?= $listingMinQty ?>         <?= e($listingUnit) ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php App\Core\View::partial('trust_banner'); ?>

                <?php if (!empty($isOwner)): ?>
                    <div class="space-y-2">
                        <p class="text-xs text-[#5B6578]"><?= e(copy_text('listing.detail_owner_note')) ?></p>
                        <a href="/jual/<?= (int) $listing['id'] ?>/edit" class="td-btn td-btn-primary w-full">
                            <?= e(copy_text('listing.edit_title')) ?>
                        </a>
                    </div>
                <?php elseif ($listingStock <= 0): ?>
                    <button type="button" disabled class="td-btn td-btn-secondary w-full opacity-60 cursor-not-allowed">
                        Stok Habis
                    </button>
                <?php else: ?>
                    <?php if ($allowMultiQty): ?>
                        <div data-qty-picker data-unit-price="<?= $unitPrice ?>" data-min-qty="<?= $listingMinQty ?>"
                            data-max-qty="<?= $listingStock ?>" data-unit-label="<?= e($listingUnit) ?>"
                            data-base-checkout="/checkout/<?= (int) $listing['id'] ?>" class="space-y-3 pt-1">
                            <div class="flex items-center justify-between gap-3">
                                <label for="detail-qty-input" class="text-xs sm:text-sm font-semibold text-[#14213D]">Jumlah
                                    Beli (<?= e($listingUnit) ?>)</label>
                                <div
                                    class="td-qty-box inline-flex items-center rounded-[10px] border border-[#CBD5E1] overflow-hidden">
                                    <button type="button" data-qty-dec aria-label="Kurangi jumlah"
                                        class="td-qty-btn w-9 h-9 flex items-center justify-center text-base font-bold">-</button>
                                    <input id="detail-qty-input" type="text" inputmode="numeric" data-rupiah-input
                                        data-qty-input value="<?= e(number_format($initQty, 0, ',', '.')) ?>"
                                        class="td-qty-input w-28 h-9 text-center text-sm font-bold focus:outline-none">
                                    <button type="button" data-qty-inc aria-label="Tambah jumlah"
                                        class="td-qty-btn w-9 h-9 flex items-center justify-center text-base font-bold">+</button>
                                </div>
                            </div>

                            <div
                                class="rounded-[10px] bg-[#E8F8F0] border border-[#A7F3D0] px-4 py-3 flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-[#065F46]">
                                    Subtotal (<span data-qty-display><?= $initQty ?></span> x
                                    <?= e(Formatter::rupiah($unitPrice)) ?>)
                                </span>
                                <span data-qty-subtotal class="text-base sm:text-lg font-extrabold text-[#008A45]">
                                    <?= e(Formatter::rupiah($initSubtotal)) ?>
                                </span>
                            </div>

                            <a href="/checkout/<?= (int) $listing['id'] ?>?qty=<?= $initQty ?>" data-qty-checkout-link
                                class="td-btn td-btn-accent w-full text-base">
                                <?= e(copy_text('buttons.buy_now')) ?> (<span data-qty-btn-label><?= $initQty ?>
                                    <?= e($listingUnit) ?></span>)
                            </a>
                        </div>
                    <?php else: ?>
                        <a href="/checkout/<?= (int) $listing['id'] ?>" class="td-btn td-btn-accent w-full text-base">
                            <?= e(copy_text('buttons.buy_now')) ?>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php
            $sellerRating = is_array($sellerRating ?? null) ? $sellerRating : ['avg' => 0.0, 'count' => 0];
            $sellerReviews = is_array($sellerReviews ?? null) ? $sellerReviews : [];
            $ratingCount = (int) ($sellerRating['count'] ?? 0);
            $ratingAvg = (float) ($sellerRating['avg'] ?? 0.0);
            $sellerNameStr = (string) ($listing['seller_name'] ?? 'Penjual');
            $sellerInit = strtoupper(mb_substr(trim($sellerNameStr), 0, 1)) ?: 'P';
            $sellerTier = (string) ($listing['seller_tier'] ?? 'regular');
            $settingSvc = new App\Services\SettingService();
            $showStarSeller = $sellerTier === 'star_seller' && $settingSvc->string('feature_star_seller_enabled', '0') === '1';
            $showOfficialStore = $sellerTier === 'official_store' && $settingSvc->string('feature_official_store_enabled', '0') === '1';
            $sellerStoreSlug = App\Services\SellerTierService::storeSlugForUser([
                'id' => (int) ($listing['seller_id'] ?? 0),
                'store_slug' => (string) ($listing['seller_store_slug'] ?? ''),
                'email' => (string) ($listing['seller_email'] ?? ''),
            ]);
            $sellerTierPlan = (new App\Services\SellerTierService())->resolveForSeller((int) ($listing['seller_id'] ?? 0));
            $sellerBadgesList = (new App\Services\BadgeService())->forUser((int) ($listing['seller_id'] ?? 0), 'seller');
            ?>
            <div class="td-card p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]">
                        <?= e(copy_text('listing.detail_seller')) ?>
                    </p>
                    <?php if ($ratingCount > 0): ?>
                        <span
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#FEF3C7] text-[#92400E] text-xs font-bold shrink-0">
                            <?= td_icon('star-filled', 'w-3.5 h-3.5 text-[#D97706]') ?>
                            <span><?= number_format($ratingAvg, 1) ?></span>
                            <span class="font-medium opacity-80">(<?= $ratingCount ?>)</span>
                        </span>
                    <?php else: ?>
                        <span class="td-badge bg-[#F1F5F9] text-[#5B6578] shrink-0">Penjual baru</span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-3">
                    <?= App\Core\Avatar::render([
                        'id' => $listing['seller_id'] ?? 0,
                        'name' => $sellerNameStr,
                        'email' => $listing['seller_email'] ?? $sellerNameStr,
                        'avatar_path' => $listing['seller_avatar_path'] ?? '',
                    ], 'w-11 h-11') ?>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="/toko/<?= e(rawurlencode($sellerStoreSlug)) ?>"
                                class="font-bold text-base text-[#14213D] hover:text-[#00B65E] transition-colors truncate">
                                <?= e($sellerNameStr) ?>
                            </a>
                            <?php if ($showOfficialStore): ?>
                                <span class="td-badge bg-[#DBEAFE] text-[#1E40AF] text-[10px]">
                                    <?= td_icon('shield', 'w-3 h-3') ?>
                                    <span>Official Store</span>
                                </span>
                            <?php elseif ($showStarSeller): ?>
                                <span class="td-badge bg-[#FEF3C7] text-[#92400E] text-[10px]">
                                    <?= td_icon('star-filled', 'w-3 h-3') ?>
                                    <span>Star Seller</span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if ($isVerified): ?>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#16A34A]">
                                <?= td_icon('check-circle', 'w-3.5 h-3.5 shrink-0') ?>
                                <span><?= e(copy_text('browse.verified_seller')) ?></span>
                            </span>
                        <?php else: ?>
                            <span class="text-xs text-[#5B6578]"><?= e(copy_text('auth.kyc_labels.none')) ?></span>
                        <?php endif; ?>
                        <?php App\Core\View::partial('user_badges', [
                            'tierInfo' => $sellerTierPlan,
                            'userBadges' => $sellerBadgesList,
                            'maxBadges' => 4,
                        ]); ?>
                    </div>
                </div>

                <div class="pt-1 grid <?= empty($isOwner) ? 'grid-cols-2' : 'grid-cols-1' ?> gap-2">
                    <a href="/toko/<?= e(rawurlencode($sellerStoreSlug)) ?>"
                        class="td-btn td-btn-secondary w-full text-xs min-h-[40px]">
                        <?= td_icon('user', 'w-4 h-4') ?>
                        <span>Lihat Toko</span>
                    </a>
                    <?php if (empty($isOwner)): ?>
                        <a href="/listing/<?= (int) $listing['id'] ?>/chat"
                            class="td-btn td-btn-secondary w-full text-xs min-h-[40px]">
                            <?= td_icon('message', 'w-4 h-4') ?>
                            <span>Chat Penjual</span>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($sellerReviews)): ?>
                    <div class="pt-3 border-t border-[#E3E7EE] space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Ulasan Pembeli Terbaru</p>
                        <div class="space-y-2.5">
                            <?php foreach ($sellerReviews as $rev): ?>
                                <div class="rounded-[10px] bg-[#F4F6F9] border border-[#E5E9F0] p-3 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="text-xs font-semibold text-[#111827]"><?= e(\App\Services\ReviewService::maskBuyerName((string) ($rev['buyer_name'] ?? ''))) ?></span>
                                        <span class="inline-flex items-center gap-0.5 text-[#D97706]"
                                            aria-label="<?= (int) $rev['rating'] ?> dari 5 bintang">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <?= td_icon($s <= (int) $rev['rating'] ? 'star-filled' : 'star', 'w-3.5 h-3.5') ?>
                                            <?php endfor; ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($rev['comment'])): ?>
                                        <p class="text-xs text-[#5B6578] leading-relaxed"><?= e((string) $rev['comment']) ?></p>
                                    <?php endif; ?>
                                    <p class="text-[10px] text-[#5B6578]">
                                        <?= e(Formatter::datetime((string) $rev['created_at'])) ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($isOwner)): ?>
                <div class="text-right">
                    <?php if (is_array($currentUser)): ?>
                        <button type="button" data-modal-open="report-listing-modal"
                            class="text-xs font-medium text-[#5B6578] hover:text-[#DC2626] underline min-h-[44px] inline-flex items-center">
                            <?= e(copy_text('report.button')) ?>
                        </button>
                    <?php else: ?>
                        <a href="/masuk"
                            class="text-xs font-medium text-[#5B6578] hover:text-[#DC2626] underline min-h-[44px] inline-flex items-center">
                            <?= e(copy_text('report.button')) ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($relatedListings)): ?>
        <div class="pt-6 border-t border-[#E3E7EE] space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#111827]">Listing Lain di <?= e((string) $listing['game_name']) ?></h2>
                <a href="/game/<?= e((string) $listing['game_slug']) ?>"
                    class="text-xs sm:text-sm font-semibold text-[#00B65E] hover:underline">Lihat semua</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <?php foreach ($relatedListings as $rl): ?>
                    <?php $rlIcon = (string) ($rl['game_icon_path'] ?? $listing['game_icon_path'] ?? ''); ?>
                    <a href="/listing/<?= (int) $rl['id'] ?>"
                        class="td-card p-4 flex items-center gap-3.5 hover:shadow-card-hover transition-shadow">
                        <?php if ($rlIcon !== ''): ?>
                            <img src="<?= e($rlIcon) ?>" alt="<?= e((string) ($rl['game_name'] ?? $listing['game_name'])) ?>"
                                loading="lazy" class="w-11 h-11 aspect-square object-cover rounded-[10px] shrink-0">
                        <?php endif; ?>
                        <div class="min-w-0 space-y-1">
                            <p class="font-bold text-sm text-[#111827] line-clamp-2 leading-snug">
                                <?= e((string) $rl['title']) ?>
                            </p>
                            <p class="text-base font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah((int) $rl['price'])) ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if (empty($isOwner) && is_array($currentUser)): ?>
    <div id="report-listing-modal" data-modal aria-hidden="true" role="dialog" aria-modal="true"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#14213D]/50">
        <div class="td-card w-full max-w-md p-6 space-y-4 shadow-modal">
            <div class="space-y-1">
                <h3 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('report.title')) ?></h3>
                <p class="text-sm text-[#5B6578]"><?= e(copy_text('report.sub')) ?></p>
            </div>
            <form action="/listing/<?= (int) $listing['id'] ?>/lapor" method="post" class="space-y-4">
                <?= App\Core\Csrf::field() ?>
                <div>
                    <label for="report-reason" class="td-label"><?= e(copy_text('report.reason_label')) ?></label>
                    <select id="report-reason" name="reason" required class="td-input">
                        <?php foreach ($reportReasons as $code => $label): ?>
                            <option value="<?= e((string) $code) ?>"><?= e((string) $label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="report-details" class="td-label"><?= e(copy_text('report.details_label')) ?></label>
                    <textarea id="report-details" name="details" rows="3" class="td-input"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" data-modal-close
                        class="td-btn td-btn-secondary"><?= e(copy_text('buttons.cancel')) ?></button>
                    <button type="submit" class="td-btn td-btn-primary"><?= e(copy_text('report.submit')) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>