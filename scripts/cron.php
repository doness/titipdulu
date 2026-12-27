<?php

declare(strict_types=1);

/**
 * Cron job idempotent Titip Dulu (hemat kuota DB / Neon scale-to-zero friendly).
 *
 * Rekomendasi jadwal crontab aaPanel:
 *   - Tugas bisnis + flush counter (tiap 15 atau 30 menit):
 *     *\/15 * * * * php /www/wwwroot/td.dovra.sbs/scripts/cron.php >> /www/wwwroot/td.dovra.sbs/storage/logs/cron.log 2>&1
 *   - Tugas pembersihan harian (1x sehari jam 03:30 WIB):
 *     30 3 * * * php /www/wwwroot/td.dovra.sbs/scripts/cron.php --daily >> /www/wwwroot/td.dovra.sbs/storage/logs/cron.log 2>&1
 *
 * Flag opsional:
 *   --daily  Jalankan pembersihan retensi chat/tanya/notifikasi & pruning db_sync_outbox
 *   --force  Abaikan smart idle skip dan tetap jalankan seluruh pemeriksaan DB
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;
use App\Core\DatabaseUnavailableException;
use App\Core\StatBuffer;
use App\Core\ValkeyClient;
use App\Services\AdService;
use App\Services\ChatService;
use App\Services\InquiryService;
use App\Services\NotificationService;
use App\Services\OrderService;

$args = $argv ?? [];
$isDaily = in_array('--daily', $args, true);
$isForce = in_array('--force', $args, true);

try {
    // Smart idle guard: saat bukan mode --daily/--force, cek dulu apakah ada counter atau antrean di Valkey
    $vk = ValkeyClient::instance();
    $dirty = $vk->isAvailable() ? ($vk->get(StatBuffer::KEY_DB_DIRTY) === '1') : true;
    $hasCounters = StatBuffer::hasPendingCounters();

    if (!$isDaily && !$isForce && $vk->isAvailable() && !$dirty && !$hasCounters) {
        $lastRun = (int) ($vk->get('td:cron:last_business_run') ?? 0);
        // Tetap jalankan pemeriksaan pesanan minimal setiap 60 menit meski trafik idle
        if ($lastRun > 0 && (time() - $lastRun) < 3600) {
            echo '[' . date('Y-m-d H:i:s P') . "] CRON IDLE SKIP: tidak ada perubahan DB/counter (Neon hemat compute).\n";
            exit(0);
        }
    }

    // Cek koneksi aktif (otomatis failover ke Altare jika Neon kena limit/error)
    $pdo = Database::connection();

    // 1. Flush batch counter dari Valkey ke PostgreSQL (1 query per tabel)
    $flushed = StatBuffer::flushAll($pdo);

    // 2. Jalankan tugas bisnis pesanan & iklan
    $result = (new OrderService())->runCronTasks();
    $adResult = (new AdService())->runCronTasks();

    $purged = ['deleted_messages' => 0, 'deleted_files' => 0];
    $inquiriesPurged = 0;
    $notifPurged = 0;

    // 3. Tugas retensi berat cukup dijalankan 1x sehari (--daily)
    if ($isDaily) {
        $purged = (new ChatService())->purgeExpiredMessages();
        $inquiriesPurged = (new InquiryService())->purgeExpired();
        $notifPurged = (new NotificationService())->purgeExpired();
    }

    if ($vk->isAvailable()) {
        $vk->set('td:cron:last_business_run', (string) time(), 86400);
        $vk->del(StatBuffer::KEY_DB_DIRTY);
    }

    echo sprintf(
        "[%s] CRON OK (db=%s, mode=%s): kedaluwarsa=%d, auto_refund_48j=%d, auto_release_72j=%d, pengingat=%d, hold_dilepas=%d, iklan_selesai=%d, iklan_refund_terjual=%d, flush_view=%d, flush_banner=%d, flush_ad_imp=%d, flush_ad_click=%d, chat_dihapus=%d, file_chat_dihapus=%d, tanya_dihapus=%d, notif_dihapus=%d\n",
        date('Y-m-d H:i:s P'),
        Database::activeNode() ?? 'unknown',
        $isDaily ? 'daily' : 'regular',
        $result['expired'],
        $result['auto_refunded'],
        $result['auto_released'],
        $result['reminders_sent'],
        $result['holds_released'],
        $adResult['completed'],
        $adResult['auto_refunded_sold'],
        $flushed['listing_views'],
        $flushed['banner_imps'],
        $flushed['ad_imps'],
        $flushed['ad_clicks'],
        $purged['deleted_messages'],
        $purged['deleted_files'],
        $inquiriesPurged,
        $notifPurged
    );

    // 4. Jalankan sync dual-DB (dan pruning outbox saat --daily)
    $syncScript = __DIR__ . '/sync_db.php';
    if (is_file($syncScript) && function_exists('exec')) {
        $syncCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($syncScript) . ($isDaily ? ' --prune' : '') . ' 2>&1';
        $syncOutput = [];
        $syncCode = 0;
        @exec($syncCmd, $syncOutput, $syncCode);
        foreach ($syncOutput as $line) {
            echo $line . "\n";
        }
    }

    exit(0);
} catch (DatabaseUnavailableException $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s P') . '] CRON SKIP (DB UNAVAILABLE): ' . $e->getMessage() . "\n");
    exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s P') . '] CRON ERROR: ' . $e->getMessage() . "\n");
    exit(1);
}
