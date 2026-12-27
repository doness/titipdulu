<?php

declare(strict_types=1);

/**
 * Worker sinkronisasi dual-database PostgreSQL (Neon <-> Altare) berbasis transactional outbox.
 *
 * Fitur:
 * - File lock anti-overlap agar tidak berjalan paralel
 * - Probe kesehatan kedua node & pembaruan circuit breaker
 * - Replay batch idempotent dengan SET LOCAL td.sync_replay = '1' (anti loop & aman PgBouncer)
 * - Proteksi append-only khusus tabel ledger_entries (INSERT ... ON CONFLICT DO NOTHING)
 * - Checksum ringan (COUNT + MAX(id)) untuk tabel bisnis kritis
 * - Switchback terkendali (default manual, opsional otomatis via DATABASE_AUTO_SWITCHBACK=1)
 *
 * Penggunaan:
 *   php scripts/sync_db.php
 *   php scripts/sync_db.php --dry-run
 *   php scripts/sync_db.php --checksum-only
 *   php scripts/sync_db.php --switch-to=neon
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;
use App\Core\DbHealthStore;
use App\Core\Env;
use App\Core\Logger;

/** @var list<string> */
const SYNC_CORE_TABLES = [
    'users',
    'listings',
    'orders',
    'payments',
    'wallets',
    'ledger_entries',
    'withdrawals',
];

const SYNC_BATCH_SIZE = 200;
const SYNC_SWITCHBACK_HYSTERESIS_SECONDS = 600; // 10 menit stabil sebelum auto-switchback

$args = $argv ?? [];
$dryRun = in_array('--dry-run', $args, true);
$checksumOnly = in_array('--checksum-only', $args, true);
$shouldPrune = in_array('--prune', $args, true);
$switchTo = null;
foreach ($args as $arg) {
    if (str_starts_with($arg, '--switch-to=')) {
        $candidate = strtolower(trim(substr($arg, strlen('--switch-to='))));
        if (in_array($candidate, Database::KNOWN_NODES, true)) {
            $switchTo = $candidate;
        }
    }
}

$lockDir = BASE_PATH . '/storage/cache';
if (!is_dir($lockDir)) {
    @mkdir($lockDir, 0750, true);
}
$lockFp = @fopen($lockDir . '/sync_db.lock', 'c');
if (!is_resource($lockFp) || !@flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s P') . "] SYNC SKIP: Proses sync lain sedang berjalan.\n";
    exit(0);
}

