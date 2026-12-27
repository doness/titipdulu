<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$navbarGames = is_array($navbarGames ?? null) ? $navbarGames : [];
$walletBal = (int) ($navbarWalletBalance ?? 0);

$userInitials = '';
if (is_array($currentUser) && !empty($currentUser['name'])) {
    $parts = preg_split('/\s+/', trim((string) $currentUser['name'])) ?: [];
    foreach (array_slice($parts, 0, 2) as $p) {
        $userInitials .= strtoupper(mb_substr($p, 0, 1));
    }
}
if ($userInitials === '') {
    $userInitials = 'TD';
}

$quickStrip = [
    ['/katalog', 'layers', copy_text('nav.catalog')],
    ['/jelajah', 'gamepad', copy_text('nav.strip_all')],
    ['/jelajah?game=ingress', 'map-pin', copy_text('nav.strip_ingress')],
    ['/jelajah?type=akun', 'user', copy_text('nav.strip_accounts')],
    ['/jelajah?type=item', 'shield', copy_text('nav.strip_items')],
    ['/cara-kerja', 'info', copy_text('nav.how_it_works')],
    ['/biaya', 'wallet', copy_text('nav.fees')],
    ['/faq', 'message', copy_text('nav.faq')],
    ['/kontak', 'info', copy_text('nav.contact')],
];
?>
<header class="sticky top-0 z-40 bg-white border-b border-[#E3E7EE]">
    <div class="td-container">
        <div class="flex items-center justify-between gap-2.5 lg:gap-3 h-14 lg:h-16">
            <div class="flex items-center gap-3 shrink-0">
                <a href="/" aria-label="<?= e(copy_text('brand.name')) ?>" class="inline-flex items-center min-h-[40px]">
                    <img src="/assets/logo-icon.png?v=4" alt="<?= e(copy_text('brand.name')) ?>" width="42" height="42" class="w-9 h-9 lg:w-10 lg:h-10 object-contain">
                </a>

                <div class="relative hidden lg:block" data-catalog-wrap>
                    <button
                        type="button"
                        data-catalog-toggle
                        aria-expanded="false"
                        aria-controls="catalog-dropdown"
                        class="td-btn td-btn-emerald rounded-[10px] px-4 min-h-[40px] text-sm font-semibold"
                    >
                        <?= td_icon('menu', 'w-4 h-4') ?>
                        <span><?= e(copy_text('nav.catalog')) ?></span>
                    </button>
                </div>
            </div>

            <form action="/jelajah" method="get" role="search" class="flex flex-1 min-w-0 lg:max-w-xl relative" data-search-box data-suggest-url="/api/search-suggest">
                <label for="navbar-search" class="sr-only"><?= e(copy_text('nav.search_label')) ?></label>
                <div class="relative w-full">
                    <span class="pointer-events-none absolute inset-y-0 left-3 lg:left-3.5 flex items-center text-[#5B6578]">
                        <?= td_icon('search', 'w-4 h-4') ?>
                    </span>
                    <input
                        id="navbar-search"
                        type="search"
                        name="q"
                        autocomplete="off"
                        data-search-input
                        placeholder="<?= e(copy_text('nav.search_placeholder')) ?>"
                        class="w-full min-h-[38px] lg:min-h-[40px] pl-9 lg:pl-10 pr-3 lg:pr-4 py-1.5 lg:py-2 text-xs sm:text-sm bg-[#F4F6F9] text-[#14213D] border border-[#E3E7EE] lg:border-transparent focus:bg-white focus:border-[#00B65E] rounded-[10px] transition-colors duration-150"
                    >
                </div>
                <div data-search-results class="hidden absolute left-0 right-0 top-full mt-2 td-card shadow-modal z-50 overflow-hidden"></div>
            </form>

            <?php
            $navNotif = is_array($navbarNotifications ?? null) ? $navbarNotifications : [];
            $unreadTx = (int) ($navNotif['unread_tx'] ?? 0);
            $unreadChat = (int) ($navNotif['unread_chat'] ?? 0);
            $txItems = is_array($navNotif['tx_items'] ?? null) ? $navNotif['tx_items'] : [];
            $chatItems = is_array($navNotif['chat_items'] ?? null) ? $navNotif['chat_items'] : [];
            $bCnt = is_array($navNotif['buyer_counts'] ?? null) ? $navNotif['buyer_counts'] : ['dibuat' => 0, 'dibayar' => 0, 'barang_dikirim' => 0, 'sengketa' => 0];
            $sCnt = is_array($navNotif['seller_counts'] ?? null) ? $navNotif['seller_counts'] : ['dibayar' => 0, 'barang_dikirim' => 0, 'sengketa' => 0];
            $sellerNeedAction = (int) ($sCnt['dibayar'] ?? 0);
            $csrfTok = App\Core\Csrf::token();
            ?>
            <div class="hidden lg:flex items-center gap-1.5 shrink-0">
                <?php if (is_array($currentUser)): ?>
                    <!-- Ikon Lonceng Notifikasi Transaksi -->
                    <div class="relative" data-nav-dropdown>
                        <button
                            type="button"
                            data-nav-dropdown-toggle
                            aria-expanded="false"
                            aria-label="Notifikasi transaksi"
                            title="Notifikasi"
                            class="relative w-10 h-10 rounded-[10px] hover:bg-[#F4F6F9] text-[#14213D] flex items-center justify-center transition-colors"
                        >
                            <?= td_icon('bell', 'w-5 h-5') ?>
                            <?php if ($unreadTx > 0): ?>
                                <span data-nav-badge="transaction" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#DC2626] text-white text-[10px] font-bold flex items-center justify-center leading-none">
                                    <?= $unreadTx > 99 ? '99+' : $unreadTx ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <div data-nav-dropdown-menu class="hidden absolute right-0 mt-2 w-[360px] max-w-[92vw] td-card shadow-modal z-50 overflow-hidden" data-tabs>
                            <div class="px-4 py-3 border-b border-[#E5E9F0] flex items-center justify-between">
                                <p class="text-sm font-bold text-[#111827]">Notifikasi</p>
                                <a href="/akun/keamanan" title="Pengaturan akun" class="text-[#5B6578] hover:text-[#111827]">
                                    <?= td_icon('lock', 'w-4 h-4') ?>
                                </a>
                            </div>

                            <div role="tablist" class="grid grid-cols-2 border-b border-[#E5E9F0] text-xs font-bold">
                                <button type="button" role="tab" aria-selected="true" data-tab-target="ntx" class="py-2.5 text-center bg-[#0B3B5C] text-white transition-colors">
                                    Transaksi
                                </button>
                                <button type="button" role="tab" aria-selected="false" data-tab-target="nupd" class="py-2.5 text-center bg-transparent text-[#5B6578] transition-colors">
                                    Update<?= $unreadTx > 0 ? ' (' . $unreadTx . ')' : '' ?>
                                </button>
                            </div>

                            <!-- Tab Transaksi (Pembelian & Penjualan) -->
                            <div data-tab-panel="ntx" class="p-4 space-y-4 max-h-96 overflow-y-auto">
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <p class="text-xs font-bold text-[#111827]">Pembelian</p>
                                        <a href="/pesanan?tab=buyer" class="text-xs font-semibold text-[#00B65E]">Lihat Semua</a>
                                    </div>
                                    <div class="grid grid-cols-4 gap-1.5 text-center">
                                        <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] hover:bg-[#E8F8F0] space-y-1 transition-colors">
                                            <span class="block text-sm font-extrabold text-[#D97706]"><?= (int) ($bCnt['dibuat'] ?? 0) ?></span>
                                            <span class="block text-[10px] leading-tight text-[#5B6578]">Belum Bayar</span>
                                        </a>
                                        <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] hover:bg-[#E8F8F0] space-y-1 transition-colors">
                                            <span class="block text-sm font-extrabold text-[#0B3B5C]"><?= (int) ($bCnt['dibayar'] ?? 0) ?></span>
                                            <span class="block text-[10px] leading-tight text-[#5B6578]">Diproses</span>
                                        </a>
                                        <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] hover:bg-[#E8F8F0] space-y-1 transition-colors">
                                            <span class="block text-sm font-extrabold text-[#00B65E]"><?= (int) ($bCnt['barang_dikirim'] ?? 0) ?></span>
                                            <span class="block text-[10px] leading-tight text-[#5B6578]">Dikirim</span>
                                        </a>
                                        <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] hover:bg-[#E8F8F0] space-y-1 transition-colors">
                                            <span class="block text-sm font-extrabold text-[#DC2626]"><?= (int) ($bCnt['sengketa'] ?? 0) ?></span>
                                            <span class="block text-[10px] leading-tight text-[#5B6578]">Sengketa</span>
                                        </a>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-[#E5E9F0] space-y-2.5">
                                    <p class="text-xs font-bold text-[#111827]">Penjualan</p>
                                    <p class="text-xs text-[#5B6578] leading-relaxed">
                                        <?= $sellerNeedAction > 0
                                            ? 'Ada ' . $sellerNeedAction . ' pesanan masuk yang menunggu serah terima darimu.'
                                            : 'Pantau pesanan masuk dan status pengiriman penjualanmu di satu tempat.' ?>
                                    </p>
                                    <a href="/pesanan?tab=seller" class="td-btn td-btn-secondary w-full text-xs min-h-[38px]">
                                        Kelola Penjualan Saya
                                    </a>
                                </div>
                            </div>

                            <!-- Tab Update Notifikasi -->
                            <div data-tab-panel="nupd" class="hidden max-h-96 overflow-y-auto divide-y divide-[#E5E9F0]">
                                <?php if (empty($txItems)): ?>
                                    <p class="p-6 text-center text-xs text-[#5B6578]">Belum ada notifikasi transaksi terbaru.</p>
                                <?php else: ?>
                                    <?php foreach ($txItems as $it): ?>
                                        <a href="<?= e((string) ($it['link_url'] ?: '/pesanan')) ?>" class="block px-4 py-3 hover:bg-[#F4F6F9] transition-colors space-y-0.5 <?= empty($it['is_read']) ? 'bg-[#E8F8F0]' : '' ?>">
                                            <p class="text-xs font-bold text-[#111827] leading-snug"><?= e((string) $it['title']) ?></p>
                                            <p class="text-[11px] text-[#5B6578] line-clamp-2"><?= e((string) $it['body']) ?></p>
                                            <p class="text-[10px] text-[#5B6578] pt-0.5"><?= e(Formatter::datetime((string) $it['created_at'])) ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="px-4 py-2.5 border-t border-[#E5E9F0] bg-[#FAFBFD] flex items-center justify-between text-xs">
                                <button
                                    type="button"
                                    data-mark-read="transaction"
                                    data-csrf="<?= e($csrfTok) ?>"
                                    class="font-semibold text-[#00B65E]"
                                >
                                    Tandai semua dibaca
                                </button>
                                <a href="/pesanan" class="font-semibold text-[#00B65E]">Lihat selengkapnya</a>
                            </div>
                        </div>
                    </div>

                    <!-- Ikon Inbox Chat Baru -->
                    <div class="relative" data-nav-dropdown>
                        <button
                            type="button"
                            data-nav-dropdown-toggle
                            aria-expanded="false"
                            aria-label="Inbox chat"
                            title="Inbox Chat"
                            class="relative w-10 h-10 rounded-[10px] hover:bg-[#F4F6F9] text-[#14213D] flex items-center justify-center transition-colors"
                        >
                            <?= td_icon('mail', 'w-5 h-5') ?>
                            <?php if ($unreadChat > 0): ?>
                                <span data-nav-badge="chat" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#DC2626] text-white text-[10px] font-bold flex items-center justify-center leading-none">
                                    <?= $unreadChat > 99 ? '99+' : $unreadChat ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <div data-nav-dropdown-menu class="hidden absolute right-0 mt-2 w-[340px] max-w-[92vw] td-card shadow-modal z-50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-[#E5E9F0] flex items-center justify-between">
                                <p class="text-sm font-bold text-[#111827]">Inbox Chat</p>
                                <a href="/pesan-tanya" class="text-xs font-semibold text-[#00B65E]">Chat Tanya</a>
                            </div>

                            <div class="max-h-96 overflow-y-auto divide-y divide-[#E5E9F0]">
                                <?php if (empty($chatItems)): ?>
                                    <p class="p-6 text-center text-xs text-[#5B6578]">Belum ada pesan chat baru.</p>
                                <?php else: ?>
                                    <?php foreach ($chatItems as $ci): ?>
                                        <a href="<?= e((string) ($ci['link_url'] ?: '/pesan-tanya')) ?>" class="block px-4 py-3 hover:bg-[#F4F6F9] transition-colors space-y-0.5 <?= empty($ci['is_read']) ? 'bg-[#E8F8F0]' : '' ?>">
                                            <p class="text-xs font-bold text-[#111827] truncate"><?= e((string) $ci['title']) ?></p>
                                            <p class="text-[11px] text-[#5B6578] line-clamp-2"><?= e((string) $ci['body']) ?></p>
                                            <p class="text-[10px] text-[#5B6578] pt-0.5"><?= e(Formatter::datetime((string) $ci['created_at'])) ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="px-4 py-2.5 border-t border-[#E5E9F0] bg-[#FAFBFD] flex items-center justify-between text-xs">
                                <button
                                    type="button"
                                    data-mark-read="chat"
                                    data-csrf="<?= e($csrfTok) ?>"
                                    class="font-semibold text-[#00B65E]"
                                >
                                    Tandai dibaca
                                </button>
                                <a href="/pesanan" class="font-semibold text-[#00B65E]">Chat Pesanan</a>
                            </div>
                        </div>
                    </div>

                    <span class="h-6 w-px bg-[#E3E7EE] mx-1" aria-hidden="true"></span>

                    <div class="relative">
                        <?php
                        $shortName = trim((string) ($currentUser['name'] ?? copy_text('nav.account')));
                        $firstName = preg_split('/\s+/', $shortName)[0] ?? $shortName;
                        ?>
                        <button
                            type="button"
                            data-profile-toggle
                            aria-expanded="false"
                            aria-controls="profile-dropdown"
                            title="<?= e($shortName) ?>"
                            aria-label="<?= e($shortName) ?>"
                            class="inline-flex items-center gap-2 px-1.5 py-1 min-h-[40px] rounded-full hover:bg-[#F4F6F9] transition-colors duration-150"
                        >
                            <?= App\Core\Avatar::render($currentUser, 'w-8 h-8') ?>
                            <span class="hidden sm:inline text-sm font-medium text-[#111827] max-w-[110px] truncate">
                                <?= e($firstName) ?>
                            </span>
                        </button>

                        <div id="profile-dropdown" data-profile-menu class="hidden absolute right-0 mt-2 w-72 td-card shadow-modal z-50 overflow-hidden">
                            <div class="p-4 border-b border-[#E5E9F0] bg-[#FAFBFD] space-y-2">
                                <div class="flex items-center gap-2.5">
                                    <?= App\Core\Avatar::render($currentUser, 'w-9 h-9') ?>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[#111827] truncate"><?= e((string) ($currentUser['name'] ?? '')) ?></p>
                                        <p class="text-xs text-[#5B6578] truncate"><?= e((string) ($currentUser['email'] ?? '')) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between pt-1 text-xs">
                                    <span class="td-badge <?= ($currentUser['kyc_status'] ?? '') === 'verified' ? 'bg-[#E8F8F0] text-[#008A45]' : 'bg-[#F1F5F9] text-[#5B6578]' ?>">
                                        <?= e(copy_text('auth.kyc_labels.' . (string) ($currentUser['kyc_status'] ?? 'none'))) ?>
                                    </span>
                                    <span class="font-bold text-[#00B65E]"><?= e(Formatter::rupiah($walletBal)) ?></span>
                                </div>
                            </div>

                            <div class="p-1.5 text-sm">
                                <a href="/akun" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('user', 'w-4 h-4') ?></span>
                                    <span><?= e(copy_text('nav.account')) ?></span>
                                </a>
                                <a href="/pesanan" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('clock', 'w-4 h-4') ?></span>
                                    <span><?= e(copy_text('order.list_title')) ?></span>
                                </a>
                                <a href="/dompet" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('wallet', 'w-4 h-4') ?></span>
                                    <span><?= e(copy_text('wallet.title')) ?></span>
                                </a>
                                <a href="/akun/rekening" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('building', 'w-4 h-4') ?></span>
                                    <span>Rekening Bank &amp; E-Wallet</span>
                                </a>
                                <a href="/jual" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('gamepad', 'w-4 h-4') ?></span>
                                    <span><?= e(copy_text('listing.my_listings_title')) ?></span>
                                </a>
                                <a href="/jual/baru" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#00B65E]"><?= td_icon('tag', 'w-4 h-4') ?></span>
                                    <span class="font-semibold"><?= e(copy_text('listing.action_new')) ?></span>
                                </a>
                                <a href="/akun/kyc" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('shield', 'w-4 h-4') ?></span>
                                    <span><?= e(copy_text('kyc.page_title')) ?></span>
                                </a>
                                <a href="/akun/keamanan" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-[#111827] hover:bg-[#F4F6F9]">
                                    <span class="text-[#5B6578]"><?= td_icon('lock', 'w-4 h-4') ?></span>
                                    <span>Keamanan &amp; 2FA</span>
                                </a>
                                <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                                    <a href="/admin" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] font-semibold text-[#00B65E] hover:bg-[#E8F8F0]">
                                        <span><?= td_icon('lock', 'w-4 h-4') ?></span>
                                        <span><?= e(copy_text('admin.dashboard_title')) ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="p-1.5 border-t border-[#E5E9F0]">
                                <form action="/keluar" method="post">
                                    <?= App\Core\Csrf::field() ?>
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-sm font-medium text-[#DC2626] hover:bg-[#FEF2F2]">
                                        <?= td_icon('x', 'w-4 h-4') ?>
                                        <span><?= e(copy_text('nav.logout')) ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/jual/baru" class="px-3 py-1.5 rounded-[8px] hover:bg-[#F7F8FA] flex flex-col items-center text-[11px] font-medium text-[#5B6578] hover:text-[#14213D]">
                        <?= td_icon('tag', 'w-4 h-4 mb-0.5 text-[#00B65E]') ?>
                        <span><?= e(copy_text('nav.sell')) ?></span>
                    </a>
                    <a href="/masuk" class="td-btn td-btn-secondary min-h-[40px] px-4">
                        <?= e(copy_text('nav.login')) ?>
                    </a>
                    <a href="/daftar" class="td-btn td-btn-emerald min-h-[40px] px-4">
                        <?= e(copy_text('nav.register')) ?>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Aksi Kanan Mobile (< 1024px): Inbox + Lonceng (atau Masuk + Menu untuk tamu) -->
            <div class="flex lg:hidden items-center gap-1 shrink-0">
                <?php if (is_array($currentUser)): ?>
                    <a
                        href="/pesan-tanya"
                        aria-label="Inbox chat"
                        class="relative w-10 h-10 rounded-[10px] hover:bg-[#F4F6F9] text-[#14213D] flex items-center justify-center transition-colors"
                    >
                        <?= td_icon('mail', 'w-5 h-5') ?>
                        <?php if ($unreadChat > 0): ?>
                            <span data-nav-badge="chat" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#DC2626] text-white text-[10px] font-bold flex items-center justify-center leading-none">
                                <?= $unreadChat > 99 ? '99+' : $unreadChat ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <div class="relative" data-nav-dropdown>
                        <button
                            type="button"
                            data-nav-dropdown-toggle
                            aria-expanded="false"
                            aria-label="Notifikasi transaksi"
                            class="relative w-10 h-10 rounded-[10px] hover:bg-[#F4F6F9] text-[#14213D] flex items-center justify-center transition-colors"
                        >
                            <?= td_icon('bell', 'w-5 h-5') ?>
                            <?php if ($unreadTx > 0): ?>
                                <span data-nav-badge="transaction" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#DC2626] text-white text-[10px] font-bold flex items-center justify-center leading-none">
                                    <?= $unreadTx > 99 ? '99+' : $unreadTx ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <div data-nav-dropdown-menu class="hidden absolute right-0 mt-2 w-[320px] max-w-[calc(100vw-2rem)] td-card shadow-modal z-50 overflow-hidden" data-tabs>
                            <div class="px-4 py-3 border-b border-[#E5E9F0] flex items-center justify-between">
                                <p class="text-sm font-bold text-[#111827]">Notifikasi</p>
                                <a href="/pesanan" class="text-xs font-semibold text-[#00B65E]">Pesanan</a>
                            </div>

                            <div role="tablist" class="grid grid-cols-2 border-b border-[#E5E9F0] text-xs font-bold">
                                <button type="button" role="tab" aria-selected="true" data-tab-target="m-ntx" class="py-2 text-center bg-[#0B3B5C] text-white transition-colors">
                                    Transaksi
                                </button>
                                <button type="button" role="tab" aria-selected="false" data-tab-target="m-nupd" class="py-2 text-center bg-transparent text-[#5B6578] transition-colors">
                                    Update<?= $unreadTx > 0 ? ' (' . $unreadTx . ')' : '' ?>
                                </button>
                            </div>

                            <div data-tab-panel="m-ntx" class="p-3.5 space-y-3 max-h-80 overflow-y-auto">
                                <div class="grid grid-cols-4 gap-1.5 text-center">
                                    <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] space-y-0.5">
                                        <span class="block text-sm font-extrabold text-[#D97706]"><?= (int) ($bCnt['dibuat'] ?? 0) ?></span>
                                        <span class="block text-[10px] leading-tight text-[#5B6578]">Bayar</span>
                                    </a>
                                    <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] space-y-0.5">
                                        <span class="block text-sm font-extrabold text-[#0B3B5C]"><?= (int) ($bCnt['dibayar'] ?? 0) ?></span>
                                        <span class="block text-[10px] leading-tight text-[#5B6578]">Proses</span>
                                    </a>
                                    <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] space-y-0.5">
                                        <span class="block text-sm font-extrabold text-[#00B65E]"><?= (int) ($bCnt['barang_dikirim'] ?? 0) ?></span>
                                        <span class="block text-[10px] leading-tight text-[#5B6578]">Dikirim</span>
                                    </a>
                                    <a href="/pesanan?tab=buyer" class="p-2 rounded-[10px] bg-[#F4F6F9] space-y-0.5">
                                        <span class="block text-sm font-extrabold text-[#DC2626]"><?= (int) ($bCnt['sengketa'] ?? 0) ?></span>
                                        <span class="block text-[10px] leading-tight text-[#5B6578]">Sengketa</span>
                                    </a>
                                </div>
                                <a href="/pesanan?tab=seller" class="td-btn td-btn-secondary w-full text-xs min-h-[38px]">
                                    Kelola Penjualan<?= $sellerNeedAction > 0 ? ' (' . $sellerNeedAction . ')' : '' ?>
                                </a>
                            </div>

                            <div data-tab-panel="m-nupd" class="hidden max-h-80 overflow-y-auto divide-y divide-[#E5E9F0]">
                                <?php if (empty($txItems)): ?>
                                    <p class="p-5 text-center text-xs text-[#5B6578]">Belum ada notifikasi transaksi terbaru.</p>
                                <?php else: ?>
                                    <?php foreach ($txItems as $it): ?>
                                        <a href="<?= e((string) ($it['link_url'] ?: '/pesanan')) ?>" class="block px-3.5 py-2.5 hover:bg-[#F4F6F9] space-y-0.5 <?= empty($it['is_read']) ? 'bg-[#E8F8F0]' : '' ?>">
                                            <p class="text-xs font-bold text-[#111827] leading-snug"><?= e((string) $it['title']) ?></p>
                                            <p class="text-[11px] text-[#5B6578] line-clamp-2"><?= e((string) $it['body']) ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <div class="px-3.5 py-2 border-t border-[#E5E9F0] bg-[#FAFBFD] flex items-center justify-between text-xs">
                                <button type="button" data-mark-read="transaction" data-csrf="<?= e($csrfTok) ?>" class="font-semibold text-[#00B65E]">
                                    Tandai dibaca
                                </button>
                                <a href="/pesanan" class="font-semibold text-[#00B65E]">Lihat semua</a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/masuk" class="td-btn td-btn-emerald min-h-[38px] px-3 text-xs rounded-[10px]">
                        <?= e(copy_text('nav.login')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="hidden lg:block border-t border-[#EEF1F6] bg-[#FAFBFD]">
        <div class="td-container">
            <nav aria-label="Kategori cepat" class="flex items-center gap-1 overflow-x-auto td-no-scrollbar py-1.5">
                <?php foreach ($quickStrip as [$href, $icon, $label]): ?>
                    <?php $active = ($currentPath ?? '/') === $href; ?>
                    <a
                        href="<?= e($href) ?>"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] text-xs font-semibold whitespace-nowrap transition-colors duration-150 <?= $active ? 'bg-[#E8F8F0] text-[#008A45]' : 'text-[#5B6578] hover:text-[#14213D] hover:bg-white' ?>"
                    >
                        <?= td_icon($icon, 'w-3.5 h-3.5') ?>
                        <span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>

    <?php
    // Pengelompokan dinamis 60+ game & akun digital untuk Desktop Hover Mega Menu (>= 1024px)
    $socialSlugs = ['instagram', 'facebook', 'tiktok', 'gmail'];
    $arSlugs = ['ingress', 'pokemon-go'];
    $megaBuckets = [
        'populer' => ['label' => 'Populer & Pilihan', 'icon' => 'star', 'items' => array_slice($navbarGames, 0, 16)],
        'ai_saas' => ['label' => 'AI Tools & SaaS', 'icon' => 'star', 'items' => []],
        'medsos' => ['label' => 'Akun Medsos, Email & Streaming', 'icon' => 'globe', 'items' => []],
        'ragnarok' => ['label' => 'Ragnarok Series (PC & Mobile)', 'icon' => 'gamepad', 'items' => []],
        'moba' => ['label' => 'MOBA & Strategi', 'icon' => 'layers', 'items' => []],
        'fps' => ['label' => 'FPS & Battle Royale', 'icon' => 'shield', 'items' => []],
        'rpg' => ['label' => 'RPG & MMORPG', 'icon' => 'gamepad', 'items' => []],
        'sandbox' => ['label' => 'Sandbox & Kasual', 'icon' => 'tag', 'items' => []],
        'ar_ingress' => ['label' => 'AR & Ingress Drop', 'icon' => 'map-pin', 'items' => []],
        'pc_console' => ['label' => 'Game PC & Console', 'icon' => 'monitor', 'items' => []],
        'lainnya' => ['label' => 'Kategori Lainnya', 'icon' => 'menu', 'items' => []],
    ];

    foreach ($navbarGames as $ng) {
        $slug = strtolower((string) ($ng['slug'] ?? ''));
        $genre = strtolower((string) ($ng['genre'] ?? ''));
        $plats = is_array($ng['platforms'] ?? null) ? $ng['platforms'] : [];
        $matchedGenre = false;

        $isAiSaas = ($genre === 'ai_saas');
        $isDigitalAcc = ($genre === 'akun_digital') || in_array($slug, $socialSlugs, true);
        if (str_contains($slug, 'ragnarok')) {
            $megaBuckets['ragnarok']['items'][] = $ng;
        }
        if ($isAiSaas) {
            $megaBuckets['ai_saas']['items'][] = $ng;
            $matchedGenre = true;
        }
        if ($isDigitalAcc) {
            $megaBuckets['medsos']['items'][] = $ng;
            $matchedGenre = true;
        }
        if (in_array($slug, $arSlugs, true) || str_contains($genre, 'ar') || str_contains($genre, 'lokasi')) {
            $megaBuckets['ar_ingress']['items'][] = $ng;
            $matchedGenre = true;
        }
        if (str_contains($genre, 'moba') || str_contains($genre, 'strategi') || str_contains($genre, 'strategy')) {
            $megaBuckets['moba']['items'][] = $ng;
            $matchedGenre = true;
        }
        if (str_contains($genre, 'fps') || str_contains($genre, 'battle') || str_contains($genre, 'shooter')) {
            $megaBuckets['fps']['items'][] = $ng;
            $matchedGenre = true;
        }
        if (str_contains($genre, 'rpg') || str_contains($genre, 'mmo') || str_contains($genre, 'action')) {
            $megaBuckets['rpg']['items'][] = $ng;
            $matchedGenre = true;
        }
        if (str_contains($genre, 'sandbox') || str_contains($genre, 'kasual') || str_contains($genre, 'casual') || str_contains($genre, 'simulasi') || str_contains($genre, 'sport')) {
            $megaBuckets['sandbox']['items'][] = $ng;
            $matchedGenre = true;
        }
        if (!$isAiSaas && !$isDigitalAcc && (in_array('pc', $plats, true) || in_array('console', $plats, true))) {
            $megaBuckets['pc_console']['items'][] = $ng;
        }
        if (!$matchedGenre) {
            $megaBuckets['lainnya']['items'][] = $ng;
        }
    }

    $megaCategories = array_filter($megaBuckets, static fn (array $b): bool => !empty($b['items']));
    $ingressCities = App\Controllers\ProgrammaticSeoController::INGRESS_CITIES;
    ?>

    <!-- Desktop Hover Mega Menu (>= 1024px saja, 100% tersembunyi di mobile) -->
    <div data-catalog-backdrop class="td-mega-backdrop hidden" aria-hidden="true"></div>
    <div id="catalog-dropdown" data-catalog-menu class="td-mega-menu hidden" role="region" aria-label="Mega menu katalog game">
        <div class="td-mega-top">
            <div class="td-container flex items-center justify-between gap-4">
                <div class="flex items-center gap-1 overflow-x-auto td-no-scrollbar">
                    <a href="/jelajah" class="td-mega-top-link is-highlight">Semua Listing</a>
                    <a href="/jelajah?type=item" class="td-mega-top-link">Item In-Game</a>
                    <a href="/jelajah?type=koin" class="td-mega-top-link">Koin / Mata Uang</a>
                    <a href="/jelajah?type=akun" class="td-mega-top-link">Akun Game</a>
                    <a href="/jelajah?game=ingress" class="td-mega-top-link">Ingress Drop</a>
                    <a href="/katalog?genre=ai_saas" class="td-mega-top-link">AI Tools &amp; SaaS</a>
                    <a href="/katalog?genre=akun_digital" class="td-mega-top-link">Akun Medsos &amp; Email</a>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <input
                        type="search"
                        data-mega-search
                        placeholder="Cari cepat game..."
                        aria-label="Cari cepat game di katalog"
                        class="td-mega-search"
                    >
                    <a href="/katalog" class="text-xs font-bold text-[#00B65E] whitespace-nowrap inline-flex items-center gap-1 shrink-0">
                        <span><?= e(copy_text('catalog.view_all_count', ['count' => (string) count($navbarGames)])) ?></span>
                        <?= td_icon('arrow-right', 'w-3.5 h-3.5') ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="td-container">
            <div class="td-mega-body">
                <aside class="td-mega-sidebar" aria-label="Kategori katalog">
                    <?php $firstCat = true; ?>
                    <?php foreach ($megaCategories as $catKey => $catData): ?>
                        <button
                            type="button"
                            data-mega-cat="<?= e($catKey) ?>"
                            aria-selected="<?= $firstCat ? 'true' : 'false' ?>"
                            class="td-mega-cat-btn <?= $firstCat ? 'is-active' : '' ?>"
                        >
                            <span><?= e($catData['label']) ?></span>
                            <span class="text-[11px] opacity-60"><?= count($catData['items']) ?></span>
                        </button>
                        <?php $firstCat = false; ?>
                    <?php endforeach; ?>
                </aside>

                <div class="td-mega-content">
                    <?php $firstPane = true; ?>
                    <?php foreach ($megaCategories as $catKey => $catData): ?>
                        <div data-mega-pane="<?= e($catKey) ?>" class="td-mega-pane <?= $firstPane ? '' : 'hidden' ?>">
                            <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-[#E5E9F0]">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-[8px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                                        <?= td_icon($catData['icon'], 'w-4 h-4') ?>
                                    </span>
                                    <h3 class="text-base font-bold text-[#111827]"><?= e($catData['label']) ?></h3>
                                </div>
                                <a href="/katalog" class="text-xs font-semibold text-[#00B65E]">Lihat Katalog Lengkap</a>
                            </div>

                            <div class="td-mega-grid">
                                <?php foreach ($catData['items'] as $ng): ?>
                                    <?php $lCount = (int) ($ng['active_listing_count'] ?? 0); ?>
                                    <a href="/game/<?= e((string) $ng['slug']) ?>" data-mega-game-item data-game-name="<?= e(strtolower((string) $ng['name'])) ?>" class="td-mega-item">
                                        <?php if (!empty($ng['icon_path'])): ?>
                                            <img <?= App\Core\Asset::imgAttrs((string) $ng['icon_path']) ?> alt="" width="30" height="30" loading="lazy" decoding="async" class="w-7 h-7 aspect-square object-cover rounded-[7px] shrink-0">
                                        <?php else: ?>
                                            <span class="w-7 h-7 rounded-[7px] bg-[#EAF2F7] text-[#0B3B5C] flex items-center justify-center shrink-0">
                                                <?= td_icon('gamepad', 'w-4 h-4') ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-xs font-semibold text-[#111827] truncate"><?= e((string) $ng['name']) ?></span>
                                            <?php if ($lCount > 0): ?>
                                                <span class="block text-[10px] font-semibold text-[#00B65E]"><?= $lCount ?> listing</span>
                                            <?php endif; ?>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <?php if ($catKey === 'ar_ingress' && !empty($ingressCities)): ?>
                                <div class="mt-5 pt-4 border-t border-[#E5E9F0] space-y-2.5">
                                    <p class="text-xs font-bold text-[#111827]">Kota Drop Ingress Populer</p>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($ingressCities as $citySlug => $cityName): ?>
                                            <a href="/game/ingress/kota/<?= e((string) $citySlug) ?>" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#F4F6F9] hover:bg-[#E8F8F0] hover:text-[#008A45] text-[#14213D] transition-colors">
                                                <?= e((string) $cityName) ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php $firstPane = false; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</header>
