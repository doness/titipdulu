<?php
declare(strict_types=1);

use App\Core\Formatter;
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.contacts_title')) ?></h1>


    <form action="/admin/kontak" method="get" class="td-card p-4 flex flex-col sm:flex-row gap-3">
        <select name="status" class="td-input sm:w-44">
            <option value="">Semua status</option>
            <option value="open" <?= ($statusFilter ?? '') === 'open' ? 'selected' : '' ?>>Baru</option>
            <option value="in_progress" <?= ($statusFilter ?? '') === 'in_progress' ? 'selected' : '' ?>>Diproses</option>
            <option value="resolved" <?= ($statusFilter ?? '') === 'resolved' ? 'selected' : '' ?>>Selesai</option>
        </select>
        <select name="category" class="td-input flex-1">
            <option value="">Semua kebutuhan</option>
            <?php foreach ($categories as $ck => $cl): ?>
                <option value="<?= e((string) $ck) ?>" <?= ($categoryFilter ?? '') === (string) $ck ? 'selected' : '' ?>><?= e((string) $cl) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="td-btn td-btn-emerald">Filter</button>
    </form>

    <?php if (empty($items)): ?>
        <div class="td-card p-8 text-center text-sm text-[#5B6578]">Belum ada pesan kontak masuk.</div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($items as $c): ?>
                <?php
                $st = (string) $c['status'];
                $catLabel = $categories[(string) $c['category']] ?? (string) $c['category'];
                $stClass = match ($st) {
                    'open' => 'bg-[#FEE2E2] text-[#991B1B]',
                    'in_progress' => 'bg-[#FEF3C7] text-[#92400E]',
                    default => 'bg-[#E8F8F0] text-[#008A45]',
                };
                ?>
                <div class="td-card p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-base text-[#111827]"><?= e((string) $c['name']) ?></span>
                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e((string) $catLabel) ?></span>
                                <span class="td-badge <?= $stClass ?>"><?= e($st) ?></span>
                            </div>
                            <p class="text-xs text-[#5B6578]">
                                Email: <strong class="text-[#111827]"><?= e((string) $c['email']) ?></strong>
                                · HP/WA: <strong class="text-[#111827] font-mono"><?= e((string) $c['phone']) ?></strong>
                                · <?= e(Formatter::datetime((string) $c['created_at'])) ?>
                            </p>
                        </div>
                    </div>

                    <div class="rounded-[10px] bg-[#F4F6F9] border border-[#E5E9F0] p-4 text-sm text-[#111827] whitespace-pre-line">
                        <?= e((string) $c['message']) ?>
                    </div>

                    <form action="/admin/kontak/<?= (int) $c['id'] ?>/status" method="post" class="flex flex-col md:flex-row gap-2 pt-2 border-t border-[#E5E9F0]">
                        <?= App\Core\Csrf::field() ?>
                        <input type="text" name="admin_note" value="<?= e((string) ($c['admin_note'] ?? '')) ?>" placeholder="Catatan tindak lanjut admin..." class="td-input flex-1 text-xs">
                        <select name="status" class="td-input md:w-40 text-xs">
                            <option value="open" <?= $st === 'open' ? 'selected' : '' ?>>Baru</option>
                            <option value="in_progress" <?= $st === 'in_progress' ? 'selected' : '' ?>>Diproses</option>
                            <option value="resolved" <?= $st === 'resolved' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                        <button type="submit" class="td-btn td-btn-emerald text-xs">Simpan</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
