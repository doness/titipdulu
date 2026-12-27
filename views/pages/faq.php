<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$faqItems = is_array($faqItems ?? null) ? $faqItems : (new App\Services\LegalDocumentService())->faqItems();
?>

<section class="td-container py-8 sm:py-12 space-y-6">
    <div class="td-page-header-row">
        <div class="td-page-header">
            <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14213D]"><?= e(rtrim(copy_text('faq.title'), '.')) ?></h1>
            <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed">
                Jawaban singkat untuk pertanyaan yang paling sering ditanyakan soal rekber, pembayaran, penarikan, dan keamanan transaksi
            </p>
        </div>

        <div class="td-faq-search-wrap shrink-0">
            <label for="faq-search-input" class="sr-only">Cari pertanyaan FAQ</label>
            <span class="td-faq-search-icon">
                <?= td_icon('search', 'w-4 h-4') ?>
            </span>
            <input
                id="faq-search-input"
                type="search"
                placeholder="Cari topik, misal QRIS, sengketa, saldo..."
                class="td-input td-faq-search-input text-sm"
            >
        </div>
    </div>

    <div class="td-callout-warn space-y-1.5">
        <div class="flex items-center gap-2 td-callout-title-warn">
            <?= td_icon('alert', 'w-5 h-5 shrink-0') ?>
            <h2 class="text-sm sm:text-base font-bold"><?= e(rtrim(copy_text('home.risk_box_title'), '.')) ?></h2>
        </div>
        <p class="text-xs sm:text-sm leading-relaxed"><?= e(rtrim(copy_text('home.risk_box_body'), '.')) ?></p>
    </div>

    <div class="td-card p-5 sm:p-8 divide-y divide-[#E3E7EE]" id="td-faq-list" data-faq-accordion>
        <?php foreach ($faqItems as $index => $item): ?>
            <details name="td-faq" data-faq-item class="py-4 group" <?= $index === 0 ? 'open' : '' ?>>
                <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-bold text-sm sm:text-base text-[#14213D] min-h-[44px]">
                    <span class="flex flex-wrap items-center gap-2">
                        <?php if (!empty($item['category'])): ?>
                            <span class="td-ubadge td-ubadge-slate text-[10px]"><?= e((string) $item['category']) ?></span>
                        <?php endif; ?>
                        <span><?= e((string) $item['q']) ?></span>
                    </span>
                    <span class="text-[#5B6578] shrink-0 group-open:rotate-180 transition-transform duration-150">
                        <?= td_icon('chevron-down', 'w-5 h-5') ?>
                    </span>
                </summary>
                <p class="mt-2.5 text-xs sm:text-sm text-[#5B6578] leading-relaxed max-w-3xl">
                    <?= e((string) $item['a']) ?>
                </p>
            </details>
        <?php endforeach; ?>
        <p id="faq-empty-msg" class="hidden py-8 text-center text-sm text-[#5B6578]">
            Pertanyaan yang kamu cari belum ketemu. Coba tanya langsung ke admin lewat Live Chat atau halaman Kontak
        </p>
    </div>

    <div class="td-card td-cta-bar">
        <div class="space-y-1">
            <h2 class="text-base sm:text-lg font-bold text-[#14213D]">Masih ada yang mau ditanyakan</h2>
            <p class="text-xs sm:text-sm text-[#5B6578]">Tim admin Titip Dulu siap bantu kalau ada kendala transaksi atau pertanyaan kerja sama</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="/bantuan-chat" data-open-support-chat class="td-btn td-btn-emerald text-xs sm:text-sm px-5">Buka Live Chat</a>
            <a href="/kontak" class="td-btn td-btn-secondary text-xs sm:text-sm px-5">Kirim Pesan</a>
        </div>
    </div>
</section>

<script>
(function () {
  var inp = document.getElementById("faq-search-input");
  var list = document.getElementById("td-faq-list");
  var empty = document.getElementById("faq-empty-msg");
  if (!inp || !list) return;
  inp.addEventListener("input", function () {
    var q = String(inp.value || "").trim().toLowerCase();
    var items = list.querySelectorAll("[data-faq-item]");
    var shown = 0;
    items.forEach(function (el) {
      var match = q === "" || el.textContent.toLowerCase().indexOf(q) !== -1;
      el.classList.toggle("hidden", !match);
      if (match) shown++;
    });
    if (empty) empty.classList.toggle("hidden", shown > 0);
  });
})();
</script>
