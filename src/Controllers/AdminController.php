<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\DisputeRepository;
use App\Repositories\KycRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\WithdrawalRepository;
use App\Services\AdminManagementService;
use App\Services\DisputeService;
use App\Services\KycService;
use App\Services\PayoutService;
use App\Services\SettingService;

final class AdminController
{
    public function dashboard(Request $request): void
    {
        $pdo = Database::connection();

        $gmv = (int) $pdo->query("SELECT COALESCE(SUM(item_amount), 0) FROM orders WHERE status = 'dikonfirmasi'")->fetchColumn();
        $activeOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('dibuat','dibayar','barang_dikirim','sengketa','perlu_dicek')")->fetchColumn();
        $openDisputes = (int) $pdo->query("SELECT COUNT(*) FROM disputes WHERE status IN ('open','under_review')")->fetchColumn();
        $pendingKyc = (int) $pdo->query("SELECT COUNT(*) FROM kyc_verifications WHERE status = 'pending'")->fetchColumn();
        $pendingWd = (int) $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','approved_first','approved')")->fetchColumn();
        $openReports = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();
        $activeGames = (int) $pdo->query("SELECT COUNT(*) FROM games WHERE is_active = TRUE")->fetchColumn();
        $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $openContacts = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'open'")->fetchColumn();
        $unreadChats = (int) $pdo->query("SELECT COUNT(*) FROM support_conversations WHERE status = 'open' AND unread_admin_count > 0")->fetchColumn();

        View::render('admin/dashboard', [
            'pageTitle' => Copy::get('admin.dashboard_title'),
            'metaDescription' => Copy::get('admin.dashboard_sub'),
            'noindex' => true,
            'metrics' => [
                'gmv' => $gmv,
                'active_orders' => $activeOrders,
                'open_disputes' => $openDisputes,
                'pending_kyc' => $pendingKyc,
                'pending_wd' => $pendingWd,
                'open_reports' => $openReports,
                'active_games' => $activeGames,
                'total_users' => $totalUsers,
                'open_contacts' => $openContacts,
                'unread_chats' => $unreadChats,
            ],
        ]);
    }

    public function kycIndex(Request $request): void
    {
        $status = $request->input('status', 'pending');
        $items = (new KycRepository())->listForAdmin($status === 'all' ? null : $status);

        View::render('admin/kyc', [
            'pageTitle' => Copy::get('admin.kyc_title'),
            'metaDescription' => Copy::get('admin.kyc_title'),
            'noindex' => true,
            'items' => $items,
            'statusFilter' => $status,
        ]);
    }

