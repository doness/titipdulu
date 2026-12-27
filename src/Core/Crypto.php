<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Enkripsi at-rest untuk kredensial akun game dan secret sensitif menggunakan libsodium secretbox.
 */
final class Crypto
{
    private static function key(): string
    {
        $raw = Env::get('APP_KEY');
        if ($raw === '') {
            throw new RuntimeException('APP_KEY belum dikonfigurasi.');
        }

        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded !== false && strlen($decoded) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
                return $decoded;
            }
            if ($decoded !== false) {
                return hash('sha256', $decoded, true);
            }
        }

        return hash('sha256', $raw, true);
    }

    public static function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plaintext, $nonce, self::key());
        return base64_encode($nonce . $cipher);
    }

    public static function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Data terenkripsi tidak valid.');
        }

        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, self::key());

        if ($plain === false) {
            throw new RuntimeException('Gagal mendekripsi data.');
        }

        return $plain;
    }
}
