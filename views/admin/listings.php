<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$listings = is_array($listings ?? null) ? $listings : [];
$games = is_array($games ?? null) ? $games : [];
$status = (string) ($status ?? '');
$gameId = (int) ($gameId ?? 0);

$statusBadges = [
    'active' => ['Aktif', 'bg-[#DCFCE7] text-[#166534]'],
    'paused' => ['Dijeda', 'bg-[#FEF3C7] text-[#92400E]'],
    'rejected' => ['Dinonaktifkan', 'bg-[#FEE2E2] text-[#991B1B]'],
    'sold' => ['Terjual', 'bg-[#DBEAFE] text-[#1E40AF]'],
    'deleted' => ['Dihapus', 'bg-[#F1F5F9] text-[#5B6578]'],
];

$cntActive = 0;
$cntDisabled = 0;
$cntSold = 0;
foreach ($listings as $row) {
    $st = (string) ($row['status'] ?? '');
    if ($st === 'active') {
        $cntActive++;
    } elseif ($st === 'rejected' || $st === 'paused') {
        $cntDisabled++;
    } elseif ($st === 'sold') {
        $cntSold++;
    }
}
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/listing',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Katalog Listing &amp; Moderasi</h1>
                    <p class="text-sm text-[#5B6578]">Pantau semua katalog item dan akun yang tayang, cek statusnya, serta nonaktifkan listing yang tidak sesuai aturan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="td-badge bg-[#DCFCE7] text-[#166534]">Aktif: <?= $cntActive ?></span>
                    <span class="td-badge bg-[#FEE2E2] text-[#991B1B]">Nonaktif: <?= $cntDisabled ?></span>
                    <span class="td-badge bg-[#DBEAFE] text-[#1E40AF]">Terjual: <?= $cntSold ?></span>
                </div>
            </div>

            <form action="/admin/listing" method="get" class="td-card p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
                <input
                    type="search"
                    name="q"
                    value="<?= e((string) ($q ?? '')) ?>"
                    placeholder="Cari judul listing, ID, nama penjual, atau email..."
                    class="td-input sm:col-span-5"
                >
                <select name="game_id" class="td-input sm:col-span-3">
                    <option value="0">Semua game</option>
                    <?php foreach ($games as $g): ?>
                        <option value="<?= (int) $g['id'] ?>" <?= $gameId === (int) $g['id'] ? 'selected' : '' ?>>
                            <?= e((string) $g['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="td-input sm:col-span-2">
                    <option value="">Semua status</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Dinonaktifkan</option>
                    <option value="paused" <?= $status === 'paused' ? 'selected' : '' ?>>Dijeda</option>
                    <option value="sold" <?= $status === 'sold' ? 'selected' : '' ?>>Terjual</option>
                    <option value="deleted" <?= $status === 'deleted' ? 'selected' : '' ?>>Dihapus</option>
                </select>
                <button type="submit" class="td-btn td-btn-emerald sm:col-span-2">Filter</button>
            </form>

            <div class="td-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0] text-xs">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Listing</th>
                                <th class="px-4 py-3 font-semibold">Penjual</th>
                                <th class="px-4 py-3 font-semibold">Harga</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold text-right">Tindakan Moderasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9F0]">
                            <?php if (empty($listings)): ?>
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-[#5B6578]">
                                        Tidak ada listing yang cocok dengan filter ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($listings as $item): ?>
                                    <?php
                                    $st = (string) ($item['status'] ?? 'active');
                                    [$stLabel, $stClass] = $statusBadges[$st] ?? [$st, 'bg-[#F1F5F9] text-[#5B6578]'];
                                    $accent = (string) ($item['game_accent_color'] ?? '#0B3B5C');
                                    ?>
                                    <tr>
                                        <td class="px-4 py-3.5">
                                            <div class="flex items-start gap-3">
                                                <div class="w-11 h-11 rounded-[10px] overflow-hidden shrink-0 flex items-center justify-center" style="background-color: <?= e($accent) ?>;">
                                                    <?php if (!empty($item['cover_image_id'])): ?>
                                                        <img src="/media/listing/<?= (int) $item['cover_image_id'] ?>" alt="" loading="lazy" class="w-full h-full object-cover">
                                                    <?php elseif (!empty($item['game_icon_path'])): ?>
                                                        <img src="<?= e((string) $item['game_icon_path']) ?>" alt="" loading="lazy" class="w-full h-full object-cover">
                                                    <?php else: ?>
                                                        <?= td_icon('gamepad', 'w-5 h-5 text-white') ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="min-w-0 space-y-0.5">
                                                    <a href="/listing/<?= (int) $item['id'] ?>" target="_blank" class="font-bold text-sm text-[#111827] hover:text-[#00B65E] line-clamp-2">
                                                        #<?= (int) $item['id'] ?> <?= e((string) $item['title']) ?>
                                                    </a>
                                                    <p class="text-[11px] text-[#5B6578]">
                                                        <?= e((string) $item['game_name']) ?> · <?= ($item['type'] ?? 'item') === 'akun' ? 'Akun' : (($item['type'] ?? 'item') === 'koin' ? 'Koin / Mata Uang' : 'Item') ?>
                                                    </p>
                                                    <?php if (!empty($item['moderation_note'])): ?>
                                                        <p class="text-[11px] text-[#DC2626] mt-0.5">Catatan: <?= e((string) $item['moderation_note']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-xs">
                                            <p class="font-semibold text-[#111827]"><?= e((string) $item['seller_name']) ?></p>
                                            <p class="text-[#5B6578]"><?= e((string) $item['seller_email']) ?></p>
                                        </td>
                                        <td class="px-4 py-3.5 font-bold text-sm text-[#111827] whitespace-nowrap">
                                            <?= e(Formatter::rupiah((int) $item['price'])) ?>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="td-badge text-[11px] <?= e($stClass) ?>"><?= e($stLabel) ?></span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                            <?php if ($st === 'sold'): ?>
                                                <span class="text-xs text-[#5B6578]">Sudah terjual</span>
                                            <?php elseif ($st === 'active'): ?>
                                                <form action="/admin/listing/<?= (int) $item['id'] ?>/status" method="post" class="inline-flex items-center gap-1.5" data-confirm="Nonaktifkan listing ini agar tidak tampil di katalog publik?">
                                                    <?= App\Core\Csrf::field() ?>
                                                    <input type="hidden" name="status" value="rejected">
                                                    <input type="text" name="moderation_note" placeholder="Alasan (opsional)" class="td-input text-xs min-h-[34px] py-1 px-2.5 w-36">
                                                    <button type="submit" class="td-btn td-btn-danger text-xs min-h-[34px] px-3">Nonaktifkan</button>
                                                </form>
                                            <?php else: ?>
                                                <form action="/admin/listing/<?= (int) $item['id'] ?>/status" method="post" class="inline" data-confirm="Aktifkan kembali listing ini ke katalog publik?">
                                                    <?= App\Core\Csrf::field() ?>
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="td-btn td-btn-emerald text-xs min-h-[34px] px-3">Aktifkan</button>
                                                </form>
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
