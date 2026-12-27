<?php
declare(strict_types=1);

$sections = is_array($sections ?? null) ? $sections : (new App\Services\LegalDocumentService())->cookieSections();
?>

<section class="td-container py-8 sm:py-12 space-y-6">
    <div class="td-page-header-row">
        <div class="td-page-header">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14213D]"><?= e(rtrim(copy_text('legal.cookies_title'), '.')) ?></h1>
            <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed">
                Penjelasan singkat mengenai cookie wajib dan cookie analitik opsional yang berjalan di Titip Dulu
            </p>
        </div>
        <button
            type="button"
            onclick="(function(){try{localStorage.removeItem('td_cookie_consent_v1');document.cookie='td_cookie_consent=; Max-Age=0; path=/';}catch(e){}location.reload();})()"
            class="td-btn td-btn-secondary text-xs min-h-[40px] px-4 shrink-0 self-start"
        >
            Atur Ulang Pilihan Cookie
        </button>
    </div>

    <div class="td-doc-grid">
        <aside class="td-card td-doc-toc">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Daftar Isi</p>
            <nav aria-label="Daftar isi kebijakan cookie">
                <?php foreach ($sections as $sec): ?>
                    <a href="#cookie-<?= e((string) $sec['id']) ?>" class="td-doc-toc-link">
                        <span class="font-bold text-[#14213D] shrink-0"><?= (int) $sec['number'] ?>.</span>
                        <span><?= e((string) $sec['heading']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>

        <div class="td-card td-doc-article">
            <?php foreach ($sections as $sec): ?>
                <article id="cookie-<?= e((string) $sec['id']) ?>" class="td-doc-section">
                    <h2 class="text-lg sm:text-xl font-bold text-[#14213D]">
                        <?= (int) $sec['number'] ?>. <?= e((string) $sec['heading']) ?>
                    </h2>
                    <?php foreach (($sec['paragraphs'] ?? []) as $p): ?>
                        <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed"><?= e((string) $p) ?></p>
                    <?php endforeach; ?>
                    <?php if (!empty($sec['bullets'])): ?>
                        <ul class="list-disc pl-5 space-y-1.5 text-sm text-[#5B6578] leading-relaxed">
                            <?php foreach ($sec['bullets'] as $b): ?>
                                <li><?= e((string) $b) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
