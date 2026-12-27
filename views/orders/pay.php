<?php
declare(strict_types=1);

use App\Core\Formatter;
use App\Core\QrSvg;

App\Core\View::partial('icons');

$code = (string) $order['order_code'];
$payment = is_array($payment ?? null) ? $payment : null;
$choosingMethod = !empty($choosingMethod) || $payment === null;

$channel = strtolower((string) ($payment['payment_channel'] ?? ''));
$vaBank = strtoupper((string) ($payment['va_bank'] ?? ''));
$vaNumber = (string) ($payment['va_number'] ?? '');
$qrString = (string) ($payment['qr_string'] ?? '');
$orderTotal = (int) $order['buyer_total_amount'];
$customerPays = max($orderTotal, (int) ($payment['customer_pays'] ?? $orderTotal));
$channelFee = max(0, $customerPays - $orderTotal);
$isMock = ($payment['gateway'] ?? '') === 'mock';

$vaBanks = [
    ['BCA', 'BCA Virtual Account', '/assets/payments/bca.svg'],
    ['BNI', 'BNI Virtual Account', '/assets/payments/bni.svg'],
    ['BRI', 'BRI Virtual Account', '/assets/payments/bri.svg'],
    ['MANDIRI', 'Mandiri Virtual Account', '/assets/payments/mandiri.svg'],
    ['PERMATA', 'Permata Virtual Account', '/assets/payments/permata.svg'],
    ['CIMB', 'CIMB Niaga Virtual Account', '/assets/payments/cimb.svg'],
    ['BSI', 'BSI Virtual Account', '/assets/payments/bsi.svg'],
];

$ewallets = [
    ['DANA', 'DANA', '/assets/payments/dana.svg'],
    ['OVO', 'OVO', '/assets/payments/ovo.svg'],
    ['SHOPEEPAY', 'ShopeePay', '/assets/payments/shopeepay.svg'],
    ['LINKAJA', 'LinkAja', '/assets/payments/linkaja.svg'],
    ['GOPAY', 'GoPay', '/assets/payments/gopay.svg'],
];

$logoMap = [
    'QRIS' => '/assets/payments/qris.svg',
    'BCA' => '/assets/payments/bca.svg',
    'BNI' => '/assets/payments/bni.svg',
    'BRI' => '/assets/payments/bri.svg',
    'MANDIRI' => '/assets/payments/mandiri.svg',
    'PERMATA' => '/assets/payments/permata.svg',
    'CIMB' => '/assets/payments/cimb.svg',
    'BSI' => '/assets/payments/bsi.svg',
    'DANA' => '/assets/payments/dana.svg',
    'OVO' => '/assets/payments/ovo.svg',
    'SHOPEEPAY' => '/assets/payments/shopeepay.svg',
    'LINKAJA' => '/assets/payments/linkaja.svg',
    'GOPAY' => '/assets/payments/gopay.svg',
];
$activeLogoKey = $channel === 'qris' ? 'QRIS' : $vaBank;
$activeLogoSrc = $logoMap[$activeLogoKey] ?? '';
?>

