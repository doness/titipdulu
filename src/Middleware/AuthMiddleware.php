<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Copy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        Session::start();
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            Session::flash('warning', Copy::get('auth.login_required'));
            Response::redirect('/masuk');
        }
    }
}
