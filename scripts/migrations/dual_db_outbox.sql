-- ============================================================================
-- Titip Dulu - Dual-Database Transactional Outbox Schema (Neon <-> Altare)
-- Jalankan SQL ini pada KEDUA database (Neon & Altare) menggunakan koneksi direct.
--
-- Ganti variabel berikut sesuai node tempat skrip dijalankan:
--   - Di Neon   : gunakan argumen trigger 'neon'
--   - Di Altare : gunakan argumen trigger 'altare'
-- ============================================================================

CREATE TABLE IF NOT EXISTS db_sync_outbox (
    seq_id      BIGSERIAL PRIMARY KEY,
    source_node VARCHAR(20) NOT NULL,
    table_name  VARCHAR(128) NOT NULL,
    op          CHAR(1) NOT NULL CHECK (op IN ('I', 'U', 'D')),
    pk_json     JSONB NOT NULL,
    row_json    JSONB NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    synced_at   TIMESTAMPTZ NULL
);

CREATE INDEX IF NOT EXISTS idx_db_sync_outbox_unsynced
    ON db_sync_outbox (seq_id)
    WHERE synced_at IS NULL;

CREATE INDEX IF NOT EXISTS idx_db_sync_outbox_table_created
    ON db_sync_outbox (table_name, created_at);

CREATE TABLE IF NOT EXISTS db_sync_state (
    peer_node            VARCHAR(20) PRIMARY KEY,
    last_synced_seq_id   BIGINT NOT NULL DEFAULT 0,
    last_sync_at         TIMESTAMPTZ NULL,
    last_checksum_at     TIMESTAMPTZ NULL,
    last_checksum_status VARCHAR(20) NOT NULL DEFAULT 'unknown'
);

