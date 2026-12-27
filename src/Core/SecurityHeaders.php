<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\SettingService;

final class SecurityHeaders
{
    /**
     * Rute privat ketat yang TIDAK BOLEH memuat script eksternal apa pun (GA4/GTM/Pixel/Custom)
     * demi melindungi data KTP, rekening bank, 2FA, dan panel admin.
     */
    public static function isStrictlyPrivatePath(string $path): bool
    {
        $clean = '/' . ltrim($path, '/');
        foreach ([
            '/admin',
            '/akun/kyc',
            '/akun/keamanan',
            '/akun/rekening',
            '/dompet',
            '/api',
            '/media/kyc',
            '/media/evidence',
            '/media/transfer',
            '/media/chat',
            '/mock-pay',
            '/webhooks',
        ] as $prefix) {
            if ($clean === $prefix || str_starts_with($clean, $prefix . '/')) {
                return true;
            }
        }
        return false;
    }

    public static function isSensitivePath(string $path): bool
    {
        $clean = '/' . ltrim($path, '/');
        foreach ([
            '/admin',
            '/masuk',
            '/daftar',
            '/auth',
            '/akun',
            '/dompet',
            '/pesanan',
            '/pesan-tanya',
            '/checkout',
            '/bayar',
            '/jual',
            '/bantuan-chat',
            '/api',
            '/media/kyc',
            '/media/evidence',
            '/media/transfer',
            '/media/chat',
            '/mock-pay',
            '/webhooks',
        ] as $prefix) {
            if ($clean === $prefix || str_starts_with($clean, $prefix . '/')) {
                return true;
            }
        }
        return false;
    }

