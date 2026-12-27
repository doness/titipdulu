<?php
declare(strict_types=1);

use App\Core\Formatter;

$report = is_array($report ?? null) ? $report : [];
$period = (string) ($report['period'] ?? 'monthly');
$year = (int) ($report['year'] ?? date('Y'));
$accountFilter = (string) ($report['account_filter'] ?? 'all');
$availableYears = is_array($report['available_years'] ?? null) ? $report['available_years'] : [$year];
$summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
$buckets = is_array($report['buckets'] ?? null) ? $report['buckets'] : [];
$logs = is_array($report['logs'] ?? null) ? $report['logs'] : [];
$page = (int) ($report['page'] ?? 1);
$totalPages = (int) ($report['total_pages'] ?? 1);
$logsTotal = (int) ($report['logs_total'] ?? 0);

$periodTabs = [
    'weekly' => 'Mingguan',
    'monthly' => 'Bulanan',
    'quarterly' => 'Kuartal',
    'semester' => 'Semester',
    'yearly' => 'Tahunan',
];

$filterTabs = [
    'all' => 'Semua Mutasi',
    'inflow' => 'Dana Masuk',
    'withdrawal' => 'Penarikan Penjual',
    'refund' => 'Refund Pembeli',
    'profit' => 'Keuntungan Platform',
];

$accountLabels = [
    'pembayaran_masuk' => ['Dana Masuk', 'bg-[#DCFCE7] text-[#166534]'],
    'dana_ditahan' => ['Escrow Ditahan', 'bg-[#DBEAFE] text-[#1E40AF]'],
    'saldo_penjual' => ['Saldo Penjual', 'bg-[#FEF3C7] text-[#92400E]'],
    'pendapatan_platform' => ['Keuntungan Platform', 'bg-[#E8F8F0] text-[#008A45]'],
    'penarikan_keluar' => ['Penarikan Keluar', 'bg-[#F3E8FF] text-[#6B21A8]'],
    'refund' => ['Refund Pembeli', 'bg-[#FEE2E2] text-[#991B1B]'],
];

