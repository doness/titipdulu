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
            'caption' => 'Daftar sekali untuk beli item game atau ajukan verifikasi penjual KYC.',
        ]); ?>

        <div class="lg:col-span-6 td-card rounded-[18px] p-6 sm:p-8 flex flex-col justify-between gap-6">
            <div class="space-y-5">
                <div class="text-center space-y-1">
                    <h1 class="text-2xl font-bold text-[#111827] tracking-tight"><?= e(copy_text('auth.register_title')) ?></h1>
                    <p class="text-xs sm:text-sm text-[#5B6578]"><?= e(copy_text('auth.register_sub')) ?></p>
                </div>

                <?php if (!empty($googleOAuthEnabled)): ?>
                    <div class="space-y-4">
                        <a href="/auth/google?mode=register" class="td-btn td-btn-secondary w-full font-semibold">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                            </svg>
                            <span><?= e(copy_text('auth.google_register_button')) ?></span>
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
                            href="/daftar"
                            role="tab"
                            aria-selected="<?= $activeTab === 'password' ? 'true' : 'false' ?>"
                            class="inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-[9px] text-xs sm:text-sm font-semibold transition-colors <?= $activeTab === 'password' ? 'bg-white text-[#111827] shadow-sm' : 'text-[#5B6578] hover:text-[#111827]' ?>"
                        >
                            <?= td_icon('lock', 'w-3.5 h-3.5') ?>
                            <span><?= e(copy_text('auth.tab_password')) ?></span>
                        </a>
                        <a
                            href="/daftar?tab=magic"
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
                        <p class="font-bold">Mode Lokal (Email Log): klik tautan uji coba berikut untuk aktivasi akun:</p>
                        <a href="<?= e($magicDevLink) ?>" class="font-semibold text-[#008A45] break-all"><?= e($magicDevLink) ?></a>
                    </div>
                <?php endif; ?>

                <?php if ($activeTab === 'magic' && $magicLinkEnabled): ?>
                    <form
                        action="/daftar/magic-link"
                        method="post"
                        class="space-y-3.5"
                        novalidate
                        <?php if ($useMagicSdk): ?>
                            data-magic-otp-form
                            data-magic-mode="register"
                            data-magic-pk="<?= e($magicPublishableKey) ?>"
                            data-magic-verify-url="/auth/magic-otp/verify"
                            data-csrf="<?= e(App\Core\Csrf::token()) ?>"
                        <?php endif; ?>
                    >
                        <?= App\Core\Csrf::field() ?>
                        <p class="text-xs text-[#5B6578] leading-relaxed">
                            <?= $useMagicSdk ? 'Daftar cepat tanpa kata sandi. Masukkan nama dan email aktif kamu, lalu verifikasi kode OTP 6 digit dari Magic.link.' : e(copy_text('auth.magic_register_hint')) ?>
                        </p>

                        <div>
                            <label for="magic-reg-name" class="td-label"><?= e(copy_text('auth.name_label')) ?></label>
                            <div class="td-input-icon-wrap">
                                <span class="td-input-icon-left"><?= td_icon('user', 'w-4 h-4') ?></span>
                                <input id="magic-reg-name" type="text" name="name" value="<?= e(old_input('name')) ?>" required autocomplete="name" placeholder="Nama tampilan kamu" class="td-input pl-10 <?= !empty($errors['name']) ? 'border-[#DC2626]' : '' ?>">
                            </div>
                            <?php if (!empty($errors['name'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['name']) ?></p><?php endif; ?>
                        </div>

                        <div>
                            <label for="magic-reg-email" class="td-label"><?= e(copy_text('auth.email_label')) ?></label>
                            <div class="td-input-icon-wrap">
                                <span class="td-input-icon-left"><?= td_icon('mail', 'w-4 h-4') ?></span>
                                <input id="magic-reg-email" type="email" name="email" value="<?= e(old_input('email')) ?>" required autocomplete="email" placeholder="nama@email.com" class="td-input pl-10 <?= !empty($errors['email']) ? 'border-[#DC2626]' : '' ?>">
                            </div>
                            <?php if (!empty($errors['email'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['email']) ?></p><?php endif; ?>
                        </div>

                        <div class="space-y-2 pt-1">
                            <label class="flex items-start gap-2.5 text-xs text-[#14213D] cursor-pointer">
                                <input type="checkbox" name="confirm_age" value="1" class="mt-0.5 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('confirm_age') === '1' ? 'checked' : '' ?>>
                                <span><?= e(copy_text('auth.confirm_age_label')) ?></span>
                            </label>
                            <?php if (!empty($errors['confirm_age'])): ?><p class="text-xs text-[#DC2626]"><?= e((string) $errors['confirm_age']) ?></p><?php endif; ?>

                            <label class="flex items-start gap-2.5 text-xs text-[#14213D] cursor-pointer">
                                <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('accept_terms') === '1' ? 'checked' : '' ?>>
                                <span><?= e(copy_text('auth.accept_terms_label')) ?></span>
                            </label>
                            <?php if (!empty($errors['accept_terms'])): ?><p class="text-xs text-[#DC2626]"><?= e((string) $errors['accept_terms']) ?></p><?php endif; ?>
                        </div>

                        <p data-magic-otp-error class="hidden text-xs text-[#DC2626] font-medium"></p>

                        <button type="submit" data-magic-otp-btn class="td-btn td-btn-emerald w-full">
                            <?= $useMagicSdk ? 'Daftar dengan Email OTP' : e(copy_text('auth.magic_register_button')) ?>
                        </button>
                    </form>
                <?php elseif ($emailPasswordEnabled): ?>
                    <form action="/daftar" method="post" class="space-y-3.5" novalidate>
                        <?= App\Core\Csrf::field() ?>

                        <div>
                            <label for="reg-name" class="td-label"><?= e(copy_text('auth.name_label')) ?></label>
                            <div class="td-input-icon-wrap">
                                <span class="td-input-icon-left"><?= td_icon('user', 'w-4 h-4') ?></span>
                                <input id="reg-name" type="text" name="name" value="<?= e(old_input('name')) ?>" required autocomplete="name" placeholder="Nama lengkap" class="td-input pl-10 <?= !empty($errors['name']) ? 'border-[#DC2626]' : '' ?>">
                            </div>
                            <?php if (!empty($errors['name'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['name']) ?></p><?php endif; ?>
                        </div>

                        <div>
                            <label for="reg-email" class="td-label"><?= e(copy_text('auth.email_label')) ?></label>
                            <div class="td-input-icon-wrap">
                                <span class="td-input-icon-left"><?= td_icon('mail', 'w-4 h-4') ?></span>
                                <input id="reg-email" type="email" name="email" value="<?= e(old_input('email')) ?>" required autocomplete="email" placeholder="nama@email.com" class="td-input pl-10 <?= !empty($errors['email']) ? 'border-[#DC2626]' : '' ?>">
                            </div>
                            <?php if (!empty($errors['email'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['email']) ?></p><?php endif; ?>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="reg-password" class="td-label"><?= e(copy_text('auth.password_label')) ?></label>
                                <div class="td-pw-wrap">
                                    <span class="td-input-icon-left"><?= td_icon('lock', 'w-4 h-4') ?></span>
                                    <input id="reg-password" type="password" name="password" data-mascot-password required autocomplete="new-password" placeholder="Min. 8 karakter" class="td-input pl-10 pr-11 <?= !empty($errors['password']) ? 'border-[#DC2626]' : '' ?>">
                                    <button type="button" data-pw-toggle="reg-password" aria-label="Tampilkan atau sembunyikan kata sandi" class="td-pw-toggle">
                                        <span data-eye-show><?= td_icon('eye', 'w-4 h-4') ?></span>
                                        <span data-eye-hide class="hidden"><?= td_icon('eye-off', 'w-4 h-4') ?></span>
                                    </button>
                                </div>
                                <?php if (!empty($errors['password'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['password']) ?></p><?php endif; ?>
                            </div>

                            <div>
                                <label for="reg-password-confirm" class="td-label"><?= e(copy_text('auth.password_confirm_label')) ?></label>
                                <div class="td-pw-wrap">
                                    <span class="td-input-icon-left"><?= td_icon('lock', 'w-4 h-4') ?></span>
                                    <input id="reg-password-confirm" type="password" name="password_confirmation" data-mascot-password required autocomplete="new-password" placeholder="Ulangi sandi" class="td-input pl-10 pr-11 <?= !empty($errors['password_confirmation']) ? 'border-[#DC2626]' : '' ?>">
                                    <button type="button" data-pw-toggle="reg-password-confirm" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi" class="td-pw-toggle">
                                        <span data-eye-show><?= td_icon('eye', 'w-4 h-4') ?></span>
                                        <span data-eye-hide class="hidden"><?= td_icon('eye-off', 'w-4 h-4') ?></span>
                                    </button>
                                </div>
                                <?php if (!empty($errors['password_confirmation'])): ?><p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['password_confirmation']) ?></p><?php endif; ?>
                            </div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <label class="flex items-start gap-2.5 text-xs text-[#14213D] cursor-pointer">
                                <input type="checkbox" name="confirm_age" value="1" class="mt-0.5 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('confirm_age') === '1' ? 'checked' : '' ?>>
                                <span><?= e(copy_text('auth.confirm_age_label')) ?></span>
                            </label>
                            <?php if (!empty($errors['confirm_age'])): ?><p class="text-xs text-[#DC2626]"><?= e((string) $errors['confirm_age']) ?></p><?php endif; ?>

                            <label class="flex items-start gap-2.5 text-xs text-[#14213D] cursor-pointer">
                                <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('accept_terms') === '1' ? 'checked' : '' ?>>
                                <span><?= e(copy_text('auth.accept_terms_label')) ?></span>
                            </label>
                            <?php if (!empty($errors['accept_terms'])): ?><p class="text-xs text-[#DC2626]"><?= e((string) $errors['accept_terms']) ?></p><?php endif; ?>
                        </div>

                        <button type="submit" class="td-btn td-btn-emerald w-full">
                            <?= e(copy_text('auth.register_button')) ?>
                        </button>
                    </form>
                <?php elseif (empty($googleOAuthEnabled)): ?>
                    <div class="rounded-[10px] bg-[#FFFBEB] border border-[#FCD34D] p-4 text-xs text-[#78350F]">
                        Pendaftaran baru sedang dinonaktifkan sementara oleh admin.
                    </div>
                <?php endif; ?>
            </div>

            <div class="space-y-3 pt-2 border-t border-[#E5E9F0] text-center">
                <p class="text-sm text-[#5B6578]">
                    <?= e(copy_text('auth.have_account')) ?>
                    <a href="/masuk" class="font-bold text-[#00B65E] hover:text-[#008A45]"><?= e(copy_text('nav.login')) ?></a>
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
