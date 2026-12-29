<?php

namespace App\Jobs;

use App\Models\RouterCommand;
use App\Models\Voucher;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProvisionRouterVoucherJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public int $routerCommandId,
        public int $voucherId,
    ) {}

    public function handle(MikrotikService $mikrotik): void
    {
        $command = RouterCommand::find($this->routerCommandId);
        $voucher = Voucher::find($this->voucherId);

        if (! $command || ! $voucher) {
            return;
        }

        $ok = $mikrotik->executeQueuedCommand($command);

        $voucher->update([
            'router_provision_status' => $ok ? 'PROVISIONED' : ($command->fresh()->status === 'FAILED' ? 'FAILED' : 'QUEUED'),
        ]);
    }
}
