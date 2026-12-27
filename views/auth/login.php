<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$errors = is_array($errors ?? null) ? $errors : [];
$emailPasswordEnabled = array_key_exists('emailPasswordEnabled', get_defined_vars()) ? !empty($emailPasswordEnabled) : true;
$magicLinkEnabled = !empty($magicLinkEnabled);
$magicPublishableKey = trim((string) ($magicPublishableKey ?? ''));
$useMagicSdk = $magicLinkEnabled && $magicPublishableKey !== '';
if ($emailPasswordEnabled && $magicLinkEnabled) {
    $activeTab = ($activeTab ?? 'password') === 'magic' ? 'magic' : 'password';
} elseif ($magicLinkEnabled) {
    $activeTab = 'magic';
} else {
    $activeTab = 'password';
}
$magicDevLink = is_string($magicDevLink ?? null) ? $magicDevLink : '';
?>
<?php if ($useMagicSdk && $activeTab === 'magic'): ?>
    <script src="https://cdn.jsdelivr.net/npm/magic-sdk/dist/magic.js" defer></script>
<?php endif; ?>

<section class="td-container py-5 sm:py-10">
    <div class="td-auth-shell w-full rounded-[20px] sm:rounded-[24px] p-3 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-5 items-stretch" data-auth-scope>
        <?php App\Core\View::partial('auth_brand_panel', [
            'caption' => 'Uang pembeli kami tahan dulu dan baru cair setelah barang benar-benar masuk.',
        ]); ?>

        <div class="lg:col-span-6 td-card rounded-[18px] p-6 sm:p-8 flex flex-col justify-between gap-6">
            <div class="space-y-5">
                <div class="text-center space-y-1">
                    <h1 class="text-2xl font-bold text-[#111827] tracking-tight"><?= e(copy_text('auth.login_title')) ?></h1>
                    <p class="text-xs sm:text-sm text-[#5B6578]"><?= e(copy_text('auth.login_sub')) ?></p>
                </div>

                <?php if (!empty($googleOAuthEnabled)): ?>
                    <div class="space-y-4">
                        <a href="/auth/google?mode=login" class="td-btn td-btn-secondary w-full font-semibold">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                            </svg>
                            <span><?= e(copy_text('auth.google_login_button')) ?></span>
                        </a>
                        <?php if ($emailPasswordEnabled || $magicLinkEnabled): ?>
                            <div class="flex items-center gap-3 text-xs text-[#5B6578]">
                                <span class="flex-1 h-px bg-[#E3E7EE]"></span>
                                <span><?= e(copy_text('auth.google_divider')) ?></span>
                                <span class="flex-1 h-px bg-[#E3E7EE]"></span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($emailPasswordEnabled && $magicLinkEnabled): ?>
                    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0]" role="tablist">
                        <a
                            href="/masuk"
                            role="tab"
                            aria-selected="<?= $activeTab === 'password' ? 'true' : 'false' ?>"
                            class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-[9px] text-xs sm:text-sm font-semibold transition-colors <?= $activeTab === 'password' ? 'bg-white text-[#111827] shadow-sm' : 'text-[#5B6578] hover:text-[#111827]' ?>"
                        >
                            <?= td_icon('lock', 'w-3.5 h-3.5') ?>
                            <span><?= e(copy_text('auth.tab_password')) ?></span>
                        </a>
                        <a
                            href="/masuk?tab=magic"
                            role="tab"
                            aria-selected="<?= $activeTab === 'magic' ? 'true' : 'false' ?>"
                            class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-[9px] text-xs sm:text-sm font-semibold transition-colors <?= $activeTab === 'magic' ? 'bg-white text-[#111827] shadow-sm' : 'text-[#5B6578] hover:text-[#111827]' ?>"
                        >
                            <?= td_icon('mail', 'w-3.5 h-3.5') ?>
                            <span><?= $useMagicSdk ? 'Email OTP' : e(copy_text('auth.tab_magic_link')) ?></span>
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors['form'])): ?>
                    <div role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-xs sm:text-sm text-[#991B1B]">
                        <?= e((string) $errors['form']) ?>
                    </div>
                <?php endif; ?>

                <?php if ($magicDevLink !== ''): ?>
                    <div class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-xs text-[#166534] space-y-1.5">
                        <p class="font-bold">Mode Lokal (Email Log): klik tautan uji coba berikut untuk masuk:</p>
                        <a href="<?= e($magicDevLink) ?>" class="font-semibold text-[#008A45] break-all"><?= e($magicDevLink) ?></a>
                    </div>
                <?php endif; ?>

                <?php if ($activeTab === 'magic' && $magicLinkEnabled): ?>
                    <form
                        action="/masuk/magic-link"
                        method="post"
                        class="space-y-4"
                        novalidate
                        <?php if ($useMagicSdk): ?>
                            data-magic-otp-form
                            data-magic-mode="login"
                            data-magic-pk="<?= e($magicPublishableKey) ?>"
                            data-magic-verify-url="/auth/magic-otp/verify"
                            data-csrf="<?= e(App\Core\Csrf::token()) ?>"
                        <?php endif; ?>
                    >
                        <?= App\Core\Csrf::field() ?>
                        <p class="text-xs text-[#5B6578] leading-relaxed">
                            <?= $useMagicSdk ? 'Masukkan email terdaftar kamu. Magic.link akan mengirim kode OTP 6 digit ke email untuk masuk tanpa kata sandi.' : e(copy_text('auth.magic_login_hint')) ?>
                        </p>
                        <div>
                            <label for="magic-login-email" class="td-label"><?= e(copy_text('auth.email_label')) ?></label>
                            <div class="td-input-icon-wrap">
                                <span class="td-input-icon-left"><?= td_icon('mail', 'w-4 h-4') ?></span>
                                <input id="magic-login-email" type="email" name="email" value="<?= e(old_input('email')) ?>" required autocomplete="email" placeholder="nama@email.com" class="td-input pl-10">
                            </div>
                        </div>
                        <p data-magic-otp-error class="hidden text-xs text-[#DC2626] font-medium"></p>
                        <button type="submit" data-magic-otp-btn class="td-btn td-btn-emerald w-full">
                            <?= $useMagicSdk ? 'Kirim Kode Email OTP' : e(copy_text('auth.magic_login_button')) ?>
                        </button>
                    </form>
                <?php elseif ($emailPasswordEnabled): ?>
                    <form action="/masuk" method="post" class="space-y-4" novalidate>
                        <?= App\Core\Csrf::field() ?>

                        <div>
                            <label for="login-email" class="td-label"><?= e(copy_text('auth.email_or_username_label')) ?></label>
                            <div class="td-input-icon-wrap">
                                <span class="td-input-icon-left"><?= td_icon('mail', 'w-4 h-4') ?></span>
                                <input id="login-email" type="text" name="email" value="<?= e(old_input('email')) ?>" required autocomplete="username" placeholder="nama@email.com atau username" class="td-input pl-10">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label for="login-password" class="td-label mb-0"><?= e(copy_text('auth.password_label')) ?></label>
                                <a href="/lupa-sandi" class="text-xs font-semibold text-[#00B65E] hover:text-[#008A45]">
                                    Lupa kata sandi?
                                </a>
                            </div>
                            <div class="td-pw-wrap">
                                <span class="td-input-icon-left"><?= td_icon('lock', 'w-4 h-4') ?></span>
                                <input id="login-password" type="password" name="password" data-mascot-password required autocomplete="current-password" placeholder="Masukkan kata sandi" class="td-input pl-10 pr-11">
                                <button type="button" data-pw-toggle="login-password" aria-label="Tampilkan atau sembunyikan kata sandi" class="td-pw-toggle">
                                    <span data-eye-show><?= td_icon('eye', 'w-4 h-4') ?></span>
                                    <span data-eye-hide class="hidden"><?= td_icon('eye-off', 'w-4 h-4') ?></span>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="td-btn td-btn-emerald w-full">
                            <?= e(copy_text('auth.login_button')) ?>
                        </button>
                    </form>
                <?php elseif (empty($googleOAuthEnabled)): ?>
                    <div class="rounded-[10px] bg-[#FFFBEB] border border-[#FCD34D] p-4 text-xs text-[#78350F]">
                        Metode masuk sedang dinonaktifkan sementara oleh admin. Silakan hubungi admin melalui halaman Kontak.
                    </div>
                <?php endif; ?>
            </div>

            <div class="space-y-3 pt-2 border-t border-[#E5E9F0] text-center">
                <p class="text-sm text-[#5B6578]">
                    <?= e(copy_text('auth.no_account')) ?>
                    <a href="/daftar" class="font-bold text-[#00B65E] hover:text-[#008A45]"><?= e(copy_text('nav.register')) ?></a>
                </p>
                <div class="flex items-center justify-center gap-4 text-[11px] text-[#5B6578]">
                    <a href="/syarat-ketentuan" class="hover:text-[#111827]">Syarat</a>
                    <a href="/kebijakan-privasi" class="hover:text-[#111827]">Privasi</a>
                    <a href="/kontak" class="hover:text-[#111827]">Bantuan</a>
                </div>
            </div>
        </div>
    </div>
</section>
