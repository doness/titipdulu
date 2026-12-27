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
    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.live_chat_title')) ?></h1>


    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <aside class="lg:col-span-4 td-card overflow-hidden">
            <div class="px-4 py-3 border-b border-[#E5E9F0] bg-[#FAFBFD]">
                <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Daftar Percakapan Masuk</p>
            </div>
            <?php if (empty($conversations)): ?>
                <p class="p-6 text-sm text-[#5B6578]">Belum ada live chat masuk dari pengunjung.</p>
            <?php else: ?>
                <div class="divide-y divide-[#E5E9F0] max-h-[560px] overflow-y-auto">
                    <?php foreach ($conversations as $cv): ?>
                        <?php
                        $isSelected = is_array($selected ?? null) && (int) $selected['id'] === (int) $cv['id'];
                        $topicLbl = $topics[(string) $cv['topic']] ?? (string) $cv['topic'];
                        $unread = (int) ($cv['unread_admin_count'] ?? 0);
                        ?>
                        <a href="/admin/live-chat?id=<?= (int) $cv['id'] ?>" class="block p-4 transition-colors <?= $isSelected ? 'bg-[#E8F8F0]' : 'hover:bg-[#F4F6F9]' ?>">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-[#111827] truncate"><?= e((string) $cv['visitor_name']) ?></span>
                                <?php if ($unread > 0): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#DC2626] text-white"><?= $unread ?> baru</span>
                                <?php elseif (($cv['status'] ?? '') === 'closed'): ?>
                                    <span class="text-[10px] font-semibold text-[#5B6578]">Selesai</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-[11px] font-semibold text-[#008A45] mt-0.5"><?= e($topicLbl) ?></p>
                            <p class="text-xs text-[#5B6578] truncate mt-1"><?= e((string) ($cv['last_message'] ?? '')) ?></p>
                            <p class="text-[10px] text-[#5B6578] mt-1"><?= e(Formatter::datetime((string) $cv['last_message_at'])) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>

        <div class="lg:col-span-8 td-card overflow-hidden">
            <?php if (!is_array($selected ?? null)): ?>
                <div class="p-10 text-center text-sm text-[#5B6578]">Pilih percakapan di sebelah kiri untuk membalas pengguna.</div>
            <?php else: ?>
                <?php $selTopic = $topics[(string) $selected['topic']] ?? (string) $selected['topic']; ?>
                <div class="px-5 py-4 border-b border-[#E5E9F0] bg-[#FAFBFD] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <p class="font-bold text-base text-[#111827]"><?= e((string) $selected['visitor_name']) ?></p>
                        <p class="text-xs text-[#5B6578]">
                            Kebutuhan: <strong class="text-[#00B65E]"><?= e($selTopic) ?></strong>
                            <?php if (!empty($selected['visitor_contact'])): ?>
                                · Kontak: <strong class="text-[#111827]"><?= e((string) $selected['visitor_contact']) ?></strong>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if (($selected['status'] ?? '') === 'open'): ?>
                        <form action="/admin/live-chat/<?= (int) $selected['id'] ?>/tutup" method="post">
                            <?= App\Core\Csrf::field() ?>
                            <button type="submit" class="td-btn td-btn-secondary text-xs min-h-[36px]">Tandai Selesai</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="p-5 space-y-3 h-[380px] overflow-y-auto">
                    <?php foreach ($messages as $m): ?>
                        <?php $isAdminMsg = ($m['sender_type'] ?? '') === 'admin'; ?>
                        <div class="flex flex-col <?= $isAdminMsg ? 'items-end' : 'items-start' ?>">
                            <div class="max-w-[80%] rounded-[12px] px-4 py-2.5 text-sm <?= $isAdminMsg ? 'bg-[#00B65E] text-white' : 'bg-[#F4F6F9] border border-[#E5E9F0] text-[#111827]' ?>">
                                <p class="text-[11px] opacity-80 font-semibold mb-0.5"><?= e((string) $m['sender_name']) ?></p>
                                <p class="whitespace-pre-line"><?= e((string) $m['body']) ?></p>
                            </div>
                            <span class="text-[10px] text-[#5B6578] mt-1"><?= e(Formatter::datetime((string) $m['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form action="/admin/live-chat/<?= (int) $selected['id'] ?>/balas" method="post" class="p-4 border-t border-[#E5E9F0] flex gap-2">
                    <?= App\Core\Csrf::field() ?>
                    <input type="text" name="body" required placeholder="Tulis balasan cepat ke pengguna..." class="td-input flex-1">
                    <button type="submit" class="td-btn td-btn-emerald shrink-0">Kirim Balasan</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
        </div>
    </div>
</section>
