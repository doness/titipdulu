<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$activePath = (string) ($currentPath ?? '/akun');
$authUser = is_array($user ?? null) ? $user : (is_array($currentUser ?? null) ? $currentUser : []);
$displayName = trim((string) ($authUser['name'] ?? 'Pengguna'));
$displayEmail = trim((string) ($authUser['email'] ?? ''));
$isAdmin = ($authUser['role'] ?? '') === 'admin';
$isKycVerified = ($authUser['kyc_status'] ?? '') === 'verified';
$isAccountHub = $activePath === '/akun';

$initials = '';
$parts = preg_split('/\s+/', $displayName) ?: [];
foreach (array_slice($parts, 0, 2) as $p) {
    $initials .= strtoupper(mb_substr($p, 0, 1));
}
if ($initials === '') {
    $initials = 'TD';
}

$adsEnabled = (new App\Services\SettingService())->bool('feature_ads_enabled', true);

$menuItems = [
    ['href' => '/akun', 'icon' => 'user', 'label' => 'Ringkasan Akun', 'short' => 'Ringkasan', 'match' => '/akun'],
    ['href' => '/pesanan', 'icon' => 'shopping-bag', 'label' => 'Pesanan Saya', 'short' => 'Pesanan', 'match' => '/pesanan'],
    ['href' => '/pesan-tanya', 'icon' => 'message', 'label' => 'Chat Tanya', 'short' => 'Chat', 'match' => '/pesan-tanya'],
    ['href' => '/dompet', 'icon' => 'wallet', 'label' => 'Dompet dan Penarikan', 'short' => 'Dompet', 'match' => '/dompet'],
    ['href' => '/akun/rekening', 'icon' => 'building', 'label' => 'Rekening Bank & E-Wallet', 'short' => 'Rekening', 'match' => '/akun/rekening'],
    ['href' => '/jual', 'icon' => 'tag', 'label' => 'Listing Saya', 'short' => 'Listing', 'match' => '/jual'],
];
if ($adsEnabled) {
    $menuItems[] = ['href' => '/iklan', 'icon' => 'star', 'label' => 'Iklan & Boost Listing', 'short' => 'Iklan', 'match' => '/iklan'];
}
$menuItems[] = ['href' => '/akun/kyc', 'icon' => 'shield', 'label' => 'Verifikasi Penjual (KYC)', 'short' => 'KYC', 'match' => '/akun/kyc'];
$menuItems[] = ['href' => '/akun/keamanan', 'icon' => 'lock', 'label' => 'Keamanan & 2FA', 'short' => 'Keamanan', 'match' => '/akun/keamanan'];
$menuItems[] = ['href' => '/bantuan-chat', 'icon' => 'message', 'label' => 'Bantuan & Live Chat Admin', 'short' => 'Live Chat', 'match' => '/bantuan-chat'];

$tokoMobileItems = [
    ['href' => '/jual', 'icon' => 'tag', 'label' => 'Listing Saya', 'desc' => 'Kelola item dan akun yang dijual'],
];
if ($adsEnabled) {
    $tokoMobileItems[] = ['href' => '/iklan', 'icon' => 'star', 'label' => 'Iklan & Boost Listing', 'desc' => 'Naikkan listing ke urutan teratas'];
}
$tokoMobileItems[] = ['href' => '/akun/kyc', 'icon' => 'shield', 'label' => 'Verifikasi Penjual (KYC)', 'desc' => $isKycVerified ? 'Identitas sudah terverifikasi' : 'Lengkapi KTP untuk mulai berjualan'];
$tokoMobileItems[] = ['href' => '/akun/keamanan', 'icon' => 'lock', 'label' => 'Keamanan & 2FA', 'desc' => 'Ubah sandi dan autentikator 2FA'];

$mobileGroups = [
    'Transaksi & Dana' => [
        ['href' => '/pesanan', 'icon' => 'shopping-bag', 'label' => 'Pesanan Saya', 'desc' => 'Pantau pembelian & penjualan'],
        ['href' => '/pesan-tanya', 'icon' => 'message', 'label' => 'Chat Tanya', 'desc' => 'Pesan tanya jawab dengan penjual'],
        ['href' => '/dompet', 'icon' => 'wallet', 'label' => 'Dompet & Penarikan', 'desc' => 'Saldo tersedia dan riwayat tarik'],
        ['href' => '/akun/rekening', 'icon' => 'building', 'label' => 'Rekening Bank & E-Wallet', 'desc' => 'Kelola tujuan pencairan dana'],
    ],
    'Toko & Keamanan' => $tokoMobileItems,
];
?>

