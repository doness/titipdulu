<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$editing = is_array($editing ?? null) ? $editing : null;
$formAction = $editing !== null ? '/admin/games/' . (int) $editing['id'] . '/simpan' : '/admin/games/simpan';
$allMethods = ['auction_house', 'mail', 'in_game_trade', 'guild_bank', 'gift', 'drop_at_location', 'account_credentials'];
$selectedMethods = $editing !== null ? ($editing['allowed_delivery_methods'] ?? []) : ['gift', 'in_game_trade', 'account_credentials'];
$editingPlatforms = $editing !== null ? (json_decode((string) ($editing['platforms'] ?? '["mobile"]'), true) ?: ['mobile']) : ['mobile'];
$editingGenre = (string) ($editing['genre'] ?? 'mmorpg');
$genresList = App\Core\Copy::raw('catalog.genres') ?: [];
$schemaText = $editing !== null
    ? json_encode($editing['attribute_schema'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    : json_encode(['fields' => [
        ['name' => 'item_name', 'label' => 'Nama item atau akun', 'type' => 'text', 'required' => true, 'filterable' => false],
        ['name' => 'server_region', 'label' => 'Server atau region', 'type' => 'text', 'required' => true, 'filterable' => true],
        ['name' => 'quantity', 'label' => 'Jumlah', 'type' => 'number', 'min' => 1, 'max' => 999, 'required' => true, 'filterable' => false],
    ]], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/games',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.games_title')) ?></h1>
                    <p class="text-sm text-[#5B6578]">Kelola katalog <?= count($games) ?> game &amp; kategori, unggah logo ikon, cover banner, metode serah terima, dan deskripsi SEO.</p>
                </div>
                <?php if ($editing !== null): ?>
                    <a href="/admin/games" class="td-btn td-btn-secondary text-xs min-h-[38px] shrink-0">+ Tambah Game Baru</a>
                <?php endif; ?>
            </div>

            <!-- Form Tambah / Ubah Game -->
            <div class="td-card p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]">
                    <h2 class="text-base font-bold text-[#111827]">
                        <?= $editing !== null ? 'Ubah Game: ' . e((string) $editing['name']) : 'Tambah Game / Kategori Baru' ?>
                    </h2>
                    <?php if ($editing !== null): ?>
                        <a href="/admin/games" class="text-xs font-semibold text-[#5B6578] hover:text-[#111827]">Batal ubah</a>
                    <?php endif; ?>
                </div>

                <form action="<?= e($formAction) ?>" method="post" enctype="multipart/form-data" class="space-y-5">
                    <?= App\Core\Csrf::field() ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="lg:col-span-2">
                            <label class="td-label">Nama Game / Kategori *</label>
                            <input type="text" name="name" value="<?= e((string) ($editing['name'] ?? '')) ?>" required class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Slug URL *</label>
                            <input type="text" name="slug" value="<?= e((string) ($editing['slug'] ?? '')) ?>" placeholder="dota-2" required class="td-input font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="td-label">Warna</label>
                                <input type="color" name="accent_color" value="<?= e((string) ($editing['accent_color'] ?? '#0B3B5C')) ?>" class="td-input h-11 p-1">
                            </div>
                            <div>
                                <label class="td-label">Urutan</label>
                                <input type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 50) ?>" class="td-input">
                            </div>
                        </div>
                    </div>

                    <!-- Custom Dropzone Ikon & Cover (tidak terpotong lagi) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2" data-file-dropzone>
                            <label class="td-label">Logo Ikon (Persegi 1:1)</label>
                            <label for="game-icon-file" class="flex items-center gap-3 rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-3.5 cursor-pointer transition-colors">
                                <?php if (!empty($editing['icon_path'])): ?>
                                    <img src="<?= e((string) $editing['icon_path']) ?>" alt="" class="w-11 h-11 rounded-[10px] object-cover border border-[#E5E9F0] shrink-0">
                                <?php else: ?>
                                    <span class="w-11 h-11 rounded-[10px] bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center shrink-0">
                                        <?= td_icon('upload', 'w-4 h-4') ?>
                                    </span>
                                <?php endif; ?>
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-[#111827] truncate" data-file-label>Pilih / Ganti Logo Ikon</span>
                                    <span class="block text-[11px] text-[#5B6578]" data-file-meta>JPG, PNG, atau WebP (maks 3 MB)</span>
                                </span>
                                <input id="game-icon-file" type="file" name="icon_file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-file-input>
                            </label>
                        </div>

                        <div class="space-y-2" data-file-dropzone>
                            <label class="td-label">Cover Banner Halaman Game</label>
                            <label for="game-cover-file" class="flex items-center gap-3 rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-3.5 cursor-pointer transition-colors">
                                <?php if (!empty($editing['cover_path'])): ?>
                                    <img src="<?= e((string) $editing['cover_path']) ?>" alt="" class="w-16 h-11 rounded-[8px] object-cover border border-[#E5E9F0] shrink-0">
                                <?php else: ?>
                                    <span class="w-11 h-11 rounded-[10px] bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center shrink-0">
                                        <?= td_icon('upload', 'w-4 h-4') ?>
                                    </span>
                                <?php endif; ?>
                                <span class="min-w-0">
                                    <span class="block text-xs font-bold text-[#111827] truncate" data-file-label>Pilih / Ganti Cover Banner</span>
                                    <span class="block text-[11px] text-[#5B6578]" data-file-meta>JPG, PNG, atau WebP (maks 3 MB)</span>
                                </span>
                                <input id="game-cover-file" type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-file-input>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <p class="td-label">Platform Game</p>
                            <div class="flex flex-wrap gap-3 text-xs font-medium">
                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-[8px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer"><input type="checkbox" name="platforms[]" value="mobile" <?= in_array('mobile', $editingPlatforms, true) ? 'checked' : '' ?> class="w-4 h-4"><span>Mobile / HP</span></label>
                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-[8px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer"><input type="checkbox" name="platforms[]" value="pc" <?= in_array('pc', $editingPlatforms, true) ? 'checked' : '' ?> class="w-4 h-4"><span>PC</span></label>
                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-[8px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer"><input type="checkbox" name="platforms[]" value="console" <?= in_array('console', $editingPlatforms, true) ? 'checked' : '' ?> class="w-4 h-4"><span>Console</span></label>
                            </div>
                        </div>

                        <div>
                            <label class="td-label">Kategori Genre</label>
                            <select name="genre" class="td-input">
                                <?php foreach ($genresList as $gk => $gl): ?>
                                    <option value="<?= e((string) $gk) ?>" <?= $editingGenre === (string) $gk ? 'selected' : '' ?>><?= e((string) $gl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <p class="td-label">Metode Serah Terima yang Diizinkan</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs font-medium">
                            <?php foreach ($allMethods as $m): ?>
                                <label class="flex items-center gap-2 px-3 py-2 rounded-[8px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                    <input type="checkbox" name="allowed_delivery_methods[]" value="<?= e($m) ?>" <?= in_array($m, $selectedMethods, true) ? 'checked' : '' ?> class="w-4 h-4 shrink-0">
                                    <span class="truncate"><?= e(copy_text('listing.delivery_labels.' . $m)) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="td-label">Catatan Risiko Game (tampil di listing) *</label>
                            <textarea name="risk_note" rows="3" required class="td-input text-sm"><?= e((string) ($editing['risk_note'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="td-label">Deskripsi SEO Halaman Game (opsional)</label>
                            <textarea name="seo_description" rows="3" placeholder="Kosongkan untuk memakai generator deskripsi otomatis." class="td-input text-sm"><?= e((string) ($editing['seo_description'] ?? '')) ?></textarea>
                        </div>
                    </div>

                    <details class="rounded-[12px] border border-[#E5E9F0] bg-[#FAFBFD] p-4">
                        <summary class="text-xs font-bold text-[#111827] cursor-pointer">Pengaturan Lanjutan: Skema Atribut Dinamis (JSON)</summary>
                        <div class="mt-3">
                            <textarea name="attribute_schema" rows="6" class="td-input font-mono text-xs"><?= e((string) $schemaText) ?></textarea>
                        </div>
                    </details>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-[#E5E9F0]">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" <?= ($editing === null || !empty($editing['is_active'])) ? 'checked' : '' ?> class="w-4 h-4">
                            <span>Aktifkan game di beranda dan katalog</span>
                        </label>
                        <button type="submit" class="td-btn td-btn-emerald text-xs">
                            <?= e(copy_text('buttons.save_changes')) ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Daftar Game dengan Pencarian & Filter Cepat -->
            <div class="td-card overflow-hidden" data-admin-games-filter>
                <div class="p-4 border-b border-[#E5E9F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-[#111827]">Daftar Game &amp; Kategori (<?= count($games) ?>)</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="search" data-games-search placeholder="Cari nama atau slug game..." class="td-input min-h-[38px] py-1.5 text-xs sm:w-56">
                        <select data-games-status class="td-input min-h-[38px] py-1.5 text-xs w-32">
                            <option value="all">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0] text-xs">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Game / Kategori</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Listing</th>
                                <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9F0]">
                            <?php foreach ($games as $g): ?>
                                <?php $active = !empty($g['is_active']); ?>
                                <tr data-game-row data-game-text="<?= e(strtolower((string) $g['name'] . ' ' . (string) $g['slug'])) ?>" data-game-active="<?= $active ? 'active' : 'inactive' ?>">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <?php if (!empty($g['icon_path'])): ?>
                                                <img src="<?= e((string) $g['icon_path']) ?>" alt="" loading="lazy" class="w-10 h-10 rounded-[10px] object-cover border border-[#E5E9F0] shrink-0">
                                            <?php else: ?>
                                                <span class="w-10 h-10 rounded-[10px] bg-[#EAF2F7] text-[#0B3B5C] flex items-center justify-center shrink-0">
                                                    <?= td_icon('gamepad', 'w-5 h-5') ?>
                                                </span>
                                            <?php endif; ?>
                                            <div class="min-w-0">
                                                <p class="font-bold text-sm text-[#111827] truncate"><?= e((string) $g['name']) ?></p>
                                                <p class="text-xs font-mono text-[#5B6578] truncate"><?= e((string) $g['slug']) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="td-badge <?= $active ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#5B6578]' ?>">
                                            <?= $active ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-[#111827]"><?= (int) ($g['listing_count'] ?? 0) ?></td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="/admin/games?edit=<?= (int) $g['id'] ?>" class="td-btn td-btn-secondary text-xs min-h-[34px] px-3">Ubah</a>
                                            <form action="/admin/games/<?= (int) $g['id'] ?>/toggle" method="post" class="inline">
                                                <?= App\Core\Csrf::field() ?>
                                                <button type="submit" class="td-btn <?= $active ? 'td-btn-danger' : 'td-btn-emerald' ?> text-xs min-h-[34px] px-3">
                                                    <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
