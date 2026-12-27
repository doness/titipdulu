<?php

declare(strict_types=1);

if (!function_exists('e')) {
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('copy_text')) {
    /**
     * @param array<string, string|int> $vars
     */
    function copy_text(string $key, array $vars = []): string
    {
        return App\Core\Copy::get($key, $vars);
    }
}

if (!function_exists('old_input')) {
    function old_input(string $key, string $default = ''): string
    {
        return App\Core\Session::old($key, $default);
    }
}
