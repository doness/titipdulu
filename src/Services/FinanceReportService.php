<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Laporan keuangan, arus kas, profit platform, dan histori mutasi ledger untuk Panel Admin.
 * Seluruh nominal adalah BIGINT Rupiah bulat berbasis ledger_entries (double-entry append-only).
 */
final class FinanceReportService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array{
     *   period: string,
     *   year: int,
     *   account_filter: string,
     *   available_years: list<int>,
     *   summary: array{
     *     inflow: int,
     *     outflow_wd: int,
     *     outflow_refund: int,
     *     outflow_total: int,
     *     profit: int,
     *     net_cashflow: int,
     *     held_escrow: int,
     *     held_seller_wallet: int,
     *     held_total: int,
     *     paid_orders_count: int,
     *     completed_orders_count: int,
     *     paid_withdrawals_count: int
     *   },
     *   buckets: list<array{
     *     key: string,
     *     label: string,
     *     inflow: int,
     *     outflow_wd: int,
     *     outflow_refund: int,
     *     outflow_total: int,
     *     profit: int,
     *     net_cashflow: int,
     *     order_count: int
     *   }>,
     *   logs: list<array<string, mixed>>,
     *   logs_total: int,
     *   page: int,
     *   per_page: int,
     *   total_pages: int
     * }
     */
    public function getReport(string $period = 'monthly', ?int $year = null, string $accountFilter = 'all', int $page = 1, int $perPage = 30): array
    {
        $validPeriods = ['weekly', 'monthly', 'quarterly', 'semester', 'yearly'];
        if (!in_array($period, $validPeriods, true)) {
            $period = 'monthly';
        }

        $currentYear = (int) date('Y');
        $selectedYear = ($year !== null && $year >= 2020 && $year <= $currentYear + 5) ? $year : $currentYear;

        $validFilters = ['all', 'inflow', 'withdrawal', 'refund', 'profit'];
        if (!in_array($accountFilter, $validFilters, true)) {
            $accountFilter = 'all';
        }

        $page = max(1, $page);
        $perPage = max(10, min(100, $perPage));

        // Tahun yang tersedia dari ledger_entries
        $yearStmt = $this->pdo->query("
            SELECT DISTINCT EXTRACT(YEAR FROM created_at AT TIME ZONE 'Asia/Jakarta')::int AS yr
            FROM ledger_entries
            ORDER BY yr DESC
        ");
        $availableYears = array_map('intval', $yearStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        if (!in_array($currentYear, $availableYears, true)) {
            array_unshift($availableYears, $currentYear);
        }
        if (!in_array($selectedYear, $availableYears, true)) {
            $availableYears[] = $selectedYear;
            rsort($availableYears);
        }

        // Batas waktu periode (untuk yearly = semua tahun)
        $dateWhere = '';
        $dateParams = [];
        if ($period !== 'yearly') {
            $dateWhere = "AND (le.created_at AT TIME ZONE 'Asia/Jakarta') >= :start_dt AND (le.created_at AT TIME ZONE 'Asia/Jakarta') < :end_dt";
            $dateParams['start_dt'] = sprintf('%04d-01-01 00:00:00', $selectedYear);
            $dateParams['end_dt'] = sprintf('%04d-01-01 00:00:00', $selectedYear + 1);
        }

        // 1. KPI Ringkasan pada periode terpilih
        $kpiSql = "
            SELECT
                COALESCE(SUM(CASE WHEN le.account = 'pembayaran_masuk' AND le.direction = 'debit' THEN le.amount ELSE 0 END), 0) AS inflow,
                COALESCE(SUM(CASE WHEN le.account = 'penarikan_keluar' AND le.direction = 'credit' THEN le.amount ELSE 0 END), 0) AS outflow_wd,
                COALESCE(SUM(CASE WHEN le.account = 'refund' AND le.direction = 'credit' THEN le.amount ELSE 0 END), 0) AS outflow_refund,
                COALESCE(SUM(CASE
                    WHEN le.account = 'pendapatan_platform' AND le.direction = 'credit' THEN le.amount
                    WHEN le.account = 'pendapatan_iklan' AND le.direction = 'credit' THEN le.amount
                    WHEN le.account = 'pendapatan_iklan' AND le.direction = 'debit' THEN -le.amount
                    ELSE 0 END), 0) AS profit,
                COUNT(DISTINCT CASE WHEN le.account = 'pembayaran_masuk' AND le.direction = 'debit' THEN le.order_id END) AS paid_orders_count,
                COUNT(DISTINCT CASE WHEN le.account = 'pendapatan_platform' AND le.direction = 'credit' THEN le.order_id END) AS completed_orders_count,
                COUNT(DISTINCT CASE WHEN le.account = 'penarikan_keluar' AND le.direction = 'credit' THEN le.withdrawal_id END) AS paid_withdrawals_count
            FROM ledger_entries le
            WHERE 1=1 {$dateWhere}
        ";
        $kpiStmt = $this->pdo->prepare($kpiSql);
        $kpiStmt->execute($dateParams);
        $kpi = $kpiStmt->fetch() ?: [];

        $inflow = (int) ($kpi['inflow'] ?? 0);
        $outflowWd = (int) ($kpi['outflow_wd'] ?? 0);
        $outflowRefund = (int) ($kpi['outflow_refund'] ?? 0);
        $outflowTotal = $outflowWd + $outflowRefund;
        $profit = (int) ($kpi['profit'] ?? 0);

        // Posisi dana titipan aktif saat ini (kumulatif sepanjang waktu)
        $heldStmt = $this->pdo->query("
            SELECT
                COALESCE(SUM(CASE WHEN account = 'dana_ditahan' AND direction = 'credit' THEN amount WHEN account = 'dana_ditahan' AND direction = 'debit' THEN -amount ELSE 0 END), 0) AS held_escrow,
                COALESCE(SUM(CASE WHEN account = 'saldo_penjual' AND direction = 'credit' THEN amount WHEN account = 'saldo_penjual' AND direction = 'debit' THEN -amount ELSE 0 END), 0) AS held_seller_wallet
            FROM ledger_entries
        ");
        $held = $heldStmt->fetch() ?: [];
        $heldEscrow = max(0, (int) ($held['held_escrow'] ?? 0));
        $heldSellerWallet = max(0, (int) ($held['held_seller_wallet'] ?? 0));

        // 2. Rekap per Sub-Periode
        $buckets = $this->buildBuckets($period, $selectedYear, $dateWhere, $dateParams);

        // 3. Histori & Log Mutasi Keuangan Berpaginasi
        $logWhere = "WHERE 1=1 {$dateWhere}";
        if ($accountFilter === 'inflow') {
            $logWhere .= " AND le.account = 'pembayaran_masuk' AND le.direction = 'debit'";
        } elseif ($accountFilter === 'withdrawal') {
            $logWhere .= " AND le.account = 'penarikan_keluar' AND le.direction = 'credit'";
        } elseif ($accountFilter === 'refund') {
            $logWhere .= " AND le.account = 'refund' AND le.direction = 'credit'";
        } elseif ($accountFilter === 'profit') {
            $logWhere .= " AND le.account IN ('pendapatan_platform', 'pendapatan_iklan')";
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ledger_entries le {$logWhere}");
        $countStmt->execute($dateParams);
        $logsTotal = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($logsTotal / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $logSql = "
            SELECT
                le.id,
                le.transaction_group_id AS tx_group_id,
                le.order_id,
                le.withdrawal_id,
                le.account,
                le.direction,
                le.amount,
                le.description,
                le.created_at,
                o.order_code,
                u.name AS actor_name
            FROM ledger_entries le
            LEFT JOIN orders o ON o.id = le.order_id
            LEFT JOIN users u ON u.id = le.created_by
            {$logWhere}
            ORDER BY le.created_at DESC, le.id DESC
            LIMIT :lim OFFSET :off
        ";
        $logStmt = $this->pdo->prepare($logSql);
        foreach ($dateParams as $k => $v) {
            $logStmt->bindValue(':' . $k, $v);
        }
        $logStmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $logStmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $logStmt->execute();
        $logs = $logStmt->fetchAll() ?: [];

        return [
            'period' => $period,
            'year' => $selectedYear,
            'account_filter' => $accountFilter,
            'available_years' => $availableYears,
            'summary' => [
                'inflow' => $inflow,
                'outflow_wd' => $outflowWd,
                'outflow_refund' => $outflowRefund,
                'outflow_total' => $outflowTotal,
                'profit' => $profit,
                'net_cashflow' => $inflow - $outflowTotal,
                'held_escrow' => $heldEscrow,
                'held_seller_wallet' => $heldSellerWallet,
                'held_total' => $heldEscrow + $heldSellerWallet,
                'paid_orders_count' => (int) ($kpi['paid_orders_count'] ?? 0),
                'completed_orders_count' => (int) ($kpi['completed_orders_count'] ?? 0),
                'paid_withdrawals_count' => (int) ($kpi['paid_withdrawals_count'] ?? 0),
            ],
            'buckets' => $buckets,
            'logs' => $logs,
            'logs_total' => $logsTotal,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @param array<string, mixed> $dateParams
     * @return list<array{
     *   key: string,
     *   label: string,
     *   inflow: int,
     *   outflow_wd: int,
     *   outflow_refund: int,
     *   outflow_total: int,
     *   profit: int,
     *   net_cashflow: int,
     *   order_count: int
     * }>
     */
    private function buildBuckets(string $period, int $year, string $dateWhere, array $dateParams): array
    {
        $bucketExpr = match ($period) {
            'weekly' => "TO_CHAR(le.created_at AT TIME ZONE 'Asia/Jakarta', 'IYYY-\"W\"IW')",
            'quarterly' => "EXTRACT(QUARTER FROM le.created_at AT TIME ZONE 'Asia/Jakarta')::int::text",
            'semester' => "CASE WHEN EXTRACT(MONTH FROM le.created_at AT TIME ZONE 'Asia/Jakarta') <= 6 THEN '1' ELSE '2' END",
            'yearly' => "EXTRACT(YEAR FROM le.created_at AT TIME ZONE 'Asia/Jakarta')::int::text",
            default => "EXTRACT(MONTH FROM le.created_at AT TIME ZONE 'Asia/Jakarta')::int::text",
        };

        $sql = "
            SELECT
                {$bucketExpr} AS bkey,
                COALESCE(SUM(CASE WHEN le.account = 'pembayaran_masuk' AND le.direction = 'debit' THEN le.amount ELSE 0 END), 0) AS inflow,
                COALESCE(SUM(CASE WHEN le.account = 'penarikan_keluar' AND le.direction = 'credit' THEN le.amount ELSE 0 END), 0) AS outflow_wd,
                COALESCE(SUM(CASE WHEN le.account = 'refund' AND le.direction = 'credit' THEN le.amount ELSE 0 END), 0) AS outflow_refund,
                COALESCE(SUM(CASE
                    WHEN le.account = 'pendapatan_platform' AND le.direction = 'credit' THEN le.amount
                    WHEN le.account = 'pendapatan_iklan' AND le.direction = 'credit' THEN le.amount
                    WHEN le.account = 'pendapatan_iklan' AND le.direction = 'debit' THEN -le.amount
                    ELSE 0 END), 0) AS profit,
                COUNT(DISTINCT CASE WHEN le.account = 'pembayaran_masuk' AND le.direction = 'debit' THEN le.order_id END) AS order_count
            FROM ledger_entries le
            WHERE 1=1 {$dateWhere}
            GROUP BY bkey
            ORDER BY bkey ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($dateParams);
        $rawMap = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $rawMap[(string) $row['bkey']] = $row;
        }

        $makeRow = static function (string $key, string $label, ?array $r): array {
            $inflow = (int) ($r['inflow'] ?? 0);
            $wd = (int) ($r['outflow_wd'] ?? 0);
            $ref = (int) ($r['outflow_refund'] ?? 0);
            $out = $wd + $ref;
            $profit = (int) ($r['profit'] ?? 0);
            return [
                'key' => $key,
                'label' => $label,
                'inflow' => $inflow,
                'outflow_wd' => $wd,
                'outflow_refund' => $ref,
                'outflow_total' => $out,
                'profit' => $profit,
                'net_cashflow' => $inflow - $out,
                'order_count' => (int) ($r['order_count'] ?? 0),
            ];
        };

        $buckets = [];
        if ($period === 'monthly') {
            $months = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            foreach ($months as $m => $mName) {
                $k = (string) $m;
                $buckets[] = $makeRow($k, $mName . ' ' . $year, $rawMap[$k] ?? null);
            }
        } elseif ($period === 'quarterly') {
            $quarters = [
                '1' => 'Q1 (Januari sampai Maret ' . $year . ')',
                '2' => 'Q2 (April sampai Juni ' . $year . ')',
                '3' => 'Q3 (Juli sampai September ' . $year . ')',
                '4' => 'Q4 (Oktober sampai Desember ' . $year . ')',
            ];
            foreach ($quarters as $k => $qLabel) {
                $ks = (string) $k;
                $buckets[] = $makeRow($ks, $qLabel, $rawMap[$ks] ?? null);
            }
        } elseif ($period === 'semester') {
            $buckets[] = $makeRow('1', 'Semester 1 (Januari sampai Juni ' . $year . ')', $rawMap['1'] ?? null);
            $buckets[] = $makeRow('2', 'Semester 2 (Juli sampai Desember ' . $year . ')', $rawMap['2'] ?? null);
        } elseif ($period === 'weekly') {
            if ($rawMap === []) {
                $curWeek = date('o-\WW');
                $buckets[] = $makeRow($curWeek, 'Minggu ' . $curWeek, null);
            } else {
                foreach ($rawMap as $k => $r) {
                    $ks = (string) $k;
                    $buckets[] = $makeRow($ks, 'Minggu ' . $ks, $r);
                }
            }
        } else {
            // yearly
            if ($rawMap === []) {
                $curY = (string) date('Y');
                $buckets[] = $makeRow($curY, 'Tahun ' . $curY, null);
            } else {
                foreach ($rawMap as $k => $r) {
                    $ks = (string) $k;
                    $buckets[] = $makeRow($ks, 'Tahun ' . $ks, $r);
                }
            }
        }

        return $buckets;
    }
}
