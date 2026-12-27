<?php
declare(strict_types=1);
$neonAuthUrl = (string) ($neonAuthUrl ?? '');
$sessionVerifier = (string) ($sessionVerifier ?? '');
?>

<section class="td-container py-16 sm:py-24">
    <div
        class="td-card max-w-md mx-auto p-6 sm:p-8 text-center space-y-4"
        data-neon-google-callback
        data-neon-auth-url="<?= e($neonAuthUrl) ?>"
        data-session-verifier="<?= e($sessionVerifier) ?>"
    >
        <h1 class="text-xl font-bold text-[#14213D]"><?= e(copy_text('auth.google_callback_title')) ?></h1>
        <p data-neon-callback-status class="text-sm text-[#5B6578]"><?= e(copy_text('auth.google_callback_sub')) ?></p>

        <div data-neon-callback-error class="hidden rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B] space-y-2">
            <p data-neon-callback-error-text></p>
            <a href="/masuk" class="td-btn td-btn-secondary w-full"><?= e(copy_text('auth.login_button')) ?></a>
        </div>

        <form action="/auth/google/verify" method="post" data-neon-verify-form class="hidden">
            <?= App\Core\Csrf::field() ?>
            <input type="hidden" name="session_token" value="" data-neon-session-token>
        </form>
    </div>
</section>
