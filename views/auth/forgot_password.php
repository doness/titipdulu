<?php
declare(strict_types=1);

App\Core\View::partial('icons');

$errors = is_array($errors ?? null) ? $errors : [];
$resetDevLink = is_string($resetDevLink ?? null) ? $resetDevLink : '';
?>

<section class="td-container py-5 sm:py-10">
    <div class="td-auth-shell w-full rounded-[20px] sm:rounded-[24px] p-3 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-5 items-stretch" data-auth-scope>
        <?php App\Core\View::partial('auth_brand_panel', [
            'caption' => 'Kami kirim tautan sekali pakai yang berlaku 30 menit untuk memulihkan akunmu.',
        ]); ?>

        <div class="lg:col-span-6 td-card rounded-[18px] p-6 sm:p-8 flex flex-col justify-between gap-6">
            <div class="space-y-1.5">
                <a href="/masuk" class="inline-flex items-center gap-1 text-xs font-semibold text-[#5B6578] hover:text-[#111827]">
                    <?= td_icon('chevron-left', 'w-4 h-4') ?>
                    <span>Kembali ke halaman Masuk</span>
                </a>
                <h1 class="text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Lupa Kata Sandi</h1>
                <p class="text-sm text-[#5B6578]">Masukkan alamat email yang terdaftar di Titip Dulu untuk menerima tautan atur ulang kata sandi.</p>
            </div>

            <?php if (!empty($errors['form'])): ?>
                <div role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
                    <?= e((string) $errors['form']) ?>
                </div>
            <?php endif; ?>

            <?php if ($resetDevLink !== ''): ?>
                <div class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-xs text-[#166534] space-y-1.5">
                    <p class="font-bold">Mode Lokal (Email Log): klik tautan uji coba berikut untuk atur ulang kata sandi:</p>
                    <a href="<?= e($resetDevLink) ?>" class="font-semibold text-[#008A45] break-all"><?= e($resetDevLink) ?></a>
                </div>
            <?php endif; ?>

            <form action="/lupa-sandi" method="post" class="space-y-4" novalidate>
                <?= App\Core\Csrf::field() ?>

                <div>
                    <label for="forgot-email" class="td-label">Email akun kamu</label>
                    <input
                        id="forgot-email"
                        type="email"
                        name="email"
                        value="<?= e(old_input('email')) ?>"
                        required
                        autocomplete="email"
                        placeholder="nama@email.com"
                        class="td-input"
                    >
                </div>

                <button type="submit" class="td-btn td-btn-emerald w-full">
                    Kirim Tautan Reset Kata Sandi
                </button>
            </form>

            <p class="text-xs text-[#5B6578] leading-relaxed pt-2 border-t border-[#E5E9F0]">
                Tautan reset hanya berlaku 30 menit dan langsung hangus setelah digunakan. Jika tidak masuk ke kotak masuk, periksa folder Spam atau Promosi.
            </p>
        </div>
    </div>
</section>