CREATE TABLE IF NOT EXISTS db_sync_conflicts (
    id              BIGSERIAL PRIMARY KEY,
    source_node     VARCHAR(20) NOT NULL,
    target_node     VARCHAR(20) NOT NULL,
    table_name      VARCHAR(128) NOT NULL,
    pk_json         JSONB NOT NULL,
    source_row_json JSONB NULL,
    target_row_json JSONB NULL,
    resolution      VARCHAR(32) NOT NULL DEFAULT 'pending',
    note            TEXT NULL,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- Trigger generik capture perubahan dalam transaksi yang sama (atomic outbox).
-- Melewati pencatatan bila transaksi sedang melakukan replay (td.sync_replay='1')
-- sehingga tidak terjadi loop replikasi Neon <-> Altare.
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_td_capture_outbox()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_replay TEXT;
    v_node   TEXT;
    v_op     CHAR(1);
    v_row    JSONB;
    v_pk     JSONB := '{}'::jsonb;
    v_col    TEXT;
BEGIN
    v_replay := COALESCE(current_setting('td.sync_replay', true), '0');
    IF v_replay = '1' THEN
        RETURN COALESCE(NEW, OLD);
    END IF;

    v_node := COALESCE(
        NULLIF(current_setting('td.node_name', true), ''),
        NULLIF(TG_ARGV[0], ''),
        'unknown'
    );

    IF TG_OP = 'INSERT' THEN
        v_op := 'I';
        v_row := to_jsonb(NEW);
    ELSIF TG_OP = 'UPDATE' THEN
        v_op := 'U';
        v_row := to_jsonb(NEW);
    ELSIF TG_OP = 'DELETE' THEN
        v_op := 'D';
        v_row := to_jsonb(OLD);
    ELSE
        RETURN COALESCE(NEW, OLD);
    END IF;

    FOR v_col IN
        SELECT a.attname
        FROM pg_index i
        JOIN pg_attribute a
          ON a.attrelid = i.indrelid
         AND a.attnum = ANY(i.indkey)
        WHERE i.indrelid = TG_RELID
          AND i.indisprimary
        ORDER BY a.attnum
    LOOP
        v_pk := v_pk || jsonb_build_object(v_col, v_row -> v_col);
    END LOOP;

    -- Jika tabel tidak punya primary key, jangan catat ke outbox
    IF v_pk = '{}'::jsonb THEN
        RETURN COALESCE(NEW, OLD);
    END IF;

    INSERT INTO db_sync_outbox (source_node, table_name, op, pk_json, row_json)
    VALUES (
        v_node,
        TG_TABLE_NAME,
        v_op,
        v_pk,
        CASE WHEN v_op = 'D' THEN NULL ELSE v_row END
    );

    RETURN COALESCE(NEW, OLD);
END;
$$;

-- ============================================================================
-- Pasang trigger ke seluruh tabel bisnis di schema public.
-- Ganti 'neon' menjadi 'altare' saat dijalankan pada database Altare!
-- Tabel db_sync_* dan rate_limits (data throttle sementara) dikecualikan.
-- ============================================================================
DO $$
DECLARE
    v_node TEXT := 'neon'; -- <-- UBAH menjadi 'altare' saat menjalankan di Altare
    r RECORD;
    v_trig TEXT;
BEGIN
    FOR r IN
        SELECT tablename
        FROM pg_tables
        WHERE schemaname = 'public'
          AND tablename NOT LIKE 'db_sync_%'
          AND tablename <> 'rate_limits'
        ORDER BY tablename
    LOOP
        v_trig := 'trg_td_outbox_' || r.tablename;
        EXECUTE format('DROP TRIGGER IF EXISTS %I ON public.%I', v_trig, r.tablename);
        EXECUTE format(
            'CREATE TRIGGER %I AFTER INSERT OR UPDATE OR DELETE ON public.%I ' ||
            'FOR EACH ROW EXECUTE FUNCTION fn_td_capture_outbox(%L)',
            v_trig,
            r.tablename,
            v_node
        );
    END LOOP;
END;
$$;

-- ============================================================================
-- TEMPLATE ODD/EVEN SEQUENCE (Pencegah Bentrok ID Saat Failover)
-- JANGAN jalankan sebelum memverifikasi MAX(id) dan melakukan initial clone!
--
-- Prinsip:
--   - Di Neon   : semua sequence BIGINT/INT menggunakan INCREMENT BY 2, start GANJIL
--   - Di Altare : semua sequence BIGINT/INT menggunakan INCREMENT BY 2, start GENAP
--
-- Contoh untuk dijalankan SETELAH initial clone Neon -> Altare selesai:
--
--   DO $$
--   DECLARE
--       v_parity INT := 1; -- 1 untuk Neon (ganjil), 0 untuk Altare (genap)
--       r RECORD;
--       v_last BIGINT;
--       v_next BIGINT;
--   BEGIN
--       FOR r IN
--           SELECT schemaname, sequencename
--           FROM pg_sequences
--           WHERE schemaname = 'public'
--             AND sequencename NOT LIKE 'db_sync_%'
--       LOOP
--           EXECUTE format('SELECT last_value FROM %I.%I', r.schemaname, r.sequencename) INTO v_last;
--           v_next := GREATEST(COALESCE(v_last, 0) + 1, 1);
--           IF (v_next % 2) <> v_parity THEN
--               v_next := v_next + 1;
--           END IF;
--           EXECUTE format('ALTER SEQUENCE %I.%I INCREMENT BY 2 RESTART WITH %s', r.schemaname, r.sequencename, v_next);
--       END LOOP;
--   END;
--   $$;
--
-- Catatan ledger_entries:
--   Tabel ledger_entries bersifat append-only (UPDATE/DELETE ditolak trigger).
--   Worker scripts/sync_db.php otomatis menerapkan INSERT ... ON CONFLICT DO NOTHING
--   untuk ledger_entries dan mencatat peringatan ke db_sync_conflicts jika ada U/D.
-- ============================================================================
