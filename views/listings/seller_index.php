<?php
declare(strict_types=1);

use App\Core\Formatter;
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/jual',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('listing.my_listings_title')) ?></h1>
            <p class="text-sm text-[#5B6578] mt-1"><?= e(copy_text('listing.my_listings_sub')) ?></p>
        </div>
        <a href="/jual/baru" class="td-btn td-btn-accent"><?= e(copy_text('listing.action_new')) ?></a>
    </div>

    <?php if (empty($listings)): ?>
        <?php App\Core\View::partial('empty_state', [
            'message' => copy_text('listing.my_listings_empty'),
            'ctaHref' => '/jual/baru',
            'ctaLabel' => copy_text('listing.action_new'),
        ]); ?>
    <?php else: ?>
        <div class="td-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F7F8FA] text-[#5B6578] border-b border-[#E3E7EE]">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold"><?= e(copy_text('listing.field_title')) ?></th>
                            <th class="px-5 py-3.5 font-semibold"><?= e(copy_text('listing.field_game')) ?></th>
                            <th class="px-5 py-3.5 font-semibold"><?= e(copy_text('listing.field_price')) ?></th>
                            <th class="px-5 py-3.5 font-semibold"><?= e(copy_text('listing.field_status')) ?></th>
                            <th class="px-5 py-3.5 font-semibold text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E7EE]">
                        <?php foreach ($listings as $row): ?>
                            <?php $st = (string) ($row['status'] ?? 'active'); ?>
                            <tr>
                                <td class="px-5 py-4 font-medium text-[#14213D]">
                                    <a href="/listing/<?= (int) $row['id'] ?>" class="hover:text-[#0B3B5C]"><?= e((string) $row['title']) ?></a>
                                </td>
                                <td class="px-5 py-4 text-[#5B6578]"><?= e((string) $row['game_name']) ?></td>
                                <td class="px-5 py-4 font-semibold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $row['price'])) ?></td>
                                <td class="px-5 py-4">
                                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e(copy_text('listing.status_labels.' . $st)) ?></span>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                                    <a href="/listing/<?= (int) $row['id'] ?>" class="text-xs font-semibold text-[#5B6578] hover:text-[#14213D]"><?= e(copy_text('listing.action_view')) ?></a>
                                    <?php if ($st !== 'sold'): ?>
                                        <a href="/jual/<?= (int) $row['id'] ?>/edit" class="text-xs font-semibold text-[#0B3B5C] hover:text-[#0F5A8A]"><?= e(copy_text('listing.action_edit')) ?></a>
                                        <form action="/jual/<?= (int) $row['id'] ?>/hapus" method="post" class="inline">
                                            <?= App\Core\Csrf::field() ?>
                                            <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline"><?= e(copy_text('listing.action_delete')) ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
