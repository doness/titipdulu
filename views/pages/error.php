<?php
declare(strict_types=1);
App\Core\View::partial('icons');

$statusCode = (int) ($statusCode ?? 404);
$title = (string) ($errorHeading ?? copy_text('errors.not_found_title'));
$desc = (string) ($errorMessage ?? copy_text('errors.not_found_desc'));
$isServer = $statusCode >= 500;
?>

<section class="td-container py-16 sm:py-24">
    <div class="td-card max-w-lg mx-auto p-8 sm:p-10 text-center space-y-5">
        <div class="mx-auto w-14 h-14 rounded-2xl flex items-center justify-center <?= $isServer ? 'bg-[#FEF2F2] text-[#DC2626]' : 'bg-[#EAF2F7] text-[#0B3B5C]' ?>">
            <?= td_icon($isServer ? 'alert' : 'shield', 'w-7 h-7') ?>
        </div>

        <div class="space-y-2">
            <p class="text-xs font-extrabold uppercase tracking-widest <?= $isServer ? 'text-[#DC2626]' : 'text-[#00B65E]' ?>">
                Error <?= $statusCode ?>
            </p>
            <h1 class="text-2xl font-bold text-[#111827]"><?= e($title) ?></h1>
            <p class="text-sm text-[#5B6578] leading-relaxed"><?= e($desc) ?></p>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
            <a href="/" class="td-btn td-btn-emerald"><?= e(copy_text('buttons.back_home')) ?></a>
            <a href="/kontak" class="td-btn td-btn-secondary"><?= e(copy_text('nav.contact')) ?></a>
        </div>
    </div>
</section>
