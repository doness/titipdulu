<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$selectedSlug = is_array($selectedGame ?? null) ? (string) $selectedGame['slug'] : '';
$attrQuery = is_array($rawQuery['attr'] ?? null) ? $rawQuery['attr'] : [];

$buildPageUrl = static function (int $targetPage) use ($rawQuery): string {
    $q = $rawQuery;
    $q['page'] = $targetPage;
    return '/jelajah?' . http_build_query($q);
};

// Kurasi 7 game terpopuler yang berbeda-beda agar pas dalam 1 baris bersih tanpa scrollbar
$featuredSlugs = ['ingress', 'mobile-legends', 'free-fire', 'pubg-mobile', 'roblox', 'valorant', 'genshin-impact'];
$gamesBySlug = [];
foreach ($games as $g) {
    $gamesBySlug[(string) $g['slug']] = $g;
}
$quickGames = [];
foreach ($featuredSlugs as $fs) {
    if (isset($gamesBySlug[$fs])) {
        $quickGames[] = $gamesBySlug[$fs];
    }
}
if (is_array($selectedGame ?? null)) {
    $alreadyInQuick = false;
    foreach ($quickGames as $qg) {
        if ((string) $qg['slug'] === $selectedSlug) {
            $alreadyInQuick = true;
            break;
        }
    }
    if (!$alreadyInQuick) {
        array_unshift($quickGames, $selectedGame);
    }
}
?>

