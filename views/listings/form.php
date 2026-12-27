<?php
declare(strict_types=1);
App\Core\View::partial('icons');

$errors = is_array($errors ?? null) ? $errors : [];
$isEdit = !empty($isEdit);
$actionUrl = $isEdit ? '/jual/' . (int) $listing['id'] . '/edit' : '/jual/baru';

$selectedGame = null;
foreach ($games as $g) {
    if ((int) $g['id'] === (int) $selectedGameId) {
        $selectedGame = $g;
        break;
    }
}
if ($selectedGame === null && !empty($games)) {
    $selectedGame = $games[0];
}

$oldAttrs = is_array($_SESSION['_old']['attributes'] ?? null)
    ? $_SESSION['_old']['attributes']
    : ($isEdit && is_array($listing['attributes'] ?? null) ? $listing['attributes'] : []);

$valType = old_input('type', $isEdit ? (string) $listing['type'] : 'item');
$valDelivery = old_input('delivery_method', $isEdit ? (string) $listing['delivery_method'] : (string) ($selectedGame['allowed_delivery_methods'][0] ?? ''));
$valTitle = old_input('title', $isEdit ? (string) $listing['title'] : '');
$valPrice = old_input('price', $isEdit ? (string) $listing['price'] : '');
$valDesc = old_input('description', $isEdit ? (string) $listing['description'] : '');
$valStatus = old_input('status', $isEdit ? (string) $listing['status'] : 'active');

$selSlug = (string) ($selectedGame['slug'] ?? '');
$selGenre = (string) ($selectedGame['genre'] ?? '');
$isDigitalSel = App\Services\UploadService::isDigitalCategory($selSlug, $selGenre);
$isAiSaasSel = $selGenre === 'ai_saas';
if ($isDigitalSel) {
    $valType = 'akun';
}

$valServer = old_input('server_name', $isEdit ? (string) ($listing['server_name'] ?? '') : '');
$valUnit = old_input('unit_label', $isEdit ? (string) ($listing['unit_label'] ?? 'pcs') : ($isDigitalSel ? 'Akun' : ($valType === 'koin' ? '1K Koin' : 'pcs')));
$valStock = old_input('stock', $isEdit ? (string) ($listing['stock'] ?? 1) : '1');
$valMinQty = old_input('min_order_qty', $isEdit ? (string) ($listing['min_order_qty'] ?? 1) : '1');
$hideServerInitially = $isDigitalSel || $selSlug === 'ingress';
$hideStockInitially = ($valType === 'akun') && !$isDigitalSel;

$deliveryLabels = App\Core\Copy::raw('listing.delivery_labels') ?: [];
$genreLabels = App\Core\Copy::raw('catalog.genres') ?: [];
$gamesPayload = [];
$gamesOrder = [];
foreach ($games as $g) {
    $gGenre = (string) ($g['genre'] ?? '');
    $gIdStr = (string) $g['id'];
    $gamesOrder[] = $gIdStr;
    $gamesPayload[$gIdStr] = [
        'id' => (int) $g['id'],
        'slug' => (string) $g['slug'],
        'genre' => $gGenre,
        'group_label' => (string) ($genreLabels[$gGenre] ?? 'Game'),
        'icon_path' => (string) ($g['icon_path'] ?? ''),
        'name' => (string) $g['name'],
        'allowed_delivery_methods' => $g['allowed_delivery_methods'],
        'attribute_schema' => $g['attribute_schema'],
        'risk_note' => (string) $g['risk_note'],
    ];
}
$selectedGroupLabel = (string) ($genreLabels[$selGenre] ?? 'Game');
$attrsHeadingInit = $isAiSaasSel
    ? 'Spesifikasi Layanan & Akses'
    : ($isDigitalSel ? 'Spesifikasi Akun Digital' : 'Spesifikasi Khusus Game');
$riskTitleInit = $isAiSaasSel
    ? 'Catatan Keamanan Layanan'
    : ($isDigitalSel ? 'Catatan Keamanan Akun Digital' : 'Catatan Keamanan Game');

