<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Session;
use App\Core\Totp;
use App\Repositories\UserRepository;
use PDO;

/**
 * Layanan keamanan akun mandiri untuk pengguna & admin:
 * - Aktivasi & penonaktifan 2FA (TOTP Authenticator)
 * - Pembaruan profil (nama & nomor HP)
 * - Ganti / atur kata sandi (Argon2id)
 */
final class AccountSecurityService
{
    private PDO $pdo;
    private UserRepository $users;
    private AuditLogService $audit;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->users = new UserRepository($this->pdo);
        $this->audit = new AuditLogService();
    }

    /**
     * Memulai setup 2FA: simpan secret sementara di session sampai user mengonfirmasi kode 6 digit.
     *
     * @return array{secret: string, uri: string}
     */
    public function startTwoFactorSetup(int $userId, string $email): array
    {
        $pending = Session::get('pending_2fa_setup');
        if (is_array($pending) && (int) ($pending['user_id'] ?? 0) === $userId && !empty($pending['secret'])) {
            $secret = (string) $pending['secret'];
        } else {
            $secret = Totp::generateSecret(32);
            Session::set('pending_2fa_setup', [
                'user_id' => $userId,
                'secret' => $secret,
                'created_at' => time(),
            ]);
        }

        return [
            'secret' => $secret,
            'uri' => Totp::provisioningUri($secret, $email, 'Titip Dulu'),
        ];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function confirmTwoFactorEnable(int $userId, string $code, string $ip, string $userAgent): array
    {
        $pending = Session::get('pending_2fa_setup');
        if (!is_array($pending) || (int) ($pending['user_id'] ?? 0) !== $userId || empty($pending['secret'])) {
            return ['ok' => false, 'error' => 'Sesi pengaturan 2FA tidak ditemukan. Silakan mulai ulang aktivasi 2FA.'];
        }

        $secret = (string) $pending['secret'];
        if (!Totp::verifyCode($secret, $code)) {
            return ['ok' => false, 'error' => 'Kode 6 digit tidak valid atau sudah kedaluwarsa. Periksa aplikasi autentikator kamu.'];
        }

        $encrypted = Crypto::encrypt($secret);
        $stmt = $this->pdo->prepare('
            UPDATE users
            SET totp_secret = :sec,
                totp_enabled = TRUE,
                updated_at = NOW()
            WHERE id = :uid
        ');
        $stmt->execute(['sec' => $encrypted, 'uid' => $userId]);

        Session::remove('pending_2fa_setup');
        $user = $this->users->findById($userId);
        $role = (string) ($user['role'] ?? 'buyer');
        $this->audit->record($userId, $role, 'user_2fa_enabled', 'user', (string) $userId, $ip, $userAgent, ['totp_enabled' => false], ['totp_enabled' => true]);

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function disableTwoFactor(int $userId, string $code, string $ip, string $userAgent): array
    {
        $user = $this->users->findById($userId);
        if ($user === null || empty($user['totp_enabled']) || empty($user['totp_secret'])) {
            return ['ok' => false, 'error' => '2FA tidak dalam keadaan aktif pada akun ini.'];
        }

        $secret = Crypto::decrypt((string) $user['totp_secret']);
        if (!Totp::verifyCode($secret, $code)) {
            return ['ok' => false, 'error' => 'Kode 6 digit 2FA tidak sesuai. Masukkan kode aktif dari aplikasi autentikator kamu.'];
        }

        $stmt = $this->pdo->prepare('
            UPDATE users
            SET totp_enabled = FALSE,
                totp_secret = NULL,
                updated_at = NOW()
            WHERE id = :uid
        ');
        $stmt->execute(['uid' => $userId]);

        $this->audit->record($userId, (string) $user['role'], 'user_2fa_disabled', 'user', (string) $userId, $ip, $userAgent, ['totp_enabled' => true], ['totp_enabled' => false]);
        $this->sendSecurityAlert(
            (string) ($user['email'] ?? ''),
            (string) ($user['name'] ?? 'Pengguna'),
            'Peringatan Keamanan: 2FA Akun Titip Dulu Dinonaktifkan',
            'Autentikasi dua faktor (2FA) pada akun Titip Dulu kamu baru saja dinonaktifkan dari IP ' . $ip . '. Jika ini bukan kamu, segera ganti kata sandi dan hubungi admin.'
        );
        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function updateProfile(int $userId, string $name, string $phone, string $avatarPath = ''): array
    {
        $cleanName = trim($name);
        $cleanPhone = preg_replace('/[^0-9+]+/', '', trim($phone)) ?? '';
        $cleanAvatar = trim($avatarPath);

        if (mb_strlen($cleanName) < 3 || mb_strlen($cleanName) > 120) {
            return ['ok' => false, 'error' => 'Nama lengkap harus terdiri dari 3 sampai 120 karakter.'];
        }
        if ($cleanPhone !== '' && (strlen($cleanPhone) < 9 || strlen($cleanPhone) > 16)) {
            return ['ok' => false, 'error' => 'Nomor HP harus terdiri dari 9 sampai 16 digit.'];
        }

        $hasValidAvatar = $cleanAvatar !== '' && \App\Core\Avatar::isValidLocalPath($cleanAvatar);
        if ($hasValidAvatar) {
            $stmt = $this->pdo->prepare('UPDATE users SET name = :name, phone = :phone, avatar_path = :av, updated_at = NOW() WHERE id = :uid');
            $stmt->execute([
                'name' => $cleanName,
                'phone' => $cleanPhone !== '' ? $cleanPhone : null,
                'av' => $cleanAvatar,
                'uid' => $userId,
            ]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE users SET name = :name, phone = :phone, updated_at = NOW() WHERE id = :uid');
            $stmt->execute([
                'name' => $cleanName,
                'phone' => $cleanPhone !== '' ? $cleanPhone : null,
                'uid' => $userId,
            ]);
        }

        $authUser = Session::get('auth_user');
        if (is_array($authUser) && (int) ($authUser['id'] ?? 0) === $userId) {
            $authUser['name'] = $cleanName;
            if ($hasValidAvatar) {
                $authUser['avatar_path'] = $cleanAvatar;
            }
            Session::set('auth_user', $authUser);
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function changePassword(int $userId, string $newPassword, string $confirmPassword, string $ip, string $userAgent): array
    {
        if (strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => 'Kata sandi baru minimal 8 karakter.'];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => 'Konfirmasi kata sandi tidak sama.'];
        }

        $hash = password_hash($newPassword, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :uid');
        $stmt->execute(['hash' => $hash, 'uid' => $userId]);

        $user = $this->users->findById($userId);
        $this->audit->record($userId, (string) ($user['role'] ?? 'buyer'), 'user_password_changed', 'user', (string) $userId, $ip, $userAgent);
        $this->sendSecurityAlert(
            (string) ($user['email'] ?? ''),
            (string) ($user['name'] ?? 'Pengguna'),
            'Peringatan Keamanan: Kata Sandi Akun Titip Dulu Diubah',
            'Kata sandi akun Titip Dulu kamu baru saja diubah dari IP ' . $ip . '. Jika ini bukan kamu, segera hubungi admin.'
        );
        return ['ok' => true];
    }

    public function sendSecurityAlert(string $email, string $name, string $subject, string $message): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $html = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1C1917;background:#FBF9F4;border:1px solid #E4DDD0;border-radius:12px;">'
            . '<h3 style="margin:0 0 10px;color:#991B1B;">' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h3>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Halo <strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p style="margin:0;font-size:14px;line-height:1.6;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div>';
        (new MailerService())->send($email, $subject, $html, "Halo {$name},\n\n{$message}\n\nTitip Dulu");
    }
}
