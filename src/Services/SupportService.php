<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class SupportService
{
    public const CONTACT_CATEGORIES = [
        'kendala_pesanan' => 'Kendala pesanan atau pembayaran',
        'laporan_penipuan' => 'Laporan penipuan atau akun bermasalah',
        'bantuan_kyc_wd' => 'Bantuan verifikasi KYC dan penarikan saldo',
        'kerja_sama' => 'Kerja sama komunitas, guild, atau kreator',
        'saran_fitur' => 'Saran dan masukan fitur',
        'lainnya' => 'Lainnya',
    ];

    public const CHAT_TOPICS = [
        'tanya_rekber' => 'Tanya cara rekber',
        'kendala_bayar' => 'Kendala pembayaran',
        'bantuan_pesanan' => 'Bantuan pesanan atau sengketa',
        'verifikasi_wd' => 'Verifikasi penjual atau penarikan',
        'kerja_sama' => 'Kerja sama',
    ];

    private PDO $pdo;
    private RateLimitService $rateLimit;
    private AuditLogService $audit;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->rateLimit = new RateLimitService();
        $this->audit = new AuditLogService();
    }

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function submitContact(?int $userId, array $post, string $ip): array
    {
        $limit = $this->rateLimit->check('contact_form', $ip, 5, 600, 900);
        if (!$limit['allowed']) {
            return ['ok' => false, 'errors' => ['form' => 'Terlalu banyak pengiriman dalam waktu singkat. Coba beberapa menit lagi.']];
        }

        $name = trim((string) ($post['name'] ?? ''));
        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $phone = trim((string) ($post['phone'] ?? ''));
        $category = trim((string) ($post['category'] ?? ''));
        $message = trim((string) ($post['message'] ?? ''));

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Nama wajib diisi (minimal 2 karakter).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }
        if (strlen(preg_replace('/\D+/', '', $phone) ?? '') < 8) {
            $errors['phone'] = 'Masukkan nomor HP atau WhatsApp yang aktif.';
        }
        if (!array_key_exists($category, self::CONTACT_CATEGORIES)) {
            $errors['category'] = 'Pilih kebutuhan yang sesuai.';
        }
        if (mb_strlen($message) < 15 || mb_strlen($message) > 3000) {
            $errors['message'] = 'Jelaskan pesan atau keluhan kamu minimal 15 karakter.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO contact_messages (user_id, name, email, phone, category, message, status, ip_address)
            VALUES (:uid, :name, :email, :phone, :category, :message, 'open', :ip)
        ");
        $stmt->execute([
            'uid' => $userId,
            'name' => $name,
            'email' => $email,
            'phone' => mb_substr($phone, 0, 40),
            'category' => $category,
            'message' => $message,
            'ip' => $ip,
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listContacts(string $status = '', string $category = ''): array
    {
        $where = ['1=1'];
        $params = [];
        if ($status !== '' && in_array($status, ['open', 'in_progress', 'resolved'], true)) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }
        if ($category !== '' && array_key_exists($category, self::CONTACT_CATEGORIES)) {
            $where[] = 'c.category = :category';
            $params['category'] = $category;
        }

        $stmt = $this->pdo->prepare('
            SELECT c.*, u.name AS handler_name
            FROM contact_messages c
            LEFT JOIN users u ON u.id = c.handled_by
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY CASE WHEN c.status = \'open\' THEN 0 WHEN c.status = \'in_progress\' THEN 1 ELSE 2 END, c.created_at DESC
            LIMIT 100
        ');
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function updateContactStatus(int $id, int $adminId, string $status, string $note, string $ip, string $userAgent): void
    {
        if (!in_array($status, ['open', 'in_progress', 'resolved'], true)) {
            return;
        }
        $stmt = $this->pdo->prepare('
            UPDATE contact_messages
            SET status = :st, admin_note = :note, handled_by = :aid, updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            'st' => $status,
            'note' => trim($note) !== '' ? mb_substr(trim($note), 0, 1000) : null,
            'aid' => $adminId,
            'id' => $id,
        ]);
        $this->audit->record($adminId, 'admin', 'contact_updated', 'contact_message', (string) $id, $ip, $userAgent, null, ['status' => $status]);
    }

    /**
     * Memulai sesi live chat baru dari widget popup.
     *
     * @return array{ok: bool, token?: string, error?: string}
     */
    public function startConversation(?int $userId, string $name, string $contact, string $topic, string $firstMessage, string $ip): array
    {
        $limit = $this->rateLimit->check('support_chat_start', $ip, 10, 600, 600);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'];
        }

        $cleanName = trim($name);
        $cleanContact = trim($contact);
        $cleanTopic = array_key_exists($topic, self::CHAT_TOPICS) ? $topic : 'tanya_rekber';
        $cleanBody = trim($firstMessage);

        if (mb_strlen($cleanName) < 2) {
            return ['ok' => false, 'error' => 'Masukkan nama kamu terlebih dahulu.'];
        }
        if ($cleanBody === '' || mb_strlen($cleanBody) > 1500) {
            return ['ok' => false, 'error' => 'Tulis pesan pertama kamu (maksimal 1500 karakter).'];
        }

        $token = bin2hex(random_bytes(24));

        $this->pdo->beginTransaction();
        try {
            $ins = $this->pdo->prepare("
                INSERT INTO support_conversations (
                    session_token, user_id, visitor_name, visitor_contact, topic, status, unread_admin_count, last_message_at
                ) VALUES (
                    :token, :uid, :name, :contact, :topic, 'open', 1, NOW()
                )
                RETURNING id
            ");
            $ins->execute([
                'token' => $token,
                'uid' => $userId,
                'name' => mb_substr($cleanName, 0, 120),
                'contact' => $cleanContact !== '' ? mb_substr($cleanContact, 0, 160) : null,
                'topic' => $cleanTopic,
            ]);
            $convId = (int) $ins->fetchColumn();

            $msg = $this->pdo->prepare("
                INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, body)
                VALUES (:cid, 'visitor', :uid, :name, :body)
            ");
            $msg->execute([
                'cid' => $convId,
                'uid' => $userId,
                'name' => mb_substr($cleanName, 0, 120),
                'body' => $cleanBody,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'token' => $token];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function sendVisitorMessage(string $token, ?int $userId, string $body, string $ip): array
    {
        $limit = $this->rateLimit->check('support_chat_msg', $ip . '|' . $token, 20, 60, 120);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => 'Terlalu cepat mengirim pesan. Tunggu beberapa detik.'];
        }

        $cleanBody = trim($body);
        if ($cleanBody === '' || mb_strlen($cleanBody) > 1500) {
            return ['ok' => false, 'error' => 'Pesan tidak boleh kosong.'];
        }

        $conv = $this->findConversationByToken($token);
        if ($conv === null) {
            return ['ok' => false, 'error' => 'Sesi chat tidak ditemukan.'];
        }

        $this->pdo->beginTransaction();
        try {
            $msg = $this->pdo->prepare("
                INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, body)
                VALUES (:cid, 'visitor', :uid, :name, :body)
            ");
            $msg->execute([
                'cid' => (int) $conv['id'],
                'uid' => $userId ?? $conv['user_id'],
                'name' => (string) $conv['visitor_name'],
                'body' => $cleanBody,
            ]);

            $upd = $this->pdo->prepare("
                UPDATE support_conversations
                SET status = 'open',
                    unread_admin_count = unread_admin_count + 1,
                    last_message_at = NOW()
                WHERE id = :id
            ");
            $upd->execute(['id' => (int) $conv['id']]);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findConversationByToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT * FROM support_conversations WHERE session_token = :tok LIMIT 1');
        $stmt->execute(['tok' => $token]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getMessages(int $conversationId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, sender_type, sender_name, body, created_at
            FROM support_messages
            WHERE conversation_id = :cid
            ORDER BY created_at ASC, id ASC
            LIMIT 200
        ');
        $stmt->execute(['cid' => $conversationId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listConversationsForAdmin(): array
    {
        return $this->pdo->query("
            SELECT c.*,
                   (SELECT m.body FROM support_messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message
            FROM support_conversations c
            ORDER BY CASE WHEN c.status = 'open' THEN 0 ELSE 1 END, c.unread_admin_count DESC, c.last_message_at DESC
            LIMIT 80
        ")->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findConversationById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM support_conversations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function markReadByAdmin(int $conversationId): void
    {
        $stmt = $this->pdo->prepare('UPDATE support_conversations SET unread_admin_count = 0 WHERE id = :id');
        $stmt->execute(['id' => $conversationId]);
    }

    public function replyByAdmin(int $conversationId, int $adminId, string $adminName, string $body): bool
    {
        $clean = trim($body);
        if ($clean === '' || mb_strlen($clean) > 2000) {
            return false;
        }
        $this->pdo->beginTransaction();
        try {
            $ins = $this->pdo->prepare("
                INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, body)
                VALUES (:cid, 'admin', :aid, :name, :body)
            ");
            $ins->execute([
                'cid' => $conversationId,
                'aid' => $adminId,
                'name' => mb_substr($adminName, 0, 120),
                'body' => $clean,
            ]);
            $upd = $this->pdo->prepare('UPDATE support_conversations SET unread_admin_count = 0, last_message_at = NOW() WHERE id = :id');
            $upd->execute(['id' => $conversationId]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function closeConversation(int $conversationId): void
    {
        $stmt = $this->pdo->prepare("UPDATE support_conversations SET status = 'closed', unread_admin_count = 0 WHERE id = :id");
        $stmt->execute(['id' => $conversationId]);
    }
}
