<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Mengelola Sistem 3-Tier Penjual (Perintis 6.5%, Juragan 5.5%, Sultan Lapak 4.5%).
 * Seluruh fitur tier dan potongan berjenjang dikontrol lewat feature flag Admin
 * (`feature_seller_tier_plan_enabled`, default '0' / NONAKTIF).
 */
final class SellerTierService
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
        return $this->settings->string('feature_seller_tier_plan_enabled', '0') === '1';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allPlans(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM seller_tier_plans ORDER BY sort_order ASC, id ASC');
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string, int>
     */
    public function planCounts(): array
    {
        $stmt = $this->pdo->query("
            SELECT COALESCE(NULLIF(seller_tier_override, ''), NULLIF(seller_tier_plan, ''), 'perintis') AS tier_code,
                   COUNT(*)::int AS cnt
            FROM users
            WHERE is_active = TRUE
            GROUP BY 1
        ");
        $out = [];
        foreach (($stmt->fetchAll() ?: []) as $row) {
            $out[(string) $row['tier_code']] = (int) $row['cnt'];
        }
        return $out;
    }

    /**
     * Resolusi tier & potongan fee penjual dalam basis poin (bps, 650 = 6.5%).
     * Saat fitur NONAKTIF, fallback 100% ke setting flat `fee_percent` * 100.
     *
     * @return array{enabled: bool, code: string, name: string, fee_bps: int, fee_percent_label: string, badge_style: string, is_override: bool}
     */
    public function resolveForSeller(int $sellerId): array
    {
        $flatPercent = max(0, $this->settings->int('fee_percent', 4));
        if (!$this->isEnabled()) {
            return [
                'enabled' => false,
                'code' => 'default',
                'name' => '',
                'fee_bps' => $flatPercent * 100,
                'fee_percent_label' => $flatPercent . '%',
                'badge_style' => 'slate',
                'is_override' => false,
            ];
        }

        $uStmt = $this->pdo->prepare('SELECT seller_tier_plan, seller_tier_override FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute(['id' => $sellerId]);
        $uRow = $uStmt->fetch() ?: [];

        $override = trim((string) ($uRow['seller_tier_override'] ?? ''));
        $effectiveCode = $override !== '' ? $override : trim((string) ($uRow['seller_tier_plan'] ?? 'perintis'));
        if ($effectiveCode === '') {
            $effectiveCode = 'perintis';
        }

        $plans = $this->allPlans();
        $selected = null;
        $fallback = null;
        foreach ($plans as $p) {
            if (empty($p['is_active'])) {
                continue;
            }
            if ($fallback === null) {
                $fallback = $p;
            }
            if ((string) $p['code'] === $effectiveCode) {
                $selected = $p;
                break;
            }
        }
        $plan = $selected ?? $fallback;

        if ($plan === null) {
            return [
                'enabled' => true,
                'code' => 'perintis',
                'name' => 'Perintis',
                'fee_bps' => 650,
                'fee_percent_label' => '6.5%',
                'badge_style' => 'slate',
                'is_override' => $override !== '',
            ];
        }

        $bps = max(0, (int) $plan['fee_bps']);
        return [
            'enabled' => true,
            'code' => (string) $plan['code'],
            'name' => (string) $plan['name'],
            'fee_bps' => $bps,
            'fee_percent_label' => self::formatBpsPercent($bps),
            'badge_style' => (string) ($plan['badge_style'] ?? 'slate'),
            'is_override' => $override !== '',
        ];
    }

    public static function formatBpsPercent(int $bps): string
    {
        $val = $bps / 100;
        $str = number_format($val, 2, '.', '');
        $str = rtrim(rtrim($str, '0'), '.');
        return $str . '%';
    }

    /**
     * Mengevaluasi ulang tier otomatis seorang penjual berdasarkan performa riil.
     */
    public function evaluateAndUpdateSeller(int $sellerId): string
    {
        $uStmt = $this->pdo->prepare('SELECT kyc_status FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute(['id' => $sellerId]);
        $kyc = (string) ($uStmt->fetchColumn() ?: 'none');
        $isKyc = $kyc === 'verified';

        $statsStmt = $this->pdo->prepare("
            SELECT
                COUNT(*) FILTER (WHERE status = 'dikonfirmasi')::int AS completed_sales,
                COUNT(*) FILTER (WHERE status IN ('dikonfirmasi', 'sengketa', 'refund'))::int AS finished_total,
                COUNT(*) FILTER (WHERE status IN ('sengketa', 'refund'))::int AS dispute_count
            FROM orders
            WHERE seller_id = :sid
        ");
        $statsStmt->execute(['sid' => $sellerId]);
        $st = $statsStmt->fetch() ?: [];
        $completed = (int) ($st['completed_sales'] ?? 0);
        $finishedTotal = (int) ($st['finished_total'] ?? 0);
        $disputeCnt = (int) ($st['dispute_count'] ?? 0);
        $disputeRate = $finishedTotal > 0 ? ($disputeCnt * 100.0 / $finishedTotal) : 0.0;

        $revStmt = $this->pdo->prepare('SELECT COALESCE(AVG(rating), 0)::numeric(4,2) FROM seller_reviews WHERE seller_id = :sid');
        $revStmt->execute(['sid' => $sellerId]);
        $avgRating = (float) ($revStmt->fetchColumn() ?: 0);

        $plans = $this->allPlans();
        $bestCode = 'perintis';
        foreach ($plans as $p) {
            if (empty($p['is_active'])) {
                continue;
            }
            if (!empty($p['require_kyc']) && !$isKyc) {
                continue;
            }
            if ($completed < (int) $p['min_sales']) {
                continue;
            }
            if ((float) $p['min_rating'] > 0 && $avgRating < (float) $p['min_rating']) {
                continue;
            }
            if ($disputeRate > (float) $p['max_dispute_rate']) {
                continue;
            }
            $bestCode = (string) $p['code'];
        }

        $upd = $this->pdo->prepare('UPDATE users SET seller_tier_plan = :code, updated_at = NOW() WHERE id = :id');
        $upd->execute(['code' => $bestCode, 'id' => $sellerId]);

        return $bestCode;
    }

    public function recalculateAllSellers(): int
    {
        $stmt = $this->pdo->query("SELECT id FROM users WHERE is_active = TRUE");
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $count = 0;
        foreach ($ids as $id) {
            $this->evaluateAndUpdateSeller((int) $id);
            $count++;
        }
        return $count;
    }

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string}
     */
    public function updatePlan(int $planId, array $post): array
    {
        $name = trim(mb_substr((string) ($post['name'] ?? ''), 0, 80));
        if (mb_strlen($name) < 2) {
            return ['ok' => false, 'error' => 'Nama tier minimal 2 karakter.'];
        }

        $desc = trim(mb_substr((string) ($post['description'] ?? ''), 0, 400));
        $feePctRaw = str_replace(',', '.', trim((string) ($post['fee_percent'] ?? '6.5')));
        $feePct = (float) $feePctRaw;
        if ($feePct < 0 || $feePct > 30) {
            return ['ok' => false, 'error' => 'Potongan fee harus antara 0% sampai 30%.'];
        }
        $feeBps = (int) round($feePct * 100);

        $minSales = max(0, (int) ($post['min_sales'] ?? 0));
        $minRating = max(0.0, min(5.0, (float) str_replace(',', '.', (string) ($post['min_rating'] ?? '0'))));
        $maxDispute = max(0.0, min(100.0, (float) str_replace(',', '.', (string) ($post['max_dispute_rate'] ?? '100'))));
        $requireKyc = !empty($post['require_kyc']);
        $isActive = !empty($post['is_active']);

        $stmt = $this->pdo->prepare('
            UPDATE seller_tier_plans
            SET name = :name,
                description = :description,
                fee_bps = :fee_bps,
                min_sales = :min_sales,
                min_rating = :min_rating,
                max_dispute_rate = :max_dispute_rate,
                require_kyc = :require_kyc,
                is_active = :is_active,
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            'id' => $planId,
            'name' => $name,
            'description' => $desc,
            'fee_bps' => $feeBps,
            'min_sales' => $minSales,
            'min_rating' => $minRating,
            'max_dispute_rate' => $maxDispute,
            'require_kyc' => $requireKyc ? 'true' : 'false',
            'is_active' => $isActive ? 'true' : 'false',
        ]);

        return ['ok' => true];
    }

    public function setManualOverride(int $userId, ?string $tierCode): void
    {
        $clean = $tierCode !== null ? trim($tierCode) : '';
        $val = $clean !== '' ? $clean : null;
        $stmt = $this->pdo->prepare('UPDATE users SET seller_tier_override = :val, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['val' => $val, 'id' => $userId]);
    }

    public static function storeSlugForUser(array $user): string
    {
        $slug = trim((string) ($user['store_slug'] ?? ''));
        if ($slug !== '') {
            return $slug;
        }
        $email = (string) ($user['email'] ?? '');
        $local = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', explode('@', $email)[0] ?? ''));
        if (strlen($local) >= 2) {
            return $local;
        }
        return 'toko-' . (int) ($user['id'] ?? 0);
    }
}

