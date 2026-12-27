<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public string $method;
    public string $path;
    public string $basePath;
    /** @var array<string, mixed> */
    public array $query;
    /** @var array<string, mixed> */
    public array $post;
    /** @var array<string, string> */
    public array $params = [];

    private static string $detectedBasePath = '';

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->basePath = self::detectBasePath();
        self::$detectedBasePath = $this->basePath;

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $parsedPath = parse_url($uri, PHP_URL_PATH);
        $rawPath = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/';

        if ($this->basePath !== '' && str_starts_with($rawPath, $this->basePath)) {
            $rawPath = substr($rawPath, strlen($this->basePath)) ?: '/';
        }

        $this->path = $rawPath === '/' ? '/' : rtrim($rawPath, '/');
        if ($this->path === '') {
            $this->path = '/';
        }
        $this->query = $_GET;
        $this->post = $_POST;
    }

    public static function basePath(): string
    {
        if (self::$detectedBasePath === '') {
            self::$detectedBasePath = self::detectBasePath();
        }
        return self::$detectedBasePath;
    }

    private static function detectBasePath(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($scriptName), '/');
        if (str_ends_with($dir, '/public')) {
            $dir = substr($dir, 0, -7);
        }
        if ($dir === '' || $dir === '.' || $dir === '/') {
            return '';
        }
        return $dir;
    }

    public function input(string $key, string $default = ''): string
    {
        $val = $this->post[$key] ?? $this->query[$key] ?? $default;
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    public function has(string $key): bool
    {
        return isset($this->post[$key]) || isset($this->query[$key]);
    }

    public function ip(): string
    {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return is_string($remote) ? substr($remote, 0, 64) : '127.0.0.1';
    }

    public function userAgent(): string
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        return is_string($ua) ? substr($ua, 0, 255) : '';
    }
}
