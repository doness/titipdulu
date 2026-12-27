<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$campaigns = is_array($campaigns ?? null) ? $campaigns : [];
$stats = is_array($stats ?? null) ? $stats : ['active_count' => 0, 'total_ad_revenue' => 0, 'total_ad_wallet_balance' => 0, 'total_topups_paid' => 0];

$statusLabels = [
    'active' => ['Aktif', 'bg-[#DCFCE7] text-[#166534]'],
    'completed' => ['Selesai', 'bg-[#DBEAFE] text-[#1E40AF]'],
    'cancelled' => ['Dihentikan Penjual', 'bg-[#F1F5F9] text-[#5B6578]'],
    'rejected' => ['Dimoderasi Admin', 'bg-[#FEE2E2] text-[#991B1B]'],
];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/iklan',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Manajemen Iklan &amp; Boost Listing</h1>
                    <p class="text-sm text-[#5B6578]">Pantau omzet iklan, saldo iklan penjual, serta moderasi kampanye boost aktif di katalog.</p>
                </div>
                <a href="/admin/banners" class="td-btn td-btn-secondary text-xs min-h-[38px] shrink-0">Kelola Partnership Banner</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="td-card p-4 space-y-1">
                    <p class="text-xs font-semibold text-[#5B6578]">Kampanye Aktif</p>
                    <p class="text-2xl font-extrabold text-[#111827]"><?= (int) $stats['active_count'] ?></p>
                </div>
                <div class="td-card p-4 space-y-1">
                    <p class="text-xs font-semibold text-[#5B6578]">Total Pendapatan Iklan</p>
                    <p class="text-xl font-extrabold text-[#00B65E]"><?= e(Formatter::rupiah((int) $stats['total_ad_revenue'])) ?></p>
                </div>
                <div class="td-card p-4 space-y-1">
                    <p class="text-xs font-semibold text-[#5B6578]">Total Top-Up Masuk</p>
                    <p class="text-xl font-extrabold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $stats['total_topups_paid'])) ?></p>
                </div>
                <div class="td-card p-4 space-y-1">
                    <p class="text-xs font-semibold text-[#5B6578]">Sisa Saldo Iklan Penjual</p>
                    <p class="text-xl font-extrabold text-[#D97706]"><?= e(Formatter::rupiah((int) $stats['total_ad_wallet_balance'])) ?></p>
                </div>
            </div>

            <div class="td-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E9F0]">
                    <h2 class="text-base font-bold text-[#111827]">Daftar Kampanye Boost Penjual</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0] text-xs">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Listing &amp; Penjual</th>
                                <th class="px-4 py-3 font-semibold">Bid &amp; Anggaran</th>
                                <th class="px-4 py-3 font-semibold">Tayang / Klik</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Moderasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9F0]">
                            <?php if (empty($campaigns)): ?>
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-[#5B6578]">Belum ada kampanye boost dari penjual.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($campaigns as $c): ?>
                                    <?php
                                    $st = (string) ($c['status'] ?? 'active');
                                    [$stLbl, $stCls] = $statusLabels[$st] ?? [$st, 'bg-[#F1F5F9] text-[#5B6578]'];
                                    ?>
                                    <tr>
                                        <td class="px-4 py-3">
                                            <a href="/listing/<?= (int) $c['listing_id'] ?>" target="_blank" class="font-bold text-sm text-[#111827] hover:text-[#00B65E] line-clamp-1">
                                                #<?= (int) $c['listing_id'] ?> <?= e((string) $c['listing_title']) ?>
                                            </a>
                                            <p class="text-[11px] text-[#5B6578]"><?= e((string) $c['game_name']) ?> · <?= e((string) $c['seller_name']) ?> (<?= e((string) $c['seller_email']) ?>)</p>
                                            <p class="text-[11px] text-[#5B6578]">Sampai: <?= e(Formatter::datetime((string) $c['ends_at'])) ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                                            <p class="font-bold text-[#008A45]"><?= e(Formatter::rupiah((int) $c['bid_per_day'])) ?>/hari</p>
                                            <p class="text-[#5B6578]"><?= (int) $c['duration_days'] ?> hari · <?= e(Formatter::rupiah((int) $c['total_budget'])) ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                                            <p class="font-semibold text-[#111827]"><?= (int) $c['impressions_count'] ?> tayang</p>
                                            <p class="text-[#5B6578]"><?= (int) $c['clicks_count'] ?> klik</p>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="td-badge text-[11px] <?= e($stCls) ?>"><?= e($stLbl) ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <?php if ($st === 'active'): ?>
                                                <form action="/admin/iklan/<?= (int) $c['id'] ?>/henti" method="post" class="inline-flex items-center gap-1.5" data-confirm="Hentikan kampanye ini? Sisa hari penuh akan dikembalikan ke Saldo Iklan penjual.">
                                                    <?= App\Core\Csrf::field() ?>
                                                    <input type="text" name="moderation_note" placeholder="Alasan (opsional)" class="td-input text-xs min-h-[34px] py-1 px-2.5 w-32">
                                                    <button type="submit" class="td-btn td-btn-danger text-xs min-h-[34px] px-3">Hentikan</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-xs text-[#5B6578]">Tidak aktif</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
