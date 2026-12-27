<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$path = (string) ($currentPath ?? '/');

// Jangan tampilkan bottom nav di area admin atau halaman full-screen live chat
if (str_starts_with($path, '/admin') || $path === '/bantuan-chat') {
    return;
}

$isLoggedIn = is_array($currentUser ?? null);
$navNotif = is_array($navbarNotifications ?? null) ? $navbarNotifications : [];
$bCnt = is_array($navNotif['buyer_counts'] ?? null) ? $navNotif['buyer_counts'] : [];
$sCnt = is_array($navNotif['seller_counts'] ?? null) ? $navNotif['seller_counts'] : [];
$activeOrdersCount = (int) ($bCnt['dibuat'] ?? 0)
    + (int) ($bCnt['dibayar'] ?? 0)
    + (int) ($bCnt['barang_dikirim'] ?? 0)
    + (int) ($bCnt['sengketa'] ?? 0)
    + (int) ($sCnt['dibayar'] ?? 0)
    + (int) ($sCnt['barang_dikirim'] ?? 0)
    + (int) ($sCnt['sengketa'] ?? 0);

$isHome = $path === '/';
$isBrowse = $path === '/jelajah' || $path === '/katalog' || str_starts_with($path, '/game/') || str_starts_with($path, '/listing/');
$isOrders = $path === '/pesanan' || str_starts_with($path, '/pesanan/') || str_starts_with($path, '/bayar/');
$isAccount = $path === '/akun'
    || str_starts_with($path, '/akun/')
    || $path === '/dompet'
    || $path === '/jual'
    || $path === '/pesan-tanya'
    || $path === '/masuk'
    || $path === '/daftar';
?>
<nav aria-label="Navigasi bawah mobile" class="td-bottom-nav lg:hidden">
    <a href="/" class="td-bottom-nav-item <?= $isHome ? 'is-active' : '' ?>">
        <?= td_icon('home', 'w-5 h-5') ?>
        <span>Home</span>
    </a>

    <a href="/jelajah" class="td-bottom-nav-item <?= $isBrowse ? 'is-active' : '' ?>">
        <?= td_icon('search', 'w-5 h-5') ?>
        <span>Jelajah</span>
    </a>

    <a href="/jual/baru" class="td-bottom-nav-item td-bottom-nav-sell">
        <span class="td-bottom-nav-sell-btn">
            <?= td_icon('plus', 'w-5 h-5') ?>
        </span>
        <span>Jual</span>
    </a>

    <a href="/pesanan" class="td-bottom-nav-item <?= $isOrders ? 'is-active' : '' ?>">
        <span class="relative inline-flex">
            <?= td_icon('shopping-bag', 'w-5 h-5') ?>
            <?php if ($isLoggedIn && $activeOrdersCount > 0): ?>
                <span class="td-bottom-nav-badge"><?= $activeOrdersCount > 99 ? '99+' : $activeOrdersCount ?></span>
            <?php endif; ?>
        </span>
        <span>Pesanan</span>
    </a>

    <a href="<?= $isLoggedIn ? '/akun' : '/masuk' ?>" class="td-bottom-nav-item <?= $isAccount ? 'is-active' : '' ?>">
        <?= td_icon('user', 'w-5 h-5') ?>
        <span><?= $isLoggedIn ? 'Akun' : 'Masuk' ?></span>
    </a>
</nav>
