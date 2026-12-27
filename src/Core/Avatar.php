<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Helper Avatar Karakter Lokal (Inkfolk SVG Pack, MIT License).
 * 100% lokal di public/assets/avatars/inkfolk/ tanpa panggilan API eksternal saat runtime.
 */
final class Avatar
{
    public const TOTAL_LOCAL_AVATARS = 48;

    /**
     * Daftar seluruh path avatar lokal yang tersedia.
     *
     * @return list<string>
     */
    public static function allLocalPaths(): array
    {
        $list = [];
        for ($i = 1; $i <= self::TOTAL_LOCAL_AVATARS; $i++) {
            $list[] = '/assets/avatars/inkfolk/inkfolk-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT) . '.svg';
        }
        return $list;
    }

    /**
     * Memilih satu path avatar lokal secara acak untuk pengguna baru.
     */
    public static function randomLocalPath(): string
    {
        $idx = random_int(1, self::TOTAL_LOCAL_AVATARS);
        return '/assets/avatars/inkfolk/inkfolk-' . str_pad((string) $idx, 2, '0', STR_PAD_LEFT) . '.svg';
    }

    /**
     * Memvalidasi apakah path avatar termasuk koleksi lokal Inkfolk yang aman.
     */
    public static function isValidLocalPath(string $path): bool
    {
        return preg_match('#^/assets/avatars/inkfolk/inkfolk-(0[1-9]|[1-3][0-9]|4[0-8])\.svg$#', trim($path)) === 1;
    }

    /**
     * Menghasilkan URL avatar konsisten untuk user (prioritas avatar_path DB, fallback deterministik dari id+email).
     *
     * @param array<string, mixed> $user
     */
    public static function url(array $user): string
    {
        $saved = trim((string) ($user['avatar_path'] ?? ''));
        if ($saved !== '' && self::isValidLocalPath($saved)) {
            return $saved;
        }
        $seed = (string) ($user['id'] ?? '') . '|' . strtolower(trim((string) ($user['email'] ?? ($user['name'] ?? 'titipdulu'))));
        $slot = (abs(crc32($seed)) % self::TOTAL_LOCAL_AVATARS) + 1;
        return '/assets/avatars/inkfolk/inkfolk-' . str_pad((string) $slot, 2, '0', STR_PAD_LEFT) . '.svg';
    }

    /**
     * Merender tag <img> avatar bulat yang rapi dan ramah Light/Dark Mode.
     *
     * @param array<string, mixed> $user
     */
    public static function render(array $user, string $sizeClass = 'w-9 h-9'): string
    {
        $localSrc = self::url($user);
        $alt = trim((string) ($user['name'] ?? 'Pengguna'));
        return '<img ' . Asset::imgAttrs($localSrc)
            . ' alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"'
            . ' loading="lazy" decoding="async"'
            . ' class="' . htmlspecialchars($sizeClass, ENT_QUOTES, 'UTF-8') . ' rounded-full object-cover shrink-0 bg-[#F4F6F9] ring-1 ring-[#E5E9F0]">';
    }
}
