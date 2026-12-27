<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Pengirim response maintenance HTTP 503 yang 100% bebas ketergantungan database.
 * Digunakan ketika kuota database habis atau seluruh node database sedang gangguan.
 */
final class MaintenanceResponse
{
    private const ALERT_COOLDOWN_SECONDS = 900; // Maks 1 email alert per 15 menit

    public static function send(?Throwable $cause = null, int $retryAfterSeconds = 300): never
    {
        if ($cause !== null) {
            Logger::error('Database unavailable - entering maintenance response', [
                'node' => $cause instanceof DatabaseUnavailableException ? $cause->node : 'unknown',
                'reason' => $cause instanceof DatabaseUnavailableException ? $cause->reason : DatabaseUnavailableException::classifyReason($cause),
                'message' => $cause->getMessage(),
                'uri' => (string) ($_SERVER['REQUEST_URI'] ?? '/'),
            ]);
            self::sendAdminAlertOnce($cause);
        }

        if (!headers_sent()) {
            http_response_code(503);
            header('Retry-After: ' . max(60, $retryAfterSeconds));
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
            header('X-Frame-Options: DENY');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            if (Env::isProduction()) {
                header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
            }
        }

        $uriPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $isWebhook = str_starts_with($uriPath, '/webhooks/') || str_contains($uriPath, '/webhooks/');
        $isJson = $isWebhook
            || str_starts_with($uriPath, '/api/')
            || str_contains($uriPath, '/api/')
            || str_contains($accept, 'application/json');

        if ($isJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            $payload = [
                'ok' => false,
                'maintenance' => true,
                'error' => $isWebhook
                    ? 'Service temporarily unavailable, please retry webhook.'
                    : 'Sistem sedang dalam pemeliharaan sementara. Silakan coba kembali beberapa saat lagi.',
            ];
            if (!Env::isProduction() && $cause !== null) {
                $payload['debug'] = $cause->getMessage();
            }
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }

        $maintenanceTitle = 'Sedang Dalam Pemeliharaan';
        $maintenanceHeading = 'Kami Sedang Melakukan Pemeliharaan Singkat';
        $maintenanceMessage = 'Sistem database Titip Dulu sedang mengalami pemulihan otomatis atau pembatasan kapasitas sementara. Tenang, seluruh data pesanan, dana escrow, dan saldo Anda tetap aman.';
        $retrySeconds = max(60, $retryAfterSeconds);
        $debugMessage = (!Env::isProduction() && $cause !== null) ? $cause->getMessage() : null;

        $viewFile = BASE_PATH . '/views/pages/maintenance.php';
        if (is_file($viewFile)) {
            require $viewFile;
            exit;
        }

        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>' . htmlspecialchars($maintenanceTitle, ENT_QUOTES, 'UTF-8') . '</title></head>';
        echo '<body style="font-family:system-ui,sans-serif;padding:48px;text-align:center;color:#111827">';
        echo '<h1>' . htmlspecialchars($maintenanceHeading, ENT_QUOTES, 'UTF-8') . '</h1>';
        echo '<p>' . htmlspecialchars($maintenanceMessage, ENT_QUOTES, 'UTF-8') . '</p></body></html>';
        exit;
    }

    /**
     * Mengirim alert email rate-limited langsung menggunakan kredensial SMTP .env (tanpa DB).
     */
    private static function sendAdminAlertOnce(Throwable $cause): void
    {
        $enabled = strtolower(trim(Env::get('ADMIN_ALERT_ENABLED', '1')));
        if (!in_array($enabled, ['1', 'true', 'yes', 'on'], true)) {
            return;
        }

        $rawRecipients = trim(Env::get('ADMIN_ALERT_EMAILS', ''));
        if ($rawRecipients === '') {
            return;
        }

        $cacheDir = BASE_PATH . '/storage/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0750, true);
        }
        $stampFile = $cacheDir . '/last_db_alert.txt';
        $now = time();
        if (is_file($stampFile)) {
            $last = (int) trim((string) @file_get_contents($stampFile));
            if ($last > 0 && ($now - $last) < self::ALERT_COOLDOWN_SECONDS) {
                return;
            }
        }
        @file_put_contents($stampFile, (string) $now, LOCK_EX);

