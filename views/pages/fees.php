<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$f = is_array($feesData ?? null) ? $feesData : (new App\Services\LegalDocumentService())->feesData();
$tierEnabled = !empty($f['tier_enabled']) && !empty($f['tier_plans']);
$tierPlans = is_array($f['tier_plans'] ?? null) ? $f['tier_plans'] : [];
$adsEnabled = !empty($f['ads_enabled']);
$exampleRows = is_array($f['example_rows'] ?? null) ? $f['example_rows'] : [];

$sellerHeadline = $tierEnabled
    ? (end($tierPlans)['fee_label'] . ' sampai ' . reset($tierPlans)['fee_label'])
    : ($f['seller_flat_percent'] . '%');
?>

<section class="td-container py-8 sm:py-12 space-y-8">
    <div class="td-page-header">
        <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14213D]"><?= e(rtrim(copy_text('fees.title'), '.')) ?></h1>
        <p class="text-sm sm:text-base text-[#5B6578] leading-relaxed">
            Tidak ada biaya tersembunyi. Semua rincian biaya proteksi rekber, potongan penjual, kanal pembayaran, dan penarikan tampil jelas sebelum kamu checkout
        </p>
    </div>

    <!-- Kartu Ringkasan Biaya Pembeli & Penjual (Live dari Settings) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="td-card p-6 space-y-2.5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Biaya Proteksi Pembeli</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-[#0B3B5C]">
                <?= $f['fee_payer'] === 'seller' ? 'Rp 0 (Gratis)' : e((string) $f['buyer_fee_label']) ?>
            </p>
            <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed">
                <?php if ($f['fee_payer'] === 'seller'): ?>
                    Pembeli tidak dikenakan biaya proteksi tambahan (seluruh biaya layanan ditanggung penjual).
                <?php else: ?>
                    Minimal <strong><?= e(Formatter::rupiah((int) $f['buyer_fee_min'])) ?></strong> dan maksimal <strong><?= e(Formatter::rupiah((int) $f['buyer_fee_max'])) ?></strong> per transaksi, di luar biaya kanal pembayaran (QRIS / Virtual Account).
                <?php endif; ?>
            </p>
        </div>

        <div class="td-card p-6 space-y-2.5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">
                <?= $tierEnabled ? 'Potongan Komisi Penjual (3-Tier Berjenjang)' : 'Potongan Komisi Penjual' ?>
            </p>
            <p class="text-2xl sm:text-3xl font-extrabold text-[#008A45]">
                <?= $f['fee_payer'] === 'buyer' ? 'Rp 0 (Gratis)' : e($sellerHeadline) ?>
            </p>
            <p class="text-xs sm:text-sm text-[#5B6578] leading-relaxed">
                <?php if ($f['fee_payer'] === 'buyer'): ?>
                    Penjual menerima 100% dari harga item yang terjual.
                <?php elseif ($tierEnabled): ?>
                    Potongan otomatis mengecil seiring kenaikan tier penjual, dengan batas minimal <strong><?= e(Formatter::rupiah((int) $f['seller_min'])) ?></strong> dan maksimal <strong><?= e(Formatter::rupiah((int) $f['seller_max'])) ?></strong> per transaksi.
                <?php else: ?>
                    Tarif flat <strong><?= (int) $f['seller_flat_percent'] ?>%</strong> dari harga produk, minimal <strong><?= e(Formatter::rupiah((int) $f['seller_min'])) ?></strong> dan maksimal <strong><?= e(Formatter::rupiah((int) $f['seller_max'])) ?></strong> per transaksi.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($tierEnabled): ?>
        <!-- Seksi 3-Tier Penjual (Hanya Tampil Jika Aktif di Admin) -->
        <div class="td-card p-6 space-y-5">
            <div class="space-y-1">
                <h2 class="text-lg sm:text-xl font-bold text-[#14213D]">Skema 3-Tier Penjual</h2>
                <p class="text-xs sm:text-sm text-[#5B6578]">Semakin banyak transaksi sukses dan semakin tinggi reputasi tokomu, semakin hemat potongan komisi yang kamu bayar.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($tierPlans as $tp): ?>
                    <div class="rounded-[12px] border border-[#E5E9F0] bg-[#FAFBFD] p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="td-ubadge td-ubadge-tier-<?= e((string) $tp['badge_style']) ?>">
                                    <?= td_icon('star-filled', 'w-3 h-3') ?>
                                    <span><?= e((string) $tp['name']) ?></span>
                                </span>
                                <span class="text-xl font-extrabold text-[#008A45]"><?= e((string) $tp['fee_label']) ?></span>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed"><?= e((string) $tp['description']) ?></p>
                        </div>
                        <ul class="pt-3 border-t border-[#E5E9F0] space-y-1 text-xs text-[#14213D]">
                            <li>KYC Terverifikasi: <strong><?= !empty($tp['require_kyc']) ? 'Wajib' : 'Opsional' ?></strong></li>
                            <li>Min. Transaksi Sukses: <strong><?= (int) $tp['min_sales'] ?> pesanan</strong></li>
                            <?php if ((float) $tp['min_rating'] > 0): ?>
                                <li>Min. Rating Pembeli: <strong><?= number_format((float) $tp['min_rating'], 2) ?></strong></li>
                            <?php endif; ?>
                            <?php if ((float) $tp['max_dispute_rate'] < 100): ?>
                                <li>Maks. Rasio Sengketa: <strong>&lt;= <?= e((string) $tp['max_dispute_rate']) ?>%</strong></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Kalkulator Simulasi Biaya Interaktif -->
    <div class="td-card p-6 space-y-5" id="td-fee-calc-box">
        <div class="space-y-1">
            <h2 class="text-lg font-bold text-[#14213D]">Simulasi Hitung Biaya Transaksi</h2>
            <p class="text-xs sm:text-sm text-[#5B6578]">Masukkan harga produk (antara <?= e(Formatter::rupiah((int) $f['min_order_amount'])) ?> sampai <?= e(Formatter::rupiah((int) $f['max_order_amount'])) ?>) untuk melihat rincian otomatis.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="fee-sim-price" class="td-label">Harga Produk (Rp)</label>
                <div class="td-rupiah-wrap">
                    <span class="td-rupiah-prefix">Rp</span>
                    <input id="fee-sim-price" type="text" inputmode="numeric" data-rupiah-input value="250.000" class="td-rupiah-input">
                </div>
            </div>
            <?php if ($tierEnabled): ?>
                <div>
                    <label for="fee-sim-tier" class="td-label">Pilih Tier Penjual</label>
                    <select id="fee-sim-tier" class="td-input">
                        <?php foreach ($tierPlans as $tp): ?>
                            <option value="<?= (int) $tp['fee_bps'] ?>"><?= e((string) $tp['name']) ?> (<?= e((string) $tp['fee_label']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="td-fees-sim-grid">
            <div class="td-store-stat-box">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Biaya Pembeli</p>
                <p id="sim-buyer-fee" class="mt-1 text-base font-extrabold text-[#14213D]">Rp 0</p>
            </div>
            <div class="td-store-stat-box">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Total Bayar Pembeli</p>
                <p id="sim-buyer-total" class="mt-1 text-base font-extrabold text-[#0B3B5C]">Rp 0</p>
            </div>
            <div class="td-store-stat-box">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Potongan Penjual</p>
                <p id="sim-seller-fee" class="mt-1 text-base font-extrabold text-[#14213D]">Rp 0</p>
            </div>
            <div class="td-store-stat-box">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5B6578]">Terima Bersih Penjual</p>
                <p id="sim-seller-net" class="mt-1 text-base font-extrabold text-[#008A45]">Rp 0</p>
            </div>
        </div>
    </div>

    <!-- Tabel Contoh Simulasi Nominal -->
    <div class="td-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E3E7EE]">
            <h2 class="text-lg font-bold text-[#14213D]">Contoh Rincian per Nominal Transaksi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-[#F7F8FA] text-[#5B6578] border-b border-[#E3E7EE]">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Harga Produk</th>
                        <th class="px-5 py-3.5 font-semibold">Biaya Pembeli</th>
                        <th class="px-5 py-3.5 font-semibold">Total Pembeli</th>
                        <?php if ($tierEnabled): ?>
                            <?php foreach ($tierPlans as $tp): ?>
                                <th class="px-5 py-3.5 font-semibold">Bersih <?= e((string) $tp['name']) ?> (<?= e((string) $tp['fee_label']) ?>)</th>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <th class="px-5 py-3.5 font-semibold">Potongan Penjual</th>
                            <th class="px-5 py-3.5 font-semibold">Terima Bersih Penjual</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3E7EE]">
                    <?php foreach ($exampleRows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5 font-semibold text-[#14213D]"><?= e(Formatter::rupiah((int) $row['price'])) ?></td>
                            <td class="px-5 py-3.5 text-[#5B6578]"><?= e(Formatter::rupiah((int) $row['buyer_fee'])) ?></td>
                            <td class="px-5 py-3.5 font-bold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $row['buyer_total'])) ?></td>
                            <?php if ($tierEnabled): ?>
                                <?php foreach ($tierPlans as $tp): ?>
                                    <?php $tNet = (int) ($row['tiers'][$tp['code']]['net'] ?? 0); ?>
                                    <td class="px-5 py-3.5 font-bold text-[#008A45]"><?= e(Formatter::rupiah($tNet)) ?></td>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <td class="px-5 py-3.5 text-[#5B6578]"><?= e(Formatter::rupiah((int) $row['seller_fee'])) ?></td>
                                <td class="px-5 py-3.5 font-bold text-[#008A45]"><?= e(Formatter::rupiah((int) $row['seller_net'])) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kanal Pembayaran, Penarikan, & Iklan Boost (Kondisional) -->
    <div class="grid grid-cols-1 <?= $adsEnabled ? 'md:grid-cols-3' : 'md:grid-cols-2' ?> gap-5">
        <div class="td-card p-6 space-y-2">
            <h2 class="text-base font-bold text-[#14213D]">Biaya Kanal Pembayaran</h2>
            <ul class="text-xs sm:text-sm text-[#5B6578] space-y-1.5 list-disc pl-4 leading-relaxed">
                <li><strong>QRIS</strong>: biaya kanal sekitar <strong><?= e((string) $f['qris_fee_percent']) ?>%</strong>, aktif 24 jam otomatis.</li>
                <li><strong>Virtual Account (VA)</strong>: biaya tetap <strong><?= e(Formatter::rupiah((int) $f['va_fee_flat'])) ?></strong> per transaksi (otomatis tersedia untuk nominal Rp 10.000 ke atas).</li>
            </ul>
        </div>

        <div class="td-card p-6 space-y-2">
            <h2 class="text-base font-bold text-[#14213D]">Penarikan Saldo Penjual</h2>
            <ul class="text-xs sm:text-sm text-[#5B6578] space-y-1.5 list-disc pl-4 leading-relaxed">
                <li>Minimal penarikan: <strong><?= e(Formatter::rupiah((int) $f['withdraw_min_amount'])) ?></strong> ke rekening bank atau e-wallet terdaftar.</li>
                <li>Biaya admin penarikan: <strong><?= (int) $f['withdraw_fee_amount'] > 0 ? e(Formatter::rupiah((int) $f['withdraw_fee_amount'])) : 'Gratis (Rp 0)' ?></strong>.</li>
                <li>Masa tunggu pengamanan dana sebelum cair: <strong><?= (int) $f['hold_hours'] ?> jam</strong> setelah pesanan selesai.</li>
            </ul>
        </div>

        <?php if ($adsEnabled): ?>
            <div class="td-card p-6 space-y-2">
                <h2 class="text-base font-bold text-[#14213D]">Iklan &amp; Boost Listing</h2>
                <ul class="text-xs sm:text-sm text-[#5B6578] space-y-1.5 list-disc pl-4 leading-relaxed">
                    <li>Menggunakan <strong>Saldo Iklan</strong> terpisah dengan sistem bidding harian mulai <strong><?= e(Formatter::rupiah((int) $f['ad_min_bid'])) ?>/hari</strong>.</li>
                    <li>Semakin tinggi bid harian, semakin atas posisi listing di beranda atau kategori.</li>
                    <li>Jika kampanye dihentikan lebih awal, sisa hari penuh kembali ke Saldo Iklan.</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
(function () {
  var priceInp = document.getElementById("fee-sim-price");
  var tierSel = document.getElementById("fee-sim-tier");
  if (!priceInp) return;

  var cfg = <?= json_encode([
      'fee_payer' => $f['fee_payer'],
      'buyer_bps' => (int) $f['buyer_fee_bps'],
      'buyer_min' => (int) $f['buyer_fee_min'],
      'buyer_max' => (int) $f['buyer_fee_max'],
      'seller_flat_bps' => (int) $f['seller_flat_bps'],
      'seller_min' => (int) $f['seller_min'],
      'seller_max' => (int) $f['seller_max'],
  ]) ?>;

  function fmt(n) {
    return "Rp " + String(Math.max(0, Math.round(n))).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  }
  function clampFee(amt, bps, minV, maxV) {
    if (amt <= 0) return 0;
    var f = Math.max(minV, Math.floor((amt * bps) / 10000));
    if (maxV > 0) f = Math.min(maxV, f);
    return f;
  }
  function updateSim() {
    var amt = parseInt(String(priceInp.value || "").replace(/\D+/g, ""), 10) || 0;
    var sBps = tierSel ? (parseInt(tierSel.value, 10) || cfg.seller_flat_bps) : cfg.seller_flat_bps;
    var bFee = cfg.fee_payer === "seller" ? 0 : clampFee(amt, cfg.buyer_bps, cfg.buyer_min, cfg.buyer_max);
    var sFee = cfg.fee_payer === "buyer" ? 0 : Math.min(amt, clampFee(amt, sBps, cfg.seller_min, cfg.seller_max));
    var elBF = document.getElementById("sim-buyer-fee");
    var elBT = document.getElementById("sim-buyer-total");
    var elSF = document.getElementById("sim-seller-fee");
    var elSN = document.getElementById("sim-seller-net");
    if (elBF) elBF.textContent = fmt(bFee);
    if (elBT) elBT.textContent = fmt(amt + bFee);
    if (elSF) elSF.textContent = fmt(sFee);
    if (elSN) elSN.textContent = fmt(Math.max(0, amt - sFee));
  }

  priceInp.addEventListener("input", updateSim);
  if (tierSel) tierSel.addEventListener("change", updateSim);
  updateSim();
})();
</script>
