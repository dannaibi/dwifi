<?php

namespace App\Contracts;

use App\Models\Payment;

interface PaymentProviderInterface
{
    /**
     * Initialize a checkout session server-side using integer kobo amount.
     *
     * @return array{ok: bool, reference: string, authorization_url?: string, message?: string}
     */
    public function initialize(Payment $payment, string $callbackUrl): array;

    /**
     * Verify a webhook signature against the raw request body.
     */
    public function verifyWebhookSignature(string $rawBody, string $signature): bool;

    /**
     * Verify a transaction server-to-server by reference.
     *
     * @return array{ok: bool, status: string, reference: string, amount_kobo: int, currency: string, provider_reference?: string, message?: string}
     */
    public function verifyTransaction(string $reference): array;
}
