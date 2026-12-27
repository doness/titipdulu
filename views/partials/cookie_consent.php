<?php
declare(strict_types=1);
$curPath = (string) ($currentPath ?? '/');
if (str_starts_with($curPath, '/admin')) {
    return;
}
?>
<div
    id="td-cookie-banner"
    data-cookie-banner
    role="dialog"
    aria-label="<?= e(copy_text('cookie_banner.title')) ?>"
    class="hidden td-cookie-banner"
>
    <div class="td-card p-4 sm:p-5 shadow-modal space-y-3.5">
        <div class="space-y-1">
            <p class="text-sm font-bold text-[#111827]"><?= e(copy_text('cookie_banner.title')) ?></p>
            <p class="text-xs text-[#5B6578] leading-relaxed">
                <?= e(copy_text('cookie_banner.desc')) ?>
                <a href="/kebijakan-cookie" class="font-semibold text-[#00B65E]"><?= e(copy_text('legal.cookies_title')) ?></a>.
            </p>
        </div>

        <div data-cookie-prefs class="hidden pt-2 border-t border-[#E5E9F0] space-y-2.5 text-xs">
            <label class="flex items-start justify-between gap-3">
                <span>
                    <strong class="block text-[#111827]"><?= e(copy_text('cookie_banner.essential_title')) ?></strong>
                    <span class="text-[#5B6578]"><?= e(copy_text('cookie_banner.essential_desc')) ?></span>
                </span>
                <input type="checkbox" checked disabled class="mt-0.5 w-4 h-4 shrink-0">
            </label>
            <label class="flex items-start justify-between gap-3 cursor-pointer">
                <span>
                    <strong class="block text-[#111827]"><?= e(copy_text('cookie_banner.optional_title')) ?></strong>
                    <span class="text-[#5B6578]"><?= e(copy_text('cookie_banner.optional_desc')) ?></span>
                </span>
                <input type="checkbox" data-cookie-analytics-toggle class="mt-0.5 w-4 h-4 shrink-0">
            </label>
            <div class="pt-1">
                <button type="button" data-cookie-save class="td-btn td-btn-primary w-full text-xs min-h-[38px]">
                    <?= e(copy_text('cookie_banner.save_prefs')) ?>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
            <button type="button" data-cookie-accept="all" class="td-btn td-btn-emerald text-xs min-h-[38px] px-3.5 col-span-2 sm:col-span-1 sm:flex-1">
                <?= e(copy_text('cookie_banner.accept_all')) ?>
            </button>
            <button type="button" data-cookie-accept="essential" class="td-btn td-btn-secondary text-xs min-h-[38px] px-3">
                <?= e(copy_text('cookie_banner.reject_optional')) ?>
            </button>
            <button type="button" data-cookie-toggle-prefs class="td-btn td-btn-secondary text-xs min-h-[38px] px-3">
                <?= e(copy_text('cookie_banner.customize')) ?>
            </button>
        </div>
    </div>
</div>
