<?php
declare(strict_types=1);

use App\Core\Formatter;

$tabs = [
    'all' => copy_text('order.tab_all'),
    'buyer' => copy_text('order.tab_buyer'),
    'seller' => copy_text('order.tab_seller'),
];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/pesanan',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
    <div class="space-y-1.5">
        <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('order.list_title')) ?></h1>
        <p class="text-sm text-[#5B6578]"><?= e(copy_text('order.list_sub')) ?></p>
    </div>

    <div class="flex flex-wrap gap-2">
        <?php foreach ($tabs as $key => $label): ?>
            <a
                href="/pesanan?tab=<?= e($key) ?>"
                class="px-4 min-h-[44px] inline-flex items-center rounded-full text-sm font-medium border transition-colors duration-150 <?= $tab === $key ? 'bg-[#0B3B5C] text-white border-[#0B3B5C]' : 'bg-white text-[#14213D] border-[#E3E7EE] hover:bg-[#F0F3F8]' ?>"
            >
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($orders)): ?>
        <?php App\Core\View::partial('empty_state', [
            'message' => copy_text('order.list_empty'),
            'ctaHref' => '/jelajah',
            'ctaLabel' => copy_text('buttons.search_items'),
        ]); ?>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($orders as $ord): ?>
                <?php
                $asBuyer = (int) $ord['buyer_id'] === (int) $userId;
                $ordCode = (string) $ord['order_code'];
                $isUnpaidBuyer = $asBuyer && (string) $ord['status'] === 'dibuat';
                ?>
                <div class="td-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:shadow-card-hover transition-shadow duration-150">
                    <a href="/pesanan/<?= e(rawurlencode($ordCode)) ?>" class="space-y-1 flex-1 min-w-0 block">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-[#5B6578]">#<?= e($ordCode) ?></span>
                            <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $ord['game_name']) ?></span>
                            <span class="text-xs text-[#5B6578]">
                                <?= e($asBuyer ? copy_text('order.tab_buyer') : copy_text('order.tab_seller')) ?>
                            </span>
                        </div>
                        <p class="font-semibold text-base text-[#14213D]"><?= e((string) $ord['listing_title']) ?></p>
                        <p class="text-xs text-[#5B6578]"><?= e(Formatter::datetime((string) $ord['created_at'])) ?></p>
                    </a>
                    <div class="flex flex-row sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0">
                        <p class="text-base font-bold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $ord['buyer_total_amount'])) ?></p>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <?php App\Core\View::partial('status_badge', ['status' => (string) $ord['status']]); ?>
                            <?php if ($isUnpaidBuyer): ?>
                                <a href="/bayar/<?= e(rawurlencode($ordCode)) ?>" class="td-btn td-btn-emerald text-xs min-h-[36px] px-4">
                                    Bayar Sekarang
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
