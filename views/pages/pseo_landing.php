<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$breadcrumbs = is_array($breadcrumbs ?? null) ? $breadcrumbs : [];
$pageData = is_array($pageData ?? null) ? $pageData : [];
$listings = is_array($listings ?? null) ? $listings : [];
$stats = is_array($stats ?? null) ? $stats : ['count' => 0, 'min_price' => 0, 'max_price' => 0];
$feeRows = is_array($feeRows ?? null) ? $feeRows : [];
$relatedLinks = is_array($relatedLinks ?? null) ? $relatedLinks : [];
$primaryCta = is_array($primaryCta ?? null) ? $primaryCta : ['label' => 'Jelajahi Katalog', 'href' => '/jelajah'];
$secondaryCta = is_array($secondaryCta ?? null) ? $secondaryCta : ['label' => 'Mulai Jual', 'href' => '/jual/baru'];
$heroImg = (string) ($pageData['hero_image'] ?? '/assets/seo/seo-escrow.webp');
$sections = is_array($pageData['sections'] ?? null) ? $pageData['sections'] : [];
$checklist = is_array($pageData['checklist'] ?? null) ? $pageData['checklist'] : [];
$faqs = is_array($pageData['faqs'] ?? null) ? $pageData['faqs'] : [];
?>

<section class="td-container py-6 sm:py-10 space-y-6 sm:space-y-8">
    <!-- Breadcrumb -->
    <?php if ($breadcrumbs !== []): ?>
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-[#5B6578]">
            <?php foreach ($breadcrumbs as $idx => $bc): ?>
                <?php if ($idx > 0): ?>
                    <span aria-hidden="true">/</span>
                <?php endif; ?>
                <?php if (!empty($bc['href'])): ?>
                    <a href="<?= e((string) $bc['href']) ?>" class="hover:text-[#00B65E] transition-colors"><?= e((string) $bc['label']) ?></a>
                <?php else: ?>
                    <span class="font-semibold text-[#111827]"><?= e((string) $bc['label']) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <!-- Hero Editorial Card (LCP Optimized + CLS 0) -->
    <div class="relative rounded-[18px] overflow-hidden bg-[#0F2942] text-white shadow-card min-h-[240px] sm:min-h-[300px] flex items-end">
        <img
            <?= App\Core\Asset::imgAttrs($heroImg) ?>
            alt="<?= e((string) ($pageData['title'] ?? 'Titip Dulu')) ?>"
            width="1200"
            height="500"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 w-full h-full object-cover opacity-55"
        >
        <div class="absolute inset-0" style="background: linear-gradient(90deg, rgba(15,41,66,0.95) 0%, rgba(15,41,66,0.82) 55%, rgba(15,41,66,0.35) 100%);"></div>

        <div class="relative z-10 p-6 sm:p-10 max-w-3xl space-y-3 sm:space-y-4">
            <?php if (!empty($pageData['badge'])): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#00B65E]/25 border border-[#00B65E]/50 text-[#A7F3D0]">
                    <?= td_icon('shield', 'w-3.5 h-3.5') ?>
                    <span><?= e((string) $pageData['badge']) ?></span>
                </span>
            <?php endif; ?>

            <h1 class="text-2xl sm:text-4xl font-bold leading-tight tracking-tight">
                <?= e((string) ($pageData['title'] ?? '')) ?>
            </h1>

            <?php if (!empty($pageData['subtitle'])): ?>
                <p class="text-sm sm:text-base text-white/85 leading-relaxed max-w-2xl">
                    <?= e((string) $pageData['subtitle']) ?>
                </p>
            <?php endif; ?>

            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                <a href="<?= e((string) $primaryCta['href']) ?>" class="td-btn td-btn-emerald rounded-full text-xs sm:text-sm min-h-[42px] px-5">
                    <span><?= e((string) $primaryCta['label']) ?></span>
                    <?= td_icon('arrow-right', 'w-4 h-4') ?>
                </a>
                <a href="<?= e((string) $secondaryCta['href']) ?>" class="inline-flex items-center justify-center gap-1.5 px-5 min-h-[42px] rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs sm:text-sm font-semibold transition-colors">
                    <span><?= e((string) $secondaryCta['label']) ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- Konten Utama + Sidebar Checklist -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <article class="lg:col-span-8 space-y-6">
            <div class="td-card p-5 sm:p-8 space-y-6">
                <?php foreach ($sections as $sec): ?>
                    <div class="space-y-2">
                        <h2 class="text-lg sm:text-xl font-bold text-[#14213D]"><?= e((string) ($sec['heading'] ?? '')) ?></h2>
                        <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed"><?= e((string) ($sec['body'] ?? '')) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Tabel Simulasi Biaya Rekber Real-Time -->
            <?php if ($feeRows !== []): ?>
                <div class="td-card p-5 sm:p-6 space-y-4">
                    <div class="space-y-1">
                        <h2 class="text-lg font-bold text-[#14213D]">Simulasi Biaya Rekening Bersama</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Perhitungan langsung mengikuti tarif proteksi aktif di Titip Dulu saat ini (bebas biaya tersembunyi).</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0]">
                                <tr>
                                    <th class="px-3 py-2.5 font-semibold">Harga Item / Akun</th>
                                    <th class="px-3 py-2.5 font-semibold">Biaya Proteksi Pembeli</th>
                                    <th class="px-3 py-2.5 font-semibold">Total Bayar Pembeli</th>
                                    <th class="px-3 py-2.5 font-semibold">Bersih Diterima Penjual</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5E9F0]">
                                <?php foreach ($feeRows as $fr): ?>
                                    <tr>
                                        <td class="px-3 py-2.5 font-semibold text-[#111827]"><?= e(Formatter::rupiah($fr['price'])) ?></td>
                                        <td class="px-3 py-2.5 text-[#5B6578]"><?= e(Formatter::rupiah($fr['buyer_fee'])) ?></td>
                                        <td class="px-3 py-2.5 font-bold text-[#008A45]"><?= e(Formatter::rupiah($fr['buyer_total'])) ?></td>
                                        <td class="px-3 py-2.5 font-semibold text-[#0B3B5C]"><?= e(Formatter::rupiah($fr['seller_net'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- FAQ Accordion -->
            <?php if ($faqs !== []): ?>
                <div class="td-card p-5 sm:p-8 space-y-4">
                    <h2 class="text-lg sm:text-xl font-bold text-[#14213D]">Pertanyaan yang Sering Ditanyakan</h2>
                    <div class="divide-y divide-[#E5E9F0]">
                        <?php foreach ($faqs as $fIdx => $fq): ?>
                            <details class="py-3.5 group" <?= $fIdx === 0 ? 'open' : '' ?>>
                                <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-semibold text-sm sm:text-base text-[#111827]">
                                    <span><?= e((string) ($fq['q'] ?? '')) ?></span>
                                    <span class="text-[#5B6578] shrink-0"><?= td_icon('chevron-down', 'w-4 h-4') ?></span>
                                </summary>
                                <p class="mt-2.5 text-sm text-[#5B6578] leading-relaxed"><?= e((string) ($fq['a'] ?? '')) ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </article>

        <!-- Sidebar Checklist Keamanan & Ringkasan -->
        <aside class="lg:col-span-4 space-y-5">
            <?php if ($checklist !== []): ?>
                <div class="td-card p-5 sm:p-6 space-y-4">
                    <div class="flex items-center gap-2 text-[#008A45]">
                        <?= td_icon('shield', 'w-5 h-5') ?>
                        <h2 class="text-base font-bold text-[#14213D]">Checklist Sebelum Konfirmasi</h2>
                    </div>
                    <ul class="space-y-3 text-xs sm:text-sm text-[#5B6578]">
                        <?php foreach ($checklist as $ci): ?>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 text-[#00B65E] shrink-0"><?= td_icon('check', 'w-4 h-4') ?></span>
                                <span class="leading-relaxed"><?= e((string) $ci) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="td-card p-5 sm:p-6 space-y-3 bg-[#F8FAFC]">
                <h2 class="text-base font-bold text-[#14213D]">Jaminan Transaksi Titip Dulu</h2>
                <ul class="space-y-2 text-xs sm:text-sm text-[#5B6578]">
                    <li>1. Dana pembeli ditahan otomatis sampai barang dicek.</li>
                    <li>2. Penjual tidak kirim dalam 2x24 jam langsung batal dan refund.</li>
                    <li>3. Pembayaran QRIS, Virtual Account, dan E-Wallet 24 jam.</li>
                    <li>4. Seluruh penjual melewati verifikasi identitas (KYC).</li>
                </ul>
                <div class="pt-2">
                    <a href="/daftar" class="td-btn td-btn-emerald w-full text-xs sm:text-sm">Buat Akun Gratis</a>
                </div>
            </div>
        </aside>
    </div>

    <!-- Listing Aktif Terkait -->
    <?php if ($listings !== []): ?>
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg sm:text-xl font-bold text-[#14213D]">Listing Aktif Tersedia</h2>
                <a href="<?= e((string) $primaryCta['href']) ?>" class="text-xs sm:text-sm font-semibold text-[#00B65E] hover:underline">Lihat semua</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <?php foreach ($listings as $item): ?>
                    <a href="/listing/<?= (int) $item['id'] ?>" class="td-card td-home-listing-card group flex flex-col hover:border-[#00B65E] transition-colors">
                        <div class="td-home-listing-thumb relative bg-[#F4F6F9] overflow-hidden aspect-[4/3]">
                            <?php if (!empty($item['cover_image_id'])): ?>
                                <img <?= App\Core\Asset::listingImageAttrs((int) $item['cover_image_id'], isset($item['cover_file_path']) ? (string) $item['cover_file_path'] : null) ?> alt="<?= e((string) $item['title']) ?>" loading="lazy" decoding="async" width="400" height="300" class="w-full h-full object-cover td-img-fade">
                            <?php elseif (!empty($item['game_icon_path'])): ?>
                                <div class="w-full h-full flex items-center justify-center p-6 bg-[#F4F6F9]">
                                    <img <?= App\Core\Asset::imgAttrs((string) $item['game_icon_path']) ?> alt="<?= e((string) $item['game_name']) ?>" loading="lazy" decoding="async" width="64" height="64" class="w-14 h-14 object-contain rounded-[12px]">
                                </div>
                            <?php endif; ?>
                            <?php if ((int) ($item['active_bid'] ?? 0) > 0): ?>
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#92400E] border border-[#FDE68A]">Dipromosikan</span>
                            <?php endif; ?>
                        </div>
                        <div class="td-home-listing-body flex-1 flex flex-col justify-between gap-2">
                            <div class="space-y-1">
                                <p class="text-[11px] font-semibold text-[#5B6578] truncate"><?= e((string) ($item['game_name'] ?? '')) ?></p>
                                <h3 class="text-xs sm:text-sm font-bold text-[#111827] line-clamp-2 group-hover:text-[#00B65E] transition-colors"><?= e((string) $item['title']) ?></h3>
                            </div>
                            <p class="text-sm sm:text-base font-extrabold text-[#008A45]"><?= e(Formatter::rupiah((int) $item['price'])) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tautan Internal Terkait (Hub & Spoke) -->
    <?php if ($relatedLinks !== []): ?>
        <div class="td-card p-5 sm:p-6 space-y-3">
            <h2 class="text-base font-bold text-[#14213D]">Topik &amp; Layanan Terkait</h2>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($relatedLinks as $rl): ?>
                    <a href="<?= e((string) $rl['href']) ?>" class="px-3.5 py-2 rounded-full text-xs font-semibold bg-[#F4F6F9] hover:bg-[#E8F8F0] text-[#14213D] hover:text-[#008A45] border border-[#E5E9F0] transition-colors">
                        <?= e((string) $rl['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
