<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$prefillName = is_array($currentUser ?? null) ? (string) ($currentUser['name'] ?? '') : '';
$prefillContact = is_array($currentUser ?? null) ? (string) ($currentUser['email'] ?? '') : '';
$topics = App\Services\SupportService::CHAT_TOPICS;
$backHref = is_array($currentUser ?? null) ? '/akun' : '/kontak';
?>

<section class="td-container py-3 sm:py-6">
    <div
        data-support-widget
        data-auto-open="1"
        data-start-url="/api/support-chat/start"
        data-list-url="/api/support-chat/messages"
        data-send-url="/api/support-chat/send"
        class="max-w-2xl mx-auto td-card overflow-hidden flex flex-col td-support-fullpage"
    >
        <!-- Header Chat -->
        <div class="px-4 py-3.5 bg-[#00B65E] text-white flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <a
                    href="<?= e($backHref) ?>"
                    aria-label="Kembali"
                    class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center shrink-0 transition-colors"
                >
                    <?= td_icon('chevron-left', 'w-5 h-5') ?>
                </a>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-bold leading-tight truncate">Bantuan &amp; Live Chat Admin</h1>
                    <p class="text-[11px] text-white/90 truncate">Terhubung langsung ke tim admin Titip Dulu</p>
                </div>
            </div>
            <button
                type="button"
                data-support-new
                class="px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-semibold shrink-0 transition-colors"
            >
                Chat baru
            </button>
        </div>

        <!-- Panel Utama (Auto terbuka di halaman full-screen) -->
        <div data-support-panel class="flex-1 flex flex-col min-h-0">
            <form data-support-start-form class="p-4 sm:p-6 space-y-3.5 overflow-y-auto">
                <div class="rounded-[12px] bg-[#E8F8F0] border border-[#BBF7D0] px-3.5 py-2.5 text-xs text-[#007A3D] leading-relaxed">
                    Pilih topik kebutuhan kamu lalu tulis pesan pertama. Riwayat chat tersimpan otomatis dan balasan admin akan muncul langsung di layar ini.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="sc-name" class="td-label text-xs">Nama</label>
                        <input id="sc-name" type="text" name="name" value="<?= e($prefillName) ?>" required placeholder="Nama kamu" class="td-input text-sm">
                    </div>
                    <div>
                        <label for="sc-contact" class="td-label text-xs">Email atau No. HP (opsional)</label>
                        <input id="sc-contact" type="text" name="contact" value="<?= e($prefillContact) ?>" placeholder="Email / WhatsApp" class="td-input text-sm">
                    </div>
                </div>

                <div>
                    <label for="sc-topic" class="td-label text-xs">Kebutuhan</label>
                    <select id="sc-topic" name="topic" class="td-input text-sm">
                        <?php foreach ($topics as $tk => $tl): ?>
                            <option value="<?= e($tk) ?>"><?= e($tl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="sc-msg" class="td-label text-xs">Pesan</label>
                    <textarea id="sc-msg" name="message" rows="3" required placeholder="Tulis pertanyaan, kode pesanan, atau kendala yang kamu alami..." class="td-input text-sm"></textarea>
                </div>

                <p data-support-error class="hidden text-xs text-[#DC2626] font-medium"></p>

                <button type="submit" class="td-btn td-btn-emerald w-full">
                    <?= td_icon('send', 'w-4 h-4') ?>
                    <span>Mulai Chat dengan Admin</span>
                </button>
            </form>

            <div data-support-chat-view class="hidden flex-1 flex flex-col min-h-0">
                <div class="px-4 py-2 bg-[#F4F6F9] border-b border-[#E5E9F0] flex items-center justify-between text-xs text-[#5B6578] shrink-0">
                    <span>Topik: <strong data-support-topic-label class="text-[#111827]">Bantuan</strong></span>
                    <span class="text-[11px]">Auto-refresh 5 detik</span>
                </div>

                <div data-support-messages class="flex-1 p-4 space-y-3 overflow-y-auto text-sm bg-white min-h-[300px]"></div>

                <form data-support-reply-form class="p-3 border-t border-[#E5E9F0] flex items-center gap-2 bg-white shrink-0">
                    <input type="text" name="message" required autocomplete="off" placeholder="Tulis pesan untuk admin..." class="td-input text-sm flex-1">
                    <button type="submit" class="td-btn td-btn-emerald px-4 shrink-0">
                        <?= td_icon('send', 'w-4 h-4') ?>
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
