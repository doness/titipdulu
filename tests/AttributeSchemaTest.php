<?php

declare(strict_types=1);

/**
 * Pengujian validasi dinamis attribute_schema per game (khususnya pilot Ingress dan Mobile Legends).
 *
 * Penggunaan: php tests/AttributeSchemaTest.php
 */

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Repositories\GameRepository;
use App\Services\AttributeSchemaService;

function assertTrue(bool $cond, string $label): void
{
    if (!$cond) {
        fwrite(STDERR, "[GAGAL] {$label}\n");
        exit(1);
    }
    echo "[OK] {$label}\n";
}

$gamesRepo = new GameRepository();
$validator = new AttributeSchemaService();

$ingress = $gamesRepo->findBySlug('ingress');
assertTrue(is_array($ingress), 'Game pilot Ingress ditemukan di database');

// 1. Ingress XMP valid (level wajib dan diisi, city wajib dan diisi, drop_at_location)
$res1 = $validator->validate($ingress, 'item', 'drop_at_location', [
    'item_type' => 'xmp',
    'level' => '8',
    'rarity' => 'very_rare',
    'quantity' => '200',
    'faction' => 'enlightened',
    'city' => 'Jakarta Selatan',
    'meeting_note' => 'Area Senayan akhir pekan',
]);
assertTrue($res1['ok'] === true && $res1['city'] === 'Jakarta Selatan', 'Ingress XMP Level 8 valid diterima');

// 2. Ingress XMP tanpa level harus ditolak (required_when)
$res2 = $validator->validate($ingress, 'item', 'drop_at_location', [
    'item_type' => 'xmp',
    'level' => '',
    'rarity' => 'common',
    'quantity' => '100',
    'faction' => 'resistance',
    'city' => 'Bandung',
]);
assertTrue($res2['ok'] === false && isset($res2['errors']['attr_level']), 'Ingress XMP tanpa level ditolak');

// 3. Ingress Portal Shield tanpa level harus diterima
$res3 = $validator->validate($ingress, 'item', 'drop_at_location', [
    'item_type' => 'portal_shield',
    'level' => '',
    'rarity' => 'very_rare',
    'quantity' => '25',
    'faction' => 'any',
    'city' => 'Surabaya',
]);
assertTrue($res3['ok'] === true, 'Ingress Portal Shield tanpa level diterima');

// 4. Ingress tanpa kota harus ditolak
$res4 = $validator->validate($ingress, 'item', 'drop_at_location', [
    'item_type' => 'portal_shield',
    'rarity' => 'rare',
    'quantity' => '10',
    'faction' => 'any',
    'city' => '',
]);
assertTrue($res4['ok'] === false && isset($res4['errors']['attr_city']), 'Ingress tanpa kota ditolak');

// 5. Ingress dengan delivery_method selain drop_at_location atau tipe akun harus ditolak
$res5 = $validator->validate($ingress, 'akun', 'account_credentials', [
    'item_type' => 'other',
    'rarity' => 'common',
    'quantity' => '1',
    'faction' => 'any',
    'city' => 'Jakarta',
]);
assertTrue($res5['ok'] === false && isset($res5['errors']['delivery_method']), 'Ingress menolak tipe akun / delivery selain drop_at_location');

// 6. Mobile Legends item gift valid, dan tipe item dengan account_credentials ditolak
$ml = $gamesRepo->findBySlug('mobile-legends');
assertTrue(is_array($ml), 'Game Mobile Legends ditemukan di database');

$res6 = $validator->validate($ml, 'item', 'gift', [
    'item_name' => 'Skin Collector Ling',
    'category' => 'skin',
    'server_region' => 'Indonesia',
    'quantity' => '1',
]);
assertTrue($res6['ok'] === true, 'Mobile Legends item gift valid diterima');

$res7 = $validator->validate($ml, 'item', 'account_credentials', [
    'item_name' => 'Skin Collector Ling',
    'category' => 'skin',
    'server_region' => 'Indonesia',
    'quantity' => '1',
]);
assertTrue($res7['ok'] === false && isset($res7['errors']['delivery_method']), 'Mobile Legends item tidak boleh pakai account_credentials');

echo "SEMUA UJI ATTRIBUTE SCHEMA FASE 2 LULUS.\n";
exit(0);
