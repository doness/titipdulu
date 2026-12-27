<?php
declare(strict_types=1);
App\Core\View::partial('icons');
/** @var string $message */
/** @var string|null $ctaHref */
/** @var string|null $ctaLabel */
?>
<div class="td-card p-10 text-center space-y-4">
    <div class="mx-auto w-12 h-12 rounded-full bg-[#EAF2F7] text-[#0B3B5C] flex items-center justify-center">
        <?= td_icon('gamepad', 'w-6 h-6') ?>
    </div>
    <p class="text-base font-medium text-[#14213D] max-w-md mx-auto">
        <?= e($message) ?>
    </p>
    <?php if (!empty($ctaHref) && !empty($ctaLabel)): ?>
        <div>
            <a href="<?= e($ctaHref) ?>" class="td-btn td-btn-primary">
                <?= e($ctaLabel) ?>
            </a>
        </div>
    <?php endif; ?>
</div>
