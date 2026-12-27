<?php
declare(strict_types=1);

use App\Core\Formatter;
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
    <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('admin.wd_title')) ?></h1>


    <?php if (empty($items)): ?>
        <div class="td-card p-8 text-center text-sm text-[#5B6578]"><?= e(copy_text('admin.wd_empty')) ?></div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($items as $wd): ?>
                <?php
                $st = (string) $wd['status'];
                $needsTwo = (bool) $wd['requires_two_approvers'];
                ?>
                <div class="td-card p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-lg font-bold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $wd['amount'])) ?></span>
                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e(copy_text('wallet.wd_status.' . $st)) ?></span>
                                <?php if ($needsTwo): ?>
                                    <span class="td-badge bg-[#FEF3C7] text-[#92400E]"><?= e(copy_text('admin.wd_two_approver_badge')) ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-[#14213D]"><?= e((string) $wd['user_name']) ?> (<?= e((string) $wd['user_email']) ?>)</p>
                            <p class="text-xs text-[#5B6578]">
                                <?= e((string) $wd['bank_name']) ?> · <?= e((string) $wd['bank_account_number']) ?> · <?= e((string) $wd['bank_account_name']) ?>
                            </p>
                            <p class="text-xs text-[#5B6578]"><?= e(Formatter::datetime((string) $wd['created_at'])) ?></p>
                        </div>
                    </div>

                    <?php if (in_array($st, ['pending', 'approved_first'], true)): ?>
                        <div class="flex flex-col md:flex-row gap-3 pt-3 border-t border-[#E3E7EE]">
                            <form action="/admin/penarikan/<?= (int) $wd['id'] ?>/approve" method="post">
                                <?= App\Core\Csrf::field() ?>
                                <button type="submit" class="td-btn td-btn-primary"><?= e(copy_text('admin.wd_approve_btn')) ?></button>
                            </form>

                            <form action="/admin/penarikan/<?= (int) $wd['id'] ?>/tolak" method="post" class="flex flex-1 gap-2">
                                <?= App\Core\Csrf::field() ?>
                                <input type="text" name="rejection_reason" required placeholder="<?= e(copy_text('admin.wd_reject_reason_label')) ?>" class="td-input flex-1">
                                <button type="submit" class="td-btn td-btn-secondary text-[#DC2626]"><?= e(copy_text('admin.wd_reject_btn')) ?></button>
                            </form>
                        </div>
                    <?php elseif ($st === 'approved'): ?>
                        <form action="/admin/penarikan/<?= (int) $wd['id'] ?>/bayar" method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-3 border-t border-[#E3E7EE] items-end">
                            <?= App\Core\Csrf::field() ?>
                            <div class="md:col-span-5">
                                <label class="td-label"><?= e(copy_text('admin.wd_ref_label')) ?></label>
                                <input type="text" name="transfer_reference" required class="td-input">
                            </div>
                            <div class="md:col-span-4">
                                <label class="td-label"><?= e(copy_text('admin.wd_proof_label')) ?></label>
                                <input type="file" name="transfer_proof" accept="image/jpeg,image/png,image/webp" class="td-input py-2">
                            </div>
                            <div class="md:col-span-3">
                                <button type="submit" class="td-btn td-btn-accent w-full"><?= e(copy_text('admin.wd_mark_paid_btn')) ?></button>
                            </div>
                        </form>
                    <?php elseif ($st === 'paid' && !empty($wd['transfer_reference'])): ?>
                        <p class="text-xs text-[#166534] pt-2 border-t border-[#E3E7EE]">
                            Ref transfer: <strong class="font-mono"><?= e((string) $wd['transfer_reference']) ?></strong>
                            <?php if (!empty($wd['transfer_proof_path'])): ?>
                                · <a href="/media/transfer/<?= (int) $wd['id'] ?>" target="_blank" rel="noopener" class="underline">Lihat bukti</a>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
