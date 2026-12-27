<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

final class Formatter
{
    public static function rupiah(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';
        return $prefix . number_format(abs($amount), 0, ',', '.');
    }

    public static function number(int $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    public static function datetime(string $timestamp, string $format = 'd M Y, H:i'): string
    {
        $dt = new DateTimeImmutable($timestamp);
        $wib = $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
        return $wib->format($format) . ' WIB';
    }
}
