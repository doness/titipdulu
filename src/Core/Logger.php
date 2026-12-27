<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    private const REDACT_KEYS = [
        'password',
        'password_hash',
        'password_confirmation',
        'api_key',
        'token',
        'secret',
        'totp_secret',
        'credentials',
        'encrypted_credentials',
        'authorization',
    ];

    /**
     * @param array<string, mixed> $context
     */
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function write(string $level, string $message, array $context): void
    {
        $logDir = BASE_PATH . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        $safeContext = self::sanitize($context);
        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s P'),
            $level,
            $message,
            $safeContext !== [] ? json_encode($safeContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
        );

        @file_put_contents($logDir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function sanitize(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $shouldRedact = false;
            foreach (self::REDACT_KEYS as $sensitive) {
                if (str_contains($lowerKey, $sensitive)) {
                    $shouldRedact = true;
                    break;
                }
            }
            if ($shouldRedact) {
                $result[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $result[$key] = self::sanitize($value);
            } else {
                $result[$key] = $value;
            }
        }
        return $result;
    }
}
