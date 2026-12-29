<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Reseller;
use App\Models\SyncEvent;
use App\Models\SyncNode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function customers(Request $request): View
    {
        $query = Customer::with('location')->latest();
        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('full_name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('customer_no', 'like', "%{$q}%"));
        }
        $customers = $query->paginate(25)->withQueryString();
        $locations = Location::all();

        return view('admin.operations.customers', compact('customers', 'locations'));
    }

    public function showCustomer(Customer $customer): View
    {
        $customer->load(['subscriptions.package', 'subscriptions.voucher', 'payments.package', 'payments.method']);
        $sessions = \App\Models\HotspotSession::where('customer_id', $customer->id)->latest('started_at')->limit(15)->get();
        $totalSpentKobo = (int) $customer->payments->where('status', 'SUCCESS')->sum('amount_kobo');

        return view('admin.operations.customer-show', compact('customer', 'sessions', 'totalSpentKobo'));
    }

    public function updateCustomerNotes(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:1000'], 'status' => ['required', 'in:ACTIVE,SUSPENDED']]);
        $customer->update($data);
        \App\Services\AuditLogger::log('customer.updated', 'customer', $customer->id, null, $data);

        return back()->with('success', 'Customer updated.');
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = Customer::create($data + [
            'customer_no' => 'CUS-' . now('UTC')->format('Ymd') . '-' . strtoupper(Str::random(4)),
            'status' => 'ACTIVE',
        ]);

        return back()->with('success', "Customer {$customer->full_name} created.");
    }

    public function resellers(): View
    {
        $resellers = Reseller::with(['location', 'wallet'])->withCount('voucherBatches')->get();

        return view('admin.operations.resellers', compact('resellers'));
    }

    public function reports(): View
    {
        $totalRevenueKobo = (int) Payment::where('status', 'SUCCESS')->sum('amount_kobo');
        $totalExpenseKobo = (int) Expense::sum('amount_kobo');
        $netPositionKobo = $totalRevenueKobo - $totalExpenseKobo;

        $byChannel = Payment::query()
            ->join('payment_methods', 'payments.method_id', '=', 'payment_methods.id')
            ->where('payments.status', 'SUCCESS')
            ->select('payment_methods.name', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(payments.amount_kobo) as total_kobo'))
            ->groupBy('payment_methods.id', 'payment_methods.name')
            ->get();

        $byPackage = Payment::query()
            ->join('packages', 'payments.package_id', '=', 'packages.id')
            ->where('payments.status', 'SUCCESS')
            ->select('packages.name', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(payments.amount_kobo) as total_kobo'))
            ->groupBy('packages.id', 'packages.name')
            ->orderByDesc('total_kobo')
            ->get();

        return view('admin.operations.reports', compact('totalRevenueKobo', 'totalExpenseKobo', 'netPositionKobo', 'byChannel', 'byPackage'));
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::with('actor')->latest('created_at')->paginate(30);

        return view('admin.operations.audit-logs', compact('logs'));
    }

    public function sync(): View
    {
        $nodes = SyncNode::with('location')->get();
        $events = SyncEvent::latest('id')->paginate(30);

        return view('admin.operations.sync', compact('nodes', 'events'));
    }
}
