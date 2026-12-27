<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    private static bool $loaded = false;
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $basePath): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $envFile = $basePath . '/.env';
        if (!is_file($envFile)) {
            return;
        }

        if (class_exists(\Dotenv\Dotenv::class)) {
            $dotenv = \Dotenv\Dotenv::createImmutable($basePath);
            $dotenv->safeLoad();
            foreach ($_ENV as $k => $v) {
                if (is_string($k) && is_scalar($v)) {
                    self::$values[$k] = (string) $v;
                }
            }
            return;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if (strlen($val) >= 2 && (
                ($val[0] === '"' && $val[-1] === '"') ||
                ($val[0] === "'" && $val[-1] === "'")
            )) {
                $val = substr($val, 1, -1);
            }
            self::$values[$key] = $val;
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
            if (function_exists('putenv') && (!function_exists('getenv') || getenv($key) === false)) {
                @putenv("{$key}={$val}");
            }
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        if (array_key_exists($key, self::$values)) {
            return self::$values[$key];
        }
        if (isset($_ENV[$key]) && is_scalar($_ENV[$key])) {
            return (string) $_ENV[$key];
        }
        if (function_exists('getenv')) {
            $val = getenv($key);
            if ($val !== false) {
                return (string) $val;
            }
        }
        return $default;
    }

    public static function isProduction(): bool
    {
        return strtolower(self::get('APP_ENV', 'local')) === 'production';
    }
}
