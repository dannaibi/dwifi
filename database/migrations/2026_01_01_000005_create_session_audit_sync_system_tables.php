<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Named hotspot_sessions to avoid collision with Laravel's HTTP sessions table
        Schema::create('hotspot_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('username', 40)->index();
            $table->string('mac_address', 32)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedBigInteger('bytes_in')->default(0);
            $table->unsignedBigInteger('bytes_out')->default(0);
            $table->string('session_state', 20)->default('ACTIVE'); // ACTIVE, CLOSED, DISCONNECTED
            $table->string('router_session_id', 80)->nullable();
            $table->timestamps();

            $table->index(['router_id', 'session_state']);
            $table->index(['subscription_id', 'started_at']);
        });

        Schema::create('usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotspot_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('bytes_in_total')->default(0);
            $table->unsignedBigInteger('bytes_out_total')->default(0);
            $table->unsignedBigInteger('delta_in')->default(0);
            $table->unsignedBigInteger('delta_out')->default(0);
            $table->timestamp('sampled_at')->useCurrent();

            $table->index(['hotspot_session_id', 'sampled_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20); // EMAIL, SMS, WHATSAPP
            $table->string('template', 80);
            $table->json('payload_json')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('entity_type', 80)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('sync_nodes', function (Blueprint $table) {
            $table->id();
            $table->uuid('node_uuid')->unique();
            $table->string('name', 100);
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20)->default('LOCAL'); // LOCAL, CLOUD
            $table->timestamp('last_sync_at')->nullable();
            $table->unsignedBigInteger('last_sequence_no')->default(0);
            $table->string('status', 20)->default('ACTIVE');
            $table->string('software_version', 40)->default('1.0.0');
            $table->timestamps();
        });

        Schema::create('sync_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->uuid('node_uuid');
            $table->unsignedBigInteger('sequence_no');
            $table->string('entity_type', 80);
            $table->unsignedBigInteger('entity_id');
            $table->string('event_type', 80);
            $table->unsignedSmallInteger('payload_version')->default(1);
            $table->json('payload_json');
            $table->string('status', 20)->default('PENDING'); // PENDING, SENDING, ACKNOWLEDGED, DEAD_LETTER
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['node_uuid', 'sequence_no']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('setting_key', 100);
            $table->text('encrypted_value')->nullable();
            $table->text('plain_value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['location_id', 'setting_key']);
        });

        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('node_uuid');
            $table->string('backup_type', 30); // DATABASE, ROUTER_EXPORT, ROUTER_BINARY
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('checksum', 128)->nullable();
            $table->string('status', 20)->default('COMPLETED');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('sync_events');
        Schema::dropIfExists('sync_nodes');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('usage_logs');
        Schema::dropIfExists('hotspot_sessions');
    }
};