try {
    $probes = [];
    foreach (Database::KNOWN_NODES as $node) {
        $probes[$node] = Database::probeNode($node, true);
    }

    $healthyNodes = array_values(array_filter(
        Database::KNOWN_NODES,
        static fn(string $n): bool => !empty($probes[$n]['ok'])
    ));

    if ($healthyNodes === []) {
        foreach (Database::KNOWN_NODES as $node) {
            if (!empty($probes[$node]['configured'])) {
                DbHealthStore::markFailure($node, (string) ($probes[$node]['reason'] ?? 'connection'), (string) ($probes[$node]['error'] ?? 'Probe failed'));
            }
        }
        echo '[' . date('Y-m-d H:i:s P') . "] SYNC ABORT: Kedua node database tidak tersedia.\n";
        exit(2);
    }

    if (count($healthyNodes) === 1) {
        $alive = $healthyNodes[0];
        $dead = $alive === Database::NODE_NEON ? Database::NODE_ALTARE : Database::NODE_NEON;
        DbHealthStore::markHealthy($alive);
        DbHealthStore::setActivePrimary($alive);
        if (!empty($probes[$dead]['configured'])) {
            DbHealthStore::markFailure($dead, (string) ($probes[$dead]['reason'] ?? 'connection'), (string) ($probes[$dead]['error'] ?? 'Probe failed'));
        }
        echo sprintf(
            "[%s] SYNC DEGRADED: hanya %s sehat; %s down (%s). Trafik diarahkan ke %s.\n",
            date('Y-m-d H:i:s P'),
            $alive,
            $dead,
            (string) ($probes[$dead]['reason'] ?? 'offline'),
            $alive
        );
        exit(0);
    }

    // Kedua node merespons SELECT 1
    $sourceNode = DbHealthStore::getActivePrimary();
    $targetNode = $sourceNode === Database::NODE_NEON ? Database::NODE_ALTARE : Database::NODE_NEON;

    $sourcePdo = Database::connectionForNode($sourceNode, true);
    $targetPdo = Database::connectionForNode($targetNode, true);

    $sourceHasOutbox = tableExists($sourcePdo, 'db_sync_outbox');
    $targetHasOutbox = tableExists($targetPdo, 'db_sync_outbox');

    if (!$sourceHasOutbox || !$targetHasOutbox) {
        echo sprintf(
            "[%s] SYNC SKIP: Tabel db_sync_outbox belum lengkap (source=%s:%s, target=%s:%s). Jalankan scripts/migrations/dual_db_outbox.sql.\n",
            date('Y-m-d H:i:s P'),
            $sourceNode,
            $sourceHasOutbox ? 'ok' : 'missing',
            $targetNode,
            $targetHasOutbox ? 'ok' : 'missing'
        );
        if ($checksumOnly) {
            $checksumResult = compareChecksums($sourcePdo, $targetPdo);
            printChecksums($sourceNode, $targetNode, $checksumResult);
        }
        exit(0);
    }

    if ($checksumOnly) {
        $checksumResult = compareChecksums($sourcePdo, $targetPdo);
        printChecksums($sourceNode, $targetNode, $checksumResult);
        exit($checksumResult['all_match'] ? 0 : 1);
    }

    $stateBefore = DbHealthStore::getState();
    $targetWasNotHealthy = ($stateBefore['nodes'][$targetNode]['status'] ?? DbHealthStore::STATUS_HEALTHY) !== DbHealthStore::STATUS_HEALTHY;
    if ($targetWasNotHealthy && !$dryRun) {
        DbHealthStore::markRecovering($targetNode);
    }

    $syncedCount = 0;
    $conflictCount = 0;

    // 1. Replay source -> target
    [$s1, $c1] = replayOutbox($sourcePdo, $targetPdo, $sourceNode, $targetNode, $dryRun);
    $syncedCount += $s1;
    $conflictCount += $c1;

    // 2. Jika target punya sisa event unsynced sebelum outage, tarik juga ke source (rekonsiliasi)
    [$s2, $c2] = replayOutbox($targetPdo, $sourcePdo, $targetNode, $sourceNode, $dryRun);
    $syncedCount += $s2;
    $conflictCount += $c2;

    // 3. Checksum tabel bisnis kritis
    $checksumResult = compareChecksums($sourcePdo, $targetPdo);
    printChecksums($sourceNode, $targetNode, $checksumResult);

    if (!$dryRun) {
        $updState = $targetPdo->prepare('
            INSERT INTO db_sync_state (peer_node, last_checksum_at, last_checksum_status)
            VALUES (:peer, NOW(), :status)
            ON CONFLICT (peer_node) DO UPDATE SET
                last_checksum_at = NOW(),
                last_checksum_status = EXCLUDED.last_checksum_status
        ');
        $updState->execute([
            'peer' => $sourceNode,
            'status' => $checksumResult['all_match'] ? 'ok' : 'mismatch',
        ]);

        if ($checksumResult['all_match']) {
            DbHealthStore::markHealthy($sourceNode);
            DbHealthStore::markHealthy($targetNode);
        } else {
            Logger::warning('Dual-DB checksum mismatch detected', [
                'source' => $sourceNode,
                'target' => $targetNode,
                'tables' => $checksumResult['tables'],
            ]);
        }

        // Pruning outbox yang sudah tersinkron > 3 hari agar storage Neon & Altare tidak membengkak
        if ($shouldPrune) {
            $prunedSrc = (int) $sourcePdo->exec("DELETE FROM db_sync_outbox WHERE synced_at IS NOT NULL AND synced_at < NOW() - INTERVAL '3 days'");
            $prunedTgt = (int) $targetPdo->exec("DELETE FROM db_sync_outbox WHERE synced_at IS NOT NULL AND synced_at < NOW() - INTERVAL '3 days'");
            echo "[OK] Prune db_sync_outbox: {$sourceNode}={$prunedSrc}, {$targetNode}={$prunedTgt} baris.\n";
        }

        // Switch manual jika diminta lewat CLI
        if ($switchTo !== null && $switchTo !== $sourceNode) {
            if ($checksumResult['all_match']) {
                DbHealthStore::setActivePrimary($switchTo);
                echo "[OK] active_primary dipindahkan ke {$switchTo}.\n";
            } else {
                echo "[GAGAL] Switchover ditolak karena checksum belum cocok.\n";
                exit(1);
            }
        } else {
            // Auto-switchback opsional ke DATABASE_PRIMARY dengan hysteresis
            $autoSwitch = in_array(strtolower(trim(Env::get('DATABASE_AUTO_SWITCHBACK', '0'))), ['1', 'true', 'yes', 'on'], true);
            $configuredPrimary = DbHealthStore::configuredPrimary();
            $lastSwitchAt = (int) ($stateBefore['last_switch_at'] ?? 0);
            if (
                $autoSwitch
                && $sourceNode !== $configuredPrimary
                && $checksumResult['all_match']
                && (time() - $lastSwitchAt) >= SYNC_SWITCHBACK_HYSTERESIS_SECONDS
            ) {
                DbHealthStore::setActivePrimary($configuredPrimary);
                Logger::info('Auto-switchback to configured primary completed', ['primary' => $configuredPrimary]);
                echo "[OK] Auto-switchback kembali ke {$configuredPrimary}.\n";
            }
        }
    }

    echo sprintf(
        "[%s] SYNC OK%s: source=%s target=%s synced=%d conflicts=%d checksum=%s\n",
        date('Y-m-d H:i:s P'),
        $dryRun ? ' (DRY-RUN)' : '',
        $sourceNode,
        $targetNode,
        $syncedCount,
        $conflictCount,
        $checksumResult['all_match'] ? 'MATCH' : 'MISMATCH'
    );
    exit($checksumResult['all_match'] ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s P') . '] SYNC ERROR: ' . $e->getMessage() . "\n");
    Logger::error('sync_db.php failed', ['message' => $e->getMessage()]);
    exit(1);
} finally {
    if (is_resource($lockFp)) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
}

/**
 * @return array{0: int, 1: int} [synced_events, conflict_events]
 */
function replayOutbox(PDO $sourcePdo, PDO $targetPdo, string $sourceNode, string $targetNode, bool $dryRun): array
{
    $stateStmt = $targetPdo->prepare('SELECT last_synced_seq_id FROM db_sync_state WHERE peer_node = :peer');
    $stateStmt->execute(['peer' => $sourceNode]);
    $lastSeq = (int) ($stateStmt->fetchColumn() ?: 0);

    $synced = 0;
    $conflicts = 0;

    while (true) {
        $fetchStmt = $sourcePdo->prepare('
            SELECT seq_id, source_node, table_name, op, pk_json, row_json
            FROM db_sync_outbox
            WHERE seq_id > :last_seq
              AND synced_at IS NULL
            ORDER BY seq_id ASC
            LIMIT :batch
        ');
        $fetchStmt->bindValue(':last_seq', $lastSeq, PDO::PARAM_INT);
        $fetchStmt->bindValue(':batch', SYNC_BATCH_SIZE, PDO::PARAM_INT);
        $fetchStmt->execute();
        $events = $fetchStmt->fetchAll();

        if (!$events) {
            break;
        }

        if ($dryRun) {
            $synced += count($events);
            $lastSeq = (int) end($events)['seq_id'];
            if (count($events) < SYNC_BATCH_SIZE) {
                break;
            }
            continue;
        }

        $targetPdo->beginTransaction();
        try {
            // Matikan capture outbox di dalam transaksi replay (aman PgBouncer transaction pooler)
            $targetPdo->query("SELECT set_config('td.sync_replay', '1', true)");

            $maxAppliedSeq = $lastSeq;
            $appliedIds = [];

            foreach ($events as $ev) {
                $seqId = (int) $ev['seq_id'];
                $table = (string) $ev['table_name'];
                $op = strtoupper((string) $ev['op']);
                $pkJson = (string) $ev['pk_json'];
                $rowJson = isset($ev['row_json']) ? (string) $ev['row_json'] : null;

                if (!isValidIdentifier($table) || str_starts_with($table, 'db_sync_')) {
                    $maxAppliedSeq = $seqId;
                    $appliedIds[] = $seqId;
                    continue;
                }

                $pk = json_decode($pkJson, true);
                if (!is_array($pk) || $pk === []) {
                    recordConflict($targetPdo, $sourceNode, $targetNode, $table, $pkJson, $rowJson, null, 'PK JSON tidak valid');
                    $conflicts++;
                    $maxAppliedSeq = $seqId;
                    $appliedIds[] = $seqId;
                    continue;
                }

                // Perlindungan khusus ledger_entries (append-only)
                if ($table === 'ledger_entries') {
                    if ($op === 'I' && $rowJson !== null) {
                        applyAppendOnlyInsert($targetPdo, $table, $pk, $rowJson);
                    } else {
                        recordConflict($targetPdo, $sourceNode, $targetNode, $table, $pkJson, $rowJson, null, "Operasi {$op} ditolak pada tabel append-only ledger_entries");
                        $conflicts++;
                    }
                    $maxAppliedSeq = $seqId;
                    $appliedIds[] = $seqId;
                    continue;
                }

                if ($op === 'D') {
                    applyDelete($targetPdo, $table, $pk);
                } elseif (($op === 'I' || $op === 'U') && $rowJson !== null) {
                    applyUpsert($targetPdo, $table, $pk, $rowJson);
                }

                $maxAppliedSeq = $seqId;
                $appliedIds[] = $seqId;
                $synced++;
            }

            $saveState = $targetPdo->prepare('
                INSERT INTO db_sync_state (peer_node, last_synced_seq_id, last_sync_at)
                VALUES (:peer, :seq_id, NOW())
                ON CONFLICT (peer_node) DO UPDATE SET
                    last_synced_seq_id = GREATEST(db_sync_state.last_synced_seq_id, EXCLUDED.last_synced_seq_id),
                    last_sync_at = NOW()
            ');
            $saveState->execute([
                'peer' => $sourceNode,
                'seq_id' => $maxAppliedSeq,
            ]);

            $targetPdo->commit();

            // Tandai event sudah tersinkron di node sumber
            if ($appliedIds !== []) {
                $placeholders = implode(',', array_fill(0, count($appliedIds), '?'));
                $markStmt = $sourcePdo->prepare("UPDATE db_sync_outbox SET synced_at = NOW() WHERE seq_id IN ({$placeholders})");
                $markStmt->execute($appliedIds);
            }

            $lastSeq = $maxAppliedSeq;
        } catch (Throwable $e) {
            if ($targetPdo->inTransaction()) {
                $targetPdo->rollBack();
            }
            throw $e;
        }

        if (count($events) < SYNC_BATCH_SIZE) {
            break;
        }
    }

    return [$synced, $conflicts];
}

/**
 * @param array<string, mixed> $pk
 */
function applyAppendOnlyInsert(PDO $pdo, string $table, array $pk, string $rowJson): void
{
    $pkCols = array_values(array_filter(array_keys($pk), 'isValidIdentifier'));
    if ($pkCols === []) {
        return;
    }
    $qt = quoteIdent($table);
    $conflictCols = implode(', ', array_map('quoteIdent', $pkCols));
    $sql = "INSERT INTO {$qt} SELECT * FROM jsonb_populate_record(NULL::{$qt}, CAST(:row_json AS jsonb)) ON CONFLICT ({$conflictCols}) DO NOTHING";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['row_json' => $rowJson]);
}

/**
 * @param array<string, mixed> $pk
 */
function applyUpsert(PDO $pdo, string $table, array $pk, string $rowJson): void
{
    $row = json_decode($rowJson, true);
    if (!is_array($row) || $row === []) {
        return;
    }

    $pkCols = array_values(array_filter(array_keys($pk), 'isValidIdentifier'));
    $allCols = array_values(array_filter(array_keys($row), 'isValidIdentifier'));
    if ($pkCols === [] || $allCols === []) {
        return;
    }

    $updateCols = array_values(array_diff($allCols, $pkCols));
    $qt = quoteIdent($table);
    $conflictCols = implode(', ', array_map('quoteIdent', $pkCols));

    if ($updateCols === []) {
        $sql = "INSERT INTO {$qt} SELECT * FROM jsonb_populate_record(NULL::{$qt}, CAST(:row_json AS jsonb)) ON CONFLICT ({$conflictCols}) DO NOTHING";
    } else {
        $setParts = array_map(
            static fn(string $c): string => quoteIdent($c) . ' = EXCLUDED.' . quoteIdent($c),
            $updateCols
        );
        $sql = "INSERT INTO {$qt} SELECT * FROM jsonb_populate_record(NULL::{$qt}, CAST(:row_json AS jsonb)) ON CONFLICT ({$conflictCols}) DO UPDATE SET " . implode(', ', $setParts);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['row_json' => $rowJson]);
}

/**
 * @param array<string, mixed> $pk
 */
function applyDelete(PDO $pdo, string $table, array $pk): void
{
    $whereParts = [];
    $params = [];
    $idx = 0;
    foreach ($pk as $col => $val) {
        if (!isValidIdentifier($col)) {
            return;
        }
        $paramName = 'pk_' . $idx++;
        $whereParts[] = quoteIdent($col) . ' = :' . $paramName;
        $params[$paramName] = $val;
    }
    if ($whereParts === []) {
        return;
    }
    $sql = 'DELETE FROM ' . quoteIdent($table) . ' WHERE ' . implode(' AND ', $whereParts);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

function recordConflict(
    PDO $pdo,
    string $sourceNode,
    string $targetNode,
    string $table,
    string $pkJson,
    ?string $sourceRowJson,
    ?string $targetRowJson,
    string $note
): void {
    $stmt = $pdo->prepare('
        INSERT INTO db_sync_conflicts (source_node, target_node, table_name, pk_json, source_row_json, target_row_json, note)
        VALUES (:src, :tgt, :tbl, CAST(:pk AS jsonb), CAST(:srow AS jsonb), CAST(:trow AS jsonb), :note)
    ');
    $stmt->execute([
        'src' => $sourceNode,
        'tgt' => $targetNode,
        'tbl' => $table,
        'pk' => $pkJson,
        'srow' => $sourceRowJson,
        'trow' => $targetRowJson,
        'note' => $note,
    ]);
}

/**
 * @return array{all_match: bool, tables: array<string, array{source_count: int, target_count: int, source_max_id: int|null, target_max_id: int|null, match: bool}>}
 */
function compareChecksums(PDO $sourcePdo, PDO $targetPdo): array
{
    $tables = [];
    $allMatch = true;

    foreach (SYNC_CORE_TABLES as $table) {
        if (!tableExists($sourcePdo, $table) || !tableExists($targetPdo, $table)) {
            continue;
        }
        $src = fetchTableSummary($sourcePdo, $table);
        $tgt = fetchTableSummary($targetPdo, $table);
        $match = ($src['count'] === $tgt['count']) && ($src['max_id'] === $tgt['max_id']);
        if (!$match) {
            $allMatch = false;
        }
        $tables[$table] = [
            'source_count' => $src['count'],
            'target_count' => $tgt['count'],
            'source_max_id' => $src['max_id'],
            'target_max_id' => $tgt['max_id'],
            'match' => $match,
        ];
    }

    return ['all_match' => $allMatch, 'tables' => $tables];
}

/**
 * @return array{count: int, max_id: int|null}
 */
function fetchTableSummary(PDO $pdo, string $table): array
{
    $qt = quoteIdent($table);
    $hasId = columnExists($pdo, $table, 'id');
    $sql = $hasId
        ? "SELECT COUNT(*)::bigint AS cnt, MAX(id)::bigint AS max_id FROM {$qt}"
        : "SELECT COUNT(*)::bigint AS cnt, NULL::bigint AS max_id FROM {$qt}";
    $row = $pdo->query($sql)->fetch();
    return [
        'count' => (int) ($row['cnt'] ?? 0),
        'max_id' => isset($row['max_id']) && $row['max_id'] !== null ? (int) $row['max_id'] : null,
    ];
}

/**
 * @param array{all_match: bool, tables: array<string, array{source_count: int, target_count: int, source_max_id: int|null, target_max_id: int|null, match: bool}>} $checksum
 */
function printChecksums(string $sourceNode, string $targetNode, array $checksum): void
{
    foreach ($checksum['tables'] as $table => $info) {
        echo sprintf(
            "  [%s] %-16s %s(cnt=%d,max=%s) vs %s(cnt=%d,max=%s)\n",
            $info['match'] ? 'OK' : 'DIFF',
            $table,
            $sourceNode,
            $info['source_count'],
            $info['source_max_id'] === null ? '-' : (string) $info['source_max_id'],
            $targetNode,
            $info['target_count'],
            $info['target_max_id'] === null ? '-' : (string) $info['target_max_id']
        );
    }
}

function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = :t");
    $stmt->execute(['t' => $table]);
    return (bool) $stmt->fetchColumn();
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = :t AND column_name = :c");
    $stmt->execute(['t' => $table, 'c' => $column]);
    return (bool) $stmt->fetchColumn();
}

function isValidIdentifier(string $ident): bool
{
    return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $ident) === 1;
}

function quoteIdent(string $ident): string
{
    return '"' . str_replace('"', '""', $ident) . '"';
}
