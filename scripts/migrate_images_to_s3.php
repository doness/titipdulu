<?php

declare(strict_types=1);

/**
 * Script migrasi gambar publik Titip Dulu ke S3 / U3 Altare Object Storage.
 * - Mengunggah: public/assets/games/*, public/assets/banners/*, public/assets/seo/*, storage/listings/*.
 * - TIDAK pernah mengunggah dokumen sensitif (KYC, bukti sengketa, chat).
 * - Aman dijalankan berulang kali (idempotent).
 * - Otomatis mengecek HTTP 200 pada Public Address sebelum mengalihkan URL di database.
 *
 * Pemakaian:
 *   php scripts/migrate_images_to_s3.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Database;
use App\Services\S3StorageService;
use App\Services\UploadService;

$s3 = new S3StorageService();
$cfg = $s3->config();

if (!$cfg['enabled']) {
    fwrite(STDERR, "ERROR: Konfigurasi S3/U3 belum aktif atau belum lengkap di .env / /admin/settings.\n");
    exit(1);
}

echo "Target S3/U3 : {$cfg['endpoint']} (bucket: {$cfg['bucket']}, region: {$cfg['region']})\n";
echo "Public URL   : {$cfg['public_url']}\n\n";

$folders = [
    ['dir' => BASE_PATH . '/public/assets/games', 'prefix' => 'games'],
    ['dir' => BASE_PATH . '/public/assets/banners', 'prefix' => 'banners'],
    ['dir' => BASE_PATH . '/public/assets/seo', 'prefix' => 'seo'],
    ['dir' => BASE_PATH . '/public/assets/avatars/inkfolk', 'prefix' => 'avatars/inkfolk'],
    ['dir' => BASE_PATH . '/storage/listings', 'prefix' => 'listings'],
];

$uploaded = 0;
$failed = 0;

foreach ($folders as $f) {
    if (!is_dir($f['dir'])) {
        continue;
    }
    $files = scandir($f['dir']) ?: [];
    $dirOk = 0;
    foreach ($files as $name) {
        if ($name === '.' || $name === '..' || str_ends_with($name, '.enc')) {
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
        $res = $s3->putFile($full, $key, $mime);
        if (!empty($res['ok'])) {
            $uploaded++;
            $dirOk++;
        } else {
            $failed++;
            echo "  FAIL {$key}: " . (string) ($res['error'] ?? 'unknown') . "\n";
        }
    }
    echo "Folder {$f['prefix']}/ : {$dirOk} file terunggah\n";
}

echo "\nTotal terunggah: {$uploaded} | Gagal: {$failed}\n";

// Cek apakah Public Address sudah terbuka (HTTP 200) sebelum mengubah URL di database
$probeUrl = $s3->publicUrl('games/mobile-legends.png');
$ch = curl_init($probeUrl);
curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
curl_exec($ch);
$probeCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Uji akses publik ({$probeUrl}) -> HTTP {$probeCode}\n";

if ($probeCode !== 200) {
    echo "\nPERINGATAN AMAN: Public Address masih mengembalikan HTTP {$probeCode} (belum Public).\n";
    echo "Seluruh {$uploaded} file SUDAH tersimpan di bucket '{$cfg['bucket']}', namun URL di database\n";
    echo "BELUM dialihkan agar gambar website tidak rusak. Aktifkan Public Access untuk bucket\n";
    echo "'{$cfg['bucket']}' di dashboard U3 Altare, lalu jalankan ulang:\n";
    echo "  php scripts/migrate_images_to_s3.php\n";
    exit(0);
}

// Public Access sudah HTTP 200 -> alihkan URL di database secara aman
$pdo = Database::connection();
$pub = $cfg['public_url'];

$gUpdated = (int) $pdo->exec("
    UPDATE games
    SET icon_path = '{$pub}/games/' || SUBSTRING(icon_path FROM '/assets/games/(.+)$'),
        updated_at = NOW()
    WHERE icon_path LIKE '/assets/games/%'
");

$bUpdated = (int) $pdo->exec("
    UPDATE hero_banners
    SET image_path = '{$pub}/banners/' || SUBSTRING(image_path FROM '/assets/banners/(.+)$'),
        updated_at = NOW()
    WHERE image_path LIKE '/assets/banners/%'
");

$lUpdated = (int) $pdo->exec("
    UPDATE listing_images
    SET file_path = 's3:' || file_path
    WHERE file_path LIKE 'listings/%'
");

echo "\nDB MIGRASI SELESAI: games={$gUpdated}, hero_banners={$bUpdated}, listing_images={$lUpdated}\n";
