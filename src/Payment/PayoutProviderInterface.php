<?php

declare(strict_types=1);

namespace App\Payment;

/**
 * Kontrak penyedia payout (penarikan penjual dan refund pembeli).
 * Saat ini diimplementasikan dalam mode "manual", dan dapat diganti otomatis tanpa mengubah alur ledger.
 */
interface PayoutProviderInterface
{
    public function mode(): string;

    /**
     * @param array<string, mixed> $context
     * @return array{ok: bool, transfer_reference: string, note?: string}
     */
    public function executePayout(int $amount, array $bankDetails, array $context): array;
}
