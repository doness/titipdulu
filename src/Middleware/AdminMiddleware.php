<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Copy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AdminMiddleware
{
    public function handle(Request $request): void
    {
        Session::start();
        $user = Session::get('auth_user');
        if (!is_array($user) || ($user['role'] ?? '') !== 'admin') {
            Session::flash('danger', Copy::get('auth.admin_only'));
            Response::redirect('/');
        }
        if (Session::get('admin_2fa_verified') !== true) {
            Response::redirect('/masuk/2fa');
        }
    }
}
