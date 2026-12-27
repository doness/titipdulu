<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Repositories\MessageRepository;
use App\Repositories\OrderRepository;

/**
 * Chat pesanan dengan deteksi dan sensor anti-bypass (nomor WA, ID Telegram, nomor HP,
 * angka dieja, tautan luar, rekening) selama pesanan belum selesai (dikonfirmasi),
 * serta dukungan lampiran screenshot gambar aman di luar webroot.
 */
final class ChatService
{
    private MessageRepository $messages;
    private OrderRepository $orders;
    private RateLimitService $rateLimit;
    private UploadService $uploads;

    public function __construct(
        ?MessageRepository $messages = null,
        ?OrderRepository $orders = null,
        ?RateLimitService $rateLimit = null,
        ?UploadService $uploads = null
    ) {
        $this->messages = $messages ?? new MessageRepository();
        $this->orders = $orders ?? new OrderRepository();
        $this->rateLimit = $rateLimit ?? new RateLimitService();
        $this->uploads = $uploads ?? new UploadService();
    }

    /**
     * @param array<string, mixed> $attachmentFile Entri $_FILES['attachment'] opsional
     * @return array{ok: bool, was_censored?: bool, error?: string}
     */
    public function send(string $orderCode, int $senderId, string $rawBody, string $ip, array $attachmentFile = []): array
    {
        $limit = $this->rateLimit->check('chat', $ip . '|' . $senderId, 20, 60, 120);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('chat.err_rate_limited')];
        }

        $order = $this->orders->findByCode($orderCode);
        if ($order === null) {
            return ['ok' => false, 'error' => Copy::get('order.err_not_found')];
        }

        $isParticipant = (int) $order['buyer_id'] === $senderId || (int) $order['seller_id'] === $senderId;
        if (!$isParticipant) {
            return ['ok' => false, 'error' => Copy::get('chat.err_forbidden')];
        }

        $orderStatus = (string) ($order['status'] ?? '');
        if (in_array($orderStatus, ['dibatalkan', 'kedaluwarsa'], true)) {
            return ['ok' => false, 'error' => 'Chat pesanan ini sudah ditutup karena pesanan tidak aktif.'];
        }

        $hasUpload = isset($attachmentFile['error']) && (int) $attachmentFile['error'] !== UPLOAD_ERR_NO_FILE;
        $body = trim($rawBody);
        if ($body === '' && !$hasUpload) {
            return ['ok' => false, 'error' => Copy::get('chat.err_body')];
        }
        if (mb_strlen($body) > 1500) {
            return ['ok' => false, 'error' => Copy::get('chat.err_body')];
        }

        $attachmentPath = null;
        if ($hasUpload) {
            $allowTxtXlsx = UploadService::isDigitalCategory(
                (string) ($order['game_slug'] ?? ''),
                (string) ($order['game_genre'] ?? '')
            );
            $up = $this->uploads->storeOrderAttachment($attachmentFile, 'chat', $allowTxtXlsx, 5_242_880);
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) ($up['error'] ?? Copy::get('upload.err_failed'))];
            }
            $attachmentPath = (string) $up['path'];
        }

        $shouldCensor = !in_array((string) $order['status'], ['dikonfirmasi', 'refund'], true);
        if ($shouldCensor && $body !== '') {
            [$censored, $wasCensored] = self::censorContacts($body);
        } else {
            $censored = $body;
            $wasCensored = false;
        }

        $this->messages->create((int) $order['id'], $senderId, $body, $censored, $wasCensored, $attachmentPath);

        // Buat notifikasi in-app kategori 'chat' (tampil di ikon Inbox Navbar lawan bicara)
        $recipientId = (int) $order['buyer_id'] === $senderId ? (int) $order['seller_id'] : (int) $order['buyer_id'];
        $preview = $censored !== '' ? mb_substr($censored, 0, 120) : 'Mengirim lampiran screenshot / file.';
        (new NotificationService())->notify(
            $recipientId,
            'Chat Pesanan #' . (string) $order['order_code'],
            $preview,
            '/pesanan/' . rawurlencode((string) $order['order_code']) . '#chat',
            false,
            'chat'
        );

        return ['ok' => true, 'was_censored' => $wasCensored];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForOrder(int $orderId): array
    {
        return $this->messages->listByOrder($orderId);
    }

    /**
     * Menyensor pola nomor HP/WA (termasuk pemisah spasi/titik/strip, huruf O menggantikan 0,
     * dan ejaan kata angka Indonesia), ID Telegram, tautan/URL, serta nomor panjang 9-16 digit,
     * tanpa menyensor nominal rupiah (misal Rp 150.000).
     *
     * @return array{0: string, 1: bool}
     */
    public static function censorContacts(string $text): array
    {
        // Lindungi sementara format harga Rupiah seperti "Rp 150.000" atau "Rp1.500.000"
        $protectedPrices = [];
        $working = preg_replace_callback(
            '/\bRp\.?\s*\d{1,3}(?:[.,]\d{3})*(?:\b)/iu',
            static function (array $m) use (&$protectedPrices): string {
                $placeholder = '__TD_PRICE_' . count($protectedPrices) . '__';
                $protectedPrices[$placeholder] = $m[0];
                return $placeholder;
            },
            $text
        ) ?? $text;

        $patterns = [
            // 1. URL dan domain/tautan messenger
            '/\b(?:https?:\/\/|www\.)\S+/iu',
            '/\b(?:wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com|t\.me|telegram\.me|telegram\.dog|bit\.ly|tinyurl\.com|discord\.gg|instagram\.com|facebook\.com|fb\.com|tiktok\.com|line\.me)\/\S*/iu',
            '/\b[a-z0-9-]+\.(?:com|id|net|org|co\.id|xyz|me|gg|ly|dog)\b/iu',

            // 2. Nomor HP / WA Indonesia (termasuk huruf o/O untuk 0, kurung, spasi, titik, strip, garis miring)
            '/(?:(?:\+?62)|[0oO])[\s.\-\/\(\)]*8(?:[\s.\-\/\(\)]*\d){7,13}\b/u',

            // 3. Ejaan angka Indonesia berturut-turut minimal 4 kata (contoh: "kosong delapan satu dua", "nol delapan lima dua")
            '/\b(?:(?:kosong|nol|satu|dua|tiga|empat|lima|enam|tujuh|delapan|lapan|sembilan|[0-9])[\s.\-\/,]+){3,}(?:kosong|nol|satu|dua|tiga|empat|lima|enam|tujuh|delapan|lapan|sembilan|[0-9])\b/iu',

            // 4. Ajakan WA / Telegram / kontak luar dengan variasi ejaan (w.a, w a, wasap, tlgram, id tele, no wa, dll.)
            '/\b(?:no(?:mor|mer)?\s+)?(?:w[\s.]?a|wasap|whatsap+|tele(?:gram)?|tlgram|id\s*tele(?:gram)?|line|ig|insta(?:gram)?|discord|dc|tiktok|fb)\s*(?:ku|saya|gue|gw|nya|di|ke)?\s*[:=@\-]?\s*[@]?[a-z0-9._\-]{3,}\b/iu',

            // 5. Handle @username (Telegram / IG / TikTok / X)
            '/(?<!\S)@[a-z0-9._\-]{3,}\b/iu',

            // 6. Rangkaian angka panjang 9-16 digit (nomor telepon tanpa 0 / nomor rekening langsung)
            '/(?<!\d)(?:\d[\s.\-\/]?){9,16}(?!\d)/u',
        ];

        $censored = $working;
        $changed = false;

        foreach ($patterns as $regex) {
            $replaced = preg_replace($regex, '[kontak disensor]', $censored);
            if (is_string($replaced) && $replaced !== $censored) {
                $censored = $replaced;
                $changed = true;
            }
        }

        // Rapikan pengulangan [kontak disensor] berdekatan
        if ($changed) {
            $censored = preg_replace('/(?:\[kontak disensor\]\s*){2,}/u', '[kontak disensor] ', $censored) ?? $censored;
            $censored = trim($censored);
        }

        // Kembalikan nominal Rupiah yang dilindungi
        if ($protectedPrices !== []) {
            $censored = strtr($censored, $protectedPrices);
        }

        return [$censored, $changed];
    }

    /**
     * Menghapus permanen pesan chat & file screenshot/lampiran yang berumur > $days hari
     * (memasuki hari ke-31), mengecualikan pesanan yang masih berstatus sengketa / perlu_dicek.
     *
     * @return array{retention_days: int, deleted_messages: int, deleted_files: int}
     */
    public function purgeExpiredMessages(?int $days = null, ?int $actorId = null, string $ip = '127.0.0.1'): array
    {
        $retentionDays = $days ?? (new SettingService())->int('chat_retention_days', 14);
        if ($retentionDays < 1) {
            $retentionDays = 14;
        }

        $storageRoot = realpath(BASE_PATH . '/storage');
        $deletedMessages = 0;
        $deletedFiles = 0;

        while (true) {
            $rows = $this->messages->findExpiredForPurge($retentionDays);
            if ($rows === []) {
                break;
            }

            $ids = [];
            foreach ($rows as $row) {
                $ids[] = (int) $row['id'];
                $relPath = trim((string) ($row['attachment_path'] ?? ''));
                if ($relPath !== '' && $storageRoot !== false) {
                    $fullPath = realpath($storageRoot . DIRECTORY_SEPARATOR . ltrim($relPath, '/\\'));
                    if ($fullPath !== false && str_starts_with($fullPath, $storageRoot) && is_file($fullPath)) {
                        if (@unlink($fullPath)) {
                            $deletedFiles++;
                        }
                    }
                }
            }

            $deletedMessages += $this->messages->deleteByIds($ids);
            if (count($rows) < 1000) {
                break;
            }
        }

        if ($deletedMessages > 0 || $deletedFiles > 0) {
            (new AuditLogService())->record(
                $actorId,
                $actorId !== null ? 'admin' : 'system',
                'chat_retention_purge',
                'messages',
                null,
                $ip,
                'titipdulu-retention',
                null,
                [
                    'retention_days' => $retentionDays,
                    'deleted_messages' => $deletedMessages,
                    'deleted_files' => $deletedFiles,
                ]
            );
        }

        return [
            'retention_days' => $retentionDays,
            'deleted_messages' => $deletedMessages,
            'deleted_files' => $deletedFiles,
        ];
    }
}
