<?php

declare(strict_types=1);

/**
 * Pengujian otomatis sensor anti-bypass WA, Telegram, nomor HP, ejaan angka Indonesia,
 * dan perlindungan agar nominal Rupiah (misal Rp 150.000) tidak ikut tersensor.
 */

require_once dirname(__DIR__) . '/src/Core/Bootstrap.php';

use App\Services\ChatService;

$failures = 0;

$mustCensor = [
    'Nomor WA normal' => 'Chat ke 081234567890 ya gan',
    'Nomor WA berspasi' => 'Hubungi 0 8 1 2 3 4 5 6 7 8 9 0',
    'Nomor WA huruf O' => 'Ini nomorku o812-3456-7890',
    'Nomor WA +62' => 'Lanjut di +62 812.3456.7890',
    'Ejaan angka Indonesia' => 'Nomor saya kosong delapan satu dua tiga empat lima',
    'Campuran angka ejaan' => 'Hubungi nol 8 satu dua tiga empat',
    'Link wa.me' => 'Klik wa.me/6281234567890',
    'Link t.me Telegram' => 'Chat t.me/seller_game99',
    'ID Telegram' => 'Add id telegram budigamer99',
    'Variasi w.a' => 'Lanjut w.a budistore88',
    'Handle @username' => 'DM aja ke @toko_akun_indo',
    'Nomor rekening 10 digit' => 'Transfer ke 1234567890 aja biar cepat',
];

foreach ($mustCensor as $label => $input) {
    [$out, $changed] = ChatService::censorContacts($input);
    if ($changed && str_contains($out, '[kontak disensor]')) {
        echo "[PASS] {$label} -> {$out}\n";
    } else {
        echo "[FAIL] {$label} tidak tersensor: {$out}\n";
        $failures++;
    }
}

$mustAllow = [
    'Nominal harga Rp 150.000' => 'Harganya Rp 150.000 sudah termasuk biaya rekber',
    'Nominal harga Rp 1.500.000' => 'Total bayar Rp 1.500.000 via QRIS',
    'Pesan normal serah terima' => 'Saya sudah kirim item ke nickname BudiPro, silakan cek di inventory.',
    'Jumlah item biasa' => 'Total 500 XMP level 8 siap drop di Jakarta Selatan jam 19.00',
];

foreach ($mustAllow as $label => $input) {
    [$out, $changed] = ChatService::censorContacts($input);
    if (!$changed && $out === $input) {
        echo "[PASS] {$label} tetap aman\n";
    } else {
        echo "[FAIL] {$label} salah tersensor: {$out}\n";
        $failures++;
    }
}

if ($failures > 0) {
    fwrite(STDERR, "\nCHAT CENSOR TEST GAGAL: {$failures} kasus gagal.\n");
    exit(1);
}

echo "\nSEMUA 16 PENGUJIAN SENSOR WA/TELEGRAM/ANGKA LULUS!\n";
