<?php
declare(strict_types=1);
App\Core\View::partial('icons');

// Jangan tampilkan popup pengunjung saat admin sedang di dalam /admin atau di halaman full-screen /bantuan-chat
$curPath = (string) ($currentPath ?? '/');
if (str_starts_with($curPath, '/admin') || $curPath === '/bantuan-chat') {
    return;
}

$prefillName = is_array($currentUser) ? (string) ($currentUser['name'] ?? '') : '';
$prefillContact = is_array($currentUser) ? (string) ($currentUser['email'] ?? '') : '';
$topics = App\Services\SupportService::CHAT_TOPICS;
?>
<div
    data-support-widget
    data-start-url="/api/support-chat/start"
    data-list-url="/api/support-chat/messages"
    data-send-url="/api/support-chat/send"
    class="hidden lg:flex fixed bottom-5 right-5 z-50 flex-col items-end gap-3"
>
    <div data-support-panel class="hidden w-[340px] max-w-[calc(100vw-2.5rem)] td-card shadow-modal overflow-hidden flex flex-col">
        <div class="px-4 py-3.5 bg-[#00B65E] text-white flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                    <?= td_icon('message', 'w-4 h-4') ?>
                </span>
                <div>
                    <p class="text-sm font-bold leading-tight">Bantuan Titip Dulu</p>
                    <p class="text-[11px] text-white/90">Terhubung langsung ke admin</p>
                </div>
            </div>
            <button type="button" data-support-close aria-label="Tutup chat" class="p-1.5 rounded-[8px] hover:bg-white/15">
                <?= td_icon('x', 'w-4 h-4') ?>
            </button>
        </div>

        <form data-support-start-form class="p-4 space-y-3">
            <p class="text-xs text-[#5B6578]">Pilih kebutuhan kamu agar admin bisa langsung membantu lebih cepat.</p>
            <div>
                <label class="block text-xs font-semibold text-[#111827] mb-1">Nama</label>
                <input type="text" name="name" value="<?= e($prefillName) ?>" required placeholder="Nama kamu" class="td-input min-h-[38px] py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#111827] mb-1">Email atau No. HP (opsional)</label>
                <input type="text" name="contact" value="<?= e($prefillContact) ?>" placeholder="Email / WhatsApp" class="td-input min-h-[38px] py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#111827] mb-1">Kebutuhan</label>
                <select name="topic" class="td-input min-h-[38px] py-1.5 text-xs">
                    <?php foreach ($topics as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>"><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#111827] mb-1">Pesan</label>
                <textarea name="message" rows="2" required placeholder="Tulis pertanyaan atau kendala kamu..." class="td-input py-1.5 text-xs"></textarea>
            </div>
            <p data-support-error class="hidden text-xs text-[#DC2626]"></p>
            <button type="submit" class="td-btn td-btn-emerald w-full min-h-[40px] text-xs">Mulai Chat</button>
        </form>

        <div data-support-chat-view class="hidden flex flex-col">
            <div class="px-4 py-2 bg-[#F4F6F9] border-b border-[#E5E9F0] flex items-center justify-between text-[11px] text-[#5B6578]">
                <span data-support-topic-label class="font-semibold text-[#111827]">Bantuan</span>
                <button type="button" data-support-new class="text-[#00B65E] hover:underline font-semibold">Chat baru</button>
            </div>
            <div data-support-messages class="p-3 space-y-2.5 h-64 overflow-y-auto text-xs bg-white"></div>
            <form data-support-reply-form class="p-2.5 border-t border-[#E5E9F0] flex gap-2 bg-white">
                <input type="text" name="message" required placeholder="Tulis balasan..." class="td-input min-h-[38px] py-1.5 text-xs flex-1">
                <button type="submit" class="td-btn td-btn-emerald min-h-[38px] px-3 text-xs shrink-0">Kirim</button>
            </form>
        </div>
    </div>

    <button
        type="button"
        data-support-fab
        aria-label="Buka live chat bantuan"
        class="w-13 h-13 min-w-[52px] min-h-[52px] rounded-full bg-[#00B65E] hover:bg-[#009E52] text-white shadow-modal flex items-center justify-center transition-transform duration-150 hover:scale-105"
    >
        <?= td_icon('message', 'w-6 h-6') ?>
    </button>
</div>