<section class="td-container py-6 sm:py-10 max-w-4xl space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <a href="/pesanan" class="text-xs font-semibold text-[#5B6578] hover:text-[#0B3B5C]">&larr; Kembali ke Pesanan Saya</a>
            <h1 class="text-xl sm:text-3xl font-bold text-[#14213D]">Pembayaran Pesanan #<?= e($code) ?></h1>
            <p class="text-xs sm:text-sm text-[#5B6578]">Pilih metode pembayaran di bawah. Semua transaksi dipantau langsung di dalam Titip Dulu.</p>
        </div>
        <span class="td-badge bg-[#FEF3C7] text-[#92400E] shrink-0 self-start sm:self-center">Menunggu pembayaran</span>
    </div>

    <!-- Strip Ringkas Mobile-First (langsung terlihat di layar HP tanpa perlu scroll ke bawah) -->
    <div class="lg:hidden td-card p-4 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#5B6578]">Total Bayar</p>
            <p class="text-lg font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah($customerPays)) ?></p>
        </div>
        <div class="text-right min-w-0">
            <p class="text-xs font-semibold text-[#111827] truncate max-w-[160px]"><?= e((string) ($order['listing_title'] ?? '')) ?></p>
            <p class="text-[11px] font-mono text-[#5B6578]">#<?= e($code) ?></p>
        </div>
    </div>

    <?php App\Core\View::partial('trust_banner'); ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri: Pilih Metode atau Instruksi Pembayaran Aktif -->
        <div class="lg:col-span-7 space-y-5">
            <?php if ($choosingMethod): ?>
                <div data-payment-selector class="td-card p-5 sm:p-6 space-y-6">
                    <div class="flex items-start sm:items-center justify-between gap-3 pb-3 border-b border-[#E5E9F0]">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-[#111827]">Pilih Metode Pembayaran</h2>
                            <p class="text-xs text-[#5B6578]">Bebas ganti metode kapan saja sebelum pembayaran selesai.</p>
                        </div>
                        <?php if ($payment !== null): ?>
                            <a href="/bayar/<?= e(rawurlencode($code)) ?>" class="text-xs font-semibold text-[#00B65E] shrink-0">Kembali</a>
                        <?php endif; ?>
                    </div>

                    <!-- 1. QRIS -->
                    <div class="space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">QRIS (Instan)</p>
                        <form action="/bayar/<?= e(rawurlencode($code)) ?>/metode" method="post" data-payment-method-form>
                            <?= App\Core\Csrf::field() ?>
                            <input type="hidden" name="method" value="qris">
                            <button type="submit" class="td-pay-qris-btn" aria-label="Bayar dengan QRIS">
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3.5 min-w-0">
                                    <img src="/assets/payments/qris.svg" alt="QRIS" loading="lazy">
                                    <span class="text-xs font-medium leading-snug" style="color:#475569;">Scan dari semua m-banking &amp; e-wallet</span>
                                </div>
                                <span class="td-badge bg-[#E8F8F0] text-[#008A45] shrink-0">Rekomendasi</span>
                            </button>
                        </form>
                    </div>

                    <!-- 2. Virtual Account Bank (Otomatis tersembunyi jika total bayar di bawah Rp 10.000) -->
                    <?php if ($orderTotal >= 10000): ?>
                        <div class="space-y-2.5">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Virtual Account Bank</p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <?php foreach ($vaBanks as [$bCode, $bLabel, $bLogo]): ?>
                                    <form action="/bayar/<?= e(rawurlencode($code)) ?>/metode" method="post" data-payment-method-form>
                                        <?= App\Core\Csrf::field() ?>
                                        <input type="hidden" name="method" value="va">
                                        <input type="hidden" name="bank_code" value="<?= e($bCode) ?>">
                                        <button type="submit" class="td-pay-tile" title="<?= e($bLabel) ?>" aria-label="<?= e($bLabel) ?>">
                                            <img src="<?= e($bLogo) ?>" alt="<?= e($bLabel) ?>" loading="lazy">
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- 3. E-Wallet (Logo-Only Grid Seragam) -->
                    <div class="space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">E-Wallet</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <?php foreach ($ewallets as [$eCode, $eLabel, $eLogo]): ?>
                                <form action="/bayar/<?= e(rawurlencode($code)) ?>/metode" method="post" data-payment-method-form>
                                    <?= App\Core\Csrf::field() ?>
                                    <input type="hidden" name="method" value="ewallet">
                                    <input type="hidden" name="bank_code" value="<?= e($eCode) ?>">
                                    <button type="submit" class="td-pay-tile" title="Bayar dengan <?= e($eLabel) ?>" aria-label="Bayar dengan <?= e($eLabel) ?>">
                                        <img src="<?= e($eLogo) ?>" alt="<?= e($eLabel) ?>" loading="lazy">
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Skeleton Loading saat menyiapkan instruksi pembayaran ke gateway -->
                <div data-payment-skeleton class="hidden">
                    <?php App\Core\View::partial('skeleton', ['variant' => 'payment_loading']); ?>
                </div>
            <?php else: ?>
                <!-- Instruksi Pembayaran Aktif (Tetap di Dalam Website) -->
                <div
                    class="td-card p-5 sm:p-6 space-y-5"
                    data-payment-poller
                    data-poll-url="/api/pesanan/<?= e(rawurlencode($code)) ?>/cek-bayar"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E9F0]">
                        <div class="flex items-center gap-3 min-w-0">
                            <?php if ($activeLogoSrc !== ''): ?>
                                <span class="td-pay-logo td-pay-logo-lg">
                                    <img src="<?= e($activeLogoSrc) ?>" alt="<?= e($activeLogoKey) ?>">
                                </span>
                            <?php endif; ?>
                            <div class="space-y-0.5 min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]">Metode Dipilih</p>
                                <h2 class="text-base sm:text-lg font-bold text-[#111827]">
                                    <?php if ($channel === 'qris'): ?>
                                        QRIS (Scan QR)
                                    <?php elseif ($channel === 'va'): ?>
                                        Virtual Account <?= e($vaBank) ?>
                                    <?php elseif ($channel === 'ewallet'): ?>
                                        E-Wallet <?= e($vaBank) ?>
                                    <?php else: ?>
                                        Pembayaran Online
                                    <?php endif; ?>
                                </h2>
                            </div>
                        </div>
                        <a href="/bayar/<?= e(rawurlencode($code)) ?>?ganti=1" class="td-btn td-btn-secondary text-xs min-h-[38px] px-3 shrink-0 w-full sm:w-auto">
                            Ganti Metode Pembayaran
                        </a>
                    </div>

                    <?php if ($channel === 'qris' && $qrString !== ''): ?>
                        <?php $qrSvg = QrSvg::render($qrString, 320); ?>
                        <div class="text-center space-y-4">
                            <p class="text-sm text-[#5B6578]">Pindai QRIS di bawah ini menggunakan aplikasi e-wallet atau mobile banking kamu:</p>
                            <?php if ($qrSvg !== ''): ?>
                                <div class="td-qris-card" data-qris-card>
                                    <img src="/assets/payments/qris.svg" alt="QRIS" style="height:28px;width:auto;object-fit:contain;">
                                    <div class="w-full flex items-center justify-center" data-qris-svg-wrap>
                                        <?= $qrSvg ?>
                                    </div>
                                    <p class="text-xs font-semibold" style="color:#475569;">Titip Dulu · #<?= e($code) ?></p>
                                </div>
                                <div>
                                    <button
                                        type="button"
                                        data-download-qris="qris-titipdulu-<?= e($code) ?>.png"
                                        class="td-btn td-btn-secondary text-xs min-h-[38px] px-4"
                                    >
                                        Unduh Gambar QRIS
                                    </button>
                                </div>
                            <?php endif; ?>
                            <div class="rounded-[10px] bg-[#F4F6F9] border border-[#E5E9F0] p-3.5 text-sm">
                                <span class="text-[#5B6578]">Total yang harus dibayar:</span>
                                <p class="text-xl font-extrabold text-[#00B65E] mt-0.5"><?= e(Formatter::rupiah($customerPays)) ?></p>
                            </div>
                        </div>
                    <?php elseif ($channel === 'va' && $vaNumber !== ''): ?>
                        <div class="space-y-4">
                            <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-4 sm:p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-[#5B6578]">Nomor Virtual Account <?= e($vaBank) ?></span>
                                    <?php if ($activeLogoSrc !== ''): ?>
                                        <span class="td-pay-logo">
                                            <img src="<?= e($activeLogoSrc) ?>" alt="<?= e($vaBank) ?>">
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <p class="text-xl sm:text-2xl font-mono font-extrabold text-[#0B3B5C] tracking-wider break-all select-all"><?= e($vaNumber) ?></p>
                                    <button type="button" data-copy-text="<?= e($vaNumber) ?>" class="td-btn td-btn-primary text-xs min-h-[38px] px-4 shrink-0 w-full sm:w-auto">
                                        Salin Nomor VA
                                    </button>
                                </div>
                                <div class="pt-3 border-t border-[#E5E9F0] flex items-center justify-between text-sm">
                                    <span class="text-[#5B6578]">Total transfer tepat</span>
                                    <strong class="text-lg text-[#00B65E]"><?= e(Formatter::rupiah($customerPays)) ?></strong>
                                </div>
                            </div>
                            <ol class="text-xs text-[#5B6578] space-y-1.5 list-decimal pl-4 leading-relaxed">
                                <li>Buka aplikasi mobile banking atau ATM <strong><?= e($vaBank) ?></strong>, pilih menu Transfer Virtual Account.</li>
                                <li>Tempel nomor VA di atas dan pastikan nominal yang muncul sesuai (<strong><?= e(Formatter::rupiah($customerPays)) ?></strong>).</li>
                                <li>Setelah transfer berhasil, status pesanan di halaman ini akan otomatis diperbarui.</li>
                            </ol>
                        </div>
                    <?php else: ?>
                        <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-5 space-y-3 text-center">
                            <p class="text-sm text-[#5B6578]">Klik tombol di bawah untuk menyelesaikan pembayaran melalui <strong><?= e($vaBank !== '' ? $vaBank : 'E-Wallet') ?></strong>, lalu kembali ke halaman ini untuk cek status.</p>
                            <p class="text-xl font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah($customerPays)) ?></p>
                            <?php if (!empty($payment['checkout_url'])): ?>
                                <a href="<?= e((string) $payment['checkout_url']) ?>" target="_blank" rel="noopener" class="td-btn td-btn-emerald w-full sm:w-auto">
                                    Lanjutkan ke Aplikasi <?= e($vaBank !== '' ? $vaBank : 'Pembayaran') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($payment['expires_at'])): ?>
                        <p class="text-xs text-center text-[#5B6578]">
                            Batas waktu pembayaran: <strong class="text-[#111827]"><?= e(Formatter::datetime((string) $payment['expires_at'])) ?></strong>
                        </p>
                    <?php endif; ?>

                    <div class="pt-4 border-t border-[#E5E9F0] flex flex-col sm:flex-row items-center justify-between gap-3">
                        <p class="text-xs text-[#5B6578] text-center sm:text-left" data-poll-status>Status dicek otomatis setiap 8 detik.</p>
                        <div class="flex flex-wrap items-center justify-center gap-2 w-full sm:w-auto">
                            <?php if ($isMock): ?>
                                <a href="/mock-pay/<?= e(rawurlencode((string) $payment['reference'])) ?>" class="td-btn td-btn-accent text-xs min-h-[38px] w-full sm:w-auto">
                                    Simulasi Bayar Lunas (Mock)
                                </a>
                            <?php endif; ?>
                            <button type="button" data-check-payment-btn class="td-btn td-btn-primary text-xs min-h-[38px] w-full sm:w-auto">
                                Saya Sudah Bayar · Cek Status
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Kolom Kanan: Ringkasan Pesanan -->
        <aside class="lg:col-span-5 td-card p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-bold text-[#14213D]">Ringkasan Pembayaran</h2>
            <div class="pb-3 border-b border-[#E5E9F0] space-y-1">
                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) ($order['game_name'] ?? '')) ?></span>
                <p class="text-sm font-bold text-[#111827] pt-1"><?= e((string) ($order['listing_title'] ?? '')) ?></p>
                <p class="text-xs font-mono text-[#5B6578]">#<?= e($code) ?></p>
            </div>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-2">
                    <dt class="text-[#5B6578]">Harga item</dt>
                    <dd class="font-medium text-[#14213D]"><?= e(Formatter::rupiah((int) $order['item_amount'])) ?></dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-[#5B6578]">Biaya proteksi rekber</dt>
                    <dd class="font-medium text-[#14213D]"><?= e(Formatter::rupiah((int) ($order['buyer_fee_amount'] ?? 0))) ?></dd>
                </div>
                <?php if ($channelFee > 0): ?>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#5B6578]">Biaya kanal pembayaran</dt>
                        <dd class="font-medium text-[#14213D]"><?= e(Formatter::rupiah($channelFee)) ?></dd>
                    </div>
                <?php endif; ?>
                <div class="pt-3 border-t border-[#E5E9F0] flex justify-between gap-2 text-base font-bold">
                    <dt class="text-[#14213D]">Total dibayar</dt>
                    <dd class="text-[#00B65E]"><?= e(Formatter::rupiah($customerPays)) ?></dd>
                </div>
            </dl>
            <div class="pt-2">
                <a href="/pesanan/<?= e(rawurlencode($code)) ?>" class="td-btn td-btn-secondary w-full text-xs">Lihat Detail &amp; Status Pesanan</a>
            </div>
        </aside>
    </div>
</section>
