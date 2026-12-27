<?php
declare(strict_types=1);
App\Core\View::partial('icons');

$genres = App\Core\Copy::raw('catalog.genres') ?: [];
$platformTabs = [
    ['all', 'layers', copy_text('catalog.platform_all')],
    ['mobile', 'smartphone', copy_text('catalog.platform_mobile')],
    ['pc', 'monitor', copy_text('catalog.platform_pc')],
    ['console', 'tv', copy_text('catalog.platform_console')],
];
?>

<section class="td-container py-8 sm:py-12 space-y-6" data-platform-tabs>
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-1.5">
            <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('catalog.title')) ?></h1>
            <p class="text-sm text-[#5B6578]"><?= e(copy_text('catalog.subtitle')) ?></p>
        </div>
        <p class="text-sm font-semibold text-[#5B6578]">
            <span data-catalog-count><?= count($games) ?></span> <?= e(copy_text('catalog.games_available')) ?>
        </p>
    </div>

    <div class="td-card p-4 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-7 relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#5B6578]">
                    <?= td_icon('search', 'w-4 h-4') ?>
                </span>
                <input
                    type="search"
                    data-catalog-search
                    placeholder="<?= e(copy_text('catalog.search_placeholder')) ?>"
                    class="td-input pl-10"
                >
            </div>
            <div class="md:col-span-5">
                <select data-catalog-genre class="td-input" aria-label="<?= e(copy_text('catalog.genre_label')) ?>">
                    <option value=""><?= e(copy_text('catalog.genre_all')) ?></option>
                    <?php foreach ($genres as $gKey => $gLabel): ?>
                        <option value="<?= e((string) $gKey) ?>"><?= e((string) $gLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <?php foreach ($platformTabs as [$pKey, $pIcon, $pLabel]): ?>
                <button
                    type="button"
                    data-platform-btn="<?= e($pKey) ?>"
                    aria-pressed="<?= $pKey === 'all' ? 'true' : 'false' ?>"
                    class="inline-flex items-center gap-1.5 px-4 min-h-[40px] rounded-full text-xs sm:text-sm font-semibold border transition-colors duration-150 <?= $pKey === 'all' ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#111827] border-[#E5E9F0] hover:bg-[#F4F6F9]' ?>"
                >
                    <?= td_icon($pIcon, 'w-4 h-4') ?>
                    <span><?= e($pLabel) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5">
        <?php foreach ($games as $game): ?>
            <?php
            $isIngress = ($game['slug'] ?? '') === 'ingress';
            $count = (int) ($game['active_listing_count'] ?? 0);
            $accent = (string) ($game['accent_color'] ?? '#0B3B5C');
            $platforms = is_array($game['platforms'] ?? null) ? $game['platforms'] : ['mobile'];
            $genre = (string) ($game['genre'] ?? 'lainnya');
            $genreLabel = (string) ($genres[$genre] ?? $genre);
            ?>
            <a
                href="/game/<?= e((string) $game['slug']) ?>"
                data-game-card
                data-platforms="<?= e(implode(',', $platforms)) ?>"
                data-genre="<?= e($genre) ?>"
                data-name="<?= e((string) $game['name']) ?>"
                class="group rounded-[16px] overflow-hidden relative p-4 min-h-[138px] flex flex-col items-center justify-center text-center gap-2 shadow-card hover:shadow-card-hover transition-all duration-150 hover:-translate-y-0.5 text-white"
                style="background: linear-gradient(145deg, <?= e($accent) ?> 0%, #0F172A 135%);"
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

                <div class="w-full space-y-0.5">
                    <p class="font-bold text-xs sm:text-sm truncate"><?= e((string) $game['name']) ?></p>
                    <p class="text-[10px] text-white/80 truncate"><?= e($genreLabel) ?> · <?= $count ?> listing</p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
