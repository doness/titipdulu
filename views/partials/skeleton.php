<?php
declare(strict_types=1);

/**
 * Komponen skeleton loading yang dapat dipakai ulang.
 * @var string $variant 'payment_loading' | 'listing_cards' | 'search_rows'
 * @var int $count Jumlah kartu/baris opsional
 */
$variant = (string) ($variant ?? 'payment_loading');
$count = max(1, (int) ($count ?? 3));
?>
<?php if ($variant === 'payment_loading'): ?>
    <div class="td-card p-6 space-y-5" aria-busy="true" aria-live="polite">
        <div class="flex items-center justify-between gap-3 pb-4 border-b border-[#E5E9F0]">
            <div class="flex items-center gap-3">
                <div class="td-skeleton w-20 h-11 rounded-[10px]"></div>
                <div class="space-y-2">
                    <div class="td-skeleton h-3 w-24"></div>
                    <div class="td-skeleton h-5 w-40"></div>
                </div>
            </div>
            <div class="td-skeleton h-9 w-28 rounded-[8px]"></div>
        </div>
        <div class="flex flex-col items-center justify-center py-4 space-y-4">
            <div class="td-skeleton w-64 h-64 rounded-[16px]"></div>
            <div class="td-skeleton h-4 w-52"></div>
            <div class="td-skeleton h-12 w-full rounded-[10px]"></div>
        </div>
        <p class="text-xs text-center text-[#5B6578]">Menyiapkan instruksi pembayaran, mohon tunggu sebentar...</p>
    </div>
<?php elseif ($variant === 'listing_cards'): ?>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-4" aria-busy="true">
        <?php for ($i = 0; $i < $count; $i++): ?>
            <div class="td-card p-3 sm:p-4 space-y-2.5 sm:space-y-3">
                <div class="td-skeleton h-28 sm:h-36 w-full rounded-[10px]"></div>
                <div class="td-skeleton h-3.5 w-20"></div>
                <div class="td-skeleton h-4 w-4/5"></div>
                <div class="td-skeleton h-4 w-1/2"></div>
            </div>
        <?php endfor; ?>
    </div>
<?php elseif ($variant === 'search_rows'): ?>
    <div class="p-3 space-y-2.5" aria-busy="true">
        <?php for ($i = 0; $i < $count; $i++): ?>
            <div class="flex items-center gap-3">
                <div class="td-skeleton w-8 h-8 rounded-[8px] shrink-0"></div>
                <div class="flex-1 space-y-1.5">
                    <div class="td-skeleton h-3.5 w-3/4"></div>
                    <div class="td-skeleton h-3 w-1/2"></div>
                </div>
            </div>
        <?php endfor; ?>
    </div>
<?php endif; ?>
