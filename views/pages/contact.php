<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$errors = is_array($errors ?? null) ? $errors : [];
$prefillName = old_input('name', is_array($currentUser) ? (string) ($currentUser['name'] ?? '') : '');
$prefillEmail = old_input('email', is_array($currentUser) ? (string) ($currentUser['email'] ?? '') : '');
?>

<section class="td-container py-8 sm:py-12 space-y-6">
    <div class="td-page-header-row">
        <div class="td-page-header">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14213D]"><?= e(rtrim(copy_text('contact.page_title'), '.')) ?></h1>
            <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed"><?= e(rtrim(copy_text('contact.page_sub'), '.')) ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="/bantuan-chat" data-open-support-chat class="td-btn td-btn-emerald text-xs sm:text-sm px-5">
                <?= td_icon('message', 'w-4 h-4') ?>
                <span>Buka Live Chat Admin</span>
            </a>
            <a href="/faq" class="td-btn td-btn-secondary text-xs sm:text-sm px-4">Lihat FAQ</a>
        </div>
    </div>

    <div class="td-contact-grid">
        <aside class="space-y-4">
            <div class="td-card p-6 space-y-5">
                <h2 class="text-base font-bold text-[#14213D]">Jalur Bantuan dan Jam Operasional</h2>

                <div class="space-y-4 text-xs sm:text-sm text-[#5B6578]">
                    <div class="flex items-start gap-3">
                        <span class="td-icon-box-emerald">
                            <?= td_icon('clock', 'w-4 h-4') ?>
                        </span>
                        <div class="space-y-0.5">
                            <p class="font-bold text-[#14213D]">Jam Tinjau Admin</p>
                            <p class="leading-relaxed"><?= e(rtrim(copy_text('footer.operational_hours'), '.')) ?></p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="td-icon-box-navy">
                            <?= td_icon('shield', 'w-4 h-4') ?>
                        </span>
                        <div class="space-y-0.5">
                            <p class="font-bold text-[#14213D]">Kendala Pesanan Aktif</p>
                            <p class="leading-relaxed">Kalau ada masalah di transaksi yang sedang jalan, langsung ajukan sengketa dari halaman pesanan biar dana otomatis ditahan sementara</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="td-icon-box-emerald">
                            <?= td_icon('message', 'w-4 h-4') ?>
                        </span>
                        <div class="space-y-0.5">
                            <p class="font-bold text-[#14213D]">Respon Cepat via Live Chat</p>
                            <p class="leading-relaxed">Butuh balasan cepat? Kamu bisa langsung chat admin lewat tombol Live Chat di pojok kanan bawah layar</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="td-callout-info space-y-1.5">
                <p class="text-xs sm:text-sm td-callout-title-info">Kerja Sama Banner dan Mitra Resmi</p>
                <p class="text-xs leading-relaxed">
                    Mau pasang banner partnership, daftar Official Store, atau kolaborasi komunitas? Pilih kategori kerja sama di formulir samping dan ceritakan rencanamu
                </p>
            </div>
        </aside>

        <div class="td-card p-6 sm:p-8 space-y-5">
            <div class="space-y-1 pb-3 border-b border-[#E5E9F0]">
                <h2 class="text-lg font-bold text-[#14213D]">Kirim Pesan ke Admin</h2>
                <p class="text-xs text-[#5B6578]">Tulis detail kebutuhanmu dengan jelas supaya tim kami bisa langsung bantu tanpa bolak-balik</p>
            </div>

            <?php if (!empty($errors['form'])): ?>
                <div role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                    <?= e((string) $errors['form']) ?>
                </div>
            <?php endif; ?>

            <form action="/kontak" method="post" class="space-y-4" novalidate>
                <?= App\Core\Csrf::field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="c-name" class="td-label">Nama Lengkap <span class="text-[#DC2626]">*</span></label>
                        <input id="c-name" type="text" name="name" value="<?= e($prefillName) ?>" required class="td-input">
                        <?php if (!empty($errors['name'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['name']) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="c-email" class="td-label">Email Aktif <span class="text-[#DC2626]">*</span></label>
                        <input id="c-email" type="email" name="email" value="<?= e($prefillEmail) ?>" required class="td-input">
                        <?php if (!empty($errors['email'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['email']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="c-phone" class="td-label">Nomor HP / WhatsApp <span class="text-[#DC2626]">*</span></label>
                        <input id="c-phone" type="tel" name="phone" value="<?= e(old_input('phone')) ?>" placeholder="Contoh: 081234567890" required class="td-input">
                        <?php if (!empty($errors['phone'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['phone']) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="c-cat" class="td-label">Kebutuhan <span class="text-[#DC2626]">*</span></label>
                        <select id="c-cat" name="category" required class="td-input">
                            <?php foreach ($categories as $k => $lbl): ?>
                                <option value="<?= e((string) $k) ?>" <?= old_input('category') === (string) $k ? 'selected' : '' ?>><?= e((string) $lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['category'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['category']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="c-msg" class="td-label">Detail Pesan atau Kendala <span class="text-[#DC2626]">*</span></label>
                    <textarea id="c-msg" name="message" rows="5" required placeholder="Sertakan kode pesanan jika terkait transaksi, atau tulis detail pertanyaanmu di sini" class="td-input"><?= e(old_input('message')) ?></textarea>
                    <?php if (!empty($errors['message'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['message']) ?></p><?php endif; ?>
                </div>

                <button type="submit" class="td-btn td-btn-emerald w-full sm:w-auto px-6">
                    Kirim Pesan ke Admin
                </button>
            </form>
        </div>
    </div>
</section>