    public static function send(): void
    {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

        $rawPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $base = Request::basePath();
        if ($base !== '' && str_starts_with($rawPath, $base)) {
            $rawPath = substr($rawPath, strlen($base)) ?: '/';
        }
        $isSensitive = self::isSensitivePath($rawPath);
        $isStrictlyPrivate = self::isStrictlyPrivatePath($rawPath);
        if ($isSensitive) {
            header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
        }

        try {
            $settings = new SettingService();
            $ga4Id = trim($settings->string('ga4_id', Env::get('GA4_ID')));
            $gtmId = trim($settings->string('gtm_id', Env::get('GTM_ID')));
            $metaPixel = trim($settings->string('meta_pixel_id', Env::get('META_PIXEL_ID')));
            $tiktokPixel = trim($settings->string('tiktok_pixel_id', Env::get('TIKTOK_PIXEL_ID')));
            $hasCustom = trim($settings->string('custom_head_code', '')) !== '' || trim($settings->string('custom_footer_code', '')) !== '';
            $s3PublicUrl = trim($settings->string('s3_public_url', Env::get('S3_PUBLIC_URL', '')));
            $authGoogleEnabled = $settings->bool('auth_google_enabled', false);
            $neonAuthUrl = trim($settings->string('auth_neon_url', '')) ?: Env::get('NEON_AUTH_URL');
            $authMagicEnabled = $settings->bool('auth_magic_link_enabled', true);
            $magicPublishableKey = trim($settings->string('magic_publishable_key', ''));
        } catch (\Throwable) {
            // Fallback aman ke .env jika database sedang down agar tidak memicu fatal error sebelum maintenance page
            $ga4Id = trim(Env::get('GA4_ID'));
            $gtmId = trim(Env::get('GTM_ID'));
            $metaPixel = trim(Env::get('META_PIXEL_ID'));
            $tiktokPixel = trim(Env::get('TIKTOK_PIXEL_ID'));
            $hasCustom = false;
            $s3PublicUrl = trim(Env::get('S3_PUBLIC_URL', ''));
            $authGoogleEnabled = false;
            $neonAuthUrl = Env::get('NEON_AUTH_URL');
            $authMagicEnabled = true;
            $magicPublishableKey = trim(Env::get('MAGIC_PUBLISHABLE_KEY'));
        }

        $scriptParts = ["'self'"];
        $connectParts = ["'self'"];
        $imgParts = ["'self'", 'data:'];
        $frameParts = ["'none'"];

        // Izinkan domain publik S3 / U3 Object Storage pada img-src bila aktif
        if ($s3PublicUrl !== '') {
            $s3Parsed = parse_url($s3PublicUrl);
            if (is_array($s3Parsed) && !empty($s3Parsed['scheme']) && !empty($s3Parsed['host'])) {
                $imgParts[] = $s3Parsed['scheme'] . '://' . $s3Parsed['host'];
            }
        }

        // Neon Auth (jika aktif)
        if ($authGoogleEnabled && $neonAuthUrl !== '') {
            $parsed = parse_url($neonAuthUrl);
            if (is_array($parsed) && !empty($parsed['scheme']) && !empty($parsed['host'])) {
                $connectParts[] = $parsed['scheme'] . '://' . $parsed['host'];
            }
        }

        // Magic.link Email OTP SDK (khusus halaman /masuk dan /daftar saat aktif)
        $isAuthPage = in_array(rtrim($rawPath, '/'), ['/masuk', '/daftar'], true);
        if ($isAuthPage && $authMagicEnabled && $magicPublishableKey !== '') {
            $scriptParts[] = 'https://cdn.jsdelivr.net';
            $connectParts[] = 'https://auth.magic.link';
            $connectParts[] = 'https://api.magic.link';
            $frameSrcParts = ['https://auth.magic.link'];
        } else {
            $frameSrcParts = ["'none'"];
        }

        // GA4 resmi diizinkan di halaman publik & funnel transaksi (bukan rute privat ketat seperti KYC/Admin/Dompet)
        if (!$isStrictlyPrivate && $ga4Id !== '') {
            $scriptParts[] = "'unsafe-inline'";
            $scriptParts[] = 'https://www.googletagmanager.com';
            $connectParts[] = 'https://www.google-analytics.com';
            $connectParts[] = 'https://*.google-analytics.com';
            $connectParts[] = 'https://*.analytics.google.com';
            $connectParts[] = 'https://www.googletagmanager.com';
            $connectParts[] = 'https://stats.g.doubleclick.net';
            $imgParts[] = 'https://www.google-analytics.com';
            $imgParts[] = 'https://*.google-analytics.com';
            $imgParts[] = 'https://www.googletagmanager.com';
            $imgParts[] = 'https://stats.g.doubleclick.net';
        }

        // GTM, Meta Pixel, TikTok Pixel, dan custom script tetap hanya di halaman publik
        if (!$isSensitive) {
            $hasPublicTracking = ($gtmId !== '' || $metaPixel !== '' || $tiktokPixel !== '' || $hasCustom);
            if ($hasPublicTracking && !in_array("'unsafe-inline'", $scriptParts, true)) {
                $scriptParts[] = "'unsafe-inline'";
            }
            if ($gtmId !== '') {
                if (!in_array('https://www.googletagmanager.com', $scriptParts, true)) {
                    $scriptParts[] = 'https://www.googletagmanager.com';
                    $connectParts[] = 'https://www.googletagmanager.com';
                    $imgParts[] = 'https://www.googletagmanager.com';
                }
            }
            if ($metaPixel !== '') {
                $scriptParts[] = 'https://connect.facebook.net';
                $connectParts[] = 'https://www.facebook.com';
                $imgParts[] = 'https://www.facebook.com';
            }
            if ($tiktokPixel !== '') {
                $scriptParts[] = 'https://analytics.tiktok.com';
                $connectParts[] = 'https://analytics.tiktok.com';
                $imgParts[] = 'https://analytics.tiktok.com';
            }
            if ($hasCustom) {
                $scriptParts[] = 'https:';
                $connectParts[] = 'https:';
                $imgParts[] = 'https:';
            }
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            'frame-ancestors ' . implode(' ', $frameParts),
            'frame-src ' . implode(' ', array_unique($frameSrcParts)),
            'img-src ' . implode(' ', array_unique($imgParts)),
            "font-src 'self' https://fonts.gstatic.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            'script-src ' . implode(' ', array_unique($scriptParts)),
            'connect-src ' . implode(' ', array_unique($connectParts)),
        ]);

        header('Content-Security-Policy: ' . $csp);

        if (Env::isProduction()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
