<?php
declare(strict_types=1);

/**
 * Partial reusable untuk merender Badge Tier Penjual (3-Tier) dan Badge Pencapaian/Masa Gabung
 * dengan kontras optimal di Light Mode maupun Dark Mode.
 */

$tierInfo = is_array($tierInfo ?? null) ? $tierInfo : null;
$userBadges = is_array($userBadges ?? null) ? $userBadges : [];
$maxBadges = isset($maxBadges) ? max(1, (int) $maxBadges) : 6;

$hasTier = $tierInfo !== null && !empty($tierInfo['enabled']) && !empty($tierInfo['name']);
if (!$hasTier && $userBadges === []) {
    return;
}

$allowedVariants = ['sky', 'emerald', 'teal', 'blue', 'violet', 'indigo', 'amber', 'gold_special', 'slate'];
?>
<div class="flex flex-wrap items-center gap-1.5">
    <?php if ($hasTier): ?>
        <?php
        $tStyleKey = (string) ($tierInfo['badge_style'] ?? 'slate');
        if (!in_array($tStyleKey, ['slate', 'amber', 'indigo'], true)) {
            $tStyleKey = 'slate';
        }
        ?>
        <span
            class="td-ubadge td-ubadge-tier-<?= e($tStyleKey) ?>"
            title="Tier Penjual <?= e((string) $tierInfo['name']) ?> (Komisi <?= e((string) ($tierInfo['fee_percent_label'] ?? '')) ?>)"
        >
            <?= td_icon('star-filled', 'w-3 h-3 shrink-0') ?>
            <span><?= e((string) $tierInfo['name']) ?></span>
        </span>
    <?php endif; ?>

    <?php foreach (array_slice($userBadges, 0, $maxBadges) as $b): ?>
        <?php
        $vKey = (string) ($b['style_variant'] ?? 'emerald');
        if (!in_array($vKey, $allowedVariants, true)) {
            $vKey = 'emerald';
        }
        ?>
        <span
            class="td-ubadge td-ubadge-<?= e($vKey) ?>"
            title="<?= e((string) ($b['description'] ?? $b['name'])) ?>"
        >
            <?php if ($vKey === 'gold_special'): ?>
                <?= td_icon('star-filled', 'w-3 h-3 shrink-0') ?>
            <?php elseif (($b['category'] ?? '') === 'tenure'): ?>
                <?= td_icon('shield', 'w-3 h-3 shrink-0') ?>
            <?php else: ?>
                <?= td_icon('check-circle', 'w-3 h-3 shrink-0') ?>
            <?php endif; ?>
            <span><?= e((string) $b['name']) ?></span>
        </span>
    <?php endforeach; ?>
</div>