<section class="td-container py-8 sm:py-10 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">
                <?= is_array($selectedGame ?? null) ? e((string) $selectedGame['name']) : e(copy_text('browse.title')) ?>
            </h1>
            <p class="text-sm text-[#5B6578]"><?= e(copy_text('browse.subtitle')) ?></p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-filter-toggle aria-expanded="false" aria-controls="browse-filter-panel" class="lg:hidden td-btn td-btn-secondary">
                <?= td_icon('menu', 'w-4 h-4') ?>
                <span><?= e(copy_text('browse.filter_button')) ?></span>
            </button>
            <a href="/jual/baru<?= is_array($selectedGame ?? null) ? '?game_id=' . (int) $selectedGame['id'] : '' ?>" class="td-btn td-btn-emerald">
                <?= e(copy_text('listing.action_new')) ?>
            </a>
        </div>
    </div>

    <div class="flex items-center gap-2" data-strip-scroll>
        <div class="flex items-center gap-2 overflow-x-auto td-no-scrollbar flex-1 py-0.5" data-strip-track>
            <a
                href="/jelajah"
                class="px-3.5 min-h-[40px] inline-flex items-center gap-1.5 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap border transition-colors duration-150 shrink-0 <?= $selectedSlug === '' ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#14213D] border-[#E3E7EE] hover:bg-[#F4F6F9]' ?>"
            >
                <?= e(copy_text('browse.all_games')) ?>
            </a>
            <?php foreach ($quickGames as $g): ?>
                <?php $active = $selectedSlug === (string) $g['slug']; ?>
                <a
                    href="/jelajah?game=<?= e((string) $g['slug']) ?>"
                    class="pl-2 pr-3.5 min-h-[40px] inline-flex items-center gap-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap border transition-colors duration-150 shrink-0 <?= $active ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#14213D] border-[#E3E7EE] hover:bg-[#F4F6F9]' ?>"
                >
                    <?php if (!empty($g['icon_path'])): ?>
                        <img src="<?= e((string) $g['icon_path']) ?>" alt="" width="22" height="22" class="w-5 h-5 aspect-square object-cover rounded-full">
                    <?php endif; ?>
                    <span><?= e((string) $g['name']) ?></span>
                </a>
            <?php endforeach; ?>
            <a
                href="/katalog"
                class="px-3.5 min-h-[40px] inline-flex items-center gap-1 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap border border-dashed border-[#CBD5E1] text-[#00B65E] hover:bg-[#E8F8F0] transition-colors duration-150 shrink-0"
            >
                <span><?= e(copy_text('catalog.view_all_count', ['count' => (string) count($games)])) ?></span>
                <?= td_icon('arrow-right', 'w-3.5 h-3.5') ?>
            </a>
        </div>

        <div class="hidden sm:flex items-center gap-1 shrink-0">
            <button type="button" data-strip-prev aria-label="Geser kiri" class="w-9 h-9 rounded-full bg-white border border-[#E5E9F0] hover:bg-[#F4F6F9] text-[#5B6578] flex items-center justify-center transition-colors">
                <?= td_icon('chevron-left', 'w-4 h-4') ?>
            </button>
            <button type="button" data-strip-next aria-label="Geser kanan" class="w-9 h-9 rounded-full bg-white border border-[#E5E9F0] hover:bg-[#F4F6F9] text-[#5B6578] flex items-center justify-center transition-colors">
                <?= td_icon('chevron-right', 'w-4 h-4') ?>
            </button>
        </div>
    </div>

    <?php if (is_array($selectedGame ?? null)): ?>
        <div class="rounded-[14px] border border-[#FCD34D] bg-[#FFFBEB] p-4 flex items-start gap-3">
            <span class="text-[#B45309] mt-0.5 shrink-0"><?= td_icon('alert', 'w-4 h-4') ?></span>
            <div class="space-y-0.5 text-sm">
                <p class="font-bold text-[#B45309]"><?= e(copy_text('browse.risk_label')) ?>: <?= e((string) $selectedGame['name']) ?></p>
                <p class="text-[#78350F] leading-relaxed text-xs sm:text-sm"><?= e((string) $selectedGame['risk_note']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <aside id="browse-filter-panel" data-filter-panel class="hidden lg:block lg:col-span-3 td-card p-5 space-y-4">
            <form action="/jelajah" method="get" data-browse-filter-form class="space-y-4">
                <div>
                    <label for="f-game" class="td-label"><?= e(copy_text('listing.field_game')) ?></label>
                    <select id="f-game" name="game" class="td-input">
                        <option value=""><?= e(copy_text('browse.all_games')) ?></option>
                        <?php foreach ($games as $g): ?>
                            <option value="<?= e((string) $g['slug']) ?>" <?= $selectedSlug === (string) $g['slug'] ? 'selected' : '' ?>>
                                <?= e((string) $g['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="f-q" class="td-label"><?= e(copy_text('nav.search_label')) ?></label>
                    <input id="f-q" type="search" name="q" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Kata kunci judul atau kota" class="td-input">
                </div>

                <div>
                    <label for="f-type" class="td-label"><?= e(copy_text('browse.filter_type')) ?></label>
                    <select id="f-type" name="type" class="td-input">
                        <option value=""><?= e(copy_text('browse.filter_type_all')) ?></option>
                        <option value="item" <?= ($filters['type'] ?? '') === 'item' ? 'selected' : '' ?>><?= e(copy_text('listing.type_item')) ?></option>
                        <option value="koin" <?= ($filters['type'] ?? '') === 'koin' ? 'selected' : '' ?>><?= e(copy_text('listing.type_koin')) ?></option>
                        <option value="akun" <?= ($filters['type'] ?? '') === 'akun' ? 'selected' : '' ?>><?= e(copy_text('listing.type_akun')) ?></option>
                    </select>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="f-min" class="td-label">Harga minimum</label>
                        <div class="td-rupiah-wrap">
                            <span class="td-rupiah-prefix">Rp</span>
                            <input id="f-min" type="text" inputmode="numeric" data-rupiah-input name="min_price" value="<?= !empty($filters['min_price']) ? (int) $filters['min_price'] : '' ?>" placeholder="15.000" class="td-rupiah-input">
                        </div>
                    </div>
                    <div>
                        <label for="f-max" class="td-label">Harga maksimum</label>
                        <div class="td-rupiah-wrap">
                            <span class="td-rupiah-prefix">Rp</span>
                            <input id="f-max" type="text" inputmode="numeric" data-rupiah-input name="max_price" value="<?= !empty($filters['max_price']) ? (int) $filters['max_price'] : '' ?>" placeholder="5.000.000" class="td-rupiah-input">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="f-city" class="td-label"><?= e(copy_text('browse.filter_city')) ?></label>
                    <input id="f-city" type="text" name="city" value="<?= e((string) ($filters['city'] ?? '')) ?>" placeholder="<?= e(copy_text('browse.filter_city_placeholder')) ?>" class="td-input">
                </div>

                <?php if (!empty($filterableFields)): ?>
                    <div class="pt-3 border-t border-[#E3E7EE] space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('listing.section_attributes')) ?></p>
                        <?php foreach ($filterableFields as $field): ?>
                            <?php
                            $fname = (string) ($field['name'] ?? '');
                            $flabel = (string) ($field['label'] ?? $fname);
                            $ftype = (string) ($field['type'] ?? 'text');
                            $fval = is_scalar($attrQuery[$fname] ?? null) ? (string) $attrQuery[$fname] : '';
                            if ($fname === 'city') {
                                continue;
                            }
                            ?>
                            <div>
                                <label for="fa-<?= e($fname) ?>" class="td-label"><?= e($flabel) ?></label>
                                <?php if ($ftype === 'select'): ?>
                                    <select id="fa-<?= e($fname) ?>" name="attr[<?= e($fname) ?>]" class="td-input">
                                        <option value=""><?= e(copy_text('browse.filter_type_all')) ?></option>
                                        <?php foreach (($field['options'] ?? []) as $opt): ?>
                                            <option value="<?= e((string) $opt['value']) ?>" <?= $fval === (string) $opt['value'] ? 'selected' : '' ?>>
                                                <?= e((string) $opt['label']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input id="fa-<?= e($fname) ?>" type="text" name="attr[<?= e($fname) ?>]" value="<?= e($fval) ?>" class="td-input">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="f-sort" class="td-label"><?= e(copy_text('browse.filter_sort')) ?></label>
                    <select id="f-sort" name="sort" class="td-input">
                        <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>><?= e(copy_text('browse.sort_newest')) ?></option>
                        <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>><?= e(copy_text('browse.sort_price_asc')) ?></option>
                        <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>><?= e(copy_text('browse.sort_price_desc')) ?></option>
                    </select>
                </div>

                <div class="flex flex-col gap-2 pt-2">
                    <button type="submit" class="td-btn td-btn-emerald w-full"><?= e(copy_text('browse.filter_apply')) ?></button>
                    <a href="/jelajah<?= $selectedSlug !== '' ? '?game=' . e($selectedSlug) : '' ?>" class="td-btn td-btn-secondary w-full"><?= e(copy_text('browse.filter_reset')) ?></a>
                </div>
            </form>
        </aside>

        <div class="lg:col-span-9 space-y-4">
            <div data-browse-skeleton class="hidden">
                <?php App\Core\View::partial('skeleton', ['variant' => 'listing_cards', 'count' => 6]); ?>
            </div>

            <div data-browse-results class="space-y-4">
            <div class="flex items-center justify-between text-xs sm:text-sm text-[#5B6578]">
                <p><?= e(copy_text('browse.results_count', ['count' => (string) $total])) ?></p>
            </div>

            <?php if (empty($listings)): ?>
                <?php App\Core\View::partial('empty_state', [
                    'message' => copy_text('browse.empty_listing'),
                    'ctaHref' => '/jual/baru' . (is_array($selectedGame ?? null) ? '?game_id=' . (int) $selectedGame['id'] : ''),
                    'ctaLabel' => copy_text('buttons.start_selling'),
                ]); ?>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                    <?php foreach ($listings as $item): ?>
                        <?php
                        $accent = (string) ($item['game_accent_color'] ?? '#0B3B5C');
                        $isVerified = ($item['seller_kyc_status'] ?? '') === 'verified';
                        $typeVal = (string) ($item['type'] ?? 'item');
                        $typeLabel = $typeVal === 'akun'
                            ? copy_text('listing.type_akun')
                            : ($typeVal === 'koin' ? copy_text('listing.type_koin') : copy_text('listing.type_item'));
                        ?>
                        <a href="/listing/<?= (int) $item['id'] ?>" class="td-card overflow-hidden hover:shadow-card-hover transition-all duration-150 hover:-translate-y-0.5 flex flex-col">
                            <?php if (!empty($item['cover_image_id'])): ?>
                                <div class="h-44 bg-[#EAF2F7] overflow-hidden relative">
                                    <img
                                        <?= App\Core\Asset::listingImageAttrs((int) $item['cover_image_id'], isset($item['cover_file_path']) ? (string) $item['cover_file_path'] : null) ?>
                                        alt="<?= e((string) $item['title']) ?>"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover"
                                    >
                                    <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/95 text-[#111827]">
                                        <?= e((string) $item['game_name']) ?>
                                    </span>
                                    <?php if ((int) ($item['active_bid'] ?? 0) > 0): ?>
                                        <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#B45309] shadow-sm">
                                            Dipromosikan
                                        </span>
                                    <?php endif; ?>
                                    <span class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#0B3B5C] text-white">
                                        <?= e($typeLabel) ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="h-28 p-4 flex items-center justify-between text-white" style="background: linear-gradient(135deg, <?= e($accent) ?> 0%, #0F172A 130%);">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <?php if (!empty($item['game_icon_path'])): ?>
                                            <img src="<?= e((string) $item['game_icon_path']) ?>" alt="" width="48" height="48" loading="lazy" class="w-12 h-12 aspect-square object-cover rounded-[12px] ring-2 ring-white/25 shrink-0">
                                        <?php endif; ?>
                                        <span class="text-xs font-bold text-white truncate"><?= e((string) $item['game_name']) ?></span>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/15 backdrop-blur-sm text-white shrink-0">
                                        <?= e($typeLabel) ?>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                <div class="space-y-1.5">
                                    <h2 class="font-bold text-sm sm:text-base text-[#111827] line-clamp-2 leading-snug">
                                        <?= e((string) $item['title']) ?>
                                    </h2>
                                    <p class="text-lg font-extrabold text-[#00B65E]">
                                        <?= e(Formatter::rupiah((int) $item['price'])) ?>
                                    </p>
                                </div>

                                <div class="space-y-1.5 pt-2.5 border-t border-[#E3E7EE] text-xs text-[#5B6578]">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate font-medium"><?= e((string) $item['seller_name']) ?></span>
                                        <?php if ($isVerified): ?>
                                            <span class="inline-flex items-center gap-1 text-[#00B65E] font-semibold shrink-0">
                                                <?= td_icon('check-circle', 'w-3.5 h-3.5') ?>
                                                <span><?= e(copy_text('browse.verified_seller')) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate"><?= e(copy_text('listing.delivery_labels.' . (string) $item['delivery_method'])) ?></span>
                                        <?php if (!empty($item['city'])): ?>
                                            <span class="shrink-0 font-semibold text-[#111827]"><?= e((string) $item['city']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Paginasi" class="flex items-center justify-center gap-2 pt-4">
                        <?php if ($page > 1): ?>
                            <a href="<?= e($buildPageUrl($page - 1)) ?>" class="td-btn td-btn-secondary"><?= e(copy_text('browse.prev_page')) ?></a>
                        <?php endif; ?>
                        <span class="px-3 text-sm text-[#5B6578]"><?= $page ?> / <?= $totalPages ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e($buildPageUrl($page + 1)) ?>" class="td-btn td-btn-secondary"><?= e(copy_text('browse.next_page')) ?></a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
            </div>
        </div>
    </div>
</section>
