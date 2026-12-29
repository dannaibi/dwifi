<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('identity', 100)->nullable();
            $table->string('management_host', 120);
            $table->unsignedSmallInteger('api_port')->default(8728);
            $table->unsignedSmallInteger('api_tls_port')->default(8729);
            $table->boolean('use_tls')->default(false);
            $table->string('routeros_version', 40)->nullable();
            $table->string('model', 80)->nullable()->default('hAP ax3');
            $table->string('status', 20)->default('UNKNOWN'); // ONLINE, OFFLINE, UNKNOWN, LAB
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('router_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('username', 80);
            $table->text('encrypted_secret');
            $table->unsignedInteger('secret_version')->default(1);
            $table->timestamp('rotated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('router_interfaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('type', 40)->nullable();
            $table->string('mac_address', 32)->nullable();
            $table->string('comment')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['router_id', 'name']);
        });

        Schema::create('access_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('router_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->string('vendor', 40); // Ruijie, WAVLINK, MikroTik
            $table->string('model', 80)->default('TBD');
            $table->string('hardware_revision', 40)->nullable();
            $table->string('management_ip', 45)->nullable();
            $table->string('mac_address', 32)->nullable();
            $table->string('firmware', 60)->nullable();
            $table->string('mode', 30)->default('AP_BRIDGE'); // AP_BRIDGE, CONTROLLER, REPEATER
            $table->boolean('vlan_supported')->nullable();
            $table->string('poe_standard', 40)->nullable();
            $table->string('physical_location')->nullable();
            $table->string('status', 20)->default('PLANNED');
            $table->timestamps();
        });

        Schema::create('hotspot_servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('interface_name', 80);
            $table->string('address_pool', 80)->nullable();
            $table->string('profile_name', 80)->nullable();
            $table->string('dns_name', 120)->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();
        });

        Schema::create('router_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('rate_limit', 64)->nullable();
            $table->string('session_timeout', 40)->nullable();
            $table->string('idle_timeout', 40)->nullable();
            $table->unsignedSmallInteger('shared_users')->default(1);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();

            $table->unique(['router_id', 'name']);
        });

        Schema::create('router_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->restrictOnDelete();
            $table->uuid('command_uuid')->unique();
            $table->string('command_type', 60); // PROVISION_USER, DISABLE_USER, DISCONNECT_SESSION, SYNC_PROFILE
            $table->text('payload_encrypted');
            $table->string('status', 20)->default('QUEUED'); // QUEUED, RUNNING, SUCCEEDED, RETRY_WAIT, FAILED
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('queued_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'queued_at']);
        });

        Schema::create('router_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 60);
            $table->string('severity', 20)->default('INFO'); // INFO, WARNING, ERROR, CRITICAL
            $table->text('message');
            $table->json('metadata_json')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index(['router_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('router_events');
        Schema::dropIfExists('router_commands');
        Schema::dropIfExists('router_profiles');
        Schema::dropIfExists('hotspot_servers');
        Schema::dropIfExists('access_points');
        Schema::dropIfExists('router_interfaces');
        Schema::dropIfExists('router_credentials');
        Schema::dropIfExists('routers');
    }
};
