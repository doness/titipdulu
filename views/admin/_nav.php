<?php
declare(strict_types=1);
$adminLinks = [
    ['/admin', copy_text('admin.nav_dashboard')],
    ['/admin/games', copy_text('admin.nav_games')],
    ['/admin/pengguna', copy_text('admin.nav_users')],
    ['/admin/kyc', copy_text('admin.nav_kyc')],
    ['/admin/penarikan', copy_text('admin.nav_withdrawals')],
    ['/admin/sengketa', copy_text('admin.nav_disputes')],
    ['/admin/laporan', copy_text('admin.nav_reports')],
    ['/admin/kontak', copy_text('admin.nav_contacts')],
    ['/admin/live-chat', copy_text('admin.nav_live_chat')],
    ['/admin/settings', copy_text('admin.nav_settings')],
    ['/admin/rekonsiliasi', copy_text('admin.nav_reconciliation')],
    ['/admin/audit', copy_text('admin.nav_audit')],
];
?>
<nav aria-label="Navigasi admin" class="flex items-center gap-1.5 overflow-x-auto td-no-scrollbar border-b border-[#E3E7EE] pb-3">
    <?php foreach ($adminLinks as [$href, $label]): ?>
        <?php $active = ($currentPath ?? '') === $href; ?>
        <a
            href="<?= e($href) ?>"
            class="px-3 min-h-[38px] inline-flex items-center rounded-[8px] text-xs font-semibold whitespace-nowrap shrink-0 transition-colors duration-150 <?= $active ? 'bg-[#00B65E] text-white' : 'bg-white border border-[#E5E9F0] text-[#111827] hover:bg-[#F4F6F9]' ?>"
        >
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>
