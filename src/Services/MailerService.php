<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Env;

/**
 * Layanan pengiriman email PHP Native (tanpa library eksternal).
 * Mendukung:
 * - Mode "smtp" (TLS/STARTTLS port 587, SSL port 465, atau plain)
 * - Mode "log" (menyimpan log email ke storage/logs/mail.log untuk local/testing)
 */
final class MailerService
{
    private SettingService $settings;

    public function __construct(?SettingService $settings = null)
    {
        $this->settings = $settings ?? new SettingService();
    }

    /**
     * @return array{ok: bool, driver: string, error?: string}
     */
    public function send(string $toEmail, string $subject, string $htmlBody, string $plainBody): array
    {
        $to = trim($toEmail);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'driver' => 'none', 'error' => 'Alamat email tujuan tidak valid.'];
        }

        $driver = strtolower(trim($this->settings->string('mail_driver', Env::get('MAIL_DRIVER', 'log'))));
        $fromAddr = trim($this->settings->string('mail_from_address', Env::get('MAIL_FROM_ADDRESS', 'noreply@titipdulu.com')));
        $fromName = trim($this->settings->string('mail_from_name', Env::get('MAIL_FROM_NAME', 'Titip Dulu')));
        if (!filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
            $fromAddr = 'noreply@titipdulu.com';
        }
        if ($fromName === '') {
            $fromName = 'Titip Dulu';
        }

        if ($driver !== 'smtp') {
            $this->writeMailLog($to, $fromAddr, $subject, $plainBody);
            return ['ok' => true, 'driver' => 'log'];
        }

        $host = trim($this->settings->string('smtp_host', Env::get('SMTP_HOST', '')));
        $port = (int) $this->settings->string('smtp_port', Env::get('SMTP_PORT', '587'));
        $encryption = strtolower(trim($this->settings->string('smtp_encryption', Env::get('SMTP_ENCRYPTION', 'tls'))));
        $username = trim($this->settings->string('smtp_username', Env::get('SMTP_USERNAME', '')));
        $password = $this->resolveSmtpPassword();

        if ($host === '' || $port <= 0) {
            return ['ok' => false, 'driver' => 'smtp', 'error' => 'Host atau port SMTP belum dikonfigurasi di Pengaturan Admin.'];
        }

        $res = $this->sendViaSmtp(
            $host,
            $port,
            $encryption,
            $username,
            $password,
            $fromAddr,
            $fromName,
            $to,
            $subject,
            $htmlBody,
            $plainBody
        );

        return $res;
    }

    private function resolveSmtpPassword(): string
    {
        $enc = trim($this->settings->string('smtp_password_enc', ''));
        if ($enc !== '') {
            try {
                return Crypto::decrypt($enc);
            } catch (\Throwable $e) {
                return '';
            }
        }
        return Env::get('SMTP_PASSWORD', '');
    }

    private function writeMailLog(string $to, string $from, string $subject, string $plainBody): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $entry = sprintf(
            "[%s] TO: %s | FROM: %s | SUBJECT: %s\n%s\n%s\n",
            date('c'),
            $to,
            $from,
            $subject,
            $plainBody,
            str_repeat('-', 60)
        );
        @file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }

    /**
     * @return array{ok: bool, driver: string, error?: string}
     */
    private function sendViaSmtp(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        string $fromAddr,
        string $fromName,
        string $toAddr,
        string $subject,
        string $htmlBody,
        string $plainBody
    ): array {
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
        $fp = @stream_socket_client($transport . ':' . $port, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
        if (!is_resource($fp)) {
            return ['ok' => false, 'driver' => 'smtp', 'error' => 'Gagal tersambung ke server SMTP: ' . $errstr];
        }

        stream_set_timeout($fp, 12);

        try {
            $this->expectSmtp($fp, [220]);
            $ehloHost = parse_url(Env::get('APP_URL', 'https://titipdulu.com'), PHP_URL_HOST) ?: 'localhost';
            $this->sendSmtpCmd($fp, 'EHLO ' . $ehloHost, [250]);

            if ($encryption === 'tls') {
                $this->sendSmtpCmd($fp, 'STARTTLS', [220]);
                $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoOk !== true) {
                    throw new \RuntimeException('Gagal mengaktifkan enkripsi STARTTLS.');
                }
                $this->sendSmtpCmd($fp, 'EHLO ' . $ehloHost, [250]);
            }

            if ($username !== '') {
                $this->sendSmtpCmd($fp, 'AUTH LOGIN', [334]);
                $this->sendSmtpCmd($fp, base64_encode($username), [334]);
                $this->sendSmtpCmd($fp, base64_encode($password), [235]);
            }

            $this->sendSmtpCmd($fp, 'MAIL FROM:<' . $fromAddr . '>', [250]);
            $this->sendSmtpCmd($fp, 'RCPT TO:<' . $toAddr . '>', [250, 251]);
            $this->sendSmtpCmd($fp, 'DATA', [354]);

            $boundary = 'td_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $dateHeader = date(DATE_RFC2822);
            $msgId = '<' . bin2hex(random_bytes(10)) . '@' . $ehloHost . '>';

            $headers = [
                'Date: ' . $dateHeader,
                'Message-ID: ' . $msgId,
                'From: ' . $encodedFromName . ' <' . $fromAddr . '>',
                'To: <' . $toAddr . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $body = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plainBody)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n";

            $rawData = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            // Dot-stuffing sesuai RFC 5321
            $rawData = preg_replace('/^\./m', '..', $rawData) ?? $rawData;

            fwrite($fp, $rawData . "\r\n.\r\n");
            $this->expectSmtp($fp, [250]);
            @fwrite($fp, "QUIT\r\n");
            fclose($fp);

            return ['ok' => true, 'driver' => 'smtp'];
        } catch (\Throwable $e) {
            @fclose($fp);
            return ['ok' => false, 'driver' => 'smtp', 'error' => $e->getMessage()];
        }
    }

    /**
     * @param resource $fp
     * @param list<int> $expectedCodes
     */
    private function sendSmtpCmd($fp, string $cmd, array $expectedCodes): void
    {
        fwrite($fp, $cmd . "\r\n");
        $this->expectSmtp($fp, $expectedCodes);
    }

    /**
     * @param resource $fp
     * @param list<int> $expectedCodes
     */
    private function expectSmtp($fp, array $expectedCodes): void
    {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new \RuntimeException('Server SMTP menolak perintah (kode ' . $code . ').');
        }
    }
}