        $driver = strtolower(trim(Env::get('MAIL_DRIVER', 'log')));
        if ($driver !== 'smtp') {
            return;
        }

        $host = trim(Env::get('SMTP_HOST', ''));
        $port = (int) Env::get('SMTP_PORT', '587');
        $encryption = strtolower(trim(Env::get('SMTP_ENCRYPTION', 'tls')));
        $username = trim(Env::get('SMTP_USERNAME', ''));
        $password = Env::get('SMTP_PASSWORD', '');
        $fromAddr = trim(Env::get('MAIL_FROM_ADDRESS', 'noreply@titipdulu.com'));
        $fromName = trim(Env::get('MAIL_FROM_NAME', 'Titip Dulu'));
        if ($host === '' || $port <= 0 || !filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $recipients = array_values(array_filter(
            array_map('trim', explode(',', $rawRecipients)),
            static fn(string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        ));
        if ($recipients === []) {
            return;
        }

        $reason = $cause instanceof DatabaseUnavailableException ? $cause->reason : DatabaseUnavailableException::classifyReason($cause);
        $subject = '[ALERT] Titip Dulu Maintenance Mode (DB ' . $reason . ')';
        $body = "Waktu: " . date('Y-m-d H:i:s P') . "\n"
            . "URL: " . Env::get('APP_URL', '-') . "\n"
            . "Alasan: {$reason}\n"
            . "Pesan: " . $cause->getMessage() . "\n\n"
            . "Situs otomatis menampilkan halaman maintenance HTTP 503. "
            . "Cek status koneksi dengan: php scripts/db_health_check.php\n";

        foreach ($recipients as $to) {
            self::sendRawSmtp($host, $port, $encryption, $username, $password, $fromAddr, $fromName, $to, $subject, $body);
        }
    }

    private static function sendRawSmtp(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        string $fromAddr,
        string $fromName,
        string $toAddr,
        string $subject,
        string $plainBody
    ): void {
        $transport = $encryption === 'ssl' ? 'ssl://' . $host : 'tcp://' . $host;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($transport . ':' . $port, $errno, $errstr, 4, STREAM_CLIENT_CONNECT, $ctx);
        if (!is_resource($fp)) {
            return;
        }
        stream_set_timeout($fp, 4);

        try {
            $readResp = static function () use ($fp): string {
                $out = '';
                while (($line = @fgets($fp, 515)) !== false) {
                    $out .= $line;
                    if (strlen($line) >= 4 && $line[3] === ' ') {
                        break;
                    }
                }
                return $out;
            };
            $cmd = static function (string $line, array $expect) use ($fp, $readResp): void {
                @fwrite($fp, $line . "\r\n");
                $resp = $readResp();
                $code = (int) substr($resp, 0, 3);
                if (!in_array($code, $expect, true)) {
                    throw new \RuntimeException('SMTP unexpected: ' . trim($resp));
                }
            };

            $greet = (int) substr($readResp(), 0, 3);
            if ($greet !== 220) {
                return;
            }
            $ehlo = parse_url(Env::get('APP_URL', 'https://titipdulu.com'), PHP_URL_HOST) ?: 'localhost';
            $cmd('EHLO ' . $ehlo, [250]);
            if ($encryption === 'tls') {
                $cmd('STARTTLS', [220]);
                if (@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    return;
                }
                $cmd('EHLO ' . $ehlo, [250]);
            }
            if ($username !== '') {
                $cmd('AUTH LOGIN', [334]);
                $cmd(base64_encode($username), [334]);
                $cmd(base64_encode($password), [235]);
            }
            $cmd("MAIL FROM:<{$fromAddr}>", [250]);
            $cmd("RCPT TO:<{$toAddr}>", [250, 251]);
            $cmd('DATA', [354]);

            $headers = [
                'From: "' . addcslashes($fromName, '"\\') . "\" <{$fromAddr}>",
                "To: <{$toAddr}>",
                'Subject: ' . $subject,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Date: ' . date('r'),
            ];
            $msg = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n.", "\n..", $plainBody) . "\r\n.";
            $cmd($msg, [250]);
            @fwrite($fp, "QUIT\r\n");
        } catch (\Throwable) {
            // Jangan ganggu response maintenance bila SMTP gagal
        } finally {
            @fclose($fp);
        }
    }
}
