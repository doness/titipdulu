<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::enforceTimeout();
            return;
        }

        $isHttps = self::isHttpsRequest();
        $lifetimeMinutes = max(15, (int) Env::get('SESSION_LIFETIME_MINUTES', '120'));

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) ($lifetimeMinutes * 60));

        session_name('titipdulu_sid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::enforceTimeout();
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['_last_activity'] = time();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($flashes) ? $flashes : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function flashOldInput(array $data): void
    {
        $safe = $data;
        unset(
            $safe['password'],
            $safe['password_confirmation'],
            $safe['new_password'],
            $safe['new_password_confirmation'],
            $safe['smtp_password'],
            $safe['nik'],
            $safe['totp_code'],
            $safe['credentials'],
            $safe['session_token'],
            $safe['_csrf']
        );
        $_SESSION['_old'] = $safe;
    }

    public static function old(string $key, string $default = ''): string
    {
        $val = $_SESSION['_old'][$key] ?? $default;
        return is_scalar($val) ? (string) $val : $default;
    }

    public static function clearOldInput(): void
    {
        unset($_SESSION['_old']);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    private static function enforceTimeout(): void
    {
        $timeoutSeconds = max(15, (int) Env::get('SESSION_LIFETIME_MINUTES', '120')) * 60;
        $lastActivity = $_SESSION['_last_activity'] ?? null;

        if (is_int($lastActivity) && (time() - $lastActivity) > $timeoutSeconds) {
            self::destroy();
            session_start();
            session_regenerate_id(true);
            self::flash('warning', Copy::get('auth.session_expired'));
        }

        $_SESSION['_last_activity'] = time();
    }

    private static function isHttpsRequest(): bool
    {
        if (Env::isProduction()) {
            return true;
        }
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            return true;
        }
        return false;
    }
}
