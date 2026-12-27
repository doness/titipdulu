<?php

declare(strict_types=1);

namespace App\Payment;

final class ManualPayoutProvider implements PayoutProviderInterface
{
    public function mode(): string
    {
        return 'manual';
    }

    public function executePayout(int $amount, array $bankDetails, array $context): array
    {
        $reference = trim((string) ($context['transfer_reference'] ?? ''));
        if ($reference === '') {
            return ['ok' => false, 'transfer_reference' => ''];
        }

        return [
            'ok' => true,
            'transfer_reference' => $reference,
            'note' => 'Transfer manual diverifikasi admin',
        ];
    }
}
