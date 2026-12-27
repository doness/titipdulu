<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$kycVerified = ($user['kyc_status'] ?? '') === 'verified';
$availableBalance = (int) ($wallet['available_balance'] ?? 0);
$pendingBalance = (int) ($wallet['pending_balance'] ?? 0);
$payoutAccounts = is_array($payoutAccounts ?? null) ? $payoutAccounts : [];
$feeConfig = is_array($feeConfig ?? null) ? $feeConfig : ['min_amount' => 50000, 'transfer_fee' => 2500, 'free_threshold' => 500000];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/dompet',
            'user' => $user,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('wallet.title')) ?></h1>
                    <p class="text-sm text-[#5B6578]"><?= e(copy_text('wallet.sub')) ?></p>
                </div>
                <a href="/akun/rekening" class="td-btn td-btn-secondary shrink-0 text-xs">
                    <?= td_icon('building', 'w-4 h-4') ?>
                    <span>Kelola Rekening &amp; E-Wallet</span>
                </a>
            </div>

            <!-- Kartu Saldo -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="td-card p-6 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('auth.account_available_balance')) ?></p>
                        <span class="td-badge bg-[#E8F8F0] text-[#008A45]">Siap Tarik</span>
                    </div>
                    <p class="text-3xl font-extrabold text-[#16A34A]"><?= e(Formatter::rupiah($availableBalance)) ?></p>
                    <p class="text-xs text-[#5B6578]">Minimal penarikan <?= e(Formatter::rupiah((int) $feeConfig['min_amount'])) ?>.</p>
                </div>
                <div class="td-card p-6 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('auth.account_pending_balance')) ?></p>
                        <span class="td-badge bg-[#FEF3C7] text-[#92400E]">Hold H+5</span>
                    </div>
                    <p class="text-3xl font-extrabold text-[#D97706]"><?= e(Formatter::rupiah($pendingBalance)) ?></p>
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('wallet.hold_rule_note')) ?></p>
                </div>
            </div>

            <?php if (!empty($pendingHolds)): ?>
                <div class="td-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-[#E3E7EE]">
                        <h2 class="text-base font-bold text-[#111827]"><?= e(copy_text('wallet.pending_holds_heading')) ?></h2>
                    </div>
                    <div class="divide-y divide-[#E3E7EE]">
                        <?php foreach ($pendingHolds as $ph): ?>
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
                                <div>
                                    <a href="/pesanan/<?= e((string) $ph['order_code']) ?>" class="font-semibold text-[#0B3B5C]">#<?= e((string) $ph['order_code']) ?></a>
                                    <span class="text-[#111827] ml-1.5"><?= e((string) $ph['listing_title']) ?></span>
                                    <p class="text-xs text-[#5B6578] mt-0.5">
                                        <?= e(copy_text('wallet.available_at_label')) ?>:
                                        <strong><?= !empty($ph['hold_until_at']) ? e(Formatter::datetime((string) $ph['hold_until_at'])) : '-' ?></strong>
                                    </p>
                                </div>
                                <span class="font-bold text-[#D97706] shrink-0"><?= e(Formatter::rupiah((int) $ph['seller_net_amount'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Kartu Pengajuan Penarikan (Rapi 2 Kolom) -->
            <div class="td-card p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-[#E5E9F0]">
                    <div>
                        <h2 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('wallet.request_title')) ?></h2>
                        <p class="text-xs text-[#5B6578]">Pilih rekening bank atau e-wallet tujuan, lalu masukkan nominal penarikan.</p>
                    </div>
                    <a href="/akun/rekening" class="text-xs font-semibold text-[#00B65E]">+ Tambah rekening baru</a>
                </div>

                <?php if (!$kycVerified): ?>
                    <div class="rounded-[12px] border border-[#FCD34D] bg-[#FFFBEB] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-[#78350F]">
                        <span><?= e(copy_text('wallet.kyc_needed_notice')) ?></span>
                        <a href="/akun/kyc" class="td-btn td-btn-primary shrink-0"><?= e(copy_text('kyc.page_title')) ?></a>
                    </div>
                <?php elseif ($payoutAccounts === []): ?>
                    <div class="rounded-[12px] border border-[#E5E9F0] bg-[#F4F6F9] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-[#111827]">Belum ada rekening bank atau e-wallet terdaftar</p>
                            <p class="text-xs text-[#5B6578]">Tambahkan rekening bank Indonesia atau akun e-wallet (GoPay, OVO, DANA, ShopeePay, dll.) sebelum mengajukan penarikan.</p>
                        </div>
                        <a href="/akun/rekening" class="td-btn td-btn-emerald shrink-0">Tambah Rekening</a>
                    </div>
                <?php else: ?>
                    <form action="/dompet/tarik" method="post" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <?= App\Core\Csrf::field() ?>

                        <div class="lg:col-span-7 space-y-4">
                            <div>
                                <label for="wd-payout-account" class="td-label">Rekening / E-Wallet Tujuan</label>
                                <select id="wd-payout-account" name="payout_account_id" required class="td-input">
                                    <?php foreach ($payoutAccounts as $acc): ?>
                                        <?php
                                        $isPrim = !empty($acc['is_primary']);
                                        $typeLabel = ($acc['account_type'] ?? '') === 'ewallet' ? 'E-Wallet' : 'Bank';
                                        ?>
                                        <option value="<?= (int) $acc['id'] ?>" <?= $isPrim ? 'selected' : '' ?>>
                                            <?= $isPrim ? '[UTAMA] ' : '' ?><?= e($typeLabel . ' ' . (string) $acc['provider_name'] . ' · ' . (string) $acc['account_number'] . ' (' . (string) $acc['account_holder_name'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="wd-amount" class="td-label"><?= e(copy_text('wallet.amount_label')) ?></label>
                                <div class="td-rupiah-wrap">
                                    <span class="td-rupiah-prefix">Rp</span>
                                    <input id="wd-amount" type="text" inputmode="numeric" data-rupiah-input name="amount" placeholder="100.000" required class="td-rupiah-input">
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <button type="button" data-wd-preset="50000" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] border border-[#E5E9F0] text-xs font-semibold text-[#111827] hover:bg-[#E8F8F0]">Rp 50.000</button>
                                    <button type="button" data-wd-preset="100000" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] border border-[#E5E9F0] text-xs font-semibold text-[#111827] hover:bg-[#E8F8F0]">Rp 100.000</button>
                                    <button type="button" data-wd-preset="500000" class="px-2.5 py-1 rounded-full bg-[#F4F6F9] border border-[#E5E9F0] text-xs font-semibold text-[#111827] hover:bg-[#E8F8F0]">Rp 500.000</button>
                                    <?php if ($availableBalance >= (int) $feeConfig['min_amount']): ?>
                                        <button type="button" data-wd-preset="<?= $availableBalance ?>" class="px-2.5 py-1 rounded-full bg-[#E8F8F0] text-xs font-semibold text-[#008A45]">Tarik Semua</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-5 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">Ketentuan Pencairan</p>
                            <ul class="space-y-1.5 text-xs text-[#5B6578]">
                                <li class="flex justify-between gap-2">
                                    <span>Minimal penarikan</span>
                                    <strong class="text-[#111827]"><?= e(Formatter::rupiah((int) $feeConfig['min_amount'])) ?></strong>
                                </li>
                                <li class="flex justify-between gap-2">
                                    <span>Biaya transfer</span>
                                    <strong class="text-[#111827]"><?= e(Formatter::rupiah((int) $feeConfig['transfer_fee'])) ?></strong>
                                </li>
                                <li class="flex justify-between gap-2">
                                    <span>Gratis biaya transfer mulai</span>
                                    <strong class="text-[#008A45]"><?= e(Formatter::rupiah((int) $feeConfig['free_threshold'])) ?></strong>
                                </li>
                            </ul>
                            <p class="text-[11px] text-[#5B6578] pt-2 border-t border-[#E5E9F0] leading-relaxed">
                                Setiap penarikan dicek manual oleh admin sebelum ditransfer ke rekening atau e-wallet tujuan.
                            </p>
                            <button type="submit" class="td-btn td-btn-emerald w-full"><?= e(copy_text('buttons.withdraw')) ?></button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Riwayat Penarikan & Mutasi Ledger -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="td-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-[#E3E7EE]">
                        <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('wallet.withdrawals_heading')) ?></h2>
                    </div>
                    <?php if (empty($withdrawals)): ?>
                        <p class="p-6 text-sm text-[#5B6578]"><?= e(copy_text('wallet.withdrawals_empty')) ?></p>
                    <?php else: ?>
                        <div class="divide-y divide-[#E3E7EE]">
                            <?php foreach ($withdrawals as $wd): ?>
                                <div class="p-4 flex items-center justify-between gap-3 text-sm">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#14213D]"><?= e(Formatter::rupiah((int) $wd['amount'])) ?></p>
                                        <p class="text-xs text-[#5B6578] truncate"><?= e((string) $wd['bank_name']) ?> · <?= e((string) $wd['bank_account_number']) ?></p>
                                        <p class="text-[11px] text-[#5B6578]"><?= e(Formatter::datetime((string) $wd['created_at'])) ?></p>
                                    </div>
                                    <div class="text-right space-y-1 shrink-0">
                                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= e(copy_text('wallet.wd_status.' . (string) $wd['status'])) ?></span>
                                        <?php if (!empty($wd['transfer_reference'])): ?>
                                            <p class="text-[11px] font-mono text-[#5B6578]">Ref: <?= e((string) $wd['transfer_reference']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="td-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-[#E3E7EE]">
                        <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('wallet.ledger_heading')) ?></h2>
                    </div>
                    <?php if (empty($ledger)): ?>
                        <p class="p-6 text-sm text-[#5B6578]"><?= e(copy_text('wallet.ledger_empty')) ?></p>
                    <?php else: ?>
                        <div class="divide-y divide-[#E3E7EE]">
                            <?php foreach ($ledger as $entry): ?>
                                <?php $isCredit = ($entry['direction'] ?? '') === 'credit'; ?>
                                <div class="p-4 flex items-center justify-between gap-3 text-sm">
                                    <div class="min-w-0">
                                        <p class="font-medium text-[#14213D]"><?= e((string) $entry['description']) ?></p>
                                        <p class="text-[11px] text-[#5B6578]"><?= e(Formatter::datetime((string) $entry['created_at'])) ?></p>
                                    </div>
                                    <span class="font-bold shrink-0 <?= $isCredit ? 'text-[#16A34A]' : 'text-[#DC2626]' ?>">
                                        <?= $isCredit ? '+' : '-' ?><?= e(Formatter::rupiah((int) $entry['amount'])) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
