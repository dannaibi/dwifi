<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use App\Models\PackageProfile;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::with(['location', 'profile'])
            ->withCount(['vouchers as available_vouchers_count' => fn ($q) => $q->where('status', 'AVAILABLE')])
            ->orderBy('price_kobo')
            ->get();

        $locations = Location::all();

        return view('admin.packages.index', compact('packages', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_naira' => ['required', 'numeric', 'min:0'],
            'validity_type' => ['required', 'in:MINUTES,HOURS,DAYS'],
            'validity_value' => ['required', 'integer', 'min:1'],
            'validity_start_mode' => ['required', 'in:FIRST_LOGIN,PURCHASE,FIXED_DATE'],
            'data_limit_mb' => ['nullable', 'integer', 'min:1'],
            'device_limit' => ['required', 'integer', 'min:1', 'max:20'],
            'download_kbps' => ['required', 'integer', 'min:128'],
            'upload_kbps' => ['required', 'integer', 'min:128'],
            'router_profile_name' => ['required', 'string', 'max:80'],
            'available_online' => ['nullable', 'boolean'],
            'available_cashier' => ['nullable', 'boolean'],
        ]);

        $pkg = DB::transaction(function () use ($data, $request) {
            $pkg = Package::create([
                'location_id' => $data['location_id'],
                'code' => strtoupper(trim($data['code'])),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price_kobo' => Money::nairaToKobo($data['price_naira']),
                'currency' => config('dwifi.currency', 'NGN'),
                'validity_type' => $data['validity_type'],
                'validity_value' => $data['validity_value'],
                'validity_start_mode' => $data['validity_start_mode'],
                'time_model' => 'CONTINUOUS',
                'data_limit_bytes' => ! empty($data['data_limit_mb']) ? ((int) $data['data_limit_mb'] * 1024 * 1024) : null,
                'device_limit' => $data['device_limit'],
                'expiry_behaviour' => 'DISCONNECT',
                'available_online' => $request->boolean('available_online', true),
                'available_cashier' => $request->boolean('available_cashier', true),
                'status' => 'ACTIVE',
            ]);

            PackageProfile::create([
                'package_id' => $pkg->id,
                'download_kbps' => $data['download_kbps'],
                'upload_kbps' => $data['upload_kbps'],
                'router_profile_name' => $data['router_profile_name'],
            ]);

            AuditLogger::log('package.created', 'package', $pkg->id, null, $pkg->toArray());

            return $pkg;
        });

        return back()->with('success', "Package {$pkg->name} created ({$pkg->formattedPrice()}).");
    }

    public function toggleStatus(Package $package): RedirectResponse
    {
        $newStatus = $package->status === 'ACTIVE' ? 'ARCHIVED' : 'ACTIVE';
        $package->update(['status' => $newStatus, 'version' => $package->version + 1]);
        AuditLogger::log('package.status_changed', 'package', $package->id, null, ['status' => $newStatus]);

        return back()->with('success', "Package {$package->name} marked as {$newStatus}.");
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price_naira' => ['required', 'numeric', 'min:0'],
            'validity_type' => ['required', 'in:MINUTES,HOURS,DAYS'],
            'validity_value' => ['required', 'integer', 'min:1'],
            'device_limit' => ['required', 'integer', 'min:1', 'max:20'],
            'download_kbps' => ['required', 'integer', 'min:128'],
            'upload_kbps' => ['required', 'integer', 'min:128'],
            'router_profile_name' => ['required', 'string', 'max:80'],
        ]);

        DB::transaction(function () use ($package, $data) {
            $package->update([
                'name' => $data['name'],
                'price_kobo' => Money::nairaToKobo($data['price_naira']),
                'validity_type' => $data['validity_type'],
                'validity_value' => $data['validity_value'],
                'device_limit' => $data['device_limit'],
                'version' => $package->version + 1,
            ]);

            $package->profile()->updateOrCreate(
                ['package_id' => $package->id],
                [
                    'download_kbps' => $data['download_kbps'],
                    'upload_kbps' => $data['upload_kbps'],
                    'router_profile_name' => $data['router_profile_name'],
                ],
            );

            AuditLogger::log('package.updated', 'package', $package->id, null, $data);
        });

        return back()->with('success', "Package {$package->name} updated.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        $hasPayments = \App\Models\Payment::where('package_id', $package->id)->exists();
        $hasSubscriptions = \App\Models\Subscription::where('package_id', $package->id)->exists();
        $hasUsedVouchers = \App\Models\Voucher::where('package_id', $package->id)
            ->whereIn('status', ['SOLD', 'REDEEMED', 'ACTIVE', 'EXPIRED', 'EXHAUSTED'])
            ->exists();

        if ($hasPayments || $hasSubscriptions || $hasUsedVouchers) {
            return back()->with('warning', "Cannot delete '{$package->name}' because it has existing sales, payments, or subscriptions. Archive it instead to preserve accounting history.");
        }

        $name = $package->name;
        DB::transaction(function () use ($package) {
            \App\Models\Voucher::where('package_id', $package->id)->delete();
            \App\Models\VoucherBatch::where('package_id', $package->id)->delete();
            $package->profile()?->delete();
            $package->delete();
            AuditLogger::log('package.deleted', 'package', $package->id, ['name' => $package->name, 'code' => $package->code]);
        });

        return back()->with('success', "Package '{$name}' deleted.");
    }

    public function syncProfiles(\App\Services\Mikrotik\MikrotikService $mikrotik): RedirectResponse
    {
        $routers = \App\Models\Router::with('credential')->get();
        $packages = Package::with('profile')->where('status', 'ACTIVE')->get();
        $synced = 0;

        foreach ($routers as $router) {
            foreach ($packages as $pkg) {
                if (! $pkg->profile) {
                    continue;
                }
                $up = max(1, (int) round($pkg->profile->upload_kbps / 1000));
                $down = max(1, (int) round($pkg->profile->download_kbps / 1000));
                $res = $mikrotik->syncUserProfile($router, $pkg->profile->router_profile_name, "{$up}M/{$down}M", $pkg->device_limit);
                if ($res['ok']) {
                    $synced++;
                }
            }
        }

        return back()->with('success', "Synced {$synced} RouterOS profile(s) from active packages.");
    }
}
