<?php

declare(strict_types=1);

/**
 * Cron job idempotent Titip Dulu (aman dijalankan berulang kali atau tiap 5 menit).
 * Tugas:
 * 1. Kedaluwarsakan pesanan belum dibayar yang melewati batas waktu.
 * 2. Auto-release pesanan barang_dikirim yang melewati masa cek pembeli.
 * 3. Lepas masa tunggu saldo penjual dari pending_balance ke available_balance.
 *
 * Contoh crontab aaPanel:
 *   *\/5 * * * * php /www/wwwroot/titipdulu.com/scripts/cron.php >> /www/wwwroot/titipdulu.com/storage/logs/cron.log 2>&1
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Services\AdService;
use App\Services\ChatService;
use App\Services\InquiryService;
use App\Services\NotificationService;
use App\Services\OrderService;

try {
    $result = (new OrderService())->runCronTasks();
    $adResult = (new AdService())->runCronTasks();
    $purged = (new ChatService())->purgeExpiredMessages();
    $inquiriesPurged = (new InquiryService())->purgeExpired();
    $notifPurged = (new NotificationService())->purgeExpired();
    echo sprintf(
        "[%s] CRON OK: kedaluwarsa=%d, auto_refund_48j=%d, auto_release_72j=%d, pengingat=%d, hold_dilepas=%d, iklan_selesai=%d, iklan_refund_terjual=%d, chat_dihapus=%d, file_chat_dihapus=%d, tanya_dihapus=%d, notif_dihapus=%d\n",
        date('Y-m-d H:i:s P'),
        $result['expired'],
        $result['auto_refunded'],
        $result['auto_released'],
        $result['reminders_sent'],
        $result['holds_released'],
        $adResult['completed'],
        $adResult['auto_refunded_sold'],
        $purged['deleted_messages'],
        $purged['deleted_files'],
        $inquiriesPurged,
        $notifPurged
    );
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s P') . '] CRON ERROR: ' . $e->getMessage() . "\n");
    exit(1);
}