$settingSvc = new App\Services\SettingService();
$curSellerId = (int) ((App\Core\Session::get('auth_user')['id'] ?? 0));
$sellerTierInfo = (new App\Services\SellerTierService())->resolveForSeller($curSellerId);
$feeConfig = [
    'fee_percent' => $settingSvc->int('fee_percent', 4),
    'fee_bps' => (int) ($sellerTierInfo['fee_bps'] ?? ($settingSvc->int('fee_percent', 4) * 100)),
    'fee_percent_label' => (string) ($sellerTierInfo['fee_percent_label'] ?? ($settingSvc->int('fee_percent', 4) . '%')),
    'tier_name' => (string) ($sellerTierInfo['name'] ?? ''),
    'fee_min_amount' => $settingSvc->int('fee_min_amount', 3000),
    'fee_max_amount' => $settingSvc->int('fee_max_amount', 100000),
    'fee_payer' => $settingSvc->string('fee_payer', 'split'),
];
?>

<section class="td-container py-6 sm:py-10 space-y-6">
    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs text-[#5B6578]">
                <a href="/jual" class="hover:text-[#00B65E] transition-colors">Listing Saya</a>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-[#111827]"><?= e($isEdit ? 'Edit Listing' : 'Pasang Listing Baru') ?></span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]">
                <?= e($isEdit ? copy_text('listing.edit_title') : copy_text('listing.create_title')) ?>
            </h1>
            <p class="text-xs sm:text-sm text-[#5B6578]"><?= e(copy_text('listing.create_sub')) ?></p>
        </div>
        <a href="/jual" class="td-btn td-btn-secondary text-xs min-h-[40px] px-4 shrink-0 self-start sm:self-auto">
            <?= td_icon('arrow-left', 'w-4 h-4') ?>
            <span>Kembali ke Listing Saya</span>
        </a>
    </div>

    <?php if (!empty($errors['form'])): ?>
        <div role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
            <?= e((string) $errors['form']) ?>
        </div>
    <?php endif; ?>

    <form action="<?= e($actionUrl) ?>" method="post" enctype="multipart/form-data" data-listing-form>
        <?= App\Core\Csrf::field() ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- KOLOM KIRI: 4 Kartu Seksi Form Rapi -->
            <div class="lg:col-span-8 td-form-card-stack min-w-0">

                <!-- SEKSI 1: Kategori Game, Tipe, Pengiriman, & Server -->
                <div class="td-card td-form-section-card space-y-5">
                    <div class="flex items-center gap-3.5 pb-4 border-b border-[#E5E9F0]">
                        <span class="w-8 h-8 rounded-full bg-[#E8F8F0] text-[#008A45] text-xs font-extrabold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <h2 class="text-base font-bold text-[#14213D]">Kategori Produk, Tipe Jualan, &amp; Pengiriman</h2>
                            <p class="text-xs text-[#5B6578]">Pilih game atau layanan digital, jenis barang yang dijual, dan metode serah terima.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="listing-cat-trigger" class="td-label"><?= e(copy_text('listing.field_game')) ?> <span class="text-[#DC2626]">*</span></label>
                            <div class="td-cat-picker" data-cat-picker>
                                <button
                                    type="button"
                                    id="listing-cat-trigger"
                                    data-cat-trigger
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    <?= $isEdit ? 'disabled' : '' ?>
                                    class="td-cat-trigger <?= $isEdit ? 'opacity-70 cursor-not-allowed' : '' ?>"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <?php if (!empty($selectedGame['icon_path'])): ?>
                                            <img src="<?= e((string) $selectedGame['icon_path']) ?>" alt="" data-cat-trigger-icon class="w-6 h-6 rounded-[6px] object-cover shrink-0">
                                        <?php else: ?>
                                            <img src="" alt="" data-cat-trigger-icon class="w-6 h-6 rounded-[6px] object-cover shrink-0 hidden">
                                        <?php endif; ?>
                                        <span data-cat-trigger-name class="font-semibold truncate"><?= e((string) ($selectedGame['name'] ?? 'Pilih kategori')) ?></span>
                                    </span>
                                    <span class="flex items-center gap-2 shrink-0">
                                        <span data-cat-trigger-group class="td-cat-group-pill"><?= e($selectedGroupLabel) ?></span>
                                        <?php if (!$isEdit): ?>
                                            <?= td_icon('chevron-down', 'w-4 h-4 text-[#5B6578]') ?>
                                        <?php endif; ?>
                                    </span>
                                </button>

                                <?php if (!$isEdit): ?>
                                    <div data-cat-dropdown class="td-cat-dropdown hidden" role="dialog" aria-label="Pilih kategori produk">
                                        <div class="td-cat-search-wrap">
                                            <?= td_icon('search', 'w-4 h-4 text-[#5B6578] shrink-0') ?>
                                            <input
                                                type="text"
                                                data-cat-search
                                                autocomplete="off"
                                                placeholder="Ketik nama game, AI tools, SaaS, email, atau streaming..."
                                                aria-label="Cari kategori produk"
                                                class="td-cat-search"
                                            >
                                            <button type="button" data-cat-clear class="hidden text-xs text-[#5B6578] hover:text-[#14213D] px-1" aria-label="Hapus pencarian">&times;</button>
                                        </div>
                                        <div data-cat-list role="listbox" class="td-cat-list"></div>
                                        <p data-cat-empty class="hidden px-4 py-6 text-center text-xs text-[#5B6578]">Kategori tidak ditemukan, coba kata kunci lain.</p>
                                    </div>
                                <?php endif; ?>

                                <select id="listing-game" name="game_id" class="sr-only" tabindex="-1" aria-hidden="true" <?= $isEdit ? 'disabled' : '' ?> data-game-select>
                                    <?php foreach ($games as $g): ?>
                                        <option value="<?= (int) $g['id'] ?>" <?= (int) $g['id'] === (int) ($selectedGame['id'] ?? 0) ? 'selected' : '' ?>>
                                            <?= e((string) $g['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($isEdit): ?>
                                <input type="hidden" name="game_id" value="<?= (int) $listing['game_id'] ?>">
                            <?php endif; ?>
                            <?php if (!empty($errors['game_id'])): ?>
                                <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['game_id']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="listing-type" class="td-label"><?= e(copy_text('listing.field_type')) ?> <span class="text-[#DC2626]">*</span></label>
                            <select id="listing-type" name="type" class="td-input" data-type-select>
                                <option value="item" <?= $valType === 'item' ? 'selected' : '' ?> <?= $isDigitalSel ? 'disabled hidden' : '' ?>><?= e(copy_text('listing.type_item')) ?></option>
                                <option value="koin" <?= $valType === 'koin' ? 'selected' : '' ?> <?= $isDigitalSel ? 'disabled hidden' : '' ?>><?= e(copy_text('listing.type_koin')) ?></option>
                                <option value="akun" <?= $valType === 'akun' ? 'selected' : '' ?>><?= e($selSlug === 'facebook' ? 'Akun / Halaman Facebook' : ($isAiSaasSel ? 'Akun / Langganan / Akses' : ($isDigitalSel ? 'Akun Digital / Email' : copy_text('listing.type_akun')))) ?></option>
                            </select>
                            <p data-type-lock-hint class="mt-1 text-xs text-[#5B6578] <?= $isDigitalSel ? '' : 'hidden' ?>">
                                Kategori digital mendukung jual satuan maupun bulk (stok banyak) serta pengiriman file .txt atau .xlsx di chat pesanan.
                            </p>
                            <?php if (!empty($errors['type'])): ?>
                                <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['type']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="listing-delivery" class="td-label"><?= e(copy_text('listing.field_delivery')) ?> <span class="text-[#DC2626]">*</span></label>
                            <select id="listing-delivery" name="delivery_method" class="td-input" data-delivery-select>
                                <?php foreach (($selectedGame['allowed_delivery_methods'] ?? []) as $dm): ?>
                                    <option value="<?= e((string) $dm) ?>" <?= $valDelivery === (string) $dm ? 'selected' : '' ?>>
                                        <?= e((string) ($deliveryLabels[$dm] ?? $dm)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($errors['delivery_method'])): ?>
                                <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['delivery_method']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div data-server-field-wrap class="<?= $hideServerInitially ? 'hidden' : '' ?>">
                            <label for="listing-server" class="td-label">Nama Server / Realm</label>
                            <input
                                id="listing-server"
                                type="text"
                                name="server_name"
                                maxlength="120"
                                value="<?= e($valServer) ?>"
                                placeholder="Contoh: Siel, Israphel, Stormrage, Original Server"
                                class="td-input"
                                data-preview-trigger
                            >
                        </div>
                    </div>

                    <!-- Spesifikasi Produk langsung di Seksi 1 agar tidak membingungkan -->
                    <div data-attrs-section class="pt-4 border-t border-[#E5E9F0] space-y-3">
                        <p data-attrs-heading class="text-xs font-bold uppercase tracking-wider text-[#5B6578]"><?= e($attrsHeadingInit) ?></p>
                        <div data-dynamic-attributes class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach (($selectedGame['attribute_schema']['fields'] ?? []) as $field): ?>
                                <?php
                                $fname = (string) ($field['name'] ?? '');
                                $flabel = (string) ($field['label'] ?? $fname);
                                $ftype = (string) ($field['type'] ?? 'text');
                                $fval = is_scalar($oldAttrs[$fname] ?? null) ? (string) $oldAttrs[$fname] : '';
                                $fErr = $errors['attr_' . $fname] ?? '';
                                $fOpts = is_array($field['options'] ?? null) ? $field['options'] : [];
                                $usePills = $ftype === 'select' && count($fOpts) > 0 && count($fOpts) <= 6;
                                $spanFull = $ftype === 'textarea' || ($usePills && count($fOpts) >= 4);
                                $showForTypes = is_array($field['show_for_types'] ?? null) ? $field['show_for_types'] : [];
                                $hideForCurrentType = $showForTypes !== [] && !in_array($valType, $showForTypes, true);
                                ?>
                                <div
                                    class="<?= $spanFull ? 'sm:col-span-2' : '' ?> <?= $hideForCurrentType ? 'hidden' : '' ?>"
                                    <?= $showForTypes !== [] ? 'data-show-for-types="' . e(implode(',', $showForTypes)) . '"' : '' ?>
                                >
                                    <label for="attr-<?= e($fname) ?>" class="td-label">
                                        <?= e($flabel) ?>
                                        <?php if (!empty($field['required'])): ?>
                                            <span class="text-[#DC2626]">*</span>
                                        <?php endif; ?>
                                    </label>
                                    <?php if ($usePills): ?>
                                        <input type="hidden" id="attr-<?= e($fname) ?>" name="attributes[<?= e($fname) ?>]" value="<?= e($fval) ?>" data-choice-input data-attr-label="<?= e($flabel) ?>">
                                        <div class="td-choice-pills" role="group" aria-label="<?= e($flabel) ?>">
                                            <?php foreach ($fOpts as $opt): ?>
                                                <?php $oVal = (string) ($opt['value'] ?? ''); $oLbl = (string) ($opt['label'] ?? $oVal); ?>
                                                <button
                                                    type="button"
                                                    data-choice-pill
                                                    data-choice-value="<?= e($oVal) ?>"
                                                    data-choice-label="<?= e($oLbl) ?>"
                                                    aria-pressed="<?= $fval === $oVal ? 'true' : 'false' ?>"
                                                    class="td-choice-pill <?= $fval === $oVal ? 'is-active' : '' ?>"
                                                ><?= e($oLbl) ?></button>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php elseif ($ftype === 'select'): ?>
                                        <select id="attr-<?= e($fname) ?>" name="attributes[<?= e($fname) ?>]" class="td-input">
                                            <option value="">Pilih <?= e($flabel) ?></option>
                                            <?php foreach ($fOpts as $opt): ?>
                                                <option value="<?= e((string) $opt['value']) ?>" <?= $fval === (string) $opt['value'] ? 'selected' : '' ?>>
                                                    <?= e((string) $opt['label']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif ($ftype === 'textarea'): ?>
                                        <textarea id="attr-<?= e($fname) ?>" name="attributes[<?= e($fname) ?>]" rows="3" placeholder="<?= e((string) ($field['placeholder'] ?? '')) ?>" class="td-input"><?= e($fval) ?></textarea>
                                    <?php elseif ($ftype === 'number'): ?>
                                        <input id="attr-<?= e($fname) ?>" type="number" name="attributes[<?= e($fname) ?>]" value="<?= e($fval) ?>" <?= isset($field['min']) ? 'min="' . (int) $field['min'] . '"' : '' ?> <?= isset($field['max']) ? 'max="' . (int) $field['max'] . '"' : '' ?> class="td-input">
                                    <?php else: ?>
                                        <input id="attr-<?= e($fname) ?>" type="text" name="attributes[<?= e($fname) ?>]" value="<?= e($fval) ?>" placeholder="<?= e((string) ($field['placeholder'] ?? '')) ?>" class="td-input">
                                    <?php endif; ?>
                                    <?php if ($fErr !== ''): ?>
                                        <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $fErr) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- SEKSI 2: Harga Satuan, Satuan Manual, Stok, & Minimal Beli -->
                <div class="td-card td-form-section-card space-y-5">
                    <div class="flex items-center gap-3.5 pb-4 border-b border-[#E5E9F0]">
                        <span class="w-8 h-8 rounded-full bg-[#E8F8F0] text-[#008A45] text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <h2 class="text-base font-bold text-[#14213D]">Harga Satuan &amp; Ketersediaan Stok</h2>
                            <p class="text-xs text-[#5B6578]">Atur harga per satuan serta stok yang siap dikirim. Pembeli bisa menentukan jumlah beli sendiri.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="listing-price" class="td-label">Harga per Satuan (Rp) <span class="text-[#DC2626]">*</span></label>
                            <div class="td-rupiah-wrap">
                                <span class="td-rupiah-prefix">Rp</span>
                                <input id="listing-price" type="text" inputmode="numeric" data-rupiah-input data-preview-trigger name="price" value="<?= e($valPrice) ?>" placeholder="15.000" required class="td-rupiah-input">
                            </div>
                            <?php if (!empty($errors['price'])): ?>
                                <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['price']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div data-stock-qty-fields class="<?= $hideStockInitially ? 'hidden' : '' ?>">
                            <label for="listing-unit" class="td-label">Satuan Harga (ketik manual)</label>
                            <input
                                id="listing-unit"
                                type="text"
                                name="unit_label"
                                maxlength="40"
                                value="<?= e($valUnit) ?>"
                                placeholder="<?= e($isDigitalSel ? 'Contoh: Akun, Slot, Bulan, atau Paket' : 'Contoh: 1K Gold, 100K Kinah, 100 Lucent, pcs') ?>"
                                class="td-input"
                                data-preview-trigger
                            >
                            <p data-unit-hint class="mt-1 text-[11px] text-[#5B6578]">
                                <?php if ($isDigitalSel): ?>
                                    Contoh penulisan: <span class="font-medium text-[#14213D]">Akun</span>, <span class="font-medium text-[#14213D]">Slot</span>, <span class="font-medium text-[#14213D]">Bulan</span>, atau <span class="font-medium text-[#14213D]">Paket</span>.
                                <?php else: ?>
                                    Contoh penulisan: <span class="font-medium text-[#14213D]">1K Gold</span>, <span class="font-medium text-[#14213D]">100K Kinah</span>, <span class="font-medium text-[#14213D]">100 Lucent</span>, <span class="font-medium text-[#14213D]">1 DL</span>, atau <span class="font-medium text-[#14213D]">pcs</span>.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <div data-stock-qty-fields class="grid grid-cols-1 sm:grid-cols-2 gap-4 <?= $hideStockInitially ? 'hidden' : '' ?>">
                        <div>
                            <label for="listing-stock" class="td-label">Stok Tersedia</label>
                            <input
                                id="listing-stock"
                                type="text"
                                inputmode="numeric"
                                data-rupiah-input
                                name="stock"
                                value="<?= e($valStock) ?>"
                                placeholder="Contoh: 1.000.000"
                                class="td-input"
                                data-preview-trigger
                            >
                            <?php if (!empty($errors['stock'])): ?>
                                <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['stock']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="listing-min-qty" class="td-label">Minimal Pembelian</label>
                            <input
                                id="listing-min-qty"
                                type="text"
                                inputmode="numeric"
                                data-rupiah-input
                                name="min_order_qty"
                                value="<?= e($valMinQty) ?>"
                                placeholder="Contoh: 1 atau 100.000"
                                class="td-input"
                                data-preview-trigger
                            >
                            <p class="mt-1 text-[11px] text-[#5B6578]">Jumlah minimal per checkout (default 1).</p>
                        </div>
                    </div>
                </div>

                <!-- SEKSI 3: Judul & Deskripsi Produk -->
                <div class="td-card td-form-section-card space-y-5">
                    <div class="flex items-center gap-3.5 pb-4 border-b border-[#E5E9F0]">
                        <span class="w-8 h-8 rounded-full bg-[#E8F8F0] text-[#008A45] text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                        <div>
                            <h2 class="text-base font-bold text-[#14213D]">Judul &amp; Deskripsi Produk</h2>
                            <p class="text-xs text-[#5B6578]">Tulis judul yang jelas dan jelaskan detail produk agar pembeli langsung percaya.</p>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="listing-title" class="td-label mb-1.5"><?= e(copy_text('listing.field_title')) ?> <span class="text-[#DC2626]">*</span></label>
                            <span data-title-counter class="text-[11px] font-mono text-[#5B6578]"><?= mb_strlen($valTitle) ?>/180</span>
                        </div>
                        <input id="listing-title" type="text" name="title" maxlength="180" value="<?= e($valTitle) ?>" placeholder="<?= e(copy_text('listing.field_title_placeholder')) ?>" required class="td-input" data-preview-trigger>
                        <?php if (!empty($errors['title'])): ?>
                            <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['title']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="listing-desc" class="td-label"><?= e(copy_text('listing.field_description')) ?> <span class="text-[#DC2626]">*</span></label>
                        <textarea id="listing-desc" name="description" rows="5" required placeholder="<?= e(copy_text('listing.field_description_placeholder')) ?>" class="td-input"><?= e($valDesc) ?></textarea>
                        <?php if (!empty($errors['description'])): ?>
                            <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['description']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- SEKSI 4: Foto Pendukung & Konfirmasi Publikasi -->
                <div class="td-card td-form-section-card space-y-5">
                    <div class="flex items-center gap-3.5 pb-4 border-b border-[#E5E9F0]">
                        <span class="w-8 h-8 rounded-full bg-[#E8F8F0] text-[#008A45] text-xs font-extrabold flex items-center justify-center shrink-0">4</span>
                        <div>
                            <h2 class="text-base font-bold text-[#14213D]">Screenshot Pendukung &amp; Publikasi</h2>
                            <p class="text-xs text-[#5B6578]">Unggah foto asli produk, bukti langganan, stok koin, atau profil akun (maks 4 gambar, 5 MB per file).</p>
                        </div>
                    </div>

                    <div class="space-y-3" data-file-dropzone>
                        <label for="listing-images" class="block rounded-[14px] border-2 border-dashed border-[#CBD5E1] bg-[#F8FAFC] hover:bg-[#E8F8F0] hover:border-[#00B65E] p-6 text-center cursor-pointer transition-colors space-y-2">
                            <span class="w-11 h-11 mx-auto rounded-full bg-white border border-[#E5E9F0] text-[#008A45] flex items-center justify-center shadow-sm">
                                <?= td_icon('upload', 'w-5 h-5') ?>
                            </span>
                            <span class="block text-sm font-bold text-[#111827]" data-file-label>Pilih screenshot atau foto pendukung (maks 4 gambar)</span>
                            <span class="block text-xs text-[#5B6578]" data-file-meta>Format JPG, PNG, atau WebP (maks 5 MB per gambar)</span>
                            <input id="listing-images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" data-file-input data-listing-img-input>
                        </label>
                        <div data-listing-img-preview class="hidden grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                        <?php if (!empty($errors['images'])): ?>
                            <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['images']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($isEdit): ?>
                        <div>
                            <label for="listing-status" class="td-label"><?= e(copy_text('listing.field_status')) ?></label>
                            <select id="listing-status" name="status" class="td-input">
                                <option value="active" <?= $valStatus === 'active' ? 'selected' : '' ?>><?= e(copy_text('listing.status_labels.active')) ?></option>
                                <option value="paused" <?= $valStatus === 'paused' ? 'selected' : '' ?>><?= e(copy_text('listing.status_labels.paused')) ?></option>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3 pt-2 border-t border-[#E5E9F0]">
                            <label class="flex items-start gap-2.5 text-sm text-[#14213D] cursor-pointer">
                                <input type="checkbox" name="ownership_declared" value="1" class="mt-1 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('ownership_declared') === '1' ? 'checked' : '' ?>>
                                <span><?= e(copy_text('listing.ownership_label')) ?></span>
                            </label>
                            <?php if (!empty($errors['ownership_declared'])): ?>
                                <p class="text-xs text-[#DC2626]"><?= e((string) $errors['ownership_declared']) ?></p>
                            <?php endif; ?>

                            <div data-non-store-wrap class="<?= empty($selectedGame['attribute_schema']['disallowed_notice']) ? 'hidden' : '' ?>">
                                <label class="flex items-start gap-2.5 text-sm text-[#14213D] cursor-pointer">
                                    <input type="checkbox" name="confirm_non_store" value="1" class="mt-1 w-4 h-4 rounded border-[#E3E7EE]" <?= old_input('confirm_non_store') === '1' ? 'checked' : '' ?>>
                                    <span><?= e(copy_text('listing.non_store_label')) ?></span>
                                </label>
                                <?php if (!empty($errors['confirm_non_store'])): ?>
                                    <p class="text-xs text-[#DC2626] mt-1"><?= e((string) $errors['confirm_non_store']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t border-[#E5E9F0]">
                        <a href="/jual" class="td-btn td-btn-secondary"><?= e(copy_text('buttons.cancel')) ?></a>
                        <button type="submit" class="td-btn td-btn-emerald px-6">
                            <?= e($isEdit ? copy_text('listing.submit_edit') : copy_text('listing.submit_create')) ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN STICKY: Live Preview, Simulasi Pendapatan, & Catatan Risiko -->
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
                <div class="td-card p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-sm font-bold text-[#14213D]">Ringkasan Listing</h2>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E8F8F0] text-[#008A45]">Live Preview</span>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#5B6578]">Kategori</span>
                            <span data-pv-game class="font-bold text-[#14213D] text-right truncate"><?= e((string) ($selectedGame['name'] ?? '-')) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#5B6578]">Tipe</span>
                            <span data-pv-type class="font-semibold text-[#14213D]"><?= e($valType === 'akun' ? 'Akun' : ($valType === 'koin' ? 'Koin / Mata Uang' : 'Item')) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#5B6578]">Pengiriman</span>
                            <span data-pv-delivery class="font-semibold text-[#14213D] text-right"><?= e((string) ($deliveryLabels[$valDelivery] ?? '-')) ?></span>
                        </div>
                        <div data-pv-server-row class="flex items-center justify-between gap-2 <?= $valServer === '' ? 'hidden' : '' ?>">
                            <span class="text-[#5B6578]">Server</span>
                            <span data-pv-server class="font-semibold text-[#008A45] text-right"><?= e($valServer) ?></span>
                        </div>
                        <div data-pv-stock-row class="flex items-center justify-between gap-2 <?= $hideStockInitially ? 'hidden' : '' ?>">
                            <span class="text-[#5B6578]">Stok</span>
                            <span data-pv-stock class="font-semibold text-[#14213D]"><?= e($valStock) ?> <?= e($valUnit) ?></span>
                        </div>
                        <div data-pv-attrs class="space-y-2"></div>
                    </div>

                    <div class="pt-3 border-t border-[#E5E9F0] space-y-2">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs text-[#5B6578]">Harga per Satuan</span>
                            <span data-pv-price class="text-base font-extrabold text-[#0B3B5C]">Rp 0</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="text-[#5B6578]">Estimasi Biaya Penjual (<?= e((string) $feeConfig['fee_percent_label']) ?><?= !empty($feeConfig['tier_name']) ? ' · ' . e((string) $feeConfig['tier_name']) : '' ?>)</span>
                            <span data-pv-fee class="font-semibold text-[#5B6578]">Rp 0</span>
                        </div>
                        <div class="rounded-[10px] bg-[#E8F8F0] border border-[#A7F3D0] px-3.5 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-[#065F46]">Estimasi Terima Bersih</span>
                            <span data-pv-net class="text-sm font-extrabold text-[#008A45]">Rp 0</span>
                        </div>
                        <p class="text-[11px] text-[#5B6578] leading-relaxed">
                            Perhitungan di atas adalah estimasi per 1 satuan (untuk transaksi multi-unit, biaya dihitung dari total subtotal pesanan).
                        </p>
                    </div>
                </div>

                <div data-game-risk-box class="rounded-[14px] border border-[#FCD34D] bg-[#FFFBEB] p-4 sm:p-5 space-y-1.5 text-xs sm:text-sm text-[#78350F]">
                    <p class="font-bold text-[#92400E] flex items-center gap-1.5">
                        <?= td_icon('alert', 'w-4 h-4 shrink-0') ?>
                        <span data-game-risk-title><?= e($riskTitleInit) ?></span>
                    </p>
                    <p data-game-risk-text class="leading-relaxed"><?= e((string) ($selectedGame['risk_note'] ?? '')) ?></p>
                </div>

                <div class="td-card p-5 space-y-2.5 text-xs text-[#5B6578]">
                    <p class="font-bold text-sm text-[#14213D]">Tips agar Listing Cepat Laku</p>
                    <ul data-tips-list class="space-y-1.5 list-disc pl-4 leading-relaxed">
                        <?php if ($isDigitalSel): ?>
                            <li>Cantumkan paket atau tier, masa aktif, tipe akses (Private/Shared/Invite), dan garansi di judul.</li>
                            <li>Unggah screenshot asli halaman billing atau profil akun tanpa menyertakan nomor WA atau Telegram.</li>
                            <li>Aktifkan fitur <strong>Boost Listing</strong> di menu Iklan setelah terbit agar tampil di urutan teratas.</li>
                        <?php else: ?>
                            <li>Cantumkan nama Server, nominal satuan, atau spesifikasi utama di judul.</li>
                            <li>Unggah screenshot asli yang jernih tanpa menyertakan nomor WA atau Telegram.</li>
                            <li>Aktifkan fitur <strong>Boost Listing</strong> di menu Iklan setelah terbit agar tampil di urutan teratas.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </aside>
        </div>
    </form>
</section>

<script id="td-games-schema" type="application/json"><?= json_encode([
    'games' => $gamesPayload,
    'gamesOrder' => $gamesOrder,
    'deliveryLabels' => $deliveryLabels,
    'feeConfig' => $feeConfig,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
