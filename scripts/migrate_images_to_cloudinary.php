<?php

declare(strict_types=1);

/**
 * Script migrasi & backup gambar publik Titip Dulu ke Cloudinary (prioritas utama CDN).
 * - Mengunggah: public/assets/games/*, public/assets/banners/*, public/assets/seo/*,
 *   public/assets/avatars/inkfolk/*, dan storage/listings/*.
 * - TIDAK pernah mengunggah dokumen sensitif (KYC, bukti sengketa, chat, bukti transfer).
 * - Aman dijalankan berulang kali (idempotent, overwrite=true).
 * - Mencatat seluruh file yang sukses diunggah ke storage/cache/cloudinary_manifest.json
 *   sehingga website otomatis memprioritaskan Cloudinary tanpa 404 pada gambar lama.
 *
 * Pemakaian:
 *   php scripts/migrate_images_to_cloudinary.php --test
 *   php scripts/migrate_images_to_cloudinary.php --dry-run
 *   php scripts/migrate_images_to_cloudinary.php
 *   php scripts/migrate_images_to_cloudinary.php --also-s3
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Services\CloudinaryService;
use App\Services\S3StorageService;
use App\Services\UploadService;

$args = $argv ?? [];
$isTest = in_array('--test', $args, true);
$dryRun = in_array('--dry-run', $args, true);
$alsoS3 = in_array('--also-s3', $args, true);
$forceAll = in_array('--force', $args, true);

$cld = new CloudinaryService();
$cfg = $cld->config();

if (!$cfg['enabled']) {
    fwrite(STDERR, "ERROR: Cloudinary belum aktif atau kredensial belum lengkap di .env.\n");
    exit(1);
}

echo "=== Titip Dulu Cloudinary Migrasi & Backup ===\n";
echo "Cloud Name : {$cfg['cloud_name']}\n";
echo "Folder     : {$cfg['folder']}\n";
echo "Transform  : {$cfg['transform']}\n";
echo "Priority   : " . ($cfg['priority'] ? 'ON' : 'OFF') . "\n\n";

$ping = $cld->ping();
echo sprintf("[PING] %s (HTTP %d): %s\n", $ping['ok'] ? 'OK' : 'FAIL', $ping['http_code'], $ping['message']);
if (!$ping['ok']) {
    exit(1);
}

if ($isTest) {
    $tmpPng = tempnam(sys_get_temp_dir(), 'td_cld_');
    // 1x1 PNG transparan minimal
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    file_put_contents($tmpPng, $pngBytes);
    $testKey = '_selftest/ping_' . bin2hex(random_bytes(3)) . '.png';
    $up = $cld->uploadFile($tmpPng, $testKey);
    @unlink($tmpPng);
    if (empty($up['ok'])) {
        fwrite(STDERR, '[UPLOAD TEST] FAIL: ' . (string) ($up['error'] ?? 'unknown') . "\n");
        exit(1);
    }
    echo "[UPLOAD TEST] OK -> {$up['url']} ({$up['bytes']} bytes)\n";
    echo "[DELIVERY URL] " . $cld->deliveryUrl($testKey) . "\n";
    $deleted = $cld->destroy($testKey);
    echo "[CLEANUP TEST] " . ($deleted ? 'OK' : 'WARN') . "\n";
    exit(0);
}

$s3 = $alsoS3 ? new S3StorageService() : null;
if ($s3 !== null && !$s3->isEnabled()) {
    echo "[WARN] --also-s3 diminta tetapi S3/U3 belum aktif/lengkap.\n";
    $s3 = null;
}

$folders = [
    ['dir' => BASE_PATH . '/public/assets/games', 'prefix' => 'games'],
    ['dir' => BASE_PATH . '/public/assets/banners', 'prefix' => 'banners'],
    ['dir' => BASE_PATH . '/public/assets/seo', 'prefix' => 'seo'],
    ['dir' => BASE_PATH . '/public/assets/avatars/inkfolk', 'prefix' => 'avatars/inkfolk'],
    ['dir' => BASE_PATH . '/storage/listings', 'prefix' => 'listings'],
];

$uploaded = 0;
$skipped = 0;
$failed = 0;
$s3Backed = 0;
$newlyUploadedKeys = [];

foreach ($folders as $f) {
    if (!is_dir($f['dir'])) {
        continue;
    }
    $files = scandir($f['dir']) ?: [];
    $dirOk = 0;
    $dirSkip = 0;
    foreach ($files as $name) {
        if ($name === '.' || $name === '..' || str_ends_with(strtolower($name), '.enc')) {
            continue;
        }
        $full = $f['dir'] . '/' . $name;
        if (!is_file($full)) {
            continue;
        }
        $mime = UploadService::detectMime($full, $name);
        if (!str_starts_with($mime, 'image/')) {
            continue;
        }

        $key = $f['prefix'] . '/' . $name;
        if (!$forceAll && $cld->hasUploaded($key)) {
            $skipped++;
            $dirSkip++;
            continue;
        }

        if ($dryRun) {
            $uploaded++;
            $dirOk++;
            continue;
        }

        $res = $cld->uploadFile($full, $key);
        if (!empty($res['ok'])) {
            $uploaded++;
            $dirOk++;
            $newlyUploadedKeys[] = $key;
        } else {
            $failed++;
            echo "  FAIL {$key}: " . (string) ($res['error'] ?? 'unknown') . "\n";
        }

        if ($s3 !== null) {
            $s3Res = $s3->putFile($full, $key, $mime);
            if (!empty($s3Res['ok'])) {
                $s3Backed++;
            }
        }
    }

    echo sprintf("Folder %-18s : uploaded=%d skipped=%d\n", $f['prefix'] . '/', $dirOk, $dirSkip);
}

if (!$dryRun && $newlyUploadedKeys !== []) {
    $cld->markManyUploaded($newlyUploadedKeys);
}

echo sprintf(
    "\nSelesai%s: uploaded=%d | skipped=%d | failed=%d%s\n",
    $dryRun ? ' (DRY-RUN)' : '',
    $uploaded,
    $skipped,
    $failed,
    $s3 !== null ? " | s3_backup={$s3Backed}" : ''
);
exit($failed > 0 ? 1 : 0);
