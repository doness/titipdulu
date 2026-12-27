<?php
declare(strict_types=1);
if (empty($flashes) || !is_array($flashes)) {
    return;
}
App\Core\View::partial('icons');

$styles = [
    'success' => 'bg-[#F0FDF4] border-[#BBF7D0] text-[#166534]',
    'warning' => 'bg-[#FFFBEB] border-[#FDE68A] text-[#92400E]',
    'danger' => 'bg-[#FEF2F2] border-[#FECACA] text-[#991B1B]',
    'info' => 'bg-[#EFF6FF] border-[#BFDBFE] text-[#1E40AF]',
];
?>
<div class="td-container pt-4 space-y-2" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <?php
        $type = (string) ($flash['type'] ?? 'info');
        $cls = $styles[$type] ?? $styles['info'];
        ?>
        <div data-toast role="status" class="flex items-center justify-between gap-3 px-4 py-3 rounded-[10px] border text-sm font-medium <?= $cls ?>">
            <span><?= e((string) ($flash['message'] ?? '')) ?></span>
            <button type="button" data-dismiss-toast aria-label="<?= e(copy_text('buttons.close')) ?>" class="p-1.5 rounded-[6px] opacity-75 hover:opacity-100">
                <?= td_icon('x', 'w-4 h-4') ?>
            </button>
        </div>
    <?php endforeach; ?>
</div>
