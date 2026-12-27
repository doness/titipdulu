<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');
?>

<section class="td-container py-8 sm:py-12 space-y-8">
    <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-[#5B6578] flex flex-wrap items-center gap-2">
        <a href="/" class="hover:text-[#00B65E]">Beranda</a>
        <span>/</span>
        <a href="/game/ingress" class="hover:text-[#00B65E]">Ingress</a>
        <span>/</span>
        <span class="text-[#111827] font-semibold"><?= e($cityName) ?></span>
    </nav>

    <div class="td-card p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="space-y-2">
            <span class="td-badge bg-[#E8F8F0] text-[#008A45]">Drop Capsule Tatap Muka</span>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Jual Beli Item Ingress <?= e($cityName) ?></h1>
            <p class="text-sm text-[#5B6578] max-w-2xl">
                Temukan XMP Burster, Resonator, Power Cube, dan Portal Shield dari Agent di <?= e($cityName) ?>. Koordinasi titik temu lewat chat pesanan, dana ditahan aman di rekening bersama Titip Dulu.
            </p>
        </div>
        <a href="/jual/baru<?= is_array($game ?? null) ? '?game_id=' . (int) $game['id'] : '' ?>" class="td-btn td-btn-emerald shrink-0">
            Pasang Listing Ingress <?= e($cityName) ?>
        </a>
    </div>

    <?php if (is_array($game ?? null)): ?>
        <div class="rounded-[16px] border border-[#FCD34D] bg-[#FFFBEB] p-5 space-y-1">
            <div class="flex items-center gap-2 text-[#B45309] font-bold text-sm">
                <?= td_icon('alert', 'w-4 h-4') ?>
                <span>Aturan serah terima Capsule Ingress</span>
            </div>
            <p class="text-sm text-[#78350F] leading-relaxed"><?= e((string) $game['risk_note']) ?></p>
        </div>
    <?php endif; ?>

    <div class="space-y-4">
        <h2 class="text-xl font-bold text-[#111827]">Listing Ingress di <?= e($cityName) ?></h2>
        <?php if (empty($listings)): ?>
            <?php App\Core\View::partial('empty_state', [
                'message' => 'Belum ada listing Ingress di ' . $cityName . '. Mau jadi Agent pertama yang pasang listing di sini?',
                'ctaHref' => '/jual/baru' . (is_array($game ?? null) ? '?game_id=' . (int) $game['id'] : ''),
                'ctaLabel' => copy_text('buttons.start_selling'),
            ]); ?>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($listings as $item): ?>
                    <a href="/listing/<?= (int) $item['id'] ?>" class="td-card p-4 space-y-2 hover:shadow-card-hover transition-shadow">
                        <h3 class="font-bold text-sm text-[#111827]"><?= e((string) $item['title']) ?></h3>
                        <p class="text-base font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah((int) $item['price'])) ?></p>
                        <p class="text-xs text-[#5B6578]"><?= e((string) ($item['city'] ?? $cityName)) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="td-card p-5 space-y-3">
        <h2 class="text-base font-bold text-[#111827]">Kota Ingress Lainnya</h2>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($allCities as $cSlug => $cLabel): ?>
                <a href="/game/ingress/kota/<?= e($cSlug) ?>" class="px-3.5 py-2 rounded-full text-xs font-semibold transition-colors <?= $cSlug === $citySlug ? 'bg-[#00B65E] text-white' : 'bg-[#F4F6F9] text-[#111827] hover:bg-[#E8F8F0]' ?>">
                    <?= e($cLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
