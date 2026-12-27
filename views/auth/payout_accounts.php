<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$accounts = is_array($accounts ?? null) ? $accounts : [];
$editing = is_array($editingAccount ?? null) ? $editingAccount : null;
$formAction = $editing !== null ? '/akun/rekening/' . (int) $editing['id'] . '/ubah' : '/akun/rekening/tambah';
$editType = $editing !== null && ($editing['account_type'] ?? '') === 'ewallet' ? 'ewallet' : 'bank';
$editProviderCode = strtoupper((string) ($editing['provider_code'] ?? ''));
$editNumber = (string) ($editing['account_number'] ?? '');
$editHolder = (string) ($editing['account_holder_name'] ?? ($user['name'] ?? ''));
$editPrimary = $editing !== null ? !empty($editing['is_primary']) : ($accounts === []);
$bankGroups = is_array($bankGroups ?? null) ? $bankGroups : [];
$ewallets = is_array($ewallets ?? null) ? $ewallets : [];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/akun/rekening',
            'user' => $user,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]">Rekening Bank &amp; E-Wallet</h1>
                    <p class="text-sm text-[#5B6578]">Tambahkan beberapa rekening bank atau e-wallet, lalu tentukan rekening utama (prioritas) untuk penarikan saldo.</p>
                </div>
                <a href="/dompet" class="td-btn td-btn-secondary shrink-0 text-xs">Ke Halaman Dompet</a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Form Tambah / Ubah Rekening / E-Wallet -->
                <form action="<?= e($formAction) ?>" method="post" class="lg:col-span-5 td-card p-6 space-y-4" data-payout-account-form>
                    <?= App\Core\Csrf::field() ?>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-[#111827]">
                            <?= $editing !== null ? 'Ubah Rekening / E-Wallet' : 'Tambah Tujuan Penarikan' ?>
                        </h2>
                        <?php if ($editing !== null): ?>
                            <a href="/akun/rekening" class="text-xs font-semibold text-[#5B6578] hover:text-[#111827]">Batal ubah</a>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-1.5">
                        <span class="td-label">Jenis akun tujuan</span>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center justify-center gap-2 p-2.5 rounded-[10px] border border-[#E5E9F0] bg-[#F4F6F9] cursor-pointer text-sm font-semibold text-[#111827]">
                                <input type="radio" name="account_type" value="bank" <?= $editType === 'bank' ? 'checked' : '' ?> data-payout-type-radio class="w-4 h-4">
                                <span>Transfer Bank</span>
                            </label>
                            <label class="flex items-center justify-center gap-2 p-2.5 rounded-[10px] border border-[#E5E9F0] bg-[#F4F6F9] cursor-pointer text-sm font-semibold text-[#111827]">
                                <input type="radio" name="account_type" value="ewallet" <?= $editType === 'ewallet' ? 'checked' : '' ?> data-payout-type-radio class="w-4 h-4">
                                <span>E-Wallet</span>
                            </label>
                        </div>
                    </div>

                    <div data-payout-bank-wrap class="<?= $editType === 'ewallet' ? 'hidden' : '' ?>">
                        <label for="payout-bank-code" class="td-label">Pilih Bank Indonesia</label>
                        <select id="payout-bank-code" name="bank_code" class="td-input">
                            <option value="">-- Pilih nama bank --</option>
                            <?php foreach ($bankGroups as $groupName => $banks): ?>
                                <optgroup label="<?= e($groupName) ?>">
                                    <?php foreach ($banks as $code => $label): ?>
                                        <option value="<?= e($code) ?>" <?= ($editType === 'bank' && $editProviderCode === $code) ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div data-payout-ewallet-wrap class="<?= $editType === 'ewallet' ? '' : 'hidden' ?>">
                        <label for="payout-ewallet-code" class="td-label">Pilih E-Wallet</label>
                        <select id="payout-ewallet-code" name="ewallet_code" class="td-input">
                            <option value="">-- Pilih e-wallet --</option>
                            <?php foreach ($ewallets as $code => $label): ?>
                                <option value="<?= e($code) ?>" <?= ($editType === 'ewallet' && $editProviderCode === $code) ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="payout-account-number" class="td-label" data-payout-number-label><?= $editType === 'ewallet' ? 'Nomor HP Terdaftar' : 'Nomor Rekening' ?></label>
                        <input
                            id="payout-account-number"
                            type="text"
                            inputmode="numeric"
                            name="account_number"
                            value="<?= e($editNumber) ?>"
                            required
                            placeholder="<?= $editType === 'ewallet' ? 'Contoh: 081234567890' : 'Contoh: 1234567890' ?>"
                            data-payout-number-input
                            class="td-input font-mono"
                        >
                        <p class="mt-1 text-xs text-[#5B6578]" data-payout-number-hint><?= $editType === 'ewallet' ? 'Masukkan nomor HP akun e-wallet diawali 08.' : 'Masukkan angka nomor rekening bank tanpa spasi.' ?></p>
                    </div>

                    <div>
                        <label for="payout-holder-name" class="td-label" data-payout-holder-label><?= $editType === 'ewallet' ? 'Nama Akun E-Wallet' : 'Nama Pemilik Rekening' ?></label>
                        <input
                            id="payout-holder-name"
                            type="text"
                            name="account_holder_name"
                            required
                            value="<?= e($editHolder) ?>"
                            placeholder="Sesuai nama di buku tabungan / KTP"
                            class="td-input"
                        >
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-[#14213D] cursor-pointer pt-1">
                        <input type="checkbox" name="is_primary" value="1" class="w-4 h-4" <?= $editPrimary ? 'checked' : '' ?>>
                        <span>Jadikan rekening utama (prioritas)</span>
                    </label>

                    <button type="submit" class="td-btn td-btn-emerald w-full">
                        <?= $editing !== null ? 'Simpan Perubahan Rekening' : 'Simpan Rekening' ?>
                    </button>
                </form>

                <!-- Daftar Rekening Tersimpan -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#111827]">Daftar Rekening Tersimpan (<?= count($accounts) ?>)</h2>
                    </div>

                    <?php if ($accounts === []): ?>
                        <div class="td-card p-8 text-center space-y-2">
                            <p class="text-sm font-semibold text-[#111827]">Belum ada rekening atau e-wallet tersimpan.</p>
                            <p class="text-xs text-[#5B6578]">Tambahkan minimal satu rekening bank atau e-wallet di formulir sebelah kiri untuk mempermudah penarikan saldo.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($accounts as $acc): ?>
                                <?php
                                $isPrimary = !empty($acc['is_primary']);
                                $isEwallet = ($acc['account_type'] ?? '') === 'ewallet';
                                ?>
                                <div class="td-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?= $isPrimary ? 'border-[#00B65E]' : '' ?>">
                                    <div class="space-y-1.5 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="td-badge <?= $isEwallet ? 'bg-[#F3E8FF] text-[#6B21A8]' : 'bg-[#EAF2F7] text-[#0B3B5C]' ?>">
                                                <?= $isEwallet ? 'E-Wallet' : 'Bank' ?>
                                            </span>
                                            <?php if ($isPrimary): ?>
                                                <span class="td-badge bg-[#DCFCE7] text-[#166534]">Utama (Prioritas)</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-base font-bold text-[#111827]"><?= e((string) $acc['provider_name']) ?></p>
                                        <p class="text-sm font-mono font-semibold text-[#0B3B5C]"><?= e((string) $acc['account_number']) ?></p>
                                        <p class="text-xs text-[#5B6578]">Atas nama: <strong class="text-[#14213D]"><?= e((string) $acc['account_holder_name']) ?></strong></p>
                                    </div>

                                    <div class="flex flex-wrap sm:flex-col items-stretch sm:items-end gap-2 shrink-0">
                                        <div class="flex items-center gap-2">
                                            <a href="/akun/rekening?edit=<?= (int) $acc['id'] ?>" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Edit</a>
                                            <?php if (!$isPrimary): ?>
                                                <form action="/akun/rekening/<?= (int) $acc['id'] ?>/utama" method="post">
                                                    <?= App\Core\Csrf::field() ?>
                                                    <button type="submit" class="td-btn td-btn-secondary text-xs min-h-[36px] px-3">Jadikan Utama</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>

                                        <form action="/akun/rekening/<?= (int) $acc['id'] ?>/hapus" method="post">
                                            <?= App\Core\Csrf::field() ?>
                                            <button type="submit" class="px-3 py-1.5 rounded-[8px] text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] transition-colors min-h-[36px]">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
