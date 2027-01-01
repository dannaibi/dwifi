<?php

namespace App\Jobs;

use App\Models\RouterCommand;
use App\Models\Voucher;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProvisionVoucherBatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        public int $batchId,
        public int $routerId,
        public int $minCommandId,
        public int $maxCommandId,
    ) {}

    public function handle(MikrotikService $mikrotik): void
    {
        $voucherIds = Voucher::where('batch_id', $this->batchId)
            ->pluck('id')
            ->flip();

        if ($voucherIds->isEmpty()) {
            return;
        }

        $commands = RouterCommand::with('router')
            ->where('router_id', $this->routerId)
            ->where('command_type', 'PROVISION_USER')
            ->whereIn('status', ['QUEUED', 'RETRY_WAIT'])
            ->whereBetween('id', [$this->minCommandId, $this->maxCommandId])
            ->orderBy('id')
            ->get();

        foreach ($commands as $command) {
            $payload = $command->payload_encrypted ?? [];
            $voucherId = (int) ($payload['voucher_id'] ?? 0);

            if (! $voucherId || ! $voucherIds->has($voucherId)) {
                continue;
            }

            $ok = $mikrotik->executeQueuedCommand($command);

            Voucher::where('id', $voucherId)->update([
                'router_provision_status' => $ok
                    ? 'PROVISIONED'
                    : ($command->fresh()?->status === 'FAILED' ? 'FAILED' : 'QUEUED'),
            ]);
        }
    }
}
