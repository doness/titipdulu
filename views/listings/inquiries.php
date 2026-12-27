<?php
declare(strict_types=1);

use App\Core\Formatter;

$threads = is_array($threads ?? null) ? $threads : [];
$userId = (int) ($userId ?? 0);
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/pesan-tanya',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
            <div class="space-y-1.5">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]">Chat Tanya Penjual</h1>
                <p class="text-sm text-[#5B6578]">Seluruh percakapan tanya jawab sebelum checkout, baik pertanyaan yang kamu kirim maupun pertanyaan calon pembeli pada listing milikmu.</p>
            </div>

            <?php if (empty($threads)): ?>
                <?php App\Core\View::partial('empty_state', [
                    'message' => 'Belum ada percakapan tanya jawab.',
                    'ctaHref' => '/jelajah',
                    'ctaLabel' => copy_text('buttons.search_items'),
                ]); ?>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($threads as $t): ?>
                        <?php
                        $isSeller = (int) $t['seller_id'] === $userId;
                        $href = '/listing/' . (int) $t['listing_id'] . '/chat' . ($isSeller ? '?pembeli=' . (int) $t['buyer_id'] : '');
                        $peerLabel = $isSeller ? 'Calon pembeli: ' . (string) $t['buyer_name'] : 'Penjual: ' . (string) $t['seller_name'];
                        ?>
                        <a href="<?= e($href) ?>" class="td-card p-4 sm:p-5 flex items-center justify-between gap-4 hover:shadow-card-hover transition-shadow">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <?php if (!empty($t['game_icon_path'])): ?>
                                    <img src="<?= e((string) $t['game_icon_path']) ?>" alt="<?= e((string) $t['game_name']) ?>" loading="lazy" class="w-11 h-11 rounded-[10px] object-cover shrink-0">
                                <?php endif; ?>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $t['game_name']) ?></span>
                                        <span class="td-badge <?= $isSeller ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#DBEAFE] text-[#1E40AF]' ?>">
                                            <?= $isSeller ? 'Pertanyaan Masuk' : 'Pertanyaan Saya' ?>
                                        </span>
                                    </div>
                                    <p class="font-bold text-sm sm:text-base text-[#111827] truncate"><?= e((string) $t['listing_title']) ?></p>
                                    <p class="text-xs text-[#5B6578]"><?= e($peerLabel) ?> · <?= (int) $t['message_count'] ?> pesan</p>
                                </div>
                            </div>
                            <div class="text-right shrink-0 space-y-1">
                                <p class="text-sm font-bold text-[#00B65E]"><?= e(Formatter::rupiah((int) $t['listing_price'])) ?></p>
                                <p class="text-[11px] text-[#5B6578]"><?= e(Formatter::datetime((string) $t['last_message_at'])) ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
