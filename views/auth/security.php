<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$totpEnabled = !empty($totpEnabled);
$setupData = is_array($setupData ?? null) ? $setupData : null;
$devCurrentCode = (!App\Core\Env::isProduction() && is_array($setupData) && !empty($setupData['secret']))
    ? App\Core\Totp::currentCode((string) $setupData['secret'])
    : null;
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('account_sidebar', [
            'currentPath' => $currentPath ?? '/akun/keamanan',
            'user' => $user,
        ]); ?>

        <div class="lg:col-span-9 space-y-6">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#14213D]">Keamanan Akun &amp; 2FA</h1>
                <p class="text-sm text-[#5B6578]">Kelola autentikasi dua faktor (TOTP), informasi profil, dan kata sandi akun kamu.</p>
            </div>

            <!-- Kartu 2FA -->
            <div class="td-card p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E9F0]">
                    <div class="space-y-1">
                        <h2 class="text-base sm:text-lg font-bold text-[#111827]">Autentikasi Dua Faktor (2FA / Authenticator)</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Gunakan Google Authenticator, Authy, atau aplikasi TOTP lain untuk kode 6 digit saat login.</p>
                    </div>
                    <?php if ($totpEnabled): ?>
                        <span class="td-badge bg-[#DCFCE7] text-[#166534] shrink-0">Status: Aktif</span>
                    <?php else: ?>
                        <span class="td-badge bg-[#FEF3C7] text-[#92400E] shrink-0">Status: Nonaktif</span>
                    <?php endif; ?>
                </div>

                <?php if ($totpEnabled): ?>
                    <form action="/akun/keamanan/2fa/nonaktifkan" method="post" class="space-y-4 max-w-md">
                        <?= App\Core\Csrf::field() ?>
                        <p class="text-sm text-[#5B6578]">Untuk menonaktifkan 2FA, masukkan kode 6 digit yang sedang tampil di aplikasi autentikator kamu.</p>
                        <div>
                            <label for="disable-totp-code" class="td-label">Kode 6 digit 2FA saat ini</label>
                            <input
                                id="disable-totp-code"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                name="totp_code"
                                required
                                placeholder="123456"
                                class="td-input font-mono tracking-[0.25em]"
                            >
                        </div>
                        <button type="submit" class="td-btn bg-[#DC2626] hover:bg-[#B91C1C] text-white">Nonaktifkan 2FA</button>
                    </form>
                <?php elseif ($setupData !== null): ?>
                    <?php $qrSvg = App\Core\QrSvg::render((string) ($setupData['uri'] ?? ''), 176); ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                        <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-5 space-y-4">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-[#0B3B5C] text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                                <p class="text-sm font-bold text-[#111827]">Scan QR Code atau Salin Kode Rahasia</p>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed">
                                Buka Google Authenticator, Authy, atau 1Password, lalu pindai QR Code di bawah ini atau masukkan kunci rahasia secara manual.
                            </p>

                            <?php if ($qrSvg !== ''): ?>
                                <div class="flex justify-center">
                                    <div class="p-3 rounded-[12px] bg-white border border-[#E5E9F0] shadow-sm">
                                        <?= $qrSvg ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="rounded-[10px] bg-white border border-[#E5E9F0] p-3.5 space-y-2.5 text-xs">
                                <div>
                                    <span class="text-[#5B6578]">Nama akun</span>
                                    <p class="font-semibold text-[#111827] mt-0.5">Titip Dulu (<?= e((string) ($user['email'] ?? '')) ?>)</p>
                                </div>
                                <div>
                                    <span class="text-[#5B6578]">Kunci rahasia manual (Secret Key)</span>
                                    <p class="font-mono font-bold text-[#0B3B5C] text-sm break-all select-all mt-0.5"><?= e((string) $setupData['secret']) ?></p>
                                </div>
                                <?php if ($devCurrentCode !== null): ?>
                                    <div class="pt-2 border-t border-[#E5E9F0] text-[#008A45]">
                                        Mode Lokal (kode uji saat ini): <strong class="font-mono"><?= e($devCurrentCode) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form action="/akun/keamanan/2fa/aktifkan" method="post" class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-5 space-y-4">
                            <?= App\Core\Csrf::field() ?>
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-[#00B65E] text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                                <p class="text-sm font-bold text-[#111827]">Konfirmasi Kode 6 Digit</p>
                            </div>
                            <p class="text-xs text-[#5B6578] leading-relaxed">
                                Setelah akun muncul di aplikasi autentikator kamu, masukkan 6 digit angka yang tampil di layar aplikasi untuk mengaktifkan 2FA.
                            </p>
                            <div>
                                <label for="enable-totp-code" class="td-label">Kode 6 digit dari aplikasi</label>
                                <input
                                    id="enable-totp-code"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="6"
                                    name="totp_code"
                                    required
                                    placeholder="000000"
                                    class="td-input font-mono tracking-[0.25em]"
                                >
                            </div>
                            <button type="submit" class="td-btn td-btn-emerald w-full">Aktifkan 2FA Sekarang</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profil & Kata Sandi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                <form action="/akun/keamanan/profil" method="post" class="td-card p-6 space-y-4" data-avatar-picker>
                    <?= App\Core\Csrf::field() ?>
                    <?php
                    $curAvatar = App\Core\Avatar::url($user);
                    $allAvatars = App\Core\Avatar::allLocalPaths();
                    ?>
                    <div class="space-y-0.5 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-base font-bold text-[#111827]">Informasi Profil &amp; Avatar</h2>
                        <p class="text-xs text-[#5B6578]">Pilih atau acak karakter avatar lokal Inkfolk, lalu perbarui nama dan nomor HP akun kamu.</p>
                    </div>

                    <div class="space-y-3">
                        <input type="hidden" name="avatar_path" value="<?= e($curAvatar) ?>" data-avatar-input>
                        <div class="flex items-center gap-4">
                            <img
                                src="<?= e($curAvatar) ?>"
                                alt="Avatar saat ini"
                                data-avatar-preview
                                class="w-16 h-16 rounded-full object-cover bg-[#F4F6F9] ring-2 ring-[#00B65E] shrink-0"
                            >
                            <div class="space-y-1.5">
                                <p class="text-xs font-semibold text-[#111827]">Avatar Profil Inkfolk</p>
                                <button
                                    type="button"
                                    data-avatar-random
                                    data-avatar-pool='<?= e(json_encode($allAvatars)) ?>'
                                    class="td-btn td-btn-secondary text-xs min-h-[36px] px-3.5"
                                >
                                    Acak Avatar Baru
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-6 gap-2 pt-1 max-h-40 overflow-y-auto p-1">
                            <?php foreach (array_slice($allAvatars, 0, 18) as $avPath): ?>
                                <button
                                    type="button"
                                    data-avatar-choice="<?= e($avPath) ?>"
                                    aria-label="Pilih avatar"
                                    class="p-0.5 rounded-full border-2 transition-transform hover:scale-105 <?= $curAvatar === $avPath ? 'border-[#00B65E]' : 'border-transparent' ?>"
                                >
                                    <img src="<?= e($avPath) ?>" alt="" loading="lazy" class="w-10 h-10 rounded-full object-cover bg-[#F4F6F9]">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label for="prof-name" class="td-label">Nama lengkap</label>
                        <input id="prof-name" type="text" name="name" value="<?= e((string) ($user['name'] ?? '')) ?>" required class="td-input">
                    </div>
                    <div>
                        <label for="prof-email" class="td-label">Email</label>
                        <input id="prof-email" type="email" value="<?= e((string) ($user['email'] ?? '')) ?>" disabled class="td-input opacity-75">
                    </div>
                    <div>
                        <label for="prof-phone" class="td-label">Nomor HP (opsional)</label>
                        <input id="prof-phone" type="tel" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>" placeholder="081234567890" class="td-input">
                    </div>
                    <button type="submit" class="td-btn td-btn-primary w-full sm:w-auto">Simpan Profil</button>
                </form>

                <form action="/akun/keamanan/sandi" method="post" class="td-card p-6 space-y-4">
                    <?= App\Core\Csrf::field() ?>
                    <div class="space-y-0.5 pb-3 border-b border-[#E5E9F0]">
                        <h2 class="text-base font-bold text-[#111827]">Atur atau Ganti Kata Sandi</h2>
                        <p class="text-xs text-[#5B6578]">Minimal 8 karakter. Pendaftar Magic Link juga dapat membuat kata sandi di sini.</p>
                    </div>
                    <div>
                        <label for="new-pass" class="td-label">Kata sandi baru</label>
                        <input id="new-pass" type="password" name="new_password" required minlength="8" autocomplete="new-password" class="td-input">
                    </div>
                    <div>
                        <label for="new-pass-confirm" class="td-label">Ulangi kata sandi baru</label>
                        <input id="new-pass-confirm" type="password" name="new_password_confirmation" required minlength="8" autocomplete="new-password" class="td-input">
                    </div>
                    <button type="submit" class="td-btn td-btn-secondary w-full sm:w-auto">Simpan Kata Sandi Baru</button>
                </form>
            </div>
        </div>
    </div>
</section>