    public function kycReview(Request $request): void
    {
        $admin = Session::get('auth_user');
        $kycId = (int) ($request->params['id'] ?? 0);
        $decision = $request->input('decision');
        $note = $request->input('review_note');

        $res = (new KycService())->review($kycId, (int) $admin['id'], $decision, $note, $request->ip(), $request->userAgent());
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('admin.kyc_updated') : (string) $res['error']);
        Response::redirect('/admin/kyc');
    }

    public function withdrawalsIndex(Request $request): void
    {
        $status = $request->input('status', '');
        $items = (new WithdrawalRepository())->listForAdmin($status !== '' ? $status : null);

        View::render('admin/withdrawals', [
            'pageTitle' => Copy::get('admin.wd_title'),
            'metaDescription' => Copy::get('admin.wd_title'),
            'noindex' => true,
            'items' => $items,
            'statusFilter' => $status,
            'adminId' => (int) (Session::get('auth_user')['id'] ?? 0),
        ]);
    }

    public function approveWithdrawal(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $res = (new PayoutService())->approve($id, (int) $admin['id'], $request->ip(), $request->userAgent());

        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('admin.wd_approved_msg') : (string) $res['error']);
        Response::redirect('/admin/penarikan');
    }

    public function rejectWithdrawal(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $reason = $request->input('rejection_reason');
        $res = (new PayoutService())->reject($id, (int) $admin['id'], $reason, $request->ip(), $request->userAgent());

        Session::flash($res['ok'] ? 'info' : 'danger', $res['ok'] ? Copy::get('admin.wd_rejected_msg') : (string) $res['error']);
        Response::redirect('/admin/penarikan');
    }

    public function markWithdrawalPaid(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $ref = $request->input('transfer_reference');
        $res = (new PayoutService())->markPaid($id, (int) $admin['id'], $ref, $_FILES, $request->ip(), $request->userAgent());

        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('admin.wd_paid_msg') : (string) $res['error']);
        Response::redirect('/admin/penarikan');
    }

    public function reconciliation(Request $request): void
    {
        $pdo = Database::connection();
        $rows = (new PaymentRepository($pdo))->reconciliationRows(100);

        $imbalancedGroups = $pdo->query("
            SELECT transaction_group_id,
                   SUM(CASE WHEN direction = 'debit' THEN amount ELSE 0 END) AS total_debit,
                   SUM(CASE WHEN direction = 'credit' THEN amount ELSE 0 END) AS total_credit
            FROM ledger_entries
            GROUP BY transaction_group_id
            HAVING SUM(CASE WHEN direction = 'debit' THEN amount ELSE 0 END)
                <> SUM(CASE WHEN direction = 'credit' THEN amount ELSE 0 END)
        ")->fetchAll() ?: [];

        $walletMismatches = $pdo->query("
            SELECT w.id AS wallet_id, w.user_id,
                   (w.available_balance + w.pending_balance) AS wallet_total,
                   COALESCE(SUM(CASE
                       WHEN l.account = 'saldo_penjual' AND l.direction = 'credit' THEN l.amount
                       WHEN l.account = 'saldo_penjual' AND l.direction = 'debit' THEN -l.amount
                       ELSE 0
                   END), 0) AS ledger_total
            FROM wallets w
            LEFT JOIN ledger_entries l ON l.wallet_id = w.id
            GROUP BY w.id, w.user_id, w.available_balance, w.pending_balance
            HAVING (w.available_balance + w.pending_balance) <> COALESCE(SUM(CASE
                       WHEN l.account = 'saldo_penjual' AND l.direction = 'credit' THEN l.amount
                       WHEN l.account = 'saldo_penjual' AND l.direction = 'debit' THEN -l.amount
                       ELSE 0
                   END), 0)
        ")->fetchAll() ?: [];

        View::render('admin/reconciliation', [
            'pageTitle' => Copy::get('admin.recon_title'),
            'metaDescription' => Copy::get('admin.recon_sub'),
            'noindex' => true,
            'rows' => $rows,
            'imbalancedGroups' => $imbalancedGroups,
            'walletMismatches' => $walletMismatches,
        ]);
    }

    public function gamesIndex(Request $request): void
    {
        $svc = new AdminManagementService();
        $editId = (int) $request->input('edit', '0');
        $editing = $editId > 0 ? $svc->findGameById($editId) : null;

        View::render('admin/games', [
            'pageTitle' => Copy::get('admin.games_title'),
            'metaDescription' => Copy::get('admin.games_title'),
            'noindex' => true,
            'games' => $svc->listAllGames(),
            'editing' => $editing,
        ]);
    }

    public function saveGame(Request $request): void
    {
        $admin = Session::get('auth_user');
        $gameId = isset($request->params['id']) ? (int) $request->params['id'] : null;
        $res = (new AdminManagementService())->saveGame($gameId, $request->post, $_FILES, (int) $admin['id'], $request->ip(), $request->userAgent());

        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('admin.game_saved') : (string) $res['error']);
        Response::redirect('/admin/games');
    }

    public function toggleGame(Request $request): void
    {
        $admin = Session::get('auth_user');
        $gameId = (int) ($request->params['id'] ?? 0);
        (new AdminManagementService())->toggleGameActive($gameId, (int) $admin['id'], $request->ip(), $request->userAgent());
        Session::flash('info', Copy::get('admin.game_toggled'));
        Response::redirect('/admin/games');
    }

    public function usersIndex(Request $request): void
    {
        $q = $request->input('q');
        $kyc = $request->input('kyc');
        $editId = (int) $request->input('edit', '0');
        $adminId = (int) (Session::get('auth_user')['id'] ?? 0);
        $svc = new AdminManagementService();
        $isSuperAdmin = $svc->isSuperAdmin($adminId);
        $users = $svc->listUsersWithBanks($q, $kyc);

        $editUser = null;
        if ($editId > 0) {
            $candidate = $svc->findUserForAdminEdit($editId);
            if ($candidate !== null) {
                $targetIsProtected = !empty($candidate['is_super_admin']) || ($candidate['role'] ?? '') === 'admin';
                if ($isSuperAdmin || !$targetIsProtected) {
                    $editUser = $candidate;
                }
            }
        }

        View::render('admin/users', [
            'pageTitle' => Copy::get('admin.users_title'),
            'metaDescription' => Copy::get('admin.users_sub'),
            'noindex' => true,
            'users' => $users,
            'q' => $q,
            'kyc' => $kyc,
            'adminId' => $adminId,
            'isSuperAdmin' => $isSuperAdmin,
            'editUser' => $editUser,
        ]);
    }

    public function updateUser(Request $request): void
    {
        $admin = Session::get('auth_user') ?? [];
        $uid = (int) ($request->params['id'] ?? 0);
        $res = (new AdminManagementService())->updateUserByAdmin(
            $uid,
            $request->post,
            (int) ($admin['id'] ?? 0),
            $request->ip(),
            $request->userAgent()
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Data pengguna berhasil diperbarui.' : (string) ($res['error'] ?? 'Gagal memperbarui pengguna.'));
        Response::redirect('/admin/pengguna');
    }

    public function createAdmin(Request $request): void
    {
        $admin = Session::get('auth_user') ?? [];
        $res = (new AdminManagementService())->createAdminUser(
            $request->post,
            (int) ($admin['id'] ?? 0),
            $request->ip(),
            $request->userAgent()
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Akun admin baru berhasil dibuat.' : (string) ($res['error'] ?? 'Gagal membuat admin.'));
        Response::redirect('/admin/pengguna');
    }

    public function toggleUser(Request $request): void
    {
        $admin = Session::get('auth_user');
        $uid = (int) ($request->params['id'] ?? 0);
        $ok = (new AdminManagementService())->toggleUserActive($uid, (int) $admin['id'], $request->ip(), $request->userAgent());
        Session::flash($ok ? 'info' : 'warning', $ok ? Copy::get('admin.user_toggled') : 'Aksi ditolak. Akun sendiri, Super Admin, atau sesama Admin tidak dapat diubah dengan level akses saat ini.');
        Response::redirect('/admin/pengguna');
    }

    public function bulkToggleUsers(Request $request): void
    {
        $admin = Session::get('auth_user') ?? [];
        $rawIds = $request->post['user_ids'] ?? [];
        $ids = is_array($rawIds) ? array_map('intval', $rawIds) : [];
        $action = $request->input('bulk_action');
        if (!in_array($action, ['activate', 'deactivate'], true) || $ids === []) {
            Session::flash('warning', 'Pilih minimal satu pengguna terlebih dahulu.');
            Response::redirect('/admin/pengguna');
        }

        $res = (new AdminManagementService())->bulkUpdateUserStatus(
            $ids,
            $action === 'activate',
            (int) ($admin['id'] ?? 0),
            $request->ip(),
            $request->userAgent()
        );

        $verb = $action === 'activate' ? 'diaktifkan' : 'dinonaktifkan';
        if ($res['updated'] > 0) {
            $msg = $res['updated'] . ' akun pengguna berhasil ' . $verb . '.';
            if ($res['skipped'] > 0) {
                $msg .= ' (' . $res['skipped'] . ' akun dilindungi dilewati).';
            }
            Session::flash('success', $msg);
        } else {
            Session::flash('info', 'Tidak ada status akun yang berubah.');
        }
        Response::redirect('/admin/pengguna');
    }

    public function listingsIndex(Request $request): void
    {
        $q = $request->input('q');
        $status = $request->input('status');
        $gameId = (int) $request->input('game_id', '0');
        $svc = new AdminManagementService();
        $listings = $svc->listAllListingsForAdmin($q, $status, $gameId);
        $games = $svc->listAllGames();

        View::render('admin/listings', [
            'pageTitle' => 'Katalog Listing | ' . Copy::get('brand.name'),
            'metaDescription' => 'Pantau status dan nonaktifkan listing katalog yang tidak sesuai ketentuan.',
            'noindex' => true,
            'listings' => $listings,
            'games' => $games,
            'q' => $q,
            'status' => $status,
            'gameId' => $gameId,
        ]);
    }

    public function updateListingStatus(Request $request): void
    {
        $admin = Session::get('auth_user') ?? [];
        $lid = (int) ($request->params['id'] ?? 0);
        $newStatus = $request->input('status');
        $note = $request->input('moderation_note');
        $res = (new AdminManagementService())->updateListingStatus(
            $lid,
            $newStatus,
            $note,
            (int) ($admin['id'] ?? 0),
            $request->ip(),
            $request->userAgent()
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? ($newStatus === 'active' ? 'Listing berhasil diaktifkan kembali.' : 'Listing berhasil dinonaktifkan.') : (string) ($res['error'] ?? 'Gagal memperbarui status listing.'));
        Response::redirect('/admin/listing');
    }

    public function updateUserTier(Request $request): void
    {
        $admin = Session::get('auth_user') ?? [];
        $uid = (int) ($request->params['id'] ?? 0);
        $tier = $request->input('seller_tier', 'regular');
        $ok = (new AdminManagementService())->updateUserTier($uid, $tier, (int) ($admin['id'] ?? 0), $request->ip(), $request->userAgent());
        Session::flash($ok ? 'success' : 'danger', $ok ? 'Lencana tier penjual berhasil diperbarui.' : 'Gagal memperbarui tier penjual.');
        Response::redirect('/admin/pengguna');
    }

    public function disputesIndex(Request $request): void
    {
        $repo = new DisputeRepository();
        $disputes = $repo->listForAdmin();

        View::render('admin/disputes', [
            'pageTitle' => Copy::get('admin.disputes_title'),
            'metaDescription' => Copy::get('admin.disputes_title'),
            'noindex' => true,
            'disputes' => $disputes,
        ]);
    }

    public function resolveDispute(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $decision = $request->input('decision');
        $note = $request->input('resolution_note');
        $ref = $request->input('refund_transfer_reference');

        $res = (new DisputeService())->resolve($id, (int) $admin['id'], $decision, $note, $ref, $_FILES, $request->ip(), $request->userAgent());
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('dispute.resolved_success') : (string) $res['error']);
        Response::redirect('/admin/sengketa');
    }

    public function reportsIndex(Request $request): void
    {
        $reports = (new AdminManagementService())->listReports();
        View::render('admin/reports', [
            'pageTitle' => Copy::get('admin.reports_title'),
            'metaDescription' => Copy::get('admin.reports_title'),
            'noindex' => true,
            'reports' => $reports,
        ]);
    }

    public function reviewReport(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $action = $request->input('action');
        $note = $request->input('review_note');
        (new AdminManagementService())->reviewReport($id, (int) $admin['id'], $action, $note, $request->ip(), $request->userAgent());
        Session::flash('success', Copy::get('admin.report_reviewed'));
        Response::redirect('/admin/laporan');
    }

    public function settingsIndex(Request $request): void
    {
        View::render('admin/settings', [
            'pageTitle' => Copy::get('admin.settings_title'),
            'metaDescription' => Copy::get('admin.settings_sub'),
            'noindex' => true,
            'settings' => (new SettingService())->all(),
        ]);
    }

    public function saveSettings(Request $request): void
    {
        $admin = Session::get('auth_user');
        (new AdminManagementService())->updateSettings($request->post, (int) $admin['id'], $request->ip(), $request->userAgent());
        Session::flash('success', Copy::get('admin.settings_saved'));
        Response::redirect('/admin/settings');
    }

    public function testEmail(Request $request): void
    {
        $to = trim($request->input('test_email'));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Session::flash('danger', 'Masukkan alamat email tujuan yang valid untuk pengujian.');
            Response::redirect('/admin/settings');
        }

        $res = (new \App\Services\MailerService())->send(
            $to,
            'Email Pengujian SMTP Titip Dulu',
            '<div style="font-family:sans-serif;padding:20px;color:#1C1917;"><h3>Pengujian Email Berhasil</h3><p>Konfigurasi email Titip Dulu sudah berfungsi dengan baik.</p></div>',
            "Pengujian Email Berhasil.\nKonfigurasi email Titip Dulu sudah berfungsi dengan baik."
        );

        if ($res['ok']) {
            $modeNote = ($res['driver'] ?? '') === 'smtp'
                ? 'Email tes berhasil dikirim melalui server SMTP ke ' . $to . '.'
                : 'Mode Log aktif: email tes dicatat ke storage/logs/mail.log untuk ' . $to . '.';
            Session::flash('success', $modeNote);
        } else {
            Session::flash('danger', 'Gagal mengirim email tes: ' . (string) ($res['error'] ?? 'Kesalahan tidak diketahui.'));
        }
        Response::redirect('/admin/settings');
    }

    public function auditIndex(Request $request): void
    {
        $logs = (new AdminManagementService())->listAuditLogs(120);
        View::render('admin/audit', [
            'pageTitle' => Copy::get('admin.audit_title'),
            'metaDescription' => Copy::get('admin.audit_sub'),
            'noindex' => true,
            'logs' => $logs,
        ]);
    }

    public function contactsIndex(Request $request): void
    {
        $status = $request->input('status');
        $category = $request->input('category');
        $items = (new \App\Services\SupportService())->listContacts($status, $category);

        View::render('admin/contacts', [
            'pageTitle' => Copy::get('admin.contacts_title'),
            'metaDescription' => Copy::get('admin.contacts_title'),
            'noindex' => true,
            'items' => $items,
            'statusFilter' => $status,
            'categoryFilter' => $category,
            'categories' => \App\Services\SupportService::CONTACT_CATEGORIES,
        ]);
    }

    public function updateContact(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $status = $request->input('status');
        $note = $request->input('admin_note');

        (new \App\Services\SupportService())->updateContactStatus($id, (int) $admin['id'], $status, $note, $request->ip(), $request->userAgent());
        Session::flash('success', Copy::get('admin.contact_updated'));
        Response::redirect('/admin/kontak');
    }

    public function liveChatIndex(Request $request): void
    {
        $svc = new \App\Services\SupportService();
        $conversations = $svc->listConversationsForAdmin();
        $selectedId = (int) $request->input('id', '0');
        if ($selectedId <= 0 && !empty($conversations)) {
            $selectedId = (int) $conversations[0]['id'];
        }

        $selected = $selectedId > 0 ? $svc->findConversationById($selectedId) : null;
        $messages = [];
        if ($selected !== null) {
            $svc->markReadByAdmin($selectedId);
            $messages = $svc->getMessages($selectedId);
        }

        View::render('admin/live_chat', [
            'pageTitle' => Copy::get('admin.live_chat_title'),
            'metaDescription' => Copy::get('admin.live_chat_title'),
            'noindex' => true,
            'conversations' => $conversations,
            'selected' => $selected,
            'messages' => $messages,
            'topics' => \App\Services\SupportService::CHAT_TOPICS,
        ]);
    }

    public function replyLiveChat(Request $request): void
    {
        $admin = Session::get('auth_user');
        $id = (int) ($request->params['id'] ?? 0);
        $body = $request->input('body');

        (new \App\Services\SupportService())->replyByAdmin($id, (int) $admin['id'], (string) ($admin['name'] ?? 'Admin'), $body);
        Response::redirect('/admin/live-chat?id=' . $id);
    }

    public function closeLiveChat(Request $request): void
    {
        $id = (int) ($request->params['id'] ?? 0);
        (new \App\Services\SupportService())->closeConversation($id);
        Session::flash('info', Copy::get('admin.live_chat_closed'));
        Response::redirect('/admin/live-chat?id=' . $id);
    }

    public function orderChatsIndex(Request $request): void
    {
        $chatType = $request->input('type', 'order');
        if (!in_array($chatType, ['order', 'inquiry'], true)) {
            $chatType = 'order';
        }

        $filter = trim($request->input('filter', 'all'));
        $allowedFilters = $chatType === 'inquiry' ? ['all', 'censored'] : ['all', 'censored', 'dispute'];
        if (!in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }
        $q = trim($request->input('q'));

        $threads = [];
        $selectedOrder = null;
        $selectedInquiry = null;
        $messages = [];

        if ($chatType === 'inquiry') {
            $inqRepo = new \App\Repositories\InquiryRepository();
            $threads = $inqRepo->listThreadsForAdmin($filter, $q);
            $selListing = (int) $request->input('listing', '0');
            $selBuyer = (int) $request->input('buyer', '0');
            if (($selListing <= 0 || $selBuyer <= 0) && !empty($threads)) {
                $selListing = (int) $threads[0]['listing_id'];
                $selBuyer = (int) $threads[0]['buyer_id'];
            }
            if ($selListing > 0 && $selBuyer > 0) {
                $selectedInquiry = $inqRepo->findThreadMeta($selListing, $selBuyer);
                if ($selectedInquiry !== null) {
                    $messages = $inqRepo->listThread($selListing, $selBuyer);
                }
            }
        } else {
            $selectedCode = trim($request->input('order'));
            $msgRepo = new \App\Repositories\MessageRepository();
            $threads = $msgRepo->listOrderChatThreadsForAdmin($filter, $q);

            if ($selectedCode === '' && !empty($threads)) {
                $selectedCode = (string) $threads[0]['order_code'];
            }

            if ($selectedCode !== '') {
                $selectedOrder = (new \App\Repositories\OrderRepository())->findByCode($selectedCode);
                if ($selectedOrder !== null) {
                    $messages = $msgRepo->listByOrder((int) $selectedOrder['id']);
                }
            }
        }

        View::render('admin/order_chats', [
            'pageTitle' => 'Pantau & Transcript Chat | ' . Copy::get('brand.name'),
            'metaDescription' => 'Pantau live chat penjual dan pembeli, deteksi sensor kontak, dan unduh transcript bukti.',
            'noindex' => true,
            'chatType' => $chatType,
            'threads' => $threads,
            'filter' => $filter,
            'q' => $q,
            'selectedOrder' => $selectedOrder,
            'selectedInquiry' => $selectedInquiry,
            'messages' => $messages,
        ]);
    }

    public function exportOrderChat(Request $request): void
    {
        $code = trim((string) ($request->params['code'] ?? ''));
        $format = strtolower(trim($request->input('format', 'txt')));
        if (!in_array($format, ['txt', 'csv'], true)) {
            $format = 'txt';
        }

        $order = (new \App\Repositories\OrderRepository())->findByCode($code);
        if ($order === null) {
            http_response_code(404);
            exit('Pesanan tidak ditemukan.');
        }

        $messages = (new \App\Repositories\MessageRepository())->listByOrder((int) $order['id']);
        $admin = Session::get('auth_user') ?? [];
        (new \App\Services\AuditLogService())->record(
            (int) ($admin['id'] ?? 0),
            'admin',
            'order_chat_exported',
            'order',
            (string) $order['order_code'],
            $request->ip(),
            $request->userAgent(),
            null,
            ['format' => $format, 'message_count' => count($messages)]
        );

        $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '', (string) $order['order_code']) ?: 'order';

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="transcript-' . $safeCode . '.csv"');
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, ['Waktu (WIB)', 'Peran', 'Nama Pengirim', 'Pesan Tersensor', 'Pesan Asli (Admin)', 'Disensor', 'Lampiran']);
                foreach ($messages as $m) {
                    $roleLabel = (int) $m['sender_id'] === (int) $order['buyer_id'] ? 'Pembeli' : 'Penjual';
                    fputcsv($out, [
                        \App\Core\Formatter::datetime((string) $m['created_at']),
                        $roleLabel,
                        (string) $m['sender_name'],
                        (string) $m['body_censored'],
                        (string) $m['body_original'],
                        !empty($m['was_censored']) ? 'YA' : 'TIDAK',
                        !empty($m['attachment_path']) ? '/media/chat/' . (int) $m['id'] : '',
                    ]);
                }
                fclose($out);
            }
            exit;
        }

        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="transcript-' . $safeCode . '.txt"');
        echo "TRANSCRIPT CHAT PESANAN TITIP DULU\n";
        echo str_repeat('=', 56) . "\n";
        echo 'Kode Pesanan : #' . (string) $order['order_code'] . "\n";
        echo 'Produk       : ' . (string) ($order['listing_title'] ?? '') . "\n";
        echo 'Status       : ' . (string) $order['status'] . "\n";
        echo 'Pembeli      : ' . (string) ($order['buyer_name'] ?? '') . "\n";
        echo 'Penjual      : ' . (string) ($order['seller_name'] ?? '') . "\n";
        echo 'Diekspor     : ' . date('d M Y H:i:s') . " WIB\n";
        echo str_repeat('=', 56) . "\n\n";

        foreach ($messages as $m) {
            $roleLabel = (int) $m['sender_id'] === (int) $order['buyer_id'] ? 'PEMBELI' : 'PENJUAL';
            $time = \App\Core\Formatter::datetime((string) $m['created_at']);
            echo "[{$time}] {$roleLabel} ({$m['sender_name']}):\n";
            if (trim((string) $m['body_censored']) !== '') {
                echo '  Tampil : ' . (string) $m['body_censored'] . "\n";
            }
            if (!empty($m['was_censored'])) {
                echo '  ASLI   : ' . (string) $m['body_original'] . " [TERDETEKSI SENSOR KONTAK]\n";
            }
            if (!empty($m['attachment_path'])) {
                echo '  GAMBAR : /media/chat/' . (int) $m['id'] . "\n";
            }
            echo "\n";
        }
        exit;
    }

    public function exportInquiryChat(Request $request): void
    {
        $listingId = (int) ($request->params['listingId'] ?? 0);
        $buyerId = (int) ($request->params['buyerId'] ?? 0);
        $format = strtolower(trim($request->input('format', 'txt')));
        if (!in_array($format, ['txt', 'csv'], true)) {
            $format = 'txt';
        }

        $inqRepo = new \App\Repositories\InquiryRepository();
        $meta = $inqRepo->findThreadMeta($listingId, $buyerId);
        if ($meta === null) {
            http_response_code(404);
            exit('Percakapan tanya penjual tidak ditemukan.');
        }

        $messages = $inqRepo->listThread($listingId, $buyerId);
        $admin = Session::get('auth_user') ?? [];
        (new \App\Services\AuditLogService())->record(
            (int) ($admin['id'] ?? 0),
            'admin',
            'inquiry_chat_exported',
            'listing_inquiry',
            $listingId . ':' . $buyerId,
            $request->ip(),
            $request->userAgent(),
            null,
            ['format' => $format, 'message_count' => count($messages)]
        );

        $safeName = 'transcript-tanya-L' . $listingId . '-B' . $buyerId;

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $safeName . '.csv"');
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Waktu WIB', 'Peran', 'Pengirim', 'Pesan Tampil', 'Pesan Asli', 'Terdeteksi Sensor']);
                foreach ($messages as $m) {
                    $roleLabel = (int) $m['sender_id'] === (int) $meta['buyer_id'] ? 'Calon Pembeli' : 'Penjual';
                    fputcsv($out, [
                        \App\Core\Formatter::datetime((string) $m['created_at']),
                        $roleLabel,
                        (string) $m['sender_name'],
                        (string) $m['body_censored'],
                        (string) $m['body_original'],
                        !empty($m['was_censored']) ? 'YA' : 'TIDAK',
                    ]);
                }
                fclose($out);
            }
            exit;
        }

        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '.txt"');
        echo "TRANSCRIPT CHAT TANYA PENJUAL (PRA-ORDER) TITIP DULU\n";
        echo str_repeat('=', 56) . "\n";
        echo 'Listing       : #' . $listingId . ' ' . (string) ($meta['listing_title'] ?? '') . "\n";
        echo 'Game          : ' . (string) ($meta['game_name'] ?? '') . "\n";
        echo 'Calon Pembeli : ' . (string) ($meta['buyer_name'] ?? '') . "\n";
        echo 'Penjual       : ' . (string) ($meta['seller_name'] ?? '') . "\n";
        echo 'Diekspor      : ' . date('d M Y H:i:s') . " WIB\n";
        echo str_repeat('=', 56) . "\n\n";

        foreach ($messages as $m) {
            $roleLabel = (int) $m['sender_id'] === (int) $meta['buyer_id'] ? 'CALON PEMBELI' : 'PENJUAL';
            $time = \App\Core\Formatter::datetime((string) $m['created_at']);
            echo "[{$time}] {$roleLabel} ({$m['sender_name']}):\n";
            echo '  Tampil : ' . (string) $m['body_censored'] . "\n";
            if (!empty($m['was_censored'])) {
                echo '  ASLI   : ' . (string) $m['body_original'] . " [TERDETEKSI SENSOR KONTAK]\n";
            }
            echo "\n";
        }
        exit;
    }

    public function purgeOrderChats(Request $req): void
    {
        $admin = Session::get('auth_user') ?? [];
        $res = (new \App\Services\ChatService())->purgeExpiredMessages(null, (int) ($admin['id'] ?? 0), $req->ip());
        $inqPurged = (new \App\Services\InquiryService())->purgeExpired();
        Session::flash(
            'success',
            sprintf(
                'Pembersihan retensi %d hari selesai: %d pesan order, %d file lampiran, dan %d pesan tanya penjual dihapus permanen.',
                $res['retention_days'],
                $res['deleted_messages'],
                $res['deleted_files'],
                $inqPurged
            )
        );
        Response::redirect('/admin/chat-pesanan');
    }

    public function financeIndex(Request $req): void
    {
        $period = $req->input('period', 'monthly');
        $yearParam = (int) $req->input('year', (string) date('Y'));
        $accountFilter = $req->input('filter', 'all');
        $page = max(1, (int) $req->input('page', '1'));

        $report = (new \App\Services\FinanceReportService())->getReport($period, $yearParam, $accountFilter, $page, 30);

        View::render('admin/finance', [
            'pageTitle' => 'Laporan Keuangan & Profit | ' . Copy::get('brand.name'),
            'metaDescription' => 'Laporan dana masuk, dana keluar, keuntungan platform, dan histori mutasi ledger.',
            'noindex' => true,
            'report' => $report,
        ]);
    }

    public function exportFinance(Request $req): void
    {
        $period = $req->input('period', 'monthly');
        $yearParam = (int) $req->input('year', (string) date('Y'));
        $accountFilter = $req->input('filter', 'all');

        $report = (new \App\Services\FinanceReportService())->getReport($period, $yearParam, $accountFilter, 1, 100);
        $filename = 'laporan-keuangan-' . preg_replace('/[^a-z]/', '', $period) . '-' . $report['year'] . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['REKAP PER PERIODE (' . strtoupper($report['period']) . ' ' . $report['year'] . ')']);
            fputcsv($out, ['Periode', 'Order Lunas', 'Dana Masuk (IDR)', 'Penarikan Penjual (IDR)', 'Refund Pembeli (IDR)', 'Total Dana Keluar (IDR)', 'Keuntungan Platform (IDR)', 'Selisih Arus Kas (IDR)']);
            foreach ($report['buckets'] as $b) {
                fputcsv($out, [
                    $b['label'],
                    $b['order_count'],
                    $b['inflow'],
                    $b['outflow_wd'],
                    $b['outflow_refund'],
                    $b['outflow_total'],
                    $b['profit'],
                    $b['net_cashflow'],
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['HISTORI MUTASI LEDGER (MAKS 100 TERBARU)']);
            fputcsv($out, ['Waktu WIB', 'Grup Jurnal', 'Order', 'Withdrawal ID', 'Akun', 'Arah', 'Nominal (IDR)', 'Keterangan', 'Pelaku']);
            foreach ($report['logs'] as $l) {
                fputcsv($out, [
                    \App\Core\Formatter::datetime((string) $l['created_at']),
                    (string) $l['tx_group_id'],
                    !empty($l['order_code']) ? '#' . (string) $l['order_code'] : '-',
                    !empty($l['withdrawal_id']) ? '#WD' . (int) $l['withdrawal_id'] : '-',
                    (string) $l['account'],
                    (string) $l['direction'],
                    (int) $l['amount'],
                    (string) ($l['description'] ?? ''),
                    (string) ($l['actor_name'] ?? 'Sistem'),
                ]);
            }
            fclose($out);
        }
        exit;
    }

    public function bannersIndex(Request $req): void
    {
        $svc = new \App\Services\HeroBannerService();
        $banners = $svc->allForAdmin();
        $editId = (int) $req->input('edit', '0');
        $editBanner = null;
        if ($editId > 0) {
            foreach ($banners as $b) {
                if ((int) $b['id'] === $editId) {
                    $editBanner = $b;
                    break;
                }
            }
        }

        View::render('admin/banners', [
            'pageTitle' => 'Kelola Banner Beranda | ' . Copy::get('brand.name'),
            'metaDescription' => 'Kelola slide hero banner dan promo beranda.',
            'noindex' => true,
            'banners' => $banners,
            'editBanner' => $editBanner,
        ]);
    }

    public function saveBanner(Request $req): void
    {
        $admin = Session::get('auth_user') ?? [];
        $id = isset($req->params['id']) ? (int) $req->params['id'] : null;
        $res = (new \App\Services\HeroBannerService())->save($id, $req->post, $_FILES, (int) ($admin['id'] ?? 0), $req->ip(), $req->userAgent());
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Slide banner berhasil disimpan.' : (string) ($res['error'] ?? 'Gagal menyimpan banner.'));
        Response::redirect('/admin/banners');
    }

    public function toggleBanner(Request $req): void
    {
        $admin = Session::get('auth_user') ?? [];
        $id = (int) ($req->params['id'] ?? 0);
        (new \App\Services\HeroBannerService())->toggle($id, (int) ($admin['id'] ?? 0), $req->ip(), $req->userAgent());
        Session::flash('info', 'Status slide banner diperbarui.');
        Response::redirect('/admin/banners');
    }

    public function adsIndex(Request $req): void
    {
        $adService = new \App\Services\AdService();
        $data = $adService->listForAdmin();

        View::render('admin/ads', [
            'pageTitle' => 'Kelola Iklan & Boost Listing | ' . Copy::get('brand.name'),
            'metaDescription' => 'Pantau kampanye Boost Listing penjual, saldo iklan, dan top-up iklan.',
            'noindex' => true,
            'stats' => $data['stats'],
            'campaigns' => $data['campaigns'],
        ]);
    }

    public function stopAdCampaign(Request $req): void
    {
        $admin = Session::get('auth_user') ?? [];
        $id = (int) ($req->params['id'] ?? 0);
        $refundRemaining = !empty($req->post['refund_remaining']);
        $note = trim((string) ($req->post['note'] ?? 'Dihentikan oleh admin.'));
        $res = (new \App\Services\AdService())->stopCampaign(
            $id,
            (int) ($admin['id'] ?? 0),
            true,
            $refundRemaining,
            $note !== '' ? $note : 'Dihentikan oleh admin.',
            $req->ip(),
            $req->userAgent()
        );
        if ($res['ok']) {
            $refunded = (int) ($res['refunded'] ?? 0);
            $msg = $refunded > 0
                ? 'Kampanye iklan dihentikan dan sisa dana ' . \App\Core\Formatter::rupiah($refunded) . ' dikembalikan ke Saldo Iklan penjual.'
                : 'Kampanye iklan berhasil dihentikan oleh admin.';
            Session::flash('success', $msg);
        } else {
            Session::flash('danger', (string) ($res['error'] ?? 'Gagal menghentikan kampanye iklan.'));
        }
        Response::redirect('/admin/iklan');
    }

    public function testS3(Request $req): void
    {
        $res = (new \App\Services\S3StorageService())->testConnection();
        Session::flash($res['ok'] ? 'success' : 'warning', (string) $res['message']);
        Response::redirect('/admin/settings');
    }

    public function tierBadgeIndex(Request $req): void
    {
        $pdo = \App\Core\Database::connection();
        $settingSvc = new \App\Services\SettingService();
        $tierSvc = new \App\Services\SellerTierService($pdo, $settingSvc);
        $badgeSvc = new \App\Services\BadgeService($pdo, $settingSvc);

        $usersList = $pdo->query("
            SELECT id, name, email, store_slug, seller_tier_plan, seller_tier_override, kyc_status
            FROM users
            WHERE is_active = TRUE
            ORDER BY id DESC
            LIMIT 200
        ")->fetchAll() ?: [];

        View::render('admin/tier_badge', [
            'pageTitle' => 'Manajemen Tier Penjual & Badge | ' . Copy::get('brand.name'),
            'metaDescription' => 'Aktifkan atau atur Official Store, Star Seller, 3-Tier Penjual, dan seluruh Badge Penjual & Pembeli.',
            'noindex' => true,
            'officialStoreEnabled' => $settingSvc->string('feature_official_store_enabled', '0') === '1',
            'starSellerEnabled' => $settingSvc->string('feature_star_seller_enabled', '0') === '1',
            'tierEnabled' => $tierSvc->isEnabled(),
            'badgeEnabled' => $badgeSvc->isEnabled(),
            'plans' => $tierSvc->allPlans(),
            'planCounts' => $tierSvc->planCounts(),
            'badges' => $badgeSvc->allBadges(),
            'manualAwards' => $badgeSvc->listManualAwards(),
            'usersList' => $usersList,
        ]);
    }

    public function saveTierBadgeFlags(Request $req): void
    {
        $admin = Session::get('auth_user') ?? [];
        $officialFlag = !empty($req->post['feature_official_store_enabled']) ? '1' : '0';
        $starFlag = !empty($req->post['feature_star_seller_enabled']) ? '1' : '0';
        $tierFlag = !empty($req->post['feature_seller_tier_plan_enabled']) ? '1' : '0';
        $badgeFlag = !empty($req->post['feature_user_badges_enabled']) ? '1' : '0';

        $settingsRepo = new \App\Repositories\SettingRepository();
        $settingsRepo->set('feature_official_store_enabled', $officialFlag);
        $settingsRepo->set('feature_star_seller_enabled', $starFlag);
        $settingsRepo->set('feature_seller_tier_plan_enabled', $tierFlag);
        $settingsRepo->set('feature_user_badges_enabled', $badgeFlag);
        \App\Services\SettingService::clearCache();

        (new \App\Services\AuditLogService())->record(
            (int) ($admin['id'] ?? 0),
            'admin.tier_badge_flags_updated',
            'settings',
            null,
            [
                'official_store_enabled' => $officialFlag,
                'star_seller_enabled' => $starFlag,
                'tier_enabled' => $tierFlag,
                'badge_enabled' => $badgeFlag,
            ],
            $req->ip(),
            $req->userAgent()
        );

        Session::flash('success', 'Status aktivasi Official Store, Star Seller, Sistem 3-Tier, & Badge berhasil disimpan.');
        Response::redirect('/admin/tier-badge');
    }

    public function updateTierPlan(Request $req): void
    {
        $id = (int) ($req->params['id'] ?? 0);
        $res = (new \App\Services\SellerTierService())->updatePlan($id, $req->post);
        if ($res['ok']) {
            Session::flash('success', 'Konfigurasi tier penjual berhasil diperbarui.');
        } else {
            Session::flash('danger', (string) ($res['error'] ?? 'Gagal memperbarui tier.'));
        }
        Response::redirect('/admin/tier-badge');
    }

    public function recalculateSellerTiers(Request $req): void
    {
        $count = (new \App\Services\SellerTierService())->recalculateAllSellers();
        Session::flash('success', 'Evaluasi ulang tier selesai untuk ' . $count . ' pengguna aktif.');
        Response::redirect('/admin/tier-badge');
    }

    public function overrideSellerTier(Request $req): void
    {
        $userId = (int) ($req->post['user_id'] ?? 0);
        $tierCode = trim((string) ($req->post['tier_code'] ?? ''));
        if ($userId <= 0) {
            Session::flash('danger', 'Pilih pengguna terlebih dahulu.');
            Response::redirect('/admin/tier-badge');
        }
        (new \App\Services\SellerTierService())->setManualOverride($userId, $tierCode !== '' ? $tierCode : null);
        Session::flash('success', $tierCode !== '' ? 'Override tier manual berhasil diterapkan.' : 'Override tier manual dihapus (kembali otomatis).');
        Response::redirect('/admin/tier-badge');
    }

    public function toggleBadge(Request $req): void
    {
        $id = (int) ($req->params['id'] ?? 0);
        $newState = (new \App\Services\BadgeService())->toggleBadge($id);
        Session::flash('success', $newState ? 'Badge diaktifkan.' : 'Badge dinonaktifkan.');
        Response::redirect('/admin/tier-badge');
    }

    public function assignManualBadge(Request $req): void
    {
        $admin = Session::get('auth_user') ?? [];
        $userId = (int) ($req->post['user_id'] ?? 0);
        $badgeId = (int) ($req->post['badge_id'] ?? 0);
        $res = (new \App\Services\BadgeService())->assignManualBadge($userId, $badgeId, (int) ($admin['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Badge manual berhasil diberikan ke pengguna.' : (string) ($res['error'] ?? 'Gagal memberikan badge.'));
        Response::redirect('/admin/tier-badge');
    }

    public function revokeManualBadge(Request $req): void
    {
        $userId = (int) ($req->post['user_id'] ?? 0);
        $badgeId = (int) ($req->post['badge_id'] ?? 0);
        (new \App\Services\BadgeService())->revokeManualBadge($userId, $badgeId);
        Session::flash('success', 'Badge manual berhasil dicabut dari pengguna.');
        Response::redirect('/admin/tier-badge');
    }
}
