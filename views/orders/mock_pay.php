<?php
declare(strict_types=1);

use App\Core\Formatter;
?>

<section class="td-container py-12 sm:py-16 max-w-lg">
    <div class="td-card p-6 sm:p-8 space-y-6">
        <div class="space-y-1.5">
            <span class="td-badge bg-[#FEF3C7] text-[#92400E]">MockGateway</span>
            <h1 class="text-xl font-bold text-[#14213D] pt-1"><?= e(copy_text('order.mock_pay_title')) ?></h1>
            <p class="text-sm text-[#5B6578]"><?= e(copy_text('order.mock_pay_sub')) ?></p>
        </div>

        <dl class="rounded-[10px] bg-[#F7F8FA] border border-[#E3E7EE] p-4 space-y-2 text-sm">
            <div class="flex justify-between">
                <dt class="text-[#5B6578]">Reference</dt>
                <dd class="font-mono text-xs text-[#14213D]"><?= e((string) $payment['reference']) ?></dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-[#5B6578]"><?= e(copy_text('order.detail_title')) ?></dt>
                <dd class="font-semibold text-[#14213D]">#<?= e((string) ($order['order_code'] ?? '')) ?></dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-[#5B6578]"><?= e(copy_text('order.checkout_total')) ?></dt>
                <dd class="font-bold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $payment['amount'])) ?></dd>
            </div>
        </dl>

        <div class="space-y-3">
            <form action="/mock-pay/<?= e((string) $payment['reference']) ?>" method="post">
                <?= App\Core\Csrf::field() ?>
                <input type="hidden" name="sim_action" value="paid">
                <button type="submit" class="td-btn td-btn-accent w-full">
                    <?= e(copy_text('order.mock_pay_success_btn')) ?>
                </button>
            </form>

            <form action="/mock-pay/<?= e((string) $payment['reference']) ?>" method="post">
                <?= App\Core\Csrf::field() ?>
                <input type="hidden" name="sim_action" value="mismatch">
                <button type="submit" class="td-btn td-btn-secondary w-full">
                    <?= e(copy_text('order.mock_pay_mismatch_btn')) ?>
                </button>
            </form>

            <a href="/pesanan/<?= e((string) ($order['order_code'] ?? '')) ?>" class="td-btn td-btn-secondary w-full">
                <?= e(copy_text('order.mock_pay_back_btn')) ?>
            </a>
        </div>
    </div>
</section>
