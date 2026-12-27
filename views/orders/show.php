<?php
declare(strict_types=1);

use App\Core\Formatter;

App\Core\View::partial('icons');

$status = (string) $order['status'];
$method = (string) $order['delivery_method'];
$proofs = is_array($order['delivery_proof_paths'] ?? null) ? $order['delivery_proof_paths'] : [];
$checklist = is_array($order['credentials_checklist'] ?? null) ? $order['credentials_checklist'] : [];
$steps = ['dibuat', 'dibayar', 'barang_dikirim', 'dikonfirmasi'];
$currentStepIdx = array_search($status, $steps, true);
?>

<section class="td-container py-8 sm:py-12 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold text-[#14213D]"><?= e(copy_text('order.detail_title')) ?> #<?= e((string) $order['order_code']) ?></h1>
                <?php App\Core\View::partial('status_badge', ['status' => $status]); ?>
            </div>
            <p class="text-sm text-[#5B6578]"><?= e((string) $order['game_name']) ?> · <?= e((string) $order['listing_title']) ?></p>
        </div>
        <a href="/pesanan" class="td-btn td-btn-secondary"><?= e(copy_text('order.list_title')) ?></a>
    </div>

    <?php App\Core\View::partial('trust_banner'); ?>

    <?php if ($currentStepIdx !== false): ?>
        <div class="td-card p-5">
            <ol class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <?php foreach ($steps as $idx => $st): ?>
                    <?php $reached = $idx <= $currentStepIdx; ?>
                    <li class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 <?= $reached ? 'bg-[#0B3B5C] text-white' : 'bg-[#E8ECF2] text-[#5B6578]' ?>">
                            <?= $idx + 1 ?>
                        </span>
                        <span class="text-xs font-medium <?= $reached ? 'text-[#14213D]' : 'text-[#5B6578]' ?>">
                            <?= e(copy_text('order_status.' . $st)) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <?php if ($status === 'dibuat' && $isBuyer): ?>
                <div class="td-card p-6 space-y-4">
                    <p class="text-sm text-[#5B6578]"><?= e(copy_text('notifications.payment_error')) ?></p>
                    <div class="flex flex-wrap gap-3">
                        <a href="/bayar/<?= e(rawurlencode((string) $order['order_code'])) ?>" class="td-btn td-btn-emerald">
                            Pilih Metode &amp; Bayar Sekarang
                        </a>
                        <form action="/pesanan/<?= e((string) $order['order_code']) ?>/batal" method="post" data-confirm="Yakin ingin membatalkan pesanan ini?">
                            <?= App\Core\Csrf::field() ?>
                            <button type="submit" class="td-btn td-btn-danger">
                                <?= e(copy_text('order.cancel_button')) ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($status === 'dibayar' && $isSeller): ?>
                <div class="td-card p-6 space-y-4">
                    <div class="rounded-[10px] bg-[#EAF2F7] px-4 py-3 text-sm text-[#0B3B5C] font-medium">
                        <?= e(copy_text('notifications.seller_paid')) ?>
                    </div>
                    <h2 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('order.deliver_heading')) ?></h2>

                    <?php
                    $isSocialOrder = App\Services\UploadService::isDigitalCategory(
                        (string) ($order['game_slug'] ?? ''),
                        (string) ($order['game_genre'] ?? '')
                    );
                    $acceptAttr = $isSocialOrder
                        ? '.jpg,.jpeg,.png,.webp,.txt,.xlsx,image/jpeg,image/png,image/webp,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                        : 'image/jpeg,image/png,image/webp';
                    $formatHint = $isSocialOrder
                        ? 'JPG, PNG, WebP, .txt, atau .xlsx (maks 4 file, maks 5 MB/file)'
                        : 'JPG, PNG, atau WebP (maks 4 gambar, maks 5 MB/file)';
                    ?>
                    <form action="/pesanan/<?= e((string) $order['order_code']) ?>/kirim" method="post" enctype="multipart/form-data" class="space-y-4">
                        <?= App\Core\Csrf::field() ?>

                        <?php if ($method === 'account_credentials'): ?>
                            <div>
                                <label for="cred-text" class="td-label">
                                    <?= e(copy_text('order.deliver_creds_label')) ?>
                                    <?php if (!$isSocialOrder): ?><span class="text-[#DC2626]">*</span><?php endif; ?>
                                </label>
                                <textarea id="cred-text" name="account_credentials" rows="4" <?= $isSocialOrder ? '' : 'required' ?> placeholder="<?= e(copy_text('order.deliver_creds_placeholder')) ?>" class="td-input"></textarea>
                            </div>
                            <?php if ($isSocialOrder): ?>
                                <div class="space-y-1.5" data-file-dropzone>
                                    <label for="proof-files" class="td-label">Lampirkan File Akun (.txt / .xlsx) atau Screenshot (opsional)</label>
                                    <label for="proof-files" class="block rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-5 text-center cursor-pointer transition-colors space-y-1.5">
                                        <span class="w-10 h-10 mx-auto rounded-full bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center">
                                            <?= td_icon('upload', 'w-5 h-5') ?>
                                        </span>
                                        <span class="block text-sm font-semibold text-[#111827]" data-file-label>Pilih file .txt, .xlsx, atau screenshot dari perangkat</span>
                                        <span class="block text-xs text-[#5B6578]" data-file-meta><?= e($formatHint) ?></span>
                                        <input id="proof-files" type="file" name="proof_images[]" accept="<?= e($acceptAttr) ?>" multiple class="sr-only" data-file-input>
                                    </label>
                                </div>
                            <?php endif; ?>
                            <div class="space-y-2">
                                <p class="text-xs font-semibold text-[#5B6578]"><?= e(copy_text('order.deliver_checklist_heading')) ?></p>
                                <label class="flex items-center gap-2 text-sm text-[#14213D]"><input type="checkbox" name="chk_email" value="1" class="w-4 h-4"> <span><?= e(copy_text('order.chk_email')) ?></span></label>
                                <label class="flex items-center gap-2 text-sm text-[#14213D]"><input type="checkbox" name="chk_phone" value="1" class="w-4 h-4"> <span><?= e(copy_text('order.chk_phone')) ?></span></label>
                                <label class="flex items-center gap-2 text-sm text-[#14213D]"><input type="checkbox" name="chk_password" value="1" class="w-4 h-4"> <span><?= e(copy_text('order.chk_password')) ?></span></label>
                                <label class="flex items-center gap-2 text-sm text-[#14213D]"><input type="checkbox" name="chk_old_access" value="1" class="w-4 h-4"> <span><?= e(copy_text('order.chk_old_access')) ?></span></label>
                            </div>
                        <?php else: ?>
                            <div class="space-y-1.5" data-file-dropzone>
                                <label for="proof-files" class="td-label">
                                    <?= e($method === 'drop_at_location' ? copy_text('order.deliver_ingress_proof_label') : copy_text('order.deliver_proof_label')) ?>
                                    <span class="text-[#DC2626]">*</span>
                                </label>
                                <label for="proof-files" class="block rounded-[12px] border border-dashed border-[#CBD5E1] bg-[#F4F6F9] hover:bg-[#E8F8F0] p-5 text-center cursor-pointer transition-colors space-y-1.5">
                                    <span class="w-10 h-10 mx-auto rounded-full bg-white border border-[#E5E9F0] text-[#0B3B5C] flex items-center justify-center">
                                        <?= td_icon('upload', 'w-5 h-5') ?>
                                    </span>
                                    <span class="block text-sm font-semibold text-[#111827]" data-file-label>Pilih screenshot bukti serah terima</span>
                                    <span class="block text-xs text-[#5B6578]" data-file-meta><?= e($formatHint) ?></span>
                                    <input id="proof-files" type="file" name="proof_images[]" accept="<?= e($acceptAttr) ?>" multiple required class="sr-only" data-file-input>
                                </label>
                            </div>
                        <?php endif; ?>

                        <div>
                            <label for="deliver-note" class="td-label"><?= e(copy_text('order.deliver_note_label')) ?></label>
                            <textarea id="deliver-note" name="delivery_note" rows="2" class="td-input"></textarea>
                        </div>

                        <button type="submit" class="td-btn td-btn-accent"><?= e(copy_text('order.deliver_submit')) ?></button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($method === 'account_credentials' && !empty($order['encrypted_credentials']) && $isBuyer && in_array($status, ['dibayar', 'barang_dikirim', 'dikonfirmasi', 'sengketa'], true)): ?>
                <div class="td-card p-6 space-y-3">
                    <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('order.creds_heading')) ?></h2>
                    <p class="text-xs text-[#5B6578]"><?= e(copy_text('order.creds_audit_note')) ?></p>
                    <?php if ($revealedCredentials !== null): ?>
                        <pre class="p-4 rounded-[8px] bg-[#F7F8FA] border border-[#E3E7EE] text-sm text-[#14213D] whitespace-pre-wrap font-mono"><?= e($revealedCredentials) ?></pre>
                    <?php else: ?>
                        <form action="/pesanan/<?= e((string) $order['order_code']) ?>/kredensial" method="post">
                            <?= App\Core\Csrf::field() ?>
                            <button type="submit" class="td-btn td-btn-primary"><?= e(copy_text('order.creds_reveal_button')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($proofs)): ?>
                <div class="td-card p-6 space-y-3">
                    <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('order.proof_heading')) ?></h2>
                    <?php if (!empty($order['delivery_note'])): ?>
                        <p class="text-sm text-[#5B6578]"><?= e((string) $order['delivery_note']) ?></p>
                    <?php endif; ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?php foreach ($proofs as $idx => $p): ?>
                            <?php
                            $pLower = strtolower((string) $p);
                            $pIsDoc = str_ends_with($pLower, '.txt') || str_ends_with($pLower, '.xlsx');
                            $pExt = str_ends_with($pLower, '.xlsx') ? 'XLSX' : 'TXT';
                            ?>
                            <?php if ($pIsDoc): ?>
                                <a href="/media/evidence/<?= e((string) $order['order_code']) ?>/<?= (int) $idx ?>" class="flex items-center gap-3 p-4 rounded-[10px] border border-[#E3E7EE] bg-[#F4F6F9] hover:bg-[#E8F8F0] transition-colors">
                                    <span class="w-10 h-10 rounded-[8px] bg-[#EAF2F7] text-[#0B3B5C] flex items-center justify-center shrink-0">
                                        <?= td_icon('file-text', 'w-5 h-5') ?>
                                    </span>
                                    <div class="min-w-0">
                                        <span class="td-badge bg-[#EAF2F7] text-[#0B3B5C] text-[10px]"><?= e($pExt) ?></span>
                                        <p class="text-xs font-bold text-[#111827] mt-0.5">Unduh File Serah Terima #<?= (int) $idx + 1 ?></p>
                                    </div>
                                </a>
                            <?php else: ?>
                                <a href="/media/evidence/<?= e((string) $order['order_code']) ?>/<?= (int) $idx ?>" target="_blank" rel="noopener" class="block rounded-[8px] overflow-hidden border border-[#E3E7EE]">
                                    <img src="/media/evidence/<?= e((string) $order['order_code']) ?>/<?= (int) $idx ?>" alt="Bukti serah terima" loading="lazy" class="w-full h-40 object-cover">
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($status === 'barang_dikirim' && $isBuyer): ?>
                <div class="td-card p-6 space-y-4 border-[#0B3B5C]">
                    <h2 class="text-lg font-bold text-[#14213D]"><?= e(copy_text('order.confirm_heading')) ?></h2>
                    <p class="text-sm text-[#5B6578]">
                        <?= e(copy_text('order.confirm_sub', [
                            'deadline' => !empty($order['check_deadline_at']) ? Formatter::datetime((string) $order['check_deadline_at']) : '-',
                        ])) ?>
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <form action="/pesanan/<?= e((string) $order['order_code']) ?>/konfirmasi" method="post">
                            <?= App\Core\Csrf::field() ?>
                            <button type="submit" class="td-btn td-btn-accent"><?= e(copy_text('buttons.confirm_received')) ?></button>
                        </form>
                        <button type="button" data-modal-open="open-dispute-modal" class="td-btn td-btn-secondary text-[#DC2626]">
                            <?= e(copy_text('buttons.report_problem')) ?>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($status === 'dibayar' && $isBuyer): ?>
                <div class="text-right">
                    <button type="button" data-modal-open="open-dispute-modal" class="text-xs font-semibold text-[#DC2626] hover:underline">
                        <?= e(copy_text('buttons.report_problem')) ?>
                    </button>
                </div>
            <?php endif; ?>

            <?php if ($status === 'dikonfirmasi' && $isBuyer): ?>
                <?php $orderReview = is_array($orderReview ?? null) ? $orderReview : null; ?>
                <div class="td-card p-6 space-y-4">
                    <div class="space-y-1">
                        <h2 class="text-lg font-bold text-[#14213D]">Rating &amp; Ulasan Penjual</h2>
                        <p class="text-xs sm:text-sm text-[#5B6578]">Bagikan pengalamanmu bertransaksi dengan <?= e((string) ($order['seller_name'] ?? 'penjual')) ?> agar pembeli lain terbantu.</p>
                    </div>

                    <?php if ($orderReview !== null): ?>
                        <div class="rounded-[12px] bg-[#F4F6F9] border border-[#E5E9F0] p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 text-[#D97706]">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <?= td_icon($s <= (int) $orderReview['rating'] ? 'star-filled' : 'star', 'w-4 h-4') ?>
                                    <?php endfor; ?>
                                    <strong class="text-sm text-[#111827] ml-1"><?= (int) $orderReview['rating'] ?>/5</strong>
                                </span>
                                <span class="text-xs text-[#5B6578]"><?= e(Formatter::datetime((string) $orderReview['created_at'])) ?></span>
                            </div>
                            <?php if (!empty($orderReview['comment'])): ?>
                                <p class="text-sm text-[#14213D] leading-relaxed"><?= e((string) $orderReview['comment']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form action="/pesanan/<?= e(rawurlencode((string) $order['order_code'])) ?>/ulasan" method="post" class="space-y-4" data-star-rating>
                            <?= App\Core\Csrf::field() ?>
                            <input type="hidden" name="rating" value="5" data-star-value>
                            <div class="space-y-1.5">
                                <p class="td-label">Pilih Bintang</p>
                                <div class="flex items-center gap-1.5" role="radiogroup" aria-label="Rating bintang penjual">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <button
                                            type="button"
                                            data-star-btn="<?= $s ?>"
                                            aria-label="<?= $s ?> bintang"
                                            class="w-10 h-10 rounded-[10px] border border-[#E5E9F0] bg-[#FAFBFD] text-[#D97706] flex items-center justify-center transition-colors"
                                        >
                                            <?= td_icon('star-filled', 'w-5 h-5') ?>
                                        </button>
                                    <?php endfor; ?>
                                    <span class="text-xs font-semibold text-[#5B6578] ml-2" data-star-label>5 dari 5 bintang</span>
                                </div>
                            </div>
                            <div>
                                <label for="review-comment" class="td-label">Ulasan singkat (opsional)</label>
                                <textarea id="review-comment" name="comment" rows="3" maxlength="500" placeholder="Contoh: Penjual ramah, proses serah terima cepat dan sesuai deskripsi." class="td-input"></textarea>
                            </div>
                            <button type="submit" class="td-btn td-btn-emerald">Kirim Rating Penjual</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            $isSocialChat = App\Services\UploadService::isDigitalCategory(
                (string) ($order['game_slug'] ?? ''),
                (string) ($order['game_genre'] ?? '')
            );
            $chatAccept = $isSocialChat
                ? '.jpg,.jpeg,.png,.webp,.txt,.xlsx,image/jpeg,image/png,image/webp,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'image/jpeg,image/png,image/webp';
            $peerName = $isBuyer ? (string) ($order['seller_name'] ?? 'Penjual') : (string) ($order['buyer_name'] ?? 'Pembeli');
            $peerRole = $isBuyer ? 'Penjual' : 'Pembeli';
            $peerInitial = strtoupper(mb_substr(trim($peerName), 0, 1)) ?: 'U';
            ?>
            <div id="chat" class="td-card overflow-hidden">
                <!-- Header Chat Gaya WhatsApp -->
                <div class="px-5 py-3.5 border-b border-[#E5E9F0] bg-[#FAFBFD] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-full bg-[#0B3B5C] text-white text-sm font-bold flex items-center justify-center shrink-0">
                            <?= e($peerInitial) ?>
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#111827] truncate"><?= e($peerName) ?></p>
                            <p class="text-xs text-[#5B6578]"><?= e($peerRole) ?> · <?= e(copy_text('chat.heading')) ?></p>
                        </div>
                    </div>
                    <span class="td-badge bg-[#E8F8F0] text-[#008A45] shrink-0">Tercatat Admin</span>
                </div>

                <!-- Notice Rekam Layar & Retensi 30 Hari -->
                <?php if ($isBuyer || $isSeller): ?>
                    <div class="px-4 py-2.5 border-b border-[#FDE68A] bg-[#FFFBEB] text-xs text-[#78350F]">
                        <details open>
                            <summary class="font-bold text-[#B45309] cursor-pointer list-none flex items-center justify-between gap-2">
                                <span>
                                    <?= $isSeller
                                        ? 'Wajib simpan bukti screenshot/rekaman sebelum & sesudah serah terima'
                                        : 'Wajib rekam layar (unboxing digital) sebelum membuka kredensial / menerima item' ?>
                                </span>
                                <span class="text-[#B45309] shrink-0"><?= td_icon('chevron-down', 'w-4 h-4') ?></span>
                            </summary>
                            <p class="mt-1.5 leading-relaxed">
                                <?= $isSeller
                                    ? 'Ambil screenshot kondisi awal dan akhir lalu lampirkan di form serah terima atau lewat tombol klip di chat. Dilarang bertukar nomor WA atau ID Telegram.'
                                    : 'Rekam layar utuh tanpa potongan sampai pengecekan selesai agar bukti kuat bila terjadi sengketa. Dilarang bertukar nomor WA atau ID Telegram.' ?>
                            </p>
                        </details>
                    </div>
                <?php endif; ?>

                <!-- Canvas Chat Gaya WhatsApp -->
                <div class="p-4 sm:p-5 bg-[#F4F6F9] space-y-3 h-[380px] overflow-y-auto">
                    <?php if (empty($messages)): ?>
                        <div class="h-full flex flex-col items-center justify-center text-center gap-2 text-[#5B6578]">
                            <span class="w-10 h-10 rounded-full bg-white border border-[#E5E9F0] flex items-center justify-center">
                                <?= td_icon('message', 'w-5 h-5') ?>
                            </span>
                            <p class="text-xs max-w-xs"><?= e(copy_text('chat.empty')) ?></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <?php
                            $mine = is_array($currentUser) && (int) $msg['sender_id'] === (int) $currentUser['id'];
                            $displayBody = $isAdmin ? (string) $msg['body_original'] : (string) $msg['body_censored'];
                            $attPath = (string) ($msg['attachment_path'] ?? '');
                            $attLower = strtolower($attPath);
                            $attIsDoc = $attPath !== '' && (str_ends_with($attLower, '.txt') || str_ends_with($attLower, '.xlsx'));
                            $attExt = str_ends_with($attLower, '.xlsx') ? 'XLSX' : 'TXT';
                            ?>
                            <div class="flex flex-col <?= $mine ? 'items-end' : 'items-start' ?>">
                                <div class="max-w-[82%] rounded-[14px] px-3.5 py-2.5 text-sm space-y-1.5 shadow-sm <?= $mine ? 'bg-[#00B65E] text-white' : 'bg-white border border-[#E5E9F0] text-[#14213D]' ?>">
                                    <?php if (!$mine): ?>
                                        <p class="text-[11px] font-bold text-[#0B3B5C]"><?= e((string) $msg['sender_name']) ?></p>
                                    <?php endif; ?>

                                    <?php if ($attPath !== ''): ?>
                                        <?php if ($attIsDoc): ?>
                                            <a href="/media/chat/<?= (int) $msg['id'] ?>" class="flex items-center gap-2.5 p-2.5 rounded-[10px] <?= $mine ? 'bg-white/15 text-white' : 'bg-[#F4F6F9] border border-[#E5E9F0] text-[#111827]' ?>">
                                                <span class="shrink-0"><?= td_icon('file-text', 'w-4 h-4') ?></span>
                                                <span class="text-xs font-semibold">Lampiran File (.<?= e(strtolower($attExt)) ?>) · Unduh</span>
                                            </a>
                                        <?php else: ?>
                                            <button
                                                type="button"
                                                data-lightbox-src="/media/chat/<?= (int) $msg['id'] ?>"
                                                class="block text-left cursor-pointer"
                                                aria-label="Perbesar screenshot bukti chat"
                                            >
                                                <img src="/media/chat/<?= (int) $msg['id'] ?>" alt="Screenshot bukti chat" loading="lazy" class="max-h-48 rounded-[8px] object-cover">
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (trim($displayBody) !== ''): ?>
                                        <p class="whitespace-pre-line leading-snug"><?= e($displayBody) ?></p>
                                    <?php endif; ?>

                                    <p class="text-[10px] text-right <?= $mine ? 'text-white/80' : 'text-[#5B6578]' ?>">
                                        <?= e(Formatter::datetime((string) $msg['created_at'])) ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Composer Bar 1 Baris Gaya WhatsApp -->
                <?php if (($isBuyer || $isSeller) && !in_array($status, ['dibatalkan', 'kedaluwarsa'], true)): ?>
                    <form action="/pesanan/<?= e((string) $order['order_code']) ?>/chat" method="post" enctype="multipart/form-data" class="p-3 border-t border-[#E5E9F0] bg-white space-y-2" data-wa-chat-form>
                        <?= App\Core\Csrf::field() ?>
                        <div data-wa-file-chip class="hidden items-center justify-between gap-2 px-3 py-1.5 rounded-[8px] bg-[#E8F8F0] text-xs text-[#008A45]">
                            <span class="truncate font-semibold" data-wa-file-name></span>
                            <button type="button" data-wa-file-clear class="font-bold px-1.5 text-[#DC2626]" aria-label="Hapus lampiran">&times;</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <label
                                for="wa-chat-attachment"
                                title="<?= $isSocialChat ? 'Lampirkan screenshot, .txt, atau .xlsx' : 'Lampirkan screenshot (JPG/PNG/WebP)' ?>"
                                class="w-11 h-11 rounded-[10px] bg-[#F4F6F9] hover:bg-[#E8F8F0] border border-[#E5E9F0] text-[#5B6578] hover:text-[#008A45] flex items-center justify-center cursor-pointer shrink-0 transition-colors"
                            >
                                <?= td_icon('paperclip', 'w-5 h-5') ?>
                                <input id="wa-chat-attachment" type="file" name="attachment" accept="<?= e($chatAccept) ?>" class="sr-only" data-wa-file-input>
                            </label>
                            <input type="text" name="message" maxlength="1500" placeholder="<?= e(copy_text('chat.placeholder')) ?>" class="td-input flex-1">
                            <button type="submit" class="td-btn td-btn-emerald px-4 shrink-0" aria-label="<?= e(copy_text('chat.send_button')) ?>">
                                <?= td_icon('send', 'w-4 h-4') ?>
                                <span class="hidden sm:inline">Kirim</span>
                            </button>
                        </div>
                        <p class="text-[11px] text-[#5B6578] px-1">
                            <?= $isSocialChat
                                ? 'Lampirkan screenshot (JPG/PNG/WebP) atau file akun (.txt / .xlsx), maks 5 MB. Setelah pesanan selesai, arsip chat disimpan selama 14 hari lalu dihapus otomatis.'
                                : 'Lampirkan screenshot bukti (JPG/PNG/WebP), maks 5 MB. Setelah pesanan selesai, arsip chat disimpan selama 14 hari lalu dihapus otomatis.' ?>
                        </p>
                    </form>
                <?php elseif (in_array($status, ['dibatalkan', 'kedaluwarsa'], true)): ?>
                    <div class="p-3.5 border-t border-[#E5E9F0] bg-[#FAFBFD] text-center text-xs text-[#5B6578]">
                        Chat ditutup karena pesanan sudah tidak aktif.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <aside class="lg:col-span-5 space-y-5">
            <div class="td-card p-6 space-y-3 text-sm">
                <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('order.checkout_summary')) ?></h2>
                <dl class="space-y-2">
                    <?php if (!empty($order['server_name'])): ?>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#5B6578]">Server / Region</dt>
                            <dd class="font-semibold text-[#14213D] text-right"><?= e((string) $order['server_name']) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if ((int) ($order['quantity'] ?? 1) > 1 || (!empty($order['unit_label']) && ($order['listing_type'] ?? '') !== 'akun')): ?>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#5B6578]">Jumlah &amp; Harga Satuan</dt>
                            <dd class="font-semibold text-[#14213D] text-right">
                                <?= (int) ($order['quantity'] ?? 1) ?> x <?= e(Formatter::rupiah((int) ($order['unit_price'] ?: $order['item_amount']))) ?> / <?= e((string) ($order['unit_label'] ?? 'pcs')) ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <dt class="text-[#5B6578]"><?= e(copy_text('order.checkout_item_price')) ?></dt>
                        <dd class="font-medium"><?= e(Formatter::rupiah((int) $order['item_amount'])) ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#5B6578]"><?= e(copy_text('order.checkout_total')) ?></dt>
                        <dd class="font-bold text-[#0B3B5C]"><?= e(Formatter::rupiah((int) $order['buyer_total_amount'])) ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#5B6578]"><?= e(copy_text('listing.detail_delivery')) ?></dt>
                        <dd class="font-medium"><?= e(copy_text('listing.delivery_labels.' . $method)) ?></dd>
                    </div>
                    <?php if (!empty($order['buyer_game_identity'])): ?>
                        <div class="flex justify-between">
                            <dt class="text-[#5B6578]"><?= e(copy_text('order.checkout_game_id_label')) ?></dt>
                            <dd class="font-semibold text-[#14213D]"><?= e((string) $order['buyer_game_identity']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>

            <div class="td-card p-6 space-y-4">
                <h2 class="text-base font-bold text-[#14213D]"><?= e(copy_text('order.timeline_heading')) ?></h2>
                <ol class="space-y-3 border-l-2 border-[#E3E7EE] ml-2 pl-4 text-sm">
                    <?php foreach ($events as $ev): ?>
                        <li class="relative">
                            <span class="absolute -left-[22px] top-1.5 w-2.5 h-2.5 rounded-full bg-[#0B3B5C]"></span>
                            <p class="font-semibold text-[#14213D]"><?= e(copy_text('order_status.' . (string) $ev['to_status'])) ?></p>
                            <?php if (!empty($ev['note'])): ?>
                                <p class="text-xs text-[#5B6578]"><?= e((string) $ev['note']) ?></p>
                            <?php endif; ?>
                            <p class="text-[11px] text-[#5B6578] mt-0.5"><?= e(Formatter::datetime((string) $ev['created_at'])) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </aside>
    </div>
</section>

<?php if ($isBuyer && in_array($status, ['dibayar', 'barang_dikirim'], true)): ?>
    <div id="open-dispute-modal" data-modal aria-hidden="true" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#14213D]/50">
        <div class="td-card w-full max-w-md p-6 space-y-4 shadow-modal">
            <div class="space-y-1">
                <h3 class="text-lg font-bold text-[#111827]"><?= e(copy_text('dispute.open_title')) ?></h3>
                <p class="text-sm text-[#5B6578]"><?= e(copy_text('dispute.open_sub')) ?></p>
            </div>
            <form action="/pesanan/<?= e((string) $order['order_code']) ?>/sengketa" method="post" enctype="multipart/form-data" class="space-y-4">
                <?= App\Core\Csrf::field() ?>
                <div>
                    <label for="disp-reason" class="td-label"><?= e(copy_text('dispute.reason_label')) ?> <span class="text-[#DC2626]">*</span></label>
                    <textarea id="disp-reason" name="reason" rows="4" required class="td-input"></textarea>
                </div>
                <div>
                    <label for="disp-evidence" class="td-label"><?= e(copy_text('dispute.evidence_label')) ?></label>
                    <input id="disp-evidence" type="file" name="evidence_image" accept="image/jpeg,image/png,image/webp" class="td-input py-2 text-xs">
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" data-modal-close class="td-btn td-btn-secondary"><?= e(copy_text('buttons.cancel')) ?></button>
                    <button type="submit" class="td-btn bg-[#DC2626] hover:bg-[#B91C1C] text-white"><?= e(copy_text('dispute.submit_button')) ?></button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
