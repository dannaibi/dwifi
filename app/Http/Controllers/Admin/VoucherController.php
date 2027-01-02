<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reseller;
use App\Models\Router;
use App\Models\RouterCommand;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use App\Models\VoucherSale;
use App\Services\AuditLogger;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Vouchers\VoucherIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function batches(): View
    {
        $batches = VoucherBatch::with(['package', 'reseller', 'creator'])
            ->withCount([
                'vouchers',
                'vouchers as available_count' => fn ($q) => $q->where('status', 'AVAILABLE'),
                'vouchers as sold_count' => fn ($q) => $q->whereIn('status', ['SOLD', 'ACTIVE', 'EXPIRED', 'EXHAUSTED']),
            ])
            ->latest()
            ->paginate(15);

        $packages = Package::where('status', 'ACTIVE')->orderBy('price_kobo')->get();
        $resellers = Reseller::where('status', 'ACTIVE')->get();

        return view('admin.vouchers.batches', compact('batches', 'packages', 'resellers'));
    }

    public function generateBatch(Request $request, VoucherIssuer $issuer): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'prefix' => ['nullable', 'string', 'max:10', 'alpha_num'],
            'reseller_id' => ['nullable', 'exists:resellers,id'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $package = Package::with('profile')->findOrFail($data['package_id']);

        $batch = $issuer->generateBatch(
            package: $package,
            quantity: (int) $data['quantity'],
            prefix: $data['prefix'] ?? 'DW',
            expiresAt: ! empty($data['expires_at']) ? new \DateTimeImmutable($data['expires_at']) : null,
            resellerId: ! empty($data['reseller_id']) ? (int) $data['reseller_id'] : null,
            createdBy: $request->user()->id,
            queueProvisioning: $request->boolean('queue_provisioning', true),
        );

        return redirect()->route('admin.vouchers.batch.show', $batch)
            ->with('success', "Generated {$batch->quantity} unique vouchers in batch {$batch->batch_code}.");
    }

    public function showBatch(VoucherBatch $batch): View
    {
        $batch->load(['package.profile', 'reseller', 'creator']);
        $vouchers = $batch->vouchers()->orderBy('id')->paginate(50);

        return view('admin.vouchers.batch-show', compact('batch', 'vouchers'));
    }

    public function printBatch(Request $request, VoucherBatch $batch): View
    {
        $format = in_array($request->query('format'), ['58mm', '80mm', 'a4'], true)
            ? $request->query('format')
            : '80mm';

        $batch->load(['package.profile', 'vouchers']);

        AuditLogger::log('voucher_batch.printed', 'voucher_batch', $batch->id, null, [
            'format' => $format,
            'count' => $batch->vouchers->count(),
        ]);

        return view('admin.vouchers.print', compact('batch', 'format'));
    }

    public function index(Request $request): View
    {
        $query = Voucher::with(['package', 'batch'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where('username', 'like', "%{$search}%");
        }

        $vouchers = $query->paginate(30)->withQueryString();
        $packages = Package::where('status', 'ACTIVE')->orderBy('price_kobo')->get();
        $totalVouchers = Voucher::count();

        return view('admin.vouchers.index', compact('vouchers', 'packages', 'totalVouchers'));
    }

    public function generateFree(Request $request, VoucherIssuer $issuer, MikrotikService $mikrotik): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'prefix' => ['nullable', 'string', 'max:10', 'alpha_num'],
            'note' => ['nullable', 'string', 'max:120'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $package = Package::with('profile')->findOrFail($data['package_id']);
        $qty = (int) $data['quantity'];
        $provisionImmediately = $qty <= 5;

        $batch = $issuer->generateBatch(
            package: $package,
            quantity: $qty,
            prefix: $data['prefix'] ?: 'FREE',
            expiresAt: ! empty($data['expires_at']) ? new \DateTimeImmutable($data['expires_at']) : null,
            resellerId: null,
            createdBy: $request->user()->id,
            queueProvisioning: ! $provisionImmediately,
            isFree: true,
            note: $data['note'] ?? null,
        );

        $freePins = [];
        if ($provisionImmediately) {
            $router = Router::where('location_id', $package->location_id)->first();
            $profileName = $package->profile?->router_profile_name ?? 'default';
            $uptimeSeconds = $issuer->uptimeSeconds($package);

            foreach ($batch->vouchers()->orderBy('id')->get() as $v) {
                $freePins[] = $v->username;
                if ($router) {
                    $res = $mikrotik->provisionHotspotUser(
                        $router,
                        $v->username,
                        $v->revealSecret(),
                        $profileName,
                        $package->data_limit_bytes,
                        $uptimeSeconds,
                    );
                    if ($res['ok']) {
                        $v->update(['router_provision_status' => 'PROVISIONED']);
                    }
                }
            }
        } else {
            $freePins = $batch->vouchers()->orderBy('id')->limit(5)->pluck('username')->all();
        }

        AuditLogger::log('voucher_batch.free_issued', 'voucher_batch', $batch->id, null, [
            'batch_code' => $batch->batch_code,
            'package_id' => $package->id,
            'quantity' => $qty,
            'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('admin.vouchers.batch.show', $batch)
            ->with('success', "Issued {$qty} FREE voucher(s) for {$package->name} (Batch {$batch->batch_code}).")
            ->with('free_pins', $freePins);
    }

    public function destroyBatch(VoucherBatch $batch, MikrotikService $mikrotik): RedirectResponse
    {
        $voucherIds = $batch->vouchers()->pluck('id')->all();
        $usernames = $batch->vouchers()->pluck('username')->all();
        $batchCode = $batch->batch_code;
        $count = count($voucherIds);

        DB::transaction(function () use ($batch, $voucherIds) {
            if (! empty($voucherIds)) {
                Payment::whereIn('fulfilled_voucher_id', $voucherIds)->update(['fulfilled_voucher_id' => null]);
                VoucherSale::whereIn('voucher_id', $voucherIds)->delete();
                Subscription::whereIn('voucher_id', $voucherIds)
                    ->whereIn('status', ['ACTIVE', 'PENDING'])
                    ->update(['status' => 'EXPIRED', 'voucher_id' => null]);
                Subscription::whereIn('voucher_id', $voucherIds)->update(['voucher_id' => null]);
                Voucher::whereIn('id', $voucherIds)->delete();
            }
            $batch->delete();
        });

        foreach (Router::with('credential')->get() as $router) {
            $mikrotik->purgeHotspotUsers($router, $usernames);
        }

        AuditLogger::log('voucher_batch.deleted', 'voucher_batch', $batch->id, ['batch_code' => $batchCode, 'vouchers_deleted' => $count]);

        return redirect()->route('admin.vouchers.batches')
            ->with('success', "Deleted batch {$batchCode} ({$count} voucher(s) removed from database and router).");
    }

    public function purgeAll(MikrotikService $mikrotik): RedirectResponse
    {
        $usernames = Voucher::pluck('username')->all();
        $voucherCount = count($usernames);
        $batchCount = VoucherBatch::count();

        if ($voucherCount === 0 && $batchCount === 0) {
            return back()->with('warning', 'There are no vouchers to delete.');
        }

        DB::transaction(function () {
            Payment::whereNotNull('fulfilled_voucher_id')->update(['fulfilled_voucher_id' => null]);
            VoucherSale::query()->delete();
            Subscription::whereNotNull('voucher_id')
                ->whereIn('status', ['ACTIVE', 'PENDING'])
                ->update(['status' => 'EXPIRED', 'voucher_id' => null]);
            Subscription::whereNotNull('voucher_id')->update(['voucher_id' => null]);
            RouterCommand::where('command_type', 'PROVISION_USER')
                ->whereIn('status', ['QUEUED', 'RETRY_WAIT'])
                ->update(['status' => 'FAILED', 'last_error' => 'Cancelled by Delete All Vouchers']);
            Voucher::query()->delete();
            VoucherBatch::query()->delete();
        });

        $routerRemoved = 0;
        foreach (Router::with('credential')->get() as $router) {
            $res = $mikrotik->purgeHotspotUsers($router, $usernames);
            $routerRemoved += (int) ($res['removed_users'] ?? 0);
        }

        AuditLogger::log('vouchers.purged_all', 'voucher', null, null, [
            'vouchers_deleted' => $voucherCount,
            'batches_deleted' => $batchCount,
            'router_users_removed' => $routerRemoved,
        ]);

        return redirect()->route('admin.vouchers.batches')
            ->with('success', "Deleted all {$voucherCount} voucher(s) and {$batchCount} batch(es) ({$routerRemoved} user(s) also cleaned from router).");
    }

    public function voidVoucher(Request $request, Voucher $voucher, MikrotikService $mikrotik): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        $before = ['status' => $voucher->status];
        $voucher->update([
            'status' => 'VOIDED',
            'status_reason' => $data['reason'],
        ]);

        $router = Router::where('location_id', $voucher->package?->location_id)->first();
        if ($router) {
            $mikrotik->disableHotspotUser($router, $voucher->username);
            $mikrotik->disconnectSession($router, $voucher->username);
        }

        AuditLogger::log('voucher.voided', 'voucher', $voucher->id, $before, [
            'status' => 'VOIDED',
            'reason' => $data['reason'],
        ]);

        return back()->with('success', "Voucher {$voucher->username} voided and disconnected from router.");
    }
}
