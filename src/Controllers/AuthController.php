<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\WalletRepository;
use App\Services\AuthService;
use App\Services\SettingService;

final class AuthController
{
    private function isGoogleOAuthReady(): bool
    {
        $settings = new SettingService();
        if (!$settings->bool('auth_google_enabled', false)) {
            return false;
        }
        $clientId = trim($settings->string('google_client_id', ''));
        $clientSecret = $settings->secret('google_client_secret_enc', 'GOOGLE_CLIENT_SECRET');
        return $clientId !== '' && $clientSecret !== '';
    }

    private function resolveGoogleRedirectUri(): string
    {
        $settings = new SettingService();
        $override = trim($settings->string('google_redirect_uri', ''));
        if ($override !== '') {
            return $override;
        }
        return rtrim($this->resolveAppBaseUrl(), '/') . '/auth/google/callback';
    }

    private function resolveAppBaseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($host !== '') {
            $base = Request::basePath();
            return $scheme . '://' . $host . $base;
        }
        return rtrim(Env::get('APP_URL', 'https://titipdulu.com'), '/');
    }

    public function showLogin(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        $settings = new SettingService();
        $emailPassEnabled = $settings->bool('auth_email_password_enabled', true);
        $magicLinkEnabled = $settings->bool('auth_magic_link_enabled', true);
        $magicPublishableKey = trim($settings->string('magic_publishable_key', ''));

        $reqTab = $request->input('tab');
        if ($emailPassEnabled && $magicLinkEnabled) {
            $tab = $reqTab === 'magic' ? 'magic' : 'password';
        } elseif ($magicLinkEnabled) {
            $tab = 'magic';
        } else {
            $tab = 'password';
        }

        View::render('auth/login', [
            'pageTitle' => Copy::get('meta.login_title'),
            'metaDescription' => Copy::get('meta.login_desc'),
            'noindex' => true,
            'googleOAuthEnabled' => $this->isGoogleOAuthReady(),
            'emailPasswordEnabled' => $emailPassEnabled,
            'magicLinkEnabled' => $magicLinkEnabled,
            'magicPublishableKey' => $magicPublishableKey,
            'activeTab' => $tab,
            'magicDevLink' => Session::get('_magic_dev_link'),
            'errors' => Session::get('_auth_errors', []),
        ]);
        Session::remove('_auth_errors');
        Session::remove('_magic_dev_link');
    }

    public function login(Request $request): void
    {
        $settings = new SettingService();
        if (!$settings->bool('auth_email_password_enabled', true)) {
            Session::set('_auth_errors', ['form' => 'Login menggunakan email dan kata sandi sedang dinonaktifkan.']);
            Response::redirect('/masuk');
        }

        $email = $request->input('email');
        $password = (string) ($request->post['password'] ?? '');

        $result = (new AuthService())->login($email, $password, $request->ip(), $request->userAgent());
        if (!$result['ok']) {
            Session::flashOldInput(['email' => $email]);
            Session::set('_auth_errors', ['form' => $result['error']]);
            Response::redirect('/masuk');
        }

        if ($result['requires_2fa']) {
            Response::redirect('/masuk/2fa');
        }

        \App\Services\AnalyticsService::pushEvent('login', ['method' => 'password']);
        Session::flash('success', Copy::get('auth.login_success'));
        Response::redirect('/akun');
    }

    public function verifyMagicOtp(Request $request): void
    {
        $raw = file_get_contents('php://input');
        $json = is_string($raw) ? json_decode($raw, true) : null;
        $didToken = is_array($json) ? (string) ($json['did_token'] ?? '') : $request->input('did_token');
        $mode = is_array($json) ? (string) ($json['mode'] ?? 'login') : $request->input('mode', 'login');
        $name = is_array($json) ? (string) ($json['name'] ?? '') : $request->input('name');
        $confirmAge = is_array($json) ? !empty($json['confirm_age']) : !empty($request->post['confirm_age']);
        $acceptTerms = is_array($json) ? !empty($json['accept_terms']) : !empty($request->post['accept_terms']);

        $res = (new AuthService())->verifyMagicOtpToken(
            $didToken,
            $mode,
            $name,
            $confirmAge,
            $acceptTerms,
            $request->ip(),
            $request->userAgent()
        );

        if ($res['ok']) {
            \App\Services\AnalyticsService::pushEvent(
                $mode === 'register' ? 'sign_up' : 'login',
                ['method' => 'magic_otp']
            );
            Session::flash('success', $mode === 'register' ? Copy::get('auth.register_success') : Copy::get('auth.login_success'));
        }
        Response::json($res, $res['ok'] ? 200 : 422);
    }

    public function showVerify2fa(Request $request): void
    {
        $pendingId = Session::get('pending_admin_2fa_user_id');
        if (!is_int($pendingId)) {
            Response::redirect('/masuk');
        }

        $devTotpCode = null;
        if (!\App\Core\Env::isProduction()) {
            $u = (new \App\Repositories\UserRepository())->findById($pendingId);
            if (is_array($u) && !empty($u['totp_secret'])) {
                $devTotpCode = \App\Core\Totp::currentCode(\App\Core\Crypto::decrypt((string) $u['totp_secret']));
            }
        }

        View::render('auth/verify_2fa', [
            'pageTitle' => Copy::get('meta.totp_title'),
            'metaDescription' => Copy::get('meta.totp_desc'),
            'noindex' => true,
            'devTotpCode' => $devTotpCode,
            'errors' => Session::get('_auth_errors', []),
        ]);
        Session::remove('_auth_errors');
    }

    public function verify2fa(Request $request): void
    {
        $code = $request->input('totp_code');
        $result = (new AuthService())->verifyAdminTotp($code, $request->ip(), $request->userAgent());
        if (!$result['ok']) {
            Session::set('_auth_errors', ['totp_code' => $result['error']]);
            Response::redirect('/masuk/2fa');
        }

        Session::flash('success', Copy::get('auth.login_success'));
        Response::redirect('/akun');
    }

    public function showRegister(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        $settings = new SettingService();
        $emailPassEnabled = $settings->bool('auth_email_password_enabled', true);
        $magicLinkEnabled = $settings->bool('auth_magic_link_enabled', true);
        $magicPublishableKey = trim($settings->string('magic_publishable_key', ''));

        $reqTab = $request->input('tab');
        if ($emailPassEnabled && $magicLinkEnabled) {
            $tab = $reqTab === 'magic' ? 'magic' : 'password';
        } elseif ($magicLinkEnabled) {
            $tab = 'magic';
        } else {
            $tab = 'password';
        }

        View::render('auth/register', [
            'pageTitle' => Copy::get('meta.register_title'),
            'metaDescription' => Copy::get('meta.register_desc'),
            'noindex' => true,
            'googleOAuthEnabled' => $this->isGoogleOAuthReady(),
            'emailPasswordEnabled' => $emailPassEnabled,
            'magicLinkEnabled' => $magicLinkEnabled,
            'magicPublishableKey' => $magicPublishableKey,
            'activeTab' => $tab,
            'magicDevLink' => Session::get('_magic_dev_link'),
            'errors' => Session::get('_auth_errors', []),
        ]);
        Session::remove('_auth_errors');
        Session::remove('_magic_dev_link');
    }

    public function register(Request $request): void
    {
        if (!(new SettingService())->bool('auth_email_password_enabled', true)) {
            Session::set('_auth_errors', ['form' => 'Pendaftaran menggunakan email dan kata sandi sedang dinonaktifkan.']);
            Response::redirect('/daftar');
        }

        $result = (new AuthService())->register($request->post, $request->ip(), $request->userAgent());
        if (!$result['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_auth_errors', $result['errors']);
            Response::redirect('/daftar');
        }

        \App\Services\AnalyticsService::pushEvent('sign_up', ['method' => 'password']);
        Session::flash('success', Copy::get('auth.register_success'));
        Response::redirect('/akun');
    }

    public function requestMagicLogin(Request $request): void
    {
        $email = $request->input('email');
        $res = (new AuthService())->requestMagicLinkLogin($email, $this->resolveAppBaseUrl(), $request->ip(), $request->userAgent());
        if (!$res['ok']) {
            Session::flashOldInput(['email' => $email]);
            Session::set('_auth_errors', ['form' => (string) ($res['error'] ?? Copy::get('auth.magic_send_failed'))]);
            Response::redirect('/masuk?tab=magic');
        }

        if (!empty($res['dev_link'])) {
            Session::set('_magic_dev_link', (string) $res['dev_link']);
        }
        Session::flash('success', (string) ($res['message'] ?? Copy::get('auth.magic_login_sent')));
        Response::redirect('/masuk?tab=magic');
    }

    public function requestMagicRegister(Request $request): void
    {
        $res = (new AuthService())->requestMagicLinkRegister($request->post, $this->resolveAppBaseUrl(), $request->ip(), $request->userAgent());
        if (!$res['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_auth_errors', $res['errors']);
            Response::redirect('/daftar?tab=magic');
        }

        if (!empty($res['dev_link'])) {
            Session::set('_magic_dev_link', (string) $res['dev_link']);
        }
        Session::flash('success', (string) ($res['message'] ?? Copy::get('auth.magic_register_sent')));
        Response::redirect('/daftar?tab=magic');
    }

    public function consumeMagicLink(Request $request): void
    {
        $token = trim((string) ($request->query['token'] ?? ''));
        $res = (new AuthService())->consumeMagicLink($token, $request->ip(), $request->userAgent());
        if (!$res['ok']) {
            Session::flash('danger', (string) ($res['error'] ?? Copy::get('auth.magic_invalid')));
            Response::redirect('/masuk?tab=magic');
        }

        $status = (string) ($res['status'] ?? '');
        if ($status === 'requires_2fa') {
            Response::redirect('/masuk/2fa');
        }

        \App\Services\AnalyticsService::pushEvent(
            $status === 'registered' ? 'sign_up' : 'login',
            ['method' => 'magic_link']
        );
        Session::flash('success', $status === 'registered' ? Copy::get('auth.register_success') : Copy::get('auth.login_success'));
        Response::redirect('/akun');
    }

    public function googleRedirect(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        $mode = $request->input('mode') === 'register' ? 'register' : 'login';
        $url = (new AuthService())->buildGoogleAuthUrl($this->resolveGoogleRedirectUri(), $mode);
        if ($url === null) {
            Session::flash('info', Copy::get('auth.google_not_configured'));
            Response::redirect($mode === 'register' ? '/daftar' : '/masuk');
        }

        header('Location: ' . $url, true, 302);
        exit;
    }

    public function googleCallback(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        if (!empty($request->query['error'])) {
            Session::set('_auth_errors', ['form' => 'Login Google dibatalkan oleh pengguna.']);
            Response::redirect('/masuk');
        }

        $code = trim((string) ($request->query['code'] ?? ''));
        $state = trim((string) ($request->query['state'] ?? ''));

        $result = (new AuthService())->handleGoogleOAuthCallback(
            $code,
            $state,
            $this->resolveGoogleRedirectUri(),
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            Session::set('_auth_errors', ['form' => (string) ($result['error'] ?? Copy::get('auth.google_verify_failed'))]);
            Response::redirect('/masuk');
        }

        $status = (string) ($result['status'] ?? '');
        if ($status === 'requires_2fa') {
            Response::redirect('/masuk/2fa');
        }
        if ($status === 'needs_registration') {
            Response::redirect('/auth/google/complete');
        }

        \App\Services\AnalyticsService::pushEvent('login', ['method' => 'google']);
        Session::flash('success', Copy::get('auth.login_success'));
        Response::redirect('/akun');
    }

    public function showGoogleComplete(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        $pending = Session::get('pending_google_register');
        if (!is_array($pending) || empty($pending['email'])) {
            Response::redirect('/daftar');
        }

        View::render('auth/google_complete', [
            'pageTitle' => Copy::get('auth.google_complete_title'),
            'metaDescription' => Copy::get('meta.register_desc'),
            'noindex' => true,
            'pending' => $pending,
            'errors' => Session::get('_auth_errors', []),
        ]);
        Session::remove('_auth_errors');
    }

    public function googleComplete(Request $request): void
    {
        $result = (new AuthService())->completeGoogleRegistration($request->post, $request->ip(), $request->userAgent());
        if (!$result['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_auth_errors', $result['errors']);
            Response::redirect('/auth/google/complete');
        }

        \App\Services\AnalyticsService::pushEvent('sign_up', ['method' => 'google']);
        Session::flash('success', Copy::get('auth.register_success'));
        Response::redirect('/akun');
    }

    public function showForgotPassword(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        View::render('auth/forgot_password', [
            'pageTitle' => 'Lupa Kata Sandi | ' . Copy::get('brand.name'),
            'metaDescription' => 'Minta tautan atur ulang kata sandi akun Titip Dulu kamu.',
            'noindex' => true,
            'resetDevLink' => Session::get('_reset_dev_link'),
            'errors' => Session::get('_auth_errors', []),
        ]);
        Session::remove('_auth_errors');
        Session::remove('_reset_dev_link');
    }

    public function requestForgotPassword(Request $request): void
    {
        $email = $request->input('email');
        $res = (new AuthService())->requestPasswordReset($email, $this->resolveAppBaseUrl(), $request->ip(), $request->userAgent());
        if (!$res['ok']) {
            Session::flashOldInput(['email' => $email]);
            Session::set('_auth_errors', ['form' => (string) ($res['error'] ?? 'Gagal memproses permintaan.')]);
            Response::redirect('/lupa-sandi');
        }

        if (!empty($res['dev_link'])) {
            Session::set('_reset_dev_link', (string) $res['dev_link']);
        }
        Session::flash('success', (string) ($res['message'] ?? 'Tautan atur ulang kata sandi telah dikirim.'));
        Response::redirect('/lupa-sandi');
    }

    public function showResetPassword(Request $request): void
    {
        if (Session::get('auth_user') !== null) {
            Response::redirect('/akun');
        }

        $token = trim((string) ($request->query['token'] ?? ''));
        $validRow = (new AuthService())->validatePasswordResetToken($token);

        View::render('auth/reset_password', [
            'pageTitle' => 'Atur Kata Sandi Baru | ' . Copy::get('brand.name'),
            'metaDescription' => 'Buat kata sandi baru untuk akun Titip Dulu kamu.',
            'noindex' => true,
            'token' => $token,
            'tokenValid' => $validRow !== null,
            'targetEmail' => is_array($validRow) ? (string) ($validRow['email'] ?? '') : '',
            'errors' => Session::get('_auth_errors', []),
        ]);
        Session::remove('_auth_errors');
    }

    public function submitResetPassword(Request $request): void
    {
        $token = $request->input('token');
        $newPass = (string) ($request->post['password'] ?? '');
        $confirmPass = (string) ($request->post['password_confirmation'] ?? '');

        $res = (new AuthService())->completePasswordReset($token, $newPass, $confirmPass, $request->ip(), $request->userAgent());
        if (!$res['ok']) {
            Session::set('_auth_errors', ['form' => (string) ($res['error'] ?? 'Gagal mengatur ulang kata sandi.')]);
            Response::redirect('/reset-sandi?token=' . rawurlencode($token));
        }

        Session::flash('success', 'Kata sandi kamu berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
        Response::redirect('/masuk');
    }

    public function logout(Request $request): void
    {
        (new AuthService())->logout();
        Session::start();
        Session::flash('info', Copy::get('auth.logout_success'));
        Response::redirect('/');
    }

    public function account(Request $request): void
    {
        $user = Session::get('auth_user');
        $fullUser = (new \App\Repositories\UserRepository())->findById((int) $user['id']) ?? $user;
        $wallet = (new WalletRepository())->findByUserId((int) $user['id']);
        $payoutAccounts = (new \App\Repositories\PayoutAccountRepository())->listByUser((int) $user['id']);

        View::render('auth/account', [
            'pageTitle' => Copy::get('meta.account_title'),
            'metaDescription' => Copy::get('meta.account_desc'),
            'noindex' => true,
            'user' => $fullUser,
            'wallet' => $wallet ?? ['available_balance' => 0, 'pending_balance' => 0],
            'payoutAccounts' => $payoutAccounts,
        ]);
    }

    public function security(Request $request): void
    {
        $sessionUser = Session::get('auth_user');
        $uid = (int) $sessionUser['id'];
        $fullUser = (new \App\Repositories\UserRepository())->findById($uid) ?? $sessionUser;
        $totpEnabled = !empty($fullUser['totp_enabled']);
        $setupData = null;

        if (!$totpEnabled) {
            $setupData = (new \App\Services\AccountSecurityService())->startTwoFactorSetup($uid, (string) ($fullUser['email'] ?? ''));
        }

        View::render('auth/security', [
            'pageTitle' => 'Keamanan dan 2FA | ' . Copy::get('brand.name'),
            'metaDescription' => 'Kelola autentikasi dua faktor (2FA), profil, dan kata sandi akun Titip Dulu.',
            'noindex' => true,
            'user' => $fullUser,
            'totpEnabled' => $totpEnabled,
            'setupData' => $setupData,
        ]);
    }

    public function updateProfile(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $res = (new \App\Services\AccountSecurityService())->updateProfile(
            $uid,
            $request->input('name'),
            $request->input('phone'),
            $request->input('avatar_path')
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Profil berhasil diperbarui.' : (string) $res['error']);
        Response::redirect('/akun/keamanan');
    }

    public function updatePassword(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $res = (new \App\Services\AccountSecurityService())->changePassword(
            $uid,
            (string) ($request->post['new_password'] ?? ''),
            (string) ($request->post['new_password_confirmation'] ?? ''),
            $request->ip(),
            $request->userAgent()
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Kata sandi baru berhasil disimpan.' : (string) $res['error']);
        Response::redirect('/akun/keamanan');
    }

    public function enable2fa(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $res = (new \App\Services\AccountSecurityService())->confirmTwoFactorEnable(
            $uid,
            $request->input('totp_code'),
            $request->ip(),
            $request->userAgent()
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Autentikasi 2FA berhasil diaktifkan.' : (string) $res['error']);
        Response::redirect('/akun/keamanan');
    }

    public function disable2fa(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $res = (new \App\Services\AccountSecurityService())->disableTwoFactor(
            $uid,
            $request->input('totp_code'),
            $request->ip(),
            $request->userAgent()
        );
        Session::flash($res['ok'] ? 'info' : 'danger', $res['ok'] ? 'Autentikasi 2FA berhasil dinonaktifkan.' : (string) $res['error']);
        Response::redirect('/akun/keamanan');
    }

    public function payoutAccounts(Request $request): void
    {
        $sessionUser = Session::get('auth_user');
        $uid = (int) $sessionUser['id'];
        $fullUser = (new \App\Repositories\UserRepository())->findById($uid) ?? $sessionUser;
        $repo = new \App\Repositories\PayoutAccountRepository();
        $accounts = $repo->listByUser($uid);
        $editId = (int) $request->input('edit', '0');
        $editingAccount = $editId > 0 ? $repo->findForUser($editId, $uid) : null;

        View::render('auth/payout_accounts', [
            'pageTitle' => 'Rekening Bank dan E-Wallet | ' . Copy::get('brand.name'),
            'metaDescription' => 'Kelola daftar rekening bank Indonesia dan e-wallet tujuan penarikan saldo Titip Dulu.',
            'noindex' => true,
            'user' => $fullUser,
            'accounts' => $accounts,
            'editingAccount' => $editingAccount,
            'bankGroups' => \App\Core\PayoutProviders::bankGroups(),
            'ewallets' => \App\Core\PayoutProviders::ewallets(),
        ]);
    }

    public function storePayoutAccount(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $type = $request->input('account_type') === 'ewallet' ? 'ewallet' : 'bank';
        $providerCode = strtoupper(trim($request->input($type === 'ewallet' ? 'ewallet_code' : 'bank_code')));
        $providerName = \App\Core\PayoutProviders::resolveProviderName($type, $providerCode);
        $holderName = trim($request->input('account_holder_name'));
        $makePrimary = !empty($request->post['is_primary']);

        if ($providerName === null) {
            Session::flash('danger', $type === 'ewallet' ? 'Pilih penyedia e-wallet dari daftar.' : 'Pilih nama bank dari daftar.');
            Response::redirect('/akun/rekening');
        }

        $numCheck = \App\Core\PayoutProviders::validateNumber($type, $request->input('account_number'));
        if (!$numCheck['ok']) {
            Session::flash('danger', (string) $numCheck['error']);
            Response::redirect('/akun/rekening');
        }

        if (mb_strlen($holderName) < 3 || mb_strlen($holderName) > 120) {
            Session::flash('danger', 'Nama pemilik rekening atau akun e-wallet minimal 3 karakter.');
            Response::redirect('/akun/rekening');
        }

        $repo = new \App\Repositories\PayoutAccountRepository();
        $newAccId = $repo->create($uid, $type, $providerCode, $providerName, $numCheck['clean'], $holderName, $makePrimary);

        $authUser = Session::get('auth_user') ?? [];
        (new \App\Services\AuditLogService())->record(
            $uid,
            (string) ($authUser['role'] ?? 'buyer'),
            'payout_account_created',
            'user_payout_account',
            (string) $newAccId,
            $request->ip(),
            $request->userAgent(),
            null,
            ['type' => $type, 'provider' => $providerName, 'last4' => substr($numCheck['clean'], -4)]
        );
        (new \App\Services\AccountSecurityService())->sendSecurityAlert(
            (string) ($authUser['email'] ?? ''),
            (string) ($authUser['name'] ?? 'Pengguna'),
            'Notifikasi Keamanan: Rekening Penarikan Baru Ditambahkan',
            'Rekening tujuan ' . $providerName . ' (akhiran ' . substr($numCheck['clean'], -4) . ') baru saja ditambahkan ke akun Titip Dulu kamu dari IP ' . $request->ip() . '.'
        );

        Session::flash('success', ($type === 'ewallet' ? 'E-wallet ' : 'Rekening ') . $providerName . ' berhasil ditambahkan.');
        Response::redirect('/akun/rekening');
    }

    public function updatePayoutAccount(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $id = (int) ($request->params['id'] ?? 0);
        $type = $request->input('account_type') === 'ewallet' ? 'ewallet' : 'bank';
        $providerCode = strtoupper(trim($request->input($type === 'ewallet' ? 'ewallet_code' : 'bank_code')));
        $providerName = \App\Core\PayoutProviders::resolveProviderName($type, $providerCode);
        $holderName = trim($request->input('account_holder_name'));
        $makePrimary = !empty($request->post['is_primary']);

        if ($providerName === null) {
            Session::flash('danger', $type === 'ewallet' ? 'Pilih penyedia e-wallet dari daftar.' : 'Pilih nama bank dari daftar.');
            Response::redirect('/akun/rekening?edit=' . $id);
        }

        $numCheck = \App\Core\PayoutProviders::validateNumber($type, $request->input('account_number'));
        if (!$numCheck['ok']) {
            Session::flash('danger', (string) $numCheck['error']);
            Response::redirect('/akun/rekening?edit=' . $id);
        }

        if (mb_strlen($holderName) < 3 || mb_strlen($holderName) > 120) {
            Session::flash('danger', 'Nama pemilik rekening atau akun e-wallet minimal 3 karakter.');
            Response::redirect('/akun/rekening?edit=' . $id);
        }

        $ok = (new \App\Repositories\PayoutAccountRepository())->updateForUser(
            $id,
            $uid,
            $type,
            $providerCode,
            $providerName,
            $numCheck['clean'],
            $holderName,
            $makePrimary
        );

        if ($ok) {
            $authUser = Session::get('auth_user') ?? [];
            (new \App\Services\AuditLogService())->record(
                $uid,
                (string) ($authUser['role'] ?? 'buyer'),
                'payout_account_updated',
                'user_payout_account',
                (string) $id,
                $request->ip(),
                $request->userAgent(),
                null,
                ['type' => $type, 'provider' => $providerName, 'last4' => substr($numCheck['clean'], -4)]
            );
            (new \App\Services\AccountSecurityService())->sendSecurityAlert(
                (string) ($authUser['email'] ?? ''),
                (string) ($authUser['name'] ?? 'Pengguna'),
                'Notifikasi Keamanan: Data Rekening Penarikan Diubah',
                'Data rekening tujuan penarikan kamu diperbarui menjadi ' . $providerName . ' (akhiran ' . substr($numCheck['clean'], -4) . ') dari IP ' . $request->ip() . '. Jika ini bukan kamu, segera ganti kata sandi dan hubungi admin.'
            );
        }

        Session::flash($ok ? 'success' : 'danger', $ok ? 'Data rekening berhasil diperbarui.' : 'Rekening tidak ditemukan.');
        Response::redirect('/akun/rekening');
    }

    public function setPrimaryPayoutAccount(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $id = (int) ($request->params['id'] ?? 0);
        $ok = (new \App\Repositories\PayoutAccountRepository())->setPrimary($id, $uid);
        Session::flash($ok ? 'success' : 'danger', $ok ? 'Rekening utama (prioritas) berhasil diperbarui.' : 'Rekening tidak ditemukan.');
        Response::redirect('/akun/rekening');
    }

    public function deletePayoutAccount(Request $request): void
    {
        $uid = (int) (Session::get('auth_user')['id'] ?? 0);
        $id = (int) ($request->params['id'] ?? 0);
        $ok = (new \App\Repositories\PayoutAccountRepository())->deleteForUser($id, $uid);
        Session::flash($ok ? 'info' : 'danger', $ok ? 'Rekening berhasil dihapus.' : 'Rekening tidak ditemukan.');
        Response::redirect('/akun/rekening');
    }
}
