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
    <div class="space-y-1">
        <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.audit_title')) ?></h1>
        <p class="text-sm text-[#5B6578]"><?= e(copy_text('admin.audit_sub')) ?></p>
    </div>


    <div class="td-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0]">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Waktu</th>
                        <th class="px-4 py-3 font-semibold">Pelaku</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                        <th class="px-4 py-3 font-semibold">Entitas</th>
                        <th class="px-4 py-3 font-semibold">IP</th>
                        <th class="px-4 py-3 font-semibold">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E9F0]">
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-[#5B6578]"><?= e(Formatter::datetime((string) $log['created_at'])) ?></td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-[#111827]"><?= e((string) ($log['actor_name'] ?? 'System')) ?></span>
                                <span class="text-[#5B6578]">(<?= e((string) $log['actor_role']) ?>)</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-[#0B3B5C]"><?= e((string) $log['action']) ?></td>
                            <td class="px-4 py-3 text-xs text-[#5B6578]"><?= e((string) ($log['entity_type'] ?? '-')) ?> #<?= e((string) ($log['entity_id'] ?? '-')) ?></td>
                            <td class="px-4 py-3 font-mono text-xs text-[#5B6578]"><?= e((string) ($log['ip_address'] ?? '-')) ?></td>
                            <td class="px-4 py-3 font-mono text-[11px] text-[#5B6578] max-w-xs truncate"><?= e((string) ($log['after_data'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
        </div>
    </div>
</section>
