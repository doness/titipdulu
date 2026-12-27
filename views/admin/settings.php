<?php
declare(strict_types=1);
$s = is_array($settings ?? null) ? $settings : [];
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin/settings',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0" data-tabs>
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.settings_title')) ?></h1>
                <p class="text-sm text-[#5B6578]"><?= e(copy_text('admin.settings_sub')) ?></p>
            </div>

            <!-- 5 Tab Kategori Pengaturan -->
            <div role="tablist" class="flex flex-wrap gap-2">
                <button type="button" role="tab" aria-selected="true" data-tab-target="fees" class="px-4 min-h-[40px] rounded-[10px] text-xs sm:text-sm font-semibold bg-[#0B3B5C] text-white transition-colors">
                    Biaya &amp; Transaksi
                </button>
                <button type="button" role="tab" aria-selected="false" data-tab-target="sla" class="px-4 min-h-[40px] rounded-[10px] text-xs sm:text-sm font-semibold bg-transparent text-[#5B6578] border border-[#E3E7EE] transition-colors">
                    Tenggat SLA &amp; Penarikan
                </button>
                <button type="button" role="tab" aria-selected="false" data-tab-target="security" class="px-4 min-h-[40px] rounded-[10px] text-xs sm:text-sm font-semibold bg-transparent text-[#5B6578] border border-[#E3E7EE] transition-colors">
                    Keamanan, KYC &amp; Fitur
                </button>
                <button type="button" role="tab" aria-selected="false" data-tab-target="auth" class="px-4 min-h-[40px] rounded-[10px] text-xs sm:text-sm font-semibold bg-transparent text-[#5B6578] border border-[#E3E7EE] transition-colors">
                    Login &amp; Email SMTP
                </button>
                <button type="button" role="tab" aria-selected="false" data-tab-target="tracking" class="px-4 min-h-[40px] rounded-[10px] text-xs sm:text-sm font-semibold bg-transparent text-[#5B6578] border border-[#E3E7EE] transition-colors">
                    Tracking &amp; Script
                </button>
            </div>

            <form action="/admin/settings" method="post" class="td-card p-6 sm:p-8 space-y-6">
                <?= App\Core\Csrf::field() ?>

                <!-- TAB 1: Biaya & Transaksi -->
                <div data-tab-panel="fees" class="space-y-5">
                    <div class="space-y-1 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-lg font-bold text-[#111827]">Biaya Layanan &amp; Batas Nominal Transaksi</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Atur skema split fee pembeli dan penjual, biaya kanal QRIS, serta batas nominal transaksi.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="td-label">Mode penanggung fee</label>
                            <select name="fee_payer" class="td-input">
                                <option value="split" <?= ($s['fee_payer'] ?? '') === 'split' ? 'selected' : '' ?>>Split (Pembeli &amp; Penjual)</option>
                                <option value="seller" <?= ($s['fee_payer'] ?? '') === 'seller' ? 'selected' : '' ?>>Penjual saja</option>
                                <option value="buyer" <?= ($s['fee_payer'] ?? '') === 'buyer' ? 'selected' : '' ?>>Pembeli saja</option>
                            </select>
                        </div>
                        <div>
                            <label class="td-label">Proteksi pembeli (bps, 150 = 1.5%)</label>
                            <input type="number" name="buyer_fee_bps" value="<?= (int) ($s['buyer_fee_bps'] ?? 150) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Biaya kanal QRIS (%)</label>
                            <input type="text" name="qris_fee_percent" value="<?= e((string) ($s['qris_fee_percent'] ?? '1.0')) ?>" placeholder="1.0" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Min proteksi pembeli (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="buyer_fee_min" value="<?= (int) ($s['buyer_fee_min'] ?? 1500) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Maks proteksi pembeli (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="buyer_fee_max" value="<?= (int) ($s['buyer_fee_max'] ?? 10000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Fee penjual (%)</label>
                            <input type="number" name="fee_percent" value="<?= (int) ($s['fee_percent'] ?? 4) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Min fee penjual (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="fee_min_amount" value="<?= (int) ($s['fee_min_amount'] ?? 3000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Maks fee penjual / Cap (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="fee_max_amount" value="<?= (int) ($s['fee_max_amount'] ?? 100000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Nominal order minimum (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="min_order_amount" value="<?= (int) ($s['min_order_amount'] ?? 15000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Nominal order maksimum (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="max_order_amount" value="<?= (int) ($s['max_order_amount'] ?? 25000000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Biaya transfer pencairan (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="withdrawal_fee" value="<?= (int) ($s['withdrawal_fee'] ?? 2500) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Ambang gratis biaya pencairan (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="withdrawal_free_threshold" value="<?= (int) ($s['withdrawal_free_threshold'] ?? 500000) ?>" class="td-rupiah-input"></div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Tenggat SLA & Penarikan -->
                <div data-tab-panel="sla" class="hidden space-y-5">
                    <div class="space-y-1 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-lg font-bold text-[#111827]">Tenggat Waktu SLA, Penarikan, &amp; Retensi Chat</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Atur batas waktu kirim penjual (default 48 jam / 2x24 jam), masa cek pembeli (72 jam / 3x24 jam), masa hold H+5, dan retensi chat 30 hari.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="td-label">Batas bayar (menit)</label>
                            <input type="number" name="pay_deadline_minutes" value="<?= (int) ($s['pay_deadline_minutes'] ?? 60) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Batas kirim penjual (jam)</label>
                            <input type="number" name="deliver_deadline_hours" value="<?= (int) ($s['deliver_deadline_hours'] ?? 48) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Masa cek pembeli (jam)</label>
                            <input type="number" name="check_hours" value="<?= (int) ($s['check_hours'] ?? 72) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Masa hold saldo penjual (jam)</label>
                            <input type="number" name="hold_hours" value="<?= (int) ($s['hold_hours'] ?? 120) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Minimal penarikan (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="withdrawal_min" value="<?= (int) ($s['withdrawal_min'] ?? 50000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Ambang wajib 2 admin penarikan (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="withdrawal_two_approver_threshold" value="<?= (int) ($s['withdrawal_two_approver_threshold'] ?? 1000000) ?>" class="td-rupiah-input"></div>
                        </div>
                        <div>
                            <label class="td-label">Retensi arsip chat &amp; lampiran (hari)</label>
                            <input type="number" name="chat_retention_days" value="<?= (int) ($s['chat_retention_days'] ?? 14) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Retensi notifikasi lonceng &amp; inbox (hari)</label>
                            <input type="number" name="notification_retention_days" value="<?= (int) ($s['notification_retention_days'] ?? 14) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Usia minimal pengguna (tahun)</label>
                            <input type="number" name="min_age" value="<?= (int) ($s['min_age'] ?? 17) ?>" class="td-input">
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Keamanan, KYC & Fitur -->
                <div data-tab-panel="security" class="hidden space-y-5">
                    <div class="space-y-1 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-lg font-bold text-[#111827]">Keamanan, KYC, &amp; Aktivasi Fitur Publik</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Kontrol persyaratan selfie KYC, mode darurat penarikan, dan fitur iklan penjual</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer md:col-span-2">
                            <input type="checkbox" name="kyc_require_selfie" value="1" class="mt-1 w-4 h-4" <?= ($s['kyc_require_selfie'] ?? '1') === '1' ? 'checked' : '' ?>>
                            <span class="space-y-0.5">
                                <span class="block text-sm font-bold text-[#111827]">Wajibkan Foto Selfie Memegang KTP saat Verifikasi Penjual (KYC)</span>
                                <span class="block text-xs text-[#5B6578]">Direkomendasikan aktif untuk mencegah pemakaian KTP curian. Jika dimatikan, penjual cukup mengunggah KTP saja.</span>
                            </span>
                        </label>

                        <div class="md:col-span-2 td-callout-info flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <p class="text-sm td-callout-title-info">Official Store, Star Seller, 3-Tier Penjual, &amp; Badge</p>
                                <p class="text-xs leading-relaxed">Seluruh aktivasi dan pengaturan Official Store, Star Seller, Sistem 3-Tier, dan Badge Penjual &amp; Pembeli kini dipusatkan di satu tempat agar tidak saling menimpa</p>
                            </div>
                            <a href="/admin/tier-badge" class="td-btn td-btn-secondary text-xs min-h-[38px] px-4 shrink-0 self-start sm:self-center">
                                Kelola Tier &amp; Badge
                            </a>
                        </div>

                        <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer md:col-span-2">
                            <input type="checkbox" name="feature_ads_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['feature_ads_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                            <span class="space-y-0.5">
                                <span class="block text-sm font-bold text-[#111827]">Aktifkan Fitur Iklan &amp; Boost Listing Penjual</span>
                                <span class="block text-xs text-[#5B6578]">Izinkan penjual mengisi saldo iklan dan memasang bid harian agar listing tampil di urutan teratas Beranda &amp; Katalog.</span>
                            </span>
                        </label>

                        <div>
                            <label class="td-label">Minimal Bid Harian Boost Listing (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="ad_min_bid_per_day" value="<?= (int) ($s['ad_min_bid_per_day'] ?? 5000) ?>" class="td-rupiah-input"></div>
                        </div>

                        <div>
                            <label class="td-label">Minimal Isi Saldo Iklan (Rp)</label>
                            <div class="td-rupiah-wrap"><span class="td-rupiah-prefix">Rp</span><input type="text" inputmode="numeric" data-rupiah-input name="ad_min_topup" value="<?= (int) ($s['ad_min_topup'] ?? 10000) ?>" class="td-rupiah-input"></div>
                        </div>

                        <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#FEF2F2] border border-[#FECACA] cursor-pointer md:col-span-2">
                            <input type="checkbox" name="withdrawals_frozen" value="1" class="mt-1 w-4 h-4" <?= ($s['withdrawals_frozen'] ?? '0') === '1' ? 'checked' : '' ?>>
                            <span class="space-y-0.5">
                                <span class="block text-sm font-bold text-[#991B1B]">Mode Darurat: Bekukan Semua Pengajuan Penarikan Dana</span>
                                <span class="block text-xs text-[#991B1B]">Aktifkan segera jika terdeteksi serangan atau anomali saldo. Penjual tidak dapat mengajukan penarikan selama mode ini aktif.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- TAB 4: Login & Email SMTP -->
                <div data-tab-panel="auth" class="hidden space-y-6">
                    <div class="space-y-1 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-lg font-bold text-[#111827]">Metode Login &amp; Konfigurasi Magic.link / SMTP</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Aktifkan atau nonaktifkan setiap metode login secara terpisah, serta atur kredensial Magic.link Email OTP dan email SMTP.</p>
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">1. Aktivasi Metode Masuk &amp; Daftar</p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="auth_email_password_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['auth_email_password_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                                <span class="space-y-0.5">
                                    <span class="block text-sm font-bold text-[#111827]">Email &amp; Kata Sandi</span>
                                    <span class="block text-xs text-[#5B6578]">Izinkan pengguna masuk dan mendaftar memakai email atau username + kata sandi.</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="auth_magic_link_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['auth_magic_link_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                                <span class="space-y-0.5">
                                    <span class="block text-sm font-bold text-[#111827]">Magic Link / Email OTP</span>
                                    <span class="block text-xs text-[#5B6578]">Masuk tanpa sandi via kode Email OTP Magic.link (atau tautan sekali pakai jika API key kosong).</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="auth_google_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['auth_google_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <span class="space-y-0.5">
                                    <span class="block text-sm font-bold text-[#111827]">Login Google (OAuth 2.0)</span>
                                    <span class="block text-xs text-[#5B6578]">Langsung ke Google Cloud Console tanpa pihak ketiga. Isi Client ID &amp; Secret di bawah.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">2. Kredensial Magic.link (Email OTP)</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="td-label">Publishable API Key (Magic.link)</label>
                                <input type="text" name="magic_publishable_key" value="<?= e((string) ($s['magic_publishable_key'] ?? '')) ?>" placeholder="pk_live_..." autocomplete="off" class="td-input font-mono text-xs">
                            </div>
                            <div>
                                <label class="td-label">Secret Key (Magic.link) <?= !empty($s['magic_secret_key_enc']) ? '(tersimpan terenkripsi)' : '' ?></label>
                                <input type="password" name="magic_secret_key" value="" placeholder="Kosongkan jika tidak mengubah (sk_live_...)" autocomplete="new-password" class="td-input font-mono text-xs">
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">3. Google OAuth 2.0 (Google Cloud Console)</p>
                        <?php
                        $schemeNow = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                        $hostNow = (string) ($_SERVER['HTTP_HOST'] ?? 'titipdulu.com');
                        $autoRedirectUri = $schemeNow . '://' . $hostNow . App\Core\Request::basePath() . '/auth/google/callback';
                        ?>
                        <div class="rounded-[10px] bg-[#EAF2F7] border border-[#C6DCEB] px-3.5 py-2.5 text-xs text-[#0B3B5C] space-y-1">
                            <p class="font-bold">Authorized Redirect URI untuk Google Cloud Console:</p>
                            <p class="font-mono select-all break-all"><?= e($autoRedirectUri) ?></p>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="td-label">Google Client ID</label>
                                <input type="text" name="google_client_id" value="<?= e((string) ($s['google_client_id'] ?? '')) ?>" placeholder="xxxx.apps.googleusercontent.com" autocomplete="off" class="td-input font-mono text-xs">
                            </div>
                            <div>
                                <label class="td-label">Google Client Secret <?= !empty($s['google_client_secret_enc']) ? '(tersimpan terenkripsi)' : '' ?></label>
                                <input type="password" name="google_client_secret" value="" placeholder="Kosongkan jika tidak mengubah (GOCSPX-...)" autocomplete="new-password" class="td-input font-mono text-xs">
                            </div>
                            <div class="md:col-span-2">
                                <label class="td-label">Override Redirect URI (opsional, kosongkan untuk otomatis)</label>
                                <input type="url" name="google_redirect_uri" value="<?= e((string) ($s['google_redirect_uri'] ?? '')) ?>" placeholder="<?= e($autoRedirectUri) ?>" class="td-input font-mono text-xs">
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E5E9F0] space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#5B6578]">4. Server Email SMTP &amp; Sinkronisasi .env</p>
                            <span class="td-badge bg-[#E8F8F0] text-[#008A45] text-[10px]">Auto-sync ke .env saat disimpan</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="td-label">Mode pengiriman email</label>
                            <select name="mail_driver" class="td-input">
                                <option value="log" <?= ($s['mail_driver'] ?? 'log') === 'log' ? 'selected' : '' ?>>Log (Testing / Lokal)</option>
                                <option value="smtp" <?= ($s['mail_driver'] ?? 'log') === 'smtp' ? 'selected' : '' ?>>SMTP (Production)</option>
                            </select>
                        </div>
                        <div>
                            <label class="td-label">SMTP Host</label>
                            <input type="text" name="smtp_host" value="<?= e((string) ($s['smtp_host'] ?? '')) ?>" placeholder="smtp-relay.brevo.com" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">SMTP Port</label>
                            <input type="number" name="smtp_port" value="<?= (int) ($s['smtp_port'] ?? 587) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Enkripsi SMTP</label>
                            <select name="smtp_encryption" class="td-input">
                                <option value="tls" <?= ($s['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>STARTTLS (Port 587)</option>
                                <option value="ssl" <?= ($s['smtp_encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' ?>>SSL / SMTPS (Port 465)</option>
                                <option value="none" <?= ($s['smtp_encryption'] ?? 'tls') === 'none' ? 'selected' : '' ?>>Tanpa Enkripsi</option>
                            </select>
                        </div>
                        <div>
                            <label class="td-label">SMTP Username</label>
                            <input type="text" name="smtp_username" value="<?= e((string) ($s['smtp_username'] ?? '')) ?>" autocomplete="off" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">SMTP Password <?= !empty($s['smtp_password_enc']) ? '(tersimpan terenkripsi)' : '' ?></label>
                            <input type="password" name="smtp_password" value="" placeholder="Kosongkan jika tidak mengubah" autocomplete="new-password" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Email Pengirim (From)</label>
                            <input type="email" name="mail_from_address" value="<?= e((string) ($s['mail_from_address'] ?? 'noreply@titipdulu.com')) ?>" class="td-input">
                        </div>
                        <div>
                            <label class="td-label">Nama Pengirim</label>
                            <input type="text" name="mail_from_name" value="<?= e((string) ($s['mail_from_name'] ?? 'Titip Dulu')) ?>" class="td-input">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3 pt-2 border-t border-[#E5E9F0] space-y-3">
                            <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="admin_alert_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['admin_alert_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                                <span class="space-y-0.5">
                                    <span class="block text-sm font-bold text-[#111827]">Kirim Notifikasi Email Transaksi ke Admin</span>
                                    <span class="block text-xs text-[#5B6578]">Otomatis mengirim email saat ada pesanan baru, pembayaran lunas, nominal mismatch, barang dikirim, pesanan selesai, sengketa, atau penarikan saldo.</span>
                                </span>
                            </label>
                            <div>
                                <label class="td-label">Email Penampung Notifikasi Transaksi Admin (bisa lebih dari satu, pisahkan dengan koma)</label>
                                <input type="text" name="admin_alert_emails" value="<?= e((string) ($s['admin_alert_emails'] ?? '')) ?>" placeholder="transaksi@titipdulu.com, finance@titipdulu.com" class="td-input">
                                <p class="mt-1 text-xs text-[#5B6578]">Jika dikosongkan, notifikasi otomatis dikirim ke alamat email seluruh akun Admin yang aktif.</p>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>

                <!-- TAB 5: Tracking, SEO & Custom Script -->
                <div data-tab-panel="tracking" class="hidden space-y-5">
                    <div class="space-y-1 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-lg font-bold text-[#111827]">Analitik, Verifikasi Search Engine, &amp; Custom Header/Footer</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Hanya dimuat di halaman publik setelah pengguna menyetujui cookie analitik. Tidak pernah disisipkan di halaman pembayaran, KYC, keamanan akun, atau panel admin.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="td-label">Google Analytics 4 (GA4 ID)</label>
                            <input type="text" name="ga4_id" value="<?= e((string) ($s['ga4_id'] ?? '')) ?>" placeholder="G-XXXXXXXXXX" class="td-input font-mono">
                        </div>
                        <div>
                            <label class="td-label">GA4 API Secret (Server-Side Purchase) <?= !empty($s['ga4_api_secret_enc']) ? '(tersimpan)' : '' ?></label>
                            <input type="password" name="ga4_api_secret" value="" placeholder="Opsional: dari GA4 Measurement Protocol" autocomplete="new-password" class="td-input font-mono text-xs">
                        </div>
                        <div>
                            <label class="td-label">Google Tag Manager (GTM ID)</label>
                            <input type="text" name="gtm_id" value="<?= e((string) ($s['gtm_id'] ?? '')) ?>" placeholder="GTM-XXXXXXX" class="td-input font-mono">
                        </div>
                        <div>
                            <label class="td-label">Meta / Facebook Pixel ID</label>
                            <input type="text" name="meta_pixel_id" value="<?= e((string) ($s['meta_pixel_id'] ?? '')) ?>" placeholder="123456789012345" class="td-input font-mono">
                        </div>
                        <div>
                            <label class="td-label">TikTok Pixel ID</label>
                            <input type="text" name="tiktok_pixel_id" value="<?= e((string) ($s['tiktok_pixel_id'] ?? '')) ?>" placeholder="CXXXXXXXXXXXX" class="td-input font-mono">
                        </div>
                        <div>
                            <label class="td-label">Google Search Console (content)</label>
                            <input type="text" name="gsc_verification" value="<?= e((string) ($s['gsc_verification'] ?? '')) ?>" placeholder="Kode verifikasi meta content" class="td-input font-mono">
                        </div>
                        <div>
                            <label class="td-label">Bing Webmaster (msvalidate.01)</label>
                            <input type="text" name="bing_verification" value="<?= e((string) ($s['bing_verification'] ?? '')) ?>" placeholder="Kode verifikasi Bing" class="td-input font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label class="td-label">Custom Insert Header (sebelum &lt;/head&gt;)</label>
                            <textarea name="custom_head_code" rows="4" placeholder="Tempel tag <meta>, <style>, atau <script> tambahan untuk halaman publik..." class="td-input font-mono text-xs"><?= e((string) ($s['custom_head_code'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="td-label">Custom Insert Footer (sebelum &lt;/body&gt;)</label>
                            <textarea name="custom_footer_code" rows="4" placeholder="Tempel <script> atau HTML tambahan sebelum penutup </body>..." class="td-input font-mono text-xs"><?= e((string) ($s['custom_footer_code'] ?? '')) ?></textarea>
                        </div>
                    </div>

                    <div class="pt-5 border-t border-[#E5E9F0] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-[#111827]">Penyimpanan Gambar S3 / U3 Object Storage</h3>
                                <p class="text-xs text-[#5B6578]">Menyimpan gambar publik (foto listing, banner beranda, ikon game) ke S3/U3. Dokumen sensitif KTP/KYC tetap tersimpan terenkripsi lokal.</p>
                            </div>
                            <span class="td-badge bg-[#E8F8F0] text-[#008A45] text-[10px]">Auto-sync ke .env saat disimpan</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="s3_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['s3_enabled'] ?? (App\Core\Env::get('S3_ENABLED', '0'))) === '1' ? 'checked' : '' ?>>
                                <span class="space-y-0.5">
                                    <span class="block text-sm font-bold text-[#111827]">Aktifkan Upload Gambar Publik ke S3 / U3</span>
                                    <span class="block text-xs text-[#5B6578]">Otomatis fallback ke lokal jika S3 sedang down atau bucket belum Public.</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3 p-4 rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] cursor-pointer">
                                <input type="checkbox" name="s3_backup_private_enabled" value="1" class="mt-1 w-4 h-4" <?= ($s['s3_backup_private_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                                <span class="space-y-0.5">
                                    <span class="block text-sm font-bold text-[#111827]">Mirror Upload Privat Terenkripsi (.enc) ke S3</span>
                                    <span class="block text-xs text-[#5B6578]">Enkripsi libsodium sebelum unggah untuk backup bukti kirim, chat, &amp; KYC.</span>
                                </span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="td-label">Endpoint S3 / U3</label>
                                <input type="url" name="s3_endpoint" value="<?= e((string) ($s['s3_endpoint'] ?? '')) ?>" placeholder="https://u3.altare.global" class="td-input font-mono text-xs">
                            </div>
                            <div>
                                <label class="td-label">Region</label>
                                <input type="text" name="s3_region" value="<?= e((string) ($s['s3_region'] ?? 'auto')) ?>" placeholder="auto" class="td-input font-mono text-xs">
                            </div>
                            <div>
                                <label class="td-label">Nama Bucket</label>
                                <input type="text" name="s3_bucket" value="<?= e((string) ($s['s3_bucket'] ?? '')) ?>" placeholder="s3-tipdul" class="td-input font-mono text-xs">
                            </div>
                            <div class="sm:col-span-2 lg:col-span-3">
                                <label class="td-label">Public Address / CDN URL</label>
                                <input type="url" name="s3_public_url" value="<?= e((string) ($s['s3_public_url'] ?? '')) ?>" placeholder="https://s3-tipdul.u3.altare.global" class="td-input font-mono text-xs">
                            </div>
                            <div>
                                <label class="td-label">Access Key ID</label>
                                <input type="text" name="s3_access_key" value="<?= e((string) ($s['s3_access_key'] ?? '')) ?>" autocomplete="off" class="td-input font-mono text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="td-label">Secret Access Key <?= !empty($s['s3_secret_key_enc']) || App\Core\Env::get('S3_SECRET_KEY', '') !== '' ? '(tersimpan aman)' : '' ?></label>
                                <input type="password" name="s3_secret_key" value="" placeholder="Kosongkan jika tidak mengubah" autocomplete="new-password" class="td-input font-mono text-xs">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t border-[#E5E9F0]">
                    <button type="submit" class="td-btn td-btn-emerald"><?= e(copy_text('buttons.save_changes')) ?></button>
                </div>
            </form>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <form action="/admin/settings/test-email" method="post" class="td-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-end gap-3">
                    <?= App\Core\Csrf::field() ?>
                    <div class="flex-1">
                        <label for="admin-test-email" class="td-label">Uji Pengiriman Email (SMTP / Log)</label>
                        <input id="admin-test-email" type="email" name="test_email" required placeholder="Masukkan email tujuan untuk tes kirim" class="td-input">
                    </div>
                    <button type="submit" class="td-btn td-btn-secondary shrink-0">Kirim Email Tes</button>
                </form>

                <form action="/admin/settings/test-s3" method="post" class="td-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <?= App\Core\Csrf::field() ?>
                    <div class="space-y-0.5">
                        <p class="text-sm font-bold text-[#111827]">Uji Koneksi &amp; Akses Publik S3 / U3</p>
                        <p class="text-xs text-[#5B6578]">Cek upload PUT dan status HTTP 200 pada Public Address bucket.</p>
                    </div>
                    <button type="submit" class="td-btn td-btn-secondary shrink-0">Uji S3 / U3</button>
                </form>
            </div>
        </div>
    </div>
</section>
