<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\HotspotSession;
use App\Models\Payment;
use App\Models\Router;
use App\Models\RouterCommand;
use App\Models\SyncEvent;
use App\Models\Voucher;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todayStart = now(config('dwifi.display_timezone', 'Africa/Lagos'))->startOfDay()->utc();

        $salesTodayKobo = (int) Payment::where('status', 'SUCCESS')
            ->where('settled_at', '>=', $todayStart)
            ->sum('amount_kobo');

        $totalSalesKobo = (int) Payment::where('status', 'SUCCESS')->sum('amount_kobo');

        $channelTotals = Payment::query()
            ->join('payment_methods', 'payments.method_id', '=', 'payment_methods.id')
            ->where('payments.status', 'SUCCESS')
            ->select('payment_methods.name', 'payment_methods.code', DB::raw('SUM(payments.amount_kobo) as total_kobo'), DB::raw('COUNT(*) as tx_count'))
            ->groupBy('payment_methods.id', 'payment_methods.name', 'payment_methods.code')
            ->get();

        $stats = [
            'sales_today_kobo' => $salesTodayKobo,
            'total_sales_kobo' => $totalSalesKobo,
            'active_sessions' => HotspotSession::where('session_state', 'ACTIVE')->count(),
            'available_vouchers' => Voucher::where('status', 'AVAILABLE')->count(),
            'customers_count' => Customer::count(),
            'pending_transfers' => BankTransfer::whereIn('status', ['CLAIMED', 'UNDER_REVIEW'])->count(),
            'queued_commands' => RouterCommand::whereIn('status', ['QUEUED', 'RETRY_WAIT'])->count(),
            'pending_sync' => SyncEvent::where('status', 'PENDING')->count(),
        ];

        $routers = Router::with('location')->get();
        $accessPoints = \App\Models\AccessPoint::all(['id', 'name', 'vendor', 'status', 'mode', 'management_ip']);
        $recentPayments = Payment::with(['package', 'method', 'fulfilledVoucher'])
            ->latest()
            ->limit(8)
            ->get();

        // 7-day sparklines (local-day buckets)
        $tz = config('dwifi.display_timezone', 'Africa/Lagos');
        $sparkRevenue = $sparkSales = [];
        $sevenDays = Payment::where('status', 'SUCCESS')->where('settled_at', '>=', now($tz)->subDays(6)->startOfDay()->utc())->get(['amount_kobo', 'settled_at']);
        for ($i = 6; $i >= 0; $i--) {
            $day = now($tz)->subDays($i)->format('Y-m-d');
            $rows = $sevenDays->filter(fn ($p) => $p->settled_at->copy()->setTimezone($tz)->format('Y-m-d') === $day);
            $sparkRevenue[] = round($rows->sum('amount_kobo') / 100, 2);
            $sparkSales[] = $rows->count();
        }

        return view('admin.dashboard', compact('stats', 'channelTotals', 'routers', 'accessPoints', 'recentPayments', 'sparkRevenue', 'sparkSales'));
    }
}
