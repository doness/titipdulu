<?php

declare(strict_types=1);

/**
 * Script rekonsiliasi ledger double-entry terhadap saldo wallet.
 * Memeriksa:
 * 1. Setiap transaction_group_id pada ledger_entries harus seimbang (total debit == total credit).
 * 2. Saldo setiap wallet (available_balance + pending_balance) harus sama dengan agregasi ledger akun saldo_penjual.
 *
 * Penggunaan: php scripts/reconcile.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;

$pdo = Database::connection();
$issues = [];

// 1. Periksa keseimbangan debit vs credit per transaction_group_id
$imbalanced = $pdo->query('
    SELECT transaction_group_id,
           SUM(CASE WHEN direction = \'debit\' THEN amount ELSE 0 END) AS total_debit,
           SUM(CASE WHEN direction = \'credit\' THEN amount ELSE 0 END) AS total_credit
    FROM ledger_entries
    GROUP BY transaction_group_id
    HAVING SUM(CASE WHEN direction = \'debit\' THEN amount ELSE 0 END)
        <> SUM(CASE WHEN direction = \'credit\' THEN amount ELSE 0 END)
')->fetchAll();

foreach ($imbalanced ?: [] as $row) {
    $issues[] = sprintf(
        'Grup transaksi %s tidak seimbang: debit=%d, credit=%d',
        $row['transaction_group_id'],
        (int) $row['total_debit'],
        (int) $row['total_credit']
    );
}

// 2. Periksa saldo wallet vs ledger saldo_penjual
$walletMismatches = $pdo->query('
    SELECT w.id AS wallet_id,
           w.user_id,
           (w.available_balance + w.pending_balance) AS wallet_total,
           COALESCE(
               SUM(CASE
                   WHEN l.account = \'saldo_penjual\' AND l.direction = \'credit\' THEN l.amount
                   WHEN l.account = \'saldo_penjual\' AND l.direction = \'debit\' THEN -l.amount
                   ELSE 0
               END),
               0
           ) AS ledger_total
    FROM wallets w
    LEFT JOIN ledger_entries l ON l.wallet_id = w.id
    GROUP BY w.id, w.user_id, w.available_balance, w.pending_balance
    HAVING (w.available_balance + w.pending_balance) <> COALESCE(
               SUM(CASE
                   WHEN l.account = \'saldo_penjual\' AND l.direction = \'credit\' THEN l.amount
                   WHEN l.account = \'saldo_penjual\' AND l.direction = \'debit\' THEN -l.amount
                   ELSE 0
               END),
               0
           )
')->fetchAll();

foreach ($walletMismatches ?: [] as $row) {
    $issues[] = sprintf(
        'Wallet #%d (user #%d) selisih: wallet=%d, ledger=%d',
        (int) $row['wallet_id'],
        (int) $row['user_id'],
        (int) $row['wallet_total'],
        (int) $row['ledger_total']
    );
}

if ($issues !== []) {
    fwrite(STDERR, "REKONSILIASI MENEMUKAN SELISIH (" . count($issues) . "):\n");
    foreach ($issues as $issue) {
        fwrite(STDERR, "  - {$issue}\n");
    }
    exit(1);
}

echo "REKONSILIASI BERSIH: seluruh jurnal ledger seimbang dan cocok dengan saldo wallet.\n";
exit(0);
