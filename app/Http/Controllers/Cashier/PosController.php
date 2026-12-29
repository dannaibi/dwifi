<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Location;
use App\Models\ManualPayment;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\VoucherSale;
use App\Services\AuditLogger;
use App\Services\Vouchers\VoucherIssuer;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $locationId = $user->locationId() ?? Location::value('id');

        $openShift = CashRegister::where('staff_user_id', $user->id)
            ->where('status', 'OPEN')
            ->latest('opened_at')
            ->first();

        $packages = Package::with('profile')
            ->where('status', 'ACTIVE')
            ->where('available_cashier', true)
            ->orderBy('price_kobo')
            ->get();

        $recentSales = VoucherSale::with(['voucher', 'voucher.package', 'payment.method'])
            ->where('cashier_user_id', $user->id)
            ->latest('sold_at')
            ->limit(15)
            ->get();

        $shiftCashTotal = 0;
        if ($openShift) {
            $shiftCashTotal = (int) $openShift->movements()->sum('amount_kobo');
        }

        return view('cashier.pos', compact('openShift', 'packages', 'recentSales', 'shiftCashTotal', 'locationId'));
    }

    public function openShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening_float_naira' => ['required', 'numeric', 'min:0'],
        ]);

        $user = $request->user();
        $existing = CashRegister::where('staff_user_id', $user->id)->where('status', 'OPEN')->first();
        if ($existing) {
            return back()->with('warning', 'You already have an open shift.');
        }

        $floatKobo = Money::nairaToKobo($data['opening_float_naira']);
        $locationId = $user->locationId() ?? Location::value('id');

        DB::transaction(function () use ($user, $locationId, $floatKobo) {
            $shift = CashRegister::create([
                'location_id' => $locationId,
                'staff_user_id' => $user->id,
                'opened_at' => now('UTC'),
                'opening_balance_kobo' => $floatKobo,
                'status' => 'OPEN',
            ]);

            if ($floatKobo > 0) {
                CashMovement::create([
                    'cash_register_id' => $shift->id,
                    'movement_type' => 'OPENING_FLOAT',
                    'amount_kobo' => $floatKobo,
                    'notes' => 'Opening cash float',
                ]);
            }

            AuditLogger::log('shift.opened', 'cash_register', $shift->id, null, ['opening_balance_kobo' => $floatKobo]);
        });

        return back()->with('success', 'Cashier shift opened.');
    }

    public function sell(Request $request, VoucherIssuer $issuer): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'channel' => ['required', 'in:cash,pos'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $shift = CashRegister::where('staff_user_id', $user->id)->where('status', 'OPEN')->first();

        if (! $shift) {
            return back()->with('warning', 'Please open a cashier shift before recording sales.');
        }

        $package = Package::with('profile')->findOrFail($data['package_id']);
        $method = PaymentMethod::where('code', $data['channel'])->firstOrFail();

        $sale = DB::transaction(function () use ($package, $method, $data, $user, $shift, $issuer) {
            $voucher = $issuer->issueForSale($package, 'CASHIER', null, $user->id);

            $orderNo = 'POS-' . now('UTC')->format('Ymd') . '-' . strtoupper(Str::random(6));
            $receiptNo = 'RCP-' . now('UTC')->format('YmdHis') . '-' . strtoupper(Str::random(3));

            $payment = Payment::create([
                'location_id' => $package->location_id,
                'package_id' => $package->id,
                'order_no' => $orderNo,
                'amount_kobo' => $package->price_kobo,
                'currency' => $package->currency,
                'method_id' => $method->id,
                'status' => 'SUCCESS',
                'idempotency_key' => (string) Str::uuid(),
                'customer_phone' => $data['customer_phone'] ?? null,
                'fulfilled_voucher_id' => $voucher->id,
                'settled_at' => now('UTC'),
            ]);

            ManualPayment::create([
                'payment_id' => $payment->id,
                'received_by' => $user->id,
                'channel' => strtoupper($data['channel']),
                'receipt_number' => $receiptNo,
                'notes' => $data['notes'] ?? null,
                'received_at' => now('UTC'),
            ]);

            $sale = VoucherSale::create([
                'voucher_id' => $voucher->id,
                'location_id' => $package->location_id,
                'cashier_user_id' => $user->id,
                'sale_price_kobo' => $package->price_kobo,
                'payment_id' => $payment->id,
                'sold_at' => now('UTC'),
                'receipt_no' => $receiptNo,
            ]);

            if ($data['channel'] === 'cash') {
                CashMovement::create([
                    'cash_register_id' => $shift->id,
                    'movement_type' => 'SALE_IN',
                    'amount_kobo' => $package->price_kobo,
                    'reference_type' => 'voucher_sale',
                    'reference_id' => $sale->id,
                    'notes' => "Cash sale {$receiptNo}",
                ]);
            }

            AuditLogger::log('pos.sale', 'voucher_sale', $sale->id, null, [
                'receipt_no' => $receiptNo,
                'channel' => strtoupper($data['channel']),
                'amount_kobo' => $package->price_kobo,
                'voucher' => $voucher->username,
            ]);

            return $sale;
        });

        return redirect()->route('cashier.receipt', $sale)
            ->with('success', "Sale complete! Receipt {$sale->receipt_no} issued.");
    }

    public function receipt(VoucherSale $sale): View
    {
        $sale->load(['voucher.package.profile', 'payment.method', 'cashier', 'location']);

        return view('cashier.receipt', compact('sale'));
    }

    public function closeShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'counted_cash_naira' => ['required', 'numeric', 'min:0'],
        ]);

        $user = $request->user();
        $shift = CashRegister::where('staff_user_id', $user->id)->where('status', 'OPEN')->first();
        if (! $shift) {
            return back()->with('warning', 'No open shift to close.');
        }

        $expectedKobo = (int) $shift->movements()->sum('amount_kobo');
        $countedKobo = Money::nairaToKobo($data['counted_cash_naira']);
        $varianceKobo = $countedKobo - $expectedKobo;

        $shift->update([
            'closed_at' => now('UTC'),
            'expected_cash_kobo' => $expectedKobo,
            'closing_balance_kobo' => $countedKobo,
            'variance_kobo' => $varianceKobo,
            'status' => 'CLOSED',
        ]);

        AuditLogger::log('shift.closed', 'cash_register', $shift->id, null, [
            'expected_cash_kobo' => $expectedKobo,
            'closing_balance_kobo' => $countedKobo,
            'variance_kobo' => $varianceKobo,
        ]);

        return back()->with('success', sprintf(
            'Shift closed. Expected: %s, Counted: %s, Variance: %s.',
            Money::formatKobo($expectedKobo),
            Money::formatKobo($countedKobo),
            Money::formatKobo($varianceKobo),
        ));
    }
}
