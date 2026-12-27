<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$banners = is_array($banners ?? null) ? $banners : [];
$editBanner = is_array($editBanner ?? null) ? $editBanner : null;
$formAction = $editBanner !== null ? '/admin/banners/' . (int) $editBanner['id'] . '/simpan' : '/admin/banners/simpan';
$curMode = (string) ($editBanner['banner_mode'] ?? 'text_overlay');
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/banners',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]">Kelola Banner Beranda</h1>
                    <p class="text-sm text-[#5B6578]">Atur slide promo dan pengumuman beranda. Slider otomatis aktif saat tersedia lebih dari 1 slide.</p>
                </div>
                <?php if ($editBanner !== null): ?>
                    <a href="/admin/banners" class="td-btn td-btn-secondary text-xs min-h-[38px] shrink-0">+ Tambah Slide Baru</a>
                <?php endif; ?>
            </div>

            <!-- Form Tambah / Edit Slide -->
            <form action="<?= e($formAction) ?>" method="post" enctype="multipart/form-data" class="td-card p-5 sm:p-6 space-y-6">
                <?= App\Core\Csrf::field() ?>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-[#E5E9F0]">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">
                            <?= $editBanner !== null ? 'Edit Slide #' . (int) $editBanner['id'] : 'Tambah Slide Banner Baru' ?>
                        </h2>
                        <p class="text-xs text-[#5B6578]">Gunakan gambar landscape 1200 x 360 px (JPG/PNG/WebP, maks 3 MB).</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#111827] cursor-pointer px-3 py-2 rounded-[10px] bg-[#F4F6F9] border border-[#E5E9F0]">
                        <input type="checkbox" name="is_active" value="1" class="w-4 h-4" <?= ($editBanner === null || !empty($editBanner['is_active'])) ? 'checked' : '' ?>>
                        <span>Aktif di Beranda</span>
                    </label>
                </div>

                <!-- Seksi 1: Konten & Mode -->
                <div class="space-y-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">1. Konten &amp; Gaya Tampilan</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="td-label">Judul Banner *</label>
                            <input type="text" name="title" required maxlength="160" value="<?= e((string) ($editBanner['title'] ?? '')) ?>" placeholder="Contoh: Beli dan jual item game tanpa takut ditipu" class="td-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="td-label">Subjudul / Deskripsi Singkat</label>
                            <textarea name="subtitle" rows="2" maxlength="500" placeholder="Jelaskan manfaat atau detail promo secara ringkas." class="td-input"><?= e((string) ($editBanner['subtitle'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="td-label">Mode Tampilan</label>
                            <select name="banner_mode" class="td-input">
                                <option value="text_overlay" <?= $curMode === 'text_overlay' ? 'selected' : '' ?>>Teks + Gambar Latar</option>
                                <option value="image_only" <?= $curMode === 'image_only' ? 'selected' : '' ?>>Gambar Penuh (Poster Canva/Figma)</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="td-label">Warna Latar</label>
                                <input type="color" name="bg_color" value="<?= e((string) ($editBanner['bg_color'] ?? '#064E3B')) ?>" class="td-input h-11 p-1.5">
                            </div>
                            <div>
                                <label class="td-label">Urutan</label>
                                <input type="number" name="sort_order" value="<?= (int) ($editBanner['sort_order'] ?? 10) ?>" class="td-input">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Seksi 2: Tombol Aksi -->
                <div class="pt-5 border-t border-[#E5E9F0] space-y-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">2. Tombol Aksi (CTA)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="td-label">Label Tombol Utama</label>
                            <input type="text" name="cta_primary_label" maxlength="60" value="<?= e((string) ($editBanner['cta_primary_label'] ?? '')) ?>" placeholder="Cari item" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">URL Tombol Utama / Klik Banner</label>
                            <input type="text" name="cta_primary_url" maxlength="255" value="<?= e((string) ($editBanner['cta_primary_url'] ?? '/jelajah')) ?>" placeholder="/jelajah" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Label Tombol Kedua (opsional)</label>
                            <input type="text" name="cta_secondary_label" maxlength="60" value="<?= e((string) ($editBanner['cta_secondary_label'] ?? '')) ?>" placeholder="Mulai jual" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">URL Tombol Kedua (opsional)</label>
                            <input type="text" name="cta_secondary_url" maxlength="255" value="<?= e((string) ($editBanner['cta_secondary_url'] ?? '')) ?>" placeholder="/jual/baru" class="td-input">
                        </div>
                    </div>
                </div>

                <!-- Seksi 3: Gambar & Jadwal -->
                <div class="pt-5 border-t border-[#E5E9F0] space-y-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">3. Gambar Banner &amp; Jadwal Tayang</p>
                    <div class="space-y-2" data-file-dropzone>
                        <label for="banner-image-file" class="block rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-5 text-center cursor-pointer transition-colors space-y-1.5">
                            <span class="w-9 h-9 mx-auto rounded-full bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center">
                                <?= td_icon('upload', 'w-4 h-4') ?>
                            </span>
                            <span class="block text-sm font-semibold text-[#111827]" data-file-label>
                                <?= $editBanner !== null ? 'Klik untuk mengganti gambar banner (opsional)' : 'Klik untuk memilih gambar banner' ?>
                            </span>
                            <span class="block text-xs text-[#5B6578]" data-file-meta>Format JPG, PNG, atau WebP (maks 3 MB, disarankan 1200 x 360 px)</span>
                            <input id="banner-image-file" type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-file-input>
                        </label>
                        <?php if (!empty($editBanner['image_path'])): ?>
                            <div class="flex items-center gap-3 pt-1">
                                <img src="<?= e((string) $editBanner['image_path']) ?>" alt="Preview banner aktif" class="h-14 w-36 rounded-[8px] object-cover border border-[#E5E9F0]">
                                <span class="text-xs text-[#5B6578]">Gambar aktif saat ini: <code class="font-mono"><?= e((string) $editBanner['image_path']) ?></code></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="td-label">Mulai Tayang (opsional, WIB)</label>
                            <input type="datetime-local" name="starts_at" value="<?= !empty($editBanner['starts_at']) ? e(date('Y-m-d\TH:i', strtotime((string) $editBanner['starts_at']))) : '' ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Berakhir Tayang (opsional, WIB)</label>
                            <input type="datetime-local" name="ends_at" value="<?= !empty($editBanner['ends_at']) ? e(date('Y-m-d\TH:i', strtotime((string) $editBanner['ends_at']))) : '' ?>" class="td-input">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E9F0] grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <label class="flex items-start gap-3 p-3.5 rounded-[12px] bg-[#FEF3C7]/50 border border-[#FDE68A] cursor-pointer">
                            <input type="checkbox" name="is_sponsored" value="1" class="mt-0.5 w-4 h-4" <?= !empty($editBanner['is_sponsored']) ? 'checked' : '' ?>>
                            <span class="space-y-0.5">
                                <span class="block text-sm font-bold text-[#92400E]">Banner Partnership / Sponsor</span>
                                <span class="block text-xs text-[#92400E]/85">Menampilkan label Partner di beranda dan melacak jumlah tayang (impresi) serta klik secara otomatis.</span>
                            </span>
                        </label>
                        <div>
                            <label class="td-label">Nama Brand Partner (opsional)</label>
                            <input type="text" name="partner_name" maxlength="120" value="<?= e((string) ($editBanner['partner_name'] ?? '')) ?>" placeholder="Contoh: BorderPay, Razer Gold, Lapak Gaming" class="td-input">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#E5E9F0]">
                    <?php if ($editBanner !== null): ?>
                        <a href="/admin/banners" class="td-btn td-btn-secondary text-xs">Batal Edit</a>
                    <?php endif; ?>
                    <button type="submit" class="td-btn td-btn-emerald text-xs">
                        <?= $editBanner !== null ? 'Simpan Perubahan Slide' : 'Tambahkan Slide Banner' ?>
                    </button>
                </div>
            </form>

            <!-- Daftar Slide Terdaftar -->
            <div class="td-card overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E9F0] flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[#111827]">Daftar Slide Banner (<?= count($banners) ?>)</h2>
                    <span class="text-xs text-[#5B6578]">Diurutkan berdasarkan angka urutan terkecil</span>
                </div>
                <?php if (empty($banners)): ?>
                    <p class="p-8 text-center text-sm text-[#5B6578]">Belum ada banner. Tambahkan slide baru di atas.</p>
                <?php else: ?>
                    <div class="divide-y divide-[#E5E9F0]">
                        <?php foreach ($banners as $b): ?>
                            <?php $active = !empty($b['is_active']); ?>
                            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-4 min-w-0">
                                    <div class="w-32 h-16 rounded-[10px] overflow-hidden shrink-0 border border-[#E5E9F0]" style="background-color: <?= e((string) ($b['bg_color'] ?? '#064E3B')) ?>;">
                                        <?php if (!empty($b['image_path'])): ?>
                                            <img src="<?= e((string) $b['image_path']) ?>" alt="<?= e((string) $b['title']) ?>" loading="lazy" class="w-full h-full object-cover">
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="td-badge <?= $active ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#5B6578]' ?> text-[10px]">
                                                <?= $active ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                            <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[10px]">
                                                <?= ($b['banner_mode'] ?? 'text_overlay') === 'image_only' ? 'Gambar Penuh' : 'Teks + Latar' ?>
                                            </span>
                                            <?php if (!empty($b['is_sponsored'])): ?>
                                                <span class="td-badge bg-[#FEF3C7] text-[#92400E] text-[10px]">
                                                    Partner<?= !empty($b['partner_name']) ? ': ' . e((string) $b['partner_name']) : '' ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="text-[11px] font-mono text-[#5B6578]">#<?= (int) $b['sort_order'] ?></span>
                                        </div>
                                        <p class="font-bold text-sm text-[#111827] truncate"><?= e((string) $b['title']) ?></p>
                                        <div class="flex flex-wrap items-center gap-3 text-xs text-[#5B6578]">
                                            <?php if (!empty($b['cta_primary_url'])): ?>
                                                <span class="font-mono truncate max-w-[260px]"><?= e((string) $b['cta_primary_url']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($b['is_sponsored']) || (int) ($b['impressions_count'] ?? 0) > 0 || (int) ($b['clicks_count'] ?? 0) > 0): ?>
                                                <?php
                                                $bImp = (int) ($b['impressions_count'] ?? 0);
                                                $bClk = (int) ($b['clicks_count'] ?? 0);
                                                $bCtr = $bImp > 0 ? round(($bClk / $bImp) * 100, 2) : 0;
                                                ?>
                                                <span class="font-semibold text-[#0B3B5C]">
                                                    <?= number_format($bImp, 0, ',', '.') ?> tayang · <?= number_format($bClk, 0, ',', '.') ?> klik (CTR <?= $bCtr ?>%)
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="/admin/banners?edit=<?= (int) $b['id'] ?>" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Edit</a>
                                    <form action="/admin/banners/<?= (int) $b['id'] ?>/toggle" method="post" class="inline">
                                        <?= App\Core\Csrf::field() ?>
                                        <button type="submit" class="td-btn <?= $active ? 'td-btn-danger' : 'td-btn-emerald' ?> text-xs min-h-[36px] px-3">
                                            <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
