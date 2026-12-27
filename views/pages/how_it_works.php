<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$buyerSteps = App\Core\Copy::raw('how_it_works.buyer_steps') ?: [];
$sellerSteps = App\Core\Copy::raw('how_it_works.seller_steps') ?: [];
$deliveryMethods = App\Core\Copy::raw('how_it_works.delivery_methods') ?: [];

$settingSvc = new App\Services\SettingService();
$payMinutes = $settingSvc->int('pay_deadline_minutes', 60);
$deliverHours = $settingSvc->int('deliver_deadline_hours', 24);
$confirmHours = $settingSvc->int('confirm_deadline_hours', 24);
$holdHours = $settingSvc->int('hold_hours', 24);

$overviewSteps = [
    ['icon' => 'search', 'num' => '01', 'title' => 'Pilih Produk', 'sub' => 'Item, koin, akun game, AI tools, SaaS, atau akun digital'],
    ['icon' => 'lock', 'num' => '02', 'title' => 'Bayar ke Rekber', 'sub' => 'Dana kamu ditahan dulu dan belum masuk ke penjual'],
    ['icon' => 'shield', 'num' => '03', 'title' => 'Serah Terima dan Cek', 'sub' => 'Penjual kirim produk, kamu periksa dulu kelengkapannya'],
    ['icon' => 'check-circle', 'num' => '04', 'title' => 'Konfirmasi dan Cair', 'sub' => 'Kalau semua cocok, konfirmasi dan dana baru diteruskan'],
];

$methodIcons = ['layers', 'gamepad', 'map-pin', 'lock'];
?>

