<?php
declare(strict_types=1);
App\Core\View::partial('icons');

$currentLang = App\Core\Copy::lang();
$popularGameLinks = [
    ['/game/ingress', 'Ingress'],
    ['/game/mobile-legends', 'Mobile Legends'],
    ['/game/roblox', 'Roblox'],
    ['/game/valorant', 'Valorant'],
    ['/game/dota-2', 'Dota 2'],
    ['/game/growtopia', 'Growtopia'],
];
?>
<footer class="mt-16 bg-white border-t border-[#E3E7EE]">
    <div class="td-container py-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
            <div class="lg:col-span-4 space-y-3.5">
                <a href="/" aria-label="<?= e(copy_text('brand.name')) ?>" class="inline-flex items-center">
                    <img src="/assets/logo-icon.png?v=4" alt="<?= e(copy_text('brand.name')) ?>" width="44" height="44" class="w-11 h-11 object-contain">
                </a>
                <p class="text-sm font-semibold text-[#111827]">
                    <?= e(copy_text('brand.tagline')) ?>
                </p>
                <p class="text-xs sm:text-sm text-[#5B6578] max-w-sm leading-relaxed">
                    <?= e(copy_text('brand.disclaimer')) ?>
                </p>
            </div>

            <div class="lg:col-span-8 td-footer-links">
                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">
                        <?= e(copy_text('footer.col_games')) ?>
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <?php foreach ($popularGameLinks as [$href, $label]): ?>
                            <li><a href="<?= e($href) ?>" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">
                        <?= e(copy_text('footer.col_platform')) ?>
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li><a href="/katalog" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('nav.catalog')) ?></a></li>
                        <li><a href="/jelajah" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('nav.browse')) ?></a></li>
                        <li><a href="/panduan" class="text-[#14213D] hover:text-[#00B65E] transition-colors">Panduan &amp; Tips Aman</a></li>
                        <li><a href="/cara-kerja" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('nav.how_it_works')) ?></a></li>
                        <li><a href="/biaya" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('nav.fees')) ?></a></li>
                        <li><a href="/faq" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('nav.faq')) ?></a></li>
                        <li><a href="/kontak" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('nav.contact')) ?></a></li>
                    </ul>
                </div>

                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">
                        <?= e(copy_text('footer.col_legal')) ?>
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li><a href="/syarat-ketentuan" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('footer.terms')) ?></a></li>
                        <li><a href="/kebijakan-privasi" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('footer.privacy')) ?></a></li>
                        <li><a href="/kebijakan-cookie" class="text-[#14213D] hover:text-[#00B65E] transition-colors"><?= e(copy_text('legal.cookies_title')) ?></a></li>
                        <li>
                            <button type="button" data-open-cookie-consent class="text-left text-[#14213D] hover:text-[#00B65E] transition-colors">
                                <?= e(copy_text('cookie_banner.manage_link')) ?>
                            </button>
                        </li>
                    </ul>
                    <div class="pt-2 space-y-1.5 text-xs text-[#5B6578]">
                        <p class="flex items-start gap-2">
                            <span class="mt-0.5 shrink-0 text-[#00B65E]"><?= td_icon('clock', 'w-3.5 h-3.5') ?></span>
                            <span><?= e(copy_text('footer.operational_hours')) ?></span>
                        </p>
                        <p class="flex items-start gap-2">
                            <span class="mt-0.5 shrink-0 text-[#00B65E]"><?= td_icon('wallet', 'w-3.5 h-3.5') ?></span>
                            <span><?= e(copy_text('footer.currency_note')) ?></span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] px-4 py-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5 text-xs">
                <span class="mt-0.5 shrink-0 text-[#00B65E]"><?= td_icon('shield', 'w-4 h-4') ?></span>
                <div class="space-y-0.5">
                    <p class="font-bold text-[#111827]"><?= e(copy_text('footer.kemendag_title')) ?></p>
                    <p class="text-[#5B6578]"><?= e(copy_text('footer.kemendag_agency')) ?></p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs font-bold text-[#111827] shrink-0">
                <span class="w-7 h-7 rounded-full bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                    <?= td_icon('phone', 'w-3.5 h-3.5') ?>
                </span>
                <span>WhatsApp: <span class="font-mono">0853-1111-1010</span></span>
            </div>
        </div>

        <div class="mt-6 pt-6 border-t border-[#E3E7EE] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <p class="text-xs text-[#5B6578]">
                &copy; <?= date('Y') ?> <?= e(copy_text('brand.copyright')) ?>
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center p-1 rounded-[10px] bg-[#F4F6F9] border border-[#E5E9F0]" data-theme-switcher role="group" aria-label="<?= e(copy_text('footer.theme_label')) ?>">
                    <button
                        type="button"
                        data-theme-choice="system"
                        title="<?= e(copy_text('footer.theme_auto')) ?>"
                        aria-label="<?= e(copy_text('footer.theme_auto')) ?>"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-[8px] text-[#5B6578] transition-colors duration-150"
                    >
                        <?= td_icon('monitor', 'w-4 h-4') ?>
                    </button>
                    <button
                        type="button"
                        data-theme-choice="light"
                        title="<?= e(copy_text('footer.theme_light')) ?>"
                        aria-label="<?= e(copy_text('footer.theme_light')) ?>"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-[8px] text-[#5B6578] transition-colors duration-150"
                    >
                        <?= td_icon('sun', 'w-4 h-4') ?>
                    </button>
                    <button
                        type="button"
                        data-theme-choice="dark"
                        title="<?= e(copy_text('footer.theme_dark')) ?>"
                        aria-label="<?= e(copy_text('footer.theme_dark')) ?>"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-[8px] text-[#5B6578] transition-colors duration-150"
                    >
                        <?= td_icon('moon', 'w-4 h-4') ?>
                    </button>
                </div>

                <div class="inline-flex items-center gap-1 p-1 rounded-[10px] bg-[#F4F6F9] border border-[#E5E9F0]" role="group" aria-label="<?= e(copy_text('footer.lang_label')) ?>">
                    <span class="pl-2 pr-1 text-[#5B6578]"><?= td_icon('globe', 'w-4 h-4') ?></span>
                    <a
                        href="/lang/id"
                        class="inline-flex items-center justify-center px-2.5 h-9 rounded-[8px] text-xs font-bold transition-colors duration-150 <?= $currentLang === 'id' ? 'bg-[#00B65E] text-white' : 'text-[#5B6578] hover:text-[#111827]' ?>"
                    >ID</a>
                    <a
                        href="/lang/en"
                        class="inline-flex items-center justify-center px-2.5 h-9 rounded-[8px] text-xs font-bold transition-colors duration-150 <?= $currentLang === 'en' ? 'bg-[#00B65E] text-white' : 'text-[#5B6578] hover:text-[#111827]' ?>"
                    >EN</a>
                </div>
            </div>
        </div>
    </div>
</footer>
