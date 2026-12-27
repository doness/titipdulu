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
    <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('admin.kyc_title')) ?></h1>


    <?php if (empty($items)): ?>
        <div class="td-card p-8 text-center text-sm text-[#5B6578]"><?= e(copy_text('admin.kyc_empty')) ?></div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($items as $k): ?>
                <div class="td-card p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-base text-[#14213D]"><?= e((string) $k['full_name']) ?> (<?= e((string) $k['user_email']) ?>)</p>
                            <p class="text-xs text-[#5B6578]">
                                Bank: <?= e((string) ($k['bank_name'] ?? '')) ?> · <?= e((string) ($k['bank_account_number'] ?? '')) ?> (<?= e((string) ($k['bank_account_name'] ?? '')) ?>)
                            </p>
                            <p class="text-xs text-[#5B6578]"><?= e(Formatter::datetime((string) $k['created_at'])) ?></p>
                        </div>
                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $k['status']) ?></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php
                        $ktpPdf = str_contains(strtolower((string) ($k['ktp_image_path'] ?? '')), '.pdf');
                        $selfiePdf = str_contains(strtolower((string) ($k['selfie_image_path'] ?? '')), '.pdf');
                        ?>
                        <?php if ($ktpPdf): ?>
                            <a href="/media/kyc/<?= (int) $k['id'] ?>/ktp" target="_blank" rel="noopener" class="flex flex-col items-center justify-center gap-2 h-44 rounded-[8px] border border-[#E3E7EE] bg-[#F4F6F9] text-sm font-semibold text-[#0B3B5C]">
                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]">PDF</span>
                                <span>Buka Dokumen KTP (PDF)</span>
                            </a>
                        <?php else: ?>
                            <a href="/media/kyc/<?= (int) $k['id'] ?>/ktp" target="_blank" rel="noopener" class="block">
                                <img src="/media/kyc/<?= (int) $k['id'] ?>/ktp" alt="KTP" loading="lazy" class="w-full h-44 object-cover rounded-[8px] border border-[#E3E7EE]">
                            </a>
                        <?php endif; ?>

                        <?php $hasSelfie = !empty($k['selfie_image_path']); ?>
                        <?php if (!$hasSelfie): ?>
                            <div class="flex flex-col items-center justify-center gap-1 h-44 rounded-[8px] border border-[#E3E7EE] bg-[#F4F6F9] text-xs text-[#5B6578]">
                                <span class="font-semibold">Selfie KTP tidak dilampirkan</span>
                                <span>(Mode selfie opsional aktif)</span>
                            </div>
                        <?php elseif ($selfiePdf): ?>
                            <a href="/media/kyc/<?= (int) $k['id'] ?>/selfie" target="_blank" rel="noopener" class="flex flex-col items-center justify-center gap-2 h-44 rounded-[8px] border border-[#E3E7EE] bg-[#F4F6F9] text-sm font-semibold text-[#0B3B5C]">
                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]">PDF</span>
                                <span>Buka Dokumen Selfie (PDF)</span>
                            </a>
                        <?php else: ?>
                            <a href="/media/kyc/<?= (int) $k['id'] ?>/selfie" target="_blank" rel="noopener" class="block">
                                <img src="/media/kyc/<?= (int) $k['id'] ?>/selfie" alt="Selfie" loading="lazy" class="w-full h-44 object-cover rounded-[8px] border border-[#E3E7EE]">
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (($k['status'] ?? '') === 'pending'): ?>
                        <form action="/admin/kyc/<?= (int) $k['id'] ?>/review" method="post" class="flex flex-col sm:flex-row gap-3 pt-2 border-t border-[#E3E7EE]">
                            <?= App\Core\Csrf::field() ?>
                            <input type="text" name="review_note" placeholder="Catatan tinjauan (wajib jika ditolak)" class="td-input flex-1">
                            <button type="submit" name="decision" value="approved" class="td-btn td-btn-primary"><?= e(copy_text('admin.kyc_approve')) ?></button>
                            <button type="submit" name="decision" value="rejected" class="td-btn td-btn-secondary text-[#DC2626]"><?= e(copy_text('admin.kyc_reject')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
