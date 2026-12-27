<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$adBal = (int) ($adWallet['balance'] ?? 0);
$sellerAvail = (int) ($sellerWallet['available_balance'] ?? 0);
$isKycVerified = ($user['kyc_status'] ?? '') === 'verified';
$minBid = (int) ($minBid ?? 5000);
$minTopup = (int) ($minTopup ?? 10000);
$activeListings = is_array($activeListings ?? null) ? $activeListings : [];
$campaigns = is_array($campaigns ?? null) ? $campaigns : [];
$topups = is_array($topups ?? null) ? $topups : [];
$leaderboard = is_array($leaderboard ?? null) ? $leaderboard : [];

$statusLabels = [
    'active' => ['Aktif Tayang', 'bg-[#DCFCE7] text-[#166534]'],
    'completed' => ['Selesai', 'bg-[#DBEAFE] text-[#1E40AF]'],
    'cancelled' => ['Dihentikan', 'bg-[#F1F5F9] text-[#5B6578]'],
    'rejected' => ['Dimoderasi', 'bg-[#FEE2E2] text-[#991B1B]'],
];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/iklan',
            'user' => $user,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Iklan &amp; Boost Listing</h1>
                <p class="text-sm text-[#5B6578]">Dorong listing kamu tampil di posisi teratas Beranda dan Kategori Game. Semakin tinggi bid harian, semakin tinggi urutan tampilanmu.</p>
            </div>

            <!-- Ringkasan Saldo Iklan & Dompet Penjual -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]">Saldo Iklan Aktif</p>
                    <p class="text-2xl font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah($adBal)) ?></p>
                    <p class="text-[11px] text-[#5B6578]">Khusus belanja iklan (non-tunai)</p>
                </div>
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]">Total Terpakai</p>
                    <p class="text-2xl font-extrabold text-[#111827]"><?= e(Formatter::rupiah((int) ($adWallet['total_spent'] ?? 0))) ?></p>
                    <p class="text-[11px] text-[#5B6578]">Akumulasi kampanye boost</p>
                </div>
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]">Saldo Dompet Penjual</p>
                    <p class="text-2xl font-extrabold text-[#0B3B5C]"><?= e(Formatter::rupiah($sellerAvail)) ?></p>
                    <p class="text-[11px] text-[#5B6578]">Bisa dipindah ke Saldo Iklan tanpa biaya</p>
                </div>
            </div>

            <!-- Isi Saldo Iklan (2 Cara: BorderPay atau Konversi dari Saldo Dompet) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Cara 1: Top-Up via BorderPay -->
                <div class="lg:col-span-7 td-card p-5 sm:p-6 space-y-4">
                    <div class="pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-base font-bold text-[#111827]">Isi Saldo Iklan (QRIS / VA / E-Wallet)</h2>
                        <p class="text-xs text-[#5B6578]">Pembayaran otomatis terverifikasi lewat BorderPay. Minimal <?= e(Formatter::rupiah($minTopup)) ?>.</p>
                    </div>
                    <form action="/iklan/topup" method="post" class="space-y-4">
                        <?= App\Core\Csrf::field() ?>
                        <div>
                            <label for="ad-topup-amt" class="td-label text-xs">Nominal Isi Saldo (Rp)</label>
                            <div class="td-rupiah-wrap">
                                <span class="td-rupiah-prefix">Rp</span>
                                <input id="ad-topup-amt" type="text" inputmode="numeric" data-rupiah-input name="amount" value="50.000" required class="td-rupiah-input">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="ad-topup-method" class="td-label text-xs">Metode Pembayaran</label>
                                <select id="ad-topup-method" name="method" class="td-input text-sm">
                                    <option value="qris">QRIS (Semua E-Wallet &amp; M-Banking)</option>
                                    <option value="va">Virtual Account Bank (Min. Rp 10.000)</option>
                                    <option value="ewallet">E-Wallet Langsung</option>
                                </select>
                            </div>
                            <div>
                                <label for="ad-topup-bank" class="td-label text-xs">Bank / E-Wallet (jika VA / E-Wallet)</label>
                                <select id="ad-topup-bank" name="bank_code" class="td-input text-sm">
                                    <option value="">Otomatis (untuk QRIS)</option>
                                    <optgroup label="Virtual Account">
                                        <option value="BCA">BCA Virtual Account</option>
                                        <option value="BNI">BNI Virtual Account</option>
                                        <option value="BRI">BRI Virtual Account</option>
                                        <option value="MANDIRI">Mandiri Virtual Account</option>
                                        <option value="PERMATA">Permata Virtual Account</option>
                                        <option value="CIMB">CIMB Niaga Virtual Account</option>
                                        <option value="BSI">BSI Virtual Account</option>
                                    </optgroup>
                                    <optgroup label="E-Wallet">
                                        <option value="DANA">DANA</option>
                                        <option value="OVO">OVO</option>
                                        <option value="SHOPEEPAY">ShopeePay</option>
                                        <option value="GOPAY">GoPay</option>
                                        <option value="LINKAJA">LinkAja</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="td-btn td-btn-emerald w-full sm:w-auto text-xs px-5">
                            Lanjutkan ke Pembayaran
                        </button>
                    </form>
                </div>

                <!-- Cara 2: Konversi 1 Klik dari Saldo Dompet Penjual -->
                <div class="lg:col-span-5 td-card p-5 sm:p-6 space-y-4">
                    <div class="pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-base font-bold text-[#111827]">Pindah dari Saldo Dompet</h2>
                        <p class="text-xs text-[#5B6578]">Pakai hasil penjualan yang sudah cair tanpa biaya transfer bank (Rp 0).</p>
                    </div>
                    <form action="/iklan/transfer-dompet" method="post" class="space-y-4" data-confirm="Pindahkan saldo tersedia dari Dompet Penjual ke Saldo Iklan? Saldo Iklan bersifat non-tunai.">
                        <?= App\Core\Csrf::field() ?>
                        <div>
                            <label for="ad-xfer-amt" class="td-label text-xs">Nominal Konversi (tersedia <?= e(Formatter::rupiah($sellerAvail)) ?>)</label>
                            <div class="td-rupiah-wrap">
                                <span class="td-rupiah-prefix">Rp</span>
                                <input id="ad-xfer-amt" type="text" inputmode="numeric" data-rupiah-input name="amount" value="<?= $sellerAvail >= $minTopup ? (string) min(50000, $sellerAvail) : '' ?>" placeholder="Minimal 10.000" required class="td-rupiah-input" <?= $sellerAvail < $minTopup ? 'disabled' : '' ?>>
                            </div>
                        </div>
                        <button type="submit" class="td-btn td-btn-primary w-full text-xs" <?= $sellerAvail < $minTopup ? 'disabled' : '' ?>>
                            <?= $sellerAvail >= $minTopup ? 'Pindahkan ke Saldo Iklan' : 'Saldo Dompet Belum Mencukupi' ?>
                        </button>
                        <p class="text-[11px] text-[#5B6578] leading-relaxed">Hanya saldo tersedia (bukan masa tunggu H+5) yang dapat dikonversi ke Saldo Iklan.</p>
                    </form>
                </div>
            </div>

            <!-- Form Pasang Boost Listing (Bidding Harian) -->
            <div class="td-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-[#111827]">Pasang Boost Listing (Lelang Bid Harian)</h2>
                        <p class="text-xs text-[#5B6578]">Sisa hari penuh otomatis dikembalikan ke Saldo Iklan jika item terjual sebelum durasi berakhir.</p>
                    </div>
                    <span class="td-badge bg-[#E8F8F0] text-[#008A45] text-xs shrink-0">Min. <?= e(Formatter::rupiah($minBid)) ?>/hari</span>
                </div>

                <?php if (!$isKycVerified): ?>
                    <div class="rounded-[12px] bg-[#FFFBEB] border border-[#FCD34D] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#78350F]">
                        <span>Hanya penjual terverifikasi KYC yang dapat mengiklankan listing.</span>
                        <a href="/akun/kyc" class="td-btn td-btn-emerald text-xs min-h-[36px] shrink-0">Verifikasi KYC Sekarang</a>
                    </div>
                <?php elseif (empty($activeListings)): ?>
                    <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#5B6578]">
                        <span>Kamu belum memiliki listing aktif untuk di-boost.</span>
                        <a href="/jual/baru" class="td-btn td-btn-emerald text-xs min-h-[36px] shrink-0">Buat Listing Baru</a>
                    </div>
                <?php else: ?>
                    <?php if (!empty($leaderboard)): ?>
                        <div class="rounded-[12px] bg-[#EAF2F7] border border-[#C6DCEB] p-3.5 space-y-1.5 text-xs">
                            <p class="font-bold text-[#0B3B5C]">Acuan Bid Aktif Tertinggi Saat Ini (Anonim):</p>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($leaderboard as $idx => $lb): ?>
                                    <span class="px-2.5 py-1 rounded-full bg-white text-[#111827] font-semibold border border-[#C6DCEB]">
                                        #<?= $idx + 1 ?> <?= e((string) $lb['game_name']) ?>: <strong class="text-[#008A45]"><?= e(Formatter::rupiah((int) $lb['bid_per_day'])) ?>/hari</strong>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="/iklan/kampanye" method="post" class="space-y-4">
                        <?= App\Core\Csrf::field() ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ad-listing" class="td-label text-xs">Pilih Listing Aktif *</label>
                                <select id="ad-listing" name="listing_id" required class="td-input text-sm">
                                    <?php foreach ($activeListings as $al): ?>
                                        <option value="<?= (int) $al['id'] ?>">
                                            [<?= e((string) $al['game_name']) ?>] <?= e((string) $al['title']) ?> (<?= e(Formatter::rupiah((int) $al['price'])) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="ad-placement" class="td-label text-xs">Lokasi Tayang *</label>
                                <select id="ad-placement" name="placement" class="td-input text-sm">
                                    <option value="both">Beranda + Kategori Game &amp; Jelajah (Direkomendasikan)</option>
                                    <option value="category">Kategori Game &amp; Jelajah saja</option>
                                    <option value="home">Beranda saja</option>
                                </select>
                            </div>
                            <div>
                                <label for="ad-bid" class="td-label text-xs">Bid per Hari (semakin besar = semakin di atas) *</label>
                                <div class="td-rupiah-wrap">
                                    <span class="td-rupiah-prefix">Rp</span>
                                    <input id="ad-bid" type="text" inputmode="numeric" data-rupiah-input name="bid_per_day" value="<?= e(number_format($minBid, 0, ',', '.')) ?>" required class="td-rupiah-input">
                                </div>
                            </div>
                            <div>
                                <label for="ad-dur" class="td-label text-xs">Durasi Tayang *</label>
                                <select id="ad-dur" name="duration_days" class="td-input text-sm">
                                    <option value="1">1 Hari</option>
                                    <option value="3" selected>3 Hari</option>
                                    <option value="7">7 Hari</option>
                                    <option value="14">14 Hari</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#E5E9F0]">
                            <p class="text-xs text-[#5B6578]">Total anggaran = Bid per hari x Durasi (dipotong langsung dari Saldo Iklan).</p>
                            <button type="submit" class="td-btn td-btn-emerald text-xs px-5 whitespace-nowrap">
                                Aktifkan Boost Sekarang
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Daftar Kampanye Saya -->
            <div class="td-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E9F0]">
                    <h2 class="text-base font-bold text-[#111827]">Kampanye Boost Saya</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0] text-xs">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Listing</th>
                                <th class="px-4 py-3 font-semibold">Bid &amp; Durasi</th>
                                <th class="px-4 py-3 font-semibold">Performa</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9F0]">
                            <?php if (empty($campaigns)): ?>
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-[#5B6578]">Belum ada kampanye boost. Mulai pasang iklan di atas untuk menjangkau lebih banyak pembeli.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($campaigns as $c): ?>
                                    <?php
                                    $st = (string) ($c['status'] ?? 'active');
                                    [$stLbl, $stCls] = $statusLabels[$st] ?? [$st, 'bg-[#F1F5F9] text-[#5B6578]'];
                                    $imp = (int) ($c['impressions_count'] ?? 0);
                                    $clk = (int) ($c['clicks_count'] ?? 0);
                                    $ctr = $imp > 0 ? round(($clk / $imp) * 100, 1) : 0.0;
                                    ?>
                                    <tr>
                                        <td class="px-4 py-3">
                                            <a href="/listing/<?= (int) $c['listing_id'] ?>" class="font-bold text-sm text-[#111827] hover:text-[#00B65E] line-clamp-1">
                                                <?= e((string) $c['listing_title']) ?>
                                            </a>
                                            <p class="text-[11px] text-[#5B6578]"><?= e((string) $c['game_name']) ?> · Berakhir <?= e(Formatter::datetime((string) $c['ends_at'])) ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                                            <p class="font-bold text-[#008A45]"><?= e(Formatter::rupiah((int) $c['bid_per_day'])) ?>/hari</p>
                                            <p class="text-[#5B6578]"><?= (int) $c['duration_days'] ?> hari · Total <?= e(Formatter::rupiah((int) $c['total_budget'])) ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                                            <p class="font-semibold text-[#111827]"><?= $imp ?> tayang · <?= $clk ?> klik</p>
                                            <p class="text-[#5B6578]">CTR <?= number_format($ctr, 1) ?>%</p>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="td-badge text-[11px] <?= e($stCls) ?>"><?= e($stLbl) ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <?php if ($st === 'active'): ?>
                                                <form action="/iklan/kampanye/<?= (int) $c['id'] ?>/henti" method="post" data-confirm="Hentikan kampanye ini? Sisa hari penuh akan dikembalikan ke Saldo Iklan." class="inline">
                                                    <?= App\Core\Csrf::field() ?>
                                                    <button type="submit" class="td-btn td-btn-danger text-xs min-h-[34px] px-3">Hentikan</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-[#5B6578]">
                                                    <?= (int) ($c['refunded_amount'] ?? 0) > 0 ? 'Refund ' . e(Formatter::rupiah((int) $c['refunded_amount'])) : 'Selesai' ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Riwayat Top-Up Saldo Iklan -->
            <?php if (!empty($topups)): ?>
                <div class="td-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-[#E5E9F0]">
                        <h2 class="text-base font-bold text-[#111827]">Riwayat Pengisian Saldo Iklan</h2>
                    </div>
                    <div class="divide-y divide-[#E5E9F0] text-xs">
                        <?php foreach ($topups as $tp): ?>
                            <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-bold text-[#111827]">
                                        <?= ($tp['source'] ?? '') === 'wallet_transfer' ? 'Konversi dari Saldo Dompet' : 'Top-Up BorderPay (' . strtoupper((string) ($tp['payment_channel'] ?? 'qris')) . ')' ?>
                                    </p>
                                    <p class="text-[#5B6578]"><?= e(Formatter::datetime((string) $tp['created_at'])) ?> · <span class="font-mono"><?= e((string) $tp['reference']) ?></span></p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-bold text-sm text-[#00B65E]">+<?= e(Formatter::rupiah((int) $tp['amount'])) ?></span>
                                    <?php if (($tp['status'] ?? '') === 'pending'): ?>
                                        <a href="/iklan/topup/<?= (int) $tp['id'] ?>" class="td-btn td-btn-emerald text-xs min-h-[32px] px-3">Bayar</a>
                                    <?php else: ?>
                                        <span class="td-badge <?= ($tp['status'] ?? '') === 'paid' ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#5B6578]' ?>">
                                            <?= e(strtoupper((string) $tp['status'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
