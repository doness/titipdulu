<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use PDO;

final class NotificationService
{
    private NotificationRepository $repo;
    private UserRepository $users;
    private SettingService $settings;

    public function __construct(
        ?NotificationRepository $repo = null,
        ?UserRepository $users = null,
        ?SettingService $settings = null
    ) {
        $this->repo = $repo ?? new NotificationRepository();
        $this->users = $users ?? new UserRepository();
        $this->settings = $settings ?? new SettingService();
    }

    /**
     * Simpan notifikasi in-app dan (opsional) kirim email ke pengguna.
     */
    public function notify(
        int $userId,
        string $title,
        string $body,
        ?string $linkUrl = null,
        bool $sendEmail = true,
        string $category = 'transaction'
    ): void {
        try {
            $this->repo->create($userId, $title, $body, $linkUrl, $category);
            self::invalidateNavbarCache($userId);
        } catch (\Throwable $e) {
            Logger::error('Failed to store in-app notification', ['user_id' => $userId, 'message' => $e->getMessage()]);
        }

        if (!$sendEmail) {
            return;
        }

        try {
            $user = $this->users->findById($userId);
            $email = is_array($user) ? trim((string) ($user['email'] ?? '')) : '';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $name = (string) ($user['name'] ?? 'Pengguna');
            $this->sendFormattedEmail($email, $name, $title, $body, $linkUrl ?? '/pesanan');
        } catch (\Throwable $e) {
            Logger::error('Failed to send notification email', ['user_id' => $userId, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Kirim notifikasi transaksi ke email penampung khusus Admin (setting `admin_alert_emails`),
     * atau fallback ke seluruh akun Admin aktif jika belum diisi.
     * Tidak pernah melempar exception agar tidak mengganggu transaksi keuangan/webhook.
     *
     * @return array{sent: int, recipients: list<string>}
     */
    public function notifyAdmins(string $title, string $body, ?string $linkUrl = '/admin'): array
    {
        if ($this->settings->string('admin_alert_enabled', '1') !== '1') {
            return ['sent' => 0, 'recipients' => []];
        }

        $recipients = [];
        $rawList = trim($this->settings->string('admin_alert_emails', ''));
        if ($rawList !== '') {
            $parts = preg_split('/[\s,;]+/', $rawList) ?: [];
            foreach ($parts as $em) {
                $clean = strtolower(trim($em));
                if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                    $recipients[$clean] = $clean;
                }
            }
        }

        // Ambil daftar akun admin aktif (untuk notifikasi in-app dan fallback email bila admin_alert_emails kosong)
        $adminRows = [];
        try {
            $pdo = Database::connection();
            $stmt = $pdo->query("SELECT id, name, email FROM users WHERE role = 'admin' AND is_active = TRUE");
            $adminRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            Logger::error('Failed to load active admins for alert', ['message' => $e->getMessage()]);
        }

        $useFallbackAdmins = ($recipients === []);
        foreach ($adminRows as $adm) {
            try {
                $this->repo->create((int) $adm['id'], $title, $body, $linkUrl);
            } catch (\Throwable) {
                // Abaikan error in-app notification
            }
            if ($useFallbackAdmins) {
                $em = strtolower(trim((string) ($adm['email'] ?? '')));
                if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)) {
                    $recipients[$em] = $em;
                }
            }
        }

        $sent = 0;
        $sentList = [];
        foreach (array_values($recipients) as $toEmail) {
            try {
                $res = $this->sendFormattedEmail($toEmail, 'Admin Titip Dulu', '[Admin Alert] ' . $title, $body, $linkUrl ?? '/admin');
                if (!empty($res['ok'])) {
                    $sent++;
                    $sentList[] = $toEmail;
                }
            } catch (\Throwable $e) {
                Logger::error('Failed to send admin transaction alert email', ['to' => $toEmail, 'message' => $e->getMessage()]);
            }
        }

        return ['sent' => $sent, 'recipients' => $sentList];
    }

    /**
     * Ringkasan notifikasi dan status transaksi aktif untuk dropdown Lonceng & Inbox di Navbar.
     *
     * @return array{
     *   unread_tx: int,
     *   unread_chat: int,
     *   tx_items: list<array<string, mixed>>,
     *   chat_items: list<array<string, mixed>>,
     *   buyer_counts: array{dibuat: int, dibayar: int, barang_dikirim: int, sengketa: int},
     *   seller_counts: array{dibayar: int, barang_dikirim: int, sengketa: int}
     * }
     */
    public function getNavbarSummary(int $userId): array
    {
        $counts = $this->repo->countUnreadByCategory($userId);
        $txItems = $this->repo->listRecentByCategory($userId, 'transaction', 10);
        $chatItems = $this->repo->listRecentByCategory($userId, 'chat', 10);

        $buyerCounts = ['dibuat' => 0, 'dibayar' => 0, 'barang_dikirim' => 0, 'sengketa' => 0];
        $sellerCounts = ['dibayar' => 0, 'barang_dikirim' => 0, 'sengketa' => 0];

        try {
            $pdo = Database::connection();
            // Gabungkan hitung order buyer & seller dalam 1 query agar hemat round-trip DB
            $stmt = $pdo->prepare("
                SELECT 'buyer' AS role_side, status, COUNT(*)::int AS cnt
                FROM orders
                WHERE buyer_id = :uid1 AND status IN ('dibuat', 'dibayar', 'barang_dikirim', 'sengketa')
                GROUP BY status
                UNION ALL
                SELECT 'seller' AS role_side, status, COUNT(*)::int AS cnt
                FROM orders
                WHERE seller_id = :uid2 AND status IN ('dibayar', 'barang_dikirim', 'sengketa')
                GROUP BY status
            ");
            $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $side = (string) ($row['role_side'] ?? '');
                $st = (string) ($row['status'] ?? '');
                if ($side === 'buyer' && isset($buyerCounts[$st])) {
                    $buyerCounts[$st] = (int) $row['cnt'];
                } elseif ($side === 'seller' && isset($sellerCounts[$st])) {
                    $sellerCounts[$st] = (int) $row['cnt'];
                }
            }
        } catch (\Throwable) {
            // Abaikan bila query status gagal agar navbar tetap tampil
        }

        return [
            'unread_tx' => $counts['transaction'],
            'unread_chat' => $counts['chat'],
            'tx_items' => $txItems,
            'chat_items' => $chatItems,
            'buyer_counts' => $buyerCounts,
            'seller_counts' => $sellerCounts,
        ];
    }

    public static function invalidateNavbarCache(int $userId): void
    {
        if ($userId > 0) {
            \App\Core\Cache::forget('td:nav:' . $userId);
        }
    }

    public function markAllRead(int $userId, ?string $category = null): void
    {
        $this->repo->markAllRead($userId, $category);
        self::invalidateNavbarCache($userId);
    }

    public function purgeExpired(?int $days = null): int
    {
        $retentionDays = $days ?? $this->settings->int('notification_retention_days', 14);
        return $this->repo->purgeOlderThanDays(max(1, $retentionDays));
    }

    /**
     * @return array{ok: bool, driver: string, error?: string}
     */
    private function sendFormattedEmail(string $toEmail, string $recipientName, string $subject, string $body, string $linkPath): array
    {
        $appUrl = rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
        $fullLink = str_starts_with($linkPath, 'http://') || str_starts_with($linkPath, 'https://')
            ? $linkPath
            : $appUrl . '/' . ltrim($linkPath, '/');

        $plainBody = "Halo {$recipientName},\n\n{$body}\n\nBuka detail: {$fullLink}\n\nSalam,\nTitip Dulu";
        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
        $safeBody = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
        $safeLink = htmlspecialchars($fullLink, ENT_QUOTES, 'UTF-8');

        $htmlBody = '<div style="font-family:Plus Jakarta Sans,Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#f7f8fa;color:#14213d;">'
            . '<div style="background:#ffffff;border:1px solid #e3e7ee;border-radius:14px;padding:24px;">'
            . '<h2 style="margin:0 0 12px;font-size:18px;color:#0b3b5c;">' . $safeSubject . '</h2>'
            . '<p style="margin:0 0 12px;font-size:14px;color:#14213d;">Halo ' . $safeName . ',</p>'
            . '<p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;">' . $safeBody . '</p>'
            . '<p style="margin:0;"><a href="' . $safeLink . '" style="display:inline-block;padding:10px 18px;background:#00a854;color:#ffffff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:700;">Lihat Detail di Titip Dulu</a></p>'
            . '</div>'
            . '<p style="margin:14px 0 0;font-size:11px;color:#64748b;">Notifikasi otomatis sistem Titip Dulu.</p>'
            . '</div>';

        return (new MailerService($this->settings))->send($toEmail, '[Titip Dulu] ' . $subject, $htmlBody, $plainBody);
    }
}
