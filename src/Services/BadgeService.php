<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Mengelola Sistem Badge Penjual & Pembeli (Masa Gabung 1-5+ Tahun, Member Baru,
 * Pencapaian Otomatis, dan Badge Manual Admin).
 * Seluruh badge dikontrol lewat master flag (`feature_user_badges_enabled`, default '0' / NONAKTIF)
 * dan switch aktif/nonaktif per badge di Admin Dashboard.
 */
final class BadgeService
{
    private PDO $pdo;
    private SettingService $settings;

    public function __construct(?PDO $pdo = null, ?SettingService $settings = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->settings = $settings ?? new SettingService();
    }

    public function isEnabled(): bool
    {
        return $this->settings->string('feature_user_badges_enabled', '0') === '1';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allBadges(): array
    {
        $stmt = $this->pdo->query('
            SELECT b.*,
                   (SELECT COUNT(*)::int FROM user_badges ub WHERE ub.badge_id = b.id) AS manual_holders
            FROM badges b
            ORDER BY b.sort_order ASC, b.id ASC
        ');
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * Menghitung daftar badge yang tampil untuk seorang pengguna pada konteks tertentu.
     * Konteks: 'all' | 'seller' | 'buyer'.
     *
     * @return list<array{code: string, name: string, description: string, style_variant: string, category: string, audience: string}>
     */
    public function forUser(int $userId, string $context = 'all'): array
    {
        if (!$this->isEnabled() || $userId <= 0) {
            return [];
        }

        $uStmt = $this->pdo->prepare('SELECT id, created_at FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute(['id' => $userId]);
        $user = $uStmt->fetch();
        if (!is_array($user)) {
            return [];
        }

        $bStmt = $this->pdo->query('SELECT * FROM badges WHERE is_active = TRUE ORDER BY sort_order ASC, id ASC');
        $activeBadges = $bStmt->fetchAll() ?: [];
        if ($activeBadges === []) {
            return [];
        }

        $createdTs = strtotime((string) ($user['created_at'] ?? 'now')) ?: time();
        $ageDays = max(0, (int) floor((time() - $createdTs) / 86400));
        $ageYears = (int) floor($ageDays / 365);

        $sellerStats = null;
        $buyerStats = null;
        if ($context === 'all' || $context === 'seller') {
            $sStmt = $this->pdo->prepare("
                SELECT
                    COUNT(*) FILTER (WHERE status = 'dikonfirmasi')::int AS completed_sales,
                    COUNT(*) FILTER (WHERE status = 'refund')::int AS lost_disputes,
                    COALESCE(AVG(EXTRACT(EPOCH FROM (delivered_at - paid_at)) / 60.0) FILTER (WHERE status = 'dikonfirmasi' AND delivered_at IS NOT NULL AND paid_at IS NOT NULL), 9999)::float AS avg_deliver_mins
                FROM orders
                WHERE seller_id = :uid
            ");
            $sStmt->execute(['uid' => $userId]);
            $sellerStats = $sStmt->fetch() ?: [];

            $rStmt = $this->pdo->prepare('SELECT COUNT(*)::int AS cnt, COALESCE(AVG(rating), 0)::float AS avg_r FROM seller_reviews WHERE seller_id = :uid');
            $rStmt->execute(['uid' => $userId]);
            $rRow = $rStmt->fetch() ?: [];
            $sellerStats['review_count'] = (int) ($rRow['cnt'] ?? 0);
            $sellerStats['avg_rating'] = (float) ($rRow['avg_r'] ?? 0);
        }

        if ($context === 'all' || $context === 'buyer') {
            $byStmt = $this->pdo->prepare("
                SELECT
                    COUNT(*) FILTER (WHERE status = 'dikonfirmasi')::int AS completed_buys,
                    COALESCE(SUM(item_amount) FILTER (WHERE status = 'dikonfirmasi'), 0)::bigint AS total_spend,
                    COALESCE(AVG(EXTRACT(EPOCH FROM (completed_at - delivered_at)) / 60.0) FILTER (WHERE status = 'dikonfirmasi' AND completed_at IS NOT NULL AND delivered_at IS NOT NULL), 9999)::float AS avg_confirm_mins
                FROM orders
                WHERE buyer_id = :uid
            ");
            $byStmt->execute(['uid' => $userId]);
            $buyerStats = $byStmt->fetch() ?: [];

            $brStmt = $this->pdo->prepare('SELECT COUNT(*)::int FROM seller_reviews WHERE buyer_id = :uid');
            $brStmt->execute(['uid' => $userId]);
            $buyerStats['review_given'] = (int) ($brStmt->fetchColumn() ?: 0);
        }

        $mStmt = $this->pdo->prepare('SELECT badge_id FROM user_badges WHERE user_id = :uid');
        $mStmt->execute(['uid' => $userId]);
        $manualBadgeIds = array_map('intval', $mStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $bestTenure = null;
        $bestTenurePriority = -1;
        $earned = [];

        foreach ($activeBadges as $b) {
            $aud = (string) ($b['audience'] ?? 'all');
            if ($context !== 'all' && $aud !== 'all' && $aud !== $context) {
                continue;
            }

            $ruleType = (string) ($b['rule_type'] ?? 'manual');
            $threshold = (int) ($b['rule_threshold'] ?? 0);
            $qualifies = false;

            if ($ruleType === 'manual') {
                $qualifies = in_array((int) $b['id'], $manualBadgeIds, true);
            } elseif ($ruleType === 'account_age_lt_days') {
                $qualifies = $ageDays < $threshold;
            } elseif ($ruleType === 'account_age_years') {
                $qualifies = $ageYears >= $threshold;
            } elseif ($ruleType === 'seller_fast_minutes' && is_array($sellerStats)) {
                $qualifies = ((int) ($sellerStats['completed_sales'] ?? 0)) >= 5
                    && ((float) ($sellerStats['avg_deliver_mins'] ?? 9999)) <= (float) $threshold;
            } elseif ($ruleType === 'seller_zero_dispute_sales' && is_array($sellerStats)) {
                $qualifies = ((int) ($sellerStats['completed_sales'] ?? 0)) >= $threshold
                    && ((int) ($sellerStats['lost_disputes'] ?? 0)) === 0;
            } elseif ($ruleType === 'seller_top_rating_reviews' && is_array($sellerStats)) {
                $qualifies = ((int) ($sellerStats['review_count'] ?? 0)) >= $threshold
                    && ((float) ($sellerStats['avg_rating'] ?? 0)) >= 4.9;
            } elseif ($ruleType === 'buyer_fast_confirm_minutes' && is_array($buyerStats)) {
                $qualifies = ((int) ($buyerStats['completed_buys'] ?? 0)) >= 5
                    && ((float) ($buyerStats['avg_confirm_mins'] ?? 9999)) <= (float) $threshold;
            } elseif ($ruleType === 'buyer_completed_orders' && is_array($buyerStats)) {
                $qualifies = ((int) ($buyerStats['completed_buys'] ?? 0)) >= $threshold;
            } elseif ($ruleType === 'buyer_total_spend' && is_array($buyerStats)) {
                $qualifies = ((int) ($buyerStats['total_spend'] ?? 0)) >= $threshold;
            } elseif ($ruleType === 'buyer_review_count' && is_array($buyerStats)) {
                $qualifies = ((int) ($buyerStats['review_given'] ?? 0)) >= $threshold;
            }

            if (!$qualifies) {
                continue;
            }

            $item = [
                'code' => (string) $b['code'],
                'name' => (string) $b['name'],
                'description' => (string) $b['description'],
                'style_variant' => (string) ($b['style_variant'] ?? 'emerald'),
                'category' => (string) ($b['category'] ?? 'achievement'),
                'audience' => $aud,
            ];

            if (($b['category'] ?? '') === 'tenure') {
                $prio = $ruleType === 'account_age_years' ? (10 + $threshold) : 1;
                if ($prio > $bestTenurePriority) {
                    $bestTenurePriority = $prio;
                    $bestTenure = $item;
                }
            } else {
                $earned[] = $item;
            }
        }

        if ($bestTenure !== null) {
            array_unshift($earned, $bestTenure);
        }

        return $earned;
    }

    public function toggleBadge(int $badgeId): bool
    {
        $stmt = $this->pdo->prepare('UPDATE badges SET is_active = NOT is_active, updated_at = NOW() WHERE id = :id RETURNING is_active');
        $stmt->execute(['id' => $badgeId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function assignManualBadge(int $userId, int $badgeId, int $adminId): array
    {
        if ($userId <= 0 || $badgeId <= 0) {
            return ['ok' => false, 'error' => 'Pengguna dan badge wajib dipilih.'];
        }

        $stmt = $this->pdo->prepare('
            INSERT INTO user_badges (user_id, badge_id, awarded_by, awarded_at)
            VALUES (:uid, :bid, :aid, NOW())
            ON CONFLICT (user_id, badge_id) DO NOTHING
        ');
        $stmt->execute(['uid' => $userId, 'bid' => $badgeId, 'aid' => $adminId]);
        return ['ok' => true];
    }

    public function revokeManualBadge(int $userId, int $badgeId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM user_badges WHERE user_id = :uid AND badge_id = :bid');
        $stmt->execute(['uid' => $userId, 'bid' => $badgeId]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listManualAwards(): array
    {
        $stmt = $this->pdo->query('
            SELECT ub.user_id, ub.badge_id, ub.awarded_at,
                   u.name AS user_name, u.email AS user_email, u.store_slug,
                   b.name AS badge_name, b.code AS badge_code, b.style_variant
            FROM user_badges ub
            JOIN users u ON u.id = ub.user_id
            JOIN badges b ON b.id = ub.badge_id
            ORDER BY ub.awarded_at DESC
            LIMIT 50
        ');
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }
}
