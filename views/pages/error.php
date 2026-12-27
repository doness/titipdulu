<?php
declare(strict_types=1);
App\Core\View::partial('icons');

$statusCode = (int) ($statusCode ?? 404);
$title = (string) ($errorHeading ?? copy_text('errors.not_found_title'));
$desc = (string) ($errorMessage ?? copy_text('errors.not_found_desc'));
$isServer = $statusCode >= 500;
?>

<section class="td-container py-10 sm:py-16">
    <div class="td-card max-w-4xl mx-auto overflow-hidden rounded-[22px]">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-[#E3E7EE]">
            <a href="/" class="inline-flex items-center gap-2.5 font-extrabold text-base text-[#111827]">
                <img src="/assets/logo-icon.png?v=4" alt="Titip Dulu" width="34" height="34" class="w-8 h-8 object-contain rounded-[8px]">
                <span>Titip <span class="text-[#00B65E]">Dulu</span></span>
            </a>
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold <?= $isServer ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-[#EAF2F7] text-[#0B3B5C]' ?>">
                <span class="w-2 h-2 rounded-full <?= $isServer ? 'bg-[#DC2626]' : 'bg-[#00B65E]' ?>"></span>
                <span><?= $isServer ? 'Gangguan' : 'Info' ?> &bull; <?= $statusCode ?></span>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 p-6 sm:p-10 items-center">
            <div class="md:col-span-5 bg-[#F4F6F9] border border-[#E5E9F0] rounded-[18px] p-5 flex flex-col items-center justify-center text-center">
                <img src="/assets/error-maintenance.png?v=1"
                    alt="Titip Squad menjaga keamanan data kamu"
                    width="240" height="240"
                    class="w-full max-w-[230px] aspect-square object-cover rounded-[14px]"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div style="display:none" class="w-20 h-20 rounded-2xl items-center justify-center <?= $isServer ? 'bg-[#FEF2F2] text-[#DC2626]' : 'bg-[#EAF2F7] text-[#0B3B5C]' ?>">
                    <?= td_icon($isServer ? 'alert' : 'shield', 'w-10 h-10') ?>
                </div>
                <p class="mt-3 text-xs font-semibold text-[#5B6578]">Titip Squad selalu menjaga transaksi kamu</p>
            </div>

            <div class="md:col-span-7 space-y-5 text-center md:text-left">
                <div class="space-y-2">
                    <p class="text-xs font-extrabold uppercase tracking-widest <?= $isServer ? 'text-[#DC2626]' : 'text-[#00B65E]' ?>">
                        Error <?= $statusCode ?>
                    </p>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#111827] leading-tight"><?= e($title) ?></h1>
                    <p class="text-sm sm:text-[15px] text-[#5B6578] leading-relaxed"><?= e($desc) ?></p>
                </div>

                <?php if ($isServer): ?>
                    <div class="flex flex-wrap justify-center md:justify-start gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#E8F8F0] text-[#047857]">
                            <?= td_icon('shield', 'w-3.5 h-3.5') ?> Dana Escrow Aman
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EAF2F7] text-[#0B3B5C]">
                            <?= td_icon('check', 'w-3.5 h-3.5') ?> Data Tercatat Utuh
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#FFFBEB] text-[#B45309]">
                            <?= td_icon('clock', 'w-3.5 h-3.5') ?> Pemulihan Otomatis
                        </span>
                    </div>
                <?php endif; ?>

                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2.5 pt-1">
                    <?php if ($isServer): ?>
                        <button type="button" onclick="window.location.reload()" class="td-btn td-btn-emerald">
                            Muat Ulang Halaman
                        </button>
                    <?php endif; ?>
                    <a href="/" class="td-btn <?= $isServer ? 'td-btn-secondary' : 'td-btn-emerald' ?>"><?= e(copy_text('buttons.back_home')) ?></a>
                    <a href="/kontak" class="td-btn td-btn-secondary"><?= e(copy_text('nav.contact')) ?></a>
                </div>
            </div>
        </div>
    </div>
</section>
