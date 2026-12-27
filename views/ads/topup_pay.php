<?php
declare(strict_types=1);

use App\Core\Formatter;
use App\Core\QrSvg;

App\Core\View::partial('icons');

$id = (int) $topup['id'];
$ch = strtolower((string) ($topup['payment_channel'] ?? 'qris'));
$qrString = (string) ($topup['qr_string'] ?? '');
$vaNumber = (string) ($topup['va_number'] ?? '');
$vaBank = strtoupper((string) ($topup['va_bank'] ?? ''));
$checkoutUrl = (string) ($topup['checkout_url'] ?? '');
$amount = (int) $topup['amount'];
$customerPays = (int) $topup['customer_pays'];
$fee = max(0, $customerPays - $amount);
?>

<section class="td-container py-8 sm:py-12">
    <div class="max-w-xl mx-auto space-y-5">
        <div class="space-y-1">
            <a href="/iklan" class="text-xs font-semibold text-[#5B6578] hover:text-[#111827]">&larr; Kembali ke Iklan &amp; Boost</a>
            <h1 class="text-2xl font-bold text-[#111827]">Bayar Isi Saldo Iklan #<?= $id ?></h1>
        </div>

        <div class="td-card p-6 space-y-5" data-payment-poller data-poll-url="/api/iklan/topup/<?= $id ?>/cek">
            <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-4 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-[#5B6578]">Saldo Iklan diterima</span>
                    <span class="font-bold text-[#111827]"><?= e(Formatter::rupiah($amount)) ?></span>
                </div>
                <?php if ($fee > 0): ?>
                    <div class="flex justify-between">
                        <span class="text-[#5B6578]">Biaya kanal pembayaran</span>
                        <span class="font-semibold text-[#111827]"><?= e(Formatter::rupiah($fee)) ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between pt-2 border-t border-[#E5E9F0] text-base">
                    <span class="font-bold text-[#111827]">Total dibayar</span>
                    <span class="font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah($customerPays)) ?></span>
                </div>
            </div>

            <?php if ($ch === 'qris' && $qrString !== ''): ?>
                <div class="space-y-3 text-center">
                    <p class="text-xs text-[#5B6578]">Scan QRIS di bawah ini menggunakan m-banking atau e-wallet kamu:</p>
                    <div class="td-qris-card">
                        <?= QrSvg::render($qrString, 280) ?>
                    </div>
                </div>
            <?php elseif ($ch === 'va' && $vaNumber !== ''): ?>
                <div class="rounded-[12px] bg-[#EAF2F7] border border-[#C6DCEB] p-4 space-y-2 text-center">
                    <p class="text-xs font-bold text-[#0B3B5C]">Nomor Virtual Account <?= e($vaBank) ?></p>
                    <p class="text-xl font-mono font-extrabold text-[#111827] select-all tracking-wider"><?= e($vaNumber) ?></p>
                </div>
            <?php elseif ($checkoutUrl !== ''): ?>
                <div class="text-center space-y-3">
                    <p class="text-xs text-[#5B6578]">Klik tombol di bawah untuk menyelesaikan pembayaran melalui <?= e($vaBank !== '' ? $vaBank : 'BorderPay') ?>:</p>
                    <a href="<?= e($checkoutUrl) ?>" target="_blank" rel="noopener" class="td-btn td-btn-emerald w-full">
                        Buka Halaman Pembayaran <?= e($vaBank) ?>
                    </a>
                </div>
            <?php endif; ?>

            <div class="flex items-center justify-between gap-3 pt-3 border-t border-[#E5E9F0] text-xs text-[#5B6578]">
                <span>Status dicek otomatis setiap 8 detik.</span>
                <button type="button" data-check-pay-now class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">
                    Cek Status Sekarang
                </button>
            </div>
        </div>
    </div>
</section>
