<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // paystack, bank_transfer, cash, pos
            $table->string('name', 80);
            $table->string('method_type', 20); // ONLINE, BANK, CASH, POS
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('order_no', 50)->unique();
            $table->unsignedBigInteger('amount_kobo');
            $table->string('currency', 3)->default('NGN');
            $table->foreignId('method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('status', 20)->default('PENDING'); // PENDING, PROCESSING, SUCCESS, FAILED, EXPIRED, REVERSED, REFUNDED
            $table->string('idempotency_key', 100)->unique();
            $table->string('customer_phone', 40)->nullable();
            $table->string('customer_email')->nullable();
            $table->foreignId('fulfilled_voucher_id')->nullable()->constrained('vouchers')->restrictOnDelete();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('voucher_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('cashier_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('sale_price_kobo');
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->timestamp('sold_at')->useCurrent();
            $table->string('receipt_no', 50)->unique();
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('provider', 40); // paystack, manual, bank
            $table->string('reference', 100);
            $table->string('provider_reference', 100)->nullable();
            $table->unsignedBigInteger('amount_kobo');
            $table->string('currency', 3)->default('NGN');
            $table->string('status', 30);
            $table->timestamp('verified_at')->nullable();
            $table->string('response_digest', 128)->nullable();
            $table->timestamps();

            $table->unique(['provider', 'reference']);
        });

        Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->string('event_id', 120);
            $table->boolean('signature_valid')->default(false);
            $table->json('payload_json');
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->string('processing_status', 30)->default('RECEIVED'); // RECEIVED, PROCESSED, IGNORED, FAILED, FLAGGED
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });

        Schema::create('bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('bank_name', 100);
            $table->string('sender_name', 120);
            $table->string('sender_account_masked', 40)->nullable();
            $table->string('transfer_reference', 100)->unique();
            $table->timestamp('claimed_at')->useCurrent();
            $table->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('evidence_path')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('status', 20)->default('CLAIMED'); // CLAIMED, UNDER_REVIEW, VERIFIED, REJECTED
            $table->timestamps();
        });

        Schema::create('manual_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->string('channel', 20); // CASH, POS
            $table->string('receipt_number', 50)->unique();
            $table->text('notes')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_kobo');
            $table->text('reason');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('PENDING'); // PENDING, APPROVED, REJECTED, COMPLETED
            $table->string('provider_reference', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('category', 60);
            $table->unsignedBigInteger('amount_kobo');
            $table->text('description');
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('incurred_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('opened_at')->useCurrent();
            $table->unsignedBigInteger('opening_balance_kobo')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('expected_cash_kobo')->nullable();
            $table->unsignedBigInteger('closing_balance_kobo')->nullable();
            $table->bigInteger('variance_kobo')->nullable();
            $table->string('status', 20)->default('OPEN'); // OPEN, CLOSED
            $table->timestamps();
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained()->restrictOnDelete();
            $table->string('movement_type', 30); // OPENING_FLOAT, SALE_IN, PAYOUT, ADJUSTMENT
            $table->bigInteger('amount_kobo'); // positive for in, negative for out
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('reseller_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->unique()->constrained()->restrictOnDelete();
            $table->bigInteger('balance_kobo')->default(0);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();
        });

        Schema::create('reseller_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->constrained()->restrictOnDelete();
            $table->string('type', 30); // CREDIT, DEBIT, COMMISSION, SETTLEMENT
            $table->bigInteger('amount_kobo');
            $table->string('reference', 80)->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_transactions');
        Schema::dropIfExists('reseller_wallets');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_registers');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('manual_payments');
        Schema::dropIfExists('bank_transfers');
        Schema::dropIfExists('payment_webhooks');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('voucher_sales');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_methods');
    }
};
