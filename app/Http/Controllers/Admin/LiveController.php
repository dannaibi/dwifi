<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Voucher;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LiveController extends Controller
{
    /**
     * Live router CPU / RAM / WAN throughput for the dashboard widget.
     * Uses a single fast connection (1s timeout) and a 30s circuit-breaker when offline
     * so an unplugged router never stalls the web server.
     */
    public function routerStats(MikrotikService $mikrotik): JsonResponse
    {
        $router = Router::with('credential')->first();
        if (! $router) {
            return response()->json(['ok' => false, 'message' => 'No router configured.']);
        }

        $cached = Cache::get('dwifi.router_stats');
        if ($cached !== null) {
            return response()->json($cached + ['name' => $router->name, 'status' => $cached['ok'] ? $router->status : 'OFFLINE']);
        }

        $snap = $mikrotik->getLiveSnapshot($router);

        if (! ($snap['ok'] ?? false)) {
            $offline = ['ok' => false];
            // Back off for 30 seconds when router is unreachable so UI stays instant
            Cache::put('dwifi.router_stats', $offline, 30);

            return response()->json($offline + ['name' => $router->name, 'status' => 'OFFLINE']);
        }

        $now = microtime(true);
        $prev = Cache::get('dwifi.wan_prev');
        $rxRate = $txRate = 0;
        $rx = (int) ($snap['wan_rx'] ?? 0);
        $tx = (int) ($snap['wan_tx'] ?? 0);

        if ($prev && $now > $prev['t'] && $rx >= $prev['rx']) {
            $dt = max(0.5, $now - $prev['t']);
            $rxRate = (int) round((($rx - $prev['rx']) * 8) / $dt);
            $txRate = (int) round((($tx - $prev['tx']) * 8) / $dt);
        }
        Cache::put('dwifi.wan_prev', ['rx' => $rx, 'tx' => $tx, 't' => $now], 120);

        $data = [
            'ok' => true,
            'cpu_load' => $snap['cpu_load'],
            'free_memory_pct' => $snap['free_memory_pct'],
            'uptime' => $snap['uptime'],
            'version' => $snap['version'],
            'board' => $snap['board'],
            'wan_rx_bps' => $rxRate,
            'wan_tx_bps' => $txRate,
        ];
        Cache::put('dwifi.router_stats', $data, 8);

        return response()->json($data + ['name' => $router->name, 'status' => $router->status]);
    }

    /** Global command-palette search. */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        foreach (Voucher::where('username', 'like', "%{$q}%")->limit(5)->get() as $v) {
            $results[] = ['group' => 'Vouchers', 'icon' => 'ticket-perforated', 'title' => $v->username, 'sub' => $v->status, 'url' => route('admin.vouchers.index', ['q' => $v->username])];
        }
        foreach (Customer::where('full_name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('customer_no', 'like', "%{$q}%")->limit(5)->get() as $c) {
            $results[] = ['group' => 'Customers', 'icon' => 'person', 'title' => $c->full_name, 'sub' => $c->phone ?: $c->customer_no, 'url' => route('admin.customers.show', $c)];
        }
        foreach (Payment::where('order_no', 'like', "%{$q}%")->orWhere('customer_phone', 'like', "%{$q}%")->limit(5)->get() as $p) {
            $results[] = ['group' => 'Payments', 'icon' => 'credit-card', 'title' => $p->order_no, 'sub' => $p->status . ' · ' . $p->formattedAmount(), 'url' => route('admin.finance.payments', ['q' => $p->order_no])];
        }

        return response()->json(['results' => $results]);
    }
}
