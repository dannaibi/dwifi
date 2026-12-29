<?php

namespace App\Services;

use App\Models\BankTransfer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterCommand;
use App\Models\SyncEvent;
use App\Models\Voucher;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;

/**
 * Computes live operational alerts from current system state (no extra tables).
 */
class AlertService
{
    /** @return array<int, array{severity: string, icon: string, title: string, detail: string, url: ?string}> */
    public function all(): array
    {
        $alerts = [];

        foreach (Router::all() as $router) {
            if ($router->status === 'OFFLINE') {
                $alerts[] = $this->make('critical', 'router', "Router offline: {$router->name}", "Last seen: " . ($router->last_seen_at?->diffForHumans() ?? 'never'), route('admin.network.routers'));
            } elseif ($router->last_seen_at && $router->last_seen_at->lt(now('UTC')->subMinutes(30)) && $router->status !== 'LAB') {
                $alerts[] = $this->make('warning', 'router', "Router not checked recently: {$router->name}", 'Last seen ' . $router->last_seen_at->diffForHumans(), route('admin.network.routers'));
            }
        }

        $failed = RouterCommand::whereIn('status', ['FAILED', 'RETRY_WAIT'])->count();
        if ($failed > 0) {
            $alerts[] = $this->make('warning', 'terminal', "{$failed} router command(s) need attention", 'Failed or waiting to retry provisioning on MikroTik.', route('admin.network.commands'));
        }

        $pendingSync = SyncEvent::where('status', 'PENDING')->where('created_at', '<', now('UTC')->subMinutes(30))->count();
        if ($pendingSync > 0) {
            $alerts[] = $this->make('info', 'cloud', "{$pendingSync} sync event(s) delayed > 30 min", 'Cloud sync backlog (normal while WAN is down).', route('admin.sync'));
        }

        $transfers = BankTransfer::whereIn('status', ['CLAIMED', 'UNDER_REVIEW'])->count();
        if ($transfers > 0) {
            $alerts[] = $this->make('warning', 'bank', "{$transfers} bank transfer claim(s) awaiting verification", 'Verify actual bank credit before approving.', route('admin.finance.bank-transfers'));
        }

        $threshold = (int) Settings::get('low_stock_threshold', '10');
        $stockByPackage = Voucher::where('status', 'AVAILABLE')
            ->selectRaw('package_id, COUNT(*) as cnt')
            ->groupBy('package_id')
            ->pluck('cnt', 'package_id');

        foreach (Package::where('status', 'ACTIVE')->get(['id', 'name']) as $pkg) {
            $available = (int) ($stockByPackage[$pkg->id] ?? 0);
            if ($available < $threshold) {
                $alerts[] = $this->make('info', 'ticket', "Low voucher stock: {$pkg->name}", "Only {$available} available (threshold {$threshold}).", route('admin.vouchers.batches'));
            }
        }

        $unprovisioned = Voucher::where('router_provision_status', 'FAILED')->count();
        if ($unprovisioned > 0) {
            $alerts[] = $this->make('critical', 'exclamation-octagon', "{$unprovisioned} voucher(s) failed router provisioning", 'Customers cannot log in until these are provisioned.', route('admin.network.reconcile'));
        }

        return $alerts;
    }

    /** @return array{total: int, critical: int} */
    public function counts(): array
    {
        return Cache::remember('dwifi.alert_counts', 30, function () {
            $alerts = $this->all();

            return [
                'total' => count($alerts),
                'critical' => count(array_filter($alerts, fn ($a) => $a['severity'] === 'critical')),
            ];
        });
    }

    private function make(string $severity, string $icon, string $title, string $detail, ?string $url): array
    {
        return compact('severity', 'icon', 'title', 'detail', 'url');
    }
}
