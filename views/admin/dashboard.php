<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.dashboard_title')) ?></h1>
                <p class="text-sm text-[#5B6578]"><?= e(copy_text('admin.dashboard_sub')) ?></p>
            </div>

            <!-- Baris 1: Metrik Utama (GMV lebar 2 kolom + 2 kartu ringkas) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="td-card p-5 sm:col-span-2 flex flex-col justify-between gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('admin.metric_gmv')) ?></p>
                        <span class="td-badge bg-[#E8F8F0] text-[#008A45]">Transaksi Selesai</span>
                    </div>
                    <p class="text-2xl sm:text-3xl font-extrabold text-[#00B65E] whitespace-nowrap"><?= e(Formatter::rupiah((int) ($metrics['gmv'] ?? 0))) ?></p>
                    <p class="text-xs text-[#5B6578]">Akumulasi transaksi yang sudah selesai dikonfirmasi.</p>
                </div>

                <div class="td-card p-5 flex flex-col justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('admin.metric_active_orders')) ?></p>
                    <p class="text-3xl font-extrabold text-[#111827]"><?= (int) ($metrics['active_orders'] ?? 0) ?></p>
                    <p class="text-xs text-[#5B6578]">Pesanan sedang berjalan</p>
                </div>

                <a href="/admin/pengguna" class="td-card p-5 flex flex-col justify-between gap-2 hover:shadow-card-hover transition-shadow">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#5B6578]"><?= e(copy_text('admin.metric_total_users')) ?></p>
                    <p class="text-3xl font-extrabold text-[#0B3B5C]"><?= (int) ($metrics['total_users'] ?? 0) ?></p>
                    <p class="text-xs text-[#5B6578]"><?= (int) ($metrics['active_games'] ?? 0) ?> game aktif terdaftar</p>
                </a>
            </div>

            <!-- Baris 2: Antrean Tindakan Admin (Grid 3x2 simetris) -->
            <div class="space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-[#5B6578]">Antrean Tindakan Admin</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <a href="/admin/penarikan" class="td-card p-5 flex items-center justify-between gap-3 hover:shadow-card-hover transition-shadow">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('admin.metric_pending_wd')) ?></p>
                            <p class="text-2xl font-extrabold text-[#2563EB]"><?= (int) ($metrics['pending_wd'] ?? 0) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-[10px] bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0">
                            <?= td_icon('wallet', 'w-5 h-5') ?>
                        </span>
                    </a>

                    <a href="/admin/sengketa" class="td-card p-5 flex items-center justify-between gap-3 hover:shadow-card-hover transition-shadow">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('admin.metric_open_disputes')) ?></p>
                            <p class="text-2xl font-extrabold text-[#DC2626]"><?= (int) ($metrics['open_disputes'] ?? 0) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-[10px] bg-[#FEF2F2] text-[#DC2626] flex items-center justify-center shrink-0">
                            <?= td_icon('alert', 'w-5 h-5') ?>
                        </span>
                    </a>

                    <a href="/admin/kyc" class="td-card p-5 flex items-center justify-between gap-3 hover:shadow-card-hover transition-shadow">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('admin.metric_pending_kyc')) ?></p>
                            <p class="text-2xl font-extrabold text-[#D97706]"><?= (int) ($metrics['pending_kyc'] ?? 0) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-[10px] bg-[#FFFBEB] text-[#D97706] flex items-center justify-center shrink-0">
                            <?= td_icon('shield', 'w-5 h-5') ?>
                        </span>
                    </a>

                    <a href="/admin/laporan" class="td-card p-5 flex items-center justify-between gap-3 hover:shadow-card-hover transition-shadow">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('admin.metric_open_reports')) ?></p>
                            <p class="text-2xl font-extrabold text-[#D97706]"><?= (int) ($metrics['open_reports'] ?? 0) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-[10px] bg-[#FFFBEB] text-[#D97706] flex items-center justify-center shrink-0">
                            <?= td_icon('info', 'w-5 h-5') ?>
                        </span>
                    </a>

                    <a href="/admin/kontak" class="td-card p-5 flex items-center justify-between gap-3 hover:shadow-card-hover transition-shadow">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('admin.metric_open_contacts')) ?></p>
                            <p class="text-2xl font-extrabold text-[#00B65E]"><?= (int) ($metrics['open_contacts'] ?? 0) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-[10px] bg-[#E8F8F0] text-[#00B65E] flex items-center justify-center shrink-0">
                            <?= td_icon('phone', 'w-5 h-5') ?>
                        </span>
                    </a>

                    <a href="/admin/live-chat" class="td-card p-5 flex items-center justify-between gap-3 hover:shadow-card-hover transition-shadow">
                        <div class="space-y-1">
                            <p class="text-xs font-medium text-[#5B6578]"><?= e(copy_text('admin.metric_unread_chats')) ?></p>
                            <p class="text-2xl font-extrabold text-[#DC2626]"><?= (int) ($metrics['unread_chats'] ?? 0) ?></p>
                        </div>
                        <span class="w-10 h-10 rounded-[10px] bg-[#FEF2F2] text-[#DC2626] flex items-center justify-center shrink-0">
                            <?= td_icon('message', 'w-5 h-5') ?>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
