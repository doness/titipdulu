<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$gameName = (string) $game['name'];
$methods = is_array($game['allowed_delivery_methods'] ?? null) ? $game['allowed_delivery_methods'] : [];
$platforms = is_array($game['platforms'] ?? null) ? $game['platforms'] : ['mobile'];
?>

<section class="td-container py-8 sm:py-12 space-y-8">
    <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-[#5B6578] flex flex-wrap items-center gap-2">
        <a href="/" class="hover:text-[#00B65E]">Beranda</a>
        <span>/</span>
        <a href="/katalog" class="hover:text-[#00B65E]"><?= e(copy_text('nav.catalog')) ?></a>
        <span>/</span>
        <span class="text-[#111827] font-semibold"><?= e($gameName) ?></span>
    </nav>

    <div class="td-card p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="flex items-start gap-4">
            <?php if (!empty($game['icon_path'])): ?>
                <img src="<?= e((string) $game['icon_path']) ?>" alt="<?= e($gameName) ?>" width="72" height="72"
                    class="w-16 h-16 sm:w-20 sm:h-20 aspect-square object-cover rounded-[16px] shadow-card shrink-0">
            <?php endif; ?>
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <?php foreach ($platforms as $pl): ?>
                        <span class="td-badge bg-[#E8F8F0] text-[#008A45]"><?= e(strtoupper((string) $pl)) ?></span>
                    <?php endforeach; ?>
                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= (int) $totalListings ?> listing aktif</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Rekber Jual Beli Item dan Akun
                    <?= e($gameName) ?>
                </h1>
                <p class="text-sm text-[#5B6578] max-w-2xl">
                    Transaksi <?= e($gameName) ?> di Titip Dulu memakai rekening bersama. Dana pembeli ditahan sampai
                    barang diterima sesuai cara serah terima yang diizinkan.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="/jelajah?game=<?= e((string) $game['slug']) ?>" class="td-btn td-btn-secondary">Filter Detail</a>
            <a href="/jual/baru?game_id=<?= (int) $game['id'] ?>" class="td-btn td-btn-emerald">Jual
                <?= e($gameName) ?></a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 td-card p-5 space-y-2.5">
            <h2 class="text-sm font-bold text-[#111827]">Metode serah terima yang didukung</h2>
            <ul class="space-y-1.5 text-sm text-[#5B6578]">
                <?php foreach ($methods as $m): ?>
                    <li class="flex items-center gap-2">
                        <span class="text-[#00B65E]"><?= td_icon('check-circle', 'w-4 h-4') ?></span>
                        <span><?= e(copy_text('listing.delivery_labels.' . (string) $m)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="lg:col-span-7 rounded-[16px] border border-[#FCD34D] bg-[#FFFBEB] p-5 space-y-1.5">
            <div class="flex items-center gap-2 text-[#B45309] font-bold text-sm">
                <?= td_icon('alert', 'w-4 h-4') ?>
                <span><?= e(copy_text('browse.risk_label')) ?>: <?= e($gameName) ?></span>
            </div>
            <p class="text-sm text-[#78350F] leading-relaxed"><?= e((string) $game['risk_note']) ?></p>
        </div>
    </div>

    <?php if (!empty($ingressCities)): ?>
        <div class="td-card p-5 space-y-3">
            <h2 class="text-base font-bold text-[#111827]">Cari Drop Capsule Ingress Berdasarkan Kota</h2>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($ingressCities as $cSlug => $cName): ?>
                    <a href="/game/ingress/kota/<?= e($cSlug) ?>"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-xs font-semibold text-[#111827] transition-colors">
                        <?= td_icon('map-pin', 'w-3.5 h-3.5 text-[#00B65E]') ?>
                        <span>Ingress <?= e($cName) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="space-y-4">
        <h2 class="text-xl font-bold text-[#111827]">Listing Aktif <?= e($gameName) ?></h2>
        <?php if (empty($listings)): ?>
            <?php App\Core\View::partial('empty_state', [
                'message' => copy_text('browse.empty_listing'),
                'ctaHref' => '/jual/baru?game_id=' . (int) $game['id'],
                'ctaLabel' => copy_text('buttons.start_selling'),
            ]); ?>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($listings as $item): ?>
                    <a href="/listing/<?= (int) $item['id'] ?>"
                        class="td-card p-4 flex gap-3.5 items-start hover:shadow-card-hover transition-shadow">
                        <div class="w-16 h-16 rounded-[12px] overflow-hidden shrink-0 bg-[#EAF2F7]">
                            <?php if (!empty($item['cover_image_id'])): ?>
                                <img <?= App\Core\Asset::listingImageAttrs((int) $item['cover_image_id'], isset($item['cover_file_path']) ? (string) $item['cover_file_path'] : null) ?>
                                    alt="<?= e((string) $item['title']) ?>" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            <?php elseif (!empty($game['icon_path'])): ?>
                                <img src="<?= e((string) $game['icon_path']) ?>" alt="<?= e($gameName) ?>" loading="lazy"
                                    class="w-full h-full object-cover">
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <h3 class="font-bold text-sm text-[#111827] line-clamp-2"><?= e((string) $item['title']) ?></h3>
                            <p class="text-base font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah((int) $item['price'])) ?>
                            </p>
                            <p class="text-xs text-[#5B6578]">
                                <?= e(copy_text('listing.delivery_labels.' . (string) $item['delivery_method'])) ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($seoParagraphs) && is_array($seoParagraphs)): ?>
        <article class="td-card p-6 space-y-3.5">
            <h2 class="text-lg font-bold text-[#111827]">Panduan dan Informasi Rekber <?= e($gameName) ?> di Titip Dulu</h2>
            <div class="space-y-3 text-sm text-[#5B6578] leading-relaxed">
                <?php foreach ($seoParagraphs as $para): ?>
                    <p><?= e((string) $para) ?></p>
                <?php endforeach; ?>
            </div>
            <div class="pt-3 border-t border-[#E5E9F0] flex flex-wrap items-center gap-2 text-xs font-semibold">
                <a href="/game/<?= e((string) $game['slug']) ?>/beli-akun"
                    class="px-3 py-1.5 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] text-[#14213D] hover:text-[#008A45] border border-[#E5E9F0]">Beli
                    Akun <?= e($gameName) ?></a>
                <a href="/game/<?= e((string) $game['slug']) ?>/beli-item"
                    class="px-3 py-1.5 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] text-[#14213D] hover:text-[#008A45] border border-[#E5E9F0]">Beli
                    Item <?= e($gameName) ?></a>
                <a href="/game/<?= e((string) $game['slug']) ?>/rekber"
                    class="px-3 py-1.5 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] text-[#14213D] hover:text-[#008A45] border border-[#E5E9F0]">Jasa
                    Rekber <?= e($gameName) ?></a>
                <a href="/game/<?= e((string) $game['slug']) ?>/cara-aman"
                    class="px-3 py-1.5 rounded-full bg-[#F4F6F9] hover:bg-[#E8F8F0] text-[#14213D] hover:text-[#008A45] border border-[#E5E9F0]">Cara
                    Aman <?= e($gameName) ?></a>
            </div>
        </article>
    <?php endif; ?>

    <div class="td-card p-6 space-y-4" data-faq-accordion>
        <h2 class="text-lg font-bold text-[#111827]">Pertanyaan Umum Transaksi <?= e($gameName) ?></h2>
        <div class="divide-y divide-[#E3E7EE]">
            <?php foreach ($gameFaq as $idx => $f): ?>
                <details name="td-game-faq" class="py-3.5 group" <?= $idx === 0 ? 'open' : '' ?>>
                    <summary
                        class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-sm sm:text-base text-[#111827] min-h-[44px]">
                        <span><?= e($f['q']) ?></span>
                        <span
                            class="text-[#5B6578] shrink-0 group-open:rotate-180 transition-transform duration-150"><?= td_icon('chevron-down', 'w-4 h-4') ?></span>
                    </summary>
                    <p class="mt-2 text-sm text-[#5B6578] leading-relaxed"><?= e($f['a']) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!empty($relatedGames)): ?>
        <?php
        $curLandingGenre = strtolower((string) ($game['genre'] ?? ''));
        $relatedHeading = $curLandingGenre === 'ai_saas'
            ? 'Layanan AI & SaaS Serupa'
            : ($curLandingGenre === 'akun_digital' ? 'Akun Digital & Layanan Serupa' : 'Game Serupa Lainnya');
        ?>
        <div class="space-y-3">
            <h2 class="text-lg font-bold text-[#111827]"><?= e($relatedHeading) ?></h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <?php foreach ($relatedGames as $rg): ?>
                    <a href="/game/<?= e((string) $rg['slug']) ?>"
                        class="td-card p-3 flex items-center gap-2.5 hover:shadow-card-hover transition-shadow">
                        <?php if (!empty($rg['icon_path'])): ?>
                            <img src="<?= e((string) $rg['icon_path']) ?>" alt="<?= e((string) $rg['name']) ?>" loading="lazy"
                                class="w-10 h-10 aspect-square object-cover rounded-[10px] shrink-0">
                        <?php endif; ?>
                        <span class="text-xs font-bold text-[#111827] truncate"><?= e((string) $rg['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>