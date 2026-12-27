<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$listingId = (int) $listing['id'];
$messages = is_array($messages ?? null) ? $messages : [];
$sellerThreads = is_array($sellerThreads ?? null) ? $sellerThreads : [];
$isSellerView = !empty($isSellerView);
$targetBuyerId = (int) ($targetBuyerId ?? 0);
$peerName = $isSellerView ? (string) ($targetBuyerName ?? 'Calon Pembeli') : (string) ($listing['seller_name'] ?? 'Penjual');
$peerRole = $isSellerView ? 'Calon Pembeli' : 'Penjual';
$peerInitial = strtoupper(mb_substr(trim($peerName), 0, 1)) ?: 'U';
?>

<section class="td-container py-6 sm:py-10 max-w-4xl space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <a href="/listing/<?= $listingId ?>" class="text-xs font-semibold text-[#5B6578] hover:text-[#0B3B5C]">&larr; Kembali ke detail listing</a>
            <h1 class="text-xl sm:text-2xl font-bold text-[#14213D]">Tanya Penjual</h1>
        </div>
        <?php if (!$isSellerView): ?>
            <a href="/checkout/<?= $listingId ?>" class="td-btn td-btn-emerald text-xs min-h-[40px] shrink-0">
                Beli Sekarang (<?= e(Formatter::rupiah((int) $listing['price'])) ?>)
            </a>
        <?php endif; ?>
    </div>

    <div class="td-card p-4 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <?php if (!empty($listing['game_icon_path'])): ?>
                <img src="<?= e((string) $listing['game_icon_path']) ?>" alt="<?= e((string) $listing['game_name']) ?>" class="w-11 h-11 rounded-[10px] object-cover shrink-0">
            <?php endif; ?>
            <div class="min-w-0">
                <p class="text-xs text-[#5B6578]"><?= e((string) $listing['game_name']) ?></p>
                <p class="text-sm font-bold text-[#111827] truncate"><?= e((string) $listing['title']) ?></p>
            </div>
        </div>
        <p class="text-base font-extrabold text-[#00B65E] shrink-0"><?= e(Formatter::rupiah((int) $listing['price'])) ?></p>
    </div>

    <?php if ($isSellerView && !empty($sellerThreads)): ?>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($sellerThreads as $th): ?>
                <?php $bid = (int) $th['buyer_id']; ?>
                <a
                    href="/listing/<?= $listingId ?>/chat?pembeli=<?= $bid ?>"
                    class="px-3.5 py-2 rounded-full text-xs font-semibold border transition-colors <?= $bid === $targetBuyerId ? 'bg-[#0B3B5C] text-white border-[#0B3B5C]' : 'bg-white text-[#14213D] border-[#E3E7EE]' ?>"
                >
                    <?= e((string) $th['buyer_name']) ?> (<?= (int) $th['msg_count'] ?>)
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="td-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E5E9F0] bg-[#FAFBFD] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-full bg-[#0B3B5C] text-white text-sm font-bold flex items-center justify-center shrink-0">
                    <?= e($peerInitial) ?>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-[#111827] truncate"><?= e($peerName) ?></p>
                    <p class="text-xs text-[#5B6578]"><?= e($peerRole) ?> · Chat sebelum checkout</p>
                </div>
            </div>
            <span class="td-badge bg-[#E8F8F0] text-[#008A45] shrink-0">Sensor Kontak Aktif</span>
        </div>

        <div class="p-4 sm:p-5 bg-[#F4F6F9] space-y-3 h-[360px] overflow-y-auto">
            <?php if (empty($messages)): ?>
                <div class="h-full flex flex-col items-center justify-center text-center gap-2 text-[#5B6578]">
                    <span class="w-10 h-10 rounded-full bg-white border border-[#E5E9F0] flex items-center justify-center">
                        <?= td_icon('message', 'w-5 h-5') ?>
                    </span>
                    <p class="text-xs max-w-xs">Belum ada pesan. Tanyakan stok, detail item, atau jadwal serah terima sebelum checkout.</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <?php $mine = is_array($currentUser) && (int) $msg['sender_id'] === (int) $currentUser['id']; ?>
                    <div class="flex flex-col <?= $mine ? 'items-end' : 'items-start' ?>">
                        <div class="max-w-[82%] rounded-[14px] px-3.5 py-2.5 text-sm space-y-1 shadow-sm <?= $mine ? 'bg-[#00B65E] text-white' : 'bg-white border border-[#E5E9F0] text-[#14213D]' ?>">
                            <?php if (!$mine): ?>
                                <p class="text-[11px] font-bold text-[#0B3B5C]"><?= e((string) $msg['sender_name']) ?></p>
                            <?php endif; ?>
                            <p class="whitespace-pre-line leading-snug"><?= e((string) $msg['body_censored']) ?></p>
                            <p class="text-[10px] text-right <?= $mine ? 'text-white/80' : 'text-[#5B6578]' ?>">
                                <?= e(Formatter::datetime((string) $msg['created_at'])) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($targetBuyerId > 0): ?>
            <form action="/listing/<?= $listingId ?>/chat" method="post" class="p-3 border-t border-[#E5E9F0] bg-white space-y-2">
                <?= App\Core\Csrf::field() ?>
                <input type="hidden" name="buyer_id" value="<?= $targetBuyerId ?>">
                <div class="flex items-center gap-2">
                    <input type="text" name="message" maxlength="1000" required placeholder="Tulis pertanyaan tentang stok, spesifikasi, atau jadwal serah terima..." class="td-input flex-1">
                    <button type="submit" class="td-btn td-btn-emerald px-4 shrink-0">
                        <?= td_icon('send', 'w-4 h-4') ?>
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </div>
                <p class="text-[11px] text-[#5B6578] px-1">
                    Nomor HP, WA, ID Telegram, dan tautan luar otomatis disensor. Gunakan tombol Beli Sekarang agar transaksi dilindungi rekber Titip Dulu.
                </p>
            </form>
        <?php endif; ?>
    </div>
</section>
