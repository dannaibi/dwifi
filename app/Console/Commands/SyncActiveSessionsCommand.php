<?php

namespace App\Console\Commands;

use App\Models\HotspotSession;
use App\Models\Router;
use App\Models\Voucher;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Console\Command;

class SyncActiveSessionsCommand extends Command
{
    protected $signature = 'dwifi:sync-sessions';

    protected $description = 'Pull live active Hotspot sessions from online MikroTik routers into hotspot_sessions.';

    public function handle(MikrotikService $mikrotik): int
    {
        $routers = Router::with('credential')->whereIn('status', ['ONLINE', 'LAB'])->get();
        $totalActive = 0;

        foreach ($routers as $router) {
            try {
                $activeRows = $mikrotik->listActiveSessions($router);
            } catch (\Throwable $e) {
                $this->warn("Router {$router->name}: {$e->getMessage()}");
                continue;
            }

            $liveIds = [];
            foreach ($activeRows as $row) {
                $username = (string) ($row['user'] ?? '');
                $sessionId = (string) ($row['.id'] ?? '');
                if ($username === '' || $sessionId === '') {
                    continue;
                }

                $liveIds[] = $sessionId;
                $voucher = Voucher::with('subscription')->where('username', $username)->first();

                HotspotSession::updateOrCreate(
                    ['router_id' => $router->id, 'router_session_id' => $sessionId],
                    [
                        'subscription_id' => $voucher?->subscription?->id,
                        'customer_id' => $voucher?->subscription?->customer_id,
                        'username' => $username,
                        'mac_address' => (string) ($row['mac-address'] ?? null),
                        'ip_address' => (string) ($row['address'] ?? null),
                        'bytes_in' => (int) ($row['bytes-in'] ?? 0),
                        'bytes_out' => (int) ($row['bytes-out'] ?? 0),
                        'session_state' => 'ACTIVE',
                        'ended_at' => null,
                    ],
                );
                $totalActive++;
            }

            // Close sessions no longer active on this router
            HotspotSession::where('router_id', $router->id)
                ->where('session_state', 'ACTIVE')
                ->when(! empty($liveIds), fn ($q) => $q->whereNotIn('router_session_id', $liveIds))
                ->update([
                    'session_state' => 'CLOSED',
                    'ended_at' => now('UTC'),
                ]);
        }

        $this->info("Synced {$totalActive} active session(s).");

        return self::SUCCESS;
    }
}
