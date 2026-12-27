-- ============================================================================
-- Titip Dulu - Index Optimasi Hemat CPU/IO (Neon & Altare PostgreSQL)
-- Aman dijalankan berulang kali (IF NOT EXISTS).
-- ============================================================================

CREATE INDEX IF NOT EXISTS idx_listings_active_game_updated
    ON listings (game_id, updated_at DESC)
    WHERE status = 'active' AND stock > 0;

CREATE INDEX IF NOT EXISTS idx_listings_active_updated
    ON listings (updated_at DESC)
    WHERE status = 'active' AND stock > 0;

CREATE INDEX IF NOT EXISTS idx_listing_images_cover
    ON listing_images (listing_id, sort_order ASC, id ASC);

CREATE INDEX IF NOT EXISTS idx_orders_buyer_status
    ON orders (buyer_id, status);

CREATE INDEX IF NOT EXISTS idx_orders_seller_status
    ON orders (seller_id, status);

CREATE INDEX IF NOT EXISTS idx_ad_campaigns_active_lookup
    ON ad_campaigns (listing_id, ends_at DESC)
    WHERE status = 'active';

CREATE INDEX IF NOT EXISTS idx_hero_banners_active_sort
    ON hero_banners (sort_order ASC, id ASC)
    WHERE is_active = TRUE;
