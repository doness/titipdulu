<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Env;
use App\Core\Session;
use App\Core\Totp;
use App\Repositories\MagicLinkRepository;
use App\Repositories\UserRepository;
use App\Repositories\WalletRepository;

final class AuthService
{
    private UserRepository $users;
    private WalletRepository $wallets;
    private RateLimitService $rateLimit;
    private AuditLogService $audit;

    public function __construct(
        ?UserRepository $users = null,
        ?WalletRepository $wallets = null,
        ?RateLimitService $rateLimit = null,
        ?AuditLogService $audit = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->wallets = $wallets ?? new WalletRepository();
        $this->rateLimit = $rateLimit ?? new RateLimitService();
        $this->audit = $audit ?? new AuditLogService();
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function register(array $input, string $ip, string $userAgent): array
    {
        $limit = $this->rateLimit->check('register', $ip, 5, 600, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.rate_limited')]];
        }

        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $passwordConfirm = (string) ($input['password_confirmation'] ?? '');
        $ageConfirmed = !empty($input['confirm_age']);
        $termsAccepted = !empty($input['accept_terms']);

        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['name'] = Copy::get('auth.err_name');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = Copy::get('auth.err_email');
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = Copy::get('auth.err_email_taken');
        }
        if (strlen($password) < 8) {
            $errors['password'] = Copy::get('auth.err_password_min');
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirmation'] = Copy::get('auth.err_password_match');
        }
        if (!$ageConfirmed) {
            $errors['confirm_age'] = Copy::get('auth.err_age');
        }
        if (!$termsAccepted) {
            $errors['accept_terms'] = Copy::get('auth.err_terms');
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $hash = password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'name' => $name,
                'email' => $email,
                'password_hash' => $hash,
                'role' => 'buyer',
            ]);
            $this->wallets->createForUser($userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $this->audit->record(
            $userId,
            'buyer',
            'user_registered',
            'user',
            (string) $userId,
            $ip,
            $userAgent,
            null,
            ['email' => $email, 'role' => 'buyer']
        );

        Session::regenerate();
        Session::set('auth_user', [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'buyer',
            'kyc_status' => 'none',
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return array{ok: bool, requires_2fa: bool, error: string}
     */
    public function login(string $email, string $password, string $ip, string $userAgent): array
    {
        $normalizedEmail = strtolower(trim($email));
        $limit = $this->rateLimit->check('login', $ip . '|' . $normalizedEmail, 8, 300, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'requires_2fa' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $user = $this->users->findByLoginIdentifier($normalizedEmail);
        if ($user === null || empty($user['is_active'])) {
            return ['ok' => false, 'requires_2fa' => false, 'error' => Copy::get('auth.error_login')];
        }

        if (!empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time()) {
            return ['ok' => false, 'requires_2fa' => false, 'error' => Copy::get('auth.account_locked')];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $this->users->recordFailedLogin((int) $user['id'], 5, 15);
            return ['ok' => false, 'requires_2fa' => false, 'error' => Copy::get('auth.error_login')];
        }

        $this->users->recordSuccessfulLogin((int) $user['id']);
        Session::regenerate();

        $isAdmin = ($user['role'] ?? '') === 'admin';
        $totpRequired = !empty($user['totp_enabled']) && !empty($user['totp_secret']);
        if ($totpRequired) {
            Session::set('pending_admin_2fa_user_id', (int) $user['id']);
            Session::remove('auth_user');
            Session::remove('admin_2fa_verified');
            return ['ok' => true, 'requires_2fa' => true, 'error' => ''];
        }

        if ($isAdmin) {
            Session::set('admin_2fa_verified', true);
            $this->audit->record(
                (int) $user['id'],
                'admin',
                'admin_login',
                'user',
                (string) $user['id'],
                $ip,
                $userAgent,
                null,
                ['totp_enabled' => false]
            );
        }

        Session::set('auth_user', [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'is_super_admin' => !empty($user['is_super_admin']),
            'kyc_status' => (string) $user['kyc_status'],
            'avatar_path' => (string) ($user['avatar_path'] ?? ''),
        ]);

        return ['ok' => true, 'requires_2fa' => false, 'error' => ''];
    }

    /**
     * @return array{ok: bool, error: string}
     */
    public function verifyAdminTotp(string $code, string $ip, string $userAgent): array
    {
        $pendingId = Session::get('pending_admin_2fa_user_id');
        if (!is_int($pendingId) || $pendingId <= 0) {
            return ['ok' => false, 'error' => Copy::get('auth.session_expired')];
        }

        $limit = $this->rateLimit->check('admin_2fa', $ip . '|' . $pendingId, 6, 300, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $user = $this->users->findById($pendingId);
        if ($user === null || empty($user['totp_secret'])) {
            return ['ok' => false, 'error' => Copy::get('auth.totp_not_configured')];
        }

        $secret = Crypto::decrypt((string) $user['totp_secret']);
        if (!Totp::verifyCode($secret, $code)) {
            return ['ok' => false, 'error' => Copy::get('auth.totp_invalid')];
        }

        $isAdmin = ($user['role'] ?? '') === 'admin';
        Session::regenerate();
        Session::remove('pending_admin_2fa_user_id');
        if ($isAdmin) {
            Session::set('admin_2fa_verified', true);
        }
        Session::set('auth_user', [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'is_super_admin' => !empty($user['is_super_admin']),
            'kyc_status' => (string) $user['kyc_status'],
            'avatar_path' => (string) ($user['avatar_path'] ?? ''),
        ]);

        $this->audit->record(
            (int) $user['id'],
            (string) $user['role'],
            $isAdmin ? 'admin_login_2fa' : 'user_login_2fa',
            'user',
            (string) $user['id'],
            $ip,
            $userAgent,
            null,
            ['totp_verified' => true]
        );

        return ['ok' => true, 'error' => ''];
    }

    /**
     * Memverifikasi session token dari Neon Auth (Google OAuth) langsung ke tabel neon_auth.session + neon_auth.user.
     *
     * @return array{ok: bool, status?: string, error?: string}
     */
    public function verifyNeonGoogleSession(string $sessionToken, string $ip, string $userAgent): array
    {
        $limit = $this->rateLimit->check('google_auth', $ip, 15, 300, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $neonSession = $this->users->findActiveNeonAuthSession($sessionToken);
        if ($neonSession === null || !empty($neonSession['banned'])) {
            return ['ok' => false, 'error' => Copy::get('auth.google_verify_failed')];
        }

        $neonUserId = trim((string) ($neonSession['neon_user_id'] ?? ''));
        $email = strtolower(trim((string) ($neonSession['email'] ?? '')));
        $name = trim((string) ($neonSession['name'] ?? ''));
        if ($neonUserId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => Copy::get('auth.google_verify_failed')];
        }
        if (mb_strlen($name) < 3) {
            $name = explode('@', $email)[0];
        }

        $user = $this->users->findByNeonAuthId($neonUserId) ?? $this->users->findByEmail($email);
        if ($user !== null) {
            if (empty($user['is_active'])) {
                return ['ok' => false, 'error' => Copy::get('auth.error_login')];
            }

            if (empty($user['neon_auth_user_id'])) {
                $this->users->linkNeonAuthId((int) $user['id'], $neonUserId);
            }

            $this->users->recordSuccessfulLogin((int) $user['id']);
            Session::regenerate();

            $isAdmin = ($user['role'] ?? '') === 'admin';
            $totpRequired = !empty($user['totp_enabled']) && !empty($user['totp_secret']);
            if ($totpRequired) {
                Session::set('pending_admin_2fa_user_id', (int) $user['id']);
                Session::remove('auth_user');
                Session::remove('admin_2fa_verified');
                return ['ok' => true, 'status' => 'requires_2fa'];
            }

            if ($isAdmin) {
                Session::set('admin_2fa_verified', true);
                $this->audit->record(
                    (int) $user['id'],
                    'admin',
                    'admin_login_google',
                    'user',
                    (string) $user['id'],
                    $ip,
                    $userAgent,
                    null,
                    ['provider' => 'google_neon_auth']
                );
            }

            Session::set('auth_user', [
                'id' => (int) $user['id'],
                'name' => (string) $user['name'],
                'email' => (string) $user['email'],
                'role' => (string) $user['role'],
                'kyc_status' => (string) $user['kyc_status'],
            ]);

            return ['ok' => true, 'status' => 'logged_in'];
        }

        // Akun baru: simpan profil terverifikasi sementara agar pengguna menyetujui syarat usia & T&C
        Session::regenerate();
        Session::set('pending_google_register', [
            'neon_user_id' => $neonUserId,
            'email' => $email,
            'name' => mb_substr($name, 0, 120),
            'verified_at' => time(),
        ]);

        return ['ok' => true, 'status' => 'needs_registration'];
    }

    /**
     * Menyelesaikan pendaftaran akun baru dari Google OAuth setelah persetujuan usia minimal & T&C.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function completeNeonGoogleRegistration(array $input, string $ip, string $userAgent): array
    {
        $pending = Session::get('pending_google_register');
        if (!is_array($pending) || empty($pending['email']) || empty($pending['neon_user_id'])) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.session_expired')]];
        }
        if ((time() - (int) ($pending['verified_at'] ?? 0)) > 900) {
            Session::remove('pending_google_register');
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.session_expired')]];
        }

        $name = trim((string) ($input['name'] ?? $pending['name'] ?? ''));
        $email = strtolower(trim((string) $pending['email']));
        $neonUserId = (string) $pending['neon_user_id'];
        $ageConfirmed = !empty($input['confirm_age']);
        $termsAccepted = !empty($input['accept_terms']);

        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['name'] = Copy::get('auth.err_name');
        }
        if (!$ageConfirmed) {
            $errors['confirm_age'] = Copy::get('auth.err_age');
        }
        if (!$termsAccepted) {
            $errors['accept_terms'] = Copy::get('auth.err_terms');
        }
        if ($this->users->findByEmail($email) !== null) {
            $errors['form'] = Copy::get('auth.err_email_taken');
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $randomPassword = bin2hex(random_bytes(32));
        $hash = password_hash($randomPassword, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'name' => $name,
                'email' => $email,
                'password_hash' => $hash,
                'role' => 'buyer',
                'neon_auth_user_id' => $neonUserId,
            ]);
            $this->wallets->createForUser($userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $this->audit->record(
            $userId,
            'buyer',
            'user_registered_google',
            'user',
            (string) $userId,
            $ip,
            $userAgent,
            null,
            ['email' => $email, 'provider' => 'google_neon_auth']
        );

        Session::remove('pending_google_register');
        Session::regenerate();
        Session::set('auth_user', [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'buyer',
            'kyc_status' => 'none',
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Meminta Magic Link untuk masuk (tanpa kata sandi).
     * Pesan sukses selalu netral (anti email enumeration).
     *
     * @return array{ok: bool, message?: string, error?: string, dev_link?: string}
     */
    public function requestMagicLinkLogin(string $email, string $magicBaseUrl, string $ip, string $userAgent): array
    {
        $settings = new SettingService();
        if (!$settings->bool('auth_magic_link_enabled', true)) {
            return ['ok' => false, 'error' => Copy::get('auth.magic_disabled')];
        }

        $normalized = strtolower(trim($email));
        if (!filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => Copy::get('auth.err_email')];
        }

        $limit = $this->rateLimit->check('magic_login', $ip . '|' . $normalized, 3, 600, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $user = $this->users->findByEmail($normalized);
        if ($user === null || empty($user['is_active'])) {
            // Anti email enumeration: tetap kembalikan respons sukses netral
            return ['ok' => true, 'message' => Copy::get('auth.magic_login_sent')];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        (new MagicLinkRepository())->create($normalized, 'login', $tokenHash, [], $ip, $userAgent, 15);

        $link = rtrim($magicBaseUrl, '/') . '/auth/magic?token=' . urlencode($rawToken);
        $subject = 'Link Masuk ke Titip Dulu (Berlaku 15 Menit)';
        $plain = "Halo " . (string) $user['name'] . ",\n\nKlik tautan berikut untuk masuk ke akun Titip Dulu kamu (berlaku 15 menit, sekali pakai):\n" . $link . "\n\nJika kamu tidak meminta tautan ini, abaikan email ini.\n\nTitip Dulu";
        $html = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1C1917;background:#FBF9F4;border:1px solid #E4DDD0;border-radius:12px;">'
            . '<h2 style="margin:0 0 12px;color:#0B3B5C;">Masuk ke Titip Dulu</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Halo <strong>' . htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8') . '</strong>, klik tombol di bawah untuk masuk tanpa kata sandi. Tautan ini hanya berlaku 15 menit dan hanya dapat dipakai satu kali.</p>'
            . '<p style="margin:0 0 20px;"><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:12px 20px;background:#00A854;color:#FFFFFF;text-decoration:none;border-radius:8px;font-weight:700;font-size:14px;">Masuk ke Akun Saya</a></p>'
            . '<p style="margin:0;font-size:12px;color:#5C574F;">Jika tombol tidak bisa diklik, salin tautan ini ke browser:<br>' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div>';

        $sent = (new MailerService($settings))->send($normalized, $subject, $html, $plain);
        if (!$sent['ok']) {
            return ['ok' => false, 'error' => Copy::get('auth.magic_send_failed')];
        }

        $res = ['ok' => true, 'message' => Copy::get('auth.magic_login_sent')];
        if (!Env::isProduction() && ($sent['driver'] ?? '') === 'log') {
            $res['dev_link'] = $link;
        }
        return $res;
    }

    /**
     * Meminta Magic Link untuk pendaftaran akun baru (tanpa kata sandi).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<string, string>, message?: string, dev_link?: string}
     */
    public function requestMagicLinkRegister(array $input, string $magicBaseUrl, string $ip, string $userAgent): array
    {
        $settings = new SettingService();
        if (!$settings->bool('auth_magic_link_enabled', true)) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.magic_disabled')]];
        }

        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $ageConfirmed = !empty($input['confirm_age']);
        $termsAccepted = !empty($input['accept_terms']);

        $limit = $this->rateLimit->check('magic_register', $ip . '|' . $email, 3, 600, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.rate_limited')]];
        }

        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['name'] = Copy::get('auth.err_name');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = Copy::get('auth.err_email');
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = Copy::get('auth.err_email_taken');
        }
        if (!$ageConfirmed) {
            $errors['confirm_age'] = Copy::get('auth.err_age');
        }
        if (!$termsAccepted) {
            $errors['accept_terms'] = Copy::get('auth.err_terms');
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        (new MagicLinkRepository())->create($email, 'register', $tokenHash, [
            'name' => $name,
            'confirm_age' => true,
            'accept_terms' => true,
        ], $ip, $userAgent, 15);

        $link = rtrim($magicBaseUrl, '/') . '/auth/magic?token=' . urlencode($rawToken);
        $subject = 'Selesaikan Pendaftaran Titip Dulu (Berlaku 15 Menit)';
        $plain = "Halo " . $name . ",\n\nKlik tautan berikut untuk mengaktifkan akun baru Titip Dulu kamu (berlaku 15 menit, sekali pakai):\n" . $link . "\n\nJika kamu tidak mendaftar, abaikan email ini.\n\nTitip Dulu";
        $html = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1C1917;background:#FBF9F4;border:1px solid #E4DDD0;border-radius:12px;">'
            . '<h2 style="margin:0 0 12px;color:#0B3B5C;">Aktifkan Akun Titip Dulu</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Halo <strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>, klik tombol di bawah untuk menyelesaikan pendaftaran tanpa kata sandi. Tautan ini berlaku 15 menit.</p>'
            . '<p style="margin:0 0 20px;"><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:12px 20px;background:#00A854;color:#FFFFFF;text-decoration:none;border-radius:8px;font-weight:700;font-size:14px;">Selesaikan Pendaftaran</a></p>'
            . '<p style="margin:0;font-size:12px;color:#5C574F;">Jika tombol tidak bisa diklik, salin tautan ini ke browser:<br>' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div>';

        $sent = (new MailerService($settings))->send($email, $subject, $html, $plain);
        if (!$sent['ok']) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.magic_send_failed')]];
        }

        $res = ['ok' => true, 'errors' => [], 'message' => Copy::get('auth.magic_register_sent')];
        if (!Env::isProduction() && ($sent['driver'] ?? '') === 'log') {
            $res['dev_link'] = $link;
        }
        return $res;
    }

    /**
     * Mengonsumsi token Magic Link (sekali pakai) untuk login atau aktivasi akun baru.
     *
     * @return array{ok: bool, status?: string, error?: string}
     */
    public function consumeMagicLink(string $rawToken, string $ip, string $userAgent): array
    {
        $settings = new SettingService();
        if (!$settings->bool('auth_magic_link_enabled', true)) {
            return ['ok' => false, 'error' => Copy::get('auth.magic_disabled')];
        }

        $clean = trim($rawToken);
        if ($clean === '' || strlen($clean) < 32) {
            return ['ok' => false, 'error' => Copy::get('auth.magic_invalid')];
        }

        $tokenHash = hash('sha256', $clean);
        $record = (new MagicLinkRepository())->consumeByHash($tokenHash);
        if ($record === null) {
            return ['ok' => false, 'error' => Copy::get('auth.magic_invalid')];
        }

        $email = strtolower(trim((string) $record['email']));
        $purpose = (string) $record['purpose'];

        if ($purpose === 'login') {
            $user = $this->users->findByEmail($email);
            if ($user === null || empty($user['is_active'])) {
                return ['ok' => false, 'error' => Copy::get('auth.magic_invalid')];
            }

            $this->users->recordSuccessfulLogin((int) $user['id']);
            Session::regenerate();

            $isAdmin = ($user['role'] ?? '') === 'admin';
            $totpRequired = !empty($user['totp_enabled']) && !empty($user['totp_secret']);
            if ($totpRequired) {
                Session::set('pending_admin_2fa_user_id', (int) $user['id']);
                Session::remove('auth_user');
                Session::remove('admin_2fa_verified');
                return ['ok' => true, 'status' => 'requires_2fa'];
            }

            if ($isAdmin) {
                Session::set('admin_2fa_verified', true);
                $this->audit->record(
                    (int) $user['id'],
                    'admin',
                    'admin_login_magic_link',
                    'user',
                    (string) $user['id'],
                    $ip,
                    $userAgent,
                    null,
                    ['method' => 'magic_link']
                );
            }

            Session::set('auth_user', [
                'id' => (int) $user['id'],
                'name' => (string) $user['name'],
                'email' => (string) $user['email'],
                'role' => (string) $user['role'],
                'kyc_status' => (string) $user['kyc_status'],
            ]);

            return ['ok' => true, 'status' => 'logged_in'];
        }

        // Purpose: register
        $existing = $this->users->findByEmail($email);
        if ($existing !== null) {
            return ['ok' => false, 'error' => Copy::get('auth.err_email_taken')];
        }

        $payload = is_array($record['payload'] ?? null) ? $record['payload'] : [];
        $name = trim((string) ($payload['name'] ?? explode('@', $email)[0]));
        if (mb_strlen($name) < 3) {
            $name = 'Pengguna Titip Dulu';
        }

        $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'name' => mb_substr($name, 0, 120),
                'email' => $email,
                'password_hash' => $hash,
                'role' => 'buyer',
            ]);
            $this->wallets->createForUser($userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $this->audit->record(
            $userId,
            'buyer',
            'user_registered_magic_link',
            'user',
            (string) $userId,
            $ip,
            $userAgent,
            null,
            ['email' => $email, 'method' => 'magic_link']
        );

        Session::regenerate();
        Session::set('auth_user', [
            'id' => $userId,
            'name' => mb_substr($name, 0, 120),
            'email' => $email,
            'role' => 'buyer',
            'kyc_status' => 'none',
        ]);

        return ['ok' => true, 'status' => 'registered'];
    }

    /**
     * Verifikasi DID Token dari Magic.link Email OTP melalui Magic Admin REST API.
     *
     * @return array{ok: bool, error?: string, redirect?: string}
     */
    public function verifyMagicOtpToken(
        string $didToken,
        string $mode,
        string $name,
        bool $confirmAge,
        bool $acceptTerms,
        string $ip,
        string $userAgent
    ): array {
        $settings = new SettingService();
        if (!$settings->bool('auth_magic_link_enabled', true)) {
            return ['ok' => false, 'error' => 'Login Magic.link Email OTP sedang dinonaktifkan oleh admin.'];
        }

        $limit = $this->rateLimit->check('magic_otp', $ip, 10, 300, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $secretKey = $settings->secret('magic_secret_key_enc', 'MAGIC_SECRET_KEY');
        if ($secretKey === '') {
            return ['ok' => false, 'error' => 'Magic.link Secret Key belum dikonfigurasi oleh admin.'];
        }

        $decoded = base64_decode(trim($didToken), true);
        if ($decoded === false) {
            return ['ok' => false, 'error' => 'Token Magic tidak valid.'];
        }
        $parts = json_decode($decoded, true);
        if (!is_array($parts) || count($parts) !== 2 || !is_string($parts[0]) || !is_string($parts[1])) {
            return ['ok' => false, 'error' => 'Struktur token Magic tidak valid.'];
        }
        $claim = json_decode($parts[1], true);
        if (!is_array($claim) || empty($claim['iss']) || empty($claim['ext'])) {
            return ['ok' => false, 'error' => 'Klaim token Magic tidak lengkap.'];
        }

        $now = time();
        if ((int) $claim['ext'] < ($now - 30) || (int) ($claim['nbf'] ?? 0) > ($now + 300)) {
            return ['ok' => false, 'error' => 'Sesi verifikasi OTP sudah kedaluwarsa. Silakan ulangi.'];
        }

        $issuer = (string) $claim['iss'];
        $ch = curl_init('https://api.magic.link/v1/admin/auth/user/get?issuer=' . rawurlencode($issuer));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-Magic-Secret-Key: ' . $secretKey,
            ],
        ]);
        $rawResp = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($rawResp) || $httpCode !== 200) {
            $errJson = is_string($rawResp) ? json_decode($rawResp, true) : null;
            $magicCode = is_array($errJson) ? (string) ($errJson['error_code'] ?? '') : '';
            \App\Core\Logger::warning('Magic.link verify failed', [
                'http_code' => $httpCode,
                'curl_error' => $curlErr,
                'error_code' => $magicCode,
            ]);
            if ($magicCode === 'LEGACY_SECRET_KEY_RETIRED') {
                return ['ok' => false, 'error' => 'Magic Secret Key sudah kedaluwarsa (Legacy Key Retired). Silakan Roll Secret Key di Magic Dashboard lalu simpan key baru di Pengaturan Admin.'];
            }
            return ['ok' => false, 'error' => 'Verifikasi server Magic.link gagal (HTTP ' . $httpCode . '). Pastikan Secret Key sudah benar.'];
        }

        $resp = json_decode($rawResp, true);
        $verifiedEmail = strtolower(trim((string) ($resp['data']['email'] ?? '')));
        $verifiedIssuer = (string) ($resp['data']['issuer'] ?? '');
        if (($resp['status'] ?? '') !== 'ok' || $verifiedEmail === '' || $verifiedIssuer !== $issuer) {
            return ['ok' => false, 'error' => 'Identitas email dari Magic.link tidak terverifikasi.'];
        }

        $user = $this->users->findByEmail($verifiedEmail);
        if ($user !== null) {
            if (empty($user['is_active'])) {
                return ['ok' => false, 'error' => Copy::get('auth.account_disabled')];
            }

            $isAdmin = ($user['role'] ?? '') === 'admin';
            $hasTotp = !empty($user['totp_secret']);
            if ($isAdmin && $hasTotp) {
                Session::regenerate();
                Session::set('pending_admin_2fa_user_id', (int) $user['id']);
                return ['ok' => true, 'redirect' => '/masuk/2fa'];
            }

            Session::regenerate();
            if ($isAdmin) {
                Session::set('admin_2fa_verified', true);
            }
            Session::set('auth_user', [
                'id' => (int) $user['id'],
                'name' => (string) $user['name'],
                'email' => (string) $user['email'],
                'role' => (string) $user['role'],
                'is_super_admin' => !empty($user['is_super_admin']),
                'kyc_status' => (string) $user['kyc_status'],
                'avatar_path' => (string) ($user['avatar_path'] ?? ''),
            ]);
            $this->users->recordSuccessfulLogin((int) $user['id']);
            $this->audit->record(
                (int) $user['id'],
                (string) $user['role'],
                'magic_otp_login',
                'user',
                (string) $user['id'],
                $ip,
                $userAgent,
                null,
                ['email' => $verifiedEmail]
            );
            return ['ok' => true, 'redirect' => '/akun'];
        }

        if ($mode !== 'register') {
            return ['ok' => false, 'error' => 'Email ini belum terdaftar di Titip Dulu. Silakan daftar dulu lewat halaman Daftar.'];
        }

        $cleanName = trim($name);
        if (mb_strlen($cleanName) < 3 || mb_strlen($cleanName) > 120) {
            return ['ok' => false, 'error' => Copy::get('auth.err_name')];
        }
        if (!$confirmAge) {
            return ['ok' => false, 'error' => Copy::get('auth.err_age')];
        }
        if (!$acceptTerms) {
            return ['ok' => false, 'error' => Copy::get('auth.err_terms')];
        }

        $randomPass = bin2hex(random_bytes(24));
        $hash = password_hash($randomPass, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'name' => $cleanName,
                'email' => $verifiedEmail,
                'password_hash' => $hash,
                'role' => 'buyer',
            ]);
            $this->wallets->createForUser($userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'error' => 'Gagal membuat akun baru.'];
        }

        $this->audit->record(
            $userId,
            'buyer',
            'user_registered_magic_otp',
            'user',
            (string) $userId,
            $ip,
            $userAgent,
            null,
            ['email' => $verifiedEmail, 'method' => 'magic_otp']
        );

        Session::regenerate();
        Session::set('auth_user', [
            'id' => $userId,
            'name' => $cleanName,
            'email' => $verifiedEmail,
            'role' => 'buyer',
            'is_super_admin' => false,
            'kyc_status' => 'none',
        ]);

        return ['ok' => true, 'redirect' => '/akun'];
    }

    /**
     * Membuat URL otorisasi resmi Google OAuth 2.0 beserta state anti-CSRF.
     */
    public function buildGoogleAuthUrl(string $redirectUri, string $mode = 'login'): ?string
    {
        $settings = new SettingService();
        if (!$settings->bool('auth_google_enabled', false)) {
            return null;
        }
        $clientId = trim($settings->string('google_client_id', ''));
        $clientSecret = $settings->secret('google_client_secret_enc', 'GOOGLE_CLIENT_SECRET');
        if ($clientId === '' || $clientSecret === '') {
            return null;
        }

        $state = bin2hex(random_bytes(24));
        Session::set('google_oauth_state', $state);
        Session::set('google_oauth_mode', $mode === 'register' ? 'register' : 'login');

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ];
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Memproses callback langsung dari Google OAuth 2.0 (tukar code -> token -> userinfo).
     *
     * @return array{ok: bool, status?: string, error?: string}
     */
    public function handleGoogleOAuthCallback(
        string $code,
        string $state,
        string $redirectUri,
        string $ip,
        string $userAgent
    ): array {
        $settings = new SettingService();
        if (!$settings->bool('auth_google_enabled', false)) {
            return ['ok' => false, 'error' => 'Login Google sedang dinonaktifkan oleh admin.'];
        }

        $expectedState = (string) (Session::get('google_oauth_state') ?? '');
        Session::remove('google_oauth_state');
        if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
            return ['ok' => false, 'error' => 'Sesi verifikasi Google tidak valid atau kedaluwarsa. Silakan coba lagi.'];
        }

        if ($code === '') {
            return ['ok' => false, 'error' => 'Kode otorisasi Google tidak ditemukan.'];
        }

        $limit = $this->rateLimit->check('google_oauth', $ip, 15, 300, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $clientId = trim($settings->string('google_client_id', ''));
        $clientSecret = $settings->secret('google_client_secret_enc', 'GOOGLE_CLIENT_SECRET');
        if ($clientId === '' || $clientSecret === '') {
            return ['ok' => false, 'error' => Copy::get('auth.google_not_configured')];
        }

        // 1. Tukar authorization code dengan access_token di endpoint resmi Google
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]),
        ]);
        $tokenRaw = curl_exec($ch);
        $tokenHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $tokenData = is_string($tokenRaw) ? json_decode($tokenRaw, true) : null;
        $accessToken = is_array($tokenData) ? (string) ($tokenData['access_token'] ?? '') : '';
        if ($tokenHttp !== 200 || $accessToken === '') {
            return ['ok' => false, 'error' => 'Gagal menukar kode otorisasi Google. Pastikan Client ID, Secret, dan Redirect URI sudah cocok.'];
        }

        // 2. Ambil profil terverifikasi dari Google OpenID Connect userinfo
        $chInfo = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
        curl_setopt_array($chInfo, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
            ],
        ]);
        $infoRaw = curl_exec($chInfo);
        $infoHttp = (int) curl_getinfo($chInfo, CURLINFO_HTTP_CODE);
        curl_close($chInfo);

        $profile = is_string($infoRaw) ? json_decode($infoRaw, true) : null;
        $googleSub = is_array($profile) ? trim((string) ($profile['sub'] ?? '')) : '';
        $email = is_array($profile) ? strtolower(trim((string) ($profile['email'] ?? ''))) : '';
        $emailVerified = is_array($profile) && !empty($profile['email_verified']);
        $name = is_array($profile) ? trim((string) ($profile['name'] ?? '')) : '';

        if ($infoHttp !== 200 || $googleSub === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
            return ['ok' => false, 'error' => 'Akun Google tidak memiliki email terverifikasi.'];
        }

        // 3. Cek apakah user sudah ada berdasarkan google_sub atau email
        $user = $this->users->findByGoogleSub($googleSub) ?? $this->users->findByEmail($email);
        if ($user !== null) {
            if (empty($user['is_active'])) {
                return ['ok' => false, 'error' => Copy::get('auth.account_disabled')];
            }
            $this->users->linkGoogleSub((int) $user['id'], $googleSub);

            $isAdmin = ($user['role'] ?? '') === 'admin';
            $hasTotp = !empty($user['totp_secret']);
            if ($isAdmin && $hasTotp) {
                Session::regenerate();
                Session::set('pending_admin_2fa_user_id', (int) $user['id']);
                return ['ok' => true, 'status' => 'requires_2fa'];
            }

            Session::regenerate();
            if ($isAdmin) {
                Session::set('admin_2fa_verified', true);
            }
            Session::set('auth_user', [
                'id' => (int) $user['id'],
                'name' => (string) $user['name'],
                'email' => (string) $user['email'],
                'role' => (string) $user['role'],
                'is_super_admin' => !empty($user['is_super_admin']),
                'kyc_status' => (string) $user['kyc_status'],
                'avatar_path' => (string) ($user['avatar_path'] ?? ''),
            ]);
            $this->users->recordSuccessfulLogin((int) $user['id']);
            $this->audit->record(
                (int) $user['id'],
                (string) $user['role'],
                'google_oauth_login',
                'user',
                (string) $user['id'],
                $ip,
                $userAgent,
                null,
                ['email' => $email]
            );
            return ['ok' => true, 'status' => 'logged_in'];
        }

        // 4. User baru -> simpan di session untuk konfirmasi usia & syarat ketentuan
        Session::set('pending_google_register', [
            'google_sub' => $googleSub,
            'email' => $email,
            'name' => $name !== '' ? $name : explode('@', $email)[0],
        ]);
        return ['ok' => true, 'status' => 'needs_registration'];
    }

    /**
     * Menyelesaikan pendaftaran akun baru dari Direct Google OAuth 2.0.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function completeGoogleRegistration(array $input, string $ip, string $userAgent): array
    {
        $pending = Session::get('pending_google_register');
        if (!is_array($pending) || empty($pending['email']) || empty($pending['google_sub'])) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.session_expired')]];
        }

        $name = trim((string) ($input['name'] ?? ($pending['name'] ?? '')));
        $ageConfirmed = !empty($input['confirm_age']);
        $termsAccepted = !empty($input['accept_terms']);

        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['name'] = Copy::get('auth.err_name');
        }
        if (!$ageConfirmed) {
            $errors['confirm_age'] = Copy::get('auth.err_age');
        }
        if (!$termsAccepted) {
            $errors['accept_terms'] = Copy::get('auth.err_terms');
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $email = strtolower(trim((string) $pending['email']));
        $googleSub = (string) $pending['google_sub'];

        if ($this->users->findByEmail($email) !== null) {
            Session::remove('pending_google_register');
            return ['ok' => false, 'errors' => ['form' => Copy::get('auth.err_email_taken')]];
        }

        $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $userId = $this->users->create([
                'name' => $name,
                'email' => $email,
                'password_hash' => $hash,
                'role' => 'buyer',
                'google_sub' => $googleSub,
            ]);
            $this->wallets->createForUser($userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'errors' => ['form' => 'Gagal menyelesaikan pendaftaran akun Google.']];
        }

        Session::remove('pending_google_register');
        $this->audit->record(
            $userId,
            'buyer',
            'user_registered_google_oauth',
            'user',
            (string) $userId,
            $ip,
            $userAgent,
            null,
            ['email' => $email, 'method' => 'google_oauth']
        );

        Session::regenerate();
        Session::set('auth_user', [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'buyer',
            'is_super_admin' => false,
            'kyc_status' => 'none',
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Meminta tautan atur ulang kata sandi (anti-user-enumeration + rate limit).
     *
     * @return array{ok: bool, message?: string, dev_link?: string, error?: string}
     */
    public function requestPasswordReset(string $email, string $appBaseUrl, string $ip, string $userAgent): array
    {
        $limit = $this->rateLimit->check('password_reset', $ip, 5, 600, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('auth.rate_limited')];
        }

        $cleanEmail = strtolower(trim($email));
        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => Copy::get('auth.err_email')];
        }

        $genericMsg = 'Jika email tersebut terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim ke kotak masuk kamu. Berlaku 30 menit.';
        $user = $this->users->findByEmail($cleanEmail);
        if ($user === null || empty($user['is_active'])) {
            return ['ok' => true, 'message' => $genericMsg];
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $pdo = Database::connection();

        // Batalkan token lama yang belum dipakai milik user ini
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
            ->execute(['uid' => (int) $user['id']]);

        $pdo->prepare("
            INSERT INTO password_resets (user_id, token_hash, expires_at, created_ip)
            VALUES (:uid, :th, NOW() + INTERVAL '30 minutes', :ip)
        ")->execute([
            'uid' => (int) $user['id'],
            'th' => $tokenHash,
            'ip' => $ip,
        ]);

        $resetUrl = rtrim($appBaseUrl, '/') . '/reset-sandi?token=' . rawurlencode($rawToken);
        $name = (string) ($user['name'] ?? 'Pengguna');
        $subject = 'Atur Ulang Kata Sandi Akun Titip Dulu';
        $html = '<div style="font-family:sans-serif;line-height:1.6;color:#111827;max-width:540px;margin:0 auto;">'
            . '<h2 style="color:#0B3B5C;margin-bottom:8px;">Atur Ulang Kata Sandi</h2>'
            . '<p>Halo ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Kami menerima permintaan untuk mengatur ulang kata sandi akun Titip Dulu kamu. Klik tombol di bawah ini untuk membuat kata sandi baru (tautan berlaku 30 menit dan hanya bisa dipakai sekali):</p>'
            . '<p style="margin:24px 0;"><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '" style="background:#00B65E;color:#ffffff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:700;display:inline-block;">Atur Kata Sandi Baru</a></p>'
            . '<p style="font-size:12px;color:#5B6578;">Jika tombol tidak berfungsi, salin tautan ini ke browser kamu:<br>' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p style="font-size:12px;color:#5B6578;">Jika kamu tidak pernah meminta ini, abaikan email ini. Kata sandi kamu tidak akan berubah.</p>'
            . '</div>';
        $plain = "Halo {$name},\n\nKlik tautan berikut untuk mengatur ulang kata sandi akun Titip Dulu kamu (berlaku 30 menit):\n{$resetUrl}\n\nJika kamu tidak meminta ini, abaikan email ini.";

        $mailer = new MailerService();
        $mailer->send($cleanEmail, $subject, $html, $plain);

        $this->audit->record(
            (int) $user['id'],
            (string) $user['role'],
            'password_reset_requested',
            'user',
            (string) $user['id'],
            $ip,
            $userAgent,
            null,
            ['email' => $cleanEmail]
        );

        $settings = new SettingService();
        $isLogMode = !Env::isProduction() && $settings->string('mail_driver', 'log') !== 'smtp';

        return [
            'ok' => true,
            'message' => $genericMsg,
            'dev_link' => $isLogMode ? $resetUrl : '',
        ];
    }

    /**
     * Memeriksa apakah token reset masih valid dan belum dipakai.
     *
     * @return array<string, mixed>|null
     */
    public function validatePasswordResetToken(string $rawToken): ?array
    {
        $clean = trim($rawToken);
        if ($clean === '' || strlen($clean) < 32) {
            return null;
        }
        $hash = hash('sha256', $clean);
        $stmt = Database::connection()->prepare('
            SELECT pr.id, pr.user_id, u.email, u.name, u.role
            FROM password_resets pr
            JOIN users u ON u.id = pr.user_id
            WHERE pr.token_hash = :th
              AND pr.used_at IS NULL
              AND pr.expires_at > NOW()
              AND u.is_active = TRUE
            LIMIT 1
        ');
        $stmt->execute(['th' => $hash]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Menyelesaikan reset kata sandi dengan token sekali pakai.
     *
     * @return array{ok: bool, error?: string}
     */
    public function completePasswordReset(
        string $rawToken,
        string $newPassword,
        string $confirmPassword,
        string $ip,
        string $userAgent
    ): array {
        $row = $this->validatePasswordResetToken($rawToken);
        if ($row === null) {
            return ['ok' => false, 'error' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'];
        }
        if (strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => Copy::get('auth.err_password_min')];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => Copy::get('auth.err_password_match')];
        }

        $hash = password_hash($newPassword, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET password_hash = :ph, updated_at = NOW() WHERE id = :uid')
                ->execute(['ph' => $hash, 'uid' => (int) $row['user_id']]);
            $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
                ->execute(['uid' => (int) $row['user_id']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'error' => 'Gagal menyimpan kata sandi baru. Coba lagi.'];
        }

        $this->audit->record(
            (int) $row['user_id'],
            (string) $row['role'],
            'password_reset_completed',
            'user',
            (string) $row['user_id'],
            $ip,
            $userAgent,
            null,
            ['email' => $row['email']]
        );

        return ['ok' => true];
    }

    public function logout(): void
    {
        Session::destroy();
    }
}
