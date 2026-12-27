<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$users = is_array($users ?? null) ? $users : [];
$isSuper = !empty($isSuperAdmin);
$editing = is_array($editUser ?? null) ? $editUser : null;
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/pengguna',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-5 min-w-0">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.users_title')) ?></h1>
                        <?php if ($isSuper): ?>
                            <span class="td-badge bg-[#FEF3C7] text-[#B45309] text-[11px]">Super Admin</span>
                        <?php else: ?>
                            <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[11px]">Admin Operasional</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-sm text-[#5B6578]"><?= e(copy_text('admin.users_sub')) ?></p>
                </div>
            </div>

            <!-- Form Tambah Admin Baru (Khusus Super Admin, dapat buka/tutup agar rapi) -->
            <?php if ($isSuper): ?>
                <details class="td-card group">
                    <summary class="px-5 py-4 flex items-center justify-between gap-3 cursor-pointer list-none">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-[10px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                                <?= td_icon('plus', 'w-4 h-4') ?>
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-[#111827]">Tambah Akun Admin Baru</p>
                                <p class="text-xs text-[#5B6578] truncate">Khusus Super Admin. Buat akun admin operasional baru dengan akses terbatas.</p>
                            </div>
                        </div>
                        <span class="td-btn td-btn-secondary text-xs min-h-[36px] px-3 shrink-0 whitespace-nowrap">
                            <span>Buka Form</span>
                            <span class="group-open:rotate-180 transition-transform duration-150"><?= td_icon('chevron-down', 'w-3.5 h-3.5') ?></span>
                        </span>
                    </summary>

                    <div class="px-5 pb-5 pt-4 border-t border-[#E5E9F0]">
                        <form action="/admin/pengguna/tambah-admin" method="post" class="space-y-4">
                            <?= App\Core\Csrf::field() ?>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="new-admin-name" class="td-label text-xs">Username / Nama *</label>
                                    <input id="new-admin-name" type="text" name="name" required minlength="3" placeholder="Contoh: AkiraHirohito" class="td-input text-sm">
                                </div>
                                <div>
                                    <label for="new-admin-email" class="td-label text-xs">Email Admin *</label>
                                    <input id="new-admin-email" type="text" name="email" required placeholder="nama@titipdulu.com" class="td-input text-sm">
                                </div>
                                <div>
                                    <label for="new-admin-pass" class="td-label text-xs">Kata Sandi (min. 8 karakter) *</label>
                                    <input id="new-admin-pass" type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="td-input text-sm">
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 pt-2 border-t border-[#E5E9F0]">
                                <p class="text-xs text-[#5B6578]">Admin baru otomatis terverifikasi dan tidak dapat mengubah akun admin lain.</p>
                                <button type="submit" class="td-btn td-btn-emerald text-xs min-h-[40px] px-5 whitespace-nowrap shrink-0">
                                    <?= td_icon('plus', 'w-4 h-4') ?>
                                    <span>Buat Admin Baru</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <div class="rounded-[12px] bg-[#EAF2F7] border border-[#C6DCEB] px-4 py-3 text-xs text-[#0B3B5C]">
                    Penambahan akun admin baru, perubahan peran, serta penonaktifan akun admin hanya tersedia untuk <strong>Super Admin</strong>.
                </div>
            <?php endif; ?>

            <!-- Form Edit Pengguna (tampil rapi saat klik Edit) -->
            <?php if ($editing !== null): ?>
                <?php
                $curAccessRole = !empty($editing['is_super_admin'])
                    ? 'super_admin'
                    : (string) ($editing['role'] ?? 'buyer');
                $editingSelf = (int) $editing['id'] === (int) $adminId;
                $ek = (string) ($editing['kyc_status'] ?? 'none');
                $et = (string) ($editing['seller_tier'] ?? 'regular');
                ?>
                <div class="td-card p-5 sm:p-6 space-y-5 border-[#00B65E]">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E5E9F0]">
                        <div class="flex items-center gap-3 min-w-0">
                            <?= App\Core\Avatar::render($editing, 'w-10 h-10') ?>
                            <div class="min-w-0">
                                <h2 class="text-base font-bold text-[#111827] truncate">Edit Pengguna #<?= (int) $editing['id'] ?> · <?= e((string) $editing['name']) ?></h2>
                                <p class="text-xs text-[#5B6578]">Perbarui profil, peran akses, status KYC, lencana tier, atau kata sandi pengguna.</p>
                            </div>
                        </div>
                        <a href="/admin/pengguna" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3.5 shrink-0">Tutup</a>
                    </div>

                    <form action="/admin/pengguna/<?= (int) $editing['id'] ?>/edit" method="post" class="space-y-4">
                        <?= App\Core\Csrf::field() ?>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="eu-name" class="td-label text-xs">Nama / Username *</label>
                                <input id="eu-name" type="text" name="name" required value="<?= e((string) $editing['name']) ?>" class="td-input text-sm">
                            </div>
                            <div>
                                <label for="eu-email" class="td-label text-xs">Email *</label>
                                <input id="eu-email" type="email" name="email" required value="<?= e((string) $editing['email']) ?>" class="td-input text-sm">
                            </div>
                            <div>
                                <label for="eu-phone" class="td-label text-xs">Nomor HP / WhatsApp</label>
                                <input id="eu-phone" type="text" name="phone" value="<?= e((string) ($editing['phone'] ?? '')) ?>" placeholder="08..." class="td-input text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 <?= $isSuper ? 'lg:grid-cols-4' : 'lg:grid-cols-3' ?> gap-4">
                            <?php if ($isSuper): ?>
                                <div>
                                    <label for="eu-role" class="td-label text-xs">Peran Akun (Super Admin)</label>
                                    <select id="eu-role" name="access_role" class="td-input text-sm" <?= $editingSelf ? 'disabled' : '' ?>>
                                        <option value="buyer" <?= $curAccessRole === 'buyer' ? 'selected' : '' ?>>Pembeli (buyer)</option>
                                        <option value="seller" <?= $curAccessRole === 'seller' ? 'selected' : '' ?>>Penjual (seller)</option>
                                        <option value="admin" <?= $curAccessRole === 'admin' ? 'selected' : '' ?>>Admin Operasional</option>
                                        <option value="super_admin" <?= $curAccessRole === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                    </select>
                                    <?php if ($editingSelf): ?>
                                        <input type="hidden" name="access_role" value="super_admin">
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div>
                                <label for="eu-kyc" class="td-label text-xs">Status KYC</label>
                                <select id="eu-kyc" name="kyc_status" class="td-input text-sm">
                                    <option value="none" <?= $ek === 'none' ? 'selected' : '' ?>>Belum KYC</option>
                                    <option value="pending" <?= $ek === 'pending' ? 'selected' : '' ?>>Menunggu review</option>
                                    <option value="verified" <?= $ek === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                                    <option value="rejected" <?= $ek === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                            </div>

                            <div>
                                <label for="eu-tier" class="td-label text-xs">Lencana Tier</label>
                                <select id="eu-tier" name="seller_tier" class="td-input text-sm">
                                    <option value="regular" <?= $et === 'regular' ? 'selected' : '' ?>>Regular</option>
                                    <option value="star_seller" <?= $et === 'star_seller' ? 'selected' : '' ?>>Star Seller</option>
                                    <option value="official_store" <?= $et === 'official_store' ? 'selected' : '' ?>>Official Store</option>
                                </select>
                            </div>

                            <div>
                                <label for="eu-pass" class="td-label text-xs">Kata Sandi Baru (opsional)</label>
                                <input id="eu-pass" type="password" name="new_password" minlength="8" placeholder="Kosongkan jika tetap" class="td-input text-sm">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2.5 pt-4 border-t border-[#E5E9F0]">
                            <a href="/admin/pengguna" class="td-btn td-btn-secondary text-xs min-h-[40px] px-4 whitespace-nowrap">Batal</a>
                            <button type="submit" class="td-btn td-btn-emerald text-xs min-h-[40px] px-5 whitespace-nowrap">
                                <?= td_icon('check', 'w-4 h-4') ?>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Bar Pencarian & Filter -->
            <form action="/admin/pengguna" method="get" class="td-card p-4 flex flex-col sm:flex-row gap-3">
                <input type="search" name="q" value="<?= e((string) ($q ?? '')) ?>" placeholder="Cari nama, email, nomor rekening, atau pemilik rekening..." class="td-input flex-1">
                <select name="kyc" class="td-input sm:w-48">
                    <option value="">Semua status KYC</option>
                    <option value="verified" <?= ($kyc ?? '') === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                    <option value="pending" <?= ($kyc ?? '') === 'pending' ? 'selected' : '' ?>>Menunggu review</option>
                    <option value="rejected" <?= ($kyc ?? '') === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                    <option value="none" <?= ($kyc ?? '') === 'none' ? 'selected' : '' ?>>Belum KYC</option>
                </select>
                <button type="submit" class="td-btn td-btn-emerald shrink-0 whitespace-nowrap">Cari</button>
            </form>

            <!-- Tabel Pengguna + Multi-Select Mass Action -->
            <div class="td-card overflow-hidden" data-bulk-users>
                <!-- Hidden Form untuk Submit Aksi Massal (menghindari nested form di dalam tabel) -->
                <form action="/admin/pengguna/bulk-status" method="post" data-bulk-form class="hidden">
                    <?= App\Core\Csrf::field() ?>
                    <input type="hidden" name="bulk_action" value="" data-bulk-action-input>
                    <div data-bulk-ids-container></div>
                </form>

                <!-- Bulk Action Bar (muncul otomatis saat ada checkbox dipilih) -->
                <div data-bulk-bar class="hidden px-4 py-3 bg-[#E8F8F0] border-b border-[#BBF7D0] flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs sm:text-sm font-bold text-[#007A3D]">
                        <span data-bulk-count>0</span> akun pengguna dipilih
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            data-bulk-submit="deactivate"
                            class="td-btn td-btn-danger text-xs min-h-[34px] px-3.5 whitespace-nowrap"
                        >
                            Nonaktifkan Terpilih
                        </button>
                        <button
                            type="button"
                            data-bulk-submit="activate"
                            class="td-btn td-btn-emerald text-xs min-h-[34px] px-3.5 whitespace-nowrap"
                        >
                            Aktifkan Terpilih
                        </button>
                        <button
                            type="button"
                            data-bulk-clear
                            class="td-btn td-btn-secondary text-xs min-h-[34px] px-3 whitespace-nowrap"
                        >
                            Batal Pilih
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F4F6F9] text-[#5B6578] border-b border-[#E5E9F0] text-xs">
                            <tr>
                                <th class="px-4 py-3 w-10">
                                    <label class="inline-flex items-center cursor-pointer" title="Pilih semua pengguna yang dapat dikelola">
                                        <input type="checkbox" data-select-all class="w-4 h-4 rounded border-[#CBD5E1]">
                                        <span class="sr-only">Pilih semua</span>
                                    </label>
                                </th>
                                <th class="px-4 py-3 font-semibold">Pengguna</th>
                                <th class="px-4 py-3 font-semibold">Peran &amp; KYC</th>
                                <th class="px-4 py-3 font-semibold">Lencana Tier</th>
                                <th class="px-4 py-3 font-semibold">Rekening &amp; Saldo</th>
                                <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E9F0]">
                            <?php foreach ($users as $u): ?>
                                <?php
                                $active = !empty($u['is_active']);
                                $uName = (string) ($u['name'] ?? 'User');
                                $uInit = strtoupper(mb_substr(trim($uName), 0, 1)) ?: 'U';
                                $uTier = (string) ($u['seller_tier'] ?? 'regular');
                                $targetIsSuper = !empty($u['is_super_admin']);
                                $targetIsAdmin = ($u['role'] ?? '') === 'admin';
                                $canEdit = $isSuper || (!$targetIsSuper && !$targetIsAdmin);
                                $canToggle = (int) $u['id'] !== (int) $adminId
                                    && !$targetIsSuper
                                    && (!$targetIsAdmin || $isSuper);
                                ?>
                                <tr class="<?= !$active ? 'opacity-75' : '' ?>">
                                    <td class="px-4 py-3.5">
                                        <?php if ($canToggle): ?>
                                            <input
                                                type="checkbox"
                                                value="<?= (int) $u['id'] ?>"
                                                data-select-item
                                                aria-label="Pilih <?= e($uName) ?>"
                                                class="w-4 h-4 rounded border-[#CBD5E1] cursor-pointer"
                                            >
                                        <?php else: ?>
                                            <span class="inline-block w-4 h-4 text-center text-[#94A3B8] text-xs" title="Akun dilindungi">·</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <?= App\Core\Avatar::render($u, 'w-9 h-9') ?>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <p class="font-bold text-sm text-[#111827] truncate"><?= e($uName) ?></p>
                                                    <?php if (!$active): ?>
                                                        <span class="td-badge bg-[#FEE2E2] text-[#991B1B] text-[10px]">Nonaktif</span>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="text-xs text-[#5B6578] truncate"><?= e((string) $u['email']) ?></p>
                                                <p class="text-[11px] text-[#5B6578]"><?= (int) ($u['active_listings'] ?? 0) ?> listing aktif</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-col items-start gap-1">
                                            <?php if ($targetIsSuper): ?>
                                                <span class="td-badge bg-[#FEF3C7] text-[#B45309] text-[11px]">Super Admin</span>
                                            <?php elseif ($targetIsAdmin): ?>
                                                <span class="td-badge bg-[#DBEAFE] text-[#1D4ED8] text-[11px]">Admin</span>
                                            <?php else: ?>
                                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[11px]"><?= e((string) $u['role']) ?></span>
                                            <?php endif; ?>
                                            <span class="td-badge text-[11px] <?= ($u['kyc_status'] ?? '') === 'verified' ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#5B6578]' ?>">
                                                <?= e(copy_text('auth.kyc_labels.' . (string) $u['kyc_status'])) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <form action="/admin/pengguna/<?= (int) $u['id'] ?>/tier" method="post" class="flex items-center gap-1.5">
                                            <?= App\Core\Csrf::field() ?>
                                            <select name="seller_tier" class="td-input text-xs min-h-[34px] py-1 px-2.5 w-32">
                                                <option value="regular" <?= $uTier === 'regular' ? 'selected' : '' ?>>Regular</option>
                                                <option value="star_seller" <?= $uTier === 'star_seller' ? 'selected' : '' ?>>Star Seller</option>
                                                <option value="official_store" <?= $uTier === 'official_store' ? 'selected' : '' ?>>Official Store</option>
                                            </select>
                                            <button type="submit" class="td-btn td-btn-secondary text-xs min-h-[34px] px-2.5 whitespace-nowrap">Simpan</button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs space-y-1">
                                        <?php if (!empty($u['bank_account_number'])): ?>
                                            <p class="font-semibold text-[#111827]"><?= e((string) $u['bank_name']) ?> · <span class="font-mono"><?= e((string) $u['bank_account_number']) ?></span></p>
                                            <p class="text-[11px] text-[#5B6578]">a.n. <?= e((string) $u['bank_account_name']) ?></p>
                                        <?php else: ?>
                                            <p class="text-[#5B6578]">Belum ada rekening</p>
                                        <?php endif; ?>
                                        <p class="pt-0.5">
                                            <span class="font-semibold text-[#16A34A]"><?= e(Formatter::rupiah((int) $u['available_balance'])) ?></span>
                                            <span class="text-[#5B6578]">· Hold</span>
                                            <span class="font-semibold text-[#D97706]"><?= e(Formatter::rupiah((int) $u['pending_balance'])) ?></span>
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <?php if ($canEdit): ?>
                                                <a href="/admin/pengguna?edit=<?= (int) $u['id'] ?>" class="td-btn td-btn-secondary text-xs min-h-[34px] px-3 whitespace-nowrap">Edit</a>
                                            <?php endif; ?>
                                            <?php if ((int) $u['id'] === (int) $adminId): ?>
                                                <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]">Akun ini</span>
                                            <?php elseif ($targetIsSuper): ?>
                                                <span class="td-badge bg-[#FEF3C7] text-[#B45309]">Dilindungi</span>
                                            <?php elseif (!$canToggle): ?>
                                                <span class="td-badge bg-[#F1F5F9] text-[#5B6578]">Khusus Super Admin</span>
                                            <?php else: ?>
                                                <form action="/admin/pengguna/<?= (int) $u['id'] ?>/toggle" method="post" data-confirm="<?= $active ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' ?>" class="inline">
                                                    <?= App\Core\Csrf::field() ?>
                                                    <button type="submit" class="td-btn <?= $active ? 'td-btn-danger' : 'td-btn-emerald' ?> text-xs min-h-[34px] px-3 whitespace-nowrap">
                                                        <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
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
