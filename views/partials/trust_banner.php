<?php
declare(strict_types=1);
App\Core\View::partial('icons');
?>
<div class="rounded-[12px] border border-[#C6DCEB] bg-[#EAF2F7] px-4 py-3.5 flex items-start gap-3">
    <span class="shrink-0 mt-0.5 text-[#0B3B5C]">
        <?= td_icon('lock', 'w-5 h-5') ?>
    </span>
    <div class="text-sm">
        <p class="font-semibold text-[#0B3B5C]"><?= e(copy_text('notifications.escrow_banner_title')) ?></p>
        <p class="text-[#14213D] mt-0.5"><?= e(copy_text('notifications.escrow_banner_body')) ?></p>
    </div>
</div>
