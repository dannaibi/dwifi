<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use App\Services\Payments\PaystackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CaptivePortalController extends Controller
{
    public function index(Request $request): View
    {
        $packages = Package::with('profile')
            ->where('status', 'ACTIVE')
            ->where('available_online', true)
            ->where('price_kobo', '>', 0)
            ->orderBy('price_kobo')
            ->get();

        // Capture standard MikroTik Hotspot variables when redirected from hAP ax3
        $mikrotik = [
            'mac' => $request->query('mac', ''),
            'ip' => $request->query('ip', ''),
            'link_login' => $request->query('link-login', $request->query('link_login', '')),
            'link_orig' => $request->query('link-orig', $request->query('link_orig', '')),
        ];

        return view('portal.index', compact('packages', 'mikrotik'));
    }

    public function loginVoucher(Request $request): RedirectResponse|View
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:40'],
            'password' => ['nullable', 'string', 'max:40'],
            'link_login' => ['nullable', 'string', 'max:300'],
            'link_orig' => ['nullable', 'string', 'max:300'],
        ]);

        $username = strtoupper(trim($data['username']));
        $submittedPassword = isset($data['password']) && trim((string) $data['password']) !== ''
            ? strtoupper(trim((string) $data['password']))
            : $username;

        $voucher = Voucher::with(['package.profile', 'subscription'])
            ->where('username', $username)
            ->first();

        if (! $voucher || ! $voucher->verifySecret($submittedPassword)) {
            return back()->withErrors(['voucher' => 'Invalid Voucher PIN. Please check and try again.'])->withInput();
        }

        if (in_array($voucher->status, ['DISABLED', 'VOIDED', 'EXPIRED', 'EXHAUSTED'], true)) {
            return back()->withErrors(['voucher' => "This voucher cannot be used (status: {$voucher->status})."]);
        }

        $nowUtc = now('UTC');
        $existingExpiry = $voucher->subscription?->expires_at ?? $voucher->expires_at;
        if ($existingExpiry && $existingExpiry->lte($nowUtc)) {
            $voucher->update(['status' => 'EXPIRED']);
            $voucher->subscription?->update(['status' => 'EXPIRED']);

            return back()->withErrors(['voucher' => 'This voucher has expired. Please enter a new Voucher PIN.']);
        }

        $password = $voucher->revealSecret();

        // First successful login activates validity window if configured as FIRST_LOGIN
        $expiresAt = match ($voucher->package->validity_type) {
            'MINUTES' => $nowUtc->copy()->addMinutes($voucher->package->validity_value),
            'DAYS' => $nowUtc->copy()->addDays($voucher->package->validity_value),
            default => $nowUtc->copy()->addHours($voucher->package->validity_value),
        };

        $subscription = $voucher->subscription;
        if ($subscription && $subscription->starts_at === null) {
            $subscription->update([
                'starts_at' => $nowUtc,
                'expires_at' => $expiresAt,
                'status' => 'ACTIVE',
            ]);
        }

        if (in_array($voucher->status, ['AVAILABLE', 'SOLD'], true)) {
            $voucher->update([
                'status' => 'ACTIVE',
                'redeemed_at' => $voucher->redeemed_at ?? $nowUtc,
                'expires_at' => $voucher->expires_at ?? $expiresAt,
            ]);
        }

        $effectiveExpiry = $voucher->fresh()->subscription?->expires_at ?? $voucher->fresh()->expires_at ?? $expiresAt;

        session(['portal_voucher_id' => $voucher->id]);

        // Ensure the voucher exists on the MikroTik BEFORE handing off credentials
        if (! empty($data['link_login']) && filter_var($data['link_login'], FILTER_VALIDATE_URL)) {
            if ($voucher->router_provision_status !== 'PROVISIONED') {
                $router = \App\Models\Router::where('location_id', $voucher->package->location_id)->first();
                if ($router) {
                    $mikrotik = app(\App\Services\Mikrotik\MikrotikService::class);
                    $uptimeSeconds = match ($voucher->package->validity_type) {
                        'MINUTES' => $voucher->package->validity_value * 60,
                        'DAYS' => $voucher->package->validity_value * 86400,
                        default => $voucher->package->validity_value * 3600,
                    };
                    $res = $mikrotik->provisionHotspotUser(
                        $router,
                        $voucher->username,
                        $password,
                        $voucher->package->profile?->router_profile_name ?? 'default',
                        $voucher->package->data_limit_bytes,
                        $uptimeSeconds,
                    );
                    if ($res['ok']) {
                        $voucher->update(['router_provision_status' => 'PROVISIONED']);
                    }
                }
            }

            return view('portal.mikrotik-handoff', [
                'linkLogin' => $data['link_login'],
                'linkOrig' => $data['link_orig'] ?? '',
                'username' => $voucher->username,
                'password' => $password,
                'packageName' => $voucher->package?->name ?? 'D.WIFI',
                'expiresAtIso' => $effectiveExpiry?->toIso8601String(),
            ]);
        }

        return redirect()->route('portal.status');
    }

    public function status(): View|RedirectResponse
    {
        $voucherId = session('portal_voucher_id');
        $voucher = $voucherId ? Voucher::with(['package.profile', 'subscription'])->find($voucherId) : null;

        if (! $voucher) {
            return redirect()->route('portal.index');
        }

        return view('portal.status', compact('voucher'));
    }

    public function checkout(Request $request, Package $package, PaystackService $paystack): RedirectResponse|View
    {
        abort_unless($package->status === 'ACTIVE' && $package->available_online, 404);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'method' => ['required', 'in:paystack,bank_transfer'],
        ]);

        $method = PaymentMethod::where('code', $data['method'])->firstOrFail();
        $orderNo = 'DWF-' . now('UTC')->format('Ymd') . '-' . strtoupper(Str::random(6));

        $payment = Payment::create([
            'location_id' => $package->location_id,
            'package_id' => $package->id,
            'order_no' => $orderNo,
            'amount_kobo' => $package->price_kobo,
            'currency' => $package->currency,
            'method_id' => $method->id,
            'status' => 'PENDING',
            'idempotency_key' => (string) Str::uuid(),
            'customer_phone' => $data['phone'],
            'customer_email' => $data['email'] ?? null,
        ]);

        if ($data['method'] === 'paystack') {
            $init = $paystack->initialize($payment, route('portal.order', $payment->order_no));
            if ($init['ok'] && ! empty($init['authorization_url'])) {
                return redirect()->away($init['authorization_url']);
            }

            return redirect()->route('portal.order', $payment->order_no)
                ->with('warning', $init['message'] ?? 'Paystack is currently unavailable. Please pay via Bank Transfer or Cashier.');
        }

        return redirect()->route('portal.order', $payment->order_no);
    }

    public function order(string $orderNo): View
    {
        $payment = Payment::with(['package.profile', 'method', 'fulfilledVoucher', 'bankTransfer'])
            ->where('order_no', $orderNo)
            ->firstOrFail();

        return view('portal.order', compact('payment'));
    }

    public function claimTransfer(Request $request, string $orderNo): RedirectResponse
    {
        $payment = Payment::where('order_no', $orderNo)->firstOrFail();

        if ($payment->status === 'SUCCESS') {
            return back()->with('success', 'This order is already settled.');
        }

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'sender_name' => ['required', 'string', 'max:120'],
            'transfer_reference' => ['required', 'string', 'max:100', 'unique:bank_transfers,transfer_reference'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:3072'],
        ]);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('transfer_proofs', 'public');
        }

        BankTransfer::create([
            'payment_id' => $payment->id,
            'bank_name' => $data['bank_name'],
            'sender_name' => $data['sender_name'],
            'transfer_reference' => strtoupper(trim($data['transfer_reference'])),
            'evidence_path' => $evidencePath,
            'status' => 'CLAIMED',
            'claimed_at' => now('UTC'),
        ]);

        return back()->with('success', 'Transfer claim submitted. A staff member will verify the actual bank credit before your voucher is issued.');
    }

    public function setLanguage(Request $request, string $code): RedirectResponse
    {
        if (array_key_exists($code, \App\Support\PortalLang::LANGUAGES)) {
            session(['portal_lang' => $code]);
        }

        return redirect()->to($request->headers->get('referer') ?: route('portal.index'));
    }

    /** ~600 KB of incompressible bytes so customers can sanity-check their link speed. */
    public function speedTest(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->stream(function () {
            for ($i = 0; $i < 600; $i++) {
                echo random_bytes(1024);
                if ($i % 50 === 0) {
                    flush();
                }
            }
        }, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) (600 * 1024),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function manifest(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'name' => \App\Support\Settings::get('brand_name', 'D.WIFI') . ' Hotspot',
            'short_name' => \App\Support\Settings::get('brand_name', 'D.WIFI'),
            'start_url' => route('portal.index'),
            'display' => 'standalone',
            'background_color' => '#060b18',
            'theme_color' => '#06b6d4',
            'icons' => [[
                'src' => 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" rx="5" fill="#0891b2"/><path fill="#fff" d="M12 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-4.95-2.83 1.41 1.41a5 5 0 0 1 7.08 0l1.41-1.41a7 7 0 0 0-9.9 0zm-3.54-3.54 1.41 1.41a10 10 0 0 1 14.16 0l1.41-1.41a12 12 0 0 0-16.98 0z" transform="translate(0 -3)"/></svg>'),
                'sizes' => '512x512',
                'type' => 'image/svg+xml',
            ]],
        ]);
    }

    public function checkVoucher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ]);

        $voucher = Voucher::with(['package', 'subscription'])
            ->where('username', strtoupper(trim($data['code'])))
            ->first();

        if (! $voucher) {
            return back()->withErrors(['voucher' => 'Voucher code not found.']);
        }

        $expires = $voucher->subscription?->expires_at ?? $voucher->expires_at;
        $msg = "Voucher {$voucher->username} ({$voucher->package?->name}) — Status: {$voucher->status}";
        if ($expires) {
            $msg .= ' · Expires: ' . \App\Support\LocalTime::format($expires);
        }

        return back()->with('check_result', $msg);
    }

    /**
     * Lightweight JSON status check used by devices with a saved Voucher PIN to auto-reconnect unless expired.
     */
    public function voucherStatusApi(Request $request): \Illuminate\Http\JsonResponse
    {
        $pin = strtoupper(trim((string) $request->query('pin', '')));
        if ($pin === '') {
            return response()->json(['valid' => false, 'expired' => false, 'reason' => 'missing']);
        }

        $voucher = Voucher::with(['package', 'subscription'])
            ->where('username', $pin)
            ->first();

        if (! $voucher) {
            return response()->json(['valid' => false, 'expired' => true, 'reason' => 'not_found']);
        }

        $nowUtc = now('UTC');
        $expires = $voucher->subscription?->expires_at ?? $voucher->expires_at;

        if ($expires && $expires->lte($nowUtc)) {
            if (! in_array($voucher->status, ['EXPIRED', 'VOIDED', 'DISABLED', 'EXHAUSTED'], true)) {
                $voucher->update(['status' => 'EXPIRED']);
                $voucher->subscription?->update(['status' => 'EXPIRED']);
            }

            return response()->json([
                'valid' => false,
                'expired' => true,
                'status' => 'EXPIRED',
                'reason' => 'expired',
            ]);
        }

        if (in_array($voucher->status, ['DISABLED', 'VOIDED', 'EXPIRED', 'EXHAUSTED'], true)) {
            return response()->json([
                'valid' => false,
                'expired' => true,
                'status' => $voucher->status,
                'reason' => strtolower($voucher->status),
            ]);
        }

        // Only allow passwordless auto-reconnect for single-PIN vouchers
        if (! $voucher->verifySecret($pin)) {
            return response()->json(['valid' => false, 'expired' => false, 'reason' => 'pin_required']);
        }

        return response()->json([
            'valid' => true,
            'expired' => false,
            'status' => $voucher->status,
            'package' => $voucher->package?->name ?? 'D.WIFI',
            'expires_at' => $expires?->toIso8601String(),
            'expires_human' => $expires ? \App\Support\LocalTime::format($expires) : null,
        ]);
    }
}
