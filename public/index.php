<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Core/Bootstrap.php';

use App\Controllers\AdController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\KycController;
use App\Controllers\ListingController;
use App\Controllers\MediaController;
use App\Controllers\OrderController;
use App\Controllers\PageController;
use App\Controllers\PaymentWebhookController;
use App\Controllers\ProgrammaticSeoController;
use App\Controllers\SeoController;
use App\Controllers\StoreController;
use App\Controllers\SupportController;
use App\Controllers\WalletController;
use App\Core\Copy;
use App\Core\DatabaseUnavailableException;
use App\Core\Env;
use App\Core\Logger;
use App\Core\MaintenanceResponse;
use App\Core\Request;
use App\Core\Router;
use App\Core\SecurityHeaders;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\SettingService;

try {
    $rawUriPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $baseReqPath = Request::basePath();
    if ($baseReqPath !== '' && str_starts_with($rawUriPath, $baseReqPath)) {
        $rawUriPath = substr($rawUriPath, strlen($baseReqPath)) ?: '/';
    }

    // Fast path untuk gambar listing publik: lewati SecurityHeaders DB & Session agar hemat kuota DB
    $isPublicListingMedia = str_starts_with($rawUriPath, '/media/listing/');
    if ($isPublicListingMedia) {
        header('X-Content-Type-Options: nosniff');
    } else {
        SecurityHeaders::send();
        Session::start();

        $preferredLang = Session::get('td_lang') ?? ($_COOKIE['td_lang'] ?? 'id');
        Copy::setLang(is_string($preferredLang) ? $preferredLang : 'id');

        (new SettingService())->hydrateCopyVars();
    }

    $router = new Router();

    // Halaman publik, Multi-bahasa, Programmatic SEO & Sitemap
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/lang/{code}', [SeoController::class, 'switchLang']);
    $router->get('/katalog', [PageController::class, 'catalog']);
    $router->get('/panduan', [ProgrammaticSeoController::class, 'guideIndex']);
    $router->get('/panduan/{slug}', [ProgrammaticSeoController::class, 'guideShow']);
    $router->get('/rekber/{game}/{city}', [ProgrammaticSeoController::class, 'gameCityLanding']);
    $router->get('/game/ingress/kota/{city}', [ProgrammaticSeoController::class, 'ingressCityLanding']);
    $router->get('/game/{slug}/{intent}', [ProgrammaticSeoController::class, 'gameIntentLanding']);
    $router->get('/game/{slug}', [ProgrammaticSeoController::class, 'gameLanding']);
    $router->get('/api/search-suggest', [ListingController::class, 'searchSuggest']);
    $router->get('/jelajah', [ListingController::class, 'browse']);
    $router->get('/listing/{id}', [ListingController::class, 'show']);
    $router->get('/listing/{id}/chat', [ListingController::class, 'chat'], [AuthMiddleware::class]);
    $router->post('/listing/{id}/chat', [ListingController::class, 'sendChat'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/listing/{id}/lapor', [ListingController::class, 'report'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/cara-kerja', [PageController::class, 'howItWorks']);
    $router->get('/faq', [PageController::class, 'faq']);
    $router->get('/biaya', [PageController::class, 'fees']);
    $router->get('/kontak', [SupportController::class, 'showContact']);
    $router->post('/kontak', [SupportController::class, 'submitContact'], [CsrfMiddleware::class]);
    $router->get('/bantuan-chat', [PageController::class, 'supportChat']);
    $router->get('/syarat-ketentuan', [PageController::class, 'terms']);
    $router->get('/kebijakan-privasi', [PageController::class, 'privacy']);
    $router->get('/kebijakan-cookie', [PageController::class, 'cookies']);
    $router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
    $router->get('/sitemap-core.xml', [SeoController::class, 'sitemapCore']);
    $router->get('/sitemap-games.xml', [SeoController::class, 'sitemapGames']);
    $router->get('/sitemap-cities.xml', [SeoController::class, 'sitemapCities']);
    $router->get('/sitemap-listings.xml', [SeoController::class, 'sitemapListings']);
    $router->get('/go/banner/{id}', [AdController::class, 'trackBannerClick']);

    // Live Chat Bantuan Widget API
    $router->post('/api/support-chat/start', [SupportController::class, 'startChat']);
    $router->get('/api/support-chat/messages', [SupportController::class, 'listChatMessages']);
    $router->post('/api/support-chat/send', [SupportController::class, 'sendChatMessage']);

    // Media ber-otorisasi dari storage/
    $router->get('/media/listing/{id}', [MediaController::class, 'listingImage']);
    $router->get('/media/kyc/{id}/{type}', [MediaController::class, 'kycImage'], [AuthMiddleware::class]);
    $router->get('/media/evidence/{code}/{idx}', [MediaController::class, 'orderEvidence'], [AuthMiddleware::class]);
    $router->get('/media/chat/{id}', [MediaController::class, 'chatImage'], [AuthMiddleware::class]);
    $router->get('/media/transfer/{id}', [MediaController::class, 'transferProof'], [AuthMiddleware::class]);

    // Webhook BorderPay (GET untuk ping/verifikasi URL, POST untuk callback transaksi tanpa CSRF)
    $router->get('/webhooks/borderpay', [PaymentWebhookController::class, 'borderpayPing']);
    $router->post('/webhooks/borderpay', [PaymentWebhookController::class, 'borderpay']);
    $router->get('/mock-pay/{reference}', [PaymentWebhookController::class, 'showMockPay'], [AuthMiddleware::class]);
    $router->post('/mock-pay/{reference}', [PaymentWebhookController::class, 'processMockPay'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Profil Penjual Publik (/toko/{username})
    $router->get('/toko/{username}', [StoreController::class, 'show']);

    // Autentikasi
    $router->get('/masuk', [AuthController::class, 'showLogin']);
    $router->post('/masuk', [AuthController::class, 'login'], [CsrfMiddleware::class]);
    $router->post('/masuk/magic-link', [AuthController::class, 'requestMagicLogin'], [CsrfMiddleware::class]);
    $router->get('/lupa-sandi', [AuthController::class, 'showForgotPassword']);
    $router->post('/lupa-sandi', [AuthController::class, 'requestForgotPassword'], [CsrfMiddleware::class]);
    $router->get('/reset-sandi', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-sandi', [AuthController::class, 'submitResetPassword'], [CsrfMiddleware::class]);
    $router->get('/masuk/2fa', [AuthController::class, 'showVerify2fa']);
    $router->post('/masuk/2fa', [AuthController::class, 'verify2fa'], [CsrfMiddleware::class]);
    $router->get('/daftar', [AuthController::class, 'showRegister']);
    $router->post('/daftar', [AuthController::class, 'register'], [CsrfMiddleware::class]);
    $router->post('/daftar/magic-link', [AuthController::class, 'requestMagicRegister'], [CsrfMiddleware::class]);
    $router->get('/auth/magic', [AuthController::class, 'consumeMagicLink']);
    $router->post('/auth/magic-otp/verify', [AuthController::class, 'verifyMagicOtp'], [CsrfMiddleware::class]);
    $router->get('/auth/google', [AuthController::class, 'googleRedirect']);
    $router->get('/auth/google/callback', [AuthController::class, 'googleCallback']);
    $router->get('/auth/google/complete', [AuthController::class, 'showGoogleComplete']);
    $router->post('/auth/google/complete', [AuthController::class, 'googleComplete'], [CsrfMiddleware::class]);
    $router->post('/keluar', [AuthController::class, 'logout'], [CsrfMiddleware::class]);

    // Area akun, keamanan 2FA, rekening bank/e-wallet, KYC, kelola listing, pesanan, dan dompet
    $router->get('/akun', [AuthController::class, 'account'], [AuthMiddleware::class]);
    $router->get('/akun/keamanan', [AuthController::class, 'security'], [AuthMiddleware::class]);
    $router->post('/akun/keamanan/profil', [AuthController::class, 'updateProfile'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/akun/keamanan/sandi', [AuthController::class, 'updatePassword'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/akun/keamanan/2fa/aktifkan', [AuthController::class, 'enable2fa'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/akun/keamanan/2fa/nonaktifkan', [AuthController::class, 'disable2fa'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/akun/rekening', [AuthController::class, 'payoutAccounts'], [AuthMiddleware::class]);
    $router->post('/akun/rekening/tambah', [AuthController::class, 'storePayoutAccount'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/akun/rekening/{id}/ubah', [AuthController::class, 'updatePayoutAccount'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/akun/rekening/{id}/utama', [AuthController::class, 'setPrimaryPayoutAccount'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/akun/rekening/{id}/hapus', [AuthController::class, 'deletePayoutAccount'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/akun/kyc', [KycController::class, 'showForm'], [AuthMiddleware::class]);
    $router->post('/akun/kyc', [KycController::class, 'submit'], [AuthMiddleware::class, CsrfMiddleware::class]);

    $router->get('/jual', [ListingController::class, 'sellerIndex'], [AuthMiddleware::class]);
    $router->get('/jual/baru', [ListingController::class, 'createForm'], [AuthMiddleware::class]);
    $router->post('/jual/baru', [ListingController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/jual/{id}/edit', [ListingController::class, 'editForm'], [AuthMiddleware::class]);
    $router->post('/jual/{id}/edit', [ListingController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/jual/{id}/hapus', [ListingController::class, 'delete'], [AuthMiddleware::class, CsrfMiddleware::class]);

    $router->get('/checkout/{listing_id}', [OrderController::class, 'showCheckout'], [AuthMiddleware::class]);
    $router->post('/checkout/{listing_id}', [OrderController::class, 'storeCheckout'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/bayar/{code}', [OrderController::class, 'showPay'], [AuthMiddleware::class]);
    $router->post('/bayar/{code}/metode', [OrderController::class, 'selectPayMethod'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/api/pesanan/{code}/cek-bayar', [OrderController::class, 'checkPayStatus'], [AuthMiddleware::class]);
    $router->post('/api/notifikasi/baca-semua', [OrderController::class, 'markNotificationsRead'], [AuthMiddleware::class, CsrfMiddleware::class]);

    $router->get('/pesanan', [OrderController::class, 'index'], [AuthMiddleware::class]);
    $router->get('/pesan-tanya', [ListingController::class, 'inquiriesIndex'], [AuthMiddleware::class]);
    $router->get('/pesanan/{code}', [OrderController::class, 'show'], [AuthMiddleware::class]);
    $router->post('/pesanan/{code}/kirim', [OrderController::class, 'deliver'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/pesanan/{code}/kredensial', [OrderController::class, 'revealCredentials'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/pesanan/{code}/konfirmasi', [OrderController::class, 'confirm'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/pesanan/{code}/batal', [OrderController::class, 'cancel'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/pesanan/{code}/chat', [OrderController::class, 'sendChat'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/pesanan/{code}/ulasan', [OrderController::class, 'submitReview'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/pesanan/{code}/sengketa', [OrderController::class, 'openDispute'], [AuthMiddleware::class, CsrfMiddleware::class]);

    $router->get('/dompet', [WalletController::class, 'index'], [AuthMiddleware::class]);
    $router->post('/dompet/tarik', [WalletController::class, 'withdraw'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Portal Iklan & Boost Listing Penjual
    $router->get('/iklan', [AdController::class, 'index'], [AuthMiddleware::class]);
    $router->post('/iklan/transfer-dompet', [AdController::class, 'transferFromWallet'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/iklan/topup', [AdController::class, 'createTopup'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/iklan/topup/{id}', [AdController::class, 'showTopup'], [AuthMiddleware::class]);
    $router->get('/api/iklan/topup/{id}/cek', [AdController::class, 'checkTopupStatus'], [AuthMiddleware::class]);
    $router->post('/iklan/kampanye', [AdController::class, 'createCampaign'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/iklan/kampanye/{id}/henti', [AdController::class, 'stopCampaign'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Panel Admin lengkap (wajib role admin + 2FA TOTP)
    $router->get('/admin', [AdminController::class, 'dashboard'], [AdminMiddleware::class]);
    $router->get('/admin/games', [AdminController::class, 'gamesIndex'], [AdminMiddleware::class]);
    $router->get('/admin/banners', [AdminController::class, 'bannersIndex'], [AdminMiddleware::class]);
    $router->post('/admin/banners/simpan', [AdminController::class, 'saveBanner'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/banners/{id}/simpan', [AdminController::class, 'saveBanner'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/banners/{id}/toggle', [AdminController::class, 'toggleBanner'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/games/simpan', [AdminController::class, 'saveGame'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/games/{id}/simpan', [AdminController::class, 'saveGame'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/games/{id}/toggle', [AdminController::class, 'toggleGame'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/pengguna', [AdminController::class, 'usersIndex'], [AdminMiddleware::class]);
    $router->post('/admin/pengguna/tambah-admin', [AdminController::class, 'createAdmin'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/pengguna/bulk-status', [AdminController::class, 'bulkToggleUsers'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/pengguna/{id}/edit', [AdminController::class, 'updateUser'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/pengguna/{id}/toggle', [AdminController::class, 'toggleUser'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/pengguna/{id}/tier', [AdminController::class, 'updateUserTier'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/listing', [AdminController::class, 'listingsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/listing/{id}/status', [AdminController::class, 'updateListingStatus'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/iklan', [AdminController::class, 'adsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/iklan/{id}/henti', [AdminController::class, 'stopAdCampaign'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/tier-badge', [AdminController::class, 'tierBadgeIndex'], [AdminMiddleware::class]);
    $router->post('/admin/tier-badge/flags', [AdminController::class, 'saveTierBadgeFlags'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/tier-badge/tier/{id}', [AdminController::class, 'updateTierPlan'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/tier-badge/recalc', [AdminController::class, 'recalculateSellerTiers'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/tier-badge/override', [AdminController::class, 'overrideSellerTier'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/tier-badge/badge/{id}/toggle', [AdminController::class, 'toggleBadge'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/tier-badge/badge/assign', [AdminController::class, 'assignManualBadge'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/tier-badge/badge/revoke', [AdminController::class, 'revokeManualBadge'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/kyc', [AdminController::class, 'kycIndex'], [AdminMiddleware::class]);
    $router->post('/admin/kyc/{id}/review', [AdminController::class, 'kycReview'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/penarikan', [AdminController::class, 'withdrawalsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/penarikan/{id}/approve', [AdminController::class, 'approveWithdrawal'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/penarikan/{id}/tolak', [AdminController::class, 'rejectWithdrawal'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/penarikan/{id}/bayar', [AdminController::class, 'markWithdrawalPaid'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/sengketa', [AdminController::class, 'disputesIndex'], [AdminMiddleware::class]);
    $router->post('/admin/sengketa/{id}/putuskan', [AdminController::class, 'resolveDispute'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/chat-pesanan', [AdminController::class, 'orderChatsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/chat-pesanan/purge', [AdminController::class, 'purgeOrderChats'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/chat-pesanan/{code}/export', [AdminController::class, 'exportOrderChat'], [AdminMiddleware::class]);
    $router->get('/admin/chat-tanya/{listingId}/{buyerId}/export', [AdminController::class, 'exportInquiryChat'], [AdminMiddleware::class]);
    $router->get('/admin/laporan', [AdminController::class, 'reportsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/laporan/{id}/review', [AdminController::class, 'reviewReport'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/settings', [AdminController::class, 'settingsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/settings', [AdminController::class, 'saveSettings'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/settings/test-email', [AdminController::class, 'testEmail'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/settings/test-s3', [AdminController::class, 'testS3'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/rekonsiliasi', [AdminController::class, 'reconciliation'], [AdminMiddleware::class]);
    $router->get('/admin/keuangan', [AdminController::class, 'financeIndex'], [AdminMiddleware::class]);
    $router->get('/admin/keuangan/export', [AdminController::class, 'exportFinance'], [AdminMiddleware::class]);
    $router->get('/admin/kontak', [AdminController::class, 'contactsIndex'], [AdminMiddleware::class]);
    $router->post('/admin/kontak/{id}/status', [AdminController::class, 'updateContact'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/live-chat', [AdminController::class, 'liveChatIndex'], [AdminMiddleware::class]);
    $router->post('/admin/live-chat/{id}/balas', [AdminController::class, 'replyLiveChat'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/live-chat/{id}/tutup', [AdminController::class, 'closeLiveChat'], [AdminMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/audit', [AdminController::class, 'auditIndex'], [AdminMiddleware::class]);

    $router->dispatch(new Request());
} catch (DatabaseUnavailableException $e) {
    MaintenanceResponse::send($e);
} catch (Throwable $e) {
    if (DatabaseUnavailableException::isUnavailableThrowable($e)) {
        MaintenanceResponse::send($e);
    }

    Logger::error('Unhandled exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    http_response_code(500);
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => Env::isProduction() ? Copy::get('errors.server_error') : $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!Env::isProduction()) {
        echo '<pre style="padding:16px;font-family:monospace;">' . htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre>';
        exit;
    }

    View::render('pages/error', [
        'pageTitle' => Copy::get('errors.server_error') . ' | ' . Copy::get('brand.name'),
        'metaDescription' => Copy::get('errors.server_error'),
        'noindex' => true,
        'statusCode' => 500,
        'errorHeading' => Copy::get('errors.server_error_heading'),
        'errorMessage' => Copy::get('errors.server_error'),
    ]);
}
