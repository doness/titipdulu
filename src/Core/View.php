<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], string $layout = 'layouts/app'): void
    {
        $templatePath = BASE_PATH . '/views/' . $template . '.php';
        if (!is_file($templatePath)) {
            throw new \RuntimeException("View tidak ditemukan: {$template}");
        }

        $basePath = Request::basePath();
        $rawUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($basePath !== '' && str_starts_with($rawUriPath, $basePath)) {
            $rawUriPath = substr($rawUriPath, strlen($basePath)) ?: '/';
        }

        $data['currentUser'] = $data['currentUser'] ?? Session::get('auth_user');
        $data['flashes'] = $data['flashes'] ?? Session::pullFlashes();
        $trimmedUriPath = rtrim($rawUriPath, '/');
        $data['currentPath'] = $trimmedUriPath === '' ? '/' : $trimmedUriPath;
        $data['appUrl'] = rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/');
        $data['ga4Id'] = Env::get('GA4_ID', '');
        $data['navbarGames'] = $data['navbarGames'] ?? (new \App\Services\GameService())->activeGames();
        if (is_array($data['currentUser']) && !empty($data['currentUser']['id'])) {
            $uid = (int) $data['currentUser']['id'];
            $navCacheKey = 'td:nav:' . $uid;
            $cachedNav = (!isset($data['navbarWalletBalance']) || !isset($data['navbarNotifications']))
                ? Cache::getJson($navCacheKey)
                : null;

            if (!isset($data['navbarWalletBalance'])) {
                if (is_array($cachedNav) && array_key_exists('wallet_balance', $cachedNav)) {
                    $data['navbarWalletBalance'] = (int) $cachedNav['wallet_balance'];
                } else {
                    try {
                        $w = (new \App\Repositories\WalletRepository())->findByUserId($uid);
                        $data['navbarWalletBalance'] = (int) ($w['available_balance'] ?? 0);
                    } catch (\Throwable) {
                        $data['navbarWalletBalance'] = 0;
                    }
                }
            }
            if (!isset($data['navbarNotifications'])) {
                if (is_array($cachedNav) && array_key_exists('notifications', $cachedNav)) {
                    $data['navbarNotifications'] = $cachedNav['notifications'];
                } else {
                    try {
                        $data['navbarNotifications'] = (new \App\Services\NotificationService())->getNavbarSummary($uid);
                    } catch (\Throwable) {
                        $data['navbarNotifications'] = null;
                    }
                }
            }

            if ($cachedNav === null) {
                Cache::setJson($navCacheKey, [
                    'wallet_balance' => (int) ($data['navbarWalletBalance'] ?? 0),
                    'notifications' => $data['navbarNotifications'],
                ], 45);
            }
        }

        $content = self::capture($templatePath, $data);

        if ($layout === '') {
            echo self::prefixBasePath($content, $basePath);
            Session::clearOldInput();
            return;
        }

        $layoutPath = BASE_PATH . '/views/' . $layout . '.php';
        if (!is_file($layoutPath)) {
            throw new \RuntimeException("Layout tidak ditemukan: {$layout}");
        }

        $data['content'] = $content;
        echo self::prefixBasePath(self::capture($layoutPath, $data), $basePath);
        Session::clearOldInput();
    }

    private static function prefixBasePath(string $html, string $basePath): string
    {
        if ($basePath === '') {
            return $html;
        }
        return preg_replace(
            '/\b(href|src|action)="\/(?!\/)/',
            '$1="' . $basePath . '/',
            $html
        ) ?? $html;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function partial(string $name, array $data = []): void
    {
        $path = BASE_PATH . '/views/partials/' . $name . '.php';
        if (!is_file($path)) {
            return;
        }
        extract($data, EXTR_SKIP);
        require $path;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function capture(string $path, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }
}
