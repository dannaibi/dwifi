<?php

namespace App\Services\Payments;

use App\Contracts\PaymentProviderInterface;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhook;
use App\Models\VoucherSale;
use App\Services\AuditLogger;
use App\Services\Sync\SyncCoordinator;
use App\Services\Vouchers\VoucherIssuer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Paystack adapter following Manual Section 12.2 safeguards:
 * - Secret key strictly server-side
 * - HMAC-SHA512 webhook signature validation against raw body
 * - Amount/currency/reference validation before idempotent fulfillment
 */
class PaystackService implements PaymentProviderInterface
{
    public function __construct(
        private VoucherIssuer $voucherIssuer,
        private SyncCoordinator $sync,
    ) {}

    public function initialize(Payment $payment, string $callbackUrl): array
    {
        $secretKey = (string) config('dwifi.paystack.secret_key');
        $baseUrl = rtrim((string) config('dwifi.paystack.base_url', 'https://api.paystack.co'), '/');

        if ($secretKey === '') {
            return [
                'ok' => false,
                'reference' => $payment->order_no,
                'message' => 'Paystack secret key is not configured yet. Configure PAYSTACK_SECRET_KEY in .env.',
            ];
        }

        $response = Http::withToken($secretKey)
            ->timeout(15)
            ->post("{$baseUrl}/transaction/initialize", [
                'email' => $payment->customer_email ?: 'customer@dwifi.local',
                'amount' => (int) $payment->amount_kobo,
                'currency' => $payment->currency,
                'reference' => $payment->order_no,
                'callback_url' => $callbackUrl,
                'metadata' => [
                    'payment_id' => $payment->id,
                    'order_no' => $payment->order_no,
                    'package_id' => $payment->package_id,
                ],
            ]);

        if (! $response->successful() || ! $response->json('status')) {
            return [
                'ok' => false,
                'reference' => $payment->order_no,
                'message' => (string) ($response->json('message') ?? 'Paystack initialization failed.'),
            ];
        }

        $payment->update(['status' => 'PROCESSING']);

        PaymentTransaction::firstOrCreate(
            ['provider' => 'paystack', 'reference' => $payment->order_no],
            [
                'payment_id' => $payment->id,
                'amount_kobo' => $payment->amount_kobo,
                'currency' => $payment->currency,
                'status' => 'INITIALIZED',
            ],
        );

        return [
            'ok' => true,
            'reference' => $payment->order_no,
            'authorization_url' => (string) $response->json('data.authorization_url'),
        ];
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = (string) (config('dwifi.paystack.webhook_secret') ?: config('dwifi.paystack.secret_key'));
        if ($secret === '' || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha512', $rawBody, $secret);

        return hash_equals($computed, $signature);
    }

    public function verifyTransaction(string $reference): array
    {
        $secretKey = (string) config('dwifi.paystack.secret_key');
        $baseUrl = rtrim((string) config('dwifi.paystack.base_url', 'https://api.paystack.co'), '/');

        if ($secretKey === '') {
            return [
                'ok' => false,
                'status' => 'UNCONFIGURED',
                'reference' => $reference,
                'amount_kobo' => 0,
                'currency' => 'NGN',
                'message' => 'Paystack secret key is not configured.',
            ];
        }

        $response = Http::withToken($secretKey)
            ->timeout(15)
            ->get("{$baseUrl}/transaction/verify/" . urlencode($reference));

        if (! $response->successful() || ! $response->json('status')) {
            return [
                'ok' => false,
                'status' => 'FAILED',
                'reference' => $reference,
                'amount_kobo' => 0,
                'currency' => 'NGN',
                'message' => (string) ($response->json('message') ?? 'Verification request failed.'),
            ];
        }

        $data = $response->json('data', []);

        return [
            'ok' => ($data['status'] ?? '') === 'success',
            'status' => (string) ($data['status'] ?? 'unknown'),
            'reference' => (string) ($data['reference'] ?? $reference),
            'amount_kobo' => (int) ($data['amount'] ?? 0),
            'currency' => strtoupper((string) ($data['currency'] ?? 'NGN')),
            'provider_reference' => (string) ($data['id'] ?? ''),
        ];
    }

    /**
     * Process a Paystack webhook event idempotently.
     * Never fulfills if signature is invalid, event already processed, or amount/currency/reference mismatches.
     *
     * @return array{http_status: int, status: string, message: string}
     */
    public function handleWebhook(string $rawBody, string $signature): array
    {
        $signatureValid = $this->verifyWebhookSignature($rawBody, $signature);
        $decoded = json_decode($rawBody, true);

        if (! is_array($decoded)) {
            return ['http_status' => 400, 'status' => 'INVALID_JSON', 'message' => 'Malformed JSON body.'];
        }

        $eventType = (string) ($decoded['event'] ?? 'unknown');
        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
        $reference = (string) ($data['reference'] ?? '');
        $eventId = (string) ($data['id'] ?? ($eventType . ':' . $reference . ':' . hash('sha256', $rawBody)));

        if (! $signatureValid) {
            PaymentWebhook::firstOrCreate(
                ['provider' => 'paystack', 'event_id' => $eventId],
                [
                    'signature_valid' => false,
                    'payload_json' => $this->redactPayload($decoded),
                    'received_at' => now('UTC'),
                    'processing_status' => 'FAILED',
                    'notes' => 'Invalid HMAC-SHA512 signature.',
                ],
            );

            return ['http_status' => 401, 'status' => 'INVALID_SIGNATURE', 'message' => 'Invalid webhook signature.'];
        }

        $existing = PaymentWebhook::where('provider', 'paystack')
            ->where('event_id', $eventId)
            ->first();

        if ($existing && in_array($existing->processing_status, ['PROCESSED', 'FLAGGED', 'IGNORED'], true)) {
            return ['http_status' => 200, 'status' => 'DUPLICATE', 'message' => 'Event already processed (idempotent).'];
        }

        $webhook = $existing ?? PaymentWebhook::create([
            'provider' => 'paystack',
            'event_id' => $eventId,
            'signature_valid' => true,
            'payload_json' => $this->redactPayload($decoded),
            'received_at' => now('UTC'),
            'processing_status' => 'RECEIVED',
        ]);

        if ($eventType !== 'charge.success' || $reference === '') {
            $webhook->update([
                'processed_at' => now('UTC'),
                'processing_status' => 'IGNORED',
                'notes' => "Unhandled event type: {$eventType}",
            ]);

            return ['http_status' => 200, 'status' => 'IGNORED', 'message' => 'Event ignored.'];
        }

        return DB::transaction(function () use ($webhook, $reference, $data) {
            $payment = Payment::where('order_no', $reference)->lockForUpdate()->first();
            if (! $payment) {
                $webhook->update([
                    'processed_at' => now('UTC'),
                    'processing_status' => 'FLAGGED',
                    'notes' => "Unknown payment reference: {$reference}",
                ]);

                return ['http_status' => 200, 'status' => 'FLAGGED', 'message' => 'Unknown reference; flagged for review.'];
            }

            if ($payment->status === 'SUCCESS' && $payment->fulfilled_voucher_id !== null) {
                $webhook->update([
                    'processed_at' => now('UTC'),
                    'processing_status' => 'PROCESSED',
                    'notes' => 'Payment already settled and fulfilled.',
                ]);

                return ['http_status' => 200, 'status' => 'DUPLICATE', 'message' => 'Already fulfilled.'];
            }

            $paidAmount = (int) ($data['amount'] ?? 0);
            $paidCurrency = strtoupper((string) ($data['currency'] ?? ''));

            if ($paidAmount !== (int) $payment->amount_kobo || $paidCurrency !== strtoupper($payment->currency)) {
                $webhook->update([
                    'processed_at' => now('UTC'),
                    'processing_status' => 'FLAGGED',
                    'notes' => "Amount/currency mismatch. Expected {$payment->amount_kobo} {$payment->currency}, got {$paidAmount} {$paidCurrency}.",
                ]);

                AuditLogger::log('payment.webhook_mismatch', 'payment', $payment->id, null, [
                    'expected_kobo' => $payment->amount_kobo,
                    'received_kobo' => $paidAmount,
                    'expected_currency' => $payment->currency,
                    'received_currency' => $paidCurrency,
                ]);

                return ['http_status' => 200, 'status' => 'FLAGGED', 'message' => 'Amount or currency mismatch; flagged for review.'];
            }

            $package = $payment->package;
            if (! $package) {
                $webhook->update([
                    'processed_at' => now('UTC'),
                    'processing_status' => 'FLAGGED',
                    'notes' => 'Payment has no associated package.',
                ]);

                return ['http_status' => 200, 'status' => 'FLAGGED', 'message' => 'No package linked.'];
            }

            $voucher = $this->voucherIssuer->issueForSale($package, 'PAYSTACK', $payment->customer_id);

            $payment->update([
                'status' => 'SUCCESS',
                'fulfilled_voucher_id' => $voucher->id,
                'settled_at' => now('UTC'),
            ]);

            PaymentTransaction::updateOrCreate(
                ['provider' => 'paystack', 'reference' => $reference],
                [
                    'payment_id' => $payment->id,
                    'provider_reference' => (string) ($data['id'] ?? ''),
                    'amount_kobo' => $paidAmount,
                    'currency' => $paidCurrency,
                    'status' => 'SUCCESS',
                    'verified_at' => now('UTC'),
                    'response_digest' => hash('sha256', json_encode($this->redactPayload($data))),
                ],
            );

            VoucherSale::create([
                'voucher_id' => $voucher->id,
                'location_id' => $payment->location_id,
                'cashier_user_id' => null,
                'sale_price_kobo' => $payment->amount_kobo,
                'payment_id' => $payment->id,
                'sold_at' => now('UTC'),
                'receipt_no' => 'ONL-' . now('UTC')->format('Ymd') . '-' . strtoupper(Str::random(6)),
            ]);

            $this->sync->recordEvent(
                'payment',
                $payment->id,
                'PAYMENT_SETTLED',
                [
                    'order_no' => $payment->order_no,
                    'amount_kobo' => $payment->amount_kobo,
                    'channel' => 'PAYSTACK',
                    'voucher_id' => $voucher->id,
                ],
                $payment->location_id,
            );

            $webhook->update([
                'processed_at' => now('UTC'),
                'processing_status' => 'PROCESSED',
                'notes' => "Fulfilled voucher {$voucher->username}",
            ]);

            AuditLogger::log('payment.settled_paystack', 'payment', $payment->id, null, [
                'order_no' => $payment->order_no,
                'amount_kobo' => $payment->amount_kobo,
                'voucher_id' => $voucher->id,
            ]);

            return ['http_status' => 200, 'status' => 'PROCESSED', 'message' => 'Payment verified and voucher issued.'];
        });
    }

    private function redactPayload(array $payload): array
    {
        if (isset($payload['data']['authorization'])) {
            $payload['data']['authorization'] = '[REDACTED]';
        }
        if (isset($payload['data']['customer']['email'])) {
            $payload['data']['customer']['email'] = Str::mask((string) $payload['data']['customer']['email'], '*', 2, 6);
        }

        return $payload;
    }
}
