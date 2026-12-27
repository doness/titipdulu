<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$method = (string) $listing['delivery_method'];
$needsGameId = in_array($method, ['auction_house', 'mail', 'in_game_trade', 'guild_bank', 'gift'], true);
$checkoutQty = max(1, (int) ($quantity ?? 1));
$checkoutUnit = (string) ($listing['unit_label'] ?? (((string) ($listing['type'] ?? 'item')) === 'akun' ? 'Akun' : 'pcs'));
$checkoutServer = trim((string) ($listing['server_name'] ?? ''));
?>

<section class="td-container py-10 sm:py-14 max-w-4xl space-y-6">
    <div class="space-y-1.5">
        <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('order.checkout_title')) ?></h1>
        <p class="text-sm text-[#5B6578]"><?= e(copy_text('order.checkout_sub')) ?></p>
    </div>

    <?php App\Core\View::partial('trust_banner'); ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form action="/checkout/<?= (int) $listing['id'] ?>" method="post" class="lg:col-span-7 td-card p-6 space-y-5">
            <?= App\Core\Csrf::field() ?>
            <input type="hidden" name="quantity" value="<?= $checkoutQty ?>">

            <div class="pb-4 border-b border-[#E3E7EE] space-y-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $listing['game_name']) ?></span>
                    <?php if ($checkoutServer !== ''): ?>
                        <span class="td-badge bg-[#E8F8F0] text-[#008A45]">Server: <?= e($checkoutServer) ?></span>
                    <?php endif; ?>
                </div>
                <h2 class="text-lg font-bold text-[#14213D] pt-1"><?= e((string) $listing['title']) ?></h2>
                <p class="text-xs text-[#5B6578]">
                    <?= e(copy_text('listing.detail_delivery')) ?>:
                    <strong class="text-[#14213D]"><?= e(copy_text('listing.delivery_labels.' . $method)) ?></strong>
                </p>
                <?php if (((string) ($listing['type'] ?? 'item')) !== 'akun' || $checkoutQty > 1 || ((int) ($listing['stock'] ?? 1)) > 1): ?>
                    <p class="text-xs text-[#5B6578]">
                        Jumlah beli:
                        <strong class="text-[#14213D]"><?= $checkoutQty ?> <?= e($checkoutUnit) ?></strong>
                        (<?= e(Formatter::rupiah((int) $listing['price'])) ?> / <?= e($checkoutUnit) ?>)
                        &middot;
                        <a href="/listing/<?= (int) $listing['id'] ?>" class="text-[#00B65E] font-semibold hover:underline">Ubah jumlah</a>
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($needsGameId): ?>
                <div>
                    <label for="buyer-game-id" class="td-label"><?= e(copy_text('order.checkout_game_id_label')) ?> <span class="text-[#DC2626]">*</span></label>
                    <input
                        id="buyer-game-id"
                        type="text"
                        name="buyer_game_identity"
                        value="<?= e(old_input('buyer_game_identity')) ?>"
                        placeholder="<?= e(copy_text('order.checkout_game_id_placeholder')) ?>"
                        required
                        class="td-input"
                    >
                </div>
                <?php if ($method === 'auction_house'): ?>
                    <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 text-xs sm:text-sm text-[#1E40AF] leading-relaxed">
                        <strong>Panduan Auction House (AH):</strong> Setelah pembayaran lunas, pasang item di Auction House/Exchange sesuai instruksi penjual lalu kirim tangkapan layar item beserta harga pasang di chat pesanan. Pastikan kesepakatan pajak AH (tax) sudah jelas di deskripsi atau chat.
                    </div>
                <?php elseif ($method === 'guild_bank'): ?>
                    <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 text-xs sm:text-sm text-[#1E40AF] leading-relaxed">
                        <strong>Panduan Guild Bank:</strong> Setelah bayar, ikuti arahan penjual di chat pesanan untuk bergabung ke guild tujuan dan menerima akses pengambilan koin atau item dari Guild Bank.
                    </div>
                <?php elseif ($method === 'mail'): ?>
                    <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 text-xs sm:text-sm text-[#1E40AF] leading-relaxed">
                        <strong>Panduan Mail In-Game:</strong> Pastikan Nama Karakter (IGN) dan Server di atas tertulis persis tanpa salah ketik agar koin atau item tidak salah kirim.
                    </div>
                <?php elseif ($method === 'in_game_trade'): ?>
                    <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 text-xs sm:text-sm text-[#1E40AF] leading-relaxed">
                        <strong>Panduan Face-to-Face (F2F):</strong> Setelah bayar, sepakati titik lokasi map/server/channel dan jam pertemuan karakter di dalam game lewat chat pesanan.
                    </div>
                <?php endif; ?>
            <?php elseif ($method === 'drop_at_location'): ?>
                <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 text-sm text-[#1E40AF]">
                    <?= e(copy_text('order.checkout_ingress_note')) ?>
                </div>
            <?php elseif ($method === 'account_credentials'): ?>
                <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 text-sm text-[#1E40AF]">
                    <?= e(copy_text('order.checkout_account_note')) ?>
                </div>
            <?php endif; ?>

            <div class="rounded-[10px] border border-[#BFDBFE] bg-[#EFF6FF] p-4 space-y-1">
                <div class="flex items-center gap-2 text-[#1E40AF] text-xs font-bold">
                    <?= td_icon('shield', 'w-4 h-4') ?>
                    <span>Wajib Rekam Layar (Unboxing Digital) Sebelum &amp; Sesudah Transaksi</span>
                </div>
                <p class="text-xs text-[#1E40AF] leading-relaxed">
                    Siapkan perekam layar sebelum membuka kredensial akun atau menerima serah terima item di dalam game. Rekam utuh tanpa potongan sampai pengecekan selesai agar bukti kuat bila terjadi sengketa.
                </p>
            </div>

            <div class="rounded-[10px] border border-[#FCD34D] bg-[#FFFBEB] p-4 space-y-1">
                <div class="flex items-center gap-2 text-[#B45309] text-xs font-bold">
                    <?= td_icon('alert', 'w-4 h-4') ?>
                    <span><?= e(copy_text('browse.risk_label')) ?></span>
                </div>
                <p class="text-xs text-[#78350F] leading-relaxed"><?= e((string) $listing['game_risk_note']) ?></p>
            </div>

            <button type="submit" class="td-btn td-btn-accent w-full text-base">
                <?= e(copy_text('order.checkout_submit')) ?> (<?= e(Formatter::rupiah((int) $breakdown['buyer_total_amount'])) ?>)
            </button>
        </form>

        <aside class="lg:col-span-5 td-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('order.checkout_summary')) ?></h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-[#5B6578]"><?= e(copy_text('order.checkout_item_price')) ?></dt>
                    <dd class="font-medium text-[#14213D]"><?= e(Formatter::rupiah((int) $breakdown['item_amount'])) ?></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-[#5B6578]"><?= e(copy_text('order.checkout_platform_fee')) ?></dt>
                    <dd class="font-medium text-[#14213D]">
                        <?= e(Formatter::rupiah((int) ($breakdown['buyer_fee_amount'] ?? 0))) ?>
                    </dd>
                </div>
                <div class="pt-3 border-t border-[#E3E7EE] flex items-center justify-between text-base font-bold">
                    <dt class="text-[#14213D]"><?= e(copy_text('order.checkout_total')) ?></dt>
                    <dd class="text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $breakdown['buyer_total_amount'])) ?></dd>
                </div>
            </dl>
            <?php if ((int) ($breakdown['seller_fee_amount'] ?? 0) > 0): ?>
                <p class="text-xs text-[#5B6578]">
                    <?= e(copy_text('order.checkout_seller_fee_note', ['fee' => Formatter::rupiah((int) $breakdown['seller_fee_amount'])])) ?>
                </p>
            <?php endif; ?>
        </aside>
    </div>
</section>
