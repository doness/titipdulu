<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Penampung (buffer) counter trafik tinggi di Valkey agar halaman publik tidak
 * menjalankan query UPDATE PostgreSQL per view (hemat compute, WAL, dan db_sync_outbox).
 *
 * Seluruh counter di-flush secara batch oleh scripts/cron.php.
 */
final class StatBuffer
{
    private const SET_LISTING_VIEWS = 'td:cnt:listing_view:ids';
    private const KEY_LISTING_VIEW_PREFIX = 'td:cnt:listing_view:';

    private const SET_BANNER_IMPS = 'td:cnt:banner_imp:ids';
    private const KEY_BANNER_IMP_PREFIX = 'td:cnt:banner_imp:';

    private const SET_AD_IMPS = 'td:cnt:ad_imp:ids';
    private const KEY_AD_IMP_PREFIX = 'td:cnt:ad_imp:';

    private const SET_AD_CLICKS = 'td:cnt:ad_click:ids';
    private const KEY_AD_CLICK_PREFIX = 'td:cnt:ad_click:';

    public const KEY_DB_DIRTY = 'td:db:dirty';
    public const KEY_CRON_NEXT_DUE = 'td:cron:next_due_at';

    public static function recordListingView(int $listingId): bool
    {
        if ($listingId <= 0 || Cache::isBotUserAgent()) {
            return false;
        }
        return self::increment(self::SET_LISTING_VIEWS, self::KEY_LISTING_VIEW_PREFIX, $listingId);
    }

    /**
     * @param list<int> $bannerIds
     */
    public static function recordBannerImpressions(array $bannerIds): void
    {
        if (Cache::isBotUserAgent()) {
            return;
        }
        foreach (array_unique(array_filter(array_map('intval', $bannerIds), static fn(int $v): bool => $v > 0)) as $id) {
            self::increment(self::SET_BANNER_IMPS, self::KEY_BANNER_IMP_PREFIX, $id);
        }
    }

    /**
     * @param list<int> $listingIds
     */
    public static function recordAdImpressions(array $listingIds): void
    {
        if (Cache::isBotUserAgent()) {
            return;
        }
        foreach (array_unique(array_filter(array_map('intval', $listingIds), static fn(int $v): bool => $v > 0)) as $id) {
            self::increment(self::SET_AD_IMPS, self::KEY_AD_IMP_PREFIX, $id);
        }
    }

    public static function recordAdClick(int $listingId): void
    {
        if ($listingId <= 0 || Cache::isBotUserAgent()) {
            return;
        }
        self::increment(self::SET_AD_CLICKS, self::KEY_AD_CLICK_PREFIX, $listingId);
    }

    /**
     * Menandai bahwa terdapat perubahan DB sehingga sync_db.php & cron perlu berjalan.
     */
    public static function markDbDirty(): void
    {
        $vk = ValkeyClient::instance();
        if ($vk->isAvailable()) {
            $vk->set(self::KEY_DB_DIRTY, '1', 86400);
        }
    }

    public static function hasPendingCounters(): bool
    {
        $vk = ValkeyClient::instance();
        if (!$vk->isAvailable()) {
            return false;
        }
        foreach ([self::SET_LISTING_VIEWS, self::SET_BANNER_IMPS, self::SET_AD_IMPS, self::SET_AD_CLICKS] as $setKey) {
            $raw = $vk->get(self::KEY_DB_DIRTY);
            if ($raw === '1') {
                return true;
            }
            $idCheck = $vk->ttl($setKey);
            if (is_int($idCheck) && $idCheck !== -2) {
                return true;
            }
        }
        return false;
    }

