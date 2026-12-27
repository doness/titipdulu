<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;
use App\Services\KycService;

final class KycController
{
    public function showForm(Request $request): void
    {
        $sessionUser = Session::get('auth_user');
        $userId = (int) $sessionUser['id'];
        $user = (new UserRepository())->findById($userId) ?? $sessionUser;
        $latestKyc = (new KycService())->latestForUser($userId);

        View::render('auth/kyc', [
            'pageTitle' => Copy::get('kyc.page_title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('kyc.page_sub'),
            'noindex' => true,
            'user' => $user,
            'latestKyc' => $latestKyc,
            'bankGroups' => \App\Core\PayoutProviders::bankGroups(),
            'requireSelfie' => (new \App\Services\SettingService())->bool('kyc_require_selfie', true),
            'errors' => Session::get('_kyc_errors', []),
        ]);
        Session::remove('_kyc_errors');
    }

    public function submit(Request $request): void
    {
        $sessionUser = Session::get('auth_user');
        $result = (new KycService())->submit(
            (int) $sessionUser['id'],
            (string) ($sessionUser['role'] ?? 'buyer'),
            $request->post,
            $_FILES,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            Session::flashOldInput($request->post);
            Session::set('_kyc_errors', $result['errors']);
            Response::redirect('/akun/kyc');
        }

        Session::flash('success', Copy::get('kyc.submitted_success'));
        Response::redirect('/akun/kyc');
    }
}
