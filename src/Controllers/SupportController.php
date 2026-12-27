<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Formatter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\SupportService;

final class SupportController
{
    public function showContact(Request $request): void
    {
        View::render('pages/contact', [
            'pageTitle' => Copy::get('contact.page_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('contact.page_sub'),
            'canonicalPath' => '/kontak',
            'categories' => SupportService::CONTACT_CATEGORIES,
            'errors' => Session::get('_contact_errors', []),
        ]);
        Session::remove('_contact_errors');
    }

    public function submitContact(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

        $res = (new SupportService())->submitContact($uid, $request->post, $request->ip());
        if (!$res['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_contact_errors', $res['errors']);
            Response::redirect('/kontak');
        }

        Session::flash('success', Copy::get('contact.submitted_success'));
        Response::redirect('/kontak');
    }

    public function startChat(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

        $raw = json_decode((string) file_get_contents('php://input'), true);
        $data = is_array($raw) ? $raw : $request->post;

        $name = (string) ($data['name'] ?? ($user['name'] ?? ''));
        $contact = (string) ($data['contact'] ?? ($user['email'] ?? ''));
        $topic = (string) ($data['topic'] ?? 'tanya_rekber');
        $message = (string) ($data['message'] ?? '');

        $res = (new SupportService())->startConversation($uid, $name, $contact, $topic, $message, $request->ip());
        if (!$res['ok']) {
            Response::json(['ok' => false, 'error' => $res['error'] ?? 'Gagal memulai chat.'], 400);
            return;
        }

        Session::set('support_chat_token', (string) $res['token']);
        Response::json(['ok' => true, 'token' => (string) $res['token']]);
    }

    public function listChatMessages(Request $request): void
    {
        $token = trim($request->input('token'));
        if ($token === '') {
            $token = (string) Session::get('support_chat_token', '');
        }
        if ($token === '') {
            Response::json(['ok' => true, 'active' => false, 'messages' => []]);
            return;
        }

        $svc = new SupportService();
        $conv = $svc->findConversationByToken($token);
        if ($conv === null) {
            Response::json(['ok' => true, 'active' => false, 'messages' => []]);
            return;
        }

        $rawMsgs = $svc->getMessages((int) $conv['id']);
        $formatted = array_map(static fn (array $m): array => [
            'id' => (int) $m['id'],
            'sender_type' => (string) $m['sender_type'],
            'sender_name' => (string) $m['sender_name'],
            'body' => (string) $m['body'],
            'time' => Formatter::datetime((string) $m['created_at'], 'H:i'),
        ], $rawMsgs);

        Response::json([
            'ok' => true,
            'active' => true,
            'status' => (string) $conv['status'],
            'topic_label' => SupportService::CHAT_TOPICS[(string) $conv['topic']] ?? (string) $conv['topic'],
            'visitor_name' => (string) $conv['visitor_name'],
            'messages' => $formatted,
        ]);
    }

    public function sendChatMessage(Request $request): void
    {
        $user = Session::get('auth_user');
        $uid = is_array($user) && !empty($user['id']) ? (int) $user['id'] : null;

        $raw = json_decode((string) file_get_contents('php://input'), true);
        $data = is_array($raw) ? $raw : $request->post;

        $token = trim((string) ($data['token'] ?? Session::get('support_chat_token', '')));
        $body = (string) ($data['message'] ?? '');

        $res = (new SupportService())->sendVisitorMessage($token, $uid, $body, $request->ip());
        if (!$res['ok']) {
            Response::json(['ok' => false, 'error' => $res['error'] ?? 'Gagal mengirim pesan.'], 400);
            return;
        }

        Response::json(['ok' => true]);
    }
}
