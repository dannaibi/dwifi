<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Services\AlertService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InsightsController extends Controller
{
    public function analytics(Request $request): View
    {
        $tz = config('dwifi.display_timezone', 'Africa/Lagos');
        $range = in_array($request->query('range'), ['7', '30', '90'], true) ? (int) $request->query('range') : 30;

        $endLocal = CarbonImmutable::now($tz)->endOfDay();
        $startLocal = $endLocal->subDays($range - 1)->startOfDay();
        $startUtc = $startLocal->utc();
        $endUtc = $endLocal->utc();

        $payments = Payment::with('package')
            ->where('status', 'SUCCESS')
            ->whereBetween('settled_at', [$startUtc, $endUtc])
            ->get();

        // Daily revenue (local timezone buckets)
        $daily = [];
        for ($i = 0; $i < $range; $i++) {
            $daily[$startLocal->addDays($i)->format('Y-m-d')] = ['kobo' => 0, 'count' => 0];
        }
        // Hour x weekday heatmap
        $heat = array_fill(0, 7, array_fill(0, 24, 0));
        $byPackage = [];

        foreach ($payments as $p) {
            $local = CarbonImmutable::instance($p->settled_at)->setTimezone($tz);
            $key = $local->format('Y-m-d');
            if (isset($daily[$key])) {
                $daily[$key]['kobo'] += (int) $p->amount_kobo;
                $daily[$key]['count']++;
            }
            $heat[(int) $local->format('N') - 1][(int) $local->format('G')]++;

            $name = $p->package?->name ?? 'Unknown';
            $byPackage[$name] ??= ['kobo' => 0, 'count' => 0];
            $byPackage[$name]['kobo'] += (int) $p->amount_kobo;
            $byPackage[$name]['count']++;
        }
        uasort($byPackage, fn ($a, $b) => $b['kobo'] <=> $a['kobo']);

        // New vs returning customers (by phone, in range)
        $phonesInRange = $payments->pluck('customer_phone')->filter()->unique();
        $returning = 0;
        foreach ($phonesInRange as $phone) {
            $earlier = Payment::where('status', 'SUCCESS')
                ->where('customer_phone', $phone)
                ->where('settled_at', '<', $startUtc)
                ->exists();
            $returning += $earlier ? 1 : 0;
        }
        $newCustomers = max(0, $phonesInRange->count() - $returning);

        $revenueKobo = (int) $payments->sum('amount_kobo');
        $expensesKobo = (int) Expense::whereBetween('incurred_at', [$startUtc, $endUtc])->sum('amount_kobo');
        $peak = ['count' => 0, 'day' => 0, 'hour' => 0];
        foreach ($heat as $d => $hours) {
            foreach ($hours as $h => $c) {
                if ($c > $peak['count']) {
                    $peak = ['count' => $c, 'day' => $d, 'hour' => $h];
                }
            }
        }

        return view('admin.insights.analytics', [
            'range' => $range,
            'daily' => $daily,
            'heat' => $heat,
            'byPackage' => $byPackage,
            'revenueKobo' => $revenueKobo,
            'expensesKobo' => $expensesKobo,
            'salesCount' => $payments->count(),
            'avgTicketKobo' => $payments->count() ? intdiv($revenueKobo, $payments->count()) : 0,
            'newCustomers' => $newCustomers,
            'returningCustomers' => $returning,
            'peak' => $peak,
            'totalCustomers' => Customer::count(),
        ]);
    }

    public function alerts(AlertService $alerts): View
    {
        return view('admin.insights.alerts', ['alerts' => $alerts->all()]);
    }
}
