<?php

declare(strict_types=1);

/**
 * Seed akun admin (mimin / ohmimin), akun penjual demo (demo / demo123),
 * dan beberapa listing demo (termasuk pilot Ingress) untuk keperluan testing UI/UX lokal.
 *
 * Penggunaan: php scripts/seed_demo.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Totp;
use App\Repositories\GameRepository;
use App\Repositories\ListingRepository;
use App\Repositories\WalletRepository;

$pdo = Database::directConnection();
$walletRepo = new WalletRepository($pdo);
$gameRepo = new GameRepository($pdo);
$listingRepo = new ListingRepository($pdo);

// 1. Seed Admin: mimin / ohmimin
$adminEmail = 'mimin@titipdulu.com';
$adminStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
$adminStmt->execute(['email' => $adminEmail]);
$adminId = $adminStmt->fetchColumn();

$totpSecret = Totp::generateSecret();
$adminHash = password_hash('ohmimin', PASSWORD_ARGON2ID);

if ($adminId === false) {
    $ins = $pdo->prepare("
        INSERT INTO users (
            name, email, password_hash, role, kyc_status,
            bank_name, bank_account_number, bank_account_name,
            totp_secret, totp_enabled, age_confirmed_at, terms_accepted_at
        ) VALUES (
            'Mimin Admin', :email, :hash, 'admin', 'verified',
            'BCA', '8800112233', 'Mimin Admin',
            :totp, FALSE, NOW(), NOW()
        )
        RETURNING id
    ");
    $ins->execute([
        'email' => $adminEmail,
        'hash' => $adminHash,
        'totp' => Crypto::encrypt($totpSecret),
    ]);
    $adminId = (int) $ins->fetchColumn();
    $walletRepo->createForUser($adminId);
    echo "[OK] Akun admin dibuat: username 'mimin' ({$adminEmail}) / password 'ohmimin'\n";
    echo "     TOTP Secret: {$totpSecret}\n";
} else {
    $adminId = (int) $adminId;
    $upd = $pdo->prepare("
        UPDATE users
        SET password_hash = :hash, role = 'admin', kyc_status = 'verified',
            totp_enabled = FALSE, failed_login_attempts = 0, locked_until = NULL, updated_at = NOW()
        WHERE id = :id
    ");
    $upd->execute(['hash' => $adminHash, 'id' => $adminId]);
    $walletRepo->createForUser($adminId);
    echo "[OK] Akun admin diperbarui: username 'mimin' ({$adminEmail}) / password 'ohmimin'\n";
}

// 2. Seed User Demo: demo / demo123 (penjual terverifikasi)
$demoEmail = 'demo@titipdulu.com';
$demoStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
$demoStmt->execute(['email' => $demoEmail]);
$demoId = $demoStmt->fetchColumn();
$demoHash = password_hash('demo123', PASSWORD_ARGON2ID);

if ($demoId === false) {
    $ins = $pdo->prepare("
        INSERT INTO users (
            name, email, password_hash, role, kyc_status,
            bank_name, bank_account_number, bank_account_name,
            age_confirmed_at, terms_accepted_at
        ) VALUES (
            'Demo Penjual', :email, :hash, 'seller', 'verified',
            'BCA', '1234567890', 'Demo Penjual',
            NOW(), NOW()
        )
        RETURNING id
    ");
    $ins->execute(['email' => $demoEmail, 'hash' => $demoHash]);
    $demoId = (int) $ins->fetchColumn();
    $walletRepo->createForUser($demoId);
    echo "[OK] Akun demo dibuat: username 'demo' ({$demoEmail}) / password 'demo123'\n";
} else {
    $demoId = (int) $demoId;
    $upd = $pdo->prepare("
        UPDATE users
        SET password_hash = :hash, role = 'seller', kyc_status = 'verified',
            failed_login_attempts = 0, locked_until = NULL, updated_at = NOW()
        WHERE id = :id
    ");
    $upd->execute(['hash' => $demoHash, 'id' => $demoId]);
    $walletRepo->createForUser($demoId);
    echo "[OK] Akun demo diperbarui: username 'demo' ({$demoEmail}) / password 'demo123'\n";
}

// 3. Seed Demo Listings dari user demo (idempotent berdasarkan judul)
$demoListings = [
    [
        'game_slug' => 'ingress',
        'type' => 'item',
        'title' => '500 XMP Burster Level 8 siap drop Jakarta Selatan',
        'description' => "Stok 500 XMP Burster Level 8 hasil farming pribadi, bukan item store.\nSerah terima lewat 5 Capsule di area Senayan atau Blok M sore hari setelah pembayaran dikonfirmasi.\nPastikan ruang inventory kamu cukup minimal 500 slot sebelum bertemu.",
        'price' => 75000,
        'delivery_method' => 'drop_at_location',
        'city' => 'Jakarta Selatan',
        'attributes' => [
            'item_type' => 'xmp',
            'level' => '8',
            'rarity' => 'common',
            'quantity' => 500,
            'faction' => 'enlightened',
            'city' => 'Jakarta Selatan',
            'meeting_note' => 'Area Senayan / Blok M, Senin sampai Sabtu pukul 17.00 sampai 20.00 WIB.',
        ],
    ],
    [
        'game_slug' => 'ingress',
        'type' => 'item',
        'title' => '25 Very Rare Portal Shield siap drop Bandung',
        'description' => "Paket 25 Portal Shield Very Rare dalam 1 Capsule.\nBisa ketemuan di area Dago atau Braga akhir pekan. Koordinasi titik temu lewat chat pesanan.",
        'price' => 110000,
        'delivery_method' => 'drop_at_location',
        'city' => 'Bandung',
        'attributes' => [
            'item_type' => 'portal_shield',
            'rarity' => 'very_rare',
            'quantity' => 25,
            'faction' => 'resistance',
            'city' => 'Bandung',
            'meeting_note' => 'Area Dago / Braga, Sabtu dan Minggu siang.',
        ],
    ],
    [
        'game_slug' => 'mobile-legends',
        'type' => 'item',
        'title' => 'Gift Skin Collector Ling (Original Server Indonesia)',
        'description' => "Pengiriman skin melalui fitur Gift resmi di dalam game.\nSetelah pembayaran masuk, saya akan menambahkan akun kamu dan mengirim sesuai antrean pertemanan.\nTulis UID dan server dengan benar saat checkout.",
        'price' => 350000,
        'delivery_method' => 'gift',
        'city' => null,
        'attributes' => [
            'item_name' => 'Skin Collector Ling',
            'category' => 'skin',
            'server_region' => 'Indonesia',
            'quantity' => 1,
        ],
    ],
    [
        'game_slug' => 'mobile-legends',
        'type' => 'akun',
        'title' => 'Akun Mythical Glory 65 Bintang, 120 Skin, All Unbind',
        'description' => "Akun pribadi terawat sejak season awal. Total 120 skin termasuk beberapa Epic Limited dan Collector.\nSemua bind pihak ketiga sudah dilepas, siap pindah email dan ganti kata sandi saat serah terima.",
        'price' => 1250000,
        'delivery_method' => 'account_credentials',
        'city' => null,
        'attributes' => [
            'item_name' => 'Akun Mythical Glory 120 Skin',
            'category' => 'akun',
            'server_region' => 'Indonesia',
            'quantity' => 1,
        ],
    ],
    [
        'game_slug' => 'roblox',
        'type' => 'item',
        'title' => 'Kitsune Fruit Blox Fruits (Trade In-Game)',
        'description' => "Item Kitsune Fruit siap trade di Second Sea atau Third Sea.\nPastikan kamu punya buah tumbal yang cukup untuk selisih nilai trade di dalam game.",
        'price' => 95000,
        'delivery_method' => 'in_game_trade',
        'city' => null,
        'attributes' => [
            'item_name' => 'Kitsune Fruit',
            'category' => 'in_game_item',
            'server_region' => 'Blox Fruits',
            'quantity' => 1,
        ],
    ],
    [
        'game_slug' => 'ragnarok-origin',
        'type' => 'item',
        'title' => 'Card MVP Eddga Server Prontera-1',
        'description' => "Card MVP Eddga bersih hasil hunt guild di server Prontera-1.\nSerah terima melalui trade in-game setelah uang masuk ke rekening bersama.",
        'price' => 450000,
        'delivery_method' => 'in_game_trade',
        'city' => null,
        'attributes' => [
            'item_name' => 'Card MVP Eddga',
            'category' => 'card',
            'server_region' => 'Prontera-1',
            'quantity' => 1,
        ],
    ],
];

$createdCount = 0;
foreach ($demoListings as $item) {
    $game = $gameRepo->findBySlug($item['game_slug']);
    if ($game === null) {
        continue;
    }

    $exists = $pdo->prepare('SELECT id FROM listings WHERE seller_id = :sid AND title = :title AND status <> \'deleted\' LIMIT 1');
    $exists->execute(['sid' => $demoId, 'title' => $item['title']]);
    if ($exists->fetchColumn() !== false) {
        continue;
    }

    $listingRepo->create([
        'seller_id' => $demoId,
        'game_id' => $game['id'],
        'type' => $item['type'],
        'title' => $item['title'],
        'description' => $item['description'],
        'price' => $item['price'],
        'delivery_method' => $item['delivery_method'],
        'attributes' => $item['attributes'],
        'city' => $item['city'],
        'ownership_declared' => true,
        'status' => 'active',
    ]);
    $createdCount++;
}

echo "[OK] Demo listing ditambahkan: {$createdCount} produk baru dari user 'demo'.\n";
