<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Formatter;

App\Core\View::partial('icons');

$isVerified = ($seller['kyc_status'] ?? '') === 'verified';
$showOfficialStore = !empty($showOfficialStore);
$showStarSeller = !empty($showStarSeller);
$avgRating = (float) ($reviewSummary['avg'] ?? 0);
$reviewCount = (int) ($reviewSummary['count'] ?? 0);
$joinedTs = strtotime((string) ($seller['created_at'] ?? 'now')) ?: time();
$joinedText = date('M Y', $joinedTs);
$appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
$storeUrl = $appUrl . '/toko/' . rawurlencode((string) $storeSlug);
$availCount = count($availableListings);
$soldCount = count($soldListings);

$accentClass = $showOfficialStore
    ? 'td-store-accent-official'
    : ($showStarSeller ? 'td-store-accent-star' : 'td-store-accent-default');
?>

<section class="td-container py-8 sm:py-10 space-y-6">
    <!-- Header Kartu Profil Penjual -->
    <div class="td-card overflow-hidden">
        <div class="td-store-accent <?= e($accentClass) ?>"></div>
        <div class="p-6 sm:p-7 space-y-6">
            <div class="td-store-hero-top">
                <div class="flex items-start sm:items-center gap-4 min-w-0 flex-1">
                    <?= \App\Core\Avatar::render([
                        'id' => (int) $seller['id'],
                        'name' => $displayName,
                        'avatar_path' => (string) ($seller['avatar_path'] ?? ''),
                    ], 'w-16 h-16 sm:w-20 sm:h-20 ring-2 ring-[#E5E9F0] shrink-0') ?>

                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl sm:text-2xl font-extrabold text-[#14213D] truncate"><?= e($displayName) ?></h1>
                            <span class="text-xs sm:text-sm font-mono text-[#5B6578]">@<?= e((string) $storeSlug) ?></span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <?php if ($showOfficialStore): ?>
                                <span class="td-ubadge td-ubadge-official" title="Toko Resmi Terverifikasi Prioritas #1 Titip Dulu">
                                    <?= td_icon('shield', 'w-3.5 h-3.5 shrink-0') ?>
                                    <span>Official Store</span>
                                </span>
                            <?php elseif ($showStarSeller): ?>
                                <span class="td-ubadge td-ubadge-star-seller" title="Penjual Pilihan Rekomendasi Titip Dulu">
                                    <?= td_icon('star-filled', 'w-3.5 h-3.5 shrink-0') ?>
                                    <span>Star Seller</span>
                                </span>
                            <?php endif; ?>

                            <?php if ($isVerified): ?>
                                <span class="td-ubadge td-ubadge-emerald" title="Identitas penjual telah diverifikasi KYC">
                                    <?= td_icon('check-circle', 'w-3.5 h-3.5 shrink-0') ?>
                                    <span>Penjual Terverifikasi KYC</span>
                                </span>
                            <?php endif; ?>

                            <?php App\Core\View::partial('user_badges', [
                                'tierInfo' => $tierInfo,
                                'userBadges' => $sellerBadges,
                                'maxBadges' => 8,
                            ]); ?>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button
                        type="button"
                        data-copy-store-url="<?= e($storeUrl) ?>"
                        onclick="(function(btn){var u=btn.getAttribute('data-copy-store-url');if(navigator.clipboard){navigator.clipboard.writeText(u);}var sp=btn.querySelector('[data-copy-lbl]');if(sp){var old=sp.textContent;sp.textContent='Link Disalin!';setTimeout(function(){sp.textContent=old;},2000);}})(this)"
                        class="td-btn td-btn-secondary text-xs min-h-[40px] px-4"
                    >
                        <?= td_icon('copy', 'w-4 h-4') ?>
                        <span data-copy-lbl>Salin Link Toko</span>
                    </button>
                    <?php if ($isOwnStore): ?>
                        <a href="/jual/baru" class="td-btn td-btn-emerald text-xs min-h-[40px] px-4">
                            <?= td_icon('plus', 'w-4 h-4') ?>
                            <span>Pasang Listing Baru</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bar Statistik Penjual -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-5 border-t border-[#E5E9F0]">
                <div class="td-store-stat-box">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Rating Pembeli</p>
                    <p class="mt-1.5 text-base sm:text-lg font-extrabold text-[#14213D] flex items-center gap-1.5">
                        <?php if ($reviewCount > 0): ?>
                            <span class="text-[#D97706]"><?= td_icon('star-filled', 'w-4 h-4') ?></span>
                            <span><?= number_format($avgRating, 1) ?></span>
                            <span class="text-xs font-normal text-[#5B6578]">(<?= $reviewCount ?>)</span>
                        <?php else: ?>
                            <span class="text-sm font-semibold text-[#5B6578]">Belum ada ulasan</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="td-store-stat-box">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Transaksi Sukses</p>
                    <p class="mt-1.5 text-base sm:text-lg font-extrabold text-[#008A45]"><?= number_format((int) $completedSales, 0, ',', '.') ?> pesanan</p>
                </div>
                <div class="td-store-stat-box">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Kecepatan Kirim</p>
                    <p class="mt-1.5 text-base sm:text-lg font-extrabold text-[#14213D]">
                        <?php if ($avgDeliverMins > 0 && $completedSales > 0): ?>
                            <?= $avgDeliverMins < 60 ? ('± ' . $avgDeliverMins . ' menit') : ('± ' . round($avgDeliverMins / 60, 1) . ' jam') ?>
                        <?php else: ?>
                            <span class="text-sm font-semibold text-[#5B6578]">Menyesuaikan</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="td-store-stat-box">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Bergabung Sejak</p>
                    <p class="mt-1.5 text-base sm:text-lg font-extrabold text-[#14213D]"><?= e($joinedText) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Toolbar Tab & Pencarian 1 Baris Rapi -->
    <div class="td-store-toolbar">
        <div class="flex flex-wrap items-center gap-2">
            <a href="/toko/<?= e(rawurlencode((string) $storeSlug)) ?>?tab=tersedia" class="td-store-tab <?= $tab === 'tersedia' ? 'is-active' : '' ?>">
                Produk Tersedia (<?= $availCount ?>)
            </a>
            <a href="/toko/<?= e(rawurlencode((string) $storeSlug)) ?>?tab=terjual" class="td-store-tab <?= $tab === 'terjual' ? 'is-active' : '' ?>">
                Riwayat Terjual (<?= $soldCount ?>)
            </a>
            <a href="/toko/<?= e(rawurlencode((string) $storeSlug)) ?>?tab=ulasan" class="td-store-tab <?= $tab === 'ulasan' ? 'is-active' : '' ?>">
                Ulasan Pembeli (<?= $reviewCount ?>)
            </a>
        </div>

        <?php if ($tab === 'tersedia' && ($availCount > 0 || $searchQ !== '' || $gameFilter !== '')): ?>
            <form method="get" action="/toko/<?= e(rawurlencode((string) $storeSlug)) ?>" class="td-store-filter">
                <input type="hidden" name="tab" value="tersedia">
                <?php if (!empty($sellerCategories)): ?>
                    <select name="game" onchange="this.form.submit()" class="td-input td-store-filter-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($sellerCategories as $cat): ?>
                            <option value="<?= e((string) $cat['slug']) ?>" <?= $gameFilter === (string) $cat['slug'] ? 'selected' : '' ?>>
                                <?= e((string) $cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <input
                    type="search"
                    name="q"
                    value="<?= e($searchQ) ?>"
                    placeholder="Cari di toko ini..."
                    class="td-input td-store-filter-search"
                >
                <button type="submit" class="td-btn td-btn-emerald min-h-[38px] px-4 text-xs shrink-0">Cari</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($tab === 'tersedia'): ?>
        <?php if (empty($availableListings)): ?>
            <div class="td-card p-10 text-center space-y-2">
                <p class="text-base font-bold text-[#14213D]">Belum ada produk tersedia saat ini</p>
                <p class="text-xs sm:text-sm text-[#5B6578]">
                    <?= $searchQ !== '' || $gameFilter !== '' ? 'Coba hapus filter atau gunakan kata kunci lain.' : 'Penjual ini belum memiliki listing aktif dengan stok tersedia.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($availableListings as $item): ?>
                    <?php
                    $coverId = (int) ($item['cover_image_id'] ?? 0);
                    $gIcon = (string) ($item['game_icon_path'] ?? '');
                    $iStock = max(0, (int) ($item['stock'] ?? 1));
                    $iUnit = trim((string) ($item['unit_label'] ?? 'pcs')) ?: 'pcs';
                    $iType = (string) ($item['type'] ?? 'item');
                    $showUnit = $iType !== 'akun' || $iStock > 1;
                    ?>
                    <a href="/listing/<?= (int) $item['id'] ?>" class="td-card td-store-product-card overflow-hidden flex flex-col">
                        <div class="td-store-thumb relative overflow-hidden flex items-center justify-center">
                            <?php if ($coverId > 0): ?>
                                <img <?= App\Core\Asset::listingImageAttrs($coverId, isset($item['cover_file_path']) ? (string) $item['cover_file_path'] : null) ?> alt="<?= e((string) $item['title']) ?>" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            <?php elseif ($gIcon !== ''): ?>
                                <img src="<?= e($gIcon) ?>" alt="<?= e((string) $item['game_name']) ?>" loading="lazy" class="w-16 h-16 rounded-[14px] object-cover shadow-md">
                            <?php endif; ?>
                            <span class="td-store-cat-pill">
                                <?= e((string) $item['game_name']) ?>
                            </span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <h2 class="text-sm font-bold text-[#14213D] line-clamp-2 leading-snug"><?= e((string) $item['title']) ?></h2>
                                <?php if ($showUnit): ?>
                                    <p class="text-[11px] text-[#5B6578]">Stok: <strong class="text-[#008A45]"><?= number_format($iStock, 0, ',', '.') ?> <?= e($iUnit) ?></strong></p>
                                <?php endif; ?>
                            </div>
                            <div class="pt-2.5 border-t border-[#EEF1F6] flex items-baseline justify-between gap-2">
                                <span class="text-base font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah((int) $item['price'])) ?></span>
                                <?php if ($showUnit): ?>
                                    <span class="text-[11px] font-medium text-[#5B6578]">/ <?= e($iUnit) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php elseif ($tab === 'terjual'): ?>
        <?php if (empty($soldListings)): ?>
            <div class="td-card p-10 text-center space-y-2">
                <p class="text-base font-bold text-[#14213D]">Belum ada riwayat produk terjual</p>
                <p class="text-xs sm:text-sm text-[#5B6578]">Produk yang berhasil terjual atau stoknya habis akan tercatat di sini sebagai rekam jejak penjual.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($soldListings as $item): ?>
                    <?php
                    $coverId = (int) ($item['cover_image_id'] ?? 0);
                    $gIcon = (string) ($item['game_icon_path'] ?? '');
                    ?>
                    <div class="td-card overflow-hidden flex flex-col opacity-80">
                        <div class="td-store-thumb relative overflow-hidden flex items-center justify-center grayscale">
                            <?php if ($coverId > 0): ?>
                                <img <?= App\Core\Asset::listingImageAttrs($coverId, isset($item['cover_file_path']) ? (string) $item['cover_file_path'] : null) ?> alt="<?= e((string) $item['title']) ?>" loading="lazy" decoding="async" class="w-full h-full object-cover">
                            <?php elseif ($gIcon !== ''): ?>
                                <img src="<?= e($gIcon) ?>" alt="<?= e((string) $item['game_name']) ?>" loading="lazy" class="w-16 h-16 rounded-[14px] object-cover">
                            <?php endif; ?>
                            <span class="td-store-cat-pill">
                                <?= e((string) $item['game_name']) ?>
                            </span>
                            <span class="td-store-sold-pill">
                                <?= ($item['status'] ?? '') === 'sold' ? 'Terjual' : 'Stok Habis' ?>
                            </span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between gap-2">
                            <h2 class="text-sm font-bold text-[#5B6578] line-clamp-2 leading-snug"><?= e((string) $item['title']) ?></h2>
                            <div class="pt-2 border-t border-[#EEF1F6] flex items-center justify-between">
                                <span class="text-sm font-bold text-[#5B6578] line-through"><?= e(Formatter::rupiah((int) $item['price'])) ?></span>
                                <span class="text-[11px] font-semibold text-[#5B6578]">Tidak tersedia</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if (empty($reviews)): ?>
            <div class="td-card p-10 text-center space-y-2">
                <p class="text-base font-bold text-[#14213D]">Belum ada ulasan pembeli</p>
                <p class="text-xs sm:text-sm text-[#5B6578]">Ulasan dari transaksi rekber yang selesai akan ditampilkan di sini.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($reviews as $rev): ?>
                    <div class="td-card p-5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-[#14213D]"><?= e(\App\Services\ReviewService::maskBuyerName((string) ($rev['buyer_name'] ?? ''))) ?></span>
                            <span class="inline-flex items-center gap-0.5 text-[#D97706]">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <?= td_icon($s <= (int) $rev['rating'] ? 'star-filled' : 'star', 'w-4 h-4') ?>
                                <?php endfor; ?>
                            </span>
                        </div>
                        <?php if (!empty($rev['comment'])): ?>
                            <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e((string) $rev['comment']) ?></p>
                        <?php endif; ?>
                        <p class="text-[11px] text-[#5B6578]"><?= e(Formatter::datetime((string) $rev['created_at'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
