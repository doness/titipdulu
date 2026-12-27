<?php
declare(strict_types=1);
$errors = is_array($errors ?? null) ? $errors : [];
$pending = is_array($pending ?? null) ? $pending : [];
$prefillName = old_input('name', (string) ($pending['name'] ?? ''));
?>

<section class="td-container py-12 sm:py-16">
    <div class="td-card max-w-md mx-auto p-6 sm:p-8 space-y-6">
        <div class="space-y-1.5">
            <h1 class="text-2xl font-bold text-[#14213D]"><?= e(copy_text('auth.google_complete_title')) ?></h1>
            <p class="text-sm text-[#5B6578]"><?= e(copy_text('auth.google_complete_sub')) ?></p>
        </div>

        <div class="rounded-[10px] bg-[#E8F8F0] px-4 py-3 text-sm text-[#007A3D] font-medium">
            Email Google: <span class="font-bold"><?= e((string) ($pending['email'] ?? '')) ?></span>
        </div>

        <?php if (!empty($errors['form'])): ?>
            <div role="alert" class="rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                <?= e((string) $errors['form']) ?>
            </div>
        <?php endif; ?>

        <form action="/auth/google/complete" method="post" class="space-y-4" novalidate>
            <?= App\Core\Csrf::field() ?>

            <div>
                <label for="google-reg-name" class="td-label"><?= e(copy_text('auth.name_label')) ?></label>
                <input
                    id="google-reg-name"
                    type="text"
                    name="name"
                    value="<?= e($prefillName) ?>"
                    required
                    autocomplete="name"
                    class="td-input <?= !empty($errors['name']) ? 'border-[#DC2626]' : '' ?>"
                >
                <?php if (!empty($errors['name'])): ?>
                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="space-y-3 pt-1">
                <label class="flex items-start gap-2.5 text-sm text-[#14213D] cursor-pointer">
                    <input type="checkbox" name="confirm_age" value="1" class="mt-1 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('confirm_age') === '1' ? 'checked' : '' ?>>
                    <span><?= e(copy_text('auth.confirm_age_label')) ?></span>
                </label>
                <?php if (!empty($errors['confirm_age'])): ?>
                    <p class="text-xs text-[#DC2626]"><?= e((string) $errors['confirm_age']) ?></p>
                <?php endif; ?>

                <label class="flex items-start gap-2.5 text-sm text-[#14213D] cursor-pointer">
                    <input type="checkbox" name="accept_terms" value="1" class="mt-1 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('accept_terms') === '1' ? 'checked' : '' ?>>
                    <span><?= e(copy_text('auth.accept_terms_label')) ?></span>
                </label>
                <?php if (!empty($errors['accept_terms'])): ?>
                    <p class="text-xs text-[#DC2626]"><?= e((string) $errors['accept_terms']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="td-btn td-btn-accent w-full">
                <?= e(copy_text('auth.google_complete_button')) ?>
            </button>
        </form>
    </div>
</section>
