<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$activePath = (string) ($currentPath ?? '/admin');
$authUser = is_array($currentUser ?? null) ? $currentUser : [];
$displayName = trim((string) ($authUser['name'] ?? 'Admin'));
$displayEmail = trim((string) ($authUser['email'] ?? ''));

$initials = '';
$parts = preg_split('/\s+/', $displayName) ?: [];
foreach (array_slice($parts, 0, 2) as $p) {
    $initials .= strtoupper(mb_substr($p, 0, 1));
}
if ($initials === '') {
    $initials = 'AD';
}

$groups = [
    'Utama' => [
        ['/admin', 'layers', copy_text('admin.nav_dashboard')],
    ],
    'Operasional & Dana' => [
        ['/admin/keuangan', 'wallet', 'Keuangan & Profit'],
        ['/admin/penarikan', 'wallet', copy_text('admin.nav_withdrawals')],
        ['/admin/sengketa', 'alert', copy_text('admin.nav_disputes')],
        ['/admin/chat-pesanan', 'message', 'Chat Pesanan'],
        ['/admin/kyc', 'shield', copy_text('admin.nav_kyc')],
        ['/admin/laporan', 'info', copy_text('admin.nav_reports')],
        ['/admin/rekonsiliasi', 'check-circle', copy_text('admin.nav_reconciliation')],
    ],
    'Katalog & Layanan' => [
        ['/admin/listing', 'tag', 'Katalog Listing'],
        ['/admin/iklan', 'star', 'Iklan & Boost'],
        ['/admin/tier-badge', 'shield', 'Tier & Badge'],
        ['/admin/banners', 'layers', 'Banner Beranda'],
        ['/admin/games', 'gamepad', copy_text('admin.nav_games')],
        ['/admin/pengguna', 'user', copy_text('admin.nav_users')],
        ['/admin/kontak', 'phone', copy_text('admin.nav_contacts')],
        ['/admin/live-chat', 'message', copy_text('admin.nav_live_chat')],
    ],
    'Sistem & Keamanan' => [
        ['/admin/settings', 'lock', copy_text('admin.nav_settings')],
        ['/admin/audit', 'clock', copy_text('admin.nav_audit')],
    ],
];
?>

<aside class="lg:col-span-3 lg:sticky lg:top-20 space-y-4">
    <div class="td-card p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-3 pb-3 border-b border-[#E5E9F0]">
            <?= App\Core\Avatar::render($authUser, 'w-10 h-10') ?>
            <div class="min-w-0 flex-1">
                <?php $isSuper = !empty($authUser['is_super_admin']) || strtolower($displayEmail) === 'mimin@titipdulu.com'; ?>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <p class="text-sm font-bold text-[#111827] truncate"><?= e($displayName) ?></p>
                    <?php if ($isSuper): ?>
                        <span class="td-badge bg-[#FEF3C7] text-[#B45309] text-[10px]">Super Admin</span>
                    <?php else: ?>
                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[10px]">Admin</span>
                    <?php endif; ?>
                </div>
                <p class="text-xs text-[#5B6578] truncate"><?= e($displayEmail) ?></p>
            </div>
        </div>

        <nav aria-label="Menu Admin" class="space-y-4">
            <?php foreach ($groups as $groupLabel => $items): ?>
                <div class="space-y-1">
                    <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-[#5B6578]"><?= e($groupLabel) ?></p>
                    <?php foreach ($items as [$href, $icon, $label]): ?>
                        <?php $isActive = $activePath === $href; ?>
                        <a href="<?= e($href) ?>"
                            class="flex items-center gap-2.5 px-3 py-2 rounded-[10px] text-sm transition-colors min-h-[38px] <?= $isActive ? 'bg-[#E8F8F0] text-[#008A45] font-bold' : 'text-[#14213D] font-medium hover:bg-[#F4F6F9]' ?>">
                            <span class="shrink-0 <?= $isActive ? 'text-[#00B65E]' : 'text-[#5B6578]' ?>">
                                <?= td_icon($icon, 'w-4 h-4') ?>
                            </span>
                            <span class="truncate"><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div class="pt-3 border-t border-[#E5E9F0] space-y-1.5">
                <a href="/akun" class="td-btn td-btn-secondary w-full text-xs min-h-[38px]">
                    <?= td_icon('user', 'w-4 h-4') ?>
                    <span>Kembali ke Akun Saya</span>
                </a>
                <form action="/keluar" method="post">
                    <?= App\Core\Csrf::field() ?>
                    <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-[10px] text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] transition-colors min-h-[38px]">
                        <span><?= e(copy_text('nav.logout')) ?></span>
                    </button>
                </form>
            </div>
        </nav>
    </div>
</aside>