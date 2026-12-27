<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Copy;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\WalletService;

final class WalletController
{
    public function index(Request $request): void
    {
        $user = Session::get('auth_user');
        $data = (new WalletService())->summary((int) $user['id']);

        View::render('wallet/index', [
            'pageTitle' => Copy::get('wallet.title') . ' | ' . Copy::get('brand.name'),
            'metaDescription' => Copy::get('wallet.sub'),
            'noindex' => true,
            'user' => $data['user'],
            'wallet' => $data['wallet'],
            'ledger' => $data['ledger'],
            'withdrawals' => $data['withdrawals'],
            'pendingHolds' => $data['pending_holds'] ?? [],
            'payoutAccounts' => $data['payout_accounts'] ?? [],
            'feeConfig' => $data['fee_config'] ?? ['min_amount' => 50000, 'transfer_fee' => 2500, 'free_threshold' => 500000],
        ]);
    }

    public function withdraw(Request $request): void
    {
        $user = Session::get('auth_user');
        $rawAmount = preg_replace('/\D+/', '', $request->input('amount')) ?? '';
        $amount = $rawAmount !== '' ? (int) $rawAmount : 0;
        $payoutAccountId = (int) $request->input('payout_account_id', '0');

        $res = (new WalletService())->requestWithdrawal(
            (int) $user['id'],
            $amount,
            $request->ip(),
            $payoutAccountId > 0 ? $payoutAccountId : null
        );
        Session::flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? Copy::get('wallet.request_success') : (string) $res['error']);
        Response::redirect('/dompet');
    }
}
