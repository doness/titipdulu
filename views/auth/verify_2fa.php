<?php
declare(strict_types=1);
$errors = is_array($errors ?? null) ? $errors : [];
?>

<section class="td-container py-12 sm:py-16">
    <div class="td-card max-w-md mx-auto p-6 sm:p-8 space-y-6">
        <div class="space-y-1.5">
            <h1 class="text-2xl font-bold text-[#14213D]"><?= e(copy_text('auth.totp_title')) ?></h1>
            <p class="text-sm text-[#5B6578]"><?= e(copy_text('auth.totp_sub')) ?></p>
        </div>

        <?php if (!empty($devTotpCode)): ?>
            <div class="rounded-[8px] border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-3 text-xs text-[#1E40AF]">
                Mode lokal (dev): kode 2FA saat ini adalah <strong class="font-mono text-sm"><?= e((string) $devTotpCode) ?></strong>
            </div>
        <?php endif; ?>

        <form action="/masuk/2fa" method="post" class="space-y-4">
            <?= App\Core\Csrf::field() ?>

            <div>
                <label for="totp-code" class="td-label"><?= e(copy_text('auth.totp_label')) ?></label>
                <input
                    id="totp-code"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    name="totp_code"
                    required
                    autocomplete="one-time-code"
                    class="td-input text-center tracking-[0.25em] text-lg font-semibold"
                >
                <?php if (!empty($errors['totp_code'])): ?>
                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['totp_code']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="td-btn td-btn-primary w-full">
                <?= e(copy_text('auth.totp_button')) ?>
            </button>
        </form>
    </div>
</section>
