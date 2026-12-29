<?php

namespace App\Services\Vouchers;

use App\Jobs\ProvisionRouterVoucherJob;
use App\Models\Package;
use App\Models\Router;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use App\Services\AuditLogger;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Sync\SyncCoordinator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VoucherIssuer
{
    /** Unambiguous uppercase alphanumeric alphabet (no O/0/I/1). */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private MikrotikService $mikrotik,
        private SyncCoordinator $sync,
    ) {}

    /**
     * Generate a batch of cryptographically random vouchers.
     * Follows Manual Section 7.1 algorithm.
     */
    public function generateBatch(
        Package $package,
        int $quantity,
        ?string $prefix = null,
        ?\DateTimeInterface $expiresAt = null,
        ?int $resellerId = null,
        ?int $createdBy = null,
        bool $queueProvisioning = true,
    ): VoucherBatch {
        if ($package->status !== 'ACTIVE') {
            throw new \InvalidArgumentException('Cannot generate vouchers for an inactive package.');
        }

        if ($quantity < 1 || $quantity > 2000) {
            throw new \InvalidArgumentException('Batch quantity must be between 1 and 2000.');
        }

        $cleanPrefix = $prefix ? strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prefix)) : 'DW';

        $batch = DB::transaction(function () use ($package, $quantity, $cleanPrefix, $expiresAt, $resellerId, $createdBy) {
            $batchCode = sprintf('%s-%s-%s', $cleanPrefix, now('UTC')->format('YmdHis'), strtoupper(Str::random(4)));

            $batch = VoucherBatch::create([
                'location_id' => $package->location_id,
                'batch_code' => $batchCode,
                'package_id' => $package->id,
                'reseller_id' => $resellerId,
                'quantity' => $quantity,
                'prefix' => $cleanPrefix,
                'generated_by' => $createdBy,
                'expires_at' => $expiresAt,
                'status' => $resellerId ? 'ALLOCATED' : 'ACTIVE',
            ]);

            $seenUsernames = [];
            for ($i = 0; $i < $quantity; $i++) {
                $username = $this->generateUniqueUsername($cleanPrefix, $seenUsernames);
                $seenUsernames[$username] = true;

                // Separate strong random password (or matching ticket code if desired)
                $plainPassword = $this->randomCode(8);

                Voucher::create([
                    'batch_id' => $batch->id,
                    'package_id' => $package->id,
                    'username' => $username,
                    'secret_ciphertext' => $plainPassword,
                    'secret_hash' => Hash::make($plainPassword),
                    'status' => 'AVAILABLE',
                    'router_provision_status' => 'PENDING',
                    'expires_at' => $expiresAt,
                    'created_by' => $createdBy,
                ]);
            }

            $this->sync->recordEvent(
                'voucher_batch',
                $batch->id,
                'BATCH_GENERATED',
                [
                    'batch_code' => $batch->batch_code,
                    'package_id' => $package->id,
                    'quantity' => $quantity,
                    'reseller_id' => $resellerId,
                ],
                $package->location_id,
            );

            AuditLogger::log(
                'voucher_batch.generated',
                'voucher_batch',
                $batch->id,
                null,
                [
                    'batch_code' => $batch->batch_code,
                    'package_id' => $package->id,
                    'quantity' => $quantity,
                ],
                $createdBy,
            );

            return $batch;
        });

        if ($queueProvisioning) {
            $router = Router::where('location_id', $package->location_id)->first();
            if ($router) {
                $batch->vouchers()->each(function (Voucher $voucher) use ($router, $package) {
                    $this->queueRouterProvisioning($voucher, $router, $package);
                });
            }
        }

        return $batch;
    }

    /**
     * Issue a single sold voucher (from an available stock voucher or freshly created single batch)
     * and create its independent Subscription entitlement.
     */
    public function issueForSale(
        Package $package,
        string $source,
        ?int $customerId = null,
        ?int $actorUserId = null,
    ): Voucher {
        $voucher = DB::transaction(function () use ($package, $source, $customerId, $actorUserId) {
            // Try reusing an existing AVAILABLE voucher first
            $voucher = Voucher::where('package_id', $package->id)
                ->where('status', 'AVAILABLE')
                ->lockForUpdate()
                ->orderBy('id')
                ->first();

            if (! $voucher) {
                $batch = VoucherBatch::create([
                    'location_id' => $package->location_id,
                    'batch_code' => sprintf('AUTO-%s-%s', now('UTC')->format('YmdHis'), strtoupper(Str::random(4))),
                    'package_id' => $package->id,
                    'quantity' => 1,
                    'prefix' => 'DW',
                    'generated_by' => $actorUserId,
                    'status' => 'ACTIVE',
                ]);

                $seen = [];
                $username = $this->generateUniqueUsername('DW', $seen);
                $plainPassword = $this->randomCode(8);

                $voucher = Voucher::create([
                    'batch_id' => $batch->id,
                    'package_id' => $package->id,
                    'username' => $username,
                    'secret_ciphertext' => $plainPassword,
                    'secret_hash' => Hash::make($plainPassword),
                    'status' => 'AVAILABLE',
                    'router_provision_status' => 'PENDING',
                    'created_by' => $actorUserId,
                ]);
            }

            $voucher->update([
                'status' => 'SOLD',
                'sold_at' => now('UTC'),
            ]);

            $startsAt = $package->validity_start_mode === 'PURCHASE' ? now('UTC') : null;
            $expiresAt = $startsAt ? $this->calculateExpiry($startsAt, $package) : null;

            Subscription::create([
                'location_id' => $package->location_id,
                'customer_id' => $customerId,
                'package_id' => $package->id,
                'voucher_id' => $voucher->id,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'data_limit_bytes' => $package->data_limit_bytes,
                'bytes_used' => 0,
                'status' => $startsAt ? 'ACTIVE' : 'PENDING',
                'source' => $source,
            ]);

            $this->sync->recordEvent(
                'voucher',
                $voucher->id,
                'VOUCHER_ISSUED',
                [
                    'username' => $voucher->username,
                    'package_id' => $package->id,
                    'source' => $source,
                ],
                $package->location_id,
            );

            return $voucher;
        });

        // Queue router provisioning after DB commit
        $router = Router::where('location_id', $package->location_id)->first();
        if ($router && $voucher->router_provision_status === 'PENDING') {
            $this->queueRouterProvisioning($voucher, $router, $package);
        }

        return $voucher;
    }

    public function queueRouterProvisioning(Voucher $voucher, Router $router, Package $package): void
    {
        $profileName = $package->profile?->router_profile_name ?? 'default';

        $command = $this->mikrotik->queueCommand(
            $router,
            'PROVISION_USER',
            [
                'voucher_id' => $voucher->id,
                'username' => $voucher->username,
                'password' => $voucher->revealSecret(),
                'profile_name' => $profileName,
                'data_limit_bytes' => $package->data_limit_bytes,
                'uptime_limit_seconds' => $this->uptimeSeconds($package),
            ],
        );

        $voucher->update(['router_provision_status' => 'QUEUED']);

        ProvisionRouterVoucherJob::dispatch($command->id, $voucher->id)->afterCommit();
    }

    public function uptimeSeconds(Package $package): int
    {
        return match ($package->validity_type) {
            'MINUTES' => $package->validity_value * 60,
            'DAYS' => $package->validity_value * 86400,
            default => $package->validity_value * 3600,
        };
    }

    public function calculateExpiry(\DateTimeInterface $start, Package $package): \Carbon\Carbon
    {
        $c = \Carbon\Carbon::instance($start)->utc();

        return match ($package->validity_type) {
            'MINUTES' => $c->addMinutes($package->validity_value),
            'DAYS' => $c->addDays($package->validity_value),
            default => $c->addHours($package->validity_value),
        };
    }

    private function generateUniqueUsername(string $prefix, array &$seen): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $prefix . '-' . $this->randomCode(8);
            if (! isset($seen[$candidate]) && ! Voucher::where('username', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Failed to generate a unique voucher code after 20 attempts.');
    }

    private function randomCode(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }
}
