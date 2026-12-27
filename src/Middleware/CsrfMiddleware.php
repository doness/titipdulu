<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Copy;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if ($request->method !== 'POST') {
            return;
        }
        $token = is_string($request->post['_csrf'] ?? null) ? $request->post['_csrf'] : null;
        if (!Csrf::verify($token)) {
            $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
            if (str_contains($accept, 'application/json')) {
                Response::json(['ok' => false, 'error' => Copy::get('errors.csrf_invalid')], 419);
            }
            Session::flash('danger', Copy::get('errors.csrf_invalid'));
            Response::redirect(self::safeReferer($_SERVER['HTTP_REFERER'] ?? '/'));
        }
    }

    /**
     * Mencegah Open Redirect: hanya izinkan redirect ke path internal atau host yang sama.
     */
    public static function safeReferer(mixed $referer): string
    {
        if (!is_string($referer) || trim($referer) === '') {
            return '/';
        }
        $clean = trim($referer);
        if (str_starts_with($clean, '/') && !str_starts_with($clean, '//')) {
            return $clean;
        }
        $parsed = parse_url($clean);
        $currentHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if (
            is_array($parsed)
            && !empty($parsed['host'])
            && $currentHost !== ''
            && strtolower((string) $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '')) === $currentHost
        ) {
            $path = (string) ($parsed['path'] ?? '/');
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
            return $path . $query;
        }
        return '/';
    }
}
