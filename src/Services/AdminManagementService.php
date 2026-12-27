<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Layanan manajemen penuh untuk Admin:
 * - Kelola Game/Kategori (tambah, edit, aktif/nonaktif, upload icon & cover)
 * - Kelola Pengguna & Inspeksi Rekening Penjual
 * - Moderasi Laporan Listing
 * - Pengaturan Sistem (settings)
 * - Audit Logs
 */
final class AdminManagementService
{
    private const PUBLIC_ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private PDO $pdo;
    private AuditLogService $audit;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->audit = new AuditLogService();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllGames(): array
    {
        $stmt = $this->pdo->query("
            SELECT g.*,
                   (SELECT COUNT(*) FROM listings l WHERE l.game_id = g.id AND l.status <> 'deleted') AS listing_count
            FROM games g
            ORDER BY g.sort_order ASC, g.name ASC
        ");
        $rows = $stmt->fetchAll() ?: [];
        foreach ($rows as &$row) {
            $row['allowed_delivery_methods'] = json_decode((string) ($row['allowed_delivery_methods'] ?? '[]'), true) ?: [];
            $row['attribute_schema'] = json_decode((string) ($row['attribute_schema'] ?? '{}'), true) ?: [];
        }
        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findGameById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM games WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        $row['allowed_delivery_methods'] = json_decode((string) ($row['allowed_delivery_methods'] ?? '[]'), true) ?: [];
        $row['attribute_schema'] = json_decode((string) ($row['attribute_schema'] ?? '{}'), true) ?: [];
        return $row;
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string}
     */
    public function saveGame(?int $gameId, array $post, array $files, int $adminId, string $ip, string $userAgent): array
    {
        $name = trim((string) ($post['name'] ?? ''));
        $slug = strtolower(trim((string) ($post['slug'] ?? '')));
        $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        $riskNote = trim((string) ($post['risk_note'] ?? ''));
        $seoDescription = trim((string) ($post['seo_description'] ?? ''));
        $accentColor = trim((string) ($post['accent_color'] ?? '#0B3B5C'));
        $sortOrder = (int) ($post['sort_order'] ?? 50);
        $isActive = !empty($post['is_active']);

        if (mb_strlen($name) < 2 || $slug === '') {
            return ['ok' => false, 'error' => 'Nama game dan slug wajib diisi.'];
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#0B3B5C';
        }

        $methods = is_array($post['allowed_delivery_methods'] ?? null) ? $post['allowed_delivery_methods'] : [];
        $validMethods = ['auction_house', 'mail', 'in_game_trade', 'guild_bank', 'gift', 'drop_at_location', 'account_credentials'];
        $methods = array_values(array_intersect($validMethods, array_map('strval', $methods)));
        if ($methods === []) {
            return ['ok' => false, 'error' => 'Pilih minimal satu metode serah terima.'];
        }

        $platforms = is_array($post['platforms'] ?? null) ? $post['platforms'] : [];
        $validPlatforms = ['mobile', 'pc', 'console'];
        $platforms = array_values(array_intersect($validPlatforms, array_map('strval', $platforms)));
        if ($platforms === []) {
            $platforms = ['mobile'];
        }
        $genre = trim((string) ($post['genre'] ?? 'lainnya'));
        if ($genre === '') {
            $genre = 'lainnya';
        }

        $schemaRaw = trim((string) ($post['attribute_schema'] ?? ''));
        if ($schemaRaw === '') {
            $schemaRaw = '{"fields":[{"name":"item_name","label":"Nama item atau akun","type":"text","required":true,"filterable":false},{"name":"server_region","label":"Server atau region","type":"text","required":true,"filterable":true},{"name":"quantity","label":"Jumlah","type":"number","min":1,"max":999,"required":true,"filterable":false}]}';
        }
        $decodedSchema = json_decode($schemaRaw, true);
        if (!is_array($decodedSchema) || !isset($decodedSchema['fields']) || !is_array($decodedSchema['fields'])) {
            return ['ok' => false, 'error' => 'Format JSON attribute_schema tidak valid (wajib memiliki key "fields").'];
        }

        $existing = $gameId !== null ? $this->findGameById($gameId) : null;
        $iconPath = $existing['icon_path'] ?? null;
        $coverPath = $existing['cover_path'] ?? null;

        if (!empty($files['icon_file']) && (int) ($files['icon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->storePublicGameAsset($files['icon_file'], $slug . '-icon');
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $iconPath = $up['path'];
        }

        if (!empty($files['cover_file']) && (int) ($files['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->storePublicGameAsset($files['cover_file'], $slug . '-cover');
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $coverPath = $up['path'];
        }

        if ($existing === null) {
            $stmt = $this->pdo->prepare('
                INSERT INTO games (slug, name, is_active, allowed_delivery_methods, attribute_schema, risk_note, seo_description, accent_color, icon_path, cover_path, platforms, genre, sort_order)
                VALUES (:slug, :name, :is_active, :methods, :schema, :risk_note, :seo_description, :accent_color, :icon_path, :cover_path, :platforms, :genre, :sort_order)
                RETURNING id
            ');
            $stmt->execute([
                'slug' => $slug,
                'name' => $name,
                'is_active' => $isActive ? 'true' : 'false',
                'methods' => json_encode($methods),
                'schema' => json_encode($decodedSchema, JSON_UNESCAPED_UNICODE),
                'risk_note' => $riskNote !== '' ? $riskNote : 'Periksa detail barang dan ikuti alur rekening bersama Titip Dulu.',
                'seo_description' => $seoDescription !== '' ? $seoDescription : null,
                'accent_color' => $accentColor,
                'icon_path' => $iconPath,
                'cover_path' => $coverPath,
                'platforms' => json_encode($platforms),
                'genre' => $genre,
                'sort_order' => $sortOrder,
            ]);
            $newId = (int) $stmt->fetchColumn();
            $this->audit->record($adminId, 'admin', 'game_created', 'game', (string) $newId, $ip, $userAgent, null, ['slug' => $slug, 'name' => $name]);
        } else {
            $stmt = $this->pdo->prepare('
                UPDATE games
                SET slug = :slug, name = :name, is_active = :is_active,
                    allowed_delivery_methods = :methods, attribute_schema = :schema,
                    risk_note = :risk_note, seo_description = :seo_description, accent_color = :accent_color,
                    icon_path = :icon_path, cover_path = :cover_path,
                    platforms = :platforms, genre = :genre,
                    sort_order = :sort_order, updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'id' => (int) $existing['id'],
                'slug' => $slug,
                'name' => $name,
                'is_active' => $isActive ? 'true' : 'false',
                'methods' => json_encode($methods),
                'schema' => json_encode($decodedSchema, JSON_UNESCAPED_UNICODE),
                'risk_note' => $riskNote,
                'seo_description' => $seoDescription !== '' ? $seoDescription : null,
                'accent_color' => $accentColor,
                'icon_path' => $iconPath,
                'cover_path' => $coverPath,
                'platforms' => json_encode($platforms),
                'genre' => $genre,
                'sort_order' => $sortOrder,
            ]);
            $this->audit->record(
                $adminId,
                'admin',
                'game_updated',
                'game',
                (string) $existing['id'],
                $ip,
                $userAgent,
                ['name' => $existing['name'], 'is_active' => $existing['is_active']],
                ['name' => $name, 'is_active' => $isActive, 'icon_path' => $iconPath, 'cover_path' => $coverPath]
            );
        }

        GameService::clearCache();
        return ['ok' => true];
    }

    public function toggleGameActive(int $gameId, int $adminId, string $ip, string $userAgent): void
    {
        $game = $this->findGameById($gameId);
        if ($game === null) {
            return;
        }
        $next = empty($game['is_active']);
        $stmt = $this->pdo->prepare('UPDATE games SET is_active = :act, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['act' => $next ? 'true' : 'false', 'id' => $gameId]);
        $this->audit->record($adminId, 'admin', 'game_toggled', 'game', (string) $gameId, $ip, $userAgent, ['is_active' => (bool) $game['is_active']], ['is_active' => $next]);
        GameService::clearCache();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUsersWithBanks(string $q = '', string $kyc = ''): array
    {
        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(LOWER(u.name) LIKE LOWER(:q1) OR LOWER(u.email) LIKE LOWER(:q2) OR LOWER(COALESCE(u.bank_account_number, \'\')) LIKE LOWER(:q3) OR LOWER(COALESCE(u.bank_account_name, \'\')) LIKE LOWER(:q4))';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        if ($kyc !== '' && in_array($kyc, ['none', 'pending', 'verified', 'rejected'], true)) {
            $where[] = 'u.kyc_status = :kyc';
            $params['kyc'] = $kyc;
        }

        $sql = '
            SELECT u.id, u.name, u.email, u.role, u.is_super_admin, u.is_active, u.kyc_status,
                   u.seller_tier, u.official_store_name, u.avatar_path,
                   u.bank_name, u.bank_account_number, u.bank_account_name,
                   u.created_at, u.last_login_at,
                   COALESCE(w.available_balance, 0) AS available_balance,
                   COALESCE(w.pending_balance, 0) AS pending_balance,
                   (SELECT COUNT(*) FROM listings l WHERE l.seller_id = u.id AND l.status = \'active\') AS active_listings
            FROM users u
            LEFT JOIN wallets w ON w.user_id = u.id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY u.is_super_admin DESC, CASE WHEN u.role = \'admin\' THEN 0 ELSE 1 END, u.created_at DESC
            LIMIT 100
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function isSuperAdmin(int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT is_super_admin, role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) && ($row['role'] ?? '') === 'admin' && !empty($row['is_super_admin']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findUserForAdminEdit(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, name, email, phone, role, is_super_admin, is_active, kyc_status, seller_tier, avatar_path
            FROM users
            WHERE id = :id
            LIMIT 1
        ');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * Super Admin bisa edit semua pengguna (termasuk Admin biasa).
     * Admin biasa bisa edit pengguna non-admin (buyer/seller), tetapi tidak bisa edit Super Admin atau sesama Admin.
     *
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string}
     */
    public function updateUserByAdmin(int $targetUserId, array $post, int $actorAdminId, string $ip, string $userAgent): array
    {
        $target = $this->findUserForAdminEdit($targetUserId);
        if ($target === null) {
            return ['ok' => false, 'error' => 'Pengguna tidak ditemukan.'];
        }

        $actorIsSuper = $this->isSuperAdmin($actorAdminId);
        $targetIsSuper = !empty($target['is_super_admin']);
        $targetIsAdmin = ($target['role'] ?? '') === 'admin';

        if (!$actorIsSuper && ($targetIsSuper || $targetIsAdmin)) {
            return ['ok' => false, 'error' => 'Akses ditolak. Admin biasa tidak dapat mengubah data Super Admin atau sesama Admin.'];
        }

        $name = trim((string) ($post['name'] ?? ''));
        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $phone = trim((string) ($post['phone'] ?? ''));
        $kycStatus = trim((string) ($post['kyc_status'] ?? (string) $target['kyc_status']));
        $sellerTier = trim((string) ($post['seller_tier'] ?? (string) ($target['seller_tier'] ?? 'regular')));
        $newPassword = (string) ($post['new_password'] ?? '');

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            return ['ok' => false, 'error' => 'Nama pengguna harus 3 sampai 120 karakter.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Format email tidak valid.'];
        }
        if (!in_array($kycStatus, ['none', 'pending', 'verified', 'rejected'], true)) {
            $kycStatus = (string) $target['kyc_status'];
        }
        if (!in_array($sellerTier, ['regular', 'star_seller', 'official_store'], true)) {
            $sellerTier = 'regular';
        }
        if ($newPassword !== '' && strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => 'Kata sandi baru minimal 8 karakter.'];
        }

        $dup = $this->pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) AND id <> :id LIMIT 1');
        $dup->execute(['email' => $email, 'id' => $targetUserId]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'Email tersebut sudah digunakan oleh akun lain.'];
        }

        // Perubahan peran (buyer / seller / admin / super_admin) KHUSUS Super Admin
        $nextRole = (string) ($target['role'] ?? 'buyer');
        $nextSuper = !empty($target['is_super_admin']);
        if ($actorIsSuper && isset($post['access_role'])) {
            $reqRole = trim((string) $post['access_role']);
            if (in_array($reqRole, ['buyer', 'seller', 'admin', 'super_admin'], true)) {
                $candidateRole = $reqRole === 'super_admin' ? 'admin' : $reqRole;
                $candidateSuper = $reqRole === 'super_admin';

                // Anti-lockout 1: Super Admin tidak boleh menurunkan peran dirinya sendiri
                if ($targetUserId === $actorAdminId && !$candidateSuper) {
                    return ['ok' => false, 'error' => 'Kamu tidak dapat menurunkan peran Super Admin milik akunmu sendiri.'];
                }

                // Anti-lockout 2: pastikan selalu ada minimal 1 Super Admin aktif di sistem
                if ($targetIsSuper && !$candidateSuper) {
                    $superCount = (int) $this->pdo->query("
                        SELECT COUNT(*) FROM users
                        WHERE role = 'admin' AND is_super_admin = TRUE AND is_active = TRUE
                    ")->fetchColumn();
                    if ($superCount <= 1) {
                        return ['ok' => false, 'error' => 'Tidak dapat menurunkan Super Admin terakhir yang aktif di sistem.'];
                    }
                }

                $nextRole = $candidateRole;
                $nextSuper = $candidateSuper;
            }
        }

        $params = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? mb_substr($phone, 0, 30) : null,
            'kyc' => $kycStatus,
            'tier' => $sellerTier,
            'role' => $nextRole,
            'is_super' => $nextSuper ? 'true' : 'false',
            'id' => $targetUserId,
        ];

        $passwordSql = '';
        if ($newPassword !== '') {
            $params['hash'] = password_hash($newPassword, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 1,
            ]);
            $passwordSql = ', password_hash = :hash';
        }

        $upd = $this->pdo->prepare("
            UPDATE users
            SET name = :name,
                email = :email,
                phone = :phone,
                kyc_status = :kyc,
                seller_tier = :tier,
                role = :role,
                is_super_admin = :is_super
                {$passwordSql},
                updated_at = NOW()
            WHERE id = :id
        ");
        $upd->execute($params);

        $this->audit->record(
            $actorAdminId,
            'admin',
            'user_updated_by_admin',
            'user',
            (string) $targetUserId,
            $ip,
            $userAgent,
            [
                'name' => $target['name'],
                'email' => $target['email'],
                'role' => $target['role'],
                'is_super_admin' => (bool) $target['is_super_admin'],
                'kyc_status' => $target['kyc_status'],
                'seller_tier' => $target['seller_tier'],
            ],
            [
                'name' => $name,
                'email' => $email,
                'role' => $nextRole,
                'is_super_admin' => $nextSuper,
                'kyc_status' => $kycStatus,
                'seller_tier' => $sellerTier,
                'password_changed' => $newPassword !== '',
            ]
        );

        return ['ok' => true];
    }

    /**
     * Hanya Super Admin yang boleh membuat akun Admin baru.
     *
     * @param array<string, mixed> $post
     * @return array{ok: bool, error?: string}
     */
    public function createAdminUser(array $post, int $actorAdminId, string $ip, string $userAgent): array
    {
        if (!$this->isSuperAdmin($actorAdminId)) {
            return ['ok' => false, 'error' => 'Akses ditolak. Hanya Super Admin yang dapat membuat akun admin baru.'];
        }

        $name = trim((string) ($post['name'] ?? ''));
        $rawEmail = strtolower(trim((string) ($post['email'] ?? '')));
        $password = (string) ($post['password'] ?? '');

        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            return ['ok' => false, 'error' => 'Nama atau username admin minimal 3 karakter.'];
        }
        if ($rawEmail !== '' && !str_contains($rawEmail, '@')) {
            $rawEmail .= '@titipdulu.com';
        }
        if (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Format email admin tidak valid.'];
        }
        if (strlen($password) < 8) {
            return ['ok' => false, 'error' => 'Kata sandi admin minimal 8 karakter.'];
        }

        $check = $this->pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $check->execute(['email' => $rawEmail]);
        if ($check->fetch()) {
            return ['ok' => false, 'error' => 'Email tersebut sudah terdaftar. Gunakan email lain.'];
        }

        $hash = password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO users (name, email, password_hash, role, is_super_admin, kyc_status, is_active, avatar_path, age_confirmed_at, terms_accepted_at)
                VALUES (:name, :email, :hash, 'admin', FALSE, 'verified', TRUE, :avatar_path, NOW(), NOW())
                RETURNING id
            ");
            $stmt->execute([
                'name' => $name,
                'email' => $rawEmail,
                'hash' => $hash,
                'avatar_path' => \App\Core\Avatar::randomLocalPath(),
            ]);
            $newId = (int) $stmt->fetchColumn();
            (new \App\Repositories\WalletRepository())->createForUser($newId);
            $this->pdo->commit();

            $this->audit->record(
                $actorAdminId,
                'admin',
                'admin_created',
                'user',
                (string) $newId,
                $ip,
                $userAgent,
                null,
                ['name' => $name, 'email' => $rawEmail, 'role' => 'admin', 'is_super_admin' => false]
            );

            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'error' => 'Gagal membuat akun admin baru.'];
        }
    }

    public function toggleUserActive(int $targetUserId, int $adminId, string $ip, string $userAgent): bool
    {
        if ($targetUserId === $adminId) {
            return false;
        }
        $stmt = $this->pdo->prepare('SELECT id, is_active, role, is_super_admin FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $targetUserId]);
        $u = $stmt->fetch();
        if (!is_array($u)) {
            return false;
        }
        // Tidak ada yang boleh menonaktifkan Super Admin; Admin biasa tidak boleh menonaktifkan sesama Admin
        if (!empty($u['is_super_admin'])) {
            return false;
        }
        if (($u['role'] ?? '') === 'admin' && !$this->isSuperAdmin($adminId)) {
            return false;
        }
        $next = empty($u['is_active']);
        $upd = $this->pdo->prepare('UPDATE users SET is_active = :act, updated_at = NOW() WHERE id = :id');
        $upd->execute(['act' => $next ? 'true' : 'false', 'id' => $targetUserId]);
        $this->audit->record($adminId, 'admin', 'user_status_changed', 'user', (string) $targetUserId, $ip, $userAgent, ['is_active' => (bool) $u['is_active']], ['is_active' => $next]);
        return true;
    }

    /**
     * Aksi massal aktifkan / nonaktifkan banyak akun sekaligus dengan proteksi RBAC penuh.
     *
     * @param list<int> $targetIds
     * @return array{updated: int, skipped: int}
     */
    public function bulkUpdateUserStatus(array $targetIds, bool $activate, int $adminId, string $ip, string $userAgent): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $targetIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return ['updated' => 0, 'skipped' => 0];
        }

        $actorIsSuper = $this->isSuperAdmin($adminId);
        $updatedIds = [];
        $skipped = 0;

        $sel = $this->pdo->prepare('SELECT id, is_active, role, is_super_admin FROM users WHERE id = :id LIMIT 1');
        $upd = $this->pdo->prepare('UPDATE users SET is_active = :act, updated_at = NOW() WHERE id = :id');

        foreach ($ids as $tid) {
            if ($tid === $adminId) {
                $skipped++;
                continue;
            }
            $sel->execute(['id' => $tid]);
            $u = $sel->fetch();
            if (!is_array($u)) {
                $skipped++;
                continue;
            }
            if (!empty($u['is_super_admin'])) {
                $skipped++;
                continue;
            }
            if (($u['role'] ?? '') === 'admin' && !$actorIsSuper) {
                $skipped++;
                continue;
            }
            if ((bool) $u['is_active'] === $activate) {
                continue;
            }
            $upd->execute(['act' => $activate ? 'true' : 'false', 'id' => $tid]);
            $updatedIds[] = $tid;
        }

        if ($updatedIds !== []) {
            $this->audit->record(
                $adminId,
                'admin',
                'users_bulk_status_changed',
                'user',
                implode(',', $updatedIds),
                $ip,
                $userAgent,
                null,
                ['target_ids' => $updatedIds, 'is_active' => $activate, 'count' => count($updatedIds)]
            );
        }

        return ['updated' => count($updatedIds), 'skipped' => $skipped];
    }

    /**
     * Daftar seluruh listing katalog untuk moderasi Admin & Super Admin.
     *
     * @return list<array<string, mixed>>
     */
    public function listAllListingsForAdmin(string $q = '', string $status = '', int $gameId = 0): array
    {
        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(LOWER(l.title) LIKE LOWER(:q1) OR LOWER(u.name) LIKE LOWER(:q2) OR LOWER(u.email) LIKE LOWER(:q3) OR CAST(l.id AS TEXT) = :q4)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = trim($q);
        }
        if ($status !== '' && in_array($status, ['active', 'paused', 'rejected', 'sold', 'deleted'], true)) {
            $where[] = 'l.status = :st';
            $params['st'] = $status;
        }
        if ($gameId > 0) {
            $where[] = 'l.game_id = :gid';
            $params['gid'] = $gameId;
        }

        $sql = '
            SELECT l.id, l.title, l.type, l.price, l.status, l.delivery_method,
                   l.moderation_note, l.created_at, l.updated_at,
                   g.name AS game_name, g.slug AS game_slug, g.icon_path AS game_icon_path, g.accent_color AS game_accent_color,
                   u.id AS seller_id, u.name AS seller_name, u.email AS seller_email,
                   (SELECT li.id FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order ASC, li.id ASC LIMIT 1) AS cover_image_id
            FROM listings l
            JOIN games g ON g.id = l.game_id
            JOIN users u ON u.id = l.seller_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY CASE WHEN l.status = \'active\' THEN 0 WHEN l.status = \'rejected\' THEN 1 ELSE 2 END, l.created_at DESC
            LIMIT 150
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function updateListingStatus(int $listingId, string $newStatus, string $note, int $adminId, string $ip, string $userAgent): array
    {
        if (!in_array($newStatus, ['active', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Status moderasi tidak valid.'];
        }
        $stmt = $this->pdo->prepare('SELECT id, title, status FROM listings WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $listingId]);
        $listing = $stmt->fetch();
        if (!is_array($listing)) {
            return ['ok' => false, 'error' => 'Listing tidak ditemukan.'];
        }
        if (($listing['status'] ?? '') === 'sold') {
            return ['ok' => false, 'error' => 'Listing yang sudah terjual tidak dapat diubah statusnya.'];
        }

        $cleanNote = mb_substr(trim($note), 0, 500);
        if ($newStatus === 'rejected' && $cleanNote === '') {
            $cleanNote = 'Dinonaktifkan oleh admin karena tidak sesuai ketentuan katalog.';
        }

        $upd = $this->pdo->prepare('UPDATE listings SET status = :st, moderation_note = :note, updated_at = NOW() WHERE id = :id');
        $upd->execute([
            'st' => $newStatus,
            'note' => $newStatus === 'active' ? null : $cleanNote,
            'id' => $listingId,
        ]);

        $this->audit->record(
            $adminId,
            'admin',
            'listing_moderated',
            'listing',
            (string) $listingId,
            $ip,
            $userAgent,
            ['status' => $listing['status']],
            ['status' => $newStatus, 'note' => $cleanNote]
        );

        return ['ok' => true];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listReports(): array
    {
        return $this->pdo->query('
            SELECT r.*, l.title AS listing_title, l.status AS listing_status, l.id AS listing_id,
                   u.name AS reporter_name, s.name AS seller_name
            FROM reports r
            JOIN listings l ON l.id = r.listing_id
            JOIN users u ON u.id = r.reporter_id
            JOIN users s ON s.id = l.seller_id
            ORDER BY CASE WHEN r.status = \'open\' THEN 0 ELSE 1 END, r.created_at DESC
            LIMIT 100
        ')->fetchAll() ?: [];
    }

    public function reviewReport(int $reportId, int $adminId, string $action, string $note, string $ip, string $userAgent): void
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reports WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $reportId]);
        $rep = $stmt->fetch();
        if (!is_array($rep)) {
            return;
        }

        $newStatus = $action === 'reject_listing' ? 'action_taken' : 'dismissed';
        $this->pdo->beginTransaction();
        try {
            $upd = $this->pdo->prepare('
                UPDATE reports
                SET status = :st, reviewed_by = :aid, review_note = :note, reviewed_at = NOW()
                WHERE id = :id
            ');
            $upd->execute(['st' => $newStatus, 'aid' => $adminId, 'note' => mb_substr(trim($note), 0, 500), 'id' => $reportId]);

            if ($action === 'reject_listing') {
                $updL = $this->pdo->prepare("UPDATE listings SET status = 'rejected', moderation_note = :note, updated_at = NOW() WHERE id = :lid AND status <> 'sold'");
                $updL->execute(['note' => mb_substr(trim($note) ?: 'Dinonaktifkan berdasarkan laporan pengguna', 0, 500), 'lid' => (int) $rep['listing_id']]);
            }
            $this->pdo->commit();
            $this->audit->record($adminId, 'admin', 'report_reviewed', 'report', (string) $reportId, $ip, $userAgent, ['status' => $rep['status']], ['status' => $newStatus, 'action' => $action]);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $post
     */
    public function updateSettings(array $post, int $adminId, string $ip, string $userAgent): void
    {
        $before = (new SettingService())->all();
        $allowedKeys = array_keys(SettingService::defaults());
        $after = [];
        $auditBefore = [];

        $boolKeys = [
            'auth_email_password_enabled', 'auth_google_enabled', 'auth_magic_link_enabled', 'kyc_require_selfie',
            'withdrawals_frozen',
            'feature_ads_enabled', 'admin_alert_enabled', 's3_enabled', 's3_backup_private_enabled',
        ];
        $stringKeys = [
            'auth_neon_url', 'magic_publishable_key', 'google_client_id', 'google_redirect_uri',
            'mail_driver', 'smtp_host', 'smtp_encryption', 'smtp_username',
            'mail_from_address', 'mail_from_name', 'admin_alert_emails', 'qris_fee_percent',
            'ga4_id', 'gtm_id', 'meta_pixel_id', 'tiktok_pixel_id',
            'gsc_verification', 'bing_verification', 'custom_head_code', 'custom_footer_code',
            's3_endpoint', 's3_region', 's3_bucket', 's3_access_key', 's3_public_url',
        ];
        $envUpdates = [];

        $stmt = $this->pdo->prepare('
            INSERT INTO settings (key, value, updated_by, updated_at)
            VALUES (:k, :v, :aid, NOW())
            ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value, updated_by = EXCLUDED.updated_by, updated_at = NOW()
        ');

        foreach ($allowedKeys as $key) {
            if ($key === 'smtp_password_enc') {
                $rawPass = (string) ($post['smtp_password'] ?? '');
                if ($rawPass !== '') {
                    $enc = \App\Core\Crypto::encrypt($rawPass);
                    $stmt->execute(['k' => 'smtp_password_enc', 'v' => $enc, 'aid' => $adminId]);
                    $after['smtp_password_enc'] = '[UPDATED]';
                    $auditBefore['smtp_password_enc'] = '[REDACTED]';
                    $envUpdates['SMTP_PASSWORD'] = $rawPass;
                }
                continue;
            }
            if ($key === 'magic_secret_key_enc') {
                $rawMagicSk = trim((string) ($post['magic_secret_key'] ?? ''));
                if ($rawMagicSk !== '') {
                    $enc = \App\Core\Crypto::encrypt($rawMagicSk);
                    $stmt->execute(['k' => 'magic_secret_key_enc', 'v' => $enc, 'aid' => $adminId]);
                    $after['magic_secret_key_enc'] = '[UPDATED]';
                    $auditBefore['magic_secret_key_enc'] = '[REDACTED]';
                    $envUpdates['MAGIC_SECRET_KEY'] = $rawMagicSk;
                }
                continue;
            }
            if ($key === 'google_client_secret_enc') {
                $rawGoogleSec = trim((string) ($post['google_client_secret'] ?? ''));
                if ($rawGoogleSec !== '') {
                    $enc = \App\Core\Crypto::encrypt($rawGoogleSec);
                    $stmt->execute(['k' => 'google_client_secret_enc', 'v' => $enc, 'aid' => $adminId]);
                    $after['google_client_secret_enc'] = '[UPDATED]';
                    $auditBefore['google_client_secret_enc'] = '[REDACTED]';
                    $envUpdates['GOOGLE_CLIENT_SECRET'] = $rawGoogleSec;
                }
                continue;
            }
            if ($key === 'ga4_api_secret_enc') {
                $rawGa4Sec = trim((string) ($post['ga4_api_secret'] ?? ''));
                if ($rawGa4Sec !== '') {
                    $enc = \App\Core\Crypto::encrypt($rawGa4Sec);
                    $stmt->execute(['k' => 'ga4_api_secret_enc', 'v' => $enc, 'aid' => $adminId]);
                    $after['ga4_api_secret_enc'] = '[UPDATED]';
                    $auditBefore['ga4_api_secret_enc'] = '[REDACTED]';
                    $envUpdates['GA4_API_SECRET'] = $rawGa4Sec;
                }
                continue;
            }
            if ($key === 's3_secret_key_enc') {
                $rawS3Sec = trim((string) ($post['s3_secret_key'] ?? ''));
                if ($rawS3Sec !== '') {
                    $enc = \App\Core\Crypto::encrypt($rawS3Sec);
                    $stmt->execute(['k' => 's3_secret_key_enc', 'v' => $enc, 'aid' => $adminId]);
                    $after['s3_secret_key_enc'] = '[UPDATED]';
                    $auditBefore['s3_secret_key_enc'] = '[REDACTED]';
                    $envUpdates['S3_SECRET_KEY'] = $rawS3Sec;
                }
                continue;
            }

            if (in_array($key, $boolKeys, true)) {
                $val = !empty($post[$key]) ? '1' : '0';
            } elseif (!array_key_exists($key, $post)) {
                continue;
            } else {
                $val = trim((string) $post[$key]);
                if ($key === 'fee_payer') {
                    if (!in_array($val, ['split', 'seller', 'buyer'], true)) {
                        $val = 'split';
                    }
                } elseif ($key === 'mail_driver') {
                    if (!in_array($val, ['log', 'smtp'], true)) {
                        $val = 'log';
                    }
                } elseif ($key === 'smtp_encryption') {
                    if (!in_array($val, ['tls', 'ssl', 'none'], true)) {
                        $val = 'tls';
                    }
                } elseif ($key === 'ga4_id') {
                    $val = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $val) ?? '');
                } elseif ($key === 'gtm_id') {
                    $val = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $val) ?? '');
                } elseif ($key === 'meta_pixel_id') {
                    $val = preg_replace('/\D+/', '', $val) ?? '';
                } elseif ($key === 'tiktok_pixel_id') {
                    $val = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $val) ?? '');
                } elseif (!in_array($key, $stringKeys, true)) {
                    $val = (string) ((int) preg_replace('/\D+/', '', $val));
                }
            }

            if (($before[$key] ?? '') !== $val) {
                $stmt->execute(['k' => $key, 'v' => $val, 'aid' => $adminId]);
                $after[$key] = $val;
                $auditBefore[$key] = $before[$key] ?? '';
            }
        }

        SettingService::clearCache();

        // Sinkronisasi otomatis ke file .env agar 1x ubah dari Admin, .env langsung mengikuti
        $currentAll = (new SettingService())->all();
        $envMap = [
            'auth_email_password_enabled' => 'AUTH_EMAIL_PASSWORD_ENABLED',
            'auth_magic_link_enabled' => 'AUTH_MAGIC_LINK_ENABLED',
            'auth_google_enabled' => 'AUTH_GOOGLE_ENABLED',
            'magic_publishable_key' => 'MAGIC_PUBLISHABLE_KEY',
            'google_client_id' => 'GOOGLE_CLIENT_ID',
            'google_redirect_uri' => 'GOOGLE_REDIRECT_URI',
            'mail_driver' => 'MAIL_DRIVER',
            'smtp_host' => 'SMTP_HOST',
            'smtp_port' => 'SMTP_PORT',
            'smtp_encryption' => 'SMTP_ENCRYPTION',
            'smtp_username' => 'SMTP_USERNAME',
            'mail_from_address' => 'MAIL_FROM_ADDRESS',
            'mail_from_name' => 'MAIL_FROM_NAME',
            'admin_alert_enabled' => 'ADMIN_ALERT_ENABLED',
            'admin_alert_emails' => 'ADMIN_ALERT_EMAILS',
            'ga4_id' => 'GA4_ID',
            'gtm_id' => 'GTM_ID',
            'meta_pixel_id' => 'META_PIXEL_ID',
            'tiktok_pixel_id' => 'TIKTOK_PIXEL_ID',
            's3_enabled' => 'S3_ENABLED',
            's3_backup_private_enabled' => 'S3_BACKUP_PRIVATE_ENABLED',
            's3_endpoint' => 'S3_ENDPOINT',
            's3_region' => 'S3_REGION',
            's3_bucket' => 'S3_BUCKET',
            's3_access_key' => 'S3_ACCESS_KEY',
            's3_public_url' => 'S3_PUBLIC_URL',
        ];
        foreach ($envMap as $sKey => $eKey) {
            $envUpdates[$eKey] = (string) ($currentAll[$sKey] ?? '');
        }
        \App\Core\EnvWriter::update($envUpdates);

        if ($after !== []) {
            $this->audit->record($adminId, 'admin', 'settings_updated', 'settings', 'global', $ip, $userAgent, $auditBefore, $after);
        }
    }

    public function updateUserTier(int $userId, string $tier, int $adminId, string $ip, string $userAgent): bool
    {
        if (!in_array($tier, ['regular', 'star_seller', 'official_store'], true)) {
            return false;
        }
        $stmt = $this->pdo->prepare('SELECT id, seller_tier FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return false;
        }
        $upd = $this->pdo->prepare('
            UPDATE users
            SET seller_tier = :tier,
                seller_tier_verified_at = CASE WHEN :tier2 = \'regular\' THEN NULL ELSE NOW() END,
                updated_at = NOW()
            WHERE id = :id
        ');
        $upd->execute(['tier' => $tier, 'tier2' => $tier, 'id' => $userId]);
        $this->audit->record(
            $adminId,
            'admin',
            'user_tier_updated',
            'user',
            (string) $userId,
            $ip,
            $userAgent,
            ['seller_tier' => (string) ($row['seller_tier'] ?? 'regular')],
            ['seller_tier' => $tier]
        );
        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAuditLogs(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('
            SELECT a.*, u.name AS actor_name, u.email AS actor_email
            FROM audit_logs a
            LEFT JOIN users u ON u.id = a.actor_id
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Menyimpan file ikon/cover game publik di public/assets/games/ dengan validasi MIME nyata.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, path?: string, error?: string}
     */
    private function storePublicGameAsset(array $file, string $prefix): array
    {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Gagal mengunggah gambar game.'];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0 || $size > 3_145_728) {
            return ['ok' => false, 'error' => 'Ukuran gambar game maksimal 3 MB.'];
        }

        $mime = UploadService::detectMime($tmp, (string) ($file['name'] ?? ''));
        if (!isset(self::PUBLIC_ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, atau WebP.'];
        }

        $ext = self::PUBLIC_ALLOWED_MIMES[$mime];
        $safePrefix = preg_replace('/[^a-z0-9-]+/', '', strtolower($prefix)) ?: 'game';
        $filename = $safePrefix . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dir = BASE_PATH . '/public/assets/games';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan gambar ke folder aset.'];
        }

        // Multi-CDN: Prioritas Cloudinary + Backup otomatis S3/U3 Altare (DB tetap path relatif)
        $objectKey = 'games/' . $filename;
        $cld = new CloudinaryService();
        if ($cld->isEnabled()) {
            $cld->uploadFile($dest, $objectKey);
        }
        $s3 = new S3StorageService();
        if ($s3->isEnabled()) {
            $s3->putFile($dest, $objectKey, $mime);
        }

        return ['ok' => true, 'path' => '/assets/games/' . $filename];
    }
}
