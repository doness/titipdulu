<?php
declare(strict_types=1);
/** @var string $id */
/** @var string $title */
/** @var string $body */
/** @var string $action */
?>
<div id="<?= e($id) ?>" data-modal aria-hidden="true" role="dialog" aria-modal="true" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#14213D]/50">
    <div class="td-card w-full max-w-md p-6 space-y-4 shadow-modal">
        <h3 class="text-lg font-bold text-[#14213D]"><?= e($title) ?></h3>
        <p class="text-sm text-[#5B6578]"><?= e($body) ?></p>
        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" data-modal-close class="td-btn td-btn-secondary">
                <?= e(copy_text('buttons.cancel')) ?>
            </button>
            <form action="<?= e($action) ?>" method="post">
                <?= App\Core\Csrf::field() ?>
                <button type="submit" class="td-btn td-btn-primary">
                    <?= e(copy_text('buttons.confirm')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