$maxInflow = 1;
foreach ($buckets as $b) {
    if ((int) $b['inflow'] > $maxInflow) {
        $maxInflow = (int) $b['inflow'];
    }
}
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/keuangan',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Laporan Keuangan &amp; Profit</h1>
                    <p class="text-sm text-[#5B6578]">Rekap dana masuk, dana keluar (penarikan penjual dan refund), keuntungan bersih platform, serta histori jurnal ledger.</p>
                </div>
                <a
                    href="/admin/keuangan/export?period=<?= e(rawurlencode($period)) ?>&year=<?= $year ?>&filter=<?= e(rawurlencode($accountFilter)) ?>"
                    class="td-btn td-btn-emerald text-xs min-h-[40px] shrink-0"
                >
                    Unduh Laporan (.CSV)
                </a>
            </div>

            <!-- Filter Periode & Tahun -->
            <div class="td-card p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5">
                    <?php foreach ($periodTabs as $pKey => $pLabel): ?>
                        <a
                            href="/admin/keuangan?period=<?= e($pKey) ?>&year=<?= $year ?>&filter=<?= e(rawurlencode($accountFilter)) ?>"
                            class="px-3.5 py-2 rounded-[10px] text-xs font-semibold border transition-colors <?= $period === $pKey ? 'bg-[#0B3B5C] text-white border-[#0B3B5C]' : 'bg-white text-[#14213D] border-[#E3E7EE] hover:bg-[#F0F3F8]' ?>"
                        >
                            <?= e($pLabel) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if ($period !== 'yearly'): ?>
                    <form action="/admin/keuangan" method="get" class="flex items-center gap-2">
                        <input type="hidden" name="period" value="<?= e($period) ?>">
                        <input type="hidden" name="filter" value="<?= e($accountFilter) ?>">
                        <label for="finance-year" class="text-xs font-semibold text-[#5B6578]">Tahun:</label>
                        <select id="finance-year" name="year" class="td-input min-h-[38px] py-1.5 text-xs w-28">
                            <?php foreach ($availableYears as $yr): ?>
                                <option value="<?= (int) $yr ?>" <?= (int) $yr === $year ? 'selected' : '' ?>><?= (int) $yr ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="td-btn td-btn-primary text-xs min-h-[38px] px-3">Terapkan</button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- 4 Kartu KPI Keuangan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="td-card p-5 space-y-1.5">
                    <p class="text-xs font-semibold text-[#5B6578]">Total Dana Masuk</p>
                    <p class="text-xl font-extrabold text-[#16A34A]"><?= e(Formatter::rupiah((int) ($summary['inflow'] ?? 0))) ?></p>
                    <p class="text-[11px] text-[#5B6578]"><?= (int) ($summary['paid_orders_count'] ?? 0) ?> pesanan lunas</p>
                </div>

                <div class="td-card p-5 space-y-1.5">
                    <p class="text-xs font-semibold text-[#5B6578]">Total Dana Keluar</p>
                    <p class="text-xl font-extrabold text-[#DC2626]"><?= e(Formatter::rupiah((int) ($summary['outflow_total'] ?? 0))) ?></p>
                    <p class="text-[11px] text-[#5B6578]">
                        WD: <?= e(Formatter::rupiah((int) ($summary['outflow_wd'] ?? 0))) ?> ·
                        Refund: <?= e(Formatter::rupiah((int) ($summary['outflow_refund'] ?? 0))) ?>
                    </p>
                </div>

                <div class="td-card p-5 space-y-1.5">
                    <p class="text-xs font-semibold text-[#5B6578]">Keuntungan Platform</p>
                    <p class="text-xl font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah((int) ($summary['profit'] ?? 0))) ?></p>
                    <p class="text-[11px] text-[#5B6578]"><?= (int) ($summary['completed_orders_count'] ?? 0) ?> pesanan selesai</p>
                </div>

                <div class="td-card p-5 space-y-1.5">
                    <p class="text-xs font-semibold text-[#5B6578]">Dana Titipan Aktif</p>
                    <p class="text-xl font-extrabold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) ($summary['held_total'] ?? 0))) ?></p>
                    <p class="text-[11px] text-[#5B6578]">
                        Escrow: <?= e(Formatter::rupiah((int) ($summary['held_escrow'] ?? 0))) ?> ·
                        Saldo penjual: <?= e(Formatter::rupiah((int) ($summary['held_seller_wallet'] ?? 0))) ?>
                    </p>
                </div>
            </div>

            <!-- Tabel Rekap Per Sub-Periode -->
            <div class="td-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E9F0] flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Rekap Arus Kas <?= e($periodTabs[$period] ?? 'Bulanan') ?><?= $period !== 'yearly' ? ' ' . $year : '' ?></h2>
                        <p class="text-xs text-[#5B6578]">Perbandingan dana masuk, penarikan penjual, refund, dan keuntungan bersih tiap sub-periode.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-[#FAFBFD] border-b border-[#E5E9F0] text-[#5B6578]">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Periode</th>
                                <th class="px-4 py-3 font-semibold text-right">Order</th>
                                <th class="px-4 py-3 font-semibold text-right">Dana Masuk</th>
                                <th class="px-4 py-3 font-semibold text-right">Dana Keluar</th>
                                <th class="px-4 py-3 font-semibold text-right">Keuntungan</th>
                                <th class="px-4 py-3 font-semibold w-36">Proporsi Masuk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9F0]">
                            <?php foreach ($buckets as $b): ?>
                                <?php $pct = $maxInflow > 0 ? min(100, (int) round(((int) $b['inflow'] / $maxInflow) * 100)) : 0; ?>
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-[#111827] whitespace-nowrap"><?= e($b['label']) ?></td>
                                    <td class="px-4 py-3 text-right text-[#5B6578]"><?= (int) $b['order_count'] ?></td>
                                    <td class="px-4 py-3 text-right font-semibold text-[#16A34A] whitespace-nowrap"><?= e(Formatter::rupiah((int) $b['inflow'])) ?></td>
                                    <td class="px-4 py-3 text-right font-medium text-[#DC2626] whitespace-nowrap"><?= e(Formatter::rupiah((int) $b['outflow_total'])) ?></td>
                                    <td class="px-4 py-3 text-right font-bold text-[#00B65E] whitespace-nowrap"><?= e(Formatter::rupiah((int) $b['profit'])) ?></td>
                                    <td class="px-4 py-3">
                                        <div class="w-full h-2.5 rounded-full bg-[#E8ECF2] overflow-hidden">
                                            <div class="h-full rounded-full bg-[#00B65E]" style="width: <?= $pct ?>%;"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Histori & Log Mutasi Ledger -->
            <div class="td-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E9F0] space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-[#111827]">Histori &amp; Log Mutasi Keuangan</h2>
                            <p class="text-xs text-[#5B6578]">Menampilkan <?= count($logs) ?> dari <?= $logsTotal ?> catatan jurnal ledger (halaman <?= $page ?> dari <?= $totalPages ?>).</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach ($filterTabs as $fKey => $fLabel): ?>
                            <a
                                href="/admin/keuangan?period=<?= e($period) ?>&year=<?= $year ?>&filter=<?= e($fKey) ?>"
                                class="px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors <?= $accountFilter === $fKey ? 'bg-[#00B65E] text-white border-[#00B65E]' : 'bg-white text-[#5B6578] border-[#E3E7EE] hover:bg-[#F0F3F8]' ?>"
                            >
                                <?= e($fLabel) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (empty($logs)): ?>
                    <p class="p-8 text-center text-sm text-[#5B6578]">Belum ada mutasi keuangan untuk periode dan filter yang dipilih.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#FAFBFD] border-b border-[#E5E9F0] text-[#5B6578]">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Waktu (WIB)</th>
                                    <th class="px-4 py-3 font-semibold">Akun</th>
                                    <th class="px-4 py-3 font-semibold">Referensi</th>
                                    <th class="px-4 py-3 font-semibold">Keterangan</th>
                                    <th class="px-4 py-3 font-semibold text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5E9F0]">
                                <?php foreach ($logs as $l): ?>
                                    <?php
                                    $acc = (string) $l['account'];
                                    [$accLabel, $accBadge] = $accountLabels[$acc] ?? [$acc, 'bg-[#F1F5F9] text-[#5B6578]'];
                                    $dir = (string) $l['direction'];
                                    ?>
                                    <tr>
                                        <td class="px-4 py-3 whitespace-nowrap text-[#5B6578]"><?= e(Formatter::datetime((string) $l['created_at'])) ?></td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="td-badge <?= e($accBadge) ?> text-[11px]"><?= e($accLabel) ?></span>
                                            <span class="text-[10px] uppercase text-[#5B6578] ml-1"><?= e($dir) ?></span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap font-mono">
                                            <?php if (!empty($l['order_code'])): ?>
                                                <a href="/pesanan/<?= e(rawurlencode((string) $l['order_code'])) ?>" class="text-[#0B3B5C] font-semibold">#<?= e((string) $l['order_code']) ?></a>
                                            <?php elseif (!empty($l['withdrawal_id'])): ?>
                                                <span class="text-[#6B21A8] font-semibold">#WD<?= (int) $l['withdrawal_id'] ?></span>
                                            <?php else: ?>
                                                <span class="text-[#5B6578]"><?= e((string) $l['tx_group_id']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-[#14213D]">
                                            <p><?= e((string) ($l['description'] ?? '')) ?></p>
                                            <p class="text-[10px] text-[#5B6578] mt-0.5">Oleh: <?= e((string) ($l['actor_name'] ?? 'Sistem')) ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold whitespace-nowrap text-[#111827]">
                                            <?= e(Formatter::rupiah((int) $l['amount'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="px-5 py-3.5 border-t border-[#E5E9F0] flex items-center justify-between gap-2 text-xs">
                            <span class="text-[#5B6578]">Halaman <?= $page ?> dari <?= $totalPages ?></span>
                            <div class="flex items-center gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="/admin/keuangan?period=<?= e($period) ?>&year=<?= $year ?>&filter=<?= e($accountFilter) ?>&page=<?= $page - 1 ?>" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Sebelumnya</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="/admin/keuangan?period=<?= e($period) ?>&year=<?= $year ?>&filter=<?= e($accountFilter) ?>&page=<?= $page + 1 ?>" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Berikutnya</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
