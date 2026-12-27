<?php

declare(strict_types=1);

namespace App\Payment;

/**
 * Kontrak gateway pembayaran Titip Dulu.
 * Implementasi BorderPayGateway dan MockGateway akan dilengkapi pada Fase 3.
 */
interface PaymentGatewayInterface
{
    /**
     * Membuat sesi pembayaran baru dan mengembalikan reference + checkout_url.
     *
     * @param array<string, mixed> $payload
     * @return array{reference: string, checkout_url: string, external_id?: string}
     */
    public function createPayment(array $payload): array;

    /**
     * Memverifikasi status pembayaran langsung ke server gateway berdasarkan reference.
     *
     * @return array{reference: string, status: string, amount: int, method?: string, raw: array<string, mixed>}
     */
    public function getPayment(string $reference): array;

    /**
     * Memvalidasi keaslian webhook dan mengekstrak reference untuk diverifikasi ulang via getPayment().
     *
     * @param array<string, string> $headers
     * @return array{valid: bool, reference?: string}
     */
    public function handleWebhook(string $rawBody, array $headers): array;
}
