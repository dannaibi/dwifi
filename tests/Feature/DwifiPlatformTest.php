<?php

namespace Tests\Feature;

use App\Models\BankTransfer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherSale;
use App\Services\Payments\PaystackService;
use App\Services\Vouchers\VoucherIssuer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DwifiPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'dwifi.paystack.secret_key' => 'sk_test_dwifi_secret_key',
            'dwifi.paystack.webhook_secret' => 'sk_test_dwifi_secret_key',
            'dwifi.router_driver' => 'mock',
        ]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_500_voucher_batch_generates_unique_codes(): void
    {
        $package = Package::firstOrFail();
        $admin = User::where('email', 'admin@dwifi.local')->firstOrFail();

        $issuer = app(VoucherIssuer::class);
        $batch = $issuer->generateBatch($package, 500, 'T5H', null, null, $admin->id, false);

        $this->assertEquals(500, $batch->vouchers()->count());
        $this->assertEquals(500, $batch->vouchers()->distinct('username')->count('username'));
    }

    public function test_paystack_webhook_rejects_invalid_signature(): void
    {
        $payload = json_encode([
            'event' => 'charge.success',
            'data' => ['id' => 1001, 'reference' => 'DWF-INVALID', 'amount' => 20000, 'currency' => 'NGN'],
        ]);

        $response = $this->call(
            'POST',
            '/webhooks/paystack',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => 'bad-signature'],
            $payload,
        );

        $response->assertStatus(401);
        $this->assertEquals('INVALID_SIGNATURE', $response->json('status'));
    }

    public function test_paystack_webhook_replay_is_idempotent(): void
    {
        $package = Package::where('code', '1HR-UNLIM')->firstOrFail();
        $method = PaymentMethod::where('code', 'paystack')->firstOrFail();

        $payment = Payment::create([
            'location_id' => $package->location_id,
            'package_id' => $package->id,
            'order_no' => 'DWF-REPLAY-001',
            'amount_kobo' => $package->price_kobo,
            'currency' => 'NGN',
            'method_id' => $method->id,
            'status' => 'PENDING',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'id' => 999001,
                'reference' => 'DWF-REPLAY-001',
                'amount' => $package->price_kobo,
                'currency' => 'NGN',
            ],
        ]);
        $signature = hash_hmac('sha512', $payload, 'sk_test_dwifi_secret_key');

        $paystack = app(PaystackService::class);
        $first = $paystack->handleWebhook($payload, $signature);
        $second = $paystack->handleWebhook($payload, $signature);

        $this->assertEquals('PROCESSED', $first['status']);
        $this->assertEquals('DUPLICATE', $second['status']);

        $payment->refresh();
        $this->assertEquals('SUCCESS', $payment->status);
        $this->assertNotNull($payment->fulfilled_voucher_id);
        $this->assertEquals(1, VoucherSale::where('payment_id', $payment->id)->count());
    }

    public function test_paystack_webhook_flags_wrong_amount_without_fulfilling(): void
    {
        $package = Package::where('code', '24HR-UNLIM')->firstOrFail(); // ₦1,000 = 100000 kobo
        $method = PaymentMethod::where('code', 'paystack')->firstOrFail();

        $payment = Payment::create([
            'location_id' => $package->location_id,
            'package_id' => $package->id,
            'order_no' => 'DWF-WRONGAMT-001',
            'amount_kobo' => $package->price_kobo,
            'currency' => 'NGN',
            'method_id' => $method->id,
            'status' => 'PENDING',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'id' => 999002,
                'reference' => 'DWF-WRONGAMT-001',
                'amount' => 1000, // Wrong amount!
                'currency' => 'NGN',
            ],
        ]);
        $signature = hash_hmac('sha512', $payload, 'sk_test_dwifi_secret_key');

        $result = app(PaystackService::class)->handleWebhook($payload, $signature);

        $this->assertEquals('FLAGGED', $result['status']);
        $payment->refresh();
        $this->assertEquals('PENDING', $payment->status);
        $this->assertNull($payment->fulfilled_voucher_id);
    }

    public function test_bank_transfer_claim_does_not_auto_approve(): void
    {
        $package = Package::where('code', '3HR-UNLIM')->firstOrFail();
        $method = PaymentMethod::where('code', 'bank_transfer')->firstOrFail();

        $payment = Payment::create([
            'location_id' => $package->location_id,
            'package_id' => $package->id,
            'order_no' => 'DWF-BANK-001',
            'amount_kobo' => $package->price_kobo,
            'currency' => 'NGN',
            'method_id' => $method->id,
            'status' => 'PENDING',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $this->post(route('portal.claim-transfer', $payment->order_no), [
            'bank_name' => 'GTBank',
            'sender_name' => 'Ada Obi',
            'transfer_reference' => 'GTB-REF-123456',
        ])->assertRedirect();

        $payment->refresh();
        $transfer = BankTransfer::where('payment_id', $payment->id)->firstOrFail();

        $this->assertEquals('CLAIMED', $transfer->status);
        $this->assertEquals('PENDING', $payment->status);
        $this->assertNull($payment->fulfilled_voucher_id);

        // Accountant verifies actual credit
        $accountant = User::where('email', 'accountant@dwifi.local')->firstOrFail();
        $this->actingAs($accountant)
            ->post(route('admin.finance.bank-transfers.verify', $transfer))
            ->assertRedirect();

        $payment->refresh();
        $transfer->refresh();
        $this->assertEquals('VERIFIED', $transfer->status);
        $this->assertEquals('SUCCESS', $payment->status);
        $this->assertNotNull($payment->fulfilled_voucher_id);
    }

    public function test_cashier_pos_shift_sale_and_reconciliation(): void
    {
        $cashier = User::where('email', 'cashier@dwifi.local')->firstOrFail();
        $package = Package::where('code', '1HR-UNLIM')->firstOrFail();

        $this->actingAs($cashier)
            ->post(route('cashier.shift.open'), ['opening_float_naira' => 5000])
            ->assertRedirect();

        $this->actingAs($cashier)
            ->post(route('cashier.sell'), [
                'package_id' => $package->id,
                'channel' => 'cash',
                'customer_phone' => '08012345678',
            ])
            ->assertRedirect();

        // 5000 float + 200 sale = 5200 expected cash
        $this->actingAs($cashier)
            ->post(route('cashier.shift.close'), ['counted_cash_naira' => 5200])
            ->assertRedirect();

        $this->assertDatabaseHas('cash_registers', [
            'staff_user_id' => $cashier->id,
            'expected_cash_kobo' => 520000,
            'closing_balance_kobo' => 520000,
            'variance_kobo' => 0,
            'status' => 'CLOSED',
        ]);
    }

    public function test_captive_portal_voucher_login_works(): void
    {
        $voucher = Voucher::where('status', 'AVAILABLE')->firstOrFail();
        $plainPin = $voucher->revealSecret();

        $this->post(route('portal.voucher-login'), [
            'username' => $voucher->username,
            'password' => $plainPin,
        ])->assertRedirect(route('portal.status'));

        $this->assertEquals('ACTIVE', $voucher->fresh()->status);

        $this->post(route('portal.voucher-login'), [
            'username' => $voucher->username,
            'password' => 'WRONGTXT',
        ])->assertSessionHasErrors('voucher');
    }

    public function test_sync_api_deduplicates_event_uuid(): void
    {
        $payload = [
            'event_uuid' => (string) Str::uuid(),
            'node_uuid' => (string) Str::uuid(),
            'sequence_no' => 1,
            'entity_type' => 'voucher_sale',
            'entity_id' => 1,
            'event_type' => 'SALE_RECORDED',
            'payload_version' => 1,
            'payload_json' => ['amount_kobo' => 20000],
        ];

        $this->postJson('/api/v1/sync/events', $payload)
            ->assertStatus(201)
            ->assertJson(['status' => 'accepted', 'acknowledged' => true]);

        $this->postJson('/api/v1/sync/events', $payload)
            ->assertStatus(200)
            ->assertJson(['status' => 'duplicate', 'acknowledged' => true]);
    }

    public function test_queued_voucher_batch_is_fast_and_verifies_both_hash_formats(): void
    {
        $package = Package::firstOrFail();
        $admin = User::where('email', 'admin@dwifi.local')->firstOrFail();

        $start = microtime(true);
        $batch = app(VoucherIssuer::class)->generateBatch($package, 100, 'FAST', null, null, $admin->id, true);
        $elapsed = microtime(true) - $start;

        $this->assertEquals(100, $batch->vouchers()->count());
        $this->assertLessThan(5.0, $elapsed, "100-voucher batch took {$elapsed}s");

        $sample = $batch->vouchers()->firstOrFail();
        $plain = $sample->revealSecret();
        $this->assertTrue($sample->verifySecret($plain));
        $this->assertFalse($sample->verifySecret('WRONGPIN'));
        $this->assertEquals('PROVISIONED', $sample->router_provision_status);

        // Legacy bcrypt hash remains supported
        $sample->update(['secret_hash' => \Illuminate\Support\Facades\Hash::make($plain)]);
        $this->assertTrue($sample->fresh()->verifySecret($plain));
    }

    public function test_single_pin_voucher_auto_reconnect_free_vouchers_and_purge_all(): void
    {
        $admin = User::where('email', 'admin@dwifi.local')->firstOrFail();
        $package = Package::firstOrFail();

        // 1. Issue a FREE single-PIN voucher
        $this->actingAs($admin)->post(route('admin.vouchers.free.store'), [
            'package_id' => $package->id,
            'quantity' => 2,
            'prefix' => 'VIP',
            'note' => 'VIP Guest',
        ])->assertRedirect();

        $freeVoucher = Voucher::where('username', 'like', 'VIP-%')->firstOrFail();
        $this->assertEquals($freeVoucher->username, $freeVoucher->revealSecret());
        $this->assertEquals('FREE', $freeVoucher->batch->status);
        $this->assertEquals('PROVISIONED', $freeVoucher->router_provision_status);

        // 2. Single-PIN portal login (without separate password field)
        $this->post(route('portal.voucher-login'), [
            'username' => $freeVoucher->username,
        ])->assertRedirect(route('portal.status'));

        $this->assertEquals('ACTIVE', $freeVoucher->fresh()->status);

        // 3. Device auto-reconnect API returns valid=true while active
        $this->getJson(route('portal.voucher-status-api', ['pin' => $freeVoucher->username]))
            ->assertOk()
            ->assertJson(['valid' => true, 'expired' => false]);

        // 4. Once expired, auto-reconnect API returns valid=false, expired=true and login is blocked
        $freeVoucher->update(['expires_at' => now('UTC')->subMinute()]);
        $this->getJson(route('portal.voucher-status-api', ['pin' => $freeVoucher->username]))
            ->assertOk()
            ->assertJson(['valid' => false, 'expired' => true]);

        $this->post(route('portal.voucher-login'), [
            'username' => $freeVoucher->username,
        ])->assertSessionHasErrors('voucher');

        // 5. Delete All Vouchers cleanly removes all vouchers & batches even with linked sales/payments
        $this->actingAs($admin)->delete(route('admin.vouchers.purge-all'))
            ->assertRedirect(route('admin.vouchers.batches'));

        $this->assertEquals(0, Voucher::count());
        $this->assertEquals(0, \App\Models\VoucherBatch::count());
    }
}
