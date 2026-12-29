<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_kobo'); // Integer kobo for NGN
            $table->string('currency', 3)->default('NGN');
            $table->string('validity_type', 20)->default('HOURS'); // MINUTES, HOURS, DAYS
            $table->unsignedInteger('validity_value');
            $table->string('validity_start_mode', 20)->default('FIRST_LOGIN'); // PURCHASE, FIRST_LOGIN, FIXED_DATE
            $table->string('time_model', 20)->default('CONTINUOUS'); // CONTINUOUS, ACCUMULATED
            $table->unsignedBigInteger('data_limit_bytes')->nullable(); // null = unlimited
            $table->unsignedSmallInteger('device_limit')->default(1);
            $table->unsignedInteger('redemption_expiry_hours')->nullable();
            $table->string('expiry_behaviour', 20)->default('DISCONNECT'); // DISCONNECT, THROTTLE, REDIRECT
            $table->boolean('available_online')->default(true);
            $table->boolean('available_cashier')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('ACTIVE'); // ACTIVE, ARCHIVED
            $table->timestamps();

            $table->unique(['location_id', 'code']);
        });

        Schema::create('package_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('download_kbps');
            $table->unsignedInteger('upload_kbps');
            $table->string('router_profile_name', 80);
            $table->json('burst_config_json')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('batch_code', 60);
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('prefix', 12)->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->string('status', 20)->default('ACTIVE'); // ACTIVE, ALLOCATED, EXHAUSTED, VOIDED
            $table->timestamps();

            $table->unique(['location_id', 'batch_code']);
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('voucher_batches')->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->string('username', 40)->unique();
            $table->text('secret_ciphertext'); // encrypted password for controlled provisioning/reprint
            $table->string('secret_hash', 255); // bcrypt/argon hash for verification
            $table->string('status', 20)->default('GENERATED'); // GENERATED, AVAILABLE, SOLD, REDEEMED, ACTIVE, EXPIRED, EXHAUSTED, DISABLED, VOIDED
            $table->string('router_provision_status', 20)->default('PENDING'); // PENDING, QUEUED, PROVISIONED, FAILED
            $table->text('status_reason')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'package_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('data_limit_bytes')->nullable();
            $table->unsignedBigInteger('bytes_used')->default(0);
            $table->string('status', 20)->default('PENDING'); // PENDING, ACTIVE, EXPIRED, EXHAUSTED, SUSPENDED
            $table->string('source', 30)->default('VOUCHER'); // VOUCHER, PAYSTACK, BANK_TRANSFER, CASHIER, RESELLER
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('subscription_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('mac_address', 32);
            $table->timestamp('first_seen_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();

            $table->unique(['subscription_id', 'mac_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_devices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('voucher_batches');
        Schema::dropIfExists('package_profiles');
        Schema::dropIfExists('packages');
    }
};
