<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\CashRegister;
use App\Models\Expense;
use App\Models\Location;
use App\Models\Payment;
use App\Models\VoucherSale;
use App\Services\AuditLogger;
use App\Services\Sync\SyncCoordinator;
use App\Services\Vouchers\VoucherIssuer;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function payments(Request $request): View
    {
        $query = Payment::with(['package', 'method', 'fulfilledVoucher'])->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('order_no', 'like', "%{$q}%")->orWhere('customer_phone', 'like', "%{$q}%"));
        }
        $payments = $query->paginate(25)->withQueryString();

        return view('admin.finance.payments', compact('payments'));
    }

    public function bankTransfers(): View
    {
        $transfers = BankTransfer::with(['payment.package', 'claimer', 'verifier'])
            ->latest('claimed_at')
            ->paginate(25);

        return view('admin.finance.bank-transfers', compact('transfers'));
    }

    public function verifyTransfer(
        Request $request,
        BankTransfer $transfer,
        VoucherIssuer $issuer,
        SyncCoordinator $sync,
    ): RedirectResponse {
        if ($transfer->status === 'VERIFIED') {
            return back()->with('warning', 'This transfer is already verified.');
        }

        $user = $request->user();

        // Maker-checker control for high-value transfers (Manual Section 12.3)
        if ($transfer->claimed_by !== null
            && $transfer->claimed_by === $user->id
            && $transfer->payment->amount_kobo >= config('dwifi.high_value_transfer_kobo', 5000000)) {
            return back()->with('warning', 'Maker-checker policy: high-value transfer cannot be verified by the same staff member who claimed it.');
        }

        DB::transaction(function () use ($transfer, $user, $issuer, $sync) {
            $payment = $transfer->payment()->lockForUpdate()->firstOrFail();

            if ($payment->status === 'SUCCESS' && $payment->fulfilled_voucher_id !== null) {
                return;
            }

            $package = $payment->package;
            $voucher = $issuer->issueForSale($package, 'BANK_TRANSFER', $payment->customer_id, $user->id);

            $payment->update([
                'status' => 'SUCCESS',
                'fulfilled_voucher_id' => $voucher->id,
                'settled_at' => now('UTC'),
            ]);

            $transfer->update([
                'status' => 'VERIFIED',
                'verified_by' => $user->id,
                'verified_at' => now('UTC'),
            ]);

            VoucherSale::create([
                'voucher_id' => $voucher->id,
                'location_id' => $payment->location_id,
                'cashier_user_id' => $user->id,
                'sale_price_kobo' => $payment->amount_kobo,
                'payment_id' => $payment->id,
                'sold_at' => now('UTC'),
                'receipt_no' => 'BNK-' . now('UTC')->format('Ymd') . '-' . strtoupper(Str::random(6)),
            ]);

            $sync->recordEvent('bank_transfer', $transfer->id, 'TRANSFER_VERIFIED', [
                'payment_id' => $payment->id,
                'order_no' => $payment->order_no,
                'amount_kobo' => $payment->amount_kobo,
                'voucher_id' => $voucher->id,
            ], $payment->location_id);

            AuditLogger::log('bank_transfer.verified', 'bank_transfer', $transfer->id, null, [
                'payment_id' => $payment->id,
                'voucher' => $voucher->username,
            ]);
        });

        return back()->with('success', "Bank transfer {$transfer->transfer_reference} verified and voucher issued.");
    }

    public function rejectTransfer(Request $request, BankTransfer $transfer): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);

        $transfer->update([
            'status' => 'REJECTED',
            'rejection_reason' => $data['rejection_reason'],
            'reviewed_by' => $request->user()->id,
        ]);

        $transfer->payment()->update(['status' => 'FAILED']);
        AuditLogger::log('bank_transfer.rejected', 'bank_transfer', $transfer->id, null, $data);

        return back()->with('success', "Bank transfer {$transfer->transfer_reference} rejected.");
    }

    public function expenses(): View
    {
        $expenses = Expense::with(['location', 'payer'])->latest('incurred_at')->paginate(25);
        $locations = Location::all();
        $totalExpensesKobo = (int) Expense::sum('amount_kobo');

        return view('admin.finance.expenses', compact('expenses', 'locations', 'totalExpensesKobo'));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'category' => ['required', 'string', 'max:60'],
            'amount_naira' => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:400'],
        ]);

        $expense = Expense::create([
            'location_id' => $data['location_id'],
            'category' => $data['category'],
            'amount_kobo' => Money::nairaToKobo($data['amount_naira']),
            'description' => $data['description'],
            'paid_by' => $request->user()->id,
            'incurred_at' => now('UTC'),
        ]);

        AuditLogger::log('expense.created', 'expense', $expense->id, null, $expense->toArray());

        return back()->with('success', 'Expense recorded.');
    }

    public function cashRegisters(): View
    {
        $registers = CashRegister::with(['staff', 'location'])->latest('opened_at')->paginate(20);

        return view('admin.finance.cash-registers', compact('registers'));
    }
}
