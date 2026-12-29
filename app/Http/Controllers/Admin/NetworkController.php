<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessPoint;
use App\Models\HotspotSession;
use App\Models\Location;
use App\Models\Router;
use App\Models\RouterCommand;
use App\Models\RouterEvent;
use App\Models\RouterProfile;
use App\Services\AuditLogger;
use App\Services\Mikrotik\MikrotikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NetworkController extends Controller
{
    public function routers(): View
    {
        $routers = Router::with(['location', 'profiles'])->withCount(['commands', 'events'])->get();
        $locations = Location::all();
        $events = RouterEvent::with('router')->latest('occurred_at')->limit(15)->get();

        return view('admin.network.routers', compact('routers', 'locations', 'events'));
    }

    public function testRouter(Router $router, MikrotikService $mikrotik): RedirectResponse
    {
        $result = $mikrotik->testConnection($router);
        AuditLogger::log('router.connection_test', 'router', $router->id, null, $result);

        return back()->with($result['ok'] ? 'success' : 'warning', $result['message']);
    }

    public function accessPoints(): View
    {
        $accessPoints = AccessPoint::with(['location', 'router'])->get();
        $locations = Location::all();
        $routers = Router::all();

        return view('admin.network.access-points', compact('accessPoints', 'locations', 'routers'));
    }

    public function storeAccessPoint(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'name' => ['required', 'string', 'max:80'],
            'vendor' => ['required', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:80'],
            'hardware_revision' => ['nullable', 'string', 'max:40'],
            'management_ip' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:32'],
            'mode' => ['required', 'in:AP_BRIDGE,CONTROLLER,REPEATER'],
            'physical_location' => ['nullable', 'string', 'max:160'],
        ]);

        $ap = AccessPoint::create($data + ['status' => 'PLANNED']);
        AuditLogger::log('access_point.created', 'access_point', $ap->id, null, $ap->toArray());

        return back()->with('success', "Access point {$ap->name} added to inventory.");
    }

    public function commands(): View
    {
        $commands = RouterCommand::with(['router', 'requester'])->latest('queued_at')->paginate(25);
        $profiles = RouterProfile::with('router')->get();

        return view('admin.network.commands', compact('commands', 'profiles'));
    }

    public function runCommand(RouterCommand $command, MikrotikService $mikrotik): RedirectResponse
    {
        $ok = $mikrotik->executeQueuedCommand($command);

        return back()->with(
            $ok ? 'success' : 'warning',
            $ok ? "Command {$command->command_uuid} executed." : "Command failed: {$command->fresh()->last_error}"
        );
    }

    public function retryAllCommands(MikrotikService $mikrotik): RedirectResponse
    {
        $ok = 0;
        $failed = 0;
        // FAILED commands are reset so they can be retried manually
        RouterCommand::where('status', 'FAILED')->update(['status' => 'RETRY_WAIT', 'attempts' => 0]);

        foreach (RouterCommand::whereIn('status', ['QUEUED', 'RETRY_WAIT'])->get() as $cmd) {
            $success = $mikrotik->executeQueuedCommand($cmd);
            $vid = ($cmd->payload_encrypted ?? [])['voucher_id'] ?? null;
            if ($vid) {
                \App\Models\Voucher::whereKey($vid)->update(['router_provision_status' => $success ? 'PROVISIONED' : 'FAILED']);
            }
            $success ? $ok++ : $failed++;
        }
        AuditLogger::log('router_commands.retry_all', 'router_command', null, null, ['ok' => $ok, 'failed' => $failed]);

        return back()->with($failed ? 'warning' : 'success', "Retried queue: {$ok} succeeded, {$failed} still failing.");
    }

    /** Compare DB vouchers against users that exist on the MikroTik. */
    public function reconcile(MikrotikService $mikrotik): View
    {
        $router = Router::with('credential')->first();
        $error = null;
        $routerUsers = [];

        try {
            $routerUsers = $router ? $mikrotik->listHotspotUsers($router) : [];
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $liveStatuses = ['AVAILABLE', 'SOLD', 'ACTIVE'];
        $dbVouchers = \App\Models\Voucher::with('package')->whereIn('status', $liveStatuses)->get();

        $missing = $dbVouchers->filter(fn ($v) => ! isset($routerUsers[$v->username]));
        $dbNames = \App\Models\Voucher::pluck('username')->flip();
        // Orphans: router users created by D.WIFI (DW- prefix) with no matching DB voucher
        $orphans = collect($routerUsers)->filter(fn ($row, $name) => str_starts_with($name, 'DW-') && ! isset($dbNames[$name]));
        // Expired in DB but still enabled on router
        $stale = \App\Models\Voucher::whereIn('status', ['EXPIRED', 'VOIDED', 'DISABLED'])->get()
            ->filter(fn ($v) => isset($routerUsers[$v->username]) && ($routerUsers[$v->username]['disabled'] ?? 'false') !== 'true');

        return view('admin.network.reconcile', [
            'router' => $router,
            'error' => $error,
            'routerUserCount' => count($routerUsers),
            'missing' => $missing,
            'orphans' => $orphans,
            'stale' => $stale,
        ]);
    }

    public function reconcileFix(Request $request, MikrotikService $mikrotik, \App\Services\Vouchers\VoucherIssuer $issuer): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', 'in:push_missing,remove_orphans,disable_stale']])['action'];
        $router = Router::with('credential')->firstOrFail();
        $routerUsers = $mikrotik->listHotspotUsers($router);
        $count = 0;

        if ($action === 'push_missing') {
            foreach (\App\Models\Voucher::with('package.profile')->whereIn('status', ['AVAILABLE', 'SOLD', 'ACTIVE'])->get() as $v) {
                if (isset($routerUsers[$v->username]) || ! $v->package) {
                    continue;
                }
                $res = $mikrotik->provisionHotspotUser($router, $v->username, $v->revealSecret(), $v->package->profile?->router_profile_name ?? 'default', $v->package->data_limit_bytes, $issuer->uptimeSeconds($v->package));
                if ($res['ok']) {
                    $v->update(['router_provision_status' => 'PROVISIONED']);
                    $count++;
                }
            }
        } elseif ($action === 'remove_orphans') {
            $dbNames = \App\Models\Voucher::pluck('username')->flip();
            foreach ($routerUsers as $name => $row) {
                if (str_starts_with($name, 'DW-') && ! isset($dbNames[$name])) {
                    $count += $mikrotik->removeHotspotUser($router, $name)['ok'] ? 1 : 0;
                }
            }
        } else {
            foreach (\App\Models\Voucher::whereIn('status', ['EXPIRED', 'VOIDED', 'DISABLED'])->get() as $v) {
                if (isset($routerUsers[$v->username]) && ($routerUsers[$v->username]['disabled'] ?? 'false') !== 'true') {
                    $mikrotik->disableHotspotUser($router, $v->username);
                    $mikrotik->disconnectSession($router, $v->username);
                    $count++;
                }
            }
        }

        AuditLogger::log('router.reconcile', 'router', $router->id, null, ['action' => $action, 'affected' => $count]);

        return redirect()->route('admin.network.reconcile')->with('success', "Reconcile action '{$action}' affected {$count} user(s).");
    }

    public function sessions(): View
    {
        $sessions = HotspotSession::with(['router', 'subscription.package'])
            ->orderByRaw("CASE WHEN session_state = 'ACTIVE' THEN 0 ELSE 1 END")
            ->latest('started_at')
            ->paginate(25);

        return view('admin.network.sessions', compact('sessions'));
    }

    public function syncSessions(): RedirectResponse
    {
        \Illuminate\Support\Facades\Artisan::call('dwifi:sync-sessions');
        $output = trim(\Illuminate\Support\Facades\Artisan::output());

        return back()->with('success', $output ?: 'Active sessions synced from MikroTik.');
    }

    public function kickSession(HotspotSession $session, MikrotikService $mikrotik): RedirectResponse
    {
        $router = $session->router;
        if ($router) {
            $res = $mikrotik->disconnectSession($router, $session->username);
            $session->update([
                'session_state' => 'DISCONNECTED',
                'ended_at' => now('UTC'),
            ]);
            AuditLogger::log('session.kicked', 'hotspot_session', $session->id, null, ['username' => $session->username]);

            return back()->with($res['ok'] ? 'success' : 'warning', $res['message']);
        }

        return back()->with('warning', 'No router linked to this session.');
    }
}
