<?php
declare(strict_types=1);

use App\Core\Formatter;

$chatType = (string) ($chatType ?? 'order');
$threads = is_array($threads ?? null) ? $threads : [];
$selectedOrder = is_array($selectedOrder ?? null) ? $selectedOrder : null;
$selectedInquiry = is_array($selectedInquiry ?? null) ? $selectedInquiry : null;
$messages = is_array($messages ?? null) ? $messages : [];
$filter = (string) ($filter ?? 'all');
$q = (string) ($q ?? '');
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/chat-pesanan',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Pantau &amp; Transcript Chat</h1>
                    <p class="text-sm text-[#5B6578]">Lacak percakapan chat pesanan dan chat tanya penjual (pra-order), pantau percobaan tukar kontak WA/Telegram, dan unduh transcript bukti.</p>
                </div>
                <form action="/admin/chat-pesanan/purge" method="post" data-confirm="Hapus permanen semua chat pesanan, chat tanya penjual, & lampiran yang berumur lebih dari 14 hari (kecuali sengketa aktif)?" class="shrink-0">
                    <?= App\Core\Csrf::field() ?>
                    <button type="submit" class="td-btn td-btn-secondary text-xs min-h-[38px]">
                        Bersihkan Chat &gt; 14 Hari
                    </button>
                </form>
            </div>

            <!-- 2 Tab Utama: Chat Pesanan vs Chat Tanya Penjual -->
            <div class="flex flex-wrap gap-2">
                <a
                    href="/admin/chat-pesanan?type=order"
                    class="px-4 py-2.5 rounded-[10px] text-xs sm:text-sm font-semibold border transition-colors <?= $chatType === 'order' ? 'bg-[#0B3B5C] text-white border-[#0B3B5C]' : 'bg-white text-[#14213D] border-[#E3E7EE] hover:bg-[#F0F3F8]' ?>"
                >
                    Chat Pesanan
                </a>
                <a
                    href="/admin/chat-pesanan?type=inquiry"
                    class="px-4 py-2.5 rounded-[10px] text-xs sm:text-sm font-semibold border transition-colors <?= $chatType === 'inquiry' ? 'bg-[#0B3B5C] text-white border-[#0B3B5C]' : 'bg-white text-[#14213D] border-[#E3E7EE] hover:bg-[#F0F3F8]' ?>"
                >
                    Chat Tanya Penjual (Pra-Order)
                </a>
            </div>

            <div class="rounded-[12px] border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-3 text-xs text-[#1E40AF]">
                <strong>Kebijakan Retensi Otomatis 14 Hari:</strong> Seluruh pesan chat pesanan, chat tanya penjual, dan lampirannya otomatis dihapus permanen pada <strong>hari ke-15</strong> melalui cron harian. Pesanan berstatus <strong>sengketa</strong> aktif dikecualikan sampai selesai diputuskan.
            </div>

            <!-- Filter & Pencarian -->
            <form action="/admin/chat-pesanan" method="get" class="td-card p-4 flex flex-col sm:flex-row gap-3">
                <input type="hidden" name="type" value="<?= e($chatType) ?>">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= $chatType === 'inquiry' ? 'Cari judul listing, nama calon pembeli/penjual, atau isi chat...' : 'Cari kode pesanan, nama pembeli/penjual, atau isi chat...' ?>" class="td-input flex-1">
                <select name="filter" class="td-input sm:w-48">
                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Semua Percakapan</option>
                    <option value="censored" <?= $filter === 'censored' ? 'selected' : '' ?>>Terdeteksi Sensor Kontak</option>
                    <?php if ($chatType === 'order'): ?>
                        <option value="dispute" <?= $filter === 'dispute' ? 'selected' : '' ?>>Pesanan Sengketa</option>
                    <?php endif; ?>
                </select>
                <button type="submit" class="td-btn td-btn-primary shrink-0">Filter</button>
            </form>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Daftar Thread -->
                <div class="lg:col-span-4 td-card overflow-hidden">
                    <div class="px-4 py-3 border-b border-[#E5E9F0] bg-[#FAFBFD] flex items-center justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Percakapan (<?= count($threads) ?>)</p>
                    </div>
                    <?php if (empty($threads)): ?>
                        <p class="p-6 text-xs text-center text-[#5B6578]">Belum ada percakapan yang cocok dengan filter.</p>
                    <?php else: ?>
                        <div class="divide-y divide-[#E5E9F0] max-h-[560px] overflow-y-auto">
                            <?php if ($chatType === 'inquiry'): ?>
                                <?php foreach ($threads as $t): ?>
                                    <?php
                                    $lid = (int) $t['listing_id'];
                                    $bid = (int) $t['buyer_id'];
                                    $isSelected = $selectedInquiry !== null
                                        && (int) $selectedInquiry['listing_id'] === $lid
                                        && (int) $selectedInquiry['buyer_id'] === $bid;
                                    $censoredCount = (int) ($t['censored_count'] ?? 0);
                                    ?>
                                    <a
                                        href="/admin/chat-pesanan?type=inquiry&listing=<?= $lid ?>&buyer=<?= $bid ?>&filter=<?= e(rawurlencode($filter)) ?>&q=<?= e(rawurlencode($q)) ?>"
                                        class="block p-3.5 space-y-1.5 transition-colors <?= $isSelected ? 'bg-[#E8F8F0]' : 'hover:bg-[#F4F6F9]' ?>"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono text-xs font-bold text-[#0B3B5C]">Listing #<?= $lid ?></span>
                                            <span class="text-[11px] text-[#5B6578]"><?= (int) $t['message_count'] ?> pesan</span>
                                        </div>
                                        <p class="text-xs font-semibold text-[#111827] truncate"><?= e((string) $t['listing_title']) ?></p>
                                        <p class="text-[11px] text-[#5B6578] truncate">
                                            <?= e((string) $t['buyer_name']) ?> &rarr; <?= e((string) $t['seller_name']) ?>
                                        </p>
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[10px]"><?= e((string) $t['game_name']) ?></span>
                                            <?php if ($censoredCount > 0): ?>
                                                <span class="td-badge bg-[#FEE2E2] text-[#991B1B] text-[10px]">Sensor Kontak (<?= $censoredCount ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($threads as $t): ?>
                                    <?php
                                    $code = (string) $t['order_code'];
                                    $isSelected = $selectedOrder !== null && (string) $selectedOrder['order_code'] === $code;
                                    $censoredCount = (int) ($t['censored_count'] ?? 0);
                                    $attachCount = (int) ($t['attachment_count'] ?? 0);
                                    ?>
                                    <a
                                        href="/admin/chat-pesanan?type=order&order=<?= e(rawurlencode($code)) ?>&filter=<?= e(rawurlencode($filter)) ?>&q=<?= e(rawurlencode($q)) ?>"
                                        class="block p-3.5 space-y-1.5 transition-colors <?= $isSelected ? 'bg-[#E8F8F0]' : 'hover:bg-[#F4F6F9]' ?>"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono text-xs font-bold text-[#0B3B5C]">#<?= e($code) ?></span>
                                            <span class="text-[11px] text-[#5B6578]"><?= (int) $t['message_count'] ?> pesan</span>
                                        </div>
                                        <p class="text-xs font-semibold text-[#111827] truncate"><?= e((string) $t['listing_title']) ?></p>
                                        <p class="text-[11px] text-[#5B6578] truncate">
                                            <?= e((string) $t['buyer_name']) ?> &rarr; <?= e((string) $t['seller_name']) ?>
                                        </p>
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            <?php if ($censoredCount > 0): ?>
                                                <span class="td-badge bg-[#FEE2E2] text-[#991B1B] text-[10px]">Sensor Kontak (<?= $censoredCount ?>)</span>
                                            <?php endif; ?>
                                            <?php if ($attachCount > 0): ?>
                                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[10px]"><?= $attachCount ?> lampiran</span>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Panel Full Transcript -->
                <div class="lg:col-span-8 td-card overflow-hidden">
                    <?php if ($chatType === 'inquiry'): ?>
                        <?php if ($selectedInquiry === null): ?>
                            <div class="p-10 text-center text-sm text-[#5B6578]">
                                Pilih salah satu percakapan tanya penjual di sebelah kiri untuk membaca transcript dan mengunduh bukti.
                            </div>
                        <?php else: ?>
                            <div class="p-4 sm:p-5 border-b border-[#E5E9F0] bg-[#FAFBFD] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="/listing/<?= (int) $selectedInquiry['listing_id'] ?>" class="font-mono text-sm font-bold text-[#0B3B5C]">Listing #<?= (int) $selectedInquiry['listing_id'] ?></a>
                                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $selectedInquiry['game_name']) ?></span>
                                    </div>
                                    <p class="text-sm font-bold text-[#111827] truncate"><?= e((string) $selectedInquiry['listing_title']) ?></p>
                                    <p class="text-xs text-[#5B6578]">
                                        Calon Pembeli: <strong><?= e((string) $selectedInquiry['buyer_name']) ?></strong> ·
                                        Penjual: <strong><?= e((string) $selectedInquiry['seller_name']) ?></strong>
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="/admin/chat-tanya/<?= (int) $selectedInquiry['listing_id'] ?>/<?= (int) $selectedInquiry['buyer_id'] ?>/export?format=txt" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Unduh .TXT</a>
                                    <a href="/admin/chat-tanya/<?= (int) $selectedInquiry['listing_id'] ?>/<?= (int) $selectedInquiry['buyer_id'] ?>/export?format=csv" class="td-btn td-btn-primary text-xs min-h-[36px] px-3">Unduh .CSV</a>
                                </div>
                            </div>

                            <div class="p-4 sm:p-5 space-y-3 max-h-[560px] overflow-y-auto">
                                <?php if (empty($messages)): ?>
                                    <p class="text-sm text-center text-[#5B6578] py-8">Belum ada pesan pada percakapan ini.</p>
                                <?php else: ?>
                                    <?php foreach ($messages as $m): ?>
                                        <?php
                                        $isBuyer = (int) $m['sender_id'] === (int) $selectedInquiry['buyer_id'];
                                        $wasCensored = !empty($m['was_censored']);
                                        ?>
                                        <div class="rounded-[12px] border p-3.5 space-y-2 <?= $wasCensored ? 'border-[#FECACA] bg-[#FEF2F2]' : 'border-[#E5E9F0] bg-[#F4F6F9]' ?>">
                                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                                <div class="flex items-center gap-2">
                                                    <span class="td-badge <?= $isBuyer ? 'bg-[#DBEAFE] text-[#1E40AF]' : 'bg-[#DCFCE7] text-[#166534]' ?>">
                                                        <?= $isBuyer ? 'Calon Pembeli' : 'Penjual' ?>
                                                    </span>
                                                    <span class="font-bold text-[#111827]"><?= e((string) $m['sender_name']) ?></span>
                                                    <?php if ($wasCensored): ?>
                                                        <span class="td-badge bg-[#DC2626] text-white">Kontak Disensor</span>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="text-[#5B6578]"><?= e(Formatter::datetime((string) $m['created_at'])) ?></span>
                                            </div>

                                            <p class="text-sm text-[#14213D] whitespace-pre-line"><?= e((string) $m['body_censored']) ?></p>

                                            <?php if ($wasCensored): ?>
                                                <div class="rounded-[8px] bg-white border border-[#FECACA] px-3 py-2 text-xs text-[#991B1B]">
                                                    <p class="font-bold">Pesan Asli Sebelum Disensor (Khusus Admin):</p>
                                                    <p class="mt-0.5 whitespace-pre-line font-mono"><?= e((string) $m['body_original']) ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($selectedOrder === null): ?>
                        <div class="p-10 text-center text-sm text-[#5B6578]">
                            Pilih salah satu pesanan di sebelah kiri untuk membaca transcript chat dan mengunduh bukti.
                        </div>
                    <?php else: ?>
                        <div class="p-4 sm:p-5 border-b border-[#E5E9F0] bg-[#FAFBFD] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="/pesanan/<?= e((string) $selectedOrder['order_code']) ?>" class="font-mono text-sm font-bold text-[#0B3B5C]">#<?= e((string) $selectedOrder['order_code']) ?></a>
                                    <?php App\Core\View::partial('status_badge', ['status' => (string) $selectedOrder['status']]); ?>
                                </div>
                                <p class="text-sm font-bold text-[#111827] truncate"><?= e((string) ($selectedOrder['listing_title'] ?? '')) ?></p>
                                <p class="text-xs text-[#5B6578]">
                                    Pembeli: <strong><?= e((string) ($selectedOrder['buyer_name'] ?? '')) ?></strong> ·
                                    Penjual: <strong><?= e((string) ($selectedOrder['seller_name'] ?? '')) ?></strong>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="/admin/chat-pesanan/<?= e(rawurlencode((string) $selectedOrder['order_code'])) ?>/export?format=txt" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Unduh .TXT</a>
                                <a href="/admin/chat-pesanan/<?= e(rawurlencode((string) $selectedOrder['order_code'])) ?>/export?format=csv" class="td-btn td-btn-primary text-xs min-h-[36px] px-3">Unduh .CSV</a>
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 space-y-3 max-h-[560px] overflow-y-auto">
                            <?php if (empty($messages)): ?>
                                <p class="text-sm text-center text-[#5B6578] py-8">Belum ada pesan pada pesanan ini.</p>
                            <?php else: ?>
                                <?php foreach ($messages as $m): ?>
                                    <?php
                                    $isBuyer = (int) $m['sender_id'] === (int) $selectedOrder['buyer_id'];
                                    $wasCensored = !empty($m['was_censored']);
                                    ?>
                                    <div class="rounded-[12px] border p-3.5 space-y-2 <?= $wasCensored ? 'border-[#FECACA] bg-[#FEF2F2]' : 'border-[#E5E9F0] bg-[#F4F6F9]' ?>">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div class="flex items-center gap-2">
                                                <span class="td-badge <?= $isBuyer ? 'bg-[#DBEAFE] text-[#1E40AF]' : 'bg-[#DCFCE7] text-[#166534]' ?>">
                                                    <?= $isBuyer ? 'Pembeli' : 'Penjual' ?>
                                                </span>
                                                <span class="font-bold text-[#111827]"><?= e((string) $m['sender_name']) ?></span>
                                                <?php if ($wasCensored): ?>
                                                    <span class="td-badge bg-[#DC2626] text-white">Kontak Disensor</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="text-[#5B6578]"><?= e(Formatter::datetime((string) $m['created_at'])) ?></span>
                                        </div>

                                        <?php if (trim((string) $m['body_censored']) !== ''): ?>
                                            <p class="text-sm text-[#14213D] whitespace-pre-line"><?= e((string) $m['body_censored']) ?></p>
                                        <?php endif; ?>

                                        <?php if ($wasCensored): ?>
                                            <div class="rounded-[8px] bg-white border border-[#FECACA] px-3 py-2 text-xs text-[#991B1B]">
                                                <p class="font-bold">Pesan Asli Sebelum Disensor (Khusus Admin):</p>
                                                <p class="mt-0.5 whitespace-pre-line font-mono"><?= e((string) $m['body_original']) ?></p>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($m['attachment_path'])): ?>
                                            <?php
                                            $admAtt = strtolower((string) $m['attachment_path']);
                                            $admIsDoc = str_ends_with($admAtt, '.txt') || str_ends_with($admAtt, '.xlsx');
                                            ?>
                                            <div class="pt-1">
                                                <?php if ($admIsDoc): ?>
                                                    <a href="/media/chat/<?= (int) $m['id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-[8px] bg-white border border-[#E5E9F0] text-xs font-semibold text-[#0B3B5C]">
                                                        <span>Unduh Lampiran File (<?= str_ends_with($admAtt, '.xlsx') ? '.xlsx' : '.txt' ?>)</span>
                                                    </a>
                                                <?php else: ?>
                                                    <button
                                                        type="button"
                                                        data-lightbox-src="/media/chat/<?= (int) $m['id'] ?>"
                                                        class="inline-block text-left cursor-pointer"
                                                        aria-label="Perbesar lampiran chat"
                                                    >
                                                        <img src="/media/chat/<?= (int) $m['id'] ?>" alt="Lampiran chat" loading="lazy" class="h-40 rounded-[8px] border border-[#E3E7EE] object-cover">
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
