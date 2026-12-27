<?php
declare(strict_types=1);

use App\Core\Formatter;

$ledgerClean = empty($imbalancedGroups) && empty($walletMismatches);
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/rekonsiliasi',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('admin.recon_title')) ?></h1>
                <p class="text-sm text-[#5B6578]"><?= e(copy_text('admin.recon_sub')) ?></p>
            </div>

            <div class="rounded-[12px] border p-4 text-sm font-medium <?= $ledgerClean ? 'border-[#BBF7D0] bg-[#F0FDF4] text-[#166534]' : 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]' ?>">
                <?= e($ledgerClean ? copy_text('admin.recon_ledger_ok') : copy_text('admin.recon_ledger_issue')) ?>
            </div>

            <div class="td-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-[#F7F8FA] text-[#5B6578] border-b border-[#E3E7EE]">
                            <tr>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Order &amp; Reference</th>
                                <th class="px-3 py-3 font-semibold whitespace-nowrap">Gateway</th>
                                <th class="px-3 py-3 font-semibold whitespace-nowrap text-right">Nominal Bayar</th>
                                <th class="px-3 py-3 font-semibold whitespace-nowrap text-right">Nominal Order</th>
                                <th class="px-3 py-3 font-semibold whitespace-nowrap">Bayar</th>
                                <th class="px-4 py-3 font-semibold whitespace-nowrap">Status Order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E3E7EE]">
                            <?php if (empty($rows)): ?>
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-[#5B6578]">Belum ada data pembayaran untuk direkonsiliasi.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rows as $r): ?>
                                    <?php
                                    $mismatch = ((int) $r['payment_amount'] !== (int) $r['order_amount']) || ($r['payment_status'] === 'mismatch') || ($r['order_status'] === 'perlu_dicek');
                                    $payStatus = (string) $r['payment_status'];
                                    $payBadge = match ($payStatus) {
                                        'paid' => 'bg-[#DCFCE7] text-[#166534]',
                                        'mismatch', 'failed' => 'bg-[#FEE2E2] text-[#991B1B]',
                                        default => 'bg-[#FEF3C7] text-[#92400E]',
                                    };
                                    ?>
                                    <tr class="<?= $mismatch ? 'bg-[#FEF2F2]' : '' ?>">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <a href="/pesanan/<?= e((string) $r['order_code']) ?>" class="font-bold text-[#0B3B5C] block">#<?= e((string) $r['order_code']) ?></a>
                                            <span class="font-mono text-[11px] text-[#5B6578]"><?= e((string) $r['reference']) ?></span>
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap uppercase text-xs font-semibold text-[#5B6578]"><?= e((string) $r['gateway']) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap text-right font-semibold text-[#111827]"><?= e(Formatter::rupiah((int) $r['payment_amount'])) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap text-right font-semibold text-[#111827]"><?= e(Formatter::rupiah((int) $r['order_amount'])) ?></td>
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            <span class="td-badge <?= e($payBadge) ?>"><?= e($payStatus) ?></span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <?php App\Core\View::partial('status_badge', ['status' => (string) $r['order_status']]); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
