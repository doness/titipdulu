<?php
declare(strict_types=1);

use App\Core\Formatter;
?>

<section class="td-container py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <?php App\Core\View::partial('admin_sidebar', [
            'currentPath' => $currentPath ?? '/admin',
            'currentUser' => $currentUser ?? null,
        ]); ?>

        <div class="lg:col-span-9 space-y-6 min-w-0">
    <h1 class="text-2xl sm:text-3xl font-bold text-[#111827]"><?= e(copy_text('admin.disputes_title')) ?></h1>


    <?php if (empty($disputes)): ?>
        <div class="td-card p-8 text-center text-sm text-[#5B6578]">Belum ada sengketa pesanan.</div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($disputes as $d): ?>
                <?php $isOpen = in_array((string) $d['status'], ['open', 'under_review'], true); ?>
                <div class="td-card p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="/pesanan/<?= e((string) $d['order_code']) ?>" class="font-bold text-[#0B3B5C] hover:underline">
                                    #<?= e((string) $d['order_code']) ?>
                                </a>
                                <span class="td-badge <?= $isOpen ? 'bg-[#FEE2E2] text-[#991B1B]' : 'bg-[#E8F8F0] text-[#008A45]' ?>">
                                    <?= e((string) $d['status']) ?>
                                </span>
                            </div>
                            <p class="text-sm font-semibold text-[#111827] mt-1"><?= e((string) $d['game_name']) ?> · <?= e((string) $d['listing_title']) ?></p>
                            <p class="text-xs text-[#5B6578]">
                                Pembeli: <?= e((string) $d['buyer_name']) ?> · Penjual: <?= e((string) $d['seller_name']) ?> · Nominal: <strong><?= e(Formatter::rupiah((int) $d['buyer_total_amount'])) ?></strong>
                            </p>
                        </div>
                        <a href="/pesanan/<?= e((string) $d['order_code']) ?>#chat" class="td-btn td-btn-secondary text-xs">
                            Buka Chat & Bukti Pesanan
                        </a>
                    </div>

                    <div class="rounded-[10px] bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-sm text-[#991B1B]">
                        <strong>Alasan sengketa:</strong> <?= e((string) $d['reason']) ?>
                    </div>

                    <?php if ($isOpen): ?>
                        <form action="/admin/sengketa/<?= (int) $d['id'] ?>/putuskan" method="post" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-[#E5E9F0]">
                            <?= App\Core\Csrf::field() ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="td-label">Catatan keputusan admin</label>
                                    <input type="text" name="resolution_note" required placeholder="Alasan keputusan refund atau cair ke penjual" class="td-input">
                                </div>
                                <div>
                                    <label class="td-label">Nomor referensi transfer refund (wajib jika pilih Refund)</label>
                                    <input type="text" name="refund_transfer_reference" placeholder="Contoh: TRF-REFUND-12345" class="td-input">
                                </div>
                            </div>
                            <div>
                                <label class="td-label">Bukti transfer refund (opsional, JPG/PNG/WebP)</label>
                                <input type="file" name="refund_proof" accept="image/jpeg,image/png,image/webp" class="td-input py-2 text-xs">
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="decision" value="resolved_release" class="td-btn td-btn-emerald">
                                    Putuskan: Cairkan ke Penjual
                                </button>
                                <button type="submit" name="decision" value="resolved_refund" class="td-btn bg-[#DC2626] hover:bg-[#B91C1C] text-white">
                                    Putuskan: Refund Manual ke Pembeli
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="text-xs text-[#5B6578] pt-2 border-t border-[#E5E9F0]">
                            Keputusan: <strong><?= e((string) $d['resolution_note']) ?></strong>
                            <?php if (!empty($d['refund_transfer_reference'])): ?>
                                · Ref Refund: <span class="font-mono"><?= e((string) $d['refund_transfer_reference']) ?></span>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</section>
