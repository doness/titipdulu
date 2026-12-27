<?php

declare(strict_types=1);

/**
 * Mengunduh ikon resmi kotak 1:1 untuk seluruh 60 game (Google Play Store, App Store, Steam)
 * dan menormalisasi rasio gambar menjadi persegi 1:1 (256x256) agar seluruh kartu game seragam.
 *
 * Penggunaan: php scripts/fetch_game_logos.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;

// Mapping Google Play package ID resmi untuk ikon kotak 1:1 beresolusi tinggi
$googlePlayIds = [
    'pokemon-go' => 'com.nianticlabs.pokemongo',
    'pokemon-unite' => 'jp.pokemon.pokemonunite',
    'brawl-stars' => 'com.supercell.brawlstars',
    'cod-mobile' => 'com.garena.game.codm',
    'arena-breakout' => 'com.proximabeta.mf.uamo',
    'standoff-2' => 'com.axlebolt.standoff2',
    'delta-force' => 'com.garena.game.df',
    'honkai-star-rail' => 'com.HoYoverse.hkrpgoversea',
    'tower-of-fantasy' => 'com.levelinfinite.hotta.gp',
    'black-desert-mobile' => 'com.pearlabyss.blackdesertm.gl',
    'albion-online' => 'com.albiononline',
    'minecraft' => 'com.mojang.minecraftpe',
    'growtopia' => 'com.rtsoft.growtopia',
    'hay-day' => 'com.supercell.hayday',
    'stumble-guys' => 'com.kitkagames.fallbuddies',
    'eggy-party' => 'com.netease.partyglobal',
    'sky-children-of-the-light' => 'com.tgc.sky.android',
    'ea-sports-fc-mobile' => 'com.ea.gp.fifamobile',
    'efootball' => 'jp.konami.pesam',
    'clash-of-clans' => 'com.supercell.clashofclans',
    'clash-royale' => 'com.supercell.clashroyale',
    'fortnite' => 'com.epicgames.portal',
    'lost-ark' => 'com.smilegate.stove.authenticator',
    'ea-sports-fc-25' => 'com.ea.gp.fifaultimate',
];

function httpGet(string $url): ?string
{
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
    ]);
    $data = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($data !== false && $code >= 200 && $code < 300 && strlen((string) $data) > 500) ? (string) $data : null;
}

/**
 * Mengubah gambar persegi panjang menjadi kotak 1:1 (256x256) dengan center-crop rapi via GD.
 */
function normalizeToSquare(string $filePath): bool
{
    if (!extension_loaded('gd') || !is_file($filePath)) {
        return false;
    }
    $info = @getimagesize($filePath);
    if (!is_array($info) || $info[0] <= 0 || $info[1] <= 0) {
        return false;
    }
    [$w, $h, $type] = $info;
    // Jika sudah kotak (selisih < 5%), tidak perlu diubah
    if (abs($w - $h) <= max($w, $h) * 0.05) {
        return true;
    }

    $src = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($filePath),
        IMAGETYPE_PNG => @imagecreatefrompng($filePath),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
        default => false,
    };
    if ($src === false) {
        return false;
    }

    $size = min($w, $h);
    $srcX = (int) floor(($w - $size) / 2);
    $srcY = (int) floor(($h - $size) / 2);

    $dst = imagecreatetruecolor(256, 256);
    imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, 256, 256, $size, $size);

    $ok = match ($type) {
        IMAGETYPE_PNG => imagepng($dst, $filePath, 6),
        default => imagejpeg($dst, $filePath, 90),
    };

    imagedestroy($src);
    imagedestroy($dst);
    return $ok;
}

$pdo = Database::directConnection();
$games = $pdo->query('SELECT id, slug, name, icon_path FROM games ORDER BY sort_order ASC')->fetchAll();
$dir = BASE_PATH . '/public/assets/games';
$upd = $pdo->prepare('UPDATE games SET icon_path = :path, updated_at = NOW() WHERE id = :id');

$upgraded = 0;
$squared = 0;

foreach ($games as $g) {
    $slug = (string) $g['slug'];
    $current = (string) ($g['icon_path'] ?? '');
    $isSvg = $current === '' || str_ends_with($current, '.svg');

    if ($isSvg && isset($googlePlayIds[$slug])) {
        $pkg = $googlePlayIds[$slug];
        $html = httpGet('https://play.google.com/store/apps/details?id=' . rawurlencode($pkg));
        if ($html !== null && preg_match('/property="og:image"\s+content="([^"]+)"/', $html, $m) === 1) {
            $img = httpGet($m[1]);
            if ($img !== null) {
                $target = "{$dir}/{$slug}.png";
                file_put_contents($target, $img);
                normalizeToSquare($target);
                $upd->execute(['path' => "/assets/games/{$slug}.png", 'id' => (int) $g['id']]);
                $upgraded++;
                echo "[PLAY] {$slug}\n";
                continue;
            }
        }
    }

    // Pastikan semua file raster lokal yang sudah ada juga berbentuk kotak 1:1
    if (!$isSvg && $current !== '') {
        $abs = BASE_PATH . '/public' . $current;
        if (is_file($abs)) {
            $info = @getimagesize($abs);
            if (is_array($info) && abs($info[0] - $info[1]) > max($info[0], $info[1]) * 0.05) {
                if (normalizeToSquare($abs)) {
                    $squared++;
                    echo "[SQUARE] {$slug} ({$info[0]}x{$info[1]} -> 256x256)\n";
                }
            }
        }
    }
}

echo "Selesai! Ikon Google Play baru: {$upgraded}, dinormalisasi ke kotak 1:1: {$squared}.\n";
