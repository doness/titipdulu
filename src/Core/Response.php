<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $url, int $status = 302): never
    {
        $base = Request::basePath();
        if ($base !== '' && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_starts_with($url, $base . '/')) {
            $url = $base . $url;
        }
        http_response_code($status);
        header('Location: ' . $url);
        exit;
    }

    public static function html(string $content, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        echo $content;
    }

    public static function xml(string $content, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/xml; charset=UTF-8');
        echo $content;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
