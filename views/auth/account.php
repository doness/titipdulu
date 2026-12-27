<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$kycStatus = (string) ($user['kyc_status'] ?? 'none');
$kycLabel = copy_text('auth.kyc_labels.' . $kycStatus);
$payoutAccounts = is_array($payoutAccounts ?? null) ? $payoutAccounts : [];
$primaryAccount = $payoutAccounts[0] ?? null;
$totpEnabled = !empty($user['totp_enabled']);
$myStoreSlug = App\Services\SellerTierService::storeSlugForUser($user);
$myTierInfo = (new App\Services\SellerTierService())->resolveForSeller((int) ($user['id'] ?? 0));
$myBadges = (new App\Services\BadgeService())->forUser((int) ($user['id'] ?? 0), 'all');
$myStoreUrl = rtrim(App\Core\Env::get('APP_URL', 'https://titipdulu.com'), '/') . '/toko/' . rawurlencode($myStoreSlug);
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/akun',
            'user' => $user,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1.5">
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('auth.account_title')) ?>
                    </h1>
                    <p class="text-sm text-[#5B6578]"><?= e((string) ($user['name'] ?? '')) ?>
                        (<?= e((string) ($user['email'] ?? '')) ?>)</p>
                    <?php App\Core\View::partial('user_badges', [
                        'tierInfo' => $myTierInfo,
                        'userBadges' => $myBadges,
                        'maxBadges' => 8,
                    ]); ?>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="/toko/<?= e(rawurlencode($myStoreSlug)) ?>"
                        class="td-btn td-btn-secondary text-xs min-h-[38px] px-3.5">
                        <?= td_icon('user', 'w-4 h-4') ?>
                        <span>Lihat Toko Saya</span>
                    </a>
                    <button type="button" data-copy-url="<?= e($myStoreUrl) ?>"
                        onclick="(function(b){if(navigator.clipboard){navigator.clipboard.writeText(b.getAttribute('data-copy-url'));}var s=b.querySelector('span');if(s){var o=s.textContent;s.textContent='Link Disalin!';setTimeout(function(){s.textContent=o;},1800);}})(this)"
                        class="td-btn td-btn-emerald text-xs min-h-[38px] px-3.5">
                        <?= td_icon('copy', 'w-4 h-4') ?>
                        <span>Salin Link Toko</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('auth.account_role')) ?></p>
                    <p class="text-lg font-bold text-[#14213D]"><?= e(ucfirst((string) ($user['role'] ?? 'buyer'))) ?>
                    </p>
                </div>
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('auth.account_kyc')) ?></p>
                    <p class="text-base font-bold text-[#0B3B5C]"><?= e($kycLabel) ?></p>
                </div>
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('auth.account_available_balance')) ?></p>
                    <p class="text-lg font-bold text-[#16A34A]">


                        <?= e(Formatter::rupiah((int) ($wallet['available_balance'] ?? 0))) ?>
                    </p>
                </div>
                <div class="td-card p-5 space-y-1">
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('auth.account_pending_balance')) ?></p>

                    <p class="text-lg font-bold text-[#D97706]">
                        <?= e(Formatter::rupiah((int) ($wallet['pending_balance'] ?? 0))) ?>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="td-card p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-[#111827]">Rekening Utama Penarikan</h2>
                            <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]"><?= count($payoutAccounts) ?>
                                tersimpan</span>
                        </div>
                        <?php if (is_array($primaryAccount)): ?>
                            <?php
                            $rawAccNo = (string) $primaryAccount['account_number'];
                            $maskedAccNo = strlen($rawAccNo) > 4 ? str_repeat('*', max(4, strlen($rawAccNo) - 4)) . substr($rawAccNo, -4) : $rawAccNo;
                            ?>
                            <p class="text-sm font-semibold text-[#14213D]">
                                <?= e((string) $primaryAccount['provider_name']) ?>
                                <span
                                    class="text-xs font-normal text-[#5B6578]">(<?= ($primaryAccount['account_type'] ?? '') === 'ewallet' ? 'E-Wallet' : 'Bank' ?>)</span>
                            </p>

                            <p class="text-xs text-[#5B6578] font-mono"><?= e($maskedAccNo) ?> · a.n.
                                <?= e((string) $primaryAccount['account_holder_name']) ?>
                            </p>
                            <?php else: ?>
                            <p class="text-xs text-[#5B6578]">Belum ada rekening bank atau e-wallet terdaftar untuk
                                penarikan dana.</p>
                        <?php endif; ?>
                    </div>
                    <a href="/akun/rekening" class="td-btn td-btn-secondary w-full text-xs">Kelola Rekening Bank &amp;
                        E-Wallet</a>
                </div>

                <div class="td-card p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-[#111827]">Keamanan &amp; 2FA</h2>
                            <?php if ($totpEnabled): ?>
                                <span class="td-badge bg-[#DCFCE7] text-[#166534]">2FA Aktif</span>
                            <?php else: ?>
                                <span class="td-badge bg-[#FEF3C7] text-[#92400E]">2FA Nonaktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-[#5B6578] leading-relaxed">
                            <?= $totpEnabled
                                ? 'Akun kamu dilindungi kode 6 digit dari aplikasi autentikator saat masuk.'
                                : 'Aktifkan autentikasi dua faktor (2FA) untuk perlindungan tambahan saat login dan penarikan.' ?>
                        </p>
                    </div>
                    <a href="/akun/keamanan" class="td-btn td-btn-secondary w-full text-xs">Atur Keamanan &amp; 2FA</a>
                </div>
            </div>

            <?php App\Core\View::partial('trust_banner'); ?>
        </div>
    </div>
</section>