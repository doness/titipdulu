<?php
declare(strict_types=1);
/** @var string $status */
$badgeStyles = [
    'dibuat' => 'bg-[#FEF3C7] text-[#92400E]',
    'dibayar' => 'bg-[#DBEAFE] text-[#1E40AF]',
    'barang_dikirim' => 'bg-[#E0F2FE] text-[#075985]',
    'dikonfirmasi' => 'bg-[#DCFCE7] text-[#166534]',
    'sengketa' => 'bg-[#FEE2E2] text-[#991B1B]',
    'refund' => 'bg-[#F3E8FF] text-[#6B21A8]',
    'dibatalkan' => 'bg-[#F1F5F9] text-[#475569]',
    'kedaluwarsa' => 'bg-[#F1F5F9] text-[#475569]',
    'perlu_dicek' => 'bg-[#FEF3C7] text-[#92400E]',
];
$cls = $badgeStyles[$status] ?? 'bg-[#F1F5F9] text-[#475569]';
?>
<span class="td-badge <?= $cls ?>">
    <?= e(copy_text('order_status.' . $status)) ?>
</span>
