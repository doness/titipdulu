<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$errors = is_array($errors ?? null) ? $errors : [];
$token = (string) ($token ?? '');
$tokenValid = !empty($tokenValid);
$targetEmail = (string) ($targetEmail ?? '');
?>

<section class="td-container py-5 sm:py-10">
    <div class="td-auth-shell w-full rounded-[20px] sm:rounded-[24px] p-3 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-5 items-stretch" data-auth-scope>
        <?php App\Core\View::partial('auth_brand_panel', [
            'caption' => 'Gunakan kombinasi minimal 8 karakter yang kuat agar akun tetap aman.',
        ]); ?>

        <div class="lg:col-span-6 td-card rounded-[18px] p-6 sm:p-8 flex flex-col justify-between gap-6">
            <div class="space-y-1.5">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Atur Kata Sandi Baru</h1>
                <?php if ($tokenValid && $targetEmail !== ''): ?>
                    <p class="text-sm text-[#5B6578]">Untuk akun <strong class="text-[#111827]"><?= e($targetEmail) ?></strong></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($errors['form'])): ?>
                <div role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                    <?= e((string) $errors['form']) ?>
                </div>
            <?php endif; ?>

            <?php if (!$tokenValid): ?>
                <div class="rounded-[12px] border border-[#FECACA] bg-[#FEF2F2] p-5 space-y-3">
                    <p class="text-sm font-bold text-[#991B1B]">Tautan tidak valid atau sudah kedaluwarsa</p>
                    <p class="text-xs text-[#991B1B] leading-relaxed">
                        Tautan atur ulang kata sandi hanya berlaku 30 menit dan hanya dapat dipakai satu kali. Silakan ajukan permintaan reset baru.
                    </p>
                    <a href="/lupa-sandi" class="td-btn td-btn-emerald text-xs min-h-[38px]">
                        Minta Tautan Baru
                    </a>
                </div>
            <?php else: ?>
                <form action="/reset-sandi" method="post" class="space-y-4" novalidate>
                    <?= App\Core\Csrf::field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div>
                        <label for="reset-pass" class="td-label">Kata sandi baru (min. 8 karakter)</label>
                        <div class="td-pw-wrap">
                            <input id="reset-pass" type="password" name="password" data-mascot-password required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="td-input pr-11">
                            <button type="button" data-pw-toggle="reset-pass" aria-label="Tampilkan atau sembunyikan kata sandi" class="td-pw-toggle">
                                <span data-eye-show><?= td_icon('eye', 'w-4 h-4') ?></span>
                                <span data-eye-hide class="hidden"><?= td_icon('eye-off', 'w-4 h-4') ?></span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="reset-pass-confirm" class="td-label">Ulangi kata sandi baru</label>
                        <div class="td-pw-wrap">
                            <input id="reset-pass-confirm" type="password" name="password_confirmation" data-mascot-password required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="td-input pr-11">
                            <button type="button" data-pw-toggle="reset-pass-confirm" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi" class="td-pw-toggle">
                                <span data-eye-show><?= td_icon('eye', 'w-4 h-4') ?></span>
                                <span data-eye-hide class="hidden"><?= td_icon('eye-off', 'w-4 h-4') ?></span>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="td-btn td-btn-emerald w-full">
                        Simpan Kata Sandi Baru
                    </button>
                </form>
            <?php endif; ?>

            <p class="text-sm text-center text-[#5B6578] pt-2 border-t border-[#E5E9F0]">
                Ingat kata sandi kamu?
                <a href="/masuk" class="font-bold text-[#00B65E] hover:text-[#008A45]">Kembali Masuk</a>
            </p>
        </div>
    </div>
</section>
