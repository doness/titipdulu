<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$guides = is_array($guides ?? null) ? $guides : [];
$cities = is_array($cities ?? null) ? $cities : [];
$popularGames = is_array($popularGames ?? null) ? $popularGames : [];
?>

<section class="td-container py-6 sm:py-10 space-y-8">
    <div class="relative rounded-[18px] overflow-hidden bg-[#0F2942] text-white shadow-card min-h-[210px] sm:min-h-[260px] flex items-end">
        <img
            <?= App\Core\Asset::imgAttrs('/assets/seo/seo-guide.webp') ?>
            alt="Panduan Rekber dan Keamanan Transaksi Titip Dulu"
            width="1200"
            height="500"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 w-full h-full object-cover opacity-50"
        >
        <div class="absolute inset-0" style="background: linear-gradient(90deg, rgba(15,41,66,0.95) 0%, rgba(15,41,66,0.75) 60%, rgba(15,41,66,0.3) 100%);"></div>
        <div class="relative z-10 p-6 sm:p-10 max-w-3xl space-y-2.5">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#00B65E]/25 border border-[#00B65E]/50 text-[#A7F3D0]">
                <?= td_icon('shield', 'w-3.5 h-3.5') ?>
                <span>Pusat Edukasi &amp; Anti Penipuan</span>
            </span>
            <h1 class="text-2xl sm:text-4xl font-bold leading-tight">Panduan Aman Jual Beli Item dan Akun Digital</h1>
            <p class="text-sm sm:text-base text-white/85 leading-relaxed">
                Pelajari cara memeriksa akun sebelum beli, mengamankan bind login, hingga memanfaatkan rekening bersama di berbagai kota Indonesia.
            </p>
        </div>
    </div>

    <!-- Daftar 25 Panduan Editorial -->
    <div class="space-y-4">
        <h2 class="text-xl font-bold text-[#14213D]">Artikel Panduan Pilihan (<?= count($guides) ?>)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($guides as $slug => $g): ?>
                <a href="/panduan/<?= e($slug) ?>" class="td-card p-5 flex flex-col justify-between gap-3 hover:border-[#00B65E] transition-colors">
                    <div class="space-y-2">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E8F8F0] text-[#008A45]">
                            <?= e((string) $g['category']) ?>
                        </span>
                        <h3 class="text-base font-bold text-[#111827] leading-snug"><?= e((string) $g['title']) ?></h3>
                        <p class="text-xs sm:text-sm text-[#5B6578] line-clamp-3 leading-relaxed"><?= e((string) $g['summary']) ?></p>
                    </div>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#00B65E]">
                        <span>Baca panduan</span>
                        <?= td_icon('arrow-right', 'w-3.5 h-3.5') ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Hub Rekber per Game & Kota Besar -->
    <?php if ($popularGames !== [] && $cities !== []): ?>
        <div class="td-card p-5 sm:p-8 space-y-5">
            <div class="space-y-1">
                <h2 class="text-xl font-bold text-[#14213D]">Layanan Rekber per Game &amp; Kota Besar</h2>
                <p class="text-xs sm:text-sm text-[#5B6578]">Pilih kategori game atau kota terdekat untuk melihat panduan lokal, simulasi biaya, dan listing aktif.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach (array_slice($popularGames, 0, 8) as $pg): ?>
                    <div class="p-4 rounded-[12px] bg-[#F8FAFC] border border-[#E5E9F0] space-y-2">
                        <a href="/game/<?= e((string) $pg['slug']) ?>" class="font-bold text-sm text-[#14213D] hover:text-[#00B65E]">
                            <?= e((string) $pg['name']) ?>
                        </a>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach (array_slice($cities, 0, 6, true) as $cSlug => $cInfo): ?>
                                <a href="/rekber/<?= e((string) $pg['slug']) ?>/<?= e($cSlug) ?>" class="text-[11px] px-2 py-0.5 rounded bg-white border border-[#E5E9F0] text-[#5B6578] hover:text-[#008A45] hover:border-[#00B65E]">
                                    <?= e($cInfo['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
