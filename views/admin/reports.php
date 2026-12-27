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
    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.reports_title')) ?></h1>


    <?php if (empty($reports)): ?>
        <div class="td-card p-8 text-center text-sm text-[#5B6578]">Belum ada laporan listing dari pengguna.</div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($reports as $r): ?>
                <div class="td-card p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <a href="/listing/<?= (int) $r['listing_id'] ?>" class="font-bold text-[#0B3B5C] hover:underline">
                                <?= e((string) $r['listing_title']) ?>
                            </a>
                            <p class="text-xs text-[#5B6578]">
                                Penjual: <?= e((string) $r['seller_name']) ?> · Pelapor: <?= e((string) $r['reporter_name']) ?> · <?= e(Formatter::datetime((string) $r['created_at'])) ?>
                            </p>
                        </div>
                        <span class="td-badge <?= ($r['status'] ?? '') === 'open' ? 'bg-[#FEF3C7] text-[#92400E]' : 'bg-[#F1F5F9] text-[#475569]' ?>">
                            <?= e((string) $r['status']) ?>
                        </span>
                    </div>

                    <p class="text-sm text-[#111827]">
                        <strong>Alasan:</strong> <?= e((string) $r['reason']) ?>
                        <?php if (!empty($r['details'])): ?>
                            · <?= e((string) $r['details']) ?>
                        <?php endif; ?>
                    </p>

                    <?php if (($r['status'] ?? '') === 'open'): ?>
                        <form action="/admin/laporan/<?= (int) $r['id'] ?>/review" method="post" class="flex flex-col sm:flex-row gap-2 pt-2 border-t border-[#E5E9F0]">
                            <?= App\Core\Csrf::field() ?>
                            <input type="text" name="review_note" placeholder="Catatan moderasi admin" class="td-input flex-1">
                            <button type="submit" name="action" value="reject_listing" class="td-btn bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs">
                                Nonaktifkan Listing
                            </button>
                            <button type="submit" name="action" value="dismiss" class="td-btn td-btn-secondary text-xs">
                                Abaikan Laporan
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
