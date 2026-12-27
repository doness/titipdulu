<?php
declare(strict_types=1);
$title = !empty($isServerError) ? copy_text('errors.server_error') : copy_text('errors.not_found_title');
$desc = !empty($isServerError) ? copy_text('errors.server_error') : copy_text('errors.not_found_desc');
?>

<section class="td-container py-16 sm:py-24">
    <div class="td-card max-w-lg mx-auto p-8 text-center space-y-4">
        <p class="text-sm font-bold text-[#0B3B5C]"><?= !empty($isServerError) ? '500' : '404' ?></p>
        <h1 class="text-2xl font-bold text-[#14213D]"><?= e($title) ?></h1>
        <p class="text-sm text-[#5B6578]"><?= e($desc) ?></p>
        <div class="pt-2">
            <a href="/" class="td-btn td-btn-primary"><?= e(copy_text('buttons.back_home')) ?></a>
        </div>
    </div>
</section>
