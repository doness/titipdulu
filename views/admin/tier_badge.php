<?php
declare(strict_types=1);

use App\Services\SellerTierService;

App\Core\View::partial('icons');

$officialStoreEnabled = !empty($officialStoreEnabled);
$starSellerEnabled = !empty($starSellerEnabled);
$tierEnabled = !empty($tierEnabled);
$badgeEnabled = !empty($badgeEnabled);
$plans = is_array($plans ?? null) ? $plans : [];
$planCounts = is_array($planCounts ?? null) ? $planCounts : [];
$badges = is_array($badges ?? null) ? $badges : [];
$manualAwards = is_array($manualAwards ?? null) ? $manualAwards : [];
$usersList = is_array($usersList ?? null) ? $usersList : [];
$csrfField = App\Core\Csrf::field();

$audienceLabels = [
    'all' => 'Penjual & Pembeli',
    'seller' => 'Khusus Penjual',
    'buyer' => 'Khusus Pembeli',
];
?>

<section class="td-container py-8 sm:py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/tier-badge',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-[#14213D]">Manajemen Tier Penjual &amp; Badge</h1>
                    <p class="text-xs sm:text-sm text-[#5B6578]">Kontrol aktivasi, komisi berjenjang 3-Tier (6.5% / 5.5% / 4.5%), dan seluruh daftar Badge Penjual &amp; Pembeli.</p>
                </div>
                <form action="/admin/tier-badge/recalc" method="post">
                    <?= $csrfField ?>
                    <button type="submit" class="td-btn td-btn-secondary text-xs min-h-[40px] px-4">
                        <?= td_icon('clock', 'w-4 h-4') ?>
                        <span>Hitung Ulang Tier Penjual</span>
                    </button>
                </form>
            </div>

            <form action="/admin/tier-badge/flags" method="post" class="td-card p-6 space-y-5">
                <?= $csrfField ?>
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E5E9F0]">
                    <div>
                        <h2 class="text-base font-bold text-[#14213D]">Panel Aktivasi Fitur (Master Switch)</h2>
                        <p class="text-xs text-[#5B6578]">Fitur tidak berjalan otomatis sebelum kamu mengaktifkannya di sini.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="td-store-stat-box flex items-start gap-3 cursor-pointer" style="<?= $officialStoreEnabled ? 'border-color:#2563EB;' : '' ?>">
                        <input type="checkbox" name="feature_official_store_enabled" value="1" class="mt-1 w-4 h-4 rounded shrink-0" <?= $officialStoreEnabled ? 'checked' : '' ?>>
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-[#14213D]">Official Store (Prioritas #1)</span>
                                <span class="td-ubadge <?= $officialStoreEnabled ? 'td-ubadge-official' : 'td-ubadge-slate' ?> text-[10px]">
                                    <?= $officialStoreEnabled ? 'AKTIF' : 'NONAKTIF' ?>
                                </span>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed">
                                Menampilkan badge Official Store di profil toko, beranda, dan listing serta memprioritaskan produknya di urutan teratas setelah iklan Boost
                            </p>
                        </div>
                    </label>

                    <label class="td-store-stat-box flex items-start gap-3 cursor-pointer" style="<?= $starSellerEnabled ? 'border-color:#D97706;' : '' ?>">
                        <input type="checkbox" name="feature_star_seller_enabled" value="1" class="mt-1 w-4 h-4 rounded shrink-0" <?= $starSellerEnabled ? 'checked' : '' ?>>
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-[#14213D]">Star Seller (Prioritas #2)</span>
                                <span class="td-ubadge <?= $starSellerEnabled ? 'td-ubadge-star-seller' : 'td-ubadge-slate' ?> text-[10px]">
                                    <?= $starSellerEnabled ? 'AKTIF' : 'NONAKTIF' ?>
                                </span>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed">
                                Menampilkan badge Star Seller di profil toko, beranda, dan listing serta memprioritaskan produknya di atas penjual reguler
                            </p>
                        </div>
                    </label>

                    <label class="td-store-stat-box flex items-start gap-3 cursor-pointer" style="<?= $tierEnabled ? 'border-color:#00B65E;' : '' ?>">
                        <input type="checkbox" name="feature_seller_tier_plan_enabled" value="1" class="mt-1 w-4 h-4 rounded shrink-0" <?= $tierEnabled ? 'checked' : '' ?>>
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-[#14213D]">Sistem 3-Tier Penjual &amp; Fee Berjenjang</span>
                                <span class="td-ubadge <?= $tierEnabled ? 'td-ubadge-emerald' : 'td-ubadge-slate' ?> text-[10px]">
                                    <?= $tierEnabled ? 'AKTIF' : 'NONAKTIF' ?>
                                </span>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed">
                                Jika aktif, potongan penjual mengikuti tier (6.5% / 5.5% / 4.5%) dan badge tier tampil di toko, listing, serta halaman Biaya
                            </p>
                        </div>
                    </label>

                    <label class="td-store-stat-box flex items-start gap-3 cursor-pointer" style="<?= $badgeEnabled ? 'border-color:#00B65E;' : '' ?>">
                        <input type="checkbox" name="feature_user_badges_enabled" value="1" class="mt-1 w-4 h-4 rounded shrink-0" <?= $badgeEnabled ? 'checked' : '' ?>>
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-[#14213D]">Sistem Badge Penjual &amp; Pembeli</span>
                                <span class="td-ubadge <?= $badgeEnabled ? 'td-ubadge-emerald' : 'td-ubadge-slate' ?> text-[10px]">
                                    <?= $badgeEnabled ? 'AKTIF' : 'NONAKTIF' ?>
                                </span>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed">
                                Menampilkan badge Member Baru, Masa Gabung 1-5+ Tahun, dan badge pencapaian penjual &amp; pembeli di profil toko, listing, dan halaman akun
                            </p>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="td-btn td-btn-emerald text-xs min-h-[40px] px-5">Simpan Status Aktivasi</button>
                </div>
            </form>

            <div class="td-card p-6 space-y-5">
                <div class="pb-3 border-b border-[#E5E9F0]">
                    <h2 class="text-base font-bold text-[#14213D]">Konfigurasi 3-Tier Penjual</h2>
                    <p class="text-xs text-[#5B6578]">Atur nama tier, persentase potongan komisi, serta syarat minimal untuk naik level otomatis.</p>
                </div>

                <div class="space-y-4">
                    <?php foreach ($plans as $p): ?>
                        <?php
                        $pCode = (string) $p['code'];
                        $pCount = (int) ($planCounts[$pCode] ?? 0);
                        $pFeePct = rtrim(rtrim(number_format(((int) $p['fee_bps']) / 100, 2, '.', ''), '0'), '.');
                        ?>
                        <form action="/admin/tier-badge/tier/<?= (int) $p['id'] ?>" method="post" class="rounded-[12px] border border-[#E5E9F0] bg-[#FAFBFD] p-4 space-y-3">
                            <?= $csrfField ?>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-[#14213D]"><?= e((string) $p['name']) ?></span>
                                    <span class="text-[11px] font-mono text-[#5B6578]">(<?= e($pCode) ?>)</span>
                                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[10px]"><?= $pCount ?> pengguna</span>
                                </div>
                                <span class="text-sm font-extrabold text-[#008A45]">Fee <?= e(SellerTierService::formatBpsPercent((int) $p['fee_bps'])) ?></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                <div>
                                    <label class="td-label text-[11px]">Nama Tier</label>
                                    <input type="text" name="name" value="<?= e((string) $p['name']) ?>" required class="td-input text-xs min-h-[38px]">
                                </div>
                                <div>
                                    <label class="td-label text-[11px]">Potongan Fee (%)</label>
                                    <input type="text" name="fee_percent" value="<?= e($pFeePct) ?>" required class="td-input text-xs min-h-[38px]">
                                </div>
                                <div>
                                    <label class="td-label text-[11px]">Min. Transaksi</label>
                                    <input type="number" name="min_sales" min="0" value="<?= (int) $p['min_sales'] ?>" class="td-input text-xs min-h-[38px]">
                                </div>
                                <div>
                                    <label class="td-label text-[11px]">Min. Rating</label>
                                    <input type="text" name="min_rating" value="<?= e((string) $p['min_rating']) ?>" class="td-input text-xs min-h-[38px]">
                                </div>
                                <div>
                                    <label class="td-label text-[11px]">Maks. Sengketa (%)</label>
                                    <input type="text" name="max_dispute_rate" value="<?= e((string) $p['max_dispute_rate']) ?>" class="td-input text-xs min-h-[38px]">
                                </div>
                            </div>

                            <div>
                                <label class="td-label text-[11px]">Deskripsi Singkat</label>
                                <input type="text" name="description" value="<?= e((string) $p['description']) ?>" class="td-input text-xs min-h-[38px]">
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <div class="flex flex-wrap items-center gap-4 text-xs text-[#14213D]">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="require_kyc" value="1" <?= !empty($p['require_kyc']) ? 'checked' : '' ?>>
                                        <span>Wajib KYC Verified</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="is_active" value="1" <?= !empty($p['is_active']) ? 'checked' : '' ?>>
                                        <span>Tier Aktif</span>
                                    </label>
                                </div>
                                <button type="submit" class="td-btn td-btn-primary text-xs min-h-[36px] px-4">Simpan Tier</button>
                            </div>
                        </form>
                    <?php endforeach; ?>
                </div>

                <form action="/admin/tier-badge/override" method="post" class="pt-4 border-t border-[#E5E9F0] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <?= $csrfField ?>
                    <div class="sm:col-span-5">
                        <label class="td-label text-xs">Override Tier Manual (Pilih Pengguna)</label>
                        <select name="user_id" required class="td-input text-xs min-h-[40px]">
                            <option value="">Pilih pengguna...</option>
                            <?php foreach ($usersList as $u): ?>
                                <option value="<?= (int) $u['id'] ?>">
                                    <?= e((string) $u['name']) ?> (<?= e((string) $u['email']) ?>)<?= !empty($u['seller_tier_override']) ? ' [Override: ' . e((string) $u['seller_tier_override']) . ']' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="td-label text-xs">Set ke Tier</label>
                        <select name="tier_code" class="td-input text-xs min-h-[40px]">
                            <option value="">Hapus Override (Kembali Otomatis)</option>
                            <?php foreach ($plans as $p): ?>
                                <option value="<?= e((string) $p['code']) ?>"><?= e((string) $p['name']) ?> (<?= e(SellerTierService::formatBpsPercent((int) $p['fee_bps'])) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <button type="submit" class="td-btn td-btn-secondary w-full text-xs min-h-[40px]">Terapkan Override</button>
                    </div>
                </form>
            </div>

            <div class="td-card p-6 space-y-5">
                <div class="pb-3 border-b border-[#E5E9F0]">
                    <h2 class="text-base font-bold text-[#14213D]">Daftar Semua Badge Penjual &amp; Pembeli (<?= count($badges) ?>)</h2>
                    <p class="text-xs text-[#5B6578]">Kelola status aktif/nonaktif setiap badge masa gabung (Member Baru, 1-5+ Tahun) dan badge pencapaian.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#E5E9F0] text-[#5B6578] uppercase text-[10px]">
                                <th class="py-2.5 pr-3">Preview Badge</th>
                                <th class="py-2.5 px-3">Target</th>
                                <th class="py-2.5 px-3">Aturan / Deskripsi</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF1F6]">
                            <?php foreach ($badges as $b): ?>
                                <?php $bActive = !empty($b['is_active']); ?>
                                <tr>
                                    <td class="py-3 pr-3 align-top">
                                        <div class="space-y-1">
                                            <?php App\Core\View::partial('user_badges', [
                                                'userBadges' => [[
                                                    'code' => (string) $b['code'],
                                                    'name' => (string) $b['name'],
                                                    'description' => (string) $b['description'],
                                                    'style_variant' => (string) $b['style_variant'],
                                                    'category' => (string) $b['category'],
                                                    'audience' => (string) $b['audience'],
                                                ]],
                                                'maxBadges' => 1,
                                            ]); ?>
                                            <p class="text-[10px] font-mono text-[#5B6578]"><?= e((string) $b['code']) ?></p>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 align-top whitespace-nowrap">
                                        <span class="td-badge bg-[#F1F5F9] text-[#334155] text-[10px]">
                                            <?= e((string) ($audienceLabels[$b['audience']] ?? $b['audience'])) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 align-top text-[#5B6578] max-w-xs leading-relaxed">
                                        <?= e((string) $b['description']) ?>
                                        <?php if (($b['rule_type'] ?? '') === 'manual'): ?>
                                            <span class="block text-[10px] font-semibold text-[#0B3B5C] mt-0.5">Manual Admin (<?= (int) ($b['manual_holders'] ?? 0) ?> pemegang)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 align-top whitespace-nowrap">
                                        <span class="td-badge <?= $bActive ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#5B6578]' ?> text-[10px]">
                                            <?= $bActive ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="py-3 pl-3 align-top text-right whitespace-nowrap">
                                        <form action="/admin/tier-badge/badge/<?= (int) $b['id'] ?>/toggle" method="post" class="inline">
                                            <?= $csrfField ?>
                                            <button type="submit" class="td-btn td-btn-secondary text-[11px] min-h-[32px] px-3">
                                                <?= $bActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form action="/admin/tier-badge/badge/assign" method="post" class="pt-4 border-t border-[#E5E9F0] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <?= $csrfField ?>
                    <div class="sm:col-span-5">
                        <label class="td-label text-xs">Berikan Badge Manual ke Pengguna</label>
                        <select name="user_id" required class="td-input text-xs min-h-[40px]">
                            <option value="">Pilih pengguna...</option>
                            <?php foreach ($usersList as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= e((string) $u['name']) ?> (<?= e((string) $u['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="td-label text-xs">Pilih Badge Manual</label>
                        <select name="badge_id" required class="td-input text-xs min-h-[40px]">
                            <?php foreach ($badges as $b): ?>
                                <?php if (($b['rule_type'] ?? '') === 'manual'): ?>
                                    <option value="<?= (int) $b['id'] ?>"><?= e((string) $b['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <button type="submit" class="td-btn td-btn-emerald w-full text-xs min-h-[40px]">Berikan Badge</button>
                    </div>
                </form>

                <?php if (!empty($manualAwards)): ?>
                    <div class="pt-3 border-t border-[#E5E9F0] space-y-2">
                        <p class="text-xs font-bold text-[#14213D]">Daftar Pemegang Badge Manual</p>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($manualAwards as $ma): ?>
                                <form action="/admin/tier-badge/badge/revoke" method="post" class="inline-flex items-center gap-2 rounded-full border border-[#E5E9F0] bg-[#F8FAFC] px-3 py-1 text-xs">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $ma['user_id'] ?>">
                                    <input type="hidden" name="badge_id" value="<?= (int) $ma['badge_id'] ?>">
                                    <span class="font-semibold text-[#14213D]"><?= e((string) $ma['user_name']) ?></span>
                                    <span class="text-[#5B6578]">&middot; <?= e((string) $ma['badge_name']) ?></span>
                                    <button type="submit" class="text-[#DC2626] font-bold hover:underline" title="Cabut badge">&times;</button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