<!-- Tampilan Mobile (< 1024px): Hub Akun Ringkas di /akun, atau Strip Tab 1 Baris di Sub-Halaman -->
<div class="lg:hidden space-y-3">
    <?php if ($isAccountHub): ?>
        <!-- Kartu Profil & Aksi Cepat Mobile -->
        <div class="td-card p-4 space-y-3.5">
            <div class="flex items-center gap-3">
                <?= App\Core\Avatar::render($authUser, 'w-11 h-11') ?>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <p class="text-sm font-bold text-[#111827] truncate"><?= e($displayName) ?></p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isKycVerified ? 'bg-[#E8F8F0] text-[#008A45]' : 'bg-[#FEF3C7] text-[#B45309]' ?>">
                            <?= $isKycVerified ? 'KYC Aktif' : 'Belum KYC' ?>
                        </span>
                    </div>
                    <p class="text-xs text-[#5B6578] truncate"><?= e($displayEmail) ?></p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <a href="/jual/baru" class="td-btn td-btn-emerald text-xs min-h-[40px] px-3">
                    <?= td_icon('plus', 'w-4 h-4') ?>
                    <span>Pasang Listing</span>
                </a>
                <a href="/bantuan-chat" class="td-btn td-btn-secondary text-xs min-h-[40px] px-3">
                    <?= td_icon('message', 'w-4 h-4 text-[#00B65E]') ?>
                    <span>Chat Admin</span>
                </a>
            </div>
        </div>

        <!-- Daftar Menu Dikelompokkan Gaya Aplikasi -->
        <?php foreach ($mobileGroups as $groupTitle => $items): ?>
            <div class="td-card overflow-hidden">
                <p class="px-4 pt-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-[#5B6578]"><?= e($groupTitle) ?></p>
                <div class="divide-y divide-[#E5E9F0]">
                    <?php foreach ($items as $mi): ?>
                        <a href="<?= e($mi['href']) ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-[#F4F6F9] transition-colors">
                            <span class="w-8 h-8 rounded-[10px] bg-[#F4F6F9] text-[#00B65E] flex items-center justify-center shrink-0">
                                <?= td_icon($mi['icon'], 'w-4 h-4') ?>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-[#111827] leading-tight"><?= e($mi['label']) ?></p>
                                <p class="text-[11px] text-[#5B6578] truncate mt-0.5"><?= e($mi['desc']) ?></p>
                            </div>
                            <span class="text-[#5B6578] shrink-0"><?= td_icon('chevron-right', 'w-4 h-4') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Bantuan, Panel Admin (bila admin), & Keluar -->
        <div class="td-card overflow-hidden divide-y divide-[#E5E9F0]">
            <a href="/bantuan-chat" class="flex items-center gap-3 px-4 py-3 hover:bg-[#F4F6F9] transition-colors">
                <span class="w-8 h-8 rounded-[10px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                    <?= td_icon('message', 'w-4 h-4') ?>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-[#111827] leading-tight">Bantuan &amp; Live Chat Admin</p>
                    <p class="text-[11px] text-[#5B6578] truncate mt-0.5">Chat langsung 1 layar penuh dengan admin</p>
                </div>
                <span class="text-[#5B6578] shrink-0"><?= td_icon('chevron-right', 'w-4 h-4') ?></span>
            </a>

            <?php if ($isAdmin): ?>
                <a href="/admin" class="flex items-center gap-3 px-4 py-3 hover:bg-[#F4F6F9] transition-colors">
                    <span class="w-8 h-8 rounded-[10px] bg-[#EAF2F7] text-[#0B3B5C] flex items-center justify-center shrink-0">
                        <?= td_icon('shield', 'w-4 h-4') ?>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-[#0B3B5C] leading-tight"><?= e(copy_text('admin.dashboard_title')) ?></p>
                        <p class="text-[11px] text-[#5B6578] truncate mt-0.5">Kelola operasional, KYC, dan keuangan</p>
                    </div>
                    <span class="text-[#5B6578] shrink-0"><?= td_icon('chevron-right', 'w-4 h-4') ?></span>
                </a>
            <?php endif; ?>

            <form action="/keluar" method="post" class="p-2">
                <?= App\Core\Csrf::field() ?>
                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 rounded-[10px] text-xs font-bold text-[#DC2626] hover:bg-[#FEF2F2] transition-colors">
                    <?= td_icon('x', 'w-4 h-4') ?>
                    <span><?= e(copy_text('nav.logout')) ?></span>
                </button>
            </form>
        </div>
    <?php else: ?>
        <!-- Sub-Halaman Akun Mobile: Strip Tab 1 Baris agar Konten Langsung di Atas -->
        <nav aria-label="Navigasi cepat akun" class="flex items-center gap-1.5 overflow-x-auto td-no-scrollbar pb-1">
            <?php foreach ($menuItems as $item): ?>
                <?php
                $isActive = $item['match'] === '/akun'
                    ? $activePath === '/akun'
                    : ($activePath === $item['match'] || str_starts_with($activePath, $item['match'] . '/'));
                ?>
                <a
                    href="<?= e($item['href']) ?>"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-full text-xs font-semibold whitespace-nowrap border transition-colors shrink-0 <?= $isActive ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#14213D] border-[#E5E9F0] hover:bg-[#F4F6F9]' ?>"
                >
                    <?= td_icon($item['icon'], 'w-3.5 h-3.5') ?>
                    <span><?= e($item['short']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>

<!-- Tampilan Desktop (>= 1024px): Sidebar Kiri Sticky Tetap Utuh -->
<aside class="hidden lg:block lg:col-span-3 lg:sticky lg:top-20 space-y-4">
    <div class="td-card p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-3 pb-3 border-b border-[#E5E9F0]">
            <?= App\Core\Avatar::render($authUser, 'w-10 h-10') ?>
            <div class="min-w-0">
                <p class="text-sm font-bold text-[#111827] truncate"><?= e($displayName) ?></p>
                <p class="text-xs text-[#5B6578] truncate"><?= e($displayEmail) ?></p>
            </div>
        </div>

        <nav aria-label="Menu Akun" class="space-y-1">
            <?php foreach ($menuItems as $item): ?>
                <?php
                $isActive = $item['match'] === '/akun'
                    ? $activePath === '/akun'
                    : ($activePath === $item['match'] || str_starts_with($activePath, $item['match'] . '/'));
                ?>
                <a
                    href="<?= e($item['href']) ?>"
                    class="flex items-center gap-2.5 px-3 py-2.5 rounded-[10px] text-sm transition-colors min-h-[40px] <?= $isActive ? 'bg-[#E8F8F0] text-[#008A45] font-bold' : 'text-[#14213D] font-medium hover:bg-[#F4F6F9]' ?>"
                >
                    <span class="shrink-0 <?= $isActive ? 'text-[#00A854]' : 'text-[#5B6578]' ?>">
                        <?= td_icon($item['icon'], 'w-4 h-4') ?>
                    </span>
                    <span class="truncate"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="pt-2 mt-2 border-t border-[#E5E9F0] space-y-1.5">
                <a href="/jual/baru" class="td-btn td-btn-emerald w-full text-xs">
                    <?= td_icon('plus', 'w-4 h-4') ?>
                    <span><?= e(copy_text('listing.action_new')) ?></span>
                </a>

                <?php if ($isAdmin): ?>
                    <a href="/admin" class="td-btn td-btn-primary w-full text-xs">
                        <?= td_icon('shield', 'w-4 h-4') ?>
                        <span><?= e(copy_text('admin.dashboard_title')) ?></span>
                    </a>
                <?php endif; ?>

                <form action="/keluar" method="post">
                    <?= App\Core\Csrf::field() ?>
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-[10px] text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] transition-colors min-h-[38px]">
                        <span><?= e(copy_text('nav.logout')) ?></span>
                    </button>
                </form>
            </div>
        </nav>
    </div>
</aside>
