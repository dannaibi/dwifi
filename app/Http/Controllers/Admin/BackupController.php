<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SyncNode;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(): View
    {
        $backups = DB::table('backup_logs')->orderByDesc('id')->limit(25)->get();

        return view('admin.operations.backups', compact('backups'));
    }

    public function create(): RedirectResponse
    {
        $nodeUuid = SyncNode::value('node_uuid') ?? (string) Str::uuid();
        $startedAt = now('UTC');
        $filename = 'backups/dwifi-snapshot-' . $startedAt->format('Ymd-His') . '.json';

        $snapshot = [
            'generated_at_utc' => $startedAt->toIso8601String(),
            'node_uuid' => $nodeUuid,
            'tables' => [
                'businesses' => DB::table('businesses')->get(),
                'locations' => DB::table('locations')->get(),
                'packages' => DB::table('packages')->get(),
                'package_profiles' => DB::table('package_profiles')->get(),
                'voucher_batches' => DB::table('voucher_batches')->get(),
                'payments' => DB::table('payments')->get(),
                'voucher_sales' => DB::table('voucher_sales')->get(),
                'expenses' => DB::table('expenses')->get(),
                'cash_registers' => DB::table('cash_registers')->get(),
                'customers' => DB::table('customers')->get(),
                'resellers' => DB::table('resellers')->get(),
            ],
        ];

        $content = json_encode($snapshot, JSON_PRETTY_PRINT);
        Storage::disk('local')->put($filename, $content);

        DB::table('backup_logs')->insert([
            'node_uuid' => $nodeUuid,
            'backup_type' => 'DATABASE_SNAPSHOT',
            'path' => $filename,
            'size_bytes' => strlen($content),
            'checksum' => hash('sha256', $content),
            'status' => 'COMPLETED',
            'started_at' => $startedAt,
            'completed_at' => now('UTC'),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        AuditLogger::log('backup.created', 'backup', null, null, ['path' => $filename, 'size_bytes' => strlen($content)]);

        return back()->with('success', "Snapshot backup created ({$filename}).");
    }

    public function download(int $id): StreamedResponse|RedirectResponse
    {
        $row = DB::table('backup_logs')->where('id', $id)->first();
        if (! $row || ! Storage::disk('local')->exists($row->path)) {
            return back()->with('warning', 'Backup file not found.');
        }

        AuditLogger::log('backup.downloaded', 'backup', $id);

        return Storage::disk('local')->download($row->path);
    }

    /** Capture a read-only JSON export of the live MikroTik router configuration. */
    public function routerExport(): RedirectResponse
    {
        $router = \App\Models\Router::with('credential')->first();
        if (! $router || ! $router->credential) {
            return back()->with('warning', 'No configured router with credentials found.');
        }

        $startedAt = now('UTC');
        $nodeUuid = SyncNode::value('node_uuid') ?? (string) Str::uuid();

        try {
            if (config('dwifi.router_driver', 'mock') === 'mock') {
                $export = ['mode' => 'mock', 'router' => $router->name, 'exported_at_utc' => $startedAt->toIso8601String()];
            } else {
                $c = new \App\Services\Mikrotik\RouterOsClient($router->management_host, (int) $router->api_port, (bool) $router->use_tls, 6);
                $c->connect($router->credential->username, (string) $router->credential->encrypted_secret);
                $export = [
                    'exported_at_utc' => $startedAt->toIso8601String(),
                    'router' => $router->name,
                    'identity' => $c->execute('/system/identity/print'),
                    'resource' => $c->execute('/system/resource/print'),
                    'addresses' => $c->execute('/ip/address/print'),
                    'dhcp_networks' => $c->execute('/ip/dhcp-server/network/print'),
                    'hotspots' => $c->execute('/ip/hotspot/print'),
                    'hotspot_profiles' => $c->execute('/ip/hotspot/profile/print'),
                    'user_profiles' => $c->execute('/ip/hotspot/user/profile/print'),
                    'walled_garden_ip' => $c->execute('/ip/hotspot/walled-garden/ip/print'),
                    'firewall_nat' => $c->execute('/ip/firewall/nat/print'),
                    'firewall_filter' => $c->execute('/ip/firewall/filter/print'),
                ];
                $c->close();
            }
        } catch (\Throwable $e) {
            return back()->with('warning', 'Router export failed: ' . $e->getMessage());
        }

        $filename = 'backups/router-export-' . $startedAt->format('Ymd-His') . '.json';
        $content = json_encode($export, JSON_PRETTY_PRINT);
        Storage::disk('local')->put($filename, $content);

        DB::table('backup_logs')->insert([
            'node_uuid' => $nodeUuid,
            'backup_type' => 'ROUTER_EXPORT',
            'path' => $filename,
            'size_bytes' => strlen($content),
            'checksum' => hash('sha256', $content),
            'status' => 'COMPLETED',
            'started_at' => $startedAt,
            'completed_at' => now('UTC'),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        AuditLogger::log('backup.router_export', 'router', $router->id, null, ['path' => $filename]);

        return back()->with('success', "Router configuration backup saved ({$filename}).");
    }
}