<section class="td-container py-8 sm:py-12 space-y-8">
    <div class="td-page-header">
        <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14213D]"><?= e(rtrim(copy_text('how_it_works.title'), '.')) ?></h1>
        <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed">
            <?= e(rtrim(copy_text('how_it_works.subtitle'), '.')) ?>
        </p>
    </div>

    <!-- 4-Step Visual Overview -->
    <div class="td-how-overview">
        <?php foreach ($overviewSteps as $ov): ?>
            <div class="td-card p-5 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="td-icon-box-emerald">
                        <?= td_icon($ov['icon'], 'w-4 h-4') ?>
                    </span>
                    <span class="text-xs font-mono font-bold text-[#5B6578]"><?= e($ov['num']) ?></span>
                </div>
                <p class="text-sm font-bold text-[#14213D]"><?= e($ov['title']) ?></p>
                <p class="text-xs text-[#5B6578] leading-relaxed"><?= e($ov['sub']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Alur Detail Pembeli & Penjual -->
    <div class="td-how-split">
        <div class="td-card p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-[#E5E9F0]">
                <span class="td-icon-box-navy">
                    <?= td_icon('shopping-bag', 'w-5 h-5') ?>
                </span>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#14213D]"><?= e(copy_text('how_it_works.buyer_title')) ?></h2>
                    <p class="text-xs text-[#5B6578]">Belanja tenang tanpa khawatir barang tidak dikirim</p>
                </div>
            </div>
            <ol class="space-y-5">
                <?php foreach ($buyerSteps as $i => $step): ?>
                    <li class="flex items-start gap-4">
                        <span class="td-step-badge-navy mt-0.5"><?= $i + 1 ?></span>
                        <div class="space-y-1">
                            <h3 class="font-bold text-sm sm:text-base text-[#14213D]"><?= e(App\Core\Copy::interpolate((string) $step['title'])) ?></h3>
                            <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(App\Core\Copy::interpolate((string) $step['body'])) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <div class="td-card p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-[#E5E9F0]">
                <span class="td-icon-box-emerald">
                    <?= td_icon('wallet', 'w-5 h-5') ?>
                </span>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#14213D]"><?= e(copy_text('how_it_works.seller_title')) ?></h2>
                    <p class="text-xs text-[#5B6578]">Jualan lebih mudah dipercaya pembeli baru</p>
                </div>
            </div>
            <ol class="space-y-5">
                <?php foreach ($sellerSteps as $i => $step): ?>
                    <li class="flex items-start gap-4">
                        <span class="td-step-badge-emerald mt-0.5"><?= $i + 1 ?></span>
                        <div class="space-y-1">
                            <h3 class="font-bold text-sm sm:text-base text-[#14213D]"><?= e(App\Core\Copy::interpolate((string) $step['title'])) ?></h3>
                            <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(App\Core\Copy::interpolate((string) $step['body'])) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <!-- Metode Serah Terima -->
    <div class="space-y-4">
        <div class="space-y-1">
            <h2 class="text-xl sm:text-2xl font-bold text-[#14213D]"><?= e(copy_text('how_it_works.delivery_heading')) ?></h2>
            <p class="text-xs sm:text-sm text-[#5B6578]">Setiap kategori game dan produk digital memakai jalur pengiriman yang paling sesuai</p>
        </div>
        <div class="td-how-methods">
            <?php foreach ($deliveryMethods as $idx => $method): ?>
                <div class="td-card p-5 space-y-3">
                    <span class="td-icon-box-navy">
                        <?= td_icon($methodIcons[$idx % count($methodIcons)], 'w-4 h-4') ?>
                    </span>
                    <h3 class="text-sm sm:text-base font-bold text-[#14213D]"><?= e(App\Core\Copy::interpolate((string) $method['name'])) ?></h3>
                    <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed"><?= e(App\Core\Copy::interpolate((string) $method['desc'])) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Batas Waktu & Keamanan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 td-card p-6 sm:p-7 space-y-5">
            <div class="flex items-center gap-2.5">
                <span class="td-icon-box-navy"><?= td_icon('clock', 'w-4 h-4') ?></span>
                <h2 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('how_it_works.timeline_heading')) ?></h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="td-store-stat-box space-y-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Batas Bayar</p>
                    <p class="text-lg font-extrabold text-[#14213D]"><?= $payMinutes ?> Menit</p>
                    <p class="text-xs text-[#5B6578]">Setelah pesanan dibuat</p>
                </div>
                <div class="td-store-stat-box space-y-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Batas Kirim Penjual</p>
                    <p class="text-lg font-extrabold text-[#14213D]"><?= $deliverHours ?> Jam</p>
                    <p class="text-xs text-[#5B6578]">Setelah pembayaran masuk</p>
                </div>
                <div class="td-store-stat-box space-y-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Masa Cek Pembeli</p>
                    <p class="text-lg font-extrabold text-[#14213D]"><?= $confirmHours ?> Jam</p>
                    <p class="text-xs text-[#5B6578]">Untuk cek barang sebelum dana cair</p>
                </div>
                <div class="td-store-stat-box space-y-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Masa Tunggu Saldo</p>
                    <p class="text-lg font-extrabold text-[#008A45]"><?= $holdHours ?> Jam</p>
                    <p class="text-xs text-[#5B6578]">Sebelum saldo siap ditarik</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 space-y-4">
            <div class="td-callout-info space-y-2">
                <div class="flex items-center gap-2 td-callout-title-info">
                    <?= td_icon('shield', 'w-5 h-5 shrink-0') ?>
                    <h2 class="text-sm sm:text-base font-bold">Wajib Rekam Layar (Unboxing Digital)</h2>
                </div>
                <p class="text-xs sm:text-sm leading-relaxed">
                    Selalu rekam layar tanpa potongan saat membuka data login atau menerima serah terima item. Bukti video yang utuh sangat membantu kalau nanti terjadi kendala
                </p>
            </div>

            <div class="td-callout-warn space-y-2">
                <div class="flex items-center gap-2 td-callout-title-warn">
                    <?= td_icon('alert', 'w-5 h-5 shrink-0') ?>
                    <h2 class="text-sm sm:text-base font-bold"><?= e(rtrim(copy_text('home.risk_box_title'), '.')) ?></h2>
                </div>
                <p class="text-xs sm:text-sm leading-relaxed"><?= e(rtrim(copy_text('home.risk_box_body'), '.')) ?></p>
            </div>
        </div>
    </div>

    <div class="td-card td-cta-bar">
        <div class="space-y-1">
            <h2 class="text-lg sm:text-xl font-bold text-[#14213D]">Siap bertransaksi aman lewat Titip Dulu</h2>
            <p class="text-xs sm:text-sm text-[#5B6578]">Cari produk dari 150 kategori atau langsung pasang listing pertamamu sekarang</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="/jelajah" class="td-btn td-btn-emerald text-xs sm:text-sm px-5">Jelajah Katalog</a>
            <a href="/jual/baru" class="td-btn td-btn-secondary text-xs sm:text-sm px-5">Pasang Listing</a>
            <a href="/biaya" class="td-btn td-btn-secondary text-xs sm:text-sm px-5">Lihat Biaya</a>
        </div>
    </div>
</section>