    /**
     * Flush seluruh delta counter Valkey ke PostgreSQL dalam batch query (maks 1 query per tabel).
     *
     * @return array{listing_views: int, banner_imps: int, ad_imps: int, ad_clicks: int}
     */
    public static function flushAll(?PDO $pdo = null): array
    {
        $result = [
            'listing_views' => 0,
            'banner_imps' => 0,
            'ad_imps' => 0,
            'ad_clicks' => 0,
        ];

        $vk = ValkeyClient::instance();
        if (!$vk->isAvailable()) {
            return $result;
        }

        $listingViews = self::drainDeltas($vk, self::SET_LISTING_VIEWS, self::KEY_LISTING_VIEW_PREFIX);
        $bannerImps = self::drainDeltas($vk, self::SET_BANNER_IMPS, self::KEY_BANNER_IMP_PREFIX);
        $adImps = self::drainDeltas($vk, self::SET_AD_IMPS, self::KEY_AD_IMP_PREFIX);
        $adClicks = self::drainDeltas($vk, self::SET_AD_CLICKS, self::KEY_AD_CLICK_PREFIX);

        if ($listingViews === [] && $bannerImps === [] && $adImps === [] && $adClicks === []) {
            return $result;
        }

        $db = $pdo ?? Database::connection();

        if ($listingViews !== []) {
            self::batchAdd($db, 'listings', 'id', 'view_count', $listingViews);
            $result['listing_views'] = array_sum($listingViews);
        }
        if ($bannerImps !== []) {
            self::batchAdd($db, 'hero_banners', 'id', 'impressions_count', $bannerImps);
            $result['banner_imps'] = array_sum($bannerImps);
        }
        if ($adImps !== []) {
            self::batchAdd($db, 'ad_campaigns', 'listing_id', 'impressions_count', $adImps, "AND t.status = 'active' AND t.ends_at > NOW()");
            $result['ad_imps'] = array_sum($adImps);
        }
        if ($adClicks !== []) {
            self::batchAdd($db, 'ad_campaigns', 'listing_id', 'clicks_count', $adClicks, "AND t.status = 'active' AND t.ends_at > NOW()");
            $result['ad_clicks'] = array_sum($adClicks);
        }

        return $result;
    }

    private static function increment(string $setKey, string $prefix, int $id): bool
    {
        $vk = ValkeyClient::instance();
        if (!$vk->isAvailable()) {
            return false;
        }
        $count = $vk->incr($prefix . $id, 86400 * 7);
        if ($count === null) {
            return false;
        }
        $vk->sAdd($setKey, (string) $id);
        return true;
    }

    /**
     * @return array<int, int> [id => delta]
     */
    private static function drainDeltas(ValkeyClient $vk, string $setKey, string $prefix): array
    {
        $deltas = [];
        $ids = $vk->sPopMany($setKey, 500);
        foreach ($ids as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0) {
                continue;
            }
            $key = $prefix . $id;
            $rawVal = $vk->get($key);
            $delta = is_string($rawVal) ? (int) $rawVal : 0;
            if ($delta > 0) {
                $vk->decrBy($key, $delta);
                $deltas[$id] = ($deltas[$id] ?? 0) + $delta;
            }
        }
        return $deltas;
    }

    /**
     * @param array<int, int> $deltas
     */
    private static function batchAdd(
        PDO $pdo,
        string $table,
        string $matchColumn,
        string $counterColumn,
        array $deltas,
        string $extraWhere = ''
    ): void {
        $values = [];
        $params = [];
        $idx = 0;
        foreach ($deltas as $id => $delta) {
            if ($delta <= 0) {
                continue;
            }
            $pId = 'id_' . $idx;
            $pVal = 'val_' . $idx;
            $values[] = "(CAST(:{$pId} AS bigint), CAST(:{$pVal} AS bigint))";
            $params[$pId] = $id;
            $params[$pVal] = $delta;
            $idx++;
        }
        if ($values === []) {
            return;
        }
        $sql = sprintf(
            'UPDATE "%s" AS t SET "%s" = COALESCE(t."%s", 0) + v.delta FROM (VALUES %s) AS v(ref_id, delta) WHERE t."%s" = v.ref_id %s',
            $table,
            $counterColumn,
            $counterColumn,
            implode(', ', $values),
            $matchColumn,
            $extraWhere
        );
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
}
