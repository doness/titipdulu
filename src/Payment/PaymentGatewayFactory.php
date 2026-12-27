<?php

declare(strict_types=1);

namespace App\Payment;

use App\Core\Env;

final class PaymentGatewayFactory
{
    public static function make(?string $forceGateway = null): PaymentGatewayInterface
    {
        if ($forceGateway === 'mock') {
            return new MockGateway();
        }
        if ($forceGateway === 'borderpay') {
            return new BorderPayGateway();
        }

        $mode = strtolower(Env::get('BORDERPAY_MODE', 'test'));
        $testKey = Env::get('BORDERPAY_API_KEY_TEST');
        $liveKey = Env::get('BORDERPAY_API_KEY_LIVE');

        // Di lingkungan lokal dengan placeholder key, otomatis pakai MockGateway agar bisa diuji penuh.
        if (!Env::isProduction() && ($mode === 'mock' || $testKey === '' || $testKey === 'bp_test_placeholder')) {
            return new MockGateway();
        }

        if ($mode === 'live' && ($liveKey === '' || $liveKey === 'bp_live_placeholder')) {
            return new MockGateway();
        }

        return new BorderPayGateway();
    }

    public static function activeName(): string
    {
        $gw = self::make();
        return $gw instanceof MockGateway ? 'mock' : 'borderpay';
    }
}
