<?php
declare(strict_types=1);
App\Core\View::partial('icons');

$errors = is_array($errors ?? null) ? $errors : [];
$kycStatus = (string) ($user['kyc_status'] ?? 'none');
$canSubmit = in_array($kycStatus, ['none', 'rejected'], true);
$requireSelfie = isset($requireSelfie) ? (bool) $requireSelfie : true;

$statusBadgeMap = [
    'none' => ['bg-[#F4F6F9] text-[#5B6578]', 'Belum Verifikasi'],
    'pending' => ['bg-[#FEF3C7] text-[#92400E]', 'Menunggu Review Admin'],
    'verified' => ['bg-[#DCFCE7] text-[#166534]', 'Terverifikasi'],
    'rejected' => ['bg-[#FEE2E2] text-[#991B1B]', 'Perlu Perbaikan'],
];
[$badgeClass, $badgeText] = $statusBadgeMap[$kycStatus] ?? $statusBadgeMap['none'];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/akun/kyc',
            'user' => $user ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]"><?= e(copy_text('kyc.page_title')) ?></h1>
                <p class="text-sm text-[#5B6578]"><?= e(copy_text('kyc.page_sub')) ?></p>
            </div>

            <!-- Kartu Status Verifikasi -->
            <div class="td-card p-6 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="space-y-0.5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('kyc.status_heading')) ?></p>
                        <p class="text-lg font-bold text-[#0B3B5C]"><?= e(copy_text('auth.kyc_labels.' . $kycStatus)) ?></p>
                    </div>
                    <span class="td-badge <?= e($badgeClass) ?> shrink-0"><?= e($badgeText) ?></span>
                </div>

                <?php if ($kycStatus === 'pending'): ?>
                    <p class="text-sm text-[#5B6578]"><?= e(copy_text('kyc.pending_note')) ?></p>
                <?php elseif ($kycStatus === 'verified'): ?>
                    <p class="text-sm text-[#166534]"><?= e(copy_text('kyc.verified_note')) ?></p>
                <?php elseif ($kycStatus === 'rejected'): ?>
                    <p class="text-sm text-[#991B1B]"><?= e(copy_text('kyc.rejected_note')) ?></p>
                    <?php if (!empty($latestKyc['review_note'])): ?>
                        <div class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                            <strong>Catatan admin:</strong> <?= e((string) $latestKyc['review_note']) ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Pratinjau Dokumen yang Sudah Diunggah -->
            <?php if (is_array($latestKyc ?? null)): ?>
                <div class="td-card p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('kyc.preview_heading')) ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php
                        $ktpIsPdf = str_contains(strtolower((string) ($latestKyc['ktp_image_path'] ?? '')), '.pdf');
                        $selfiePath = (string) ($latestKyc['selfie_image_path'] ?? '');
                        $selfieIsPdf = str_contains(strtolower($selfiePath), '.pdf');
                        ?>
                        <div class="space-y-1.5">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('kyc.preview_ktp')) ?></p>
                            <?php if ($ktpIsPdf): ?>
                                <a href="/media/kyc/<?= (int) $latestKyc['id'] ?>/ktp" target="_blank" rel="noopener" class="flex flex-col items-center justify-center gap-2 h-44 rounded-[10px] border border-[#E3E7EE] bg-[#F4F6F9] text-sm font-semibold text-[#0B3B5C]">
                                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]">Dokumen PDF</span>
                                    <span>Buka Dokumen KTP (PDF)</span>
                                </a>
                            <?php else: ?>
                                <a href="/media/kyc/<?= (int) $latestKyc['id'] ?>/ktp" target="_blank" rel="noopener" class="block">
                                    <img src="/media/kyc/<?= (int) $latestKyc['id'] ?>/ktp" alt="<?= e(copy_text('kyc.preview_ktp')) ?>" loading="lazy" class="w-full h-44 object-cover rounded-[10px] border border-[#E3E7EE]">
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($selfiePath !== ''): ?>
                            <div class="space-y-1.5">
                                <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('kyc.preview_selfie')) ?></p>
                                <?php if ($selfieIsPdf): ?>
                                    <a href="/media/kyc/<?= (int) $latestKyc['id'] ?>/selfie" target="_blank" rel="noopener" class="flex flex-col items-center justify-center gap-2 h-44 rounded-[10px] border border-[#E3E7EE] bg-[#F4F6F9] text-sm font-semibold text-[#0B3B5C]">
                                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]">Dokumen PDF</span>
                                        <span>Buka Dokumen Selfie (PDF)</span>
                                    </a>
                                <?php else: ?>
                                    <a href="/media/kyc/<?= (int) $latestKyc['id'] ?>/selfie" target="_blank" rel="noopener" class="block">
                                        <img src="/media/kyc/<?= (int) $latestKyc['id'] ?>/selfie" alt="<?= e(copy_text('kyc.preview_selfie')) ?>" loading="lazy" class="w-full h-44 object-cover rounded-[10px] border border-[#E3E7EE]">
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($canSubmit): ?>
                <!-- Kotak Privasi & Tips Watermark -->
                <div class="rounded-[14px] border border-[#BFDBFE] bg-[#EFF6FF] p-5 flex items-start gap-3">
                    <span class="text-[#1E40AF] mt-0.5 shrink-0"><?= td_icon('shield', 'w-5 h-5') ?></span>
                    <div class="space-y-1 text-xs sm:text-sm text-[#1E40AF] leading-relaxed">
                        <p class="font-bold">Privasi dan keamanan dokumen kamu</p>
                        <p>
                            NIK langsung di-hash satu arah (SHA-256) dan dokumen disimpan di ruang privat di luar akses publik, hanya dilihat admin saat verifikasi.
                            Kamu boleh menambahkan watermark tipis bertuliskan <strong>"Khusus Verifikasi Titip Dulu"</strong> di atas foto KTP selama NIK, nama, dan wajah tetap terbaca jelas.
                        </p>
                    </div>
                </div>

                <?php if (!empty($errors['form'])): ?>
                    <div role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                        <?= e((string) $errors['form']) ?>
                    </div>
                <?php endif; ?>

                <form action="/akun/kyc" method="post" enctype="multipart/form-data" class="td-card p-6 sm:p-8 space-y-8">
                    <?= App\Core\Csrf::field() ?>

                    <!-- Langkah 1: Data Identitas -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-3 border-b border-[#E5E9F0]">
                            <span class="w-6 h-6 rounded-full bg-[#0B3B5C] text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-[#111827]">Data Identitas Sesuai KTP</h2>
                                <p class="text-xs text-[#5B6578]">Pastikan nama dan 16 digit NIK sesuai dengan kartu identitas asli.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                            <div>
                                <label for="kyc-name" class="td-label">Nama lengkap sesuai KTP</label>
                                <input id="kyc-name" type="text" name="full_name" value="<?= e(old_input('full_name', (string) ($user['name'] ?? ''))) ?>" required class="td-input">
                                <?php if (!empty($errors['full_name'])): ?>
                                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['full_name']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="kyc-nik" class="td-label">NIK (16 digit)</label>
                                <input id="kyc-nik" type="text" inputmode="numeric" maxlength="16" name="nik" placeholder="3201xxxxxxxxxxxx" required class="td-input font-mono">
                                <p class="mt-1 text-xs text-[#5B6578]">Disimpan sebagai hash SHA-256 untuk pencocokan keamanan.</p>
                                <?php if (!empty($errors['nik'])): ?>
                                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['nik']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Langkah 2: Unggah Dokumen -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-3 border-b border-[#E5E9F0]">
                            <span class="w-6 h-6 rounded-full bg-[#0B3B5C] text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-[#111827]">Unggah Dokumen Identitas</h2>
                                <p class="text-xs text-[#5B6578]">Format yang diterima: PDF, PNG, JPG, atau JPEG (maksimal 5 MB per file).</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                            <!-- Dropzone KTP -->
                            <div class="space-y-1.5" data-file-dropzone>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="kyc-ktp" class="td-label mb-0.5">Foto / Scan KTP</label>
                                    <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C]">Wajib</span>
                                </div>
                                <label for="kyc-ktp" class="block rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-5 text-center cursor-pointer transition-colors space-y-2">
                                    <span class="w-10 h-10 mx-auto rounded-full bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center">
                                        <?= td_icon('shield', 'w-5 h-5') ?>
                                    </span>
                                    <span class="block text-sm font-semibold text-[#111827]" data-file-label>Pilih file KTP dari perangkat</span>
                                    <span class="block text-xs text-[#5B6578]" data-file-meta>PDF, PNG, JPG, atau JPEG (maks 5 MB)</span>
                                    <input id="kyc-ktp" type="file" name="ktp_image" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/jpeg,image/png,image/webp" required class="sr-only" data-file-input>
                                </label>
                                <?php if (!empty($errors['ktp_image'])): ?>
                                    <p class="text-xs text-[#DC2626]"><?= e((string) $errors['ktp_image']) ?></p>
                                <?php endif; ?>
                            </div>

                            <!-- Dropzone Selfie KTP -->
                            <div class="space-y-1.5" data-file-dropzone>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="kyc-selfie" class="td-label mb-0.5">Foto Selfie Memegang KTP</label>
                                    <span class="td-badge <?= $requireSelfie ? 'bg-[#EAF2F7] text-[#0B3B5C]' : 'bg-[#F4F6F9] text-[#5B6578]' ?>">
                                        <?= $requireSelfie ? 'Wajib' : 'Opsional' ?>
                                    </span>
                                </div>
                                <label for="kyc-selfie" class="block rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-5 text-center cursor-pointer transition-colors space-y-2">
                                    <span class="w-10 h-10 mx-auto rounded-full bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center">
                                        <?= td_icon('user', 'w-5 h-5') ?>
                                    </span>
                                    <span class="block text-sm font-semibold text-[#111827]" data-file-label>Pilih foto selfie dengan KTP</span>
                                    <span class="block text-xs text-[#5B6578]" data-file-meta>Wajah &amp; KTP terlihat jelas (maks 5 MB)</span>
                                    <input id="kyc-selfie" type="file" name="selfie_image" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/jpeg,image/png,image/webp" <?= $requireSelfie ? 'required' : '' ?> class="sr-only" data-file-input>
                                </label>
                                <?php if (!empty($errors['selfie_image'])): ?>
                                    <p class="text-xs text-[#DC2626]"><?= e((string) $errors['selfie_image']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Langkah 3: Rekening Bank Utama -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2.5 pb-3 border-b border-[#E5E9F0]">
                            <span class="w-6 h-6 rounded-full bg-[#0B3B5C] text-white text-xs font-bold flex items-center justify-center shrink-0">3</span>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-[#111827]">Rekening Bank Utama Penarikan</h2>
                                <p class="text-xs text-[#5B6578]">Otomatis tersimpan ke daftar rekening kamu. Kamu tetap bisa menambah rekening atau e-wallet lain di menu Rekening.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                            <div>
                                <label for="kyc-bank" class="td-label">Nama bank</label>
                                <?php
                                $kycBankGroups = is_array($bankGroups ?? null) ? $bankGroups : \App\Core\PayoutProviders::bankGroups();
                                $selectedBankCode = old_input('bank_code', '');
                                ?>
                                <select id="kyc-bank" name="bank_code" required class="td-input">
                                    <option value="">-- Pilih nama bank --</option>
                                    <?php foreach ($kycBankGroups as $gLabel => $banks): ?>
                                        <optgroup label="<?= e($gLabel) ?>">
                                            <?php foreach ($banks as $bCode => $bName): ?>
                                                <option value="<?= e($bCode) ?>" <?= $selectedBankCode === $bCode ? 'selected' : '' ?>><?= e($bName) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!empty($errors['bank_name'])): ?>
                                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['bank_name']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="kyc-acc-no" class="td-label">Nomor rekening</label>
                                <input id="kyc-acc-no" type="text" inputmode="numeric" name="bank_account_number" value="<?= e(old_input('bank_account_number', (string) ($user['bank_account_number'] ?? ''))) ?>" placeholder="1234567890" required class="td-input font-mono">
                                <?php if (!empty($errors['bank_account_number'])): ?>
                                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['bank_account_number']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="kyc-acc-name" class="td-label">Nama pemilik rekening</label>
                                <input id="kyc-acc-name" type="text" name="bank_account_name" value="<?= e(old_input('bank_account_name', (string) ($user['bank_account_name'] ?? ($user['name'] ?? '')))) ?>" placeholder="Harus sama dengan KTP" required class="td-input">
                                <p class="mt-1 text-xs text-[#5B6578]">Harus sama dengan nama di KTP.</p>
                                <?php if (!empty($errors['bank_account_name'])): ?>
                                    <p class="mt-1 text-xs text-[#DC2626]"><?= e((string) $errors['bank_account_name']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E9F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-[#5B6578]">Tim admin meninjau pengajuan KYC setiap hari pukul 09.00 sampai 21.00 WIB.</p>
                        <button type="submit" class="td-btn td-btn-emerald shrink-0"><?= e(copy_text('kyc.submit')) ?></button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
