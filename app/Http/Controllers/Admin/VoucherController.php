<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Reseller;
use App\Models\Voucher;
use App\Models\VoucherBatch;
use App\Services\AuditLogger;
use App\Services\Vouchers\VoucherIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function voidVoucher(Request $request, Voucher $voucher): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        $before = ['status' => $voucher->status];
        $voucher->update([
            'status' => 'VOIDED',
            'status_reason' => $data['reason'],
        ]);

        AuditLogger::log('voucher.voided', 'voucher', $voucher->id, $before, [
            'status' => 'VOIDED',
            'reason' => $data['reason'],
        ]);

        return back()->with('success', "Voucher {$voucher->username} voided.");
    }
}
