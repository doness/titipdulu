<?php

declare(strict_types=1);

namespace App\Core;

final class Copy
{
    private const SUPPORTED_LANGS = ['id', 'en'];

    private static string $lang = 'id';
    /** @var array<string, array<string, mixed>> */
    private static array $dictionaries = [];
    /** @var array<string, string> */
    private static array $globalVars = [];

    public static function setLang(string $lang): void
    {
        $clean = strtolower(trim($lang));
        self::$lang = in_array($clean, self::SUPPORTED_LANGS, true) ? $clean : 'id';
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    /**
     * @param array<string, string> $vars
     */
    public static function setGlobalVars(array $vars): void
    {
        self::$globalVars = $vars;
    }

    /**
     * @param array<string, string|int> $vars
     */
    public static function get(string $key, array $vars = []): string
    {
        $value = self::raw($key);
        if (!is_string($value)) {
            return $key;
        }
        return self::interpolate($value, $vars);
    }

    /**
     * @return mixed
     */
    public static function raw(string $key): mixed
    {
        $primary = self::lookupInLang(self::$lang, $key);
        if ($primary !== null) {
            return $primary;
        }
        if (self::$lang !== 'id') {
            return self::lookupInLang('id', $key);
        }
        return null;
    }

    /**
     * @param array<string, string|int> $vars
     */
    public static function interpolate(string $text, array $vars = []): string
    {
        $merged = array_merge(self::$globalVars, $vars);
        if ($merged === []) {
            return $text;
        }

        $replacements = [];
        foreach ($merged as $k => $v) {
            $replacements['{{' . $k . '}}'] = (string) $v;
        }

        return strtr($text, $replacements);
    }

    private static function lookupInLang(string $lang, string $key): mixed
    {
        if (!isset(self::$dictionaries[$lang])) {
            $path = BASE_PATH . '/resources/copy/' . $lang . '.php';
            self::$dictionaries[$lang] = is_file($path) ? (require $path) : [];
        }

        $segments = explode('.', $key);
        $cursor = self::$dictionaries[$lang];

        foreach ($segments as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return null;
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }
}
