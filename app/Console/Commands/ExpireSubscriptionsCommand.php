<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'dwifi:expire-subscriptions';

    protected $description = 'Disable expired hotspot users and disconnect active sessions on MikroTik routers.';

    public function handle(MikrotikService $mikrotik): int
    {
        $now = now('UTC');

        $expired = Subscription::with(['voucher', 'package'])
            ->where('status', 'ACTIVE')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->get();

        $count = 0;

        foreach ($expired as $sub) {
            $sub->update(['status' => 'EXPIRED']);

            $voucher = $sub->voucher;
            if (! $voucher) {
                continue;
            }

            if (in_array($voucher->status, ['ACTIVE', 'SOLD', 'REDEEMED'], true)) {
                $voucher->update(['status' => 'EXPIRED']);
            }

            $router = Router::where('location_id', $sub->location_id)->first();
            if ($router) {
                $mikrotik->disableHotspotUser($router, $voucher->username);
                $mikrotik->disconnectSession($router, $voucher->username);
            }

            $count++;
        }

        // Also enforce active vouchers that already passed voucher.expires_at without a subscription row
        $expiredVouchers = Voucher::with('package')
            ->whereIn('status', ['ACTIVE', 'SOLD'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->get();

        foreach ($expiredVouchers as $v) {
            $v->update(['status' => 'EXPIRED']);
            $router = Router::where('location_id', $v->package?->location_id)->first();
            if ($router) {
                $mikrotik->disableHotspotUser($router, $v->username);
                $mikrotik->disconnectSession($router, $v->username);
            }
            $count++;
        }

        $this->info("Expired and enforced {$count} subscription(s)/voucher(s).");

        return self::SUCCESS;
    }
}
